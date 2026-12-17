<?php

/**
 * Linking the own administrator account with Tuurio.
 *
 * Use case UC-08, steps 1 to 5 and 8, errors F1 to F6. Requirements:
 *
 * - ANF-KERN-102 (the store decides which of two colliding links wins)
 * - ANF-KERN-103 and ANF-KERN-105 (the one way that links an account with backend access without the waiting
 *   room; the log names it)
 * - ANF-KERN-111 (exactly one notification)
 * - ANF-KERN-117 (the first linked account is an administrator's)
 * - ANF-KERN-118 (only while no other usable administrator account is linked; signed in with backend access,
 *   started on the settings page, after a renewed Tuurio sign-in; tenant domain, free Tuurio account and
 *   unlinked website account checked; both accounts shown and the warning said before the confirmation)
 * - ANF-KERN-119 (log of the link and of every refusal)
 * - ANF-KERN-136 (state checked again immediately before the link)
 * - ANF-KERN-140 (an administrator of the whole installation)
 * - ANF-KERN-141 (checks within the pool fixed at the start)
 * - ANF-KERN-142 (result checked after the write; on a deviation only the own link is undone, a safety stop
 *   logged)
 * - ANF-KERN-201 (the session gets a new identifier after the renewed sign-in)
 * - ANF-KERN-138 (1) and ANF-KERN-312 (the return goes to the page bound at the start)
 * - ANF-KERN-203 (a logout from Tuurio makes the operation ineffective)
 * - ANF-KERN-421, ANF-KERN-422, ANF-KERN-429, ANF-KERN-501 and ANF-KERN-502
 *
 * ANF-KERN-607 (1) with UC-01 step 8 and UC-08 step 4: on a new website without further accounts the own
 * password sign-in for unlinked accounts is off by default, effective only once the first administrator
 * is linked. ANF-KERN-421 with UC-08 steps 1 and
 * 2, F1, F7 and F8 (baseline 1.1.0): the attempt is shown from its start with its time, a restart makes
 * the previous one and its open confirmation ineffective, the return goes to the page it started from,
 * a return that fits no flow leads there with a message, and a confirmation that took too long says so.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Internal\OwnAdminLinkAttempts;
use TuurioId\Core\AccountLink\Internal\OwnAdminLinkChecks;
use TuurioId\Core\AccountLink\Internal\OwnAdminLinkEffects;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\LinkMail;
use TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\Reauthentication;
use TuurioId\Core\Protection\Api\ReauthenticationResult;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Leads an administrator from the settings page through a renewed Tuurio sign-in and a confirmation
 * to the link of the own account.
 *
 * The system binding shows {@see self::page()} on the plugin's settings page, calls
 * {@see self::start()} and {@see self::confirm()} for its forms, and routes the return from Tuurio
 * through {@see \TuurioId\Core\Session\Api\SignIn::complete()}, which hands flows of purpose
 * {@see FlowPurpose::OwnAdminLink} to {@see self::complete()} and {@see self::failed()}. Every answer
 * is a redirect to the settings page, with a fixed message where there is one.
 *
 * The acting account is the account of the current session: it must exist, not be locked, have
 * backend access and administer the whole installation, read fresh at every step.
 * Linking is a critical operation ({@see CriticalOperation::LinkOwnAccount}): the account has no link
 * yet, so the request to Tuurio always asks for a renewed sign-in, and the return counts only with an
 * `auth_time` at most 5 minutes old and a Tuurio account no account of the pool holds
 * ({@see Reauthentication}). The session then continues with a new identifier, and the pending
 * confirmation is kept on the server for that session while the sign-in is fresh, together with the
 * connection the sign-in ran with and its Tuurio session. A logout from Tuurio that covers this sign-in
 * makes the operation ineffective, whenever it arrives up to the link ({@see LogoutMarks};
 * ANF-KERN-136); a changed connection likewise.
 *
 * The new link of the own account after the emergency access goes the same way
 * ({@see self::startRelink()}, ANF-KERN-408 "as in ANF-KERN-118"): only in a session the emergency access
 * opened, also while other administrators are linked or the account has a link, and the confirmation
 * hands the write to the protection module
 * ({@see \TuurioId\Core\Protection\Api\EmergencyRelink::relinkConfirmed()}), which replaces the
 * earlier link, checks it, tells every account with backend access and opens the checklist again.
 *
 * The confirmation is the operation's one effective write, and the only path to it: its protection
 * value is issued only together with the warning ({@see OwnAdminLinkPage::STATE_CONFIRM}). It takes
 * the pending confirmation once, holds a short lock so that two administrators cannot both become
 * the first, checks session, connection, freshness, logout marks, rights and both accounts again, and
 * lets the store link both accounts in one indivisible step. Afterwards it reads the result back; if
 * the link is not as written, the account lost its rights, another administrator account is linked,
 * the connection changed, a logout from Tuurio covers the sign-in, or the sign-in's ID token is by now
 * too old for the absence of a mark to rule a logout out ({@see LogoutMarks::tooOldToBegin()}, for
 * example because storing the link hung), it removes exactly its own link,
 * leaves every other change in place and logs a safety stop (ANF-KERN-142). The notification after the link
 * may fail without undoing it; then the log says so.
 *
 * Module description: see {@see AccountLinkModule}.
 */
final class OwnAdminLink
{
    /**
     * Purpose of the start form's protection value.
     */
    public const PURPOSE_START = 'own_admin_link_start';
    /**
     * Purpose of the confirmation form's protection value.
     */
    public const PURPOSE_CONFIRM = 'own_admin_link_confirm';
    /**
     * Name of the field that carries the answer on the confirmation.
     */
    public const CHOICE_FIELD = 'tuurio-id-choice';
    /**
     * Answer: link the accounts.
     */
    public const CHOICE_CONNECT = 'connect';
    /**
     * Answer: do not link them.
     */
    public const CHOICE_CANCEL = 'cancel';
    /**
     * Validity of the start form's protection value: 30 minutes, as long as a flow to Tuurio.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Longest time the lock of the confirmation is held if a request ends without releasing it.
     */
    public const LOCK_SECONDS = 30;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Prefix of the key of a session's attempt, followed by the digest of the session's identifier.
     */
    public const ATTEMPT_PREFIX = 'tuurio-id:own-admin-link:attempt:';
    /**
     * Seconds an attempt is kept, so that the page can still say that it did not come back
     * (ANF-KERN-137: at most 24 hours).
     */
    public const ATTEMPT_KEEP_SECONDS = 86400;
    /**
     * Prefix of the key that keeps, after the return, until when the confirmation holds; followed by
     * the digest of the session's identifier. It outlives the confirmation so that the page can say
     * that the confirmation took too long.
     */
    public const CONFIRM_UNTIL_PREFIX = 'tuurio-id:own-admin-link:confirm-until:';
    /**
     * Key of the lock that lets one confirmation link at a time.
     */
    private const LOCK_KEY = 'tuurio-id:own-admin-link:lock';
    /**
     * The logout marks of Tuurio's logout tokens.
     */
    private readonly LogoutMarks $logoutMarks;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * The checks of the acting account, the preconditions and the result after writing.
     */
    private readonly OwnAdminLinkChecks $checks;
    /**
     * The effects after a link: the preset of the own password sign-in and the notification.
     */
    private readonly OwnAdminLinkEffects $effects;
    /**
     * The stored attempts and pending confirmations of the sessions.
     */
    private readonly OwnAdminLinkAttempts $attempts;
    /**
     * Creates the own administrator link.
     *
     * @param CoreSettings       $settings   The settings.
     * @param AuthorizationFlows $flows      Flows to Tuurio.
     * @param ProviderDirectory  $provider   The tenant's checked discovery, for the service's name.
     * @param AccountLinks       $links      Lookup of links and the shared definitions about them.
     * @param AccountDirectory   $accounts   The website's accounts.
     * @param LinkStore          $store      The binding's link store.
     * @param HostSessions       $sessions   The host's sessions.
     * @param ShortLivedStore    $shortLived Holds pending confirmations and the lock.
     * @param FormTokens         $formTokens Protection values of the core's forms.
     * @param Mailer             $mailer     E-mail to the stored address of an account.
     * @param SiteContext        $site       The website and the current request.
     * @param CoreResponses      $responses  Builder of redirects.
     * @param Clock              $clock      The clock.
     * @param LoggerInterface    $logger     The log.
     * @param SettingsWriter|null $writer    The one write path of the settings, for the preset of the
     *                                       own password sign-in (ANF-KERN-607 (1)); null leaves the
     *                                       preset to a later link that has it.
     * @param (\Closure(AccountRef, TuurioAccountId, \Closure(): ?string): bool)|null $relink Replaces the link
     *                                       of an account after the emergency access once its owner
     *                                       confirmed, runs the given check after writing and undoes
     *                                       the change on a deviation, with the notices and the reopened
     *                                       checklist (ANF-KERN-408): in the plugin
     *                                       {@see \TuurioId\Core\Protection\Api\EmergencyRelink::relinkConfirmed()};
     *                                       null offers no new link.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly ProviderDirectory $provider, \TuurioId\Core\AccountLink\Api\AccountLinks $links, AccountDirectory $accounts, private readonly LinkStore $store, private readonly HostSessions $sessions, private readonly ShortLivedStore $shortLived, private readonly FormTokens $formTokens, Mailer $mailer, private readonly SiteContext $site, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, ?SettingsWriter $writer = null, private readonly ?\Closure $relink = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->logoutMarks = new LogoutMarks($shortLived);
        $this->checks = new OwnAdminLinkChecks($settings, $links, $accounts, $store, $sessions, $this->logoutMarks, $clock, $relink !== null);
        $this->effects = new OwnAdminLinkEffects($writer, new LinkMail($mailer, $site, $settings, $provider), $this->logger);
        $this->attempts = new OwnAdminLinkAttempts($shortLived);
    }
    /**
     * Tells the settings page what to show.
     *
     * @param ServerRequestInterface $request The request of the settings page.
     *
     * @return OwnAdminLinkPage The confirmation while one is pending for this session; otherwise the
     *                          linked state, the reason why the way is not available, or the offer.
     *
     * @throws \RuntimeException If a protection value cannot be stored.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->checks->isAdministrator($current->account)) {
            return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::none();
        }
        $actor = $current->account;
        $connection = $this->settings->connection();
        $serviceName = $this->provider->signInButton($connection?->issuer)->serviceName();
        $pending = $this->attempts->pending($current->id, \false);
        if ($pending !== null && $pending->account->equals($actor) && Reauthentication::isFresh($pending->authTime, $this->clock->now())) {
            $formToken = $this->formTokens->issue($request, self::PURPOSE_CONFIRM, $current->id, $this->checks->remaining($pending->authTime));
            return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::confirm($formToken, $actor, $pending->tuurioAccount, $pending->email, $serviceName);
        }
        // A confirmation that waited longer than the renewed sign-in holds is gone; the page says so
        // instead of showing the offer again without a word (ANF-KERN-421).
        $notice = null;
        $confirmUntil = $this->shortLived->get(self::CONFIRM_UNTIL_PREFIX . hash('sha256', $current->id));
        if ($pending !== null || $confirmUntil !== null && $this->clock->now() >= (int) $confirmUntil) {
            $this->attempts->pending($current->id, \true);
            $this->attempts->forgetConfirmMark($current->id);
            $notice = UserMessage::OwnLinkConfirmationExpired;
        }
        if ($this->store->findByAccount($actor) !== null) {
            return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::linked($actor, $serviceName, $connection?->issuer->value);
        }
        if ($connection === null) {
            return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::unavailable(UserMessage::SignInUnavailable, $serviceName, null);
        }
        if ($this->checks->otherAdministratorLinked($actor)) {
            return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::unavailable(UserMessage::OwnLinkNotAvailable, $serviceName, $connection->issuer->value);
        }
        $formToken = $this->formTokens->issue($request, self::PURPOSE_START, $current->id, self::FORM_SECONDS);
        $attempt = $this->attempts->attempt($current->id);
        return \TuurioId\Core\AccountLink\Api\OwnAdminLinkPage::offer($formToken, $actor, $serviceName, $connection->issuer->value, $attempt['started'] ?? null, $attempt['until'] ?? null, $notice);
    }
    /**
     * Starts linking: checks the preconditions and redirects to Tuurio for a renewed sign-in.
     *
     * @param ServerRequestInterface $request      The submission of the start form.
     * @param string                 $settingsPage The plugin's settings page; the flow returns there.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the settings page with a message.
     */
    public function start(ServerRequestInterface $request, string $settingsPage): ResponseInterface
    {
        $target = $this->target($settingsPage);
        try {
            $current = $this->redeemedSession($request, self::PURPOSE_START, [], $fields);
            if ($current === null) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'protection value missing, used, expired, from another browser or another session', []);
            }
            $actor = $current->account;
            $logContext = ['account' => $actor->id, 'pool' => $actor->pool];
            if (!$this->checks->isAdministrator($actor)) {
                return $this->refused($target, UserMessage::OwnLinkNotAllowed, 'acting account is no administrator of the installation', $logContext);
            }
            $refusal = $this->checks->preconditionFailure($actor);
            if ($refusal !== null) {
                return $this->refused($target, $refusal[0], $refusal[1], $logContext);
            }
            // The attempt is named by the digest of the start form's value, which is random and used once.
            return $this->begin($request, $current, $target, substr(hash('sha256', $fields[FormTokens::FIELD] ?? ''), 0, 32), \false, $logContext);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Starts the new link of the own account after the emergency access: redirects to Tuurio for a
     * renewed sign-in, after which the settings page shows both accounts and asks for the confirmation,
     * as for the first link (ANF-KERN-408 "as in ANF-KERN-118", ANF-KERN-421 (5)).
     *
     * Only in a session the emergency access opened, and also while other administrators are linked or
     * the account has a link; the link changes only after the confirmation
     * ({@see self::confirm()}). The binding checks its own form before it calls this.
     *
     * @param ServerRequestInterface $request      The request of the browser, after the binding checked
     *                                             its form.
     * @param string                 $settingsPage The plugin's settings page; the flow returns there.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the settings page with a message.
     */
    public function startRelink(ServerRequestInterface $request, string $settingsPage): ResponseInterface
    {
        $target = $this->target($settingsPage);
        try {
            $current = $this->sessions->current();
            if ($current === null || $this->relink === null || EmergencySession::tryDecode($current->record)?->isRunning($this->clock->now()) !== \true) {
                return $this->refused($target, UserMessage::CriticalOperationNotAllowed, 'no session of the emergency access', []);
            }
            $actor = $current->account;
            $logContext = ['account' => $actor->id, 'pool' => $actor->pool, 'after' => 'emergency_access'];
            if (!$this->checks->isAdministrator($actor)) {
                return $this->refused($target, UserMessage::OwnLinkNotAllowed, 'acting account is no administrator of the installation', $logContext);
            }
            return $this->begin($request, $current, $target, bin2hex(random_bytes(16)), \true, $logContext);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Starts the flow to Tuurio of a first link or of a new link after the emergency access.
     *
     * The account signs in again always, even with a fresh Tuurio session (ANF-KERN-421); the flow keeps
     * account, session, pool, attempt and the kind of link for the return. A new start replaces the
     * previous attempt and drops its open confirmation.
     *
     * @param ServerRequestInterface $request    The request of the browser.
     * @param HostSession            $current    The session.
     * @param string                 $target     The settings page.
     * @param string                 $attemptId  The attempt's identifier, random.
     * @param bool                   $relink     True for the new link after the emergency access.
     * @param array<string, mixed>   $logContext Account and pool for the log.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the settings page with a message.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function begin(ServerRequestInterface $request, HostSession $current, string $target, string $attemptId, bool $relink, array $logContext): ResponseInterface
    {
        $actor = $current->account;
        $connection = $this->settings->connection();
        if ($connection === null) {
            return $this->refused($target, UserMessage::SignInUnavailable, 'website is not connected to Tuurio', $logContext);
        }
        // The earlier attempt ends now, before the new flow starts: if the start fails, no attempt is
        // left whose return could still link (ANF-KERN-136).
        $this->shortLived->delete(OwnAdminLinkAttempts::key($current->id));
        $this->attempts->pending($current->id, \true);
        $this->attempts->forgetConfirmMark($current->id);
        try {
            $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::OwnAdminLink, $this->site->currentSite(), $target, $actor->pool, null, $this->site->pageLanguage(), \false, ['account' => $actor->id, 'session' => $current->id, 'attempt' => $attemptId] + ($relink ? ['relink' => '1'] : []), Reauthentication::MAX_AGE_SECONDS), $request);
        } catch (OidcFailure $failure) {
            return $this->refused($target, $failure->kind === FailureKind::Unreachable ? UserMessage::TuurioUnreachable : UserMessage::OwnLinkFailed, 'flow to Tuurio could not start: ' . $failure->getMessage(), $logContext);
        }
        $now = $this->clock->now();
        $this->shortLived->put(OwnAdminLinkAttempts::key($current->id), StrictJson::encode(['id' => $attemptId, 'started' => $now, 'until' => $now + AuthorizationFlows::FLOW_SECONDS, 'target' => $target]), self::ATTEMPT_KEEP_SECONDS);
        $this->logger->info('tuurio-id.own-admin-link.started', $logContext);
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Continues after the renewed sign-in returned with a checked ID token.
     *
     * @param VerifiedSignIn $verified The completed flow of purpose {@see FlowPurpose::OwnAdminLink}.
     *
     * @return ResponseInterface The redirect to the settings page, which then shows the confirmation;
     *                           or with a message why linking is not possible.
     */
    public function complete(VerifiedSignIn $verified): ResponseInterface
    {
        $context = $verified->context;
        $identity = $verified->identity;
        // The page was checked when the flow began; the return may arrive through another area of
        // the same host (ANF-KERN-138 (1)).
        $target = $context->target;
        $logContext = ['account' => $context->values['account'] ?? '', 'pool' => $context->pool, 'issuer' => $identity->tuurioAccount->issuer->value, 'subject' => $identity->tuurioAccount->subject];
        try {
            $current = $this->sessions->current();
            if ($current === null || $current->id !== ($context->values['session'] ?? null) || $current->account->id !== ($context->values['account'] ?? null) || $current->account->pool !== $context->pool) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'session changed since the start', $logContext);
            }
            // The return takes its attempt in one indivisible step: a restart between the check and the
            // take wins, and this return links nothing (ANF-KERN-136).
            $attemptKey = OwnAdminLinkAttempts::key($current->id);
            $storedAttempt = $this->shortLived->get($attemptKey);
            $attempt = $storedAttempt === null ? null : OwnAdminLinkAttempts::decode($storedAttempt);
            if ($storedAttempt === null || $attempt === null || !hash_equals($attempt['id'], (string) ($context->values['attempt'] ?? '')) || !$this->shortLived->replace($attemptKey, $storedAttempt, 'spent', 1)) {
                return $this->refused($target, UserMessage::OwnLinkReplaced, 'attempt replaced by a newer one or no longer open', $logContext);
            }
            $this->shortLived->delete($attemptKey);
            $actor = $current->account;
            $relink = ($context->values['relink'] ?? '') === '1';
            $refusal = $relink ? $this->checks->relinkStateFailure($actor) : $this->checks->stateFailure($actor);
            if ($refusal !== null) {
                return $this->refused($target, $refusal[0], $refusal[1], $logContext);
            }
            $result = Reauthentication::check($actor, null, $identity->tuurioAccount, $this->checks->holder($identity->tuurioAccount, $actor, $relink), $identity->authTime, $this->clock->now());
            if ($result === ReauthenticationResult::TuurioAccountTaken) {
                return $this->refused($target, UserMessage::OwnLinkTuurioAccountTaken, 'Tuurio account is linked to another account of the pool', $logContext);
            }
            if ($result !== ReauthenticationResult::Accepted) {
                return $this->refused($target, UserMessage::OwnLinkFailed, 'renewed sign-in not accepted: ' . $result->value, $logContext);
            }
            if ($this->logoutMarks->covers($identity->tuurioAccount, $identity->sessionId, $identity->issuedAt)) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'logout from Tuurio while the code was redeemed', $logContext);
            }
            $connection = $this->settings->connection();
            if ($connection === null || !$connection->equals($verified->connection)) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'connection changed while the code was redeemed', $logContext);
            }
            $sessionId = $this->sessions->rotate($current->id);
            $pending = new OwnAdminLinkFlow($actor, $sessionId, $identity->tuurioAccount, $identity->email, $identity->authTime, $verified->connection->clientId, $target, $identity->sessionId, $identity->issuedAt, $relink, $identity->emailVerified, $identity->tenantId);
            $this->shortLived->put(OwnAdminLinkFlow::key($sessionId), $pending->encode(), $this->checks->remaining($identity->authTime));
            $this->shortLived->put(self::CONFIRM_UNTIL_PREFIX . hash('sha256', $sessionId), (string) ($identity->authTime + Reauthentication::MAX_AGE_SECONDS), self::ATTEMPT_KEEP_SECONDS);
            $this->logger->info('tuurio-id.own-admin-link.signed-in', $logContext);
            return $this->responses->redirect($target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Answers a renewed sign-in that failed or was cancelled at Tuurio.
     *
     * The session the administrator came from stays as it is (ANF-KERN-421, ANF-KERN-502); the used
     * flow is gone.
     *
     * @param OidcFailure $failure The failure; its context is a flow of purpose
     *                             {@see FlowPurpose::OwnAdminLink}.
     *
     * @return ResponseInterface The redirect to the settings page with a fixed message.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        try {
            $current = $this->sessions->current();
            $attempt = $current === null ? null : $this->attempts->attempt($current->id);
            if ($current !== null && $attempt !== null && hash_equals((string) $attempt['id'], (string) ($failure->context->values['attempt'] ?? ''))) {
                $this->shortLived->delete(OwnAdminLinkAttempts::key($current->id));
            }
        } catch (\RuntimeException) {
            // The attempt then ends with its entry; the answer stays the same.
        }
        $message = match ($failure->kind) {
            FailureKind::Cancelled => UserMessage::OwnLinkCancelled,
            FailureKind::Expired => UserMessage::OwnLinkExpired,
            FailureKind::Unreachable => UserMessage::TuurioUnreachable,
            default => UserMessage::OwnLinkFailed,
        };
        return $this->refused($failure->context->target ?? $this->site->currentSite()->homeUrl, $message, 'sign-in at Tuurio failed: ' . $failure->kind->value, ['pool' => $failure->context->pool ?? '', 'account' => $failure->context->values['account'] ?? '']);
    }
    /**
     * Answers a return from Tuurio that fits no open flow, if this session has an attempt of its own.
     *
     * The sign-in finds no flow for the returned `state` (used, unknown or expired) while a website
     * session runs. If an attempt of linking the own account was started in this session, the return
     * leads to the page it started from, with the message that the sign-in could not be matched and
     * linking starts again; the code is never redeemed (ANF-KERN-303, ANF-KERN-421, UC-08 F8).
     *
     * @return ResponseInterface|null The redirect to the attempt's page, or null if this session has
     *                                no attempt, so that the sign-in answers as before.
     */
    public function strayReturn(): ?ResponseInterface
    {
        try {
            $current = $this->sessions->current();
            if ($current === null) {
                return null;
            }
            $attempt = $this->attempts->attempt($current->id);
            if ($attempt === null) {
                return null;
            }
            return $this->refused($attempt['target'], UserMessage::OwnLinkNotAssigned, 'a return from Tuurio fits no open flow', ['account' => $current->account->id, 'pool' => $current->account->pool]);
        } catch (\RuntimeException) {
            return null;
        }
    }
    /**
     * Acts on the answer to the confirmation.
     *
     * @param ServerRequestInterface $request      The submission of the confirmation form.
     * @param string                 $settingsPage The plugin's settings page.
     *
     * @return ResponseInterface The redirect to the settings page with a fixed message.
     */
    public function confirm(ServerRequestInterface $request, string $settingsPage): ResponseInterface
    {
        $target = $this->target($settingsPage);
        try {
            $current = $this->redeemedSession($request, self::PURPOSE_CONFIRM, [self::CHOICE_FIELD], $fields);
            if ($current === null) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'protection value missing, used, expired, from another browser or another session', []);
            }
            $pending = $this->attempts->pending($current->id, \true);
            $this->attempts->forgetConfirmMark($current->id);
            if ($pending === null || !$pending->account->equals($current->account)) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'no pending confirmation for this session', ['account' => $current->account->id, 'pool' => $current->account->pool]);
            }
            $logContext = ['account' => $pending->account->id, 'pool' => $pending->account->pool, 'issuer' => $pending->tuurioAccount->issuer->value, 'subject' => $pending->tuurioAccount->subject];
            $choice = $fields[self::CHOICE_FIELD] ?? null;
            if ($choice === self::CHOICE_CANCEL) {
                $this->logger->info('tuurio-id.own-admin-link.cancelled', $logContext);
                return $this->responses->withMessage($target, UserMessage::OwnLinkCancelled);
            }
            if ($choice !== self::CHOICE_CONNECT) {
                return $this->refused($target, UserMessage::OwnLinkExpired, 'answer is neither connect nor cancel', $logContext);
            }
            if (!$this->shortLived->add(self::LOCK_KEY, '1', self::LOCK_SECONDS)) {
                return $this->refused($target, UserMessage::OwnLinkStateChanged, 'another own account is being linked at this moment', $logContext);
            }
            try {
                return $this->link($pending, $current->id, $target, $logContext);
            } finally {
                $this->releaseLock($logContext);
            }
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Checks the state again, links, and checks the result.
     *
     * @param OwnAdminLinkFlow     $pending    The pending confirmation.
     * @param string               $sessionId  The current session's identifier.
     * @param string               $target     The settings page.
     * @param array<string, mixed> $logContext Account, pool and Tuurio account for the log.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the binding fails; a link stored by this call is removed first.
     */
    private function link(OwnAdminLinkFlow $pending, string $sessionId, string $target, array $logContext): ResponseInterface
    {
        $actor = $pending->account;
        $tuurioAccount = $pending->tuurioAccount;
        $connection = $this->settings->connection();
        if ($pending->sessionId !== $sessionId || $connection === null || !$connection->issuer->equals($tuurioAccount->issuer->value) || $connection->clientId !== $pending->clientId) {
            return $this->refused($target, UserMessage::OwnLinkExpired, 'session or connection changed since the sign-in', $logContext);
        }
        $notice = $this->effects->mail->prepareNotice($actor, $connection->issuer, $connection);
        if (!Reauthentication::isFresh($pending->authTime, $this->clock->now())) {
            return $this->refused($target, UserMessage::OwnLinkExpired, 'Tuurio sign-in is no longer fresh', $logContext);
        }
        if ($this->logoutMarks->covers($tuurioAccount, $pending->sid, $pending->tokenIssuedAt)) {
            return $this->refused($target, UserMessage::OwnLinkExpired, 'logout from Tuurio since the sign-in', $logContext);
        }
        $refusal = $pending->relink ? $this->checks->relinkStateFailure($actor) : $this->checks->stateFailure($actor);
        if ($refusal !== null) {
            return $this->refused($target, $refusal[0], $refusal[1], $logContext);
        }
        if ($this->checks->holder($tuurioAccount, $actor, $pending->relink) !== null) {
            return $this->refused($target, UserMessage::OwnLinkTuurioAccountTaken, 'Tuurio account is linked to another account of the pool', $logContext);
        }
        if ($pending->relink) {
            // The earlier link goes and the new one is written and checked by the write path of the new
            // link after the emergency access, which also tells every account with backend access and
            // opens the checklist again (ANF-KERN-408, ANF-KERN-142).
            if ($this->relink === null || !($this->relink)($actor, $tuurioAccount, fn(): ?string => $this->checks->deviationAfterRelinking($pending))) {
                return $this->refused($target, UserMessage::OwnLinkStateChanged, 'the new link after the emergency access was not written as asked', $logContext);
            }
            $this->recordSignIn($pending, $logContext);
            return $this->responses->withMessage($target, UserMessage::OwnLinkCompleted);
        }
        if (!$this->store->createLink($actor, $tuurioAccount)) {
            return $this->refused($target, UserMessage::OwnLinkStateChanged, 'link store refused: account or Tuurio account taken meanwhile', $logContext);
        }
        try {
            $deviation = $this->checks->deviationAfterLinking($pending);
        } catch (\Throwable $failure) {
            $this->store->removeLink($actor, $tuurioAccount);
            throw $failure;
        }
        if ($deviation !== null) {
            $this->store->removeLink($actor, $tuurioAccount);
            $this->logger->warning('tuurio-id.own-admin-link.safety-stop', ['reason' => $deviation, 'at' => $this->utcNow()] + $logContext);
            return $this->responses->withMessage($target, UserMessage::OwnLinkStateChanged);
        }
        $this->recordSignIn($pending, $logContext);
        $this->logger->info('tuurio-id.link.created', ['way' => \TuurioId\Core\AccountLink\Api\AccountLinks::WAY_OWN_ADMIN_ACCOUNT, 'at' => $this->utcNow(), 'actor' => $actor->id] + $logContext);
        $this->effects->applyPasswordPreset($logContext);
        $this->effects->notify($notice, $logContext);
        return $this->responses->withMessage($target, UserMessage::OwnLinkCompleted);
    }
    /**
     * Stores with the new link what the confirmed sign-in told about the account.
     *
     * Use case UC-08, step 4. The link starts with the details a later sign-in through Tuurio would
     * store ({@see EmailReconciliation::reconcile()}): the e-mail address if Tuurio confirmed it, the
     * time of the sign-in and the tenant's identifier. Without the identifier the change to a new client
     * of the same tenant would not be offered to the account that has just set up the website until its
     * next sign-in (ANF-KERN-749 (a)), and the list of linked accounts would show neither address nor
     * sign-in. Whether the account has backend access is left for the next sign-in to record,
     * which also reports raised rights (ANF-KERN-124). A failure is logged and leaves the link as it is;
     * the next sign-in through Tuurio stores the details.
     *
     * @param OwnAdminLinkFlow     $pending    The confirmed sign-in.
     * @param array<string, mixed> $logContext Account, pool and Tuurio account, for the log.
     */
    private function recordSignIn(OwnAdminLinkFlow $pending, array $logContext): void
    {
        try {
            $details = new LinkDetails($pending->emailVerified ? $pending->email : null, $pending->authTime, null, null, $pending->tenantId);
            if (!$this->store->updateDetails($pending->account, $pending->tuurioAccount, $details->encode())) {
                $this->logger->warning('tuurio-id.own-admin-link.details-not-stored', $logContext);
            }
        } catch (\RuntimeException) {
            $this->logger->warning('tuurio-id.own-admin-link.details-not-stored', $logContext);
        }
    }
    /**
     * Reads the form, redeems its protection value and returns the session it was issued for.
     *
     * @param ServerRequestInterface     $request The form submission.
     * @param string                     $purpose The purpose the protection value must have.
     * @param list<string>               $names   Further fields to read.
     * @param array<string, string>|null $fields  Receives the fields read.
     *
     * @param-out array<string, string> $fields
     *
     * @return HostSession|null The current session, or null if the form is malformed, the value is
     *                          missing, used, expired, from another browser or issued for another
     *                          session.
     */
    private function redeemedSession(ServerRequestInterface $request, string $purpose, array $names, ?array &$fields = null): ?HostSession
    {
        $fields = [];
        try {
            $fields = FormFields::fromPost($request, array_merge([FormTokens::FIELD], $names), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return null;
        }
        return $current;
    }
    /**
     * Returns a page of the current website to return to.
     *
     * @param string|null $page The settings page named by the binding or recorded with the flow.
     *
     * @return string The page, or the start page if it is no page of this website (ANF-KERN-312).
     */
    private function target(?string $page): string
    {
        $site = $this->site->currentSite();
        return $page !== null && $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Returns the current time for the log.
     *
     * @return string The time in UTC, for example `2027-01-15T08:00:00Z` (ANF-KERN-119).
     */
    private function utcNow(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $this->clock->now());
    }
    /**
     * Logs a refusal and redirects with its message.
     *
     * @param string               $target     The settings page.
     * @param UserMessage          $message    The message.
     * @param string               $reason     Why, for the log.
     * @param array<string, mixed> $logContext Account, pool and Tuurio account, as far as known.
     *
     * @return ResponseInterface The redirect.
     */
    private function refused(string $target, UserMessage $message, string $reason, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.own-admin-link.refused', ['reason' => $reason, 'at' => $this->utcNow()] + $logContext);
        return $this->responses->withMessage($target, $message);
    }
    /**
     * Gives the lock of the confirmation back, without changing the outcome of the operation.
     *
     * The link is stored and checked, or the operation failed before; neither may turn into its
     * opposite because the store fails now. The failure is logged, and the lock ends by itself after
     * {@see self::LOCK_SECONDS} (as for the logout address).
     *
     * @param array<string, mixed> $logContext Account, pool and Tuurio account for the log.
     */
    private function releaseLock(array $logContext): void
    {
        try {
            $this->shortLived->delete(self::LOCK_KEY);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.own-admin-link.unlock-failed', ['error' => $failure::class] + $logContext);
        }
    }
    /**
     * Answers an unexpected failure: nothing is linked by it, and the log says what failed.
     *
     * @param string     $target     The settings page.
     * @param \Throwable $unexpected The failure.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::OwnLinkFailed}.
     */
    private function unexpected(string $target, \Throwable $unexpected): ResponseInterface
    {
        $this->logger->error('tuurio-id.own-admin-link.unexpected-error', ['error' => $unexpected::class]);
        return $this->responses->withMessage($target, UserMessage::OwnLinkFailed);
    }
}

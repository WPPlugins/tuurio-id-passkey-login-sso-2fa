<?php

/**
 * Sign-in of a linked person through Tuurio: start and return.
 *
 * Use case UC-12, steps 1 to 9, errors F1 to F10. Requirements ANF-KERN-101 (lookup only through
 * `iss` + `sub`), ANF-KERN-132 (no sign-in of a locked account), ANF-KERN-136 (state checked again
 * immediately before the session begins), ANF-KERN-201 and ANF-KERN-202 (a new session with the
 * core's record), ANF-KERN-211 (a session only after the person's action), ANF-KERN-312 (back only to
 * a page of the own website), ANF-KERN-313, ANF-KERN-501 (fixed messages), ANF-KERN-502 (a failure
 * never signs anyone in; a last error handler) and ANF-KERN-506. An end of sessions that overtakes the
 * sign-in leaves no session (ANF-KERN-136). Use case UC-08: the return of the renewed sign-in before linking
 * the own account goes to the account links (ANF-KERN-421). Use cases UC-10, UC-11, UC-20: a Tuurio
 * account without a link goes to the account module, which creates an account, sends a confirmation
 * link or puts the sign-in into the waiting room (ANF-KERN-103, ANF-KERN-104, ANF-KERN-116,
 * ANF-KERN-120); a linked account outside its area is admitted or waits (ANF-KERN-139); after the
 * session began the address is reconciled (ANF-KERN-125 to ANF-KERN-128). Renewed sign-ins before
 * account decisions return to the account module (ANF-KERN-108, ANF-KERN-114, ANF-KERN-121,
 * ANF-KERN-126). A refusal of `profile` restarts the flow once without it and is noted; a verified
 * return of a flow that asked for `profile` ends that note (ANF-KERN-301, ANF-KERN-143).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\FormRegistrationLink;
use TuurioId\Core\AccountLink\Api\FormRegistrations;
use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\AccountLink\Api\RenewedSignIns;
use TuurioId\Core\AccountLink\Api\SignInAccounts;
use TuurioId\Core\AccountLink\Api\TenantDomainChange;
use TuurioId\Core\Diagnostics\Api\ProfileNotices;
use TuurioId\Core\Diagnostics\Api\TestSignIn;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountStatus;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\SignInLandings;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\FlowContext;
use TuurioId\Core\Oidc\Api\FlowInterrupted;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\FlowRestart;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Session\Internal\AccountSessions;
use TuurioId\Core\Session\Internal\LogoutMarkers;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Starts the sign-in on the person's action and turns a valid return into a website session.
 *
 * The system binding calls {@see self::start()} when the person chooses "Sign in" or opens a page that
 * requires signing in, and {@see self::complete()} on the return address; it does not run
 * {@see WebsiteSessions::check()} for the return address itself. The return always answers with a
 * redirect: to the target on success, otherwise to the sign-in page with a fixed message, so `code`
 * and `state` never stay in the address bar (ANF-KERN-313). The target is the one bound when the flow
 * began, checked then against the website address on which the sign-in began (ANF-KERN-138 (1),
 * ANF-KERN-312). Once the flow is known, everything after the return uses the area recorded with it:
 * the sign-in page of a message, that of an unexpected failure included, and the return address,
 * target and language of a fresh sign-in; only a return whose flow is unknown answers on the area of
 * the request.
 *
 * The sign-in has one effective write: the new session. Before it, the link, the account and the
 * connection to Tuurio are read fresh; after it, all three are read again, the account's backend
 * access and its maximum session duration included, with the time after the write; if one changed or
 * the duration is reached meanwhile, the new session is ended again and a safety stop is logged
 * (ANF-KERN-136, ANF-KERN-142). After the write it also looks for a mark that covers
 * the new session ({@see LogoutMarkers}): an end of the person's sessions that happened while the code
 * was redeemed found no session yet, so the sign-in ends its session itself. If the ID token is too old by
 * then for such a mark to be sure to exist, because the sign-in
 * hung, the session ends as well ({@see LogoutMarkers::tooOldToBegin()}). The maximum session duration counts from the Tuurio sign-in
 * (`auth_time`, ANF-KERN-206); if that is already older than the limit of the account, the sign-in asks
 * Tuurio once for a fresh sign-in (`prompt=login`, `max_age`) instead of beginning a session that would
 * end at once. A Tuurio account without a link goes to {@see SignInAccounts::forUnlinked()}: a new
 * account begins a session at once, every other case answers with its one message; without the account
 * module it is refused with the same message as a locked account. A flow of purpose
 * {@see FlowPurpose::OwnAdminLink} returns to the same address; its result and its failure go to
 * {@see OwnAdminLink}, which never begins a session; one of purpose {@see FlowPurpose::RenewedSignIn}
 * goes to {@see RenewedSignIns}, one of purpose {@see FlowPurpose::Reauthentication} to
 * {@see CriticalOperations}.
 *
 * Module description: see {@see SessionModule}.
 */
final class SignIn
{
    /**
     * Value of a flow that began without a target of its own (ANF-KERN-312).
     */
    public const LANDING = 'landing';
    /**
     * Value of a flow: the address entered in step 1 and sent as `login_hint`, compared after the
     * return (ANF-KERN-315).
     */
    public const HINT = 'login_hint';
    /**
     * Outcome of {@see self::completeFormRegistration()}: the account is linked, but no session through
     * Tuurio began; the person signs in again (ANF-KERN-145).
     */
    public const FORM_LINKED_ONLY = 'linked-only';
    /**
     * Prefix of the short-lived entry of the choice after a sign-in with another account, by the
     * fingerprint of the browser's binding (ANF-KERN-315).
     */
    public const CHOICE_PREFIX = 'tuurio-id:other-account:';
    /**
     * How long the choice stays, in seconds.
     */
    public const CHOICE_SECONDS = 600;
    /**
     * The marks that ends of sessions leave.
     */
    private readonly LogoutMarkers $markers;
    /**
     * Holds the choice after a sign-in with another account.
     */
    private readonly ShortLivedStore $choices;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the sign-in.
     *
     * @param CoreSettings       $settings        The settings.
     * @param AuthorizationFlows $flows           Flows to Tuurio.
     * @param WebsiteSessions    $websiteSessions Completes checks at Tuurio that return here.
     * @param AccountLinks       $links           Lookup of account links.
     * @param AccountDirectory   $accounts        The website's accounts.
     * @param HostSessions       $sessions        The host's sessions.
     * @param SiteContext        $site            The website and the current request.
     * @param ShortLivedStore    $store           Holds the marks.
     * @param CoreResponses      $responses       Builder of redirects.
     * @param Clock              $clock           The clock.
     * @param LoggerInterface    $logger          The log.
     * @param OwnAdminLink       $ownAdminLink    Completes renewed sign-ins before linking the own
     *                                            account.
     * @param CriticalOperations|null $criticalOperations Completes renewed sign-ins before every other
     *                                                    critical operation; null if the binding wires
     *                                                    none, then such a return is refused.
     * @param SignInAccounts|null $signInAccounts The account module's handling of unlinked Tuurio
     *                                            accounts, areas and addresses; null refuses every
     *                                            Tuurio account without a link.
     * @param RenewedSignIns|null $renewedSignIns Completes renewed sign-ins before account decisions.
     * @param TestSignIn|null    $testSignIn      Completes test sign-ins of the diagnosis
     *                                            (ANF-KERN-622); without it, their returns fail as an
     *                                            unknown purpose would.
     * @param TenantDomainChange|null $tenantChange Completes the sign-in through a new tenant domain
     *                                              (UC-06); null refuses such a flow.
     * @param SignInLandings|null $landings       The binding's pages for a sign-in without a target of
     *                                            its own, by kind of account (ANF-KERN-312); null leads
     *                                            every account to the home page.
     * @param ProfileNotices|null $profile        The notices that Tuurio refuses `profile`
     *                                            (ANF-KERN-143); null where a binding does not show them.
     * @param FormRegistrations|null $formRegistrations Sign-ins kept for the registration forms of
     *                                                  other extensions (ANF-KERN-144, ANF-KERN-145).
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly \TuurioId\Core\Session\Api\WebsiteSessions $websiteSessions, private readonly AccountLinks $links, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly SiteContext $site, ShortLivedStore $store, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, private readonly OwnAdminLink $ownAdminLink, private readonly ?CriticalOperations $criticalOperations = null, private readonly ?SignInAccounts $signInAccounts = null, private readonly ?RenewedSignIns $renewedSignIns = null, private readonly ?TestSignIn $testSignIn = null, private readonly ?TenantDomainChange $tenantChange = null, private readonly ?SignInLandings $landings = null, private readonly ?ProfileNotices $profile = null, private readonly ?FormRegistrations $formRegistrations = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->markers = new LogoutMarkers($store);
        $this->choices = $store;
    }
    /**
     * Starts the sign-in.
     *
     * @param ServerRequestInterface $request   The person's request.
     * @param string|null            $target    The page to return to; null, or an address that is no
     *                                          page of this website, leads to the page for the kind of
     *                                          account after the sign-in (ANF-KERN-312).
     * @param string|null            $loginHint The e-mail address entered on the sign-in page, if any.
     * @param string|null            $entry     The entry point the sign-in begins at, as the binding
     *                                          reports it; it is bound to the flow here and never taken
     *                                          from the return (ANF-KERN-144, ANF-KERN-302). A value not
     *                                          of the form of an identifier counts as none.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the sign-in page with a message; also
     *                           after an unexpected failure, for example of the store, which is logged
     *                           with its class only (ANF-KERN-501, ANF-KERN-502).
     */
    public function start(ServerRequestInterface $request, ?string $target, ?string $loginHint = null, ?string $entry = null): ResponseInterface
    {
        $site = $this->site->currentSite();
        try {
            $connection = $this->settings->connection();
            if ($connection === null) {
                return $this->responses->toSignInPage($site, UserMessage::SignInUnavailable);
            }
            try {
                $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::SignIn, $site, $target, $this->site->accountPool(), $loginHint, $this->site->pageLanguage(), \false, self::startValues($site, $target, $loginHint, $entry)), $request);
            } catch (OidcFailure $failure) {
                $this->logger->warning('tuurio-id.sign-in.not-started', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage()]);
                return $this->responses->toSignInPage($site, $failure->userMessage());
            }
            return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-in.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->toSignInPage($site, UserMessage::SignInFailed);
        }
    }
    /**
     * Completes a flow on the return address.
     *
     * @param ServerRequestInterface $request The return request.
     *
     * @return ResponseInterface A redirect to the target, or to the sign-in page with a message.
     */
    public function complete(ServerRequestInterface $request): ResponseInterface
    {
        $site = $this->site->currentSite();
        try {
            $connection = $this->settings->connection();
            if ($connection === null) {
                return $this->responses->toSignInPage($site, UserMessage::SignInUnavailable);
            }
            try {
                $verified = $this->flows->complete($connection, $request);
            } catch (FlowRestart $restart) {
                // Tuurio refused `profile`: the same flow begins once more without it, and the
                // administrators learn of it (ANF-KERN-301, ANF-KERN-143).
                $this->logger->notice('tuurio-id.sign-in.profile-refused', ['purpose' => $restart->context->purpose->value]);
                $this->noteProfile(\false);
                return $this->responses->redirect($restart->start->authorizationUrl, [$restart->start->bindingCookie]);
            } catch (OidcFailure $failure) {
                return $this->failed($site, $failure);
            } catch (FlowInterrupted $interrupted) {
                // The flow is known: its unexpected failure also goes to the area it began on
                // (ANF-KERN-138 (1)).
                $site = $interrupted->context->site;
                throw $interrupted->getPrevious() ?? $interrupted;
            }
            // From here on every answer, an unexpected failure included, goes to the area the flow began
            // on (ANF-KERN-138 (1)).
            $site = $verified->context->site;
            if (!$verified->context->withoutProfile) {
                // Tuurio issued tokens for `profile`, whatever the purpose: it is switched on again
                // (ANF-KERN-143).
                $this->noteProfile(\true);
            }
            return match ($verified->context->purpose) {
                FlowPurpose::SignIn => $this->signIn($verified->context->site, $verified, $request),
                FlowPurpose::SessionCheck => $this->websiteSessions->completeCheck($verified),
                FlowPurpose::OwnAdminLink => $this->ownAdminLink->complete($verified),
                FlowPurpose::Reauthentication => $this->criticalOperations?->complete($verified, $request) ?? throw new \LogicException('A renewed sign-in returned, but no critical operations are wired'),
                FlowPurpose::RenewedSignIn => $this->renewedSignIns?->complete($verified) ?? $this->responses->toSignInPage($site, UserMessage::SignInFailed),
                FlowPurpose::TestSignIn => $this->testSignIn?->complete($verified) ?? $this->responses->toSignInPage($site, UserMessage::SignInFailed),
                FlowPurpose::TenantChange => $this->tenantChange?->complete($verified, $request) ?? $this->responses->toSignInPage($site, UserMessage::SignInFailed),
            };
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-in.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->toSignInPage($site, UserMessage::SignInFailed);
        }
    }
    /**
     * Turns a verified sign-in into a website session.
     *
     * @param SiteAddress            $site     The area the flow began on, recorded with it.
     * @param VerifiedSignIn         $verified The completed flow.
     * @param ServerRequestInterface $request  The return request, for a fresh sign-in.
     *
     * @return ResponseInterface The redirect to the target, to Tuurio for a fresh sign-in, or to the
     *                           sign-in page with a message.
     *
     * @throws \RuntimeException If the host fails; a session created by this call is ended first. If the
     *                           host also fails to end it, the session stays; every later request checks
     *                           link, connection, lock and limits again, so only the comparison of
     *                           backend access while the session began is lost. This residual case is
     *                           accepted.
     */
    private function signIn(SiteAddress $site, VerifiedSignIn $verified, ServerRequestInterface $request): ResponseInterface
    {
        $identity = $verified->identity;
        $context = $verified->context;
        $logContext = ['issuer' => $identity->tuurioAccount->issuer->value, 'subject' => $identity->tuurioAccount->subject, 'pool' => $context->pool];
        // Before any account is looked up, created or linked: the Tuurio account must be the one
        // whose address was entered, else the person chooses (ANF-KERN-315).
        $hint = $context->values[self::HINT] ?? null;
        if (is_string($hint) && $hint !== '' && self::normalised($identity->email ?? '') !== $hint) {
            return $this->otherAccountSignedIn($site, $verified, $request, $hint, $logContext);
        }
        $account = $this->links->accountFor($identity->tuurioAccount, $context->pool);
        if ($account === null && $this->signInAccounts !== null) {
            $decision = $this->signInAccounts->forUnlinked($verified, $request);
            $account = $decision->account;
            if ($decision->continueInForm) {
                // Back into the registration form the sign-in began in; its target was checked when the
                // flow began (UC-10 step 3, ANF-KERN-144).
                $this->logger->info('tuurio-id.sign-in.continues-in-form', $logContext);
                return $this->responses->redirect($context->target);
            }
            if ($account === null) {
                $this->logger->notice('tuurio-id.sign-in.not-linked', ['reason' => 'Tuurio account is not linked'] + $logContext);
                return $this->responses->toSignInPage($site, $decision->message ?? UserMessage::SignInNotPossible);
            }
        }
        if ($account === null) {
            $this->logger->notice('tuurio-id.sign-in.refused', ['reason' => 'Tuurio account is not linked'] + $logContext);
            return $this->responses->toSignInPage($site, UserMessage::SignInNotPossible);
        }
        $logContext['account'] = $account->id;
        $status = $this->accounts->status($account);
        if (!$status->isUsable()) {
            // The core learns of the lock now: the account's other sessions end too (ANF-KERN-132).
            AccountSessions::endAll($this->sessions, $account);
            $this->logger->notice('tuurio-id.sign-in.refused', ['reason' => 'website account missing or locked'] + $logContext);
            return $this->responses->toSignInPage($site, UserMessage::SignInNotPossible);
        }
        if (!$this->connectionUnchanged($verified)) {
            $this->logger->notice('tuurio-id.sign-in.refused', ['reason' => 'connection changed while the code was redeemed'] + $logContext);
            return $this->responses->toSignInPage($site, UserMessage::SignInExpired);
        }
        $admission = $this->signInAccounts?->admission($account, $verified);
        if ($admission !== null) {
            $this->logger->notice('tuurio-id.sign-in.refused', ['reason' => 'account is no member of the area'] + $logContext);
            return $this->responses->toSignInPage($site, $admission);
        }
        $maxSeconds = $this->settings->sessionLimits($status->backendAccess)->maxSeconds;
        if ($this->clock->now() - $identity->authTime >= $maxSeconds) {
            return $this->freshSignIn($site, $verified, $request, $maxSeconds, $logContext);
        }
        [$refused, $statusAfter] = $this->startSession($account, $status, $identity, $verified->connection, $logContext);
        if ($refused !== null) {
            return $this->responses->toSignInPage($site, $refused);
        }
        $this->logger->info('tuurio-id.sign-in.completed', $logContext);
        $this->signInAccounts?->afterSession($account, $verified);
        // The target was checked when the flow began, against the website address on which the
        // sign-in began; the return may arrive through another area of the same host (ANF-KERN-138).
        // Without a target of its own, the kind of account decides, with its backend access as read
        // after the session began (ANF-KERN-312).
        return $this->responses->redirect($this->targetOf($context, $statusAfter->backendAccess));
    }
    /**
     * Begins the session through Tuurio for an account another extension created from its registration
     * form after a sign-in with Tuurio, and links it first.
     *
     * Use case UC-10 steps 7 and 8, F10 (ANF-KERN-145, ANF-WP-513): the binding calls it once, in the
     * request in which the other extension created the account, and keeps that extension from signing
     * the person in itself. The session begins with the same checks as every sign-in: the account usable,
     * the connection unchanged, the sign-in not older than the session limit, no logout of this Tuurio
     * session meanwhile. If one of them fails, the account stays linked and the person is not signed in.
     *
     * @param ServerRequestInterface $request The request of the form.
     * @param AccountRef             $account The account the other extension created in this request.
     *
     * @return string One of {@see FormRegistrationLink::LINKED} (linked and signed in through Tuurio),
     *                {@see FormRegistrationLink::PENDING} ("link pending" in the waiting room),
     *                {@see FormRegistrationLink::NONE} (the form was sent without Tuurio), or
     *                {@see self::FORM_LINKED_ONLY} (linked, but no session began).
     *
     * @throws \RuntimeException If the store or the host fails; the account then stays "link pending" or
     *                           linked without a session.
     */
    public function completeFormRegistration(ServerRequestInterface $request, AccountRef $account): string
    {
        $result = $this->formRegistrations?->link($request, $account) ?? FormRegistrationLink::none();
        if ($result->outcome !== FormRegistrationLink::LINKED || $result->identity === null || $result->connection === null) {
            return $result->outcome;
        }
        $identity = $result->identity;
        $logContext = ['issuer' => $identity->tuurioAccount->issuer->value, 'subject' => $identity->tuurioAccount->subject, 'pool' => $account->pool, 'account' => $account->id];
        $status = $this->accounts->status($account);
        if (!$status->isUsable() || !$this->connectionIs($result->connection) || $this->clock->now() - $identity->authTime >= $this->settings->sessionLimits($status->backendAccess)->maxSeconds) {
            $this->logger->notice('tuurio-id.sign-in.form-without-session', ['reason' => 'account, connection or age of the sign-in does not allow a session'] + $logContext);
            return self::FORM_LINKED_ONLY;
        }
        [$refused] = $this->startSession($account, $status, $identity, $result->connection, $logContext);
        if ($refused !== null) {
            return self::FORM_LINKED_ONLY;
        }
        $this->logger->info('tuurio-id.sign-in.completed', ['way' => 'form registration'] + $logContext);
        return FormRegistrationLink::LINKED;
    }
    /**
     * Begins a session through Tuurio and checks after it began that nothing changed meanwhile.
     *
     * The one way a session through Tuurio begins: the record is stored, then link,
     * account, backend access, duration and connection are read again, and a logout of this Tuurio session
     * meanwhile ends it again (ANF-KERN-201, ANF-KERN-207). A block of the binding switched on while the
     * session began ends it as well (ANF-KERN-142; requirement of the bindings such as ANF-WP-210).
     *
     * @param AccountRef           $account    The linked account.
     * @param AccountStatus        $status     Its status as read before.
     * @param IdentityClaims       $identity   The verified sign-in.
     * @param Connection           $connection The connection it was verified with.
     * @param array<string, string> $logContext Tuurio account, pool and account for the log.
     *
     * @return array{0: UserMessage|null, 1: AccountStatus} The message if the session was ended again,
     *         otherwise null; and the status as read after the session began.
     *
     * @throws \RuntimeException If the host fails; a session created by this call is ended first.
     */
    private function startSession(AccountRef $account, AccountStatus $status, IdentityClaims $identity, Connection $connection, array $logContext): array
    {
        $record = SessionRecord::begin($identity, $this->clock->now());
        $sessionId = $this->sessions->start($account, $record->encode(), $record->lookupKeys($account));
        try {
            $statusAfter = $this->accounts->status($account);
            $unchanged = $this->links->isLinked($account, $identity->tuurioAccount) && $statusAfter->isUsable() && $statusAfter->backendAccess === $status->backendAccess && $this->clock->now() - $identity->authTime < $this->settings->sessionLimits($statusAfter->backendAccess)->maxSeconds && $this->connectionIs($connection);
            $loggedOut = $this->markers->covers($identity->tuurioAccount, $identity->sessionId, $identity->issuedAt, $record->lineage);
            $tooLate = LogoutMarkers::tooOldToBegin($identity->issuedAt, $this->clock->now());
            $blocked = $this->flows->blocks(FlowPurpose::SignIn);
        } catch (\Throwable $failure) {
            $this->sessions->end($sessionId);
            throw $failure;
        }
        if (!$unchanged) {
            $this->sessions->end($sessionId);
            if (!$statusAfter->isUsable()) {
                AccountSessions::endAll($this->sessions, $account);
            }
            $this->logger->warning('tuurio-id.sign-in.safety-stop', ['reason' => 'link, account, backend access, duration or connection changed while the session began'] + $logContext);
            return [UserMessage::SignInNotPossible, $statusAfter];
        }
        if ($blocked) {
            $this->sessions->end($sessionId);
            $this->logger->warning('tuurio-id.sign-in.safety-stop', ['reason' => 'the binding reported a block of the sign-in while the session began'] + $logContext);
            return [UserMessage::UserLimitReached, $statusAfter];
        }
        if ($loggedOut) {
            $this->sessions->end($sessionId);
            $this->logger->notice('tuurio-id.sign-in.ended-by-logout', ['reason' => 'the sessions of this Tuurio session or account were ended while the session began'] + $logContext);
            return [UserMessage::SignInCancelled, $statusAfter];
        }
        if ($tooLate) {
            $this->sessions->end($sessionId);
            $this->logger->notice('tuurio-id.sign-in.ended-too-late', ['reason' => 'the sign-in took longer than a logout mark is sure to last'] + $logContext);
            return [UserMessage::SignInExpired, $statusAfter];
        }
        return [null, $statusAfter];
    }
    /**
     * Tells whether the stored connection is the given one.
     *
     * @param Connection $connection The connection a sign-in was verified with.
     *
     * @return bool True if the website is still connected with it.
     */
    private function connectionIs(Connection $connection): bool
    {
        $current = $this->settings->connection();
        return $current !== null && $current->equals($connection);
    }
    /**
     * Returns the choice the sign-in page shows after a sign-in with another account than the address
     * entered, for this browser (ANF-KERN-315).
     *
     * @param ServerRequestInterface $request The request of the sign-in page.
     *
     * @return OtherAccountChoice|null The two addresses, or null if this browser has no such choice.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function otherAccount(ServerRequestInterface $request): ?\TuurioId\Core\Session\Api\OtherAccountChoice
    {
        $entry = $this->choiceOf($request);
        return $entry === null ? null : new \TuurioId\Core\Session\Api\OtherAccountChoice($entry['entered'], $entry['tuurio']);
    }
    /**
     * Carries out one of the two ways of the choice: a new, complete sign-in (UC-12), with the target
     * of the sign-in that led to the choice; the choice is used up.
     *
     * @param ServerRequestInterface $request        The form submission of the sign-in page.
     * @param bool                   $anotherAccount False to continue with the account signed in at
     *                                               Tuurio (no `login_hint`); true to sign in with
     *                                               another account (`login_hint` of the address
     *                                               entered and `prompt=login`).
     *
     * @return ResponseInterface The redirect to Tuurio, or to the sign-in page with a message if this
     *                           browser has no choice any more.
     */
    public function resolveOtherAccount(ServerRequestInterface $request, bool $anotherAccount): ResponseInterface
    {
        $site = $this->site->currentSite();
        try {
            $entry = $this->choiceOf($request);
            $binding = BrowserBinding::fromRequest($request);
            if ($entry === null || $binding === null) {
                return $this->responses->toSignInPage($site, UserMessage::SignInExpired);
            }
            $this->choices->delete(self::CHOICE_PREFIX . BrowserBinding::fingerprint($binding));
            $connection = $this->settings->connection();
            if ($connection === null) {
                return $this->responses->toSignInPage($site, UserMessage::SignInUnavailable);
            }
            $target = $entry['landing'] ? null : $entry['target'];
            $hint = $anotherAccount ? $entry['entered'] : null;
            try {
                $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::SignIn, $site, $target, $this->site->accountPool(), $hint, $this->site->pageLanguage(), \false, self::startValues($site, $target, $hint, $entry['entry']), null, $anotherAccount), $request);
            } catch (OidcFailure $failure) {
                $this->logger->warning('tuurio-id.sign-in.not-started', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage()]);
                return $this->responses->toSignInPage($site, $failure->userMessage());
            }
            return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-in.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->toSignInPage($site, UserMessage::SignInFailed);
        }
    }
    /**
     * Refuses a sign-in whose Tuurio account is not the one of the address entered: no session, no
     * account and no link; the tokens of the return are not used further. The choice is kept for this
     * browser, and the sign-in page offers the two ways (ANF-KERN-315).
     *
     * @param SiteAddress            $site       The area the flow began on.
     * @param VerifiedSignIn         $verified   The completed flow.
     * @param ServerRequestInterface $request    The return request, with the browser's binding.
     * @param string                 $hint       The address entered, normalised.
     * @param array<string, string>  $logContext Tuurio account and pool for the log.
     *
     * @return ResponseInterface The redirect to the sign-in page with {@see UserMessage::SignInOtherAccount}.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function otherAccountSignedIn(SiteAddress $site, VerifiedSignIn $verified, ServerRequestInterface $request, string $hint, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.sign-in.other-account', ['reason' => 'the Tuurio account is not the one of the address entered'] + $logContext);
        $binding = BrowserBinding::fromRequest($request);
        if ($binding === null) {
            return $this->responses->toSignInPage($site, UserMessage::SignInExpired);
        }
        $choice = ['entered' => $hint, 'tuurio' => self::normalised($verified->identity->email ?? ''), 'target' => $verified->context->target, 'landing' => ($verified->context->values[self::LANDING] ?? null) === '1'];
        $entry = $verified->context->values[EntryPointInfo::FLOW_VALUE] ?? null;
        if (is_string($entry)) {
            $choice['entry'] = $entry;
        }
        $this->choices->put(self::CHOICE_PREFIX . BrowserBinding::fingerprint($binding), StrictJson::encode($choice), self::CHOICE_SECONDS);
        return $this->responses->toSignInPage($site, UserMessage::SignInOtherAccount);
    }
    /**
     * Reads the choice of this browser.
     *
     * @param ServerRequestInterface $request The request.
     *
     * @return array{entered: string, tuurio: string, target: string, landing: bool, entry: string|null}|null The
     *         entry, or null; the entry point the first flow began at goes on with the new one
     *         (ANF-KERN-144).
     *
     * @throws \RuntimeException If the store fails.
     */
    private function choiceOf(ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        $stored = $binding === null ? null : $this->choices->get(self::CHOICE_PREFIX . BrowserBinding::fingerprint($binding));
        if ($stored === null) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            $entered = StrictJson::requiredString($entry, 'entered');
            $tuurio = StrictJson::requiredString($entry, 'tuurio');
            $target = StrictJson::requiredString($entry, 'target');
            $landing = StrictJson::optionalBool($entry, 'landing') ?? \false;
            $point = StrictJson::optionalString($entry, 'entry');
        } catch (InvalidInput) {
            return null;
        }
        return ['entered' => $entered, 'tuurio' => $tuurio, 'target' => $target, 'landing' => $landing, 'entry' => $point];
    }
    /**
     * Returns the values a sign-in flow begins with: the mark of a sign-in without a target of its own
     * (ANF-KERN-312) and the address sent as `login_hint`, normalised (ANF-KERN-315).
     *
     * @param SiteAddress $site      The area the flow begins on.
     * @param string|null $target    The target, or null.
     * @param string|null $loginHint The address entered, or null.
     * @param string|null $entry     The entry point, or null; kept only in the form of an identifier
     *                               (ANF-KERN-144).
     *
     * @return array<string, string> The values.
     */
    private static function startValues(SiteAddress $site, ?string $target, ?string $loginHint, ?string $entry = null): array
    {
        $values = $target === null || !$site->contains($target) ? [self::LANDING => '1'] : [];
        if ($entry !== null && preg_match(EntryPointInfo::ID_PATTERN, $entry) === 1) {
            $values[EntryPointInfo::FLOW_VALUE] = $entry;
        }
        $hint = self::normalised($loginHint ?? '');
        if ($hint !== '' && strlen($hint) <= 254 && preg_match('/^[^\x00-\x20\x7F]+$/Du', $hint) === 1) {
            $values[self::HINT] = $hint;
        }
        return $values;
    }
    /**
     * Returns an address as the comparison reads it: without spaces at the edges and in lower case.
     *
     * @param string $email The address.
     *
     * @return string The normalised address.
     */
    private static function normalised(string $email): string
    {
        return strtolower(trim($email));
    }
    /**
     * Returns where a completed sign-in leads.
     *
     * @param FlowContext $context       The flow.
     * @param bool        $backendAccess True if the account has backend access, as read after the
     *                                   session began.
     *
     * @return string The target of the flow; for a flow without a target of its own the binding's
     *                page for the kind of account, or the home page without the binding's pages.
     */
    private function targetOf(FlowContext $context, bool $backendAccess): string
    {
        if (($context->values[self::LANDING] ?? null) !== '1' || $this->landings === null) {
            return $context->target;
        }
        $landing = $backendAccess ? $this->landings->backendLanding() : $this->landings->accountLanding();
        // Only a page of the website on which the sign-in began (ANF-KERN-312).
        return $context->site->contains($landing) ? $landing : $context->target;
    }
    /**
     * Asks Tuurio once for a fresh sign-in, because the last one is older than the session limit.
     *
     * @param SiteAddress            $site       The website address.
     * @param VerifiedSignIn         $verified   The completed flow.
     * @param ServerRequestInterface $request    The return request, for the binding cookie.
     * @param positive-int           $maxSeconds The maximum session duration of the account.
     * @param array<string, string>  $logContext Tuurio account, pool and website account for the log.
     *
     * @return ResponseInterface The redirect to Tuurio with `prompt=login` and `max_age`; or, if the
     *                           flow was already such a fresh sign-in, to the sign-in page with a
     *                           message, so no loop arises.
     */
    private function freshSignIn(SiteAddress $site, VerifiedSignIn $verified, ServerRequestInterface $request, int $maxSeconds, array $logContext): ResponseInterface
    {
        $context = $verified->context;
        if (($context->values['fresh'] ?? null) === '1') {
            $this->logger->notice('tuurio-id.sign-in.refused', ['reason' => 'Tuurio sign-in older than the session limit, also after asking for a fresh one'] + $logContext);
            return $this->responses->toSignInPage($site, UserMessage::SignInFailed);
        }
        try {
            $start = $this->flows->start(
                $verified->connection,
                // The fresh sign-in continues the same sign-in, so a restart without `profile` stays
                // the only one (ANF-KERN-301).
                new FlowRequest(FlowPurpose::SignIn, $site, $context->target, $context->pool, null, $context->language, \false, ['fresh' => '1'] + array_intersect_key($context->values, [self::LANDING => \true, self::HINT => \true, EntryPointInfo::FLOW_VALUE => \true]), $maxSeconds, \false, $context->withoutProfile),
                $request
            );
        } catch (OidcFailure $failure) {
            $this->logger->warning('tuurio-id.sign-in.not-started', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage()] + $logContext);
            return $this->responses->toSignInPage($site, $failure->userMessage());
        }
        $this->logger->info('tuurio-id.sign-in.fresh-sign-in-requested', $logContext);
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Notes a refusal of `profile`, or a return for which Tuurio granted it, in the notices.
     *
     * The sign-in never depends on the notices: a failure of the store is logged with its class only.
     *
     * @param bool $granted True for a verified return of a flow that asked for `profile`; false for a
     *                      refusal that restarts the flow without it.
     */
    private function noteProfile(bool $granted): void
    {
        try {
            $granted ? $this->profile?->granted() : $this->profile?->refused();
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.profile.failed', ['failure' => $failure::class]);
        }
    }
    /**
     * Tells whether the website's connection is still the one the flow ran with.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return bool True if tenant domain and client ID are unchanged, read now.
     *
     * @phpstan-impure
     */
    private function connectionUnchanged(VerifiedSignIn $verified): bool
    {
        $connection = $this->settings->connection();
        return $connection !== null && $connection->equals($verified->connection);
    }
    /**
     * Answers a failed flow.
     *
     * @param SiteAddress $site    The area of the request, used only if the flow is unknown.
     * @param OidcFailure $failure The failure.
     *
     * @return ResponseInterface The redirect.
     */
    private function failed(SiteAddress $site, OidcFailure $failure): ResponseInterface
    {
        $site = $failure->context->site ?? $site;
        $this->logger->notice('tuurio-id.sign-in.failed', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage(), 'error' => $failure->providerError]);
        if ($failure->context?->purpose === FlowPurpose::SessionCheck) {
            return $this->websiteSessions->failedCheck($failure);
        }
        if ($failure->context?->purpose === FlowPurpose::OwnAdminLink) {
            return $this->ownAdminLink->failed($failure);
        }
        if ($failure->context?->purpose === FlowPurpose::Reauthentication && $this->criticalOperations !== null) {
            return $this->criticalOperations->failed($failure);
        }
        if ($failure->context?->purpose === FlowPurpose::RenewedSignIn && $this->renewedSignIns !== null) {
            return $this->renewedSignIns->failed($failure);
        }
        if ($failure->context?->purpose === FlowPurpose::TenantChange && $this->tenantChange !== null) {
            return $this->tenantChange->failed($failure);
        }
        if ($failure->context?->purpose === FlowPurpose::TestSignIn && $this->testSignIn !== null) {
            return $this->testSignIn->failed($failure);
        }
        // A return that fits no flow (a used, unknown, missing or doubled `state`) while this session
        // has an attempt of linking its own account goes to that attempt's page with the message that
        // it could not be matched (UC-08 F8); the code is never redeemed.
        if ($failure->context === null && $this->sessions->current() !== null) {
            $stray = $this->ownAdminLink->strayReturn();
            if ($stray !== null) {
                return $stray;
            }
        }
        if ($failure->context === null && $failure->kind === FailureKind::Expired && $this->sessions->current() !== null) {
            // A used or unknown flow while a session runs: nothing is accepted again, and no message
            // suggests a failed sign-in.
            return $this->responses->redirect($site->homeUrl);
        }
        return $this->responses->toSignInPage($site, $failure->userMessage());
    }
}

<?php

/**
 * Checks the website sessions that began through Tuurio, on every request.
 *
 * Use case UC-12. Requirements ANF-KERN-204 (an ended session is invalid on the server),
 * ANF-KERN-206 (maximum duration from `auth_time` and inactivity limit, separately for accounts with
 * and without backend access), ANF-KERN-207 (check at Tuurio with `prompt=none` on the next simple page
 * view after the interval, never on a form; same `sub`: the session continues with a new identifier;
 * refusal, also `invalid_grant` for an account that is not active: it ends for every account of the
 * person; Tuurio unreachable or any other failure: it continues), ANF-KERN-201,
 * ANF-KERN-132 (a locked or missing account's sessions end on every device), ANF-KERN-136 and ANF-KERN-142 (before a session
 * continues, link, account, limits and connection are read fresh; after it was renewed, they are read
 * again) and ANF-KERN-141 (4) (a failed check applies to all website accounts of the Tuurio account). A
 * session that a mark covers ends (ANF-KERN-136, ANF-KERN-204).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\SignInAccounts;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Session\Internal\AccountSessions;
use TuurioId\Core\Session\Internal\LogoutMarkers;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SessionLimits;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Applies the limits and the check at Tuurio to the session of the current request.
 *
 * The limits are computed from today's settings and today's backend access at every request, so a
 * shortened limit or a new backend access applies at once. A check at Tuurio that
 * began but did not return, for example because the browser could not reach Tuurio, is not started
 * again for {@see self::CHECK_RETRY_SECONDS}; the session continues meanwhile, as ANF-KERN-207
 * requires for an unreachable Tuurio. The last activity is written at most once a minute, and at
 * least ten times within the inactivity limit, so the limit ends a session at most a tenth of it early
 * and never because a write was saved ({@see self::activityWriteSeconds()}). A mark that covers the
 * session ends it on its next request ({@see LogoutMarkers}). An end of sessions that happens while a
 * check renews the session may find the old identifier only; the renewal therefore looks for a
 * covering mark after its write and ends the renewed session itself; it ends it as
 * well if the new ID token is too old by then for such a mark to be sure to exist, because the check
 * hung ({@see LogoutMarkers::tooOldToBegin()}).
 *
 * A session continues only while the link of its account is intact in both directions, the website's
 * tenant domain is still the one the session began under, the account exists and is not locked and
 * the limits hold, all read at the moment of the request ({@see self::continuation()}). A check at Tuurio
 * that returns renews the session only if this still holds and the connection is
 * the one the check ran with; after the renewal all of it is read again, and on a deviation the
 * renewed session ends and a safety stop is logged (ANF-KERN-142).
 *
 * One rule settles every outcome of a check: the check carries the Tuurio account it
 * began for, and only an unambiguous answer about that person ends sessions: a refusal at the return
 * (`login_required` and the like), `access_denied`, Tuurio's `invalid_grant` when the code is redeemed
 * (Tuurio issues no token for an account that is not active, TUU-040, TUU-048), or an ID token of
 * another Tuurio account. Such an answer ends the sessions of every account of that Tuurio account, in
 * all pools (ANF-KERN-141 (4)), also when another check has renewed the session under a new identifier
 * meanwhile or the session has ended. Every other failure counts like an unreachable Tuurio: the session
 * continues, and the next check follows after {@see self::CHECK_RETRY_SECONDS}.
 *
 * Module description: see {@see SessionModule}.
 */
final class WebsiteSessions
{
    /**
     * Seconds after an unfinished check before the next one may begin.
     */
    public const CHECK_RETRY_SECONDS = 300;
    /**
     * Longest time in seconds between two writes of the last activity; shorter where the inactivity
     * limit is short.
     */
    public const ACTIVITY_WRITE_SECONDS = 60;
    /**
     * Tuurio's answers to `prompt=none` that mean the Tuurio sign-in no longer holds.
     */
    private const REFUSALS = ['login_required', 'interaction_required', 'consent_required', 'account_selection_required', 'access_denied'];
    /**
     * Why a session cannot continue when its account is missing or locked; such an end reaches every
     * session of the account (ANF-KERN-132).
     */
    private const ACCOUNT_UNUSABLE = 'account missing or locked';
    /**
     * The marks that ends of sessions leave.
     */
    private readonly LogoutMarkers $markers;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the session checks.
     *
     * @param CoreSettings       $settings  The settings.
     * @param AuthorizationFlows $flows     Flows to Tuurio.
     * @param AccountDirectory   $accounts  The website's accounts.
     * @param HostSessions       $sessions  The host's sessions.
     * @param SiteContext        $site      The website and the current request.
     * @param ShortLivedStore    $store     Holds the marks.
     * @param CoreResponses      $responses Builder of redirects.
     * @param Clock              $clock     The clock.
     * @param LoggerInterface    $logger    The log.
     * @param AccountLinks       $links     Lookup of account links.
     * @param SignInAccounts|null $signInAccounts The account module, which reconciles the address after
     *                                            a renewal (ANF-KERN-207 (2)); null for none.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly SiteContext $site, ShortLivedStore $store, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, private readonly AccountLinks $links, private readonly ?SignInAccounts $signInAccounts = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->markers = new LogoutMarkers($store);
    }
    /**
     * Checks the session of the current request.
     *
     * @param ServerRequestInterface $request        The request.
     * @param bool                   $simplePageView True for a plain page view (GET of a page); false for
     *                                               form submissions and other requests, which never
     *                                               trigger the check at Tuurio.
     *
     * @return SessionCheck How the request continues.
     */
    public function check(ServerRequestInterface $request, bool $simplePageView): \TuurioId\Core\Session\Api\SessionCheck
    {
        $current = $this->sessions->current();
        if ($current === null) {
            return \TuurioId\Core\Session\Api\SessionCheck::none();
        }
        if ($current->record === null) {
            return \TuurioId\Core\Session\Api\SessionCheck::notThroughTuurio();
        }
        $emergency = EmergencySession::tryDecode($current->record);
        if ($emergency !== null) {
            return $this->checkEmergency($current, $emergency);
        }
        try {
            $record = SessionRecord::decode($current->record);
        } catch (InvalidInput) {
            return $this->end($current, 'record unreadable or of another format');
        }
        if ($this->markers->covers($record->tuurioAccount, $record->sid, $record->tokenIssuedAt, $record->lineage)) {
            return $this->end($current, 'logout mark covers the session');
        }
        $now = $this->clock->now();
        $limits = $this->continuation($current->account, $record, $now);
        if (is_string($limits)) {
            return $this->end($current, $limits);
        }
        $checkDue = $now - $record->lastCheck >= $limits->checkIntervalSeconds;
        $mayStart = $record->checkStartedAt === null || $now - $record->checkStartedAt >= self::CHECK_RETRY_SECONDS;
        if ($checkDue && $simplePageView && $mayStart) {
            $redirect = $this->startCheck($request, $current, $record, $now);
            if ($redirect !== null) {
                return \TuurioId\Core\Session\Api\SessionCheck::redirect($redirect);
            }
            return \TuurioId\Core\Session\Api\SessionCheck::valid($current->account);
        }
        if ($now - $record->lastActivity >= self::activityWriteSeconds($limits)) {
            $this->sessions->updateRecord($current->id, $record->touched($now)->encode());
        }
        return \TuurioId\Core\Session\Api\SessionCheck::valid($current->account);
    }
    /**
     * Reads when the person of a session last signed in at Tuurio.
     *
     * Use case UC-15, step 2; ANF-KERN-421 (a critical operation needs a renewed sign-in when the last
     * Tuurio sign-in, `auth_time`, is older than the deadline). A check with `prompt=none` keeps the
     * `auth_time` of the sign-in it renews, so this is the time the person last entered anything at
     * Tuurio.
     *
     * @param string|null $record The record of a host session.
     *
     * @return int|null The Unix time of the sign-in (`auth_time`), or null for a session that did not
     *                  begin through Tuurio, a session of the emergency access or an unreadable record.
     */
    public static function tuurioSignInTime(?string $record): ?int
    {
        if ($record === null || EmergencySession::tryDecode($record) !== null) {
            return null;
        }
        try {
            return SessionRecord::decode($record)->authTime;
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Completes a check at Tuurio that returned with a valid ID token.
     *
     * An ID token of another Tuurio account than the one the check began for ends the sessions of that
     * first account, whatever session the browser holds now. Otherwise only the session the check began
     * for is renewed; a session that another check renewed meanwhile, or that ended, stays as it is.
     *
     * A renewed session that a check after the write must end stays if the host fails to end it; every
     * later request checks link, connection, lock and limits again, so only the comparison of backend
     * access during the renewal is lost. This residual case is accepted.
     *
     * @param VerifiedSignIn $verified The completed flow of purpose {@see FlowPurpose::SessionCheck}.
     *
     * @return ResponseInterface The redirect to the page the check began on.
     */
    public function completeCheck(VerifiedSignIn $verified): ResponseInterface
    {
        $target = $this->target($verified->context->target);
        $person = $verified->context->values['person'] ?? null;
        if ($person === null) {
            return $this->responses->redirect($target);
        }
        if (SessionRecord::accountKey($verified->identity->tuurioAccount) !== $person) {
            $this->endPerson($person, 'check returned another Tuurio account');
            return $this->responses->redirect($target);
        }
        $current = $this->sessions->current();
        if ($current === null || $current->record === null || $current->id !== ($verified->context->values['session'] ?? null)) {
            return $this->responses->redirect($target);
        }
        try {
            $record = SessionRecord::decode($current->record);
        } catch (InvalidInput) {
            $this->end($current, 'record unreadable or of another format');
            return $this->responses->redirect($target);
        }
        if (!$record->tuurioAccount->equals($verified->identity->tuurioAccount)) {
            $this->end($current, 'session record names another Tuurio account than its check');
            return $this->responses->redirect($target);
        }
        $now = $this->clock->now();
        $backendAccess = $this->accounts->status($current->account)->backendAccess;
        $before = $this->continuation($current->account, $record, $now);
        if (is_string($before) || !$this->connectionUnchanged($verified)) {
            $this->end($current, is_string($before) ? $before : 'connection changed during the check');
            return $this->responses->redirect($target);
        }
        $renewed = $record->checked($verified->identity, $now);
        $renewedId = $this->sessions->renew($current->id, $renewed->encode(), $renewed->lookupKeys($current->account));
        try {
            $after = $this->continuation($current->account, $renewed, $this->clock->now(), $backendAccess);
            $connectionAfter = $this->connectionUnchanged($verified);
            $loggedOut = $this->markers->covers($renewed->tuurioAccount, $renewed->sid, $renewed->tokenIssuedAt, $renewed->lineage);
            $tooLate = LogoutMarkers::tooOldToBegin($renewed->tokenIssuedAt, $this->clock->now());
        } catch (\Throwable $failure) {
            $this->sessions->end($renewedId);
            throw $failure;
        }
        // A deviation comes first: a lock ends the account's sessions on every device, also when a mark
        // or the age limit would end the renewed session anyway (ANF-KERN-132).
        if (is_string($after) || !$connectionAfter) {
            $this->sessions->end($renewedId);
            if ($after === self::ACCOUNT_UNUSABLE) {
                AccountSessions::endAll($this->sessions, $current->account);
            }
            $this->logger->warning('tuurio-id.session.safety-stop', ['reason' => is_string($after) ? $after . ' while the session was renewed' : 'connection changed while the session was renewed', 'account' => $current->account->id, 'pool' => $current->account->pool]);
            return $this->responses->redirect($target);
        }
        if ($loggedOut) {
            $this->sessions->end($renewedId);
            $this->logger->info('tuurio-id.session.ended', ['reason' => 'logout mark covers the session renewed', 'account' => $current->account->id, 'pool' => $current->account->pool]);
            return $this->responses->redirect($target);
        }
        if ($tooLate) {
            $this->sessions->end($renewedId);
            $this->logger->info('tuurio-id.session.ended', ['reason' => 'the check took longer than a logout mark is sure to last', 'account' => $current->account->id, 'pool' => $current->account->pool]);
            return $this->responses->redirect($target);
        }
        $this->logger->info('tuurio-id.session.checked', ['account' => $current->account->id, 'pool' => $current->account->pool]);
        $this->signInAccounts?->afterSession($current->account, $verified);
        return $this->responses->redirect($target);
    }
    /**
     * Handles a check at Tuurio that failed.
     *
     * A refusal ends the sessions of the Tuurio account the check began for, whatever session the
     * browser holds now; every other failure leaves the sessions as they are (ANF-KERN-207).
     *
     * @param OidcFailure $failure The failure; its context is a flow of purpose
     *                             {@see FlowPurpose::SessionCheck}.
     *
     * @return ResponseInterface The redirect to the page the check began on.
     */
    public function failedCheck(OidcFailure $failure): ResponseInterface
    {
        $context = $failure->context;
        $target = $this->target($context?->target);
        $person = $context?->values['person'] ?? null;
        if ($person === null) {
            return $this->responses->redirect($target);
        }
        // Only an unambiguous answer about the person is a refusal. `invalid_grant` while the code is
        // redeemed means Tuurio was reached and issues no token, because the account is not active
        // (TUU-040, TUU-048). Every other failure, an invalid answer included, counts like an
        // unreachable Tuurio.
        $refused = $failure->kind === FailureKind::AccessDenied || $failure->kind === FailureKind::Cancelled && in_array($failure->providerError, self::REFUSALS, \true) || $failure->kind === FailureKind::Expired && $failure->providerError === 'invalid_grant';
        if ($refused) {
            $this->endPerson($person, 'Tuurio refused the check');
        }
        return $this->responses->redirect($target);
    }
    /**
     * Returns how long the last activity may stay unwritten.
     *
     * @param SessionLimits $limits Today's limits of the session.
     *
     * @return int {@see self::ACTIVITY_WRITE_SECONDS}, but at most a tenth of the inactivity limit and
     *             at least one second (ANF-KERN-202, ANF-KERN-206).
     */
    private static function activityWriteSeconds(SessionLimits $limits): int
    {
        if ($limits->idleSeconds === null) {
            return self::ACTIVITY_WRITE_SECONDS;
        }
        return max(1, min(self::ACTIVITY_WRITE_SECONDS, intdiv($limits->idleSeconds, 10)));
    }
    /**
     * Decides whether a session may continue, read at this moment.
     *
     * @param AccountRef    $account       The session's account.
     * @param SessionRecord $record        The session's record.
     * @param int           $now           The current time.
     * @param bool|null     $backendAccess The backend access the operation began with, if it must be
     *                                     unchanged (the check after renewing, ANF-KERN-136).
     *
     * @return SessionLimits|string Today's limits if the session may continue; otherwise why not: the
     *                              link is no longer intact, the website's tenant domain is another one
     *                              or none, the account is missing or locked, its backend access
     *                              changed, or a limit is reached.
     *
     * @phpstan-impure
     */
    private function continuation(AccountRef $account, SessionRecord $record, int $now, ?bool $backendAccess = null): SessionLimits|string
    {
        if (!$this->links->isLinked($account, $record->tuurioAccount)) {
            return 'link removed or changed';
        }
        $connection = $this->settings->connection();
        if ($connection === null || !$connection->issuer->equals($record->tuurioAccount->issuer->value)) {
            return 'tenant domain changed or connection removed';
        }
        $status = $this->accounts->status($account);
        if (!$status->isUsable()) {
            return self::ACCOUNT_UNUSABLE;
        }
        if ($backendAccess !== null && $status->backendAccess !== $backendAccess) {
            return 'backend access changed';
        }
        $limits = $this->settings->sessionLimits($status->backendAccess);
        if ($now - $record->authTime >= $limits->maxSeconds) {
            return 'maximum duration reached';
        }
        if ($limits->idleSeconds !== null && $now - $record->lastActivity >= $limits->idleSeconds) {
            return 'inactivity limit reached';
        }
        return $limits;
    }
    /**
     * Tells whether the website's connection is still the one a check ran with.
     *
     * @param VerifiedSignIn $verified The completed check.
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
     * Ends every session of a Tuurio account, in all pools.
     *
     * It first raises a mark on the account's key, at the clock tolerance ahead of now, and only then
     * looks the sessions up and ends them. A check that renews one of the sessions at the same moment
     * either renews before the look-up, and its new identifier is found, or looks for the mark after
     * its write and ends the renewed session itself (ANF-KERN-207, ANF-KERN-141 (4)).
     * The mark covers every ID token Tuurio issued up to then, so the person can sign in again only
     * about two minutes later, once Tuurio issues ID tokens after the mark; this wait is intended
     * behaviour.
     *
     * Accepted residual case: the mark lies the clock tolerance ahead of the core's clock. If Tuurio's
     * clock runs ahead by nearly the whole tolerance, and Tuurio issues the ID token of a check that
     * renews at the same moment after the mark, and that renewal writes its session after the look-up,
     * the token lies beyond the mark and the renewed session continues. It lasts at most until its next
     * check at Tuurio, due one check interval later ({@see CoreSettings::CHECK_INTERVAL_WITH_BACKEND},
     * {@see CoreSettings::CHECK_INTERVAL_WITHOUT_BACKEND}) at its next simple page view, where a refusal
     * ends it; a logout from Tuurio, the idle limit or the maximum duration end it earlier, and if
     * Tuurio is not reachable at that check, it runs until the maximum duration (ANF-KERN-207).
     *
     * @param string $accountKey The lookup key of the Tuurio account ({@see SessionRecord::accountKey()}),
     *                           carried by the check since it began.
     * @param string $reason     Why they end.
     *
     * @throws \RuntimeException If the store or the host fails; the sessions found so far stay ended.
     */
    private function endPerson(string $accountKey, string $reason): void
    {
        $this->markers->raiseFor($accountKey, $this->clock->now() + TokenRules::CLOCK_SKEW_SECONDS);
        $sessionIds = $this->sessions->findByLookupKey($accountKey);
        foreach ($sessionIds as $sessionId) {
            $this->sessions->end($sessionId);
        }
        $this->logger->info('tuurio-id.session.ended', ['reason' => $reason, 'sessions' => count($sessionIds)]);
    }
    /**
     * Begins a check at Tuurio.
     *
     * The flow carries the session it began for and the lookup key of its Tuurio account, so its
     * return can be judged without the session the browser holds by then.
     *
     * @param ServerRequestInterface $request The request of the page view.
     * @param HostSession            $current The session.
     * @param SessionRecord          $record  Its record.
     * @param int                    $now     The current time.
     *
     * @return ResponseInterface|null The redirect to Tuurio, or null if the check could not begin and
     *                                the session simply continues; an unexpected failure, for example
     *                                of the store, is logged with its class only (ANF-KERN-502).
     */
    private function startCheck(ServerRequestInterface $request, HostSession $current, SessionRecord $record, int $now): ?ResponseInterface
    {
        try {
            $this->sessions->updateRecord($current->id, $record->checkStarted($now)->encode());
            $connection = $this->settings->connection();
            if ($connection === null) {
                return null;
            }
            $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::SessionCheck, $this->site->currentSite(), (string) $request->getUri(), $current->account->pool, null, $this->site->pageLanguage(), \true, ['session' => $current->id, 'person' => SessionRecord::accountKey($record->tuurioAccount)]), $request);
        } catch (OidcFailure $failure) {
            $this->logger->notice('tuurio-id.session.check-not-started', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage()]);
            return null;
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.session.check-not-started', ['error' => $unexpected::class]);
            return null;
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Checks a session the emergency access opened.
     *
     * It continues only before the end of the emergency period and while its account exists, is not
     * locked and has backend access, read now (ANF-KERN-407). It is never checked at
     * Tuurio and never renewed: it did not begin there.
     *
     * @param HostSession      $current   The session.
     * @param EmergencySession $emergency Its record.
     *
     * @return SessionCheck Valid, or ended.
     */
    private function checkEmergency(HostSession $current, EmergencySession $emergency): \TuurioId\Core\Session\Api\SessionCheck
    {
        $status = $this->accounts->status($current->account);
        if (!$emergency->isRunning($this->clock->now())) {
            return $this->end($current, 'emergency access period ended');
        }
        if (!$status->isUsable() || !$status->backendAccess) {
            return $this->end($current, 'emergency access account missing, locked or without backend access');
        }
        return \TuurioId\Core\Session\Api\SessionCheck::valid($current->account);
    }
    /**
     * Ends a session and logs why.
     *
     * If the account is missing or locked, every session the core wrote for it ends, on every device
     * (ANF-KERN-132).
     *
     * @param HostSession $session The session.
     * @param string      $reason  Why it ends.
     *
     * @return SessionCheck The result {@see SessionCheck::STATE_ENDED}.
     */
    private function end(HostSession $session, string $reason): \TuurioId\Core\Session\Api\SessionCheck
    {
        $this->sessions->end($session->id);
        if ($reason === self::ACCOUNT_UNUSABLE) {
            AccountSessions::endAll($this->sessions, $session->account);
        }
        $this->logger->info('tuurio-id.session.ended', ['reason' => $reason, 'account' => $session->account->id, 'pool' => $session->account->pool]);
        return \TuurioId\Core\Session\Api\SessionCheck::ended();
    }
    /**
     * Returns the page a check returns to.
     *
     * @param string|null $target The target bound when the flow began, checked then against the
     *                            website address on which the check began (ANF-KERN-138 (1),
     *                            ANF-KERN-312).
     *
     * @return string The bound target, or the start page of the current website if no flow is known.
     */
    private function target(?string $target): string
    {
        return $target ?? $this->site->currentSite()->homeUrl;
    }
}

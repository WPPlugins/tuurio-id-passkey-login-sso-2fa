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
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Oidc\Api\OidcFailure;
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
     * Seconds the mark of a refused check lies ahead of the core's clock.
     *
     * The mark compares with the `iat` of Tuurio's ID tokens, so it lies ahead to cover an ID token
     * that Tuurio issued just before the refusal by a clock running slightly ahead. Every new sign-in
     * of the person is refused for this time ({@see \TuurioId\Core\Shared\Api\UserMessage::SignInJustSignedOut}), so it is kept
     * short: thirty seconds instead of the whole clock tolerance of the ID token check, decided by the
     * owner of the baseline until a mark that does not compare clocks replaces it (ANF-KERN-207,
     * ANF-KERN-141 (4)).
     */
    public const REFUSAL_MARK_SECONDS = 30;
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
        if ($this->markers->coversRecord($record)) {
            return $this->end($current, 'logout mark covers the session');
        }
        $now = $this->clock->now();
        $limits = $this->continuation($current->account, $record, $now);
        if (is_string($limits)) {
            return $this->end($current, $limits);
        }
        // New access data make the check due at once, whatever the interval (ANF-KERN-207 (6)).
        $checkDue = $now - $record->lastCheck >= $limits->checkIntervalSeconds || $record->setupId !== $this->settings->setupId();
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
     * Replaces the current session of an account by the session of a sign-in that just passed.
     *
     * Use case UC-01 error F8 (ANF-KERN-749 (f)): after the takeover of a new client, the session of the
     * acting administrator goes on as the session of the probe sign-in through that client, with a new
     * identifier and the identifier of the access data the takeover wrote, also where it began with the
     * website's own password. The account stays the same, so its limits apply as before; `auth_time` is
     * the one of the probe sign-in.
     *
     * The identifier is the takeover's own, never read again: if other access data were stored
     * meanwhile, the session does not claim them, and the check after new access data covers it at its
     * next request (ANF-KERN-207 (6)).
     *
     * @param AccountRef     $account  The account whose current session is replaced.
     * @param IdentityClaims $identity The checked claims of the probe sign-in.
     * @param string         $setupId  The identifier of the access data the takeover wrote.
     *
     * @return bool True if the session belonged to the account and the replacement stands. A mark
     *              covering either session or an expired probe ends the replacement (ANF-KERN-207).
     *
     * @throws \RuntimeException If the host fails.
     */
    public function replaceWith(AccountRef $account, IdentityClaims $identity, string $setupId): bool
    {
        $current = $this->sessions->current();
        if ($current === null || $current->account->pool !== $account->pool || $current->account->id !== $account->id) {
            return \false;
        }
        $previous = $current->record === null || EmergencySession::tryDecode($current->record) !== null ? null : SessionRecord::decode($current->record);
        $record = SessionRecord::begin($identity, $this->clock->now(), $setupId);
        $id = $this->sessions->renew($current->id, $record->encode(), $this->markers->lookupKeys($record, $account));
        try {
            $ended = $this->markers->coversRecord($record) || $previous !== null && $this->markers->coversRecord($previous) || LogoutMarkers::tooOldToBegin($record->tokenIssuedAt, $this->clock->now());
        } catch (\Throwable $failure) {
            $this->sessions->end($id);
            throw $failure;
        }
        if ($ended) {
            $this->sessions->end($id);
            $this->logger->info('tuurio-id.session.ended', ['reason' => 'logout or expired probe during client change']);
            return \false;
        }
        return \true;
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
            $this->endPerson($person, 'check returned another Tuurio account', $verified->context->values['session'] ?? null);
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
        // The check counts for the access data it began with; if others were taken over meanwhile,
        // the next simple page view checks again (ANF-KERN-207 (6)).
        $began = $verified->context->values['setup'] ?? '';
        $renewed = $record->checked($verified->identity, $now, preg_match(CoreSettings::SETUP_ID_PATTERN, $began) === 1 ? $began : null);
        $renewedId = $this->sessions->renew($current->id, $renewed->encode(), $this->markers->lookupKeys($renewed, $current->account));
        try {
            $after = $this->continuation($current->account, $renewed, $this->clock->now(), $backendAccess);
            $connectionAfter = $this->connectionUnchanged($verified);
            $loggedOut = $this->markers->coversRecord($renewed) || $this->markers->coversRecord($record);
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
            $this->endPerson($person, 'Tuurio refused the check', $context->values['session'] ?? null);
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
     * It first raises a mark on the account's key, {@see self::REFUSAL_MARK_SECONDS} ahead of now,
     * and only then looks the sessions up and ends them. A check that renews one of the sessions at
     * the same moment either renews before the look-up, and its new identifier is found, or looks for
     * the mark after its write and ends the renewed session itself (ANF-KERN-207, ANF-KERN-141 (4)).
     * The mark covers every ID token Tuurio issued up to then, so the person can sign in again only
     * about thirty seconds later, once Tuurio issues ID tokens after the mark; this wait is intended
     * behaviour, and the sign-in in between tells the person to wait.
     *
     * A continuation checks the previous record even when the new token lies beyond the mark.
     * This also applies to the probe replacing a session and to a rotation that keeps its record.
     * An independent sign-in after the wait has a separate lookup key during delayed cleanup.
     *
     * @param string $accountKey The lookup key of the Tuurio account ({@see SessionRecord::accountKey()}),
     *                           carried by the check since it began.
     * @param string $reason     Why they end.
     * @param string|null $original The session the host checked, for cleanup during a store outage.
     *
     * @throws \RuntimeException If the store or the host fails; the sessions found so far stay ended.
     */
    private function endPerson(string $accountKey, string $reason, ?string $original): void
    {
        $until = $this->clock->now() + self::REFUSAL_MARK_SECONDS;
        $known = $original === null ? [] : [$original];
        try {
            $this->markers->refuse($accountKey, $until);
        } catch (\RuntimeException $first) {
            $this->logger->warning('tuurio-id.session.refusal-retry', ['error' => $first::class]);
            // Only a list obtained before the wait ends is unambiguous without the mark.
            try {
                $known = array_unique(array_merge($known, $this->duringWait($accountKey, $until)));
            } catch (\RuntimeException $lookup) {
                $this->logger->error('tuurio-id.session.refusal-lookup-failed', ['error' => $lookup::class]);
            }
            try {
                // Raising the same mark is idempotent and cannot shorten a later refusal.
                $this->markers->refuse($accountKey, $until);
            } catch (\RuntimeException $failure) {
                $this->logger->error('tuurio-id.session.refusal-store-failed');
                foreach ($known as $id) {
                    $this->sessions->end($id);
                }
                foreach ($this->duringWait($accountKey, $until) as $id) {
                    $this->sessions->end($id);
                }
                throw $failure;
            }
        }
        if ($this->clock->now() > $until) {
            // A new sign-in after the wait but before the write could not see the mark. Do not
            // sweep it up. Leave the long-lived mark for continuations of older sessions.
            foreach ($known as $id) {
                $this->sessions->end($id);
            }
            $this->logger->info('tuurio-id.session.ended', ['reason' => $reason, 'sessions' => count($known)]);
            return;
        }
        $sessionIds = $this->sessions->findByLookupKey($accountKey);
        if ($this->clock->now() > $until) {
            if (!$this->markers->stillRefusing($accountKey, $until)) {
                return;
            }
            $later = $this->sessions->findByLookupKey(LogoutMarkers::laterSessionsKey($accountKey, $until));
            $sessionIds = array_diff($sessionIds, $later);
        }
        foreach ($sessionIds as $sessionId) {
            $this->sessions->end($sessionId);
        }
        $this->markers->finishRefusal($accountKey, $until);
        $this->logger->info('tuurio-id.session.ended', ['reason' => $reason, 'sessions' => count($sessionIds)]);
    }
    /**
     * Finds sessions that cannot be independent sign-ins after the wait (ANF-KERN-207).
     *
     * @param string      $accountKey The refused person's lookup key.
     * @param int         $until      End of the original wait on the website clock.
     *
     * @return list<string> The host's identifiers, or none if the lookup took too long.
     */
    private function duringWait(string $accountKey, int $until): array
    {
        if ($this->clock->now() > $until) {
            return [];
        }
        $ids = $this->sessions->findByLookupKey($accountKey);
        return $this->clock->now() <= $until ? $ids : [];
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
            // Read before the connection: a takeover in between leaves the check due once more.
            $setupId = $this->settings->setupId() ?? '';
            $connection = $this->settings->connection();
            if ($connection === null) {
                return null;
            }
            $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::SessionCheck, $this->site->currentSite(), (string) $request->getUri(), $current->account->pool, null, $this->site->pageLanguage(), \true, ['session' => $current->id, 'person' => SessionRecord::accountKey($record->tuurioAccount), 'setup' => $setupId]), $request);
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

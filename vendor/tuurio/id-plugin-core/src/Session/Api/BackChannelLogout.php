<?php

/**
 * The logout address: Tuurio reports from server to server that a Tuurio session ended.
 *
 * Use case UC-14, steps 1 to 5, errors F2 to F4. Requirements ANF-KERN-203 (with `sid` the sessions
 * of that Tuurio session end, with only `sub` all sessions of the Tuurio account at this tenant
 * domain; no matching session counts as success), ANF-KERN-204, ANF-KERN-310 (only a valid token
 * ends sessions; 200 only after they ended, otherwise 400; one `jti` takes effect once; every answer
 * with `Cache-Control: no-store`; only `POST`), ANF-KERN-433 (exactly one `logout_token`) and
 * ANF-KERN-136 (the logout makes a sign-in that runs at the same moment ineffective).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\FormRegistrations;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\LogoutTokens;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedLogout;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Session\Internal\LogoutMarkers;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Checks a logout token and ends the website sessions it names.
 *
 * The system binding routes `POST` requests to the configured logout address here, without running
 * {@see WebsiteSessions::check()} and without the browser's cookies, which a call from server to
 * server does not carry. Whether the call came over HTTPS the binding decides before, because only
 * the host knows its proxies.
 *
 * Order of the steps: the request (only `POST`, form-encoded, exactly one `logout_token`); the token
 * ({@see LogoutTokens::verify()}); a token already processed is answered with 200 and changes nothing; then
 * the lock of the token's key: if another call holds it, the answer is
 * 400 without any effect and Tuurio repeats the delivery, so two tokens for the same key, or two
 * deliveries of the same token, never work at the same time; under the lock the
 * token is looked up once more, then the logout mark is raised, which never lowers a newer mark, also
 * not when a call outlives its lock ({@see LogoutMarkers::record()}); then every session of the Tuurio
 * session, or of the Tuurio account, ends; only then is the token remembered, the lock given back and
 * 200 sent. If any of
 * these steps fails, for example because the host's database refuses to end a session, the answer is
 * 400 and the token is not remembered, so Tuurio's repetition ends the remaining sessions; the mark
 * stays and ends them on their next request meanwhile. Giving the lock back cannot
 * change the outcome any more: if it fails, the failure is logged and the answer stays as it is; the
 * lock then ends by itself after {@see LogoutMarkers::LOCK_SECONDS} (ANF-KERN-310).
 * The log names what was ended, never a reason that the token does not carry, and never the token.
 *
 * Module description: see {@see SessionModule}.
 */
final class BackChannelLogout
{
    /**
     * Largest request body read, in bytes; twice the longest token, for its form encoding.
     */
    public const MAX_BODY_BYTES = 32768;
    /**
     * The logout marks.
     */
    private readonly LogoutMarkers $markers;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the logout address.
     *
     * @param CoreSettings    $settings     The settings.
     * @param LogoutTokens    $logoutTokens Check and memory of logout tokens.
     * @param HostSessions    $sessions     The host's sessions.
     * @param ShortLivedStore $store        Holds the logout marks.
     * @param CoreResponses   $responses    Builder of the answers.
     * @param LoggerInterface $logger       The log.
     * @param (\Closure(TuurioAccountId): int)|null $signedOut Makes the running operations of the
     *                                                         Tuurio account the logout names void and
     *                                                         answers how many (ANF-KERN-136): the
     *                                                         open four-eyes requests and links of
     *                                                         the protection module.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly LogoutTokens $logoutTokens, private readonly HostSessions $sessions, ShortLivedStore $store, private readonly CoreResponses $responses, LoggerInterface $logger, private readonly ?\Closure $signedOut = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->markers = new LogoutMarkers($store);
    }
    /**
     * Answers a call to the logout address.
     *
     * @param ServerRequestInterface $request The call from Tuurio.
     *
     * @return ResponseInterface 200 if the named sessions have ended, 400 otherwise; both with
     *                           `Cache-Control: no-store` and without a body.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $token = $this->token($request);
            if ($token === null) {
                return $this->responses->status(400);
            }
            $connection = $this->settings->connection();
            if ($connection === null) {
                return $this->refused('the website is not connected');
            }
            try {
                $logout = $this->logoutTokens->verify($connection, $token);
            } catch (OidcFailure $failure) {
                // For a token meant for one other client ID, both client IDs go to the log, nothing of
                // the token itself (ANF-KERN-635, ANF-KERN-631); the diagnosis shows them (D15).
                $clients = $failure->otherClientId === null ? [] : ['client_id' => $failure->otherClientId, 'expected_client_id' => $connection->clientId];
                return $this->refused($failure->getMessage(), $failure->kind->value, $clients);
            }
            if ($this->logoutTokens->isProcessed($logout)) {
                $this->logger->info('tuurio-id.logout.repeated', $this->logContext($logout));
                return $this->responses->status(200);
            }
            if (!$this->markers->lock($logout)) {
                $this->logger->notice('tuurio-id.logout.busy', $this->logContext($logout));
                return $this->responses->status(400);
            }
            try {
                if ($this->logoutTokens->isProcessed($logout)) {
                    $this->logger->info('tuurio-id.logout.repeated', $this->logContext($logout));
                    return $this->responses->status(200);
                }
                $this->markers->record($logout);
                try {
                    $ended = $this->endSessions($logout);
                    // The running operations of the account become void too (ANF-KERN-136).
                    $voided = $logout->tuurioAccount === null || $this->signedOut === null ? 0 : ($this->signedOut)($logout->tuurioAccount);
                } finally {
                    // Neither a failed session cleanup nor a failed form mark may prevent the other.
                    // Either failure keeps delivery open for a retry.
                    $this->markers->recordForm($logout, FormRegistrations::SECONDS);
                }
                $this->logoutTokens->markProcessed($logout);
            } finally {
                $this->release($logout);
            }
            $this->logger->info('tuurio-id.logout.completed', ['sessions' => $ended, 'operations_void' => $voided] + $this->logContext($logout));
            return $this->responses->status(200);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.logout.failed', ['error' => $failure::class]);
            return $this->responses->status(400);
        }
    }
    /**
     * Reads the logout token from the request.
     *
     * @param ServerRequestInterface $request The call.
     *
     * @return string|null The token, or null if the request is not a form `POST` with exactly one
     *                     `logout_token`; the refusal is logged.
     */
    private function token(ServerRequestInterface $request): ?string
    {
        try {
            $token = FormFields::fromPost($request, ['logout_token'], self::MAX_BODY_BYTES)['logout_token'] ?? null;
        } catch (InvalidInput $invalid) {
            $this->refused($invalid->getMessage());
            return null;
        }
        if ($token === null || $token === '') {
            $this->refused('the request carries no logout_token');
            return null;
        }
        return $token;
    }
    /**
     * Ends every session the token names.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the host cannot end a session.
     */
    private function endSessions(VerifiedLogout $logout): int
    {
        $lookupKey = $logout->sessionId !== null ? SessionRecord::sessionKey($logout->issuer, $logout->sessionId) : SessionRecord::accountKey($logout->tuurioAccount ?? throw new InvalidInput('Logout names neither account nor session'));
        $sessionIds = $this->sessions->findByLookupKey($lookupKey);
        foreach ($sessionIds as $sessionId) {
            $this->sessions->end($sessionId);
        }
        return count($sessionIds);
    }
    /**
     * Logs a refused call and builds the answer.
     *
     * @param string                $reason  The failed check, without the token.
     * @param string|null           $kind    The kind of failure of the token check, if it came from
     *                                       there.
     * @param array<string, string> $clients The other and the expected client ID of a token meant for
     *                                       another client ID; empty otherwise.
     *
     * @return ResponseInterface The answer 400.
     */
    private function refused(string $reason, ?string $kind = null, array $clients = []): ResponseInterface
    {
        $this->logger->notice('tuurio-id.logout.rejected', ['reason' => $reason, 'kind' => $kind] + $clients);
        return $this->responses->status(400);
    }
    /**
     * Gives the lock of a token's key back, without changing the outcome of the call.
     *
     * The sessions have ended or the call failed before; neither may turn into its opposite because
     * the store fails now. The lock then ends by itself after {@see LogoutMarkers::LOCK_SECONDS}.
     *
     * @param VerifiedLogout $logout The checked token whose call holds the lock.
     */
    private function release(VerifiedLogout $logout): void
    {
        try {
            $this->markers->unlock($logout);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.logout.unlock-failed', ['error' => $failure::class] + $this->logContext($logout));
        }
    }
    /**
     * Returns what the log names about a token: tenant domain, account and session, nothing else.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return array<string, string|null> The log context.
     */
    private function logContext(VerifiedLogout $logout): array
    {
        return ['issuer' => $logout->issuer->value, 'subject' => $logout->tuurioAccount?->subject, 'by' => $logout->sessionId !== null ? 'sid' : 'sub'];
    }
}

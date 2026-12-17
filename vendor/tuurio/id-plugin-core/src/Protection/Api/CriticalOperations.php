<?php

/**
 * The one entrance for every critical operation: renewed sign-in, then approval, then the operation.
 *
 * Use case UC-15 (steps 1 to 5, errors F1 to F4), UC-02 step 2, UC-05 step 3, UC-06 step 4, UC-09 (a)
 * step 4, UC-20 step 3, UC-21 step 2, UC-24 step 5 and UC-25 step 1. Requirements ANF-KERN-421 (renewed
 * sign-in when `auth_time` is older than 5 minutes; the operation is kept meanwhile and continues
 * afterwards with a new session identifier; another person or a missing `auth_time` is refused and the
 * session stays; an account without a link can run no critical operation except linking itself after
 * the emergency access), ANF-KERN-422 (the list, extended by extensions, never shortened; operations of
 * the host system are bound in the same way), ANF-KERN-140 (2) (settings of the installation, the
 * tenant domain and removing the plugin only by administrators of the whole installation),
 * ANF-KERN-201, ANF-KERN-136 and ANF-KERN-427 (the core promises no more than "signed in again").
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Protects a critical operation of the core, of the host system or of an extension.
 *
 * The module that offers the operation, or the system binding for an operation of the host such as
 * removing the plugin or changing an administrator's role, registers a {@see CriticalOperationHandler}
 * once and, when the operation is asked for, checks its own form and calls {@see self::begin()} instead
 * of running it. The answer is a redirect: to Tuurio for the renewed sign-in, or to the return page with
 * a fixed message. The return from Tuurio reaches {@see self::complete()} or {@see self::failed()}
 * through the sign-in's return address ({@see \TuurioId\Core\Session\Api\SignIn::complete()}). The
 * operation itself runs only in {@see OperationRunner}, after the state it relies on was compared again.
 *
 * The acting account is read fresh at every step: it must exist, not be locked and have backend access,
 * and for the settings of the installation, the tenant domain and removing the plugin it must administer
 * the whole installation (ANF-KERN-140 (2)). The kept operation belongs to the session that asked for it
 * and lives as long as a flow to Tuurio; the return counts only for that session and that account, and
 * the session gets a new identifier before the operation continues (ANF-KERN-201). Every refusal leaves
 * the session as it is.
 *
 * Another module hooks a critical operation in the same way, for example a decision in the waiting room
 * or removing the link of an account with backend access ({@see CriticalOperation::LinkOrUnlinkBackendAccount}):
 * it registers once a handler whose {@see CriticalOperationHandler::state()} describes the entry or the
 * link as it is now and whose {@see CriticalOperationHandler::execute()} carries out the decision, and
 * when the administrator decides, it calls {@see self::begin()} with an {@see OperationRequest} whose
 * subject names the entry or the account and whose area is the area concerned (ANF-KERN-140). The
 * renewed sign-in, the four-eyes approval with its notifications and deadlines and the comparison of
 * the state then follow from this class; the module
 * itself never runs the decision directly. Example:
 *
 * ```php
 * $registry->registerCore(CriticalOperation::LinkOrUnlinkBackendAccount, $waitingRoomDecisions);
 * return $criticalOperations->begin($request, new OperationRequest(
 *     CriticalOperation::LinkOrUnlinkBackendAccount->value,
 *     'waiting-room:' . $entryId,
 *     ['entry' => $entryId, 'decision' => 'link_existing', 'account' => $accountId],
 *     UserMessage::CriticalOperationDone,
 *     [],
 *     $area,
 * ), $settingsPage);
 * ```
 *
 * Linking the own account ({@see CriticalOperation::LinkOwnAccount}) has its own way, for the first link
 * of the installation and for the new link after the emergency access alike: the page shows both
 * accounts and links only after the confirmation ({@see \TuurioId\Core\AccountLink\Api\OwnAdminLink};
 * ANF-KERN-118, ANF-KERN-408). The plugins register no handler for it here.
 *
 * Module description: see {@see ProtectionModule}.
 */
final class CriticalOperations
{
    /**
     * Lifetime of a kept operation: 30 minutes, as long as a flow to Tuurio.
     */
    public const PENDING_SECONDS = 1800;
    /**
     * Value of the flow that names this step.
     */
    public const STEP_OPERATION = 'operation';
    /**
     * Prefix of the keys of kept operations in the short-lived store.
     */
    private const KEY_PREFIX = 'tuurio-id:critical-operation:';
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the entrance.
     *
     * @param CriticalOperationRegistry $registry  The register of operations and handlers.
     * @param OperationRunner           $runner    Runs an operation after the checks.
     * @param RenewedSignIn             $renewed   The renewed sign-in.
     * @param AccountDirectory          $accounts  The website's accounts.
     * @param AccountLinks              $links     Lookup of account links.
     * @param HostSessions              $sessions  The host's sessions.
     * @param ShortLivedStore           $store     Holds the kept operations.
     * @param SiteContext               $site      The website and the current request.
     * @param CoreResponses             $responses Builder of redirects.
     * @param RandomSource              $random    Source of the keys of kept operations.
     * @param LoggerInterface           $logger    The log.
     * @param FourEyesApproval          $fourEyes  The four-eyes approval.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, private readonly \TuurioId\Core\Protection\Api\OperationRunner $runner, private readonly \TuurioId\Core\Protection\Api\RenewedSignIn $renewed, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly SiteContext $site, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, private readonly RandomSource $random, LoggerInterface $logger, private readonly \TuurioId\Core\Protection\Api\FourEyesApproval $fourEyes)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Asks for a critical operation.
     *
     * @param ServerRequestInterface $browser    The request of the browser, after the caller checked its
     *                                           own form.
     * @param OperationRequest       $request    What is to be done.
     * @param string                 $returnPage The page of this website to come back to.
     *
     * @return ResponseInterface The redirect to Tuurio for the renewed sign-in, or to the return page with
     *                           the outcome: {@see UserMessage::CriticalOperationDone}, or why nothing
     *                           was done.
     */
    public function begin(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\OperationRequest $request, string $returnPage): ResponseInterface
    {
        $target = $this->target($returnPage);
        $logContext = ['operation' => $request->operation, 'subject' => $request->subject];
        try {
            if (!$this->registry->isCritical($request->operation)) {
                return $this->refused($target, UserMessage::CriticalOperationFailed, 'operation is not registered as critical', $logContext);
            }
            $current = $this->sessions->current();
            if ($current === null) {
                return $this->refused($target, UserMessage::CriticalOperationNotAllowed, 'no session', $logContext);
            }
            $actor = $current->account;
            $logContext += ['account' => $actor->id, 'pool' => $actor->pool];
            $relink = $request->operation === \TuurioId\Core\Protection\Api\CriticalOperation::LinkOwnAccount->value;
            $refusal = $this->actorFailure($current, $request, $relink);
            if ($refusal !== null) {
                return $this->refused($target, $refusal[0], $refusal[1], $logContext);
            }
            $actorLink = $this->links->tuurioAccountFor($actor);
            if ($actorLink === null && !$relink) {
                return $this->refused($target, UserMessage::CriticalOperationNeedsLink, 'acting account has no link', $logContext);
            }
            $state = $this->runner->stateOf($request);
            if ($state === null) {
                return $this->refused($target, UserMessage::CriticalOperationFailed, 'operation has no handler', $logContext);
            }
            if ($actorLink === null || $this->renewed->isNeeded($current, \true, $relink)) {
                return $this->toTuurio($browser, $current, $request, $state, $target, $relink, $logContext);
            }
            return $this->proceed($browser, $request, $state, $actor, $actorLink, $target, $current->id, null);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected, $logContext);
        }
    }
    /**
     * Continues after a renewed sign-in returned with a checked ID token.
     *
     * A renewed sign-in of an approver or of a confirmation in another browser goes on to
     * {@see FourEyesApproval::complete()}.
     *
     * @param VerifiedSignIn         $verified The completed flow of purpose
     *                                         {@see \TuurioId\Core\Oidc\Api\FlowPurpose::Reauthentication}.
     * @param ServerRequestInterface $browser  The return request of the browser.
     *
     * @return ResponseInterface The redirect to the page the operation was asked on, with its outcome.
     */
    public function complete(VerifiedSignIn $verified, ServerRequestInterface $browser): ResponseInterface
    {
        $context = $verified->context;
        $target = $context->target;
        $logContext = ['issuer' => $verified->identity->tuurioAccount->issuer->value, 'subject' => $verified->identity->tuurioAccount->subject];
        try {
            $step = $context->values['step'] ?? null;
            if ($step === \TuurioId\Core\Protection\Api\FourEyesApproval::STEP_APPROVE) {
                return $this->fourEyes->complete($verified);
            }
            if ($step !== self::STEP_OPERATION) {
                return $this->refused($target, UserMessage::CriticalOperationExpired, 'renewed sign-in of an unknown step', $logContext);
            }
            $current = $this->sessions->current();
            $pending = $current === null ? null : $this->take($current->account, $context->values['pending'] ?? '');
            if ($pending === null || $current->id !== $pending['session'] || !$current->account->equals($pending['actor'])) {
                return $this->refused($target, UserMessage::CriticalOperationExpired, 'operation unknown or expired, or session changed since the start', $logContext);
            }
            $request = $pending['request'];
            $actor = $current->account;
            $logContext += ['operation' => $request->operation, 'account' => $actor->id, 'pool' => $actor->pool];
            $refusal = $this->actorFailure($current, $request, $pending['relink']);
            if ($refusal !== null) {
                return $this->refused($target, UserMessage::CriticalOperationStateChanged, $refusal[1], $logContext);
            }
            $result = $this->renewed->check($verified, $actor, $pending['relink']);
            if ($result !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
                return $this->refused($target, \TuurioId\Core\Protection\Api\RenewedSignIn::refusal($result), 'renewed sign-in not accepted: ' . $result->value, $logContext);
            }
            $sessionId = $this->sessions->rotate($current->id);
            $this->logger->info('tuurio-id.critical-operation.signed-in-again', $logContext);
            return $this->proceed($browser, $request, $pending['state'], $actor, $verified->identity->tuurioAccount, $target, $sessionId, $verified);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected, $logContext);
        }
    }
    /**
     * Answers a renewed sign-in that failed or was cancelled at Tuurio; nothing runs, and the session
     * stays as it is (UC-15 F1).
     *
     * @param OidcFailure $failure The failure; its context is a flow of purpose
     *                             {@see \TuurioId\Core\Oidc\Api\FlowPurpose::Reauthentication}.
     *
     * @return ResponseInterface The redirect to the page the operation was asked on, with a fixed message.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        $target = $failure->context->target ?? $this->site->currentSite()->homeUrl;
        $step = $failure->context->values['step'] ?? null;
        if ($step === \TuurioId\Core\Protection\Api\FourEyesApproval::STEP_APPROVE) {
            return $this->fourEyes->failed($failure);
        }
        try {
            $values = $failure->context->values ?? [];
            if (($values['step'] ?? null) === self::STEP_OPERATION && isset($values['account'], $failure->context->pool)) {
                $this->take(new AccountRef($values['account'], $failure->context->pool), $values['pending'] ?? '');
            }
        } catch (\Throwable $unexpected) {
            $this->logger->warning('tuurio-id.critical-operation.discard-failed', ['error' => $unexpected::class]);
        }
        return $this->refused($target, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'renewed sign-in failed at Tuurio: ' . $failure->kind->value, []);
    }
    /**
     * Runs the operation, or, while the four-eyes approval applies to it and another account can
     * approve, asks that administrator first (ANF-KERN-423). Without another account that can approve
     * the approval switches itself off before the decision, and the operation runs after the renewed
     * sign-in alone (ANF-KERN-425).
     *
     * @param ServerRequestInterface $browser     The request of the requester's browser.
     * @param OperationRequest       $request     The request.
     * @param string                 $state       The state when it was asked for.
     * @param AccountRef             $actor       The requester.
     * @param TuurioAccountId        $actorTuurio The Tuurio account of the requester's renewed sign-in.
     * @param string                 $target      The return page.
     * @param string                 $sessionId   The session that authorised the request.
     * @param VerifiedSignIn|null    $verified    The renewed sign-in, or null for a fresh session.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function proceed(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\OperationRequest $request, string $state, AccountRef $actor, TuurioAccountId $actorTuurio, string $target, string $sessionId, ?VerifiedSignIn $verified): ResponseInterface
    {
        $approval = $this->fourEyes->applies($request->operation);
        $current = $this->sessions->current();
        if ($current === null || $current->id !== $sessionId || !$actor->equals($current->account)) {
            return $this->responses->withMessage($target, UserMessage::CriticalOperationExpired);
        }
        // Check the proof after the host read. A hook may have ended the session during that read.
        if ($verified !== null) {
            $after = $this->renewed->check($verified, $actor, $request->operation === \TuurioId\Core\Protection\Api\CriticalOperation::LinkOwnAccount->value);
            if ($after !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
                return $this->responses->withMessage($target, \TuurioId\Core\Protection\Api\RenewedSignIn::refusal($after));
            }
        } elseif ($this->renewed->isNeeded($current, \true, \false)) {
            return $this->responses->withMessage($target, UserMessage::CriticalOperationExpired);
        }
        // UC-06 proves the new issuer. A refusal at the old issuer still cancels the change,
        // measured from the local start of the operation even when the issuer's clock is ahead.
        if ($request->operation === \TuurioId\Core\Protection\Api\CriticalOperation::ChangeTenantDomain->value && isset($request->payload['started_at']) && (new LogoutMarks($this->store))->covers($actorTuurio, null, (int) $request->payload['started_at'])) {
            return $this->responses->withMessage($target, UserMessage::CriticalOperationExpired);
        }
        if ($approval) {
            return $this->fourEyes->request($browser, $request, $state, $actor, $actorTuurio, $target);
        }
        return $this->responses->withMessage($target, $this->runner->run($request, $state, new \TuurioId\Core\Protection\Api\OperationActors($actor, $actorTuurio)));
    }
    /**
     * Keeps the operation and redirects to Tuurio.
     *
     * @param ServerRequestInterface $browser    The request of the browser.
     * @param HostSession            $current    The acting session.
     * @param OperationRequest       $request    The request.
     * @param string                 $state      The state when it was asked for.
     * @param string                 $target     The return page.
     * @param bool                   $relink     True after the emergency access.
     * @param array<string, mixed>   $logContext Operation and account for the log.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the return page with a message.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function toTuurio(ServerRequestInterface $browser, HostSession $current, \TuurioId\Core\Protection\Api\OperationRequest $request, string $state, string $target, bool $relink, array $logContext): ResponseInterface
    {
        $nonce = bin2hex($this->random->bytes(16));
        $key = self::pendingKey($current->account);
        $this->store->put($key, StrictJson::encode(['nonce' => $nonce, 'request' => $request->encode(), 'state' => $state, 'account' => $current->account->id, 'pool' => $current->account->pool, 'session' => $current->id, 'relink' => $relink]), self::PENDING_SECONDS);
        try {
            $start = $this->renewed->start($browser, $current->account, $target, ['step' => self::STEP_OPERATION, 'pending' => $nonce, 'account' => $current->account->id]);
        } catch (OidcFailure $failure) {
            $this->store->delete($key);
            return $this->refused($target, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'flow to Tuurio could not start: ' . $failure->getMessage(), $logContext);
        }
        $this->logger->info('tuurio-id.critical-operation.renewed-sign-in', $logContext);
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Checks the acting account, read now.
     *
     * @param HostSession      $current The acting session.
     * @param OperationRequest $request The request.
     * @param bool             $relink  True for linking the own account.
     *
     * @return array{UserMessage, string}|null The message and the reason for the log, or null if the
     *                                         account may act.
     */
    private function actorFailure(HostSession $current, \TuurioId\Core\Protection\Api\OperationRequest $request, bool $relink): ?array
    {
        $failure = \TuurioId\Core\Protection\Api\CriticalOperationRegistry::requesterFailure($this->accounts->status($current->account), $request);
        if ($failure !== null) {
            return [UserMessage::CriticalOperationNotAllowed, $failure];
        }
        if ($relink && \TuurioId\Core\Protection\Api\EmergencySession::tryDecode($current->record) === null) {
            return [UserMessage::CriticalOperationNotAllowed, 'linking the own account anew needs a session of the emergency access'];
        }
        return null;
    }
    /**
     * Returns the key of the kept operation of an account.
     *
     * One account keeps at most one operation; a new one replaces it, and the return of the earlier
     * flow then finds nothing. Keyed by the account, the kept operation can be listed and deleted on a
     * request about the person (ANF-KERN-633).
     *
     * @param AccountRef $account The account.
     *
     * @return string The key in the short-lived store.
     */
    public static function pendingKey(AccountRef $account): string
    {
        return self::KEY_PREFIX . hash('sha256', $account->pool . '|' . $account->id);
    }
    /**
     * Tells until when a critical operation about a subject waits for another administrator (UC-25
     * step 3), so that the binding's pages show it as waiting
     * instead of offering the same decision again.
     *
     * Only the store is read.
     *
     * @param string $subject The subject the operation names, {@see OperationRequest::$subject}.
     *
     * @return int|null The end of the open request (UTC seconds), or null if none is open.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function openUntil(string $subject): ?int
    {
        return $this->fourEyes->openUntil($subject);
    }
    /**
     * Tells which operation of an account waits for its renewed sign-in at Tuurio, so that the
     * binding's pages can say that it was not carried out yet (ANF-KERN-608, UC-15 F1).
     *
     * Only the store is read; the operation stays, because the person may still be signing in at
     * Tuurio in another window. It ends with the return from Tuurio or after
     * {@see self::PENDING_SECONDS}.
     *
     * @param AccountRef $account The account.
     *
     * @return CriticalOperation|null The waiting operation, or null if there is none.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function pendingOperation(AccountRef $account): ?\TuurioId\Core\Protection\Api\CriticalOperation
    {
        $stored = $this->store->get(self::pendingKey($account));
        $pending = $stored === null ? null : self::decodePending($stored);
        return $pending === null ? null : \TuurioId\Core\Protection\Api\CriticalOperation::tryFrom($pending['request']->operation);
    }
    /**
     * Lists the kept operation of an account, for a request for information (ANF-KERN-633).
     *
     * @param AccountRef $account The account.
     *
     * @return list<PersonalDataItem> The kept operation, or empty.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function personalDataOf(AccountRef $account): array
    {
        $stored = $this->store->get(self::pendingKey($account));
        $pending = $stored === null ? null : self::decodePending($stored);
        if ($pending === null) {
            return [];
        }
        return [new PersonalDataItem('critical_operation', ['operation' => $pending['request']->operation, 'subject' => $pending['request']->subject, 'account' => $account->pool . '|' . $account->id])];
    }
    /**
     * Deletes the kept operation of an account, for a request for deletion (ANF-KERN-633).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function erasePersonalDataOf(AccountRef $account): void
    {
        $this->store->delete(self::pendingKey($account));
    }
    /**
     * Takes the kept operation of an account if it belongs to the returning flow.
     *
     * @param AccountRef $account The account of the current session.
     * @param string     $nonce   The value the flow carried.
     *
     * @return array{request: OperationRequest, state: string, actor: AccountRef, session: string, relink: bool}|null
     *         The kept operation, or null if it is unknown, expired, unreadable or of another flow; an
     *         operation of another flow stays.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function take(AccountRef $account, string $nonce): ?array
    {
        if (preg_match('/^[0-9a-f]{32}$/D', $nonce) !== 1) {
            return null;
        }
        $key = self::pendingKey($account);
        $stored = $this->store->get($key);
        $pending = $stored === null ? null : self::decodePending($stored);
        if ($stored === null || $pending === null || !hash_equals($pending['nonce'], $nonce) || !$this->store->replace($key, $stored, '', 1)) {
            return null;
        }
        $this->store->delete($key);
        unset($pending['nonce']);
        return $pending;
    }
    /**
     * Reads a kept operation.
     *
     * @param string $stored The stored entry.
     *
     * @return array{nonce: string, request: OperationRequest, state: string, actor: AccountRef, session: string, relink: bool}|null
     *         The kept operation, or null if it is unreadable.
     */
    private static function decodePending(string $stored): ?array
    {
        try {
            $fields = StrictJson::decodeObject($stored);
            $relink = StrictJson::optionalBool($fields, 'relink');
            if ($relink === null) {
                return null;
            }
            return ['nonce' => StrictJson::requiredString($fields, 'nonce'), 'request' => \TuurioId\Core\Protection\Api\OperationRequest::fromFields(StrictJson::decodeObject(StrictJson::requiredString($fields, 'request'))), 'state' => StrictJson::requiredString($fields, 'state'), 'actor' => new AccountRef(StrictJson::requiredString($fields, 'account'), StrictJson::requiredString($fields, 'pool')), 'session' => StrictJson::requiredString($fields, 'session'), 'relink' => $relink];
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns a page of the current website to return to.
     *
     * @param string $page The page the caller names.
     *
     * @return string The page, or the start page if it is no page of this website (ANF-KERN-312).
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Logs a refusal and redirects with its message; nothing ran.
     *
     * @param string               $target     The return page.
     * @param UserMessage          $message    The message.
     * @param string               $reason     Why, for the log.
     * @param array<string, mixed> $logContext Operation and account, as far as known.
     *
     * @return ResponseInterface The redirect.
     */
    private function refused(string $target, UserMessage $message, string $reason, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.critical-operation.refused', ['reason' => $reason] + $logContext);
        return $this->responses->withMessage($target, $message);
    }
    /**
     * Answers an unexpected failure: the operation did not run through this call, and the log says what
     * failed.
     *
     * @param string               $target     The return page.
     * @param \Throwable           $unexpected The failure.
     * @param array<string, mixed> $logContext Operation and account, as far as known.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::CriticalOperationFailed}.
     */
    private function unexpected(string $target, \Throwable $unexpected, array $logContext): ResponseInterface
    {
        $this->logger->error('tuurio-id.critical-operation.unexpected-error', ['error' => $unexpected::class] + $logContext);
        return $this->responses->withMessage($target, UserMessage::CriticalOperationFailed);
    }
}

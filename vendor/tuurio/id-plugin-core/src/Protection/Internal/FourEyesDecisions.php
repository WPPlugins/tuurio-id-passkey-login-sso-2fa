<?php

/**
 * The decisions on requests of the four-eyes approval and their lapse.
 *
 * Use case UC-25 steps 4 to 6, errors F1 to F6 and F8. Requirements ANF-KERN-423 (after a renewed
 * sign-in; with several approvers the first decision counts; subject, rights and settings checked
 * before the operation runs exactly as requested), ANF-KERN-424 (expiry, withdrawal, loss of backend
 * access or link, no account left that can approve), ANF-KERN-425 (the switch-off), ANF-KERN-130,
 * ANF-KERN-136 and ANF-KERN-633.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Internal;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesRequest;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRunner;
use TuurioId\Core\Protection\Api\ReauthenticationResult;
use TuurioId\Core\Protection\Api\RenewedSignIn;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Starts and completes approvals, rejections and withdrawals, and lets requests lapse; every decision
 * takes the request in one indivisible step first, so only one decision counts.
 *
 * Example:
 *
 * ```php
 * return $decisions->withdraw($record, $stored, $actor, $target);
 * ```
 */
final class FourEyesDecisions
{
    /**
     * Prefix of short-lived keys.
     */
    public const KEY_PREFIX = 'tuurio-id:four-eyes:';
    /**
     * Reason in the log when a request lapses because its requester may no longer ask for it.
     */
    public const REQUESTER_LAPSED = 'requester lost the rights for the operation or the link';
    /**
     * Reason in the log when a request lapses because no account can approve it any more.
     */
    private const NO_APPROVER = 'no account can approve the request any more';
    /**
     * Creates the decisions.
     *
     * @param FourEyesRecords     $records         The stored requests.
     * @param FourEyesNotices     $notices         The e-mails and log entries.
     * @param FourEyesEligibility $eligibility     Who may approve.
     * @param AccountLinks        $links           Lookup of account links.
     * @param RenewedSignIn       $renewed         The renewed sign-in.
     * @param OperationRunner     $runner          Runs an approved operation.
     * @param ShortLivedStore     $store           Holds approvals during a renewed sign-in.
     * @param DurableStore        $durable         Holds the requests and the hints.
     * @param HostSessions        $sessions        The approver's current session.
     * @param CoreResponses       $responses       Builder of redirects.
     * @param Clock               $clock           The clock.
     * @param LoggerInterface     $logger          The log, already guarded so that a failing log
     *                                             changes nothing.
     * @param \Closure(): bool    $ensureEffective Checks that the approval still works and switches it
     *                                             off if not ({@see FourEyesApproval::ensureEffective()}).
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Internal\FourEyesRecords $records, private readonly \TuurioId\Core\Protection\Internal\FourEyesNotices $notices, private readonly \TuurioId\Core\Protection\Internal\FourEyesEligibility $eligibility, private readonly AccountLinks $links, private readonly RenewedSignIn $renewed, private readonly OperationRunner $runner, private readonly ShortLivedStore $store, private readonly DurableStore $durable, private readonly HostSessions $sessions, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly LoggerInterface $logger, private readonly \Closure $ensureEffective)
    {
    }
    /**
     * Starts or completes an approval.
     *
     * @param ServerRequestInterface $browser The request of the approver's browser.
     * @param FourEyesRequest        $record  The request.
     * @param HostSession            $current The approver's session.
     * @param string                 $target  The settings page.
     *
     * @return ResponseInterface The redirect to Tuurio, or with the outcome.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function beginApproval(ServerRequestInterface $browser, FourEyesRequest $record, HostSession $current, string $target): ResponseInterface
    {
        $approver = $current->account;
        if (!$this->eligibility->mayApprove($record, $approver, null)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not approve this request', $record);
        }
        $link = $this->links->tuurioAccountFor($approver);
        if ($link !== null && !$this->renewed->isNeeded($current, \true, \false)) {
            return $this->approve($record->id, $approver, $link, $target, $current->id, null);
        }
        $pending = $this->records->newId();
        $this->store->put(self::KEY_PREFIX . 'approve:' . $pending, $current->id . '|' . $approver->id . '|' . $approver->pool . '|' . $record->id, CriticalOperations::PENDING_SECONDS);
        try {
            $start = $this->renewed->start($browser, $approver, $target, ['step' => FourEyesApproval::STEP_APPROVE, 'pending' => $pending]);
        } catch (OidcFailure $failure) {
            return $this->withMessage($target, RenewedSignIn::failure($failure), 'flow to Tuurio could not start', $record);
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Approves a request after the approver's renewed sign-in and runs the operation.
     *
     * @param string          $id             The request's identifier.
     * @param AccountRef      $approver       The approver.
     * @param TuurioAccountId $approverTuurio The Tuurio account of the approver's renewed sign-in.
     * @param string          $target         The settings page.
     * @param string          $sessionId      The identifier after any rotation.
     * @param VerifiedSignIn|null $verified   The renewed sign-in, or null for a fresh session.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function approve(string $id, AccountRef $approver, TuurioAccountId $approverTuurio, string $target, string $sessionId, ?VerifiedSignIn $verified): ResponseInterface
    {
        $found = $this->records->find($id);
        if ($found === null) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request unknown or decided', null);
        }
        [$record, $stored] = $found;
        if (!$this->eligibility->mayApprove($record, $approver, $approverTuurio)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not approve this request', $record);
        }
        $key = \TuurioId\Core\Protection\Internal\FourEyesRecords::key($record->request->subject);
        if (!$this->records->take($record, $stored)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        if ($record->isExpired($this->clock->now()) || !$this->eligibility->requesterValid($record)) {
            $this->lapse($record, $record->isExpired($this->clock->now()) ? 'expired' : self::REQUESTER_LAPSED);
            return $this->responses->withMessage($target, UserMessage::FourEyesExpired);
        }
        $current = $this->sessions->current();
        if ($current === null || $current->id !== $sessionId || !$current->account->equals($approver) || ($verified === null ? $this->renewed->isNeeded($current, \true, \false) : $this->renewed->check($verified, $approver, \false) !== ReauthenticationResult::Accepted)) {
            $this->lapse($record, 'approver session expired during approval');
            return $this->responses->withMessage($target, UserMessage::FourEyesExpired);
        }
        $outcome = $this->runner->run($record->request, $record->state, new OperationActors($record->requester, $record->requesterTuurio, $approver, $approverTuurio));
        $this->records->forget(FourEyesApproval::COLLECTION, $key);
        $this->notices->record('four_eyes.approved', $record, $approver);
        [$subject, $body] = $outcome === UserMessage::CriticalOperationDone ? [UserMessage::FourEyesDoneSubject, UserMessage::FourEyesDoneBody] : [UserMessage::FourEyesNotDoneSubject, UserMessage::FourEyesNotDoneBody];
        $this->notices->mail($record->requester, $subject, $body, $record, $approver);
        $this->notices->mail($approver, $subject, $body, $record, $approver);
        // The operation may have taken away the only other account that can approve, for example by
        // removing its connection: the approval switches itself off at once (ANF-KERN-425).
        try {
            ($this->ensureEffective)();
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.unexpected-error', ['error' => $failure::class]);
        }
        return $this->responses->withMessage($target, $outcome);
    }
    /**
     * Withdraws a request of the current account.
     *
     * @param FourEyesRequest $record The request.
     * @param string          $stored The request as stored.
     * @param AccountRef      $actor  The current account.
     * @param string          $target The settings page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function withdraw(FourEyesRequest $record, string $stored, AccountRef $actor, string $target): ResponseInterface
    {
        if (!$record->requester->equals($actor)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'only the requester withdraws', $record);
        }
        if (!$this->records->take($record, $stored)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        $this->lapse($record, 'withdrawn');
        return $this->responses->withMessage($target, UserMessage::FourEyesWithdrawn);
    }
    /**
     * Rejects a request; the approver need not sign in again, because rejecting changes nothing.
     *
     * @param FourEyesRequest $record The request.
     * @param string          $stored The request as stored.
     * @param AccountRef      $actor  The current account.
     * @param string          $target The settings page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function reject(FourEyesRequest $record, string $stored, AccountRef $actor, string $target): ResponseInterface
    {
        if (!$this->eligibility->mayApprove($record, $actor, null)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not decide on this request', $record);
        }
        $key = \TuurioId\Core\Protection\Internal\FourEyesRecords::key($record->request->subject);
        if (!$this->records->take($record, $stored)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        $this->records->forget(FourEyesApproval::COLLECTION, $key);
        $this->notices->record('four_eyes.rejected', $record, $actor);
        $this->notices->mail($record->requester, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesRejectedBody, $record, $actor);
        $this->notices->mail($actor, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesRejectedBody, $record, $actor);
        return $this->responses->withMessage($target, UserMessage::FourEyesRejected);
    }
    /**
     * Ends a request that lapsed, tells the requester by e-mail and leaves the hint for the plugin
     * (ANF-KERN-424).
     *
     * @param FourEyesRequest $record The request, already taken.
     * @param string          $reason Why, for the log.
     */
    public function lapse(FourEyesRequest $record, string $reason): void
    {
        $this->records->forget(FourEyesApproval::COLLECTION, \TuurioId\Core\Protection\Internal\FourEyesRecords::key($record->request->subject));
        $this->notices->record('four_eyes.lapsed', $record, null, ['reason' => $reason]);
        // The hint in the plugin: nothing was carried out, the change is to be asked for again. A
        // withdrawn request needs none, the requester did it.
        if ($reason !== 'withdrawn') {
            try {
                $now = $this->clock->now();
                $this->durable->put(FourEyesApproval::LAPSED_COLLECTION, \TuurioId\Core\Protection\Internal\FourEyesRecords::lapsedPrefix($record->requester) . $record->id, StrictJson::encode(['summary' => $record->request->summary->value, 'parameters' => $record->request->summaryParameters, 'at' => $now], \true), $now + FourEyesApproval::KEEP_SECONDS);
            } catch (\Throwable $failure) {
                $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
            }
        }
        // The e-mail says why the request lapsed, in words of the recipient (ANF-KERN-424).
        $why = match ($reason) {
            'expired' => UserMessage::FourEyesLapsedExpired,
            'withdrawn' => UserMessage::FourEyesLapsedWithdrawn,
            'no other account can approve', 'plugin switched on again' => UserMessage::FourEyesLapsedSwitchedOff,
            default => UserMessage::FourEyesLapsedAccess,
        };
        $this->notices->mail($record->requester, UserMessage::FourEyesLapsedSubject, UserMessage::FourEyesLapsedBody, $record, null, $why);
    }
    /**
     * Logs a refusal or a lapse and redirects with its message.
     *
     * @param string               $target  The page.
     * @param UserMessage          $message The message.
     * @param string               $reason  Why, for the log.
     * @param FourEyesRequest|null $record  The request concerned, if known.
     *
     * @return ResponseInterface The redirect.
     */
    public function withMessage(string $target, UserMessage $message, string $reason, ?FourEyesRequest $record): ResponseInterface
    {
        $this->logger->notice('tuurio-id.four-eyes.refused', ['reason' => $reason, 'operation' => $record?->request->operation ?? '']);
        return $this->responses->withMessage($target, $message);
    }
    /**
     * Lets every open request lapse and tells each requester.
     *
     * @param string $reason Why, for the log.
     *
     * @return int The number of requests that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests that lapsed before stay
     *                           lapsed.
     */
    public function lapseAll(string $reason): int
    {
        $count = 0;
        foreach ($this->records->entries(FourEyesApproval::COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $this->records->take($record, $stored)) {
                $this->lapse($record, $reason);
                $count++;
            }
        }
        return $count;
    }
    /**
     * Removes every open request and link an account asked for.
     *
     * @param AccountRef $account The account.
     * @param string     $reason  Why, for the log.
     * @param bool       $record  True to write the lapse to the log store.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function removeRequestsOf(AccountRef $account, string $reason, bool $record): void
    {
        foreach ([FourEyesApproval::COLLECTION, FourEyesApproval::LINK_COLLECTION] as $collection) {
            foreach ($this->records->entries($collection) as [$found]) {
                if (!$found->requester->equals($account)) {
                    continue;
                }
                $this->durable->delete($collection, \TuurioId\Core\Protection\Internal\FourEyesRecords::key($found->request->subject));
                if ($record) {
                    $this->notices->record('four_eyes.lapsed', $found, null, ['reason' => $reason]);
                } else {
                    $this->logger->notice('tuurio-id.four-eyes.removed', ['reason' => $reason, 'operation' => $found->request->operation]);
                }
            }
        }
        // The hints of the account go with it: nobody is left to read them.
        $this->records->deleteLapsedOf($account);
    }
    /**
     * Completes the switch-off of the approval after the setting was written (ANF-KERN-425): notes it
     * for the warning, logs it, lets every open request lapse and tells the administrators.
     *
     * @param AccountRef|null $gone The account whose loss caused it, or null.
     */
    public function switchedOff(?AccountRef $gone): void
    {
        $now = $this->clock->now();
        try {
            $this->durable->put(FourEyesApproval::OFF_COLLECTION, FourEyesApproval::OFF_KEY, (string) $now, null);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
        }
        $this->notices->recordSwitchedOff($now, $gone);
        try {
            $this->lapseAll('no other account can approve');
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.unexpected-error', ['error' => $failure::class]);
        }
        $this->notices->tellSwitchedOff($gone);
    }
    /**
     * Lets requests lapse that expired, whose requester lost the rights for the operation or the link,
     * or that no account can approve any more; the requester is told ({@see FourEyesApproval::run()}).
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function lapseDue(): void
    {
        foreach ($this->records->entries(FourEyesApproval::COLLECTION) as [$record, $stored]) {
            if ($record->taken) {
                continue;
            }
            $reason = match (\true) {
                $record->isExpired($this->clock->now()) => 'expired',
                !$this->eligibility->requesterValid($record) => self::REQUESTER_LAPSED,
                $this->eligibility->approvers($record) === [] => self::NO_APPROVER,
                default => null,
            };
            if ($reason !== null && $this->records->take($record, $stored)) {
                $this->lapse($record, $reason);
            }
        }
    }
    /**
     * Lets the open requests of a Tuurio account lapse after its logout from Tuurio
     * ({@see FourEyesApproval::signedOutAtTuurio()}).
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account the logout names.
     *
     * @return int The number of requests that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests removed before stay removed.
     */
    public function lapseOf(TuurioAccountId $tuurioAccount): int
    {
        $count = 0;
        foreach ($this->records->entries(FourEyesApproval::COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $record->requesterTuurio->equals($tuurioAccount) && $this->records->take($record, $stored)) {
                $this->lapse($record, 'requester signed out at Tuurio');
                $count++;
            }
        }
        return $count;
    }
}

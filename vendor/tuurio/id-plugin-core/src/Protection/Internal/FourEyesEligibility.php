<?php

/**
 * Who may ask for, approve or withdraw a request of the four-eyes approval.
 *
 * Use case UC-25 steps 3 to 5, errors F1 to F4. Requirements ANF-KERN-423 (only another account with
 * backend access and another Tuurio account approves), ANF-KERN-424 (no approval by oneself, also not
 * through a second account with the same Tuurio account) and ANF-KERN-140 (the administrators of the
 * area and of the whole installation decide).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Internal;

use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesRequest;
use TuurioId\Core\Protection\Api\FurtherAdministrators;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Reads the rights and links of the accounts fresh at every check; the one rule behind the page, the
 * counter and every decision.
 *
 * Example:
 *
 * ```php
 * $may = $eligibility->mayApprove($record, $candidate, null);
 * ```
 */
final class FourEyesEligibility
{
    /**
     * Creates the rules.
     *
     * @param AccountDirectory      $accounts          The website's accounts.
     * @param AccountLinks          $links             Lookup of account links.
     * @param AdministratorMail     $administratorMail The one definition of responsible administrators.
     * @param FourEyesRecords       $records           The stored requests.
     * @param HostSessions          $sessions          The host's sessions.
     * @param FurtherAdministrators $further           The further administrators of the installation.
     */
    public function __construct(private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly AdministratorMail $administratorMail, private readonly \TuurioId\Core\Protection\Internal\FourEyesRecords $records, private readonly HostSessions $sessions, private readonly FurtherAdministrators $further)
    {
    }
    /**
     * Decides whether an account may approve or reject a request: the one definition.
     *
     * @param FourEyesRequest      $record         The request.
     * @param AccountRef           $candidate      The account.
     * @param TuurioAccountId|null $signedInTuurio The Tuurio account of its renewed sign-in, if checked.
     *
     * @return bool True if it is another usable account with backend access, responsible for the area,
     *              an administrator of the whole installation where the operation needs one, linked to
     *              a Tuurio account other than the requester's, and, if given, linked to the one that
     *              signed in.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function mayApprove(FourEyesRequest $record, AccountRef $candidate, ?TuurioAccountId $signedInTuurio): bool
    {
        if ($candidate->equals($record->requester)) {
            return \false;
        }
        $status = $this->accounts->status($candidate);
        if (!$status->isUsable() || !$status->backendAccess || CriticalOperationRegistry::forInstallationAdministrators($record->request->operation, $record->request->area) && !$status->administersInstallation()) {
            return \false;
        }
        $link = $this->links->tuurioAccountFor($candidate);
        if ($link === null || $link->equals($record->requesterTuurio) || $signedInTuurio !== null && !$link->equals($signedInTuurio)) {
            return \false;
        }
        foreach ($this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester) as $responsible) {
            if ($responsible->equals($candidate)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Lists the accounts that may approve a request.
     *
     * @param FourEyesRequest $record The request.
     *
     * @return list<AccountRef> The accounts; empty if only the requester is linked.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function approvers(FourEyesRequest $record): array
    {
        $approvers = [];
        foreach ($this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester) as $candidate) {
            if ($this->mayApprove($record, $candidate, null)) {
                $approvers[] = $candidate;
            }
        }
        return $approvers;
    }
    /**
     * Tells whether the requester may still ask for exactly this operation and has the link it had when
     * asking.
     *
     * The rights are read now and checked with the one rule for asking
     * ({@see CriticalOperationRegistry::requesterFailure()}), right before the operation runs: an
     * administrator of the whole installation who lost that right, but kept backend access, gets no
     * operation of the installation done (ANF-KERN-140, ANF-KERN-423). The state the operation relies on
     * holds no rights, so it cannot catch this.
     *
     * @param FourEyesRequest $record The request.
     *
     * @return bool True if so (ANF-KERN-424 F4).
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function requesterValid(FourEyesRequest $record): bool
    {
        if (CriticalOperationRegistry::requesterFailure($this->accounts->status($record->requester), $record->request) !== null) {
            return \false;
        }
        $link = $this->links->tuurioAccountFor($record->requester);
        return $link !== null && $link->equals($record->requesterTuurio);
    }
    /**
     * Selects the open requests an account may approve or withdraw: its own requests, which it may
     * withdraw, and the requests of others it may approve (ANF-KERN-424, UC-25).
     *
     * The one selection behind {@see FourEyesApproval::page()} and {@see FourEyesApproval::openCountOfCurrent()}, so that the
     * page of approvals and the counter that leads there always name the same requests.
     *
     * @param AccountRef $account The account.
     *
     * @return list<array{0: FourEyesRequest, 1: bool, 2: bool}> Per request: the request, whether the
     *                                                         account may approve it and whether it
     *                                                         may withdraw it.
     *
     * @throws \RuntimeException If a store or the binding fails.
     */
    public function openRequestsOf(AccountRef $account): array
    {
        $selected = [];
        foreach ($this->records->openRequests() as $record) {
            $mayWithdraw = $record->requester->equals($account);
            $mayApprove = !$mayWithdraw && $this->mayApprove($record, $account, null);
            if ($mayWithdraw || $mayApprove) {
                $selected[] = [$record, $mayApprove, $mayWithdraw];
            }
        }
        return $selected;
    }
    /**
     * Lists the accounts that could approve a request of the current account
     * ({@see FourEyesApproval::approversOfCurrent()}).
     *
     * @return list<AccountRef> The other administrators linked to another Tuurio account.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function approversOfCurrent(): array
    {
        $current = $this->sessions->current()?->account;
        $own = $current === null ? null : $this->links->tuurioAccountFor($current);
        if ($current === null) {
            return [];
        }
        $approvers = [];
        foreach ($this->further->administrators() as $administrator) {
            $link = $this->links->tuurioAccountFor($administrator->account);
            if (!$administrator->own && $link !== null && ($own === null || !$link->equals($own))) {
                $approvers[] = $administrator->account;
            }
        }
        return $approvers;
    }
}

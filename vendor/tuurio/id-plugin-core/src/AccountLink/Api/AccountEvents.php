<?php

/**
 * What the account module does when the system binding reports a change of a website account.
 *
 * Use cases UC-26, UC-12 F10, UC-09 (b) and (c), UC-21 F1. Requirements ANF-KERN-123 (a warning before
 * the host withdraws backend access or deletes the last account with an access path, as far as the host
 * asks), ANF-KERN-124 (a raise of rights is logged and the other linked administrators told),
 * ANF-KERN-130 (deleting ends the sessions through Tuurio and removes link, stored Tuurio details, open
 * confirmation links and the states of the account; logged without more personal data than needed; the
 * Tuurio account stays), ANF-KERN-132 (a lock ends the sessions through Tuurio and keeps the link),
 * ANF-KERN-136 (every running operation of the account becomes ineffective) and ANF-KERN-204.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountEventListener;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Session\Api\AccountSessionEnd;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Listens to the host's reports through {@see HostEvents}; every report is checked against the state
 * read now.
 *
 * Four-eyes requests of a deleted account are the business of the module that keeps them (ANF-KERN-423).
 * The text {@see UserMessage::AccountDeletedTuurioStays} tells the person where the Tuurio account can be
 * deleted; the binding shows it after the deletion (ANF-KERN-130).
 *
 * Example:
 *
 * ```php
 * $events = new HostEvents([$services->events], [], $logger);
 * ```
 */
final class AccountEvents implements AccountEventListener
{
    /**
     * Creates the listener; the system binding gets it from {@see AccountServices}.
     *
     * @param LinkStore           $store       The binding's link store.
     * @param AccountLinks        $links       The lookup of links.
     * @param AccountDirectory    $accounts    The website's accounts.
     * @param HostSessions        $sessions    The host's sessions.
     * @param AddressStates       $states      The address states.
     * @param ConfirmationLinks   $confirm     Open confirmation links.
     * @param Unlinking           $unlinking   The one definition of an access path.
     * @param EmailReconciliation $email       Reports of raised rights.
     * @param AuditTrail          $audit       The log of events.
     */
    public function __construct(private readonly LinkStore $store, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly \TuurioId\Core\AccountLink\Api\ConfirmationLinks $confirm, private readonly \TuurioId\Core\AccountLink\Api\Unlinking $unlinking, private readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email, private readonly AuditTrail $audit)
    {
    }
    /**
     * {@inheritDoc}
     *
     * The account's sessions end first, then its data go; the log entry names only the account.
     */
    public function accountDeleted(AccountRef $account): void
    {
        AccountSessionEnd::endAll($this->sessions, $account);
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount !== null) {
            $this->store->removeLink($account, $tuurioAccount);
        }
        $this->confirm->forgetAccount($account);
        $this->states->forget($account);
        $this->audit->record('tuurio-id.account.deleted', null, $account, null);
    }
    /**
     * {@inheritDoc}
     *
     * The link stays; new sign-ins fail at the host's lock (ANF-KERN-132).
     */
    public function accountLocked(AccountRef $account): void
    {
        if ($this->accounts->status($account)->isUsable()) {
            return;
        }
        $ended = AccountSessionEnd::endAll($this->sessions, $account);
        $this->audit->record('tuurio-id.account.locked', null, $account, $this->store->findByAccount($account), ['sessions_ended' => (string) $ended]);
    }
    /**
     * {@inheritDoc}
     */
    public function rightsRaised(AccountRef $account): void
    {
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount === null || !$this->links->isUsableLinkedBackendAccount($account)) {
            return;
        }
        // The host reports the change while it makes it, in the request of the person who made it: the
        // account of that request's session is the acting one; without a session (for example on the
        // command line) the system acted (ANF-KERN-119).
        $current = $this->sessions->current();
        $this->email->rightsRaised($account, $tuurioAccount, $current?->account);
    }
    /**
     * {@inheritDoc}
     */
    public function beforeAccountChange(AccountRef $account, string $change): array
    {
        if (!$this->links->isUsableLinkedBackendAccount($account) && !$this->isLastUnlinkedPath($account)) {
            return [];
        }
        return $this->unlinking->leavesAccessPath($account) ? [] : [UserMessage::LastAccessPathWarning];
    }
    /**
     * Tells whether the account is an unlinked account with backend access that the access-path rule
     * counts.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if it is unlinked, usable and has backend access.
     */
    private function isLastUnlinkedPath(AccountRef $account): bool
    {
        $status = $this->accounts->status($account);
        return $this->store->findByAccount($account) === null && $status->isUsable() && $status->backendAccess;
    }
}

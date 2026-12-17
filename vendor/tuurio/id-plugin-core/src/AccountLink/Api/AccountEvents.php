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
 * ANF-KERN-136 (every running operation of the account becomes ineffective), ANF-KERN-204 and
 * ANF-KERN-735 (a change of the account pool ends the sessions and keeps the link only if the Tuurio
 * account is free in the new pool; an account activated again or unlocked is read fresh and the other
 * linked administrators are told of one with backend access).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\SoleAdministratorNotice;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountEventListener;
use TuurioId\Core\Binding\Api\AccountStateListener;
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
 * $events = new HostEvents([$services->events], [], $logger, [$services->events]);
 * ```
 */
final class AccountEvents implements AccountEventListener, AccountStateListener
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
    public function __construct(private readonly LinkStore $store, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly \TuurioId\Core\AccountLink\Api\ConfirmationLinks $confirm, private readonly \TuurioId\Core\AccountLink\Api\Unlinking $unlinking, private readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email, private readonly AuditTrail $audit, private readonly ?SoleAdministratorNotice $sole = null)
    {
    }
    /**
     * {@inheritDoc}
     *
     * If the account is a linked administrator and one such account stays, both are told first, while
     * the account's address is still there (ANF-KERN-130, ANF-KERN-123). Then the account's sessions
     * end and its data go; the log entry names only the account.
     */
    public function accountDeleted(AccountRef $account): void
    {
        $remaining = $this->sole?->remainingWithout($account);
        if ($remaining !== null) {
            $this->sole->tell($account, $remaining, $this->sessions->current()?->account, SoleAdministratorNotice::CAUSE_DELETED);
        }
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
     *
     * The sessions through Tuurio and the open confirmation links of the account end first. The link
     * follows the account into its new pool only if the Tuurio account is free there (ANF-KERN-102,
     * ANF-KERN-141); otherwise the account is unlinked and "address unchecked", so the website's own
     * sign-in stays closed for it until an administrator checked its address (ANF-KERN-122). The
     * account is "address unchecked" in its new pool before the link moves and loses that state only
     * once the link is stored there, so no failure part-way leaves it open (ANF-KERN-142).
     *
     * @throws \RuntimeException If the store or the host fails; the account is then linked as before,
     *                           or unlinked and "address unchecked".
     */
    public function accountPoolChanged(AccountRef $before, AccountRef $after): void
    {
        $ended = AccountSessionEnd::endAll($this->sessions, $before);
        $this->confirm->forgetAccount($before);
        $link = $this->store->findLink($before);
        $details = ['from' => $before->pool, 'to' => $after->pool, 'sessions_ended' => (string) $ended];
        if ($link === null) {
            $this->states->forget($before);
            $this->audit->record('tuurio-id.account.pool-changed', null, $after, null, $details + ['link' => 'none']);
            return;
        }
        $wasUnverified = $this->states->isUnverified($after);
        $this->states->markUnverified($after, LinkDetails::decode($link->details)->takenOver);
        if (!$this->store->removeLink($before, $link->tuurioAccount)) {
            if (!$wasUnverified) {
                $this->states->withdrawUnverified($after);
            }
            $this->audit->record('tuurio-id.account.pool-changed', null, $after, null, $details + ['link' => 'changed meanwhile']);
            return;
        }
        $this->states->forget($before);
        $kept = $this->store->createLink($after, $link->tuurioAccount);
        if ($kept) {
            if ($link->details !== null) {
                $this->store->updateDetails($after, $link->tuurioAccount, $link->details);
            }
            if (!$wasUnverified) {
                $this->states->withdrawUnverified($after);
            }
        }
        $this->audit->record('tuurio-id.account.pool-changed', null, $after, $link->tuurioAccount, $details + ['link' => $kept ? 'kept' : 'removed: the Tuurio account is linked in the new pool']);
    }
    /**
     * {@inheritDoc}
     *
     * An account that is usable again and has backend access is reported like a raise of rights: the
     * other linked administrators are told (ANF-KERN-124). The state is read now; an account that is
     * still locked, not linked or without backend access changes nothing.
     */
    public function accountReactivated(AccountRef $account): void
    {
        $this->rightsRaised($account);
    }
    /**
     * {@inheritDoc}
     *
     * As for an account activated again.
     */
    public function accountUnlocked(AccountRef $account): void
    {
        $this->rightsRaised($account);
    }
    /**
     * {@inheritDoc}
     */
    public function beforeAccountChange(AccountRef $account, string $change): array
    {
        // The warning of its own when one linked administrator would be left (ANF-KERN-123): before a
        // deletion, and for the withdrawal of an administrator's rights, which the binding shows right
        // after the change where its host does not ask before.
        $sole = $change !== HostEvents::CHANGE_WITHDRAW_BACKEND_ACCESS && $this->links->soleAdministratorWithout($account) !== null ? [$change === HostEvents::CHANGE_DELETE ? UserMessage::DeleteSoleAdminWarning : UserMessage::RightsSoleAdminWarning] : [];
        if ($change === HostEvents::CHANGE_WITHDRAW_ADMINISTRATION) {
            // The account keeps its other rights; whether a way into the backend stays is asked with the
            // withdrawal of the backend access. With several areas only the installation's
            // administrators are a way in, so losing that right can remove the last one even where the
            // account keeps the backend of one area (ANF-KERN-123, ANF-KERN-140).
            if (!$this->unlinking->installationAdministratorsOnly() || !$this->links->isUsableLinkedBackendAccount($account) && !$this->isLastUnlinkedPath($account) || $this->unlinking->leavesAccessPath($account)) {
                return $sole;
            }
            return [...$sole, UserMessage::LastAccessPathWarning];
        }
        if (!$this->links->isUsableLinkedBackendAccount($account) && !$this->isLastUnlinkedPath($account)) {
            return $sole;
        }
        return $this->unlinking->leavesAccessPath($account) ? $sole : [UserMessage::LastAccessPathWarning];
    }
    /**
     * {@inheritDoc}
     *
     * The host took the rights of an administrator from the account. If the account is still usable and
     * linked and exactly one linked administrator is left now, both are told by e-mail (ANF-KERN-123).
     */
    public function administratorRightsLost(AccountRef $account): void
    {
        $left = $this->links->usableLinkedInstallationAdministrators();
        if ($this->sole === null || count($left) !== 1 || $left[0]->equals($account) || !$this->accounts->status($account)->isUsable() || $this->store->findByAccount($account) === null) {
            return;
        }
        $this->sole->tell($account, $left[0], $this->sessions->current()?->account, SoleAdministratorNotice::CAUSE_RIGHTS);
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

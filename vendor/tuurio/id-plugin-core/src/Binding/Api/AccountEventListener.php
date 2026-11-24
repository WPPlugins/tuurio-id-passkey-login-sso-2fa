<?php

/**
 * What a module of the core does when the system binding reports a change of a website account.
 *
 * Use cases UC-21, UC-26 and UC-12 (F10). Requirements ANF-KERN-123 (before rights are withdrawn or an
 * account is deleted the core warns, as far as the host asks it first), ANF-KERN-124 (a linked account
 * got backend access: log and notify), ANF-KERN-130 (an account is deleted: end its sessions and remove
 * what the core keeps about it), ANF-KERN-132 (an account is locked: end its sessions, keep the link)
 * and the services "report the deletion and locking of an account to the core; ask first where possible"
 * and "report a change of an account's rights to the core" of the baseline's list of host services
 * (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Implemented by the core's modules; the system binding calls them only through {@see HostEvents}.
 *
 * Every method reads the account's state fresh instead of trusting the report: a
 * report says only that something may have changed.
 */
interface AccountEventListener
{
    /**
     * Handles an account the host deleted or is deleting.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function accountDeleted(AccountRef $account): void;
    /**
     * Handles an account the host locked.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function accountLocked(AccountRef $account): void;
    /**
     * Handles an account whose rights the host raised, possibly to backend access.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function rightsRaised(AccountRef $account): void;
    /**
     * Answers the host's question before it withdraws an account's backend access or deletes it.
     *
     * The answer only warns; the host decides (ANF-KERN-123).
     *
     * @param AccountRef $account The account.
     * @param string     $change  {@see HostEvents::CHANGE_WITHDRAW_BACKEND_ACCESS} or
     *                            {@see HostEvents::CHANGE_DELETE}.
     *
     * @return list<UserMessage> The warnings to show before the change; empty if there is none.
     */
    public function beforeAccountChange(AccountRef $account, string $change): array;
}

<?php

/**
 * What a module of the core does when the host reports that an account changed its account pool, was
 * activated again or was unlocked.
 *
 * Use cases UC-09 (c), UC-05 F2 and UC-26 F3. Requirements ANF-KERN-735 (draft: the core takes these
 * reports and reads the account's state fresh afterwards), ANF-KERN-102, ANF-KERN-124, ANF-KERN-136,
 * ANF-KERN-141 and ANF-KERN-630.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the core's modules; the system binding calls them only through {@see HostEvents}.
 *
 * Beside {@see AccountEventListener}: that interface holds the reports every host has; these exist
 * only in hosts that keep accounts in several pools, tell when a lock is lifted or tell when an
 * administrator lost the rights. Every method reads
 * the account's state fresh instead of trusting the report: a report says only that something may have
 * changed.
 */
interface AccountStateListener
{
    /**
     * Handles an account the host moved to another account pool.
     *
     * @param AccountRef $before The account as it was named before, with its earlier pool.
     * @param AccountRef $after  The same account as it is named now, with its new pool.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function accountPoolChanged(AccountRef $before, AccountRef $after): void;
    /**
     * Handles an account the host activated again after it was switched off or had expired.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function accountReactivated(AccountRef $account): void;
    /**
     * Handles an account whose lock the host lifted.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function accountUnlocked(AccountRef $account): void;
    /**
     * Handles an account from which the host took the rights of an administrator of the whole
     * installation.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the module could not finish; the other modules still run.
     */
    public function administratorRightsLost(AccountRef $account): void;
}

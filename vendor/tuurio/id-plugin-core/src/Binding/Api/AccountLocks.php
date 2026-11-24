<?php

/**
 * The host's own account lock, which keeps working without the plugin.
 *
 * Use case UC-05 (steps 1, 2, 4, 5, F2). Requirements ANF-KERN-628 (accounts are locked through the
 * system's own lock, so that the lock lasts without the plugin; without such a lock the offer is
 * replaced by a notice) and ANF-KERN-630 (after switching on again the locked accounts stay locked until
 * an administrator unlocks them), and the service "lock and unlock accounts through the system's own
 * account lock" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding.
 *
 * Whether an account is locked now is read through {@see AccountStatus::$locked}; a lock set here shows
 * there. The contract test `AccountLocksContract` holds the guarantees; every binding runs it against
 * its own host.
 */
interface AccountLocks
{
    /**
     * Tells whether the host has an account lock that keeps working when the plugin is switched off.
     *
     * @return bool True if {@see self::lock()} and {@see self::unlock()} work; false if the host has no
     *              such lock, and then both throw (ANF-KERN-628, its exception for such a host).
     */
    public function hostHasLock(): bool;
    /**
     * Locks an account with the host's own lock.
     *
     * Locking a locked account is not an error.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the host has no lock, the account does not exist or the host fails.
     */
    public function lock(AccountRef $account): void;
    /**
     * Lifts the host's own lock of an account.
     *
     * Unlocking an unlocked account is not an error.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the host has no lock, the account does not exist or the host fails.
     */
    public function unlock(AccountRef $account): void;
}

<?php

/**
 * The website's accounts, as far as the core needs them.
 *
 * Use cases UC-12 and UC-08. Requirements ANF-KERN-132, ANF-KERN-136, ANF-KERN-401 (two-step sign-in
 * page), ANF-KERN-117, ANF-KERN-118 and ANF-KERN-621 (D5: whether a usable linked account with
 * backend access exists), ANF-KERN-140 (the administrators of the whole installation), ANF-KERN-607 (1)
 * and UC-01 step 8 (whether a new website has accounts besides the administrator who sets it up) and
 * the services "tell whether an account has backend access" and "find every website account with an
 * address" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding on top of the host's user management.
 *
 * Every answer is read fresh from the host, never from a cache of the binding, because the core
 * decides on it immediately afterwards. The contract test `AccountDirectoryContract`
 * holds what can be checked through the interface; every binding runs it against its own host.
 */
interface AccountDirectory
{
    /**
     * Reports the current state of an account.
     *
     * @param AccountRef $account The account.
     *
     * @return AccountStatus Its state; {@see AccountStatus::missing()} if the website does not have it.
     *
     * @phpstan-impure
     */
    public function status(AccountRef $account): \TuurioId\Core\Binding\Api\AccountStatus;
    /**
     * Finds every account of a pool whose stored e-mail address is the given one.
     *
     * @param string $email The address as entered; the binding compares it the way the host does.
     * @param string $pool  The account pool to search.
     *
     * @return list<AccountRef> All matching accounts, not only the first and not only a page of the
     *                          host's query (the contract test `AccountDirectoryContract` checks more
     *                          than 100); empty if there is none.
     *
     * @phpstan-impure
     */
    public function findByEmail(string $email, string $pool): array;
    /**
     * Lists every account that has backend access now, in every pool.
     *
     * The core checks for each of them whether it is linked and usable; it needs the list to tell
     * whether any usable linked account with backend access remains (ANF-KERN-117, ANF-KERN-118,
     * ANF-KERN-621 D5).
     *
     * @return list<AccountRef> All accounts with backend access, not only a page of the host's query
     *                          (the contract test `AccountDirectoryContract` checks more than 100);
     *                          empty if there is none.
     *
     * @phpstan-impure
     */
    public function accountsWithBackendAccess(): array;
    /**
     * Tells whether the website has any account besides the given one.
     *
     * Use case UC-01, step 8 (ANF-KERN-607 (1)): at the first setup, the own password sign-in for
     * accounts without a link defaults to "off" only on a new website whose sole account is the
     * administrator who sets it up. Every account of every pool counts, locked ones too; the binding
     * may stop counting at the first other account it finds.
     *
     * @param AccountRef $admin The administrator who sets the website up.
     *
     * @return bool True if at least one other account exists; false if the given one is the only one,
     *              or the website has none.
     *
     * @throws \RuntimeException If the host cannot read its accounts.
     *
     * @phpstan-impure
     */
    public function hasAccountsBesides(AccountRef $admin): bool;
}

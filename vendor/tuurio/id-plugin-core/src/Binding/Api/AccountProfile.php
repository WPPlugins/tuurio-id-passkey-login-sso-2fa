<?php

/**
 * The stored e-mail address and names of website accounts: read them, find an account by its sign-in
 * name, and change the address.
 *
 * Use cases UC-10, UC-11, UC-22, UC-24 and UC-25. Requirements ANF-KERN-104 (f), ANF-KERN-107 (3),
 * ANF-KERN-110, ANF-KERN-112, ANF-KERN-122 (the address shown for confirmation), ANF-KERN-125 to
 * ANF-KERN-127 (the address Tuurio reports as verified is taken over, never onto a second account),
 * ANF-KERN-406 (emergency access by user name or address) and ANF-KERN-628, and the service "change the
 * address of an account" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding on top of the host's user management.
 *
 * Every answer is read fresh from the host. The core never changes the display name:
 * no requirement of the baseline asks for it. The contract test `AccountProfileContract` holds the
 * guarantees; every binding runs it against its own host.
 */
interface AccountProfile
{
    /**
     * Address changed.
     */
    public const EMAIL_CHANGED = 'changed';
    /**
     * Address not changed, because another account of the same pool holds it (ANF-KERN-127).
     */
    public const EMAIL_TAKEN = 'taken';
    /**
     * Address not changed, because the account no longer exists.
     */
    public const EMAIL_ACCOUNT_MISSING = 'account_missing';
    /**
     * Reads the stored address and names of an account.
     *
     * @param AccountRef $account The account.
     *
     * @return AccountProfileData|null The profile, or null if the website does not have the account.
     *
     * @phpstan-impure
     */
    public function profile(AccountRef $account): ?\TuurioId\Core\Binding\Api\AccountProfileData;
    /**
     * Finds the account of a pool whose sign-in name is the given one.
     *
     * The binding compares the way the host's own sign-in does. It finds no account by its e-mail
     * address here; the emergency access asks {@see AccountDirectory::findByEmail()} for that.
     *
     * @param string $loginName The name as entered.
     * @param string $pool      The account pool to search.
     *
     * @return AccountRef|null The account, or null if there is none.
     *
     * @phpstan-impure
     */
    public function findByLoginName(string $loginName, string $pool): ?AccountRef;
    /**
     * Changes the stored address of an account, unless another account of its pool holds it.
     *
     * Check and change are one indivisible step, so that two accounts of a pool never end up with the
     * same address (ANF-KERN-127). Address comparison as in {@see AccountDirectory::findByEmail()}.
     * Setting the address the account already has counts as changed.
     *
     * @param AccountRef $account The account.
     * @param string     $email   The new address.
     *
     * @return string One of the `EMAIL_` constants of this interface.
     *
     * @throws \RuntimeException If the host fails; then the address is unchanged.
     */
    public function changeEmail(AccountRef $account, string $email): string;
}

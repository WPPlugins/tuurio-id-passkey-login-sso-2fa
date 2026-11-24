<?php

/**
 * Membership of website accounts in the areas of the installation, and the administrators of an area.
 *
 * Use cases UC-10, UC-11, UC-12, UC-20 and UC-21. Requirements ANF-KERN-139 (an account that signs in
 * in an area where it is no member is admitted with the area's default role, which gives no backend
 * access, or waits in the area's waiting room; administrators of the whole installation are admitted
 * everywhere), ANF-KERN-140 (the administrators of an area and of the installation decide for the
 * area) and ANF-KERN-114 (3), and the services "tell whether an account is a member of an area; add an
 * account to an area with a chosen role" and "find the administrators of the installation and of an
 * area" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding; an installation with one area answers as if every existing
 * account were a member.
 *
 * Every answer is read fresh from the host. The administrators of the whole
 * installation are read through {@see AccountStatus::$installationAdmin}; this interface names only
 * those of one area. The contract test `AreaMembershipContract` holds the guarantees; every binding
 * runs it against its own host.
 */
interface AreaMembership
{
    /**
     * Admitted with the requested role.
     */
    public const ADMITTED = 'admitted';
    /**
     * Not admitted, because the role gives backend access at that moment (ANF-KERN-139 (3)).
     */
    public const ROLE_GIVES_BACKEND_ACCESS = 'role_gives_backend_access';
    /**
     * Not admitted, because the account, the area or the role does not exist.
     */
    public const UNKNOWN = 'unknown';
    /**
     * Tells whether an account is a member of an area.
     *
     * @param AccountRef $account The account.
     * @param string     $area    The area's identifier ({@see SiteAreas::areas()}).
     *
     * @return bool True if it is a member; false also for an unknown account or area.
     *
     * @phpstan-impure
     */
    public function isMember(AccountRef $account, string $area): bool;
    /**
     * Makes an account a member of an area with exactly the requested role, in one indivisible step.
     *
     * The admission changes no link (ANF-KERN-139). The binding reads fresh whether the role gives
     * backend access and admits nothing if it does. Admitting a member again changes nothing and counts
     * as admitted. A system in which membership follows from the account pool and no account is
     * admitted to another area (for example the sites of a pool) admits nothing and answers
     * {@see self::UNKNOWN}; the core then shows that the access is under review.
     *
     * @param AccountRef $account The account.
     * @param string     $area    The area's identifier.
     * @param string     $role    The role ({@see AccountPools::roles()}).
     *
     * @return string One of the constants of this interface.
     *
     * @throws \RuntimeException If the host fails; then the membership is unchanged.
     */
    public function admit(AccountRef $account, string $area, string $role): string;
    /**
     * Lists the accounts that administer an area, without the administrators of the whole
     * installation.
     *
     * @param string $area The area's identifier.
     *
     * @return list<AccountRef> Every administrator of the area, not only a page of the host's query
     *                          (the contract test `AreaMembershipContract` checks more than 100); empty
     *                          for an unknown area, and for every area of a system whose only
     *                          administrators are those of the whole installation.
     *
     * @phpstan-impure
     */
    public function administrators(string $area): array;
}

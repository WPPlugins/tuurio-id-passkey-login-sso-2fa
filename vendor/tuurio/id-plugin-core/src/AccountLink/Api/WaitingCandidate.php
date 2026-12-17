<?php

/**
 * A website account of the pool that has the address of a waiting-room entry.
 *
 * Use case UC-20 steps 1 and 2. Requirements ANF-KERN-112 (backend access yes or no, link state and
 * last sign-in through Tuurio), ANF-KERN-113 (no "link" for an account linked to another Tuurio
 * account) and ANF-KERN-141 (2) (only accounts of the entry's pool).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Holds what the waiting room shows about the account, read when the page was built.
 */
final class WaitingCandidate
{
    /**
     * Creates the candidate.
     *
     * @param AccountRef $account       The website account.
     * @param string     $displayName   Its name as texts give it
     *                                  ({@see \TuurioId\Core\Binding\Api\AccountProfileData::label()}):
     *                                  the display name, with the user name in brackets when they differ.
     * @param bool       $backendAccess True if it has backend access, its pool included.
     * @param bool       $linked        True if it is linked to a Tuurio account.
     * @param int|null   $lastSignIn    The last sign-in through Tuurio of a linked account (UTC seconds).
     * @param bool       $canLink       True if "link" may be offered: the account is usable and unlinked,
     *                                  no decision about the entry waits (UC-25 steps 3 and F6), and the
     *                                  viewer may decide about it: an account of several areas only an
     *                                  administrator of the whole installation (ANF-KERN-140).
     */
    public function __construct(public readonly AccountRef $account, public readonly string $displayName, public readonly bool $backendAccess, public readonly bool $linked, public readonly ?int $lastSignIn, public readonly bool $canLink)
    {
    }
}

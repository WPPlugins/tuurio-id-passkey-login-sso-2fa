<?php

/**
 * One linked account as the administrator's overview shows it.
 *
 * Use cases UC-21 step 1, UC-23 steps 3 and 4, F3, UC-03 D8. Requirements ANF-KERN-129 (last address
 * Tuurio reported, last sign-in through Tuurio, "address unchecked" and "address reconciliation open")
 * and ANF-KERN-131 (a link to an account the website no longer has); ANF-KERN-426 (d) (the page of the
 * linked accounts marks the accounts that administer the installation, shows them in the order of
 * their links and names the last sign-in through Tuurio).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the values of one row, read when the overview was built.
 */
final class LinkOverviewRow
{
    /**
     * Creates the row.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string|null     $lastEmail     The address Tuurio last reported.
     * @param int|null        $lastSignIn    The last sign-in through Tuurio (UTC seconds).
     * @param bool            $unverified    True if "address unchecked".
     * @param bool            $conflict      True if "address reconciliation open".
     * @param string|null     $pendingEmail  A new address that waits for the owner's confirmation.
     * @param bool            $orphaned      True if the website no longer has the account.
     * @param bool            $administers   True if the account is usable and administers the whole
     *                                       installation, read when the row was built.
     * @param int|null        $linkedAt      When the link was created (UTC seconds); null if the
     *                                       binding's store holds no time for it.
     * @param bool            $decides       True if the viewer may remove the link; false for an
     *                                       administrator of one area and an account of several areas
     *                                       (ANF-KERN-140). Rows not built for a viewer say true.
     */
    public function __construct(public readonly AccountRef $account, public readonly TuurioAccountId $tuurioAccount, public readonly ?string $lastEmail, public readonly ?int $lastSignIn, public readonly bool $unverified, public readonly bool $conflict, public readonly ?string $pendingEmail, public readonly bool $orphaned, public readonly bool $administers = \false, public readonly ?int $linkedAt = null, public readonly bool $decides = \true)
    {
    }
}

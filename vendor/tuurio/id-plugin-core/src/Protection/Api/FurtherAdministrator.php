<?php

/**
 * One account that administers the installation and is linked, as the page of the linked accounts and
 * the checklist show it.
 *
 * Use case UC-08, step 6. Requirement ANF-KERN-426 (d), criteria (7) and (8): the page marks these
 * accounts, shows them in the order of their links, marks the own account, names the last sign-in and
 * marks an account that did not sign in for long.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * A row of {@see FurtherAdministrators::administrators()}, read when the list was built.
 */
final class FurtherAdministrator
{
    /**
     * Creates the row.
     *
     * @param AccountRef $account    The website account.
     * @param int|null   $linkedAt   When its link was stored (UTC seconds), or null where the binding's
     *                               store does not keep that time.
     * @param int|null   $lastSignIn Its last sign-in through Tuurio (UTC seconds), or null if none was
     *                               noted yet.
     * @param bool       $longUnseen True if it did not sign in for longer than
     *                               {@see FurtherAdministrators::LONG_UNSEEN_SECONDS}.
     * @param bool       $own        True for the account of the current request.
     */
    public function __construct(public readonly AccountRef $account, public readonly ?int $linkedAt, public readonly ?int $lastSignIn, public readonly bool $longUnseen, public readonly bool $own)
    {
    }
}

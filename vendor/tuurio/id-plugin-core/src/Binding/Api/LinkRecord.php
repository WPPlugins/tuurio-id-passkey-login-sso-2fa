<?php

/**
 * One stored link with its details, as the link store returns it.
 *
 * Use cases UC-21, UC-22 and UC-26. Requirements ANF-KERN-112 and ANF-KERN-129 (last address and last
 * sign-in reported by Tuurio per link), ANF-KERN-131 (links to missing accounts are shown) and
 * ANF-KERN-633 (everything the core keeps about a person can be listed).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Names the website account, the Tuurio account and the core's details of a link.
 */
final class LinkRecord
{
    /**
     * Creates the record.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string|null     $details       The core's text stored with the link
     *                                       ({@see LinkStore::updateDetails()}), or null if none was
     *                                       stored yet.
     * @param int|null        $linkedAt      When the link was stored (UTC seconds), where the binding's
     *                                       store keeps that time; null where it does not. The page of
     *                                       the linked accounts shows administrators in the order of
     *                                       their links, and an administrator who never signed in
     *                                       counts as last seen at this time (ANF-KERN-426 (d)).
     */
    public function __construct(public readonly AccountRef $account, public readonly TuurioAccountId $tuurioAccount, public readonly ?string $details, public readonly ?int $linkedAt = null)
    {
    }
}

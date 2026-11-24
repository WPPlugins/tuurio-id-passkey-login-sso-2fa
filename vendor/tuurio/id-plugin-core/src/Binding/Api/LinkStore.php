<?php

/**
 * Storage of the account links between website accounts and Tuurio accounts.
 *
 * Use cases UC-12 and UC-08. Requirements ANF-KERN-101 (links only through `iss` + `sub`),
 * ANF-KERN-102 (at most one Tuurio account per website account and one website account per Tuurio
 * account and pool, enforced by the storage, also for two concurrent operations), ANF-KERN-142 (an
 * operation undoes only its own link) and ANF-KERN-117 (the initial setup lasts while no link
 * exists). Use cases UC-06, UC-21, UC-22 and UC-26 with ANF-KERN-112 and ANF-KERN-129
 * (the last address and sign-in reported by Tuurio per link), ANF-KERN-131 (links to missing accounts
 * are listed), ANF-KERN-134 and ANF-KERN-141 (6) (all links move to the new issuer in one step, all or
 * none, with unchanged `sub`) and ANF-KERN-629 and ANF-KERN-633 (every link can be listed).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Implemented by the system binding, usually as a table of its own with unique indexes on both
 * directions.
 *
 * The store looks links up only by the Tuurio account identifier or by the website account, never by
 * an e-mail address (ANF-KERN-101). Account identifiers, pools and `sub` are compared as text,
 * without conversion or shortening. Only the core's ways of linking create links
 * (ANF-KERN-103); in this version that is the own administrator account (UC-08).
 *
 * With every link the store keeps a text of the core's own, the link's details (at most 8 KiB, opaque
 * to the binding), for example the address and the time of the last sign-in Tuurio reported. A new
 * link has none.
 */
interface LinkStore
{
    /**
     * Finds the website account linked to a Tuurio account within one pool.
     *
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     * @param string          $pool          The account pool.
     *
     * @return AccountRef|null The linked account, or null if there is none.
     *
     * @phpstan-impure
     */
    public function findByTuurioAccount(TuurioAccountId $tuurioAccount, string $pool): ?AccountRef;
    /**
     * Finds the Tuurio account linked to a website account.
     *
     * @param AccountRef $account The website account.
     *
     * @return TuurioAccountId|null The linked Tuurio account, or null if the account is not linked.
     *
     * @phpstan-impure
     */
    public function findByAccount(AccountRef $account): ?TuurioAccountId;
    /**
     * Links a website account to a Tuurio account, if both are free, in one indivisible step.
     *
     * The link is stored only if the website account has no link and no other account of the same
     * pool is linked to the Tuurio account. Of two concurrent calls that collide, exactly one stores
     * its link (ANF-KERN-102). An account of another pool may be linked to the same Tuurio account.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     *
     * @return bool True if the link was stored; false if the account or the Tuurio account is taken.
     *
     * @throws \RuntimeException If the store fails; then no link was stored.
     */
    public function createLink(AccountRef $account, TuurioAccountId $tuurioAccount): bool;
    /**
     * Removes the link of a website account, but only if it links exactly this Tuurio account.
     *
     * An operation that undoes its own link uses this, so that a link another operation stored
     * meanwhile stays (ANF-KERN-142).
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account the link must name.
     *
     * @return bool True if the link was removed; false if the account had no link or another one.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function removeLink(AccountRef $account, TuurioAccountId $tuurioAccount): bool;
    /**
     * Lists the links in a stable order, one page at a time.
     *
     * The order is by pool, then by account identifier, both compared byte for byte. A link to an
     * account the website no longer has is listed like any other (ANF-KERN-131).
     *
     * The core reads every list to its end and takes a page shorter than `$limit` as the last one. So a
     * page holds exactly `$limit` links while that many follow, and `$after` is a position in the order,
     * not a link that must still exist: removing that link between two pages neither ends the list nor
     * starts it again. A limit of the host's own (a default page size of a query) never shortens a page.
     * The contract test `LinkStoreContract` checks this.
     *
     * @param AccountRef|null $after The account of the last link of the previous page, or null for the
     *                               first page.
     * @param positive-int    $limit The largest number of links to return.
     *
     * @return list<LinkRecord> The next links, exactly `$limit` while that many follow, fewer only on the
     *                          last page; empty after the last one.
     *
     * @phpstan-impure
     */
    public function listLinks(?AccountRef $after, int $limit): array;
    /**
     * Returns the link of a website account with its details.
     *
     * @param AccountRef $account The website account.
     *
     * @return LinkRecord|null The link, or null if the account is not linked.
     *
     * @phpstan-impure
     */
    public function findLink(AccountRef $account): ?\TuurioId\Core\Binding\Api\LinkRecord;
    /**
     * Replaces the details of a link, but only if it links exactly this Tuurio account.
     *
     * So details written after a sign-in never land on a link another operation stored meanwhile
     * (ANF-KERN-142).
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account the link must name.
     * @param string          $details       The core's text, at most 8 KiB.
     *
     * @return bool True if replaced; false if the account has no link or another one.
     *
     * @throws \RuntimeException If the store fails; then the details are unchanged.
     */
    public function updateDetails(AccountRef $account, TuurioAccountId $tuurioAccount, string $details): bool;
    /**
     * Moves every link of one issuer to another issuer of the same tenant, in one indivisible step.
     *
     * Every link whose Tuurio account has the issuer `$from` gets the issuer `$to` with the same `sub`,
     * details and pool; links of other issuers stay. All links move or none: if any moved link would
     * collide with a link already stored for `$to` (ANF-KERN-102), or the store fails, nothing changes
     * (ANF-KERN-134, ANF-KERN-141 (6)).
     *
     * @param Issuer $from The issuer the links name now.
     * @param Issuer $to   The issuer they are to name.
     *
     * @return int The number of links moved.
     *
     * @throws \RuntimeException If a link would collide or the store fails; then no link changed.
     */
    public function moveIssuer(Issuer $from, Issuer $to): int;
    /**
     * Tells whether any account of any pool is linked.
     *
     * @return bool True if at least one link exists.
     *
     * @phpstan-impure
     */
    public function hasLinks(): bool;
}

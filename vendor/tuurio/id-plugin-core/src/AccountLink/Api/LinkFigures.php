<?php

/**
 * The numbers about links and the waiting room for the diagnosis and the reports.
 *
 * Use cases UC-03 (D8), UC-20, UC-26 (error F2) and UC-40 (step 2). Requirements ANF-KERN-621 D8
 * (waiting people and orphaned links as numbers), ANF-KERN-625 (linked accounts by kind in the audit
 * report), ANF-KERN-112 (open entries of the waiting room) and ANF-KERN-131 (links to accounts that
 * are gone).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Diagnostics\Api\AccountFigures;
/**
 * The account module's implementation of {@see AccountFigures}: counts afresh, names nobody and changes
 * nothing.
 *
 * Example:
 *
 * ```php
 * $figures = $services->figures;
 * echo $figures->waiting() . ' waiting, ' . $figures->orphanedLinks() . ' orphaned';
 * ```
 */
final class LinkFigures implements AccountFigures
{
    /**
     * Creates the figures; the system binding gets them from {@see AccountServices}.
     *
     * @param LinkStore        $store       The binding's link store.
     * @param AccountDirectory $accounts    The website's accounts.
     * @param WaitingRoom      $waitingRoom The waiting room.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\WaitingRoom $waitingRoom)
    {
    }
    /**
     * Counts the open entries of the waiting room in every area.
     *
     * @return int The number; 0 while nobody waits.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function waiting(): int
    {
        return $this->waitingRoom->waitingCount();
    }
    /**
     * Counts the links whose website account no longer exists; a locked account is not orphaned.
     *
     * @return int The number.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function orphanedLinks(): int
    {
        $count = 0;
        $this->eachLink(function (LinkRecord $link) use (&$count): void {
            if (!$this->accounts->status($link->account)->exists) {
                $count++;
            }
        });
        return $count;
    }
    /**
     * Counts the links per account pool; pools without links are left out.
     *
     * @return array<string, int> The number per pool identifier.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function linkedByKind(): array
    {
        $counts = [];
        $this->eachLink(function (LinkRecord $link) use (&$counts): void {
            $counts[$link->account->pool] = ($counts[$link->account->pool] ?? 0) + 1;
        });
        ksort($counts);
        return $counts;
    }
    /**
     * Counts the linked accounts the website still has, and those of them that administer the
     * installation.
     *
     * An administrator is counted by the definition of the list of the linked accounts
     * ({@see LinkOverviewRow::$administers}): the account is usable and administers the whole
     * installation, read now.
     *
     * @return array{linked: int, administrators: int} The two numbers.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function linkedAccounts(): array
    {
        $linked = 0;
        $administrators = 0;
        $this->eachLink(function (LinkRecord $link) use (&$linked, &$administrators): void {
            $status = $this->accounts->status($link->account);
            if (!$status->exists) {
                return;
            }
            $linked++;
            if ($status->isUsable() && $status->administersInstallation()) {
                $administrators++;
            }
        });
        return ['linked' => $linked, 'administrators' => $administrators];
    }
    /**
     * Hands every stored link to the visitor, read to the end of the store ({@see Pages}).
     *
     * @param \Closure(LinkRecord): void $visit Called once per link.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function eachLink(\Closure $visit): void
    {
        foreach (Pages::links($this->store) as $link) {
            $visit($link);
        }
    }
}

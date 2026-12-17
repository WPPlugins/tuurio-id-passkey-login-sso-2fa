<?php

/**
 * Numbers about the linked accounts and the waiting room, without naming anybody.
 *
 * Use cases UC-03 (D8), UC-20, UC-26 (error F2) and UC-40 (step 2). Requirements ANF-KERN-621 D8
 * (orphaned links and people waiting in the waiting room) and ANF-KERN-625 (number and kind of the
 * linked accounts in the audit report).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by the module of the accounts; the diagnosis and the reports only read the numbers,
 * never who they are.
 *
 * What an implementation must deliver:
 *
 * - {@see self::waiting()}: the number of people in the waiting room whose request is neither
 *   approved, refused nor expired (ANF-KERN-112); 0 while the waiting room is off.
 * - {@see self::orphanedLinks()}: the number of links whose website account no longer exists
 *   (`AccountStatus::$exists` false); a locked account is not orphaned.
 * - {@see self::linkedByKind()}: the number of links per account pool, keyed by the pool's
 *   identifier as `AccountRef::$pool` names it; pools without links are left out.
 * - {@see self::linkedAccounts()}: the number of links whose website account still exists, and how
 *   many of these accounts are usable and administer the whole installation, read now for every
 *   link, so an account that lost its rights is not counted.
 * - Every method counts the stored state afresh, for every area of the installation together, and
 *   counts everything: it reads every list of the store page by page to its end, never only a first
 *   page or up to a cap. It returns numbers only and changes nothing; a store that cannot be read throws
 *   `\RuntimeException`, which the diagnosis shows as "not checked".
 */
interface AccountFigures
{
    /**
     * Returns the number of people waiting for approval.
     *
     * @return int The number; 0 if there is no waiting room.
     *
     * @throws \RuntimeException If the store cannot be read.
     */
    public function waiting(): int;
    /**
     * Returns the number of links whose website account no longer exists.
     *
     * @return int The number.
     *
     * @throws \RuntimeException If the store cannot be read.
     */
    public function orphanedLinks(): int;
    /**
     * Returns the number of linked accounts per kind of account (account pool).
     *
     * @return array<string, int> The number per pool identifier.
     *
     * @throws \RuntimeException If the store cannot be read.
     */
    public function linkedByKind(): array;
    /**
     * Returns the number of linked accounts and how many of them administer the installation, for
     * the figure of the start page (ANF-KERN-638 (a1)).
     *
     * @return array{linked: int, administrators: int} `linked`: the links whose website account
     *                                                 still exists; `administrators`: those of them
     *                                                 whose account is usable and administers the
     *                                                 whole installation.
     *
     * @throws \RuntimeException If the store cannot be read.
     */
    public function linkedAccounts(): array;
}

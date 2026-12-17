<?php

/**
 * The number of four-eyes requests that wait for a decision, as the start page reads it.
 *
 * Use cases UC-03 and UC-25. Requirement ANF-KERN-638 (b): the start page shows what is open with its
 * number.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by the four-eyes approval; the start page only reads the number, never the requests.
 *
 * An implementation counts the stored state afresh, for the whole installation, and changes nothing.
 */
interface OpenApprovals
{
    /**
     * Returns the number of requests that are neither decided nor expired.
     *
     * @return int The number.
     *
     * @throws \RuntimeException If the store cannot be read.
     */
    public function openCount(): int;
    /**
     * Tells whether the four-eyes approval switched itself off and nobody has switched it on again
     * (ANF-KERN-425), which is an urgent point of the start page (ANF-KERN-638 (a)).
     *
     * @return bool True from the moment it switched itself off until an administrator switches it on
     *              again.
     *
     * @throws \RuntimeException If the settings or the store cannot be read.
     */
    public function switchedOffItself(): bool;
}

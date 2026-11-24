<?php

/**
 * Source of the current time for the core.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08. Every period of the core (flows, sessions, caches, clock
 * tolerance) is measured with this clock, so that tests can set the time (ANF-KERN-708).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Tells the current time as a Unix timestamp in seconds.
 *
 * {@see SystemClock} is the implementation for production; tests use a clock they can move.
 */
interface Clock
{
    /**
     * Returns the current time.
     *
     * @return int Seconds since 1970-01-01 00:00:00 UTC.
     */
    public function now(): int;
}

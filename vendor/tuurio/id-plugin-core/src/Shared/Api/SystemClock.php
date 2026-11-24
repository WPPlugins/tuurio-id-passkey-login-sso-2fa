<?php

/**
 * The server's clock.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08; see {@see Clock}.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Reads the time from PHP's clock.
 *
 * A wrong server clock makes valid tokens look expired; the clock tolerance of the token checks
 * (two minutes) absorbs small deviations only.
 */
final class SystemClock implements \TuurioId\Core\Shared\Api\Clock
{
    /**
     * {@inheritDoc}
     */
    public function now(): int
    {
        return time();
    }
}

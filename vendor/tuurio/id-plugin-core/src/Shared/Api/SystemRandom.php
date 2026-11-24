<?php

/**
 * PHP's cryptographically secure random generator.
 *
 * Use cases UC-12, UC-13 and UC-08. Requirement ANF-KERN-302.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Reads random bytes from `random_bytes()`, which uses the operating system's secure source.
 *
 * `random_bytes()` throws if no secure source is available; the core then starts no flow instead of
 * falling back to a weaker source.
 */
final class SystemRandom implements \TuurioId\Core\Shared\Api\RandomSource
{
    /**
     * {@inheritDoc}
     */
    public function bytes(int $length): string
    {
        return random_bytes($length);
    }
}

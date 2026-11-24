<?php

/**
 * Source of random bytes for the core.
 *
 * Use cases UC-12, UC-13 and UC-08. Requirement ANF-KERN-302: `state`, `nonce` and the PKCE verifier
 * come from a cryptographically secure random generator with at least 128 bits.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Supplies cryptographically secure random bytes.
 *
 * {@see SystemRandom} is the implementation for production; tests may supply fixed bytes to make
 * requests reproducible.
 */
interface RandomSource
{
    /**
     * Returns random bytes.
     *
     * @param positive-int $length Number of bytes.
     *
     * @return string Exactly `$length` bytes.
     */
    public function bytes(int $length): string;
}

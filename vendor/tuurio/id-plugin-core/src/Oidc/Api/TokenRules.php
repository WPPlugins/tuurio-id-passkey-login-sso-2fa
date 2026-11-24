<?php

/**
 * The fixed rules of token validation that several checks share.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-305 (2) and ANF-KERN-310 (fixed list of
 * algorithms, E-09), ANF-KERN-305 (6) and "Fristen Block 3" (clock tolerance).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * One definition of the accepted algorithms and of the clock tolerance.
 */
final class TokenRules
{
    /**
     * The algorithms the core accepts (E-09, variant 3); `none` and shared-secret algorithms never.
     *
     * PS256 is not on the list: the signature library verifies it only with phpseclib, and only in
     * its outdated line 3, so the core ships without phpseclib. Both algorithms on the list run on
     * PHP's OpenSSL extension.
     */
    public const ALGORITHMS = ['RS256', 'ES256'];
    /**
     * Allowed deviation of the clocks for `exp`, `iat`, `nbf` and `auth_time`: 2 minutes.
     */
    public const CLOCK_SKEW_SECONDS = 120;
    /**
     * Longest token the core reads, in bytes; Tuurio's tokens are far shorter.
     */
    public const MAX_TOKEN_BYTES = 16384;
    /**
     * Greatest age of a logout token by its `iat`: 5 minutes ("Fristen Block 3"); Tuurio's logout
     * tokens are valid for 300 seconds.
     */
    public const LOGOUT_MAX_AGE_SECONDS = 300;
    /**
     * The member of `events` that marks a back-channel logout token (STD-104 section 2.4).
     */
    public const LOGOUT_EVENT = 'http://schemas.openid.net/event/backchannel-logout';
    /**
     * Prevents instances; the class offers constants only.
     */
    private function __construct()
    {
    }
}

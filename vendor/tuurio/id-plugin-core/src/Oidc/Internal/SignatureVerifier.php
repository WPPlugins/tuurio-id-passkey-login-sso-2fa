<?php

/**
 * Checks the signature of a token with the signature library.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-724 (a widely used, maintained library checks the
 * signature; the core does not write this check itself), ANF-KERN-305 (1) (the signature is always
 * checked, also for a token straight from the token endpoint) and E-09.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Firebase\JWT\JWT;
use TuurioId\Core\Oidc\Api\TokenRules;
/**
 * Hands the token and its one key to `firebase/php-jwt`.
 *
 * The library compares the token's algorithm with the algorithm bound to the key and rejects a
 * difference; RS256 and ES256, the two algorithms of E-09, run on PHP's OpenSSL extension. A token
 * with any other algorithm never reaches the library, because the validators reject it first and no
 * key for it exists ({@see TokenRules::ALGORITHMS}). The library also
 * checks `exp`, `nbf` and `iat` with its own static clock settings; the verifier sets them to the
 * core's clock and tolerance for the call and restores them afterwards, so that both checks use the
 * same time. The core's own claim checks follow in {@see IdTokenValidator} and do not rely on these.
 */
final class SignatureVerifier
{
    /**
     * Checks a token.
     *
     * @param string          $token The token in compact serialization.
     * @param VerificationKey $key   The key from the tenant's key set.
     * @param int             $now   The core's current time.
     *
     * @return bool True if the library accepts signature and times.
     */
    public function verify(
        #[\SensitiveParameter]
        string $token,
        \TuurioId\Core\Oidc\Internal\VerificationKey $key,
        int $now
    ): bool
    {
        $libraryKey = $key->libraryKey();
        if ($libraryKey === null) {
            return \false;
        }
        $leeway = JWT::$leeway;
        $timestamp = JWT::$timestamp;
        JWT::$leeway = TokenRules::CLOCK_SKEW_SECONDS;
        JWT::$timestamp = $now;
        try {
            JWT::decode($token, $libraryKey);
            return \true;
        } catch (\Throwable) {
            return \false;
        } finally {
            JWT::$leeway = $leeway;
            JWT::$timestamp = $timestamp;
        }
    }
}

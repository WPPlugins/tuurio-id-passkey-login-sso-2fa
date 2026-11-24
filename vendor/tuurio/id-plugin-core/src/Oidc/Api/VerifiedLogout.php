<?php

/**
 * What a checked logout token from Tuurio says.
 *
 * Use case UC-14, steps 2 and 3. Requirements ANF-KERN-203 (the token names a Tuurio session, or
 * only the Tuurio account) and ANF-KERN-310 (`jti`, `iat` and `exp` of a checked token).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the claims of a logout token after {@see LogoutTokens::verify()} checked it completely.
 *
 * At least one of {@see self::$tuurioAccount} and {@see self::$sessionId} is set.
 */
final class VerifiedLogout
{
    /**
     * Creates the result.
     *
     * @param Issuer               $issuer        The tenant domain that issued the token.
     * @param TuurioAccountId|null $tuurioAccount Tenant domain and `sub`, if the token names `sub`.
     * @param string|null          $sessionId     The Tuurio session (`sid`), if named.
     * @param string               $tokenId       The token's identifier (`jti`).
     * @param int                  $issuedAt      Unix time the token was issued (`iat`).
     * @param int                  $expiresAt     Unix time the token expires (`exp`).
     */
    public function __construct(public readonly Issuer $issuer, public readonly ?TuurioAccountId $tuurioAccount, public readonly ?string $sessionId, public readonly string $tokenId, public readonly int $issuedAt, public readonly int $expiresAt)
    {
    }
}

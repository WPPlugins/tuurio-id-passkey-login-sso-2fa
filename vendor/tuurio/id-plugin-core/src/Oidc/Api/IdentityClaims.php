<?php

/**
 * What a checked ID token says about the person.
 *
 * Use case UC-12, step 5. Requirements ANF-KERN-305 (details about the person come from the checked ID
 * token only), ANF-KERN-202 (`sid` and `auth_time` for the session), ANF-KERN-203 with `iat` tells a mark
 * whether it covers the token, ANF-KERN-208 (the ID token is
 * kept only as the logout hint) and ANF-KERN-125 with `email_verified` counts only as
 * the JSON value `true`.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the checked claims the core uses, and the ID token itself.
 */
final class IdentityClaims
{
    /**
     * Creates the claims.
     *
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     * @param string|null     $sessionId     The Tuurio session (`sid`), if named.
     * @param int             $authTime      Unix time of the Tuurio sign-in (`auth_time`).
     * @param int             $issuedAt      Unix time Tuurio issued the ID token (`iat`).
     * @param string|null     $email         The e-mail address at Tuurio, if named and well-formed.
     * @param bool            $emailVerified True only if Tuurio sent `email_verified` as `true`.
     * @param string          $idToken       The checked ID token, kept on the server as the logout hint.
     * @param string|null     $tenantId      The tenant's identifier (`tenant_id`), if named and
     *                                       well-formed; the change of the tenant domain compares it
     *                                       with the one of the existing link (ANF-KERN-133 (4)).
     * @param string|null     $name          The person's name from UserInfo of the same `sub`, only for
     *                                       display (ANF-KERN-143); null if Tuurio named none.
     */
    public function __construct(public readonly TuurioAccountId $tuurioAccount, public readonly ?string $sessionId, public readonly int $authTime, public readonly int $issuedAt, public readonly ?string $email, public readonly bool $emailVerified, public readonly string $idToken, public readonly ?string $tenantId = null, public readonly ?string $name = null)
    {
    }
    /**
     * Returns the same claims with the person's name.
     *
     * @param string|null $name The name, checked by the caller, or null.
     *
     * @return self The claims.
     */
    public function withName(?string $name): self
    {
        return new self($this->tuurioAccount, $this->sessionId, $this->authTime, $this->issuedAt, $this->email, $this->emailVerified, $this->idToken, $this->tenantId, $name);
    }
}

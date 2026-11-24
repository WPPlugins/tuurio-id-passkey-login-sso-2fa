<?php

/**
 * Complete check of an ID token.
 *
 * Use case UC-12, step 5, errors F2, F4 and F5. Requirements ANF-KERN-305 (all eight checks; details
 * about the person only from the checked token), ANF-KERN-306 (a token that looks like a logout token
 * is refused), ANF-KERN-309 and ANF-KERN-433 (fixed list of fields with type and format, type-strict
 * comparisons, secret values compared in constant time).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Checks header, signature and claims, in this order, and refuses at the first failure.
 *
 * Header: algorithm from the fixed list, key ID present, no `crit`, `typ` absent or `JWT`. Claims:
 * no `events` (that would be a logout token), `iss` byte for byte the tenant domain, `aud` the client
 * ID and nothing else, `azp` the client ID if present, `exp` in the future, `iat` present and within
 * the tolerance of now, `nbf` not in the future, `nonce` equal to the flow's value, `sub` not empty,
 * `auth_time` present and not in the future. `auth_time` is required for every flow because the
 * maximum session duration counts from it (ANF-KERN-206). `email_verified` counts only as
 * the JSON value `true`; any other value means "not confirmed", it does not fail the token. Unknown claims are ignored.
 */
final class IdTokenValidator
{
    /**
     * Creates the validator.
     *
     * @param KeySetLoader      $keys     Finds the key of the token.
     * @param SignatureVerifier $verifier Checks the signature.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Internal\KeySetLoader $keys, private readonly \TuurioId\Core\Oidc\Internal\SignatureVerifier $verifier)
    {
    }
    /**
     * Checks an ID token.
     *
     * @param string           $token    The ID token from the token endpoint.
     * @param ProviderMetadata $metadata The tenant's checked metadata.
     * @param string           $clientId The website's client ID.
     * @param string           $nonce    The nonce of the flow.
     * @param int              $now      The current time.
     * @param ProviderMetadata|null $keySource The provider whose key set signs the token, or null for
     *                                         `$metadata`: the change of the tenant domain checks the ID
     *                                         token of the new address with the key of the previous,
     *                                         trusted address, while every claim is compared with the
     *                                         new one (ANF-KERN-133 (3)).
     *
     * @return IdentityClaims The checked claims.
     *
     * @throws OidcFailure Of kind {@see FailureKind::Rejected} at the first failed check, or of the
     *                     kind the key set loader reports.
     */
    public function validate(
        #[\SensitiveParameter]
        string $token,
        ProviderMetadata $metadata,
        string $clientId,
        #[\SensitiveParameter]
        string $nonce,
        int $now,
        ?ProviderMetadata $keySource = null
    ): IdentityClaims
    {
        try {
            $jws = \TuurioId\Core\Oidc\Internal\CompactJws::parse($token);
            $algorithm = StrictJson::requiredString($jws->header, 'alg');
            $kid = StrictJson::requiredString($jws->header, 'kid');
            $type = StrictJson::optionalString($jws->header, 'typ');
        } catch (InvalidInput $invalid) {
            throw self::rejected('ID token is malformed: ' . $invalid->getMessage());
        }
        if (!in_array($algorithm, TokenRules::ALGORITHMS, \true)) {
            throw self::rejected('ID token algorithm is not accepted');
        }
        if (array_key_exists('crit', $jws->header)) {
            throw self::rejected('ID token has critical header parameters');
        }
        if ($type !== null && strcasecmp($type, 'JWT') !== 0) {
            throw self::rejected('ID token type is not JWT');
        }
        if (array_key_exists('events', $jws->payload)) {
            throw self::rejected('ID token carries events like a logout token');
        }
        $key = $this->keys->key($keySource ?? $metadata, $kid, $algorithm);
        if (!$this->verifier->verify($token, $key, $now)) {
            throw self::rejected('ID token signature or time check failed');
        }
        try {
            return $this->claims($jws->payload, $token, $metadata, $clientId, $nonce, $now);
        } catch (InvalidInput $invalid) {
            throw self::rejected('ID token claim is malformed: ' . $invalid->getMessage());
        }
    }
    /**
     * Checks the claims of a token whose signature is valid.
     *
     * @param array<array-key, mixed> $claims   The decoded claims.
     * @param string                  $token    The token itself.
     * @param ProviderMetadata        $metadata The tenant's checked metadata.
     * @param string                  $clientId The website's client ID.
     * @param string                  $nonce    The nonce of the flow.
     * @param int                     $now      The current time.
     *
     * @return IdentityClaims The checked claims.
     *
     * @throws OidcFailure  At the first failed check.
     * @throws InvalidInput If a claim has the wrong type.
     */
    private function claims(array $claims, string $token, ProviderMetadata $metadata, string $clientId, string $nonce, int $now): IdentityClaims
    {
        $skew = TokenRules::CLOCK_SKEW_SECONDS;
        if (!$metadata->issuer->equals(StrictJson::requiredString($claims, 'iss'))) {
            throw self::rejected('ID token issuer differs from the tenant domain');
        }
        if (!\TuurioId\Core\Oidc\Internal\ClaimRules::audienceIsOnly($claims['aud'] ?? null, $clientId)) {
            throw self::rejected('ID token audience is not only this website');
        }
        $azp = StrictJson::optionalString($claims, 'azp');
        if ($azp !== null && $azp !== $clientId) {
            throw self::rejected('ID token authorized party is not this website');
        }
        if (StrictJson::requiredInt($claims, 'exp') <= $now - $skew) {
            throw self::rejected('ID token has expired');
        }
        $issuedAt = StrictJson::requiredInt($claims, 'iat');
        if (abs($now - $issuedAt) > $skew) {
            throw self::rejected('ID token issue time is outside the tolerance');
        }
        $notBefore = StrictJson::optionalInt($claims, 'nbf');
        if ($notBefore !== null && $notBefore > $now + $skew) {
            throw self::rejected('ID token is not valid yet');
        }
        if (!hash_equals($nonce, StrictJson::requiredString($claims, 'nonce'))) {
            throw self::rejected('ID token nonce differs from the flow');
        }
        $authTime = StrictJson::requiredInt($claims, 'auth_time');
        if ($authTime > $now + $skew) {
            throw self::rejected('ID token sign-in time lies in the future');
        }
        $sessionId = StrictJson::optionalString($claims, 'sid');
        if ($sessionId !== null && !\TuurioId\Core\Oidc\Internal\ClaimRules::isOpaqueId($sessionId)) {
            throw self::rejected('ID token session ID is malformed');
        }
        $email = StrictJson::optionalString($claims, 'email');
        if ($email !== null && (strlen($email) > 254 || preg_match('/^[^\x00-\x20\x7F]+$/Du', $email) !== 1)) {
            $email = null;
        }
        return new IdentityClaims(new TuurioAccountId($metadata->issuer, StrictJson::requiredString($claims, 'sub')), $sessionId, $authTime, $issuedAt, $email, ($claims['email_verified'] ?? null) === \true, $token, self::tenantId(StrictJson::optionalString($claims, 'tenant_id')));
    }
    /**
     * Keeps a tenant identifier only if it is an opaque identifier.
     *
     * @param string|null $value The claim.
     *
     * @return string|null The identifier, or null if absent or malformed.
     */
    private static function tenantId(?string $value): ?string
    {
        return $value !== null && \TuurioId\Core\Oidc\Internal\ClaimRules::isOpaqueId($value) ? $value : null;
    }
    /**
     * Builds the refusal for a failed check.
     *
     * @param string $reason The failed check.
     *
     * @return OidcFailure The failure of kind {@see FailureKind::Rejected}.
     */
    private static function rejected(string $reason): OidcFailure
    {
        return new OidcFailure(FailureKind::Rejected, $reason);
    }
}

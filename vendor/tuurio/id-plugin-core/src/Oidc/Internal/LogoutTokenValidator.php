<?php

/**
 * Complete check of a logout token from Tuurio.
 *
 * Use case UC-14, step 2, errors F3 and F4. Requirements ANF-KERN-310 (every check of STD-104
 * section 2.6, `nbf` included, and the age limits), ANF-KERN-306 (a token that looks like an ID token
 * is refused), ANF-KERN-309 (keys only from the tenant's key set) and ANF-KERN-433 (fixed list of
 * fields with type and format; JSON only as UTF-8).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Oidc\Api\VerifiedLogout;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Checks header, signature and claims, in this order, and refuses at the first failure.
 *
 * Header: algorithm from the fixed list, key ID present, no `crit`, and `typ` exactly the media type
 * of logout tokens. RFC 7515 section 4.1.9 lets `typ` omit the prefix `application/` and compares it
 * without regard to letter case, so `logout+jwt` and `application/logout+jwt` are the same type.
 * Claims: no `nonce` (that would be an ID token), `iss` byte for byte the tenant domain, `aud` the
 * client ID and nothing else (the same rule as for ID tokens), `exp` in the future, `iat` at most
 * {@see TokenRules::LOGOUT_MAX_AGE_SECONDS} old and at most the clock tolerance ahead, `nbf` not in the
 * future, `events` with the back-channel logout member as a JSON object, `jti` present, and `sub` or
 * `sid` present. Unknown claims are ignored.
 */
final class LogoutTokenValidator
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
     * Checks a logout token.
     *
     * @param string           $token    The logout token as Tuurio sent it.
     * @param ProviderMetadata $metadata The tenant's checked metadata.
     * @param string           $clientId The website's client ID.
     * @param int              $now      The current time.
     *
     * @return VerifiedLogout The checked claims.
     *
     * @throws OidcFailure Of kind {@see FailureKind::Rejected} at the first failed check, or of the
     *                     kind the key set loader reports.
     */
    public function validate(
        #[\SensitiveParameter]
        string $token,
        ProviderMetadata $metadata,
        string $clientId,
        int $now
    ): VerifiedLogout
    {
        try {
            $jws = \TuurioId\Core\Oidc\Internal\CompactJws::parse($token);
            $algorithm = StrictJson::requiredString($jws->header, 'alg');
            $kid = StrictJson::requiredString($jws->header, 'kid');
            $type = StrictJson::optionalString($jws->header, 'typ');
        } catch (InvalidInput $invalid) {
            throw self::rejected('Logout token is malformed: ' . $invalid->getMessage());
        }
        if (!in_array($algorithm, TokenRules::ALGORITHMS, \true)) {
            throw self::rejected('Logout token algorithm is not accepted');
        }
        if (array_key_exists('crit', $jws->header)) {
            throw self::rejected('Logout token has critical header parameters');
        }
        if ($type === null || !in_array(strtolower($type), ['logout+jwt', 'application/logout+jwt'], \true)) {
            throw self::rejected('Logout token type is not logout+jwt');
        }
        if (array_key_exists('nonce', $jws->payload)) {
            throw self::rejected('Logout token carries a nonce like an ID token');
        }
        $key = $this->keys->key($metadata, $kid, $algorithm);
        if (!$this->verifier->verify($token, $key, $now)) {
            throw self::rejected('Logout token signature or time check failed');
        }
        try {
            // The event must be a JSON object (STD-104 section 2.4); decoded as a PHP array, an empty
            // list would look like the empty object `{}`, so the type is read from the JSON text.
            if (!StrictJson::isObjectAt($jws->payloadJson, 'events', TokenRules::LOGOUT_EVENT)) {
                throw self::rejected('Logout token does not carry the back-channel logout event as an object');
            }
            return $this->claims($jws->payload, $metadata, $clientId, $now);
        } catch (InvalidInput $invalid) {
            throw self::rejected('Logout token claim is malformed: ' . $invalid->getMessage());
        }
    }
    /**
     * Checks the claims of a token whose signature is valid.
     *
     * @param array<array-key, mixed> $claims   The decoded claims.
     * @param ProviderMetadata        $metadata The tenant's checked metadata.
     * @param string                  $clientId The website's client ID.
     * @param int                     $now      The current time.
     *
     * @return VerifiedLogout The checked claims.
     *
     * @throws OidcFailure  At the first failed check.
     * @throws InvalidInput If a claim has the wrong type.
     */
    private function claims(array $claims, ProviderMetadata $metadata, string $clientId, int $now): VerifiedLogout
    {
        $skew = TokenRules::CLOCK_SKEW_SECONDS;
        if (!$metadata->issuer->equals(StrictJson::requiredString($claims, 'iss'))) {
            throw self::rejected('Logout token issuer differs from the tenant domain');
        }
        // A token for exactly one other client ID gets a reason of its own, but only once every other
        // check passed: the check of the audience is not relaxed (ANF-KERN-635, ANF-KERN-310).
        $otherClientId = null;
        if (!\TuurioId\Core\Oidc\Internal\ClaimRules::audienceIsOnly($claims['aud'] ?? null, $clientId)) {
            $otherClientId = \TuurioId\Core\Oidc\Internal\ClaimRules::otherSingleAudience($claims['aud'] ?? null, $clientId) ?? throw self::rejected('Logout token audience is not only this website');
        }
        $expiresAt = StrictJson::requiredInt($claims, 'exp');
        if ($expiresAt <= $now - $skew) {
            throw self::rejected('Logout token has expired');
        }
        $issuedAt = StrictJson::requiredInt($claims, 'iat');
        if ($now - $issuedAt > TokenRules::LOGOUT_MAX_AGE_SECONDS || $issuedAt - $now > $skew) {
            throw self::rejected('Logout token issue time is outside the allowed window');
        }
        $notBefore = StrictJson::optionalInt($claims, 'nbf');
        if ($notBefore !== null && $notBefore > $now + $skew) {
            throw self::rejected('Logout token is not valid yet');
        }
        $events = StrictJson::optionalObject($claims, 'events') ?? throw self::rejected('Logout token has no events');
        // That the event is a JSON object was read from the JSON text before, which also tells the empty
        // object from the empty list. The object reader accepts an object whose member names are all
        // numbers, which decoding keeps apart from a list.
        if (StrictJson::optionalObject($events, TokenRules::LOGOUT_EVENT) === null) {
            throw self::rejected('Logout token does not carry the back-channel logout event');
        }
        $tokenId = StrictJson::requiredString($claims, 'jti');
        if (!\TuurioId\Core\Oidc\Internal\ClaimRules::isOpaqueId($tokenId)) {
            throw self::rejected('Logout token identifier is malformed');
        }
        $sessionId = StrictJson::optionalString($claims, 'sid');
        if ($sessionId !== null && !\TuurioId\Core\Oidc\Internal\ClaimRules::isOpaqueId($sessionId)) {
            throw self::rejected('Logout token session ID is malformed');
        }
        $subject = StrictJson::optionalString($claims, 'sub');
        $tuurioAccount = $subject === null ? null : new TuurioAccountId($metadata->issuer, $subject);
        if ($tuurioAccount === null && $sessionId === null) {
            throw self::rejected('Logout token names neither an account nor a session');
        }
        if ($otherClientId !== null) {
            throw new OidcFailure(FailureKind::Rejected, OidcFailure::OTHER_CLIENT, otherClientId: $otherClientId);
        }
        return new VerifiedLogout($metadata->issuer, $tuurioAccount, $sessionId, $tokenId, $issuedAt, $expiresAt);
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

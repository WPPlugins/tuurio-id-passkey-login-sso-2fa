<?php

/**
 * Strict reading of a token in compact form before its signature is checked.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-305, ANF-KERN-306 (header and payload tell ID
 * tokens and logout tokens apart) and ANF-KERN-433 (canonical Base64url, JSON as UTF-8 only).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Splits a token into header and payload; the signature is checked later by the signature library.
 */
final class CompactJws
{
    /**
     * Creates the parsed token.
     *
     * @param array<array-key,mixed> $header      The decoded protected header.
     * @param array<array-key,mixed> $payload     The decoded claims.
     * @param string                 $payloadJson The claims as JSON text, for checks that need to tell
     *                                            a JSON object from a list ({@see StrictJson::isObjectAt()}).
     */
    private function __construct(public readonly array $header, public readonly array $payload, public readonly string $payloadJson)
    {
    }
    /**
     * Parses a token.
     *
     * @param string $token The token in compact serialization.
     *
     * @return self The header and claims.
     *
     * @throws InvalidInput If the token is too long, has not exactly three parts, a part is not
     *                      canonical Base64url, the signature is empty, or header or payload are not
     *                      strict JSON objects.
     */
    public static function parse(
        #[\SensitiveParameter]
        string $token
    ): self
    {
        if (strlen($token) > TokenRules::MAX_TOKEN_BYTES) {
            throw new InvalidInput('Token is too long');
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new InvalidInput('Token has not three parts');
        }
        $header = Base64Url::decode($parts[0]);
        $payload = Base64Url::decode($parts[1]);
        $signature = Base64Url::decode($parts[2]);
        if ($header === null || $payload === null || $signature === null || $signature === '') {
            throw new InvalidInput('Token part is not canonical Base64url');
        }
        return new self(StrictJson::decodeObject($header), StrictJson::decodeObject($payload), $payload);
    }
}

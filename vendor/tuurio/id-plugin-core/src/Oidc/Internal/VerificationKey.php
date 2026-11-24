<?php

/**
 * One public key of the tenant's key set that the core accepts.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-305 (2) and (3) with E-09 (per key only the
 * algorithm the key set names for it), ANF-KERN-309 (RSA keys of at least 2048 bits for RS256, keys
 * on the curve P-256 for ES256; a key the key set names for another algorithm is not used; keys only
 * from the key set) and ANF-KERN-724.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Firebase\JWT\JWK;
use TuurioIdVendor\Firebase\JWT\Key;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Shared\Api\Base64Url;
/**
 * Validates key-set entries and turns an accepted one into a key of the signature library.
 *
 * An entry is accepted only with a key ID, an algorithm from the fixed list, a key type that fits the
 * algorithm and a key of sufficient size; `use` must be `sig` and `key_ops` must allow `verify` if
 * present. Entries with private parts are refused. Invalid entries are skipped, not repaired; entries
 * that share a key ID are all skipped, because a key ID must name one key.
 */
final class VerificationKey
{
    /**
     * Creates the key.
     *
     * @param string               $kid       The key ID.
     * @param string               $algorithm The one algorithm the key set names for the key.
     * @param array<string,string> $jwk       The public parts of the entry: `kty`, `kid`, `alg` and
     *                                        `n`, `e` or `crv`, `x`, `y`.
     */
    private function __construct(public readonly string $kid, public readonly string $algorithm, public readonly array $jwk)
    {
    }
    /**
     * Reads the accepted keys of a key set.
     *
     * @param array<array-key, mixed> $keySet The decoded key set.
     *
     * @return list<self> The accepted keys; empty if none passes.
     */
    public static function listFromKeySet(array $keySet): array
    {
        $entries = $keySet['keys'] ?? null;
        if (!is_array($entries) || !array_is_list($entries)) {
            return [];
        }
        $keys = [];
        $count = [];
        foreach ($entries as $entry) {
            $key = is_array($entry) ? self::fromEntry($entry) : null;
            if ($key !== null) {
                $keys[] = $key;
                $count[$key->kid] = ($count[$key->kid] ?? 0) + 1;
            }
        }
        return array_values(array_filter($keys, static fn(self $key): bool => $count[$key->kid] === 1));
    }
    /**
     * Turns the key into a key of the signature library, bound to its one algorithm.
     *
     * @return Key|null The library's key, or null if the library rejects the entry.
     */
    public function libraryKey(): ?Key
    {
        try {
            return JWK::parseKey($this->jwk);
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * Validates one entry of a key set.
     *
     * @param array<array-key, mixed> $entry The entry.
     *
     * @return self|null The key, or null if the entry is not accepted.
     */
    private static function fromEntry(array $entry): ?self
    {
        $kty = $entry['kty'] ?? null;
        $kid = $entry['kid'] ?? null;
        $alg = $entry['alg'] ?? null;
        if (!is_string($kty) || !is_string($kid) || !is_string($alg) || preg_match('/^[\x21-\x7E]{1,255}$/D', $kid) !== 1 || !in_array($alg, TokenRules::ALGORITHMS, \true) || isset($entry['d']) || isset($entry['p']) || isset($entry['q']) || array_key_exists('use', $entry) && $entry['use'] !== 'sig' || array_key_exists('key_ops', $entry) && !(is_array($entry['key_ops']) && array_is_list($entry['key_ops']) && in_array('verify', $entry['key_ops'], \true))) {
            return null;
        }
        if ($kty === 'RSA' && $alg === 'RS256') {
            $n = $entry['n'] ?? null;
            $e = $entry['e'] ?? null;
            $modulus = is_string($n) ? Base64Url::decode($n) : null;
            $exponent = is_string($e) ? Base64Url::decode($e) : null;
            if ($modulus === null || $exponent === null || $exponent === '' || self::bitLength($modulus) < 2048) {
                return null;
            }
            return new self($kid, $alg, ['kty' => 'RSA', 'kid' => $kid, 'alg' => $alg, 'n' => (string) $n, 'e' => (string) $e]);
        }
        if ($kty === 'EC' && $alg === 'ES256' && ($entry['crv'] ?? null) === 'P-256') {
            $x = $entry['x'] ?? null;
            $y = $entry['y'] ?? null;
            $xBytes = is_string($x) ? Base64Url::decode($x) : null;
            $yBytes = is_string($y) ? Base64Url::decode($y) : null;
            if ($xBytes === null || $yBytes === null || strlen($xBytes) !== 32 || strlen($yBytes) !== 32) {
                return null;
            }
            return new self($kid, $alg, ['kty' => 'EC', 'kid' => $kid, 'alg' => $alg, 'crv' => 'P-256', 'x' => (string) $x, 'y' => (string) $y]);
        }
        return null;
    }
    /**
     * Returns the bit length of a big-endian unsigned integer.
     *
     * @param string $bytes The integer's bytes.
     *
     * @return int The number of bits up to the highest set bit.
     */
    private static function bitLength(string $bytes): int
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '') {
            return 0;
        }
        return (strlen($bytes) - 1) * 8 + strlen(decbin(ord($bytes[0])));
    }
}

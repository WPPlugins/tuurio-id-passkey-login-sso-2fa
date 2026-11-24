<?php

/**
 * Loads, caches and reloads the tenant's key set.
 *
 * Use cases UC-12, UC-14 and UC-01. Requirements ANF-KERN-309 (key set from the address of the checked
 * discovery, cached; an unknown key ID reloads it once, at most every 5 minutes; keys only from the
 * key set, never from `jku`, `x5u`, `x5c` or `jwk` in a token), ANF-KERN-504, ANF-KERN-603 (the check
 * of the connection loads afresh) and ANF-KERN-602 (supplement N2: cached data of the previous setup
 * is deleted).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Finds the key for a token's key ID and algorithm.
 *
 * The cached key set is bound to the tenant domain and valid for 24 hours. A reload replaces the whole
 * set, so a key that Tuurio removed is no longer accepted after a reload, and at the latest when the
 * cache expires. Reloads because of unknown key IDs are limited by one indivisible
 * marker per tenant domain, so made-up key IDs cannot force a stream of requests to Tuurio.
 */
final class KeySetLoader
{
    /**
     * How long a key set stays in the cache ("Fristen Block 3").
     */
    public const CACHE_SECONDS = 86400;
    /**
     * Shortest interval between two reloads because of an unknown key ID ("Fristen Block 3").
     */
    public const RELOAD_INTERVAL_SECONDS = 300;
    /**
     * Version of the cache entry's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the loader.
     *
     * @param HttpFetcher     $fetcher The HTTP access.
     * @param ShortLivedStore $store   The cache and the reload marker.
     * @param Clock           $clock   The clock.
     * @param LoggerInterface $logger  The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Internal\HttpFetcher $fetcher, private readonly ShortLivedStore $store, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Returns the key a token names.
     *
     * @param ProviderMetadata $metadata  The tenant's checked metadata.
     * @param string           $kid       The token's key ID.
     * @param string           $algorithm The token's algorithm.
     *
     * @return VerificationKey The key; its algorithm equals the token's.
     *
     * @throws OidcFailure If no key with this ID exists after the allowed reload, if the key set names
     *                     another algorithm for it, or if the key set cannot be loaded.
     */
    public function key(ProviderMetadata $metadata, string $kid, string $algorithm): \TuurioId\Core\Oidc\Internal\VerificationKey
    {
        $suffix = self::suffix($metadata->issuer);
        $keys = $this->cached($metadata, $suffix);
        $freshlyLoaded = \false;
        if ($keys === null) {
            $keys = $this->fetch($metadata, $suffix);
            $freshlyLoaded = \true;
        }
        $key = self::find($keys, $kid);
        if ($key === null && !$freshlyLoaded && $this->store->add('tuurio-id:jwks-reload:' . $suffix, '1', self::RELOAD_INTERVAL_SECONDS)) {
            $key = self::find($this->fetch($metadata, $suffix), $kid);
        }
        if ($key === null) {
            throw new OidcFailure(FailureKind::Rejected, 'Token names a key ID the key set does not contain');
        }
        if ($key->algorithm !== $algorithm) {
            throw new OidcFailure(FailureKind::Rejected, 'Token algorithm differs from the algorithm of its key');
        }
        return $key;
    }
    /**
     * Loads the key set from Tuurio without looking into the cache, and replaces the cache with it.
     *
     * The check of the connection uses it (ANF-KERN-603): the website is connected only if the key set
     * of the checked discovery holds at least one key of an algorithm after E-09. If loading fails,
     * the cache stays as it was (ANF-KERN-504).
     *
     * @param ProviderMetadata $metadata The tenant's freshly checked metadata.
     *
     * @return list<VerificationKey> The accepted keys; never empty.
     *
     * @throws OidcFailure If the key set cannot be loaded or contains no accepted key.
     */
    public function loadFresh(ProviderMetadata $metadata): array
    {
        return $this->fetch($metadata, self::suffix($metadata->issuer));
    }
    /**
     * Deletes the cached key set of a tenant domain and its reload marker.
     *
     * New access data delete the cached data of the previous setup in the same step
     * (ANF-KERN-602, supplement N2).
     *
     * @param Issuer $issuer The tenant domain.
     *
     * @throws \RuntimeException If the store cannot delete an entry.
     */
    public function forget(Issuer $issuer): void
    {
        $suffix = self::suffix($issuer);
        $this->store->delete('tuurio-id:jwks:' . $suffix);
        $this->store->delete('tuurio-id:jwks-reload:' . $suffix);
    }
    /**
     * Returns the part of the cache keys that names a tenant domain.
     *
     * @param Issuer $issuer The tenant domain.
     *
     * @return string The SHA-256 digest of the domain.
     */
    private static function suffix(Issuer $issuer): string
    {
        return hash('sha256', $issuer->value);
    }
    /**
     * Reads the cached key set.
     *
     * @param ProviderMetadata $metadata The tenant's metadata.
     * @param string           $suffix   Digest of the tenant domain.
     *
     * @return list<VerificationKey>|null The keys, or null if no valid entry exists.
     */
    private function cached(ProviderMetadata $metadata, string $suffix): ?array
    {
        $cached = $this->store->get('tuurio-id:jwks:' . $suffix);
        if ($cached === null) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($cached);
            if (StrictJson::requiredInt($entry, 'f') === self::FORMAT && $metadata->issuer->equals(StrictJson::requiredString($entry, 'issuer')) && StrictJson::requiredInt($entry, 'fetchedAt') + self::CACHE_SECONDS > $this->clock->now()) {
                return \TuurioId\Core\Oidc\Internal\VerificationKey::listFromKeySet(StrictJson::optionalObject($entry, 'keySet') ?? []);
            }
        } catch (InvalidInput) {
            // An unreadable entry counts as missing.
        }
        return null;
    }
    /**
     * Loads the key set from Tuurio and replaces the cache; a network failure is retried once.
     *
     * @param ProviderMetadata $metadata The tenant's metadata.
     * @param string           $suffix   Digest of the tenant domain.
     *
     * @return list<VerificationKey> The accepted keys.
     *
     * @throws OidcFailure If the key set cannot be loaded or contains no accepted key.
     */
    private function fetch(ProviderMetadata $metadata, string $suffix): array
    {
        $accept = 'application/jwk-set+json, application/json';
        try {
            $result = $this->fetcher->get($metadata->jwksUri, $accept);
        } catch (OidcFailure $failure) {
            if ($failure->kind !== FailureKind::Unreachable) {
                throw $failure;
            }
            $result = $this->fetcher->get($metadata->jwksUri, $accept);
        }
        if ($result->status !== 200 || !in_array($result->contentType, ['application/json', 'application/jwk-set+json'], \true)) {
            $this->logger->warning('tuurio-id.key-set.rejected', $result->logDetails());
            throw new OidcFailure(FailureKind::Misconfigured, 'Key set answered without a JSON document');
        }
        try {
            $keySet = $result->json();
        } catch (InvalidInput) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Key set is not a strict JSON object');
        }
        $keys = \TuurioId\Core\Oidc\Internal\VerificationKey::listFromKeySet($keySet);
        if ($keys === []) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Key set contains no accepted key');
        }
        $this->store->put('tuurio-id:jwks:' . $suffix, StrictJson::encode(['f' => self::FORMAT, 'issuer' => $metadata->issuer->value, 'fetchedAt' => $this->clock->now(), 'keySet' => ['keys' => array_map(static fn(\TuurioId\Core\Oidc\Internal\VerificationKey $key): array => $key->jwk, $keys)]]), self::CACHE_SECONDS);
        $this->logger->info('tuurio-id.key-set.loaded', ['issuer' => $metadata->issuer->value, 'kids' => array_map(static fn(\TuurioId\Core\Oidc\Internal\VerificationKey $key): string => $key->kid, $keys)]);
        return $keys;
    }
    /**
     * Finds a key by its ID.
     *
     * @param list<VerificationKey> $keys The keys.
     * @param string                $kid  The key ID, used only as a search value (ANF-KERN-433).
     *
     * @return VerificationKey|null The key, or null.
     */
    private static function find(array $keys, string $kid): ?\TuurioId\Core\Oidc\Internal\VerificationKey
    {
        foreach ($keys as $key) {
            if ($key->kid === $kid) {
                return $key;
            }
        }
        return null;
    }
}

<?php

/**
 * Loads, checks and caches the tenant's discovery document.
 *
 * Use cases UC-12 and UC-01. Requirements ANF-KERN-308 (discovery only from the configured tenant
 * domain, its `issuer` exactly equal, all endpoints from the checked answer), ANF-KERN-314 (endpoints
 * only `https://`), ANF-KERN-504 (cached data is used while valid), ANF-KERN-603 (the check of the
 * connection loads afresh), ANF-KERN-602 (supplement N2: cached data of the previous setup is deleted)
 * and ANF-KERN-610 (branding).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\Branding;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Keeps the checked discovery of one tenant domain for 24 hours.
 *
 * The cache entry is bound to the tenant domain it was loaded for: its key contains the domain's
 * digest, and the entry repeats the domain, so a changed configuration never uses data of another
 * tenant. A required endpoint that is not `https://` makes the whole document unusable; a logout
 * endpoint that is not `https://` is not used. A network failure is retried once; an answer that
 * fails a check is not retried.
 */
final class DiscoveryLoader
{
    /**
     * How long a checked document stays in the cache ("Fristen Block 3").
     */
    public const CACHE_SECONDS = 86400;
    /**
     * Version of the cache entry's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the loader.
     *
     * @param HttpFetcher     $fetcher The HTTP access.
     * @param ShortLivedStore $store   The cache.
     * @param Clock           $clock   The clock.
     * @param LoggerInterface $logger  The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Internal\HttpFetcher $fetcher, private readonly ShortLivedStore $store, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Returns the checked metadata of a tenant.
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return ProviderMetadata The metadata.
     *
     * @throws OidcFailure If the document cannot be loaded or fails a check.
     */
    public function load(Issuer $issuer): ProviderMetadata
    {
        $key = self::key($issuer);
        $cached = $this->store->get($key);
        if ($cached !== null) {
            $metadata = $this->decodeEntry($issuer, $cached);
            if ($metadata !== null) {
                return $metadata;
            }
            $this->store->delete($key);
        }
        return $this->fetch($issuer, $key);
    }
    /**
     * Reads the checked local discovery without fetching or replacing it (UC-26, ANF-KERN-504).
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return ProviderMetadata|null The valid entry, if any.
     */
    public function cached(Issuer $issuer): ?ProviderMetadata
    {
        $cached = $this->store->get(self::key($issuer));
        return $cached === null ? null : $this->decodeEntry($issuer, $cached);
    }
    /**
     * Applies the same issuer, age and document checks for both readers.
     *
     * @param Issuer $issuer The configured tenant domain.
     * @param string $cached The stored entry.
     *
     * @return ProviderMetadata|null The checked data, or null for a cache miss.
     */
    private function decodeEntry(Issuer $issuer, string $cached): ?ProviderMetadata
    {
        try {
            $entry = StrictJson::decodeObject($cached);
            if (StrictJson::requiredInt($entry, 'f') === self::FORMAT && $issuer->equals(StrictJson::requiredString($entry, 'issuer')) && StrictJson::requiredInt($entry, 'fetchedAt') + self::CACHE_SECONDS > $this->clock->now()) {
                return self::parse($issuer, StrictJson::optionalObject($entry, 'document') ?? []);
            }
        } catch (InvalidInput|OidcFailure) {
            return null;
        }
        return null;
    }
    /**
     * Loads the document from Tuurio without looking into the cache, and replaces the cache with it.
     *
     * The check of the connection uses it (ANF-KERN-603), so an entry stored for earlier access data
     * never answers for the new ones. If loading fails, the cache stays as it was,
     * so sign-ins keep the data that is still valid (ANF-KERN-504).
     *
     * @param Issuer $issuer The tenant domain to check.
     *
     * @return ProviderMetadata The freshly loaded and checked metadata.
     *
     * @throws OidcFailure If the document cannot be loaded or fails a check.
     */
    public function loadFresh(Issuer $issuer): ProviderMetadata
    {
        return $this->fetch($issuer, self::key($issuer));
    }
    /**
     * Deletes the cached document of a tenant domain.
     *
     * New access data delete the cached data of the previous setup in the same step
     * (ANF-KERN-602, supplement N2).
     *
     * @param Issuer $issuer The tenant domain.
     *
     * @throws \RuntimeException If the store cannot delete the entry.
     */
    public function forget(Issuer $issuer): void
    {
        $this->store->delete(self::key($issuer));
    }
    /**
     * Loads the document from Tuurio, checks it and stores it in the cache; a network failure is
     * retried once.
     *
     * @param Issuer $issuer The tenant domain.
     * @param string $key    The cache key of that domain.
     *
     * @return ProviderMetadata The checked metadata.
     *
     * @throws OidcFailure If the document cannot be loaded or fails a check.
     */
    private function fetch(Issuer $issuer, string $key): ProviderMetadata
    {
        try {
            $result = $this->fetcher->get($issuer->discoveryUrl(), 'application/json');
        } catch (OidcFailure $failure) {
            if ($failure->kind !== FailureKind::Unreachable) {
                throw $failure;
            }
            $result = $this->fetcher->get($issuer->discoveryUrl(), 'application/json');
        }
        if ($result->status !== 200 || $result->contentType !== 'application/json') {
            $this->logger->warning('tuurio-id.discovery.rejected', $result->logDetails());
            throw new OidcFailure(FailureKind::Misconfigured, 'Discovery answered without a JSON document');
        }
        try {
            $document = $result->json();
        } catch (InvalidInput) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Discovery is not a strict JSON object');
        }
        $metadata = self::parse($issuer, $document);
        $this->store->put($key, StrictJson::encode(['f' => self::FORMAT, 'issuer' => $issuer->value, 'fetchedAt' => $this->clock->now(), 'document' => self::reduced($metadata)]), self::CACHE_SECONDS);
        return $metadata;
    }
    /**
     * Returns the cache key of a tenant domain.
     *
     * @param Issuer $issuer The tenant domain.
     *
     * @return string The key; it contains only a SHA-256 digest of the domain.
     */
    private static function key(Issuer $issuer): string
    {
        return 'tuurio-id:discovery:' . hash('sha256', $issuer->value);
    }
    /**
     * Checks a discovery document.
     *
     * @param Issuer                  $issuer   The configured tenant domain.
     * @param array<array-key, mixed> $document The decoded document.
     *
     * @return ProviderMetadata The checked metadata.
     *
     * @throws OidcFailure If the `issuer` differs or a required endpoint is missing or not `https://`.
     */
    private static function parse(Issuer $issuer, array $document): ProviderMetadata
    {
        try {
            $named = StrictJson::requiredString($document, 'issuer');
            if (!$issuer->equals($named)) {
                $discovered = preg_match('#^https://[\x21-\x7E]{1,250}$#D', $named) === 1 ? $named : null;
                throw new OidcFailure(FailureKind::Misconfigured, 'Discovery names another issuer', null, null, $discovered);
            }
            $endpoints = [];
            foreach (['authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $name) {
                $endpoint = StrictJson::requiredString($document, $name);
                if (!self::isHttpsEndpoint($endpoint)) {
                    throw new OidcFailure(FailureKind::Misconfigured, 'Discovery endpoint ' . $name . ' is not an https address');
                }
                $endpoints[$name] = $endpoint;
            }
            $endSession = StrictJson::optionalString($document, 'end_session_endpoint');
            $userinfo = StrictJson::optionalString($document, 'userinfo_endpoint');
        } catch (InvalidInput $invalid) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Discovery is incomplete: ' . $invalid->getMessage());
        }
        return new ProviderMetadata($issuer, $endpoints['authorization_endpoint'], $endpoints['token_endpoint'], $endpoints['jwks_uri'], $endSession !== null && self::isHttpsEndpoint($endSession) ? $endSession : null, self::branding($document), $userinfo !== null && self::isHttpsEndpoint($userinfo) ? $userinfo : null);
    }
    /**
     * Reads the branding, if the document names a valid one.
     *
     * @param array<array-key, mixed> $document The decoded document.
     *
     * @return Branding|null The branding, or null if it is absent or malformed.
     */
    private static function branding(array $document): ?Branding
    {
        try {
            $branding = StrictJson::optionalObject($document, 'tuurio_branding');
            if ($branding === null) {
                return null;
            }
            $mode = StrictJson::requiredString($branding, 'effective_mode');
            $showProvider = StrictJson::optionalBool($branding, 'show_provider') ?? \false;
            $name = StrictJson::requiredString($branding, 'display_name');
        } catch (InvalidInput) {
            return null;
        }
        if (!in_array($mode, [Branding::STANDARD, Branding::WHITE_LABEL], \true) || preg_match('/^[^\x00-\x1F\x7F]{1,100}$/Du', $name) !== 1) {
            return null;
        }
        return new Branding($mode, $showProvider, $name);
    }
    /**
     * Tells whether an endpoint is an absolute `https://` address without fragment.
     *
     * @param string $endpoint The address.
     *
     * @return bool True if usable.
     */
    private static function isHttpsEndpoint(string $endpoint): bool
    {
        return strlen($endpoint) <= 2048 && preg_match('#^https://[A-Za-z0-9.-]+(?::[0-9]{1,5})?(?:/[\x21-\x22\x24-\x7E]*)?$#D', $endpoint) === 1;
    }
    /**
     * Returns the checked fields for the cache, in the names of the discovery.
     *
     * @param ProviderMetadata $metadata The checked metadata.
     *
     * @return array<string, mixed> The fields.
     */
    private static function reduced(ProviderMetadata $metadata): array
    {
        $document = ['issuer' => $metadata->issuer->value, 'authorization_endpoint' => $metadata->authorizationEndpoint, 'token_endpoint' => $metadata->tokenEndpoint, 'jwks_uri' => $metadata->jwksUri];
        if ($metadata->endSessionEndpoint !== null) {
            $document['end_session_endpoint'] = $metadata->endSessionEndpoint;
        }
        if ($metadata->userinfoEndpoint !== null) {
            $document['userinfo_endpoint'] = $metadata->userinfoEndpoint;
        }
        if ($metadata->branding !== null) {
            $document['tuurio_branding'] = ['effective_mode' => $metadata->branding->mode, 'show_provider' => $metadata->branding->showProvider, 'display_name' => $metadata->branding->displayName];
        }
        return $document;
    }
}

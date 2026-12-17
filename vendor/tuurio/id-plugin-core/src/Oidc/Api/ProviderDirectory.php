<?php

/**
 * The checked details of the configured tenant.
 *
 * Use cases UC-12 and UC-01. Requirements ANF-KERN-308 (endpoints only from the checked discovery of
 * the configured tenant domain), ANF-KERN-309 (key set from the checked discovery), ANF-KERN-504
 * (cached data used while valid), ANF-KERN-603 (the check of the connection after the setup),
 * ANF-KERN-602 (supplement N2: new access data delete the cached data of the previous setup) and
 * ANF-KERN-610 (label of the sign-in button); E-09.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Internal\DiscoveryLoader;
use TuurioId\Core\Oidc\Internal\HttpFetcher;
use TuurioId\Core\Oidc\Internal\KeySetLoader;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\Issuer;
/**
 * Loads and caches the discovery of a tenant domain, derives the sign-in button from it, and checks
 * the connection to a tenant for the setup.
 *
 * The check ({@see self::check()}) uses the same rules as every sign-in, so a connection that passes
 * it is one the sign-in accepts: it loads the discovery and then the key set afresh, bypassing the
 * cache, and stores what it loaded in the cache; a failed load leaves the cache as it was.
 */
final class ProviderDirectory
{
    /**
     * Loader of the discovery document.
     */
    private readonly DiscoveryLoader $discovery;
    /**
     * Loader of the key set.
     */
    private readonly KeySetLoader $keys;
    /**
     * Creates the directory.
     *
     * @param HttpServices    $http   The binding's HTTP client and factories.
     * @param ShortLivedStore $store  Holds the cached discovery and key set.
     * @param Clock           $clock  The clock.
     * @param LoggerInterface $logger The log.
     */
    public function __construct(HttpServices $http, ShortLivedStore $store, Clock $clock, LoggerInterface $logger)
    {
        $logger = GuardedLogger::around($logger);
        $fetcher = new HttpFetcher($http);
        $this->discovery = new DiscoveryLoader($fetcher, $store, $clock, $logger);
        $this->keys = new KeySetLoader($fetcher, $store, $clock, $logger);
    }
    /**
     * Checks the connection to a tenant: discovery, issuer and key set, in this order.
     *
     * Use case UC-01, step 5, error F3 (ANF-KERN-603). A network failure is retried once, as for every
     * load; an answer that fails a check is not retried. The loaders log the status, content type and
     * length of a rejected answer, never its text (ANF-KERN-501).
     *
     * @param Issuer $issuer The tenant domain to check; never the main domain.
     *
     * @return ConnectionCheck The three lines; the first failed line ends the check.
     *
     * @throws \RuntimeException If the binding's store fails; Tuurio's answers never throw.
     */
    public function check(Issuer $issuer): \TuurioId\Core\Oidc\Api\ConnectionCheck
    {
        try {
            $metadata = $this->discovery->loadFresh($issuer);
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure $failure) {
            // Only a valid `https://` address that differs is another issuer; a document that names
            // no valid issuer is no tenant's discovery.
            return $failure->discoveredIssuer !== null ? \TuurioId\Core\Oidc\Api\ConnectionCheck::otherIssuer() : \TuurioId\Core\Oidc\Api\ConnectionCheck::noTenant($failure->kind);
        }
        try {
            $this->keys->loadFresh($metadata);
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure $failure) {
            return \TuurioId\Core\Oidc\Api\ConnectionCheck::noSigningKey($failure->kind);
        }
        return \TuurioId\Core\Oidc\Api\ConnectionCheck::success();
    }
    /**
     * Deletes the cached discovery and key set of a tenant domain.
     *
     * Use case UC-01, error F8 (ANF-KERN-602, supplement N2): taking over new access data deletes the
     * cached data of the previous setup in the same step, for the old and the new tenant domain.
     *
     * @param Issuer $issuer The tenant domain.
     *
     * @throws \RuntimeException If the store cannot delete an entry.
     */
    public function forget(Issuer $issuer): void
    {
        $this->discovery->forget($issuer);
        $this->keys->forget($issuer);
    }
    /**
     * Returns the checked metadata of a tenant.
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return ProviderMetadata The metadata from the cache or freshly loaded.
     *
     * @throws OidcFailure If the discovery cannot be loaded or fails a check; for another `issuer`
     *                     the failure names Tuurio's spelling ({@see OidcFailure::$discoveredIssuer}).
     */
    public function metadata(Issuer $issuer): \TuurioId\Core\Oidc\Api\ProviderMetadata
    {
        return $this->discovery->load($issuer);
    }
    /**
     * Reads the visitor name locally for a personal data export (UC-26, ANF-KERN-610, ANF-KERN-633).
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return string|null The service name, or null when no valid local branding is available.
     */
    public function cachedServiceName(Issuer $issuer): ?string
    {
        return \TuurioId\Core\Oidc\Api\SignInButton::forBranding($this->discovery->cached($issuer)?->branding)->serviceName();
    }
    /**
     * Returns the label of the sign-in button for a tenant.
     *
     * @param Issuer|null $issuer The configured tenant domain, or null if none is configured.
     *
     * @return SignInButton The label; the neutral one if the discovery is not available.
     */
    public function signInButton(?Issuer $issuer): \TuurioId\Core\Oidc\Api\SignInButton
    {
        if ($issuer === null) {
            return \TuurioId\Core\Oidc\Api\SignInButton::forBranding(null);
        }
        try {
            return \TuurioId\Core\Oidc\Api\SignInButton::forBranding($this->discovery->load($issuer)->branding);
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure) {
            return \TuurioId\Core\Oidc\Api\SignInButton::forBranding(null);
        }
    }
}

<?php

/**
 * Logout tokens from Tuurio: the complete check and the memory of tokens already processed.
 *
 * Use case UC-14, steps 2 and 4, errors F3 and F4. Requirements ANF-KERN-310 (all checks; one `jti`
 * takes effect only once; it is remembered only after the sessions ended), ANF-KERN-306,
 * ANF-KERN-309 (keys from the cached key set, reloaded once for an unknown key ID), ANF-KERN-433 and
 * ANF-KERN-504 (cached discovery and key set are used while they are valid).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Internal\HttpFetcher;
use TuurioId\Core\Oidc\Internal\KeySetLoader;
use TuurioId\Core\Oidc\Internal\LogoutTokenValidator;
use TuurioId\Core\Oidc\Internal\SignatureVerifier;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * Checks a logout token against the configured connection and remembers processed tokens.
 *
 * The caller checks the token, asks {@see self::isProcessed()}, ends the sessions, and only then calls
 * {@see self::markProcessed()}. If ending the sessions fails, the token is not remembered, so Tuurio's
 * repetition of the same token takes effect (ANF-KERN-310). Ending sessions can be repeated without
 * harm, so two copies of one token that arrive at the same moment end the same sessions and nothing
 * more. A token is remembered until it expires plus the clock tolerance ("Fristen
 * Block 3"); after that, its expiry refuses it anyway.
 *
 * Module description: see {@see OidcModule}.
 */
final class LogoutTokens
{
    /**
     * Checks the token itself.
     */
    private readonly LogoutTokenValidator $validator;
    /**
     * Creates the logout token check.
     *
     * @param ProviderDirectory $provider The tenant's checked discovery.
     * @param HttpServices      $http     The binding's HTTP client and factories.
     * @param ShortLivedStore   $store    Holds the cached key set and the processed tokens.
     * @param Clock             $clock    The clock.
     * @param LoggerInterface   $logger   The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Api\ProviderDirectory $provider, HttpServices $http, private readonly ShortLivedStore $store, private readonly Clock $clock, LoggerInterface $logger)
    {
        $logger = GuardedLogger::around($logger);
        $this->validator = new LogoutTokenValidator(new KeySetLoader(new HttpFetcher($http), $store, $clock, $logger), new SignatureVerifier());
    }
    /**
     * Checks a logout token completely.
     *
     * @param Connection $connection The website's connection.
     * @param string     $token      The value of `logout_token` as Tuurio sent it.
     *
     * @return VerifiedLogout The checked claims.
     *
     * @throws OidcFailure Of kind {@see FailureKind::Rejected} if a check fails; of kind
     *                     {@see FailureKind::Unreachable} or {@see FailureKind::Misconfigured} if the
     *                     discovery or the key set is neither cached nor available.
     */
    public function verify(
        Connection $connection,
        #[\SensitiveParameter]
        string $token
    ): \TuurioId\Core\Oidc\Api\VerifiedLogout
    {
        $metadata = $this->provider->metadata($connection->issuer);
        return $this->validator->validate($token, $metadata, $connection->clientId, $this->clock->now());
    }
    /**
     * Tells whether a token with the same identifier already took effect.
     *
     * Reads the store at every call, because another delivery of the same token may have finished in
     * between.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return bool True if it was processed before and is still remembered.
     *
     * @phpstan-impure
     */
    public function isProcessed(\TuurioId\Core\Oidc\Api\VerifiedLogout $logout): bool
    {
        return $this->store->get(self::key($logout)) !== null;
    }
    /**
     * Remembers a token as processed, after its sessions ended.
     *
     * @param VerifiedLogout $logout The checked token.
     */
    public function markProcessed(\TuurioId\Core\Oidc\Api\VerifiedLogout $logout): void
    {
        $ttl = max(1, $logout->expiresAt + \TuurioId\Core\Oidc\Api\TokenRules::CLOCK_SKEW_SECONDS - $this->clock->now());
        $this->store->add(self::key($logout), '1', $ttl);
    }
    /**
     * Returns the store key of a token's identifier.
     *
     * @param VerifiedLogout $logout The checked token.
     *
     * @return string The key; it contains only a SHA-256 digest of tenant domain and `jti`.
     */
    private static function key(\TuurioId\Core\Oidc\Api\VerifiedLogout $logout): string
    {
        return 'tuurio-id:logout-jti:' . hash('sha256', $logout->issuer->value . "\n" . $logout->tokenId);
    }
}

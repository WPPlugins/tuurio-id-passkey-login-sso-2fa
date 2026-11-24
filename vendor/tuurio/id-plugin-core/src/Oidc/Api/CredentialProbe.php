<?php

/**
 * Asks Tuurio's token endpoint whether it accepts the website's access data, without a person.
 *
 * Use cases UC-03 (D12, step 5) and UC-06 (scope). Requirements ANF-KERN-623 (an invalid code with the
 * website's access data: `invalid_grant` means accepted, `invalid_client` rejected, every other answer
 * is no proof; a stored secret that cannot be decrypted is its own reason, and then no request goes to
 * Tuurio), ANF-KERN-501 (of Tuurio's answer only error code, status, content type and length are
 * logged) and ANF-KERN-503 (the call has the client's time limit and is not repeated).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Oidc\Internal\HttpFetcher;
use TuurioId\Core\Oidc\Internal\TokenExchange;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\RandomSource;
/**
 * Redeems a code that does not exist, with a random PKCE verifier, through the same exchange every
 * sign-in uses, so client authentication is exactly the sign-in's.
 *
 * Every probe stands in the audit log of the tenant at Tuurio as a failed redemption; the caller runs
 * it rarely (once a day, "Fristen Block 6b").
 */
final class CredentialProbe
{
    /**
     * The code sent; Tuurio never issues one of this form.
     */
    public const CODE = 'tuurio-id-check-of-the-access-data';
    /**
     * The exchange at the token endpoint.
     */
    private readonly TokenExchange $exchange;
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the probe.
     *
     * @param ProviderDirectory  $provider The tenant's checked discovery.
     * @param HttpServices       $http     The binding's HTTP client and factories.
     * @param ClientSecretSource $secrets  The website's client secret.
     * @param RandomSource       $random   Source of the PKCE verifier.
     * @param LoggerInterface    $logger   The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Api\ProviderDirectory $provider, HttpServices $http, private readonly ClientSecretSource $secrets, private readonly RandomSource $random, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->exchange = new TokenExchange(new HttpFetcher($http), $secrets, $this->logger);
    }
    /**
     * Probes the access data.
     *
     * @param Connection $connection  The website's connection.
     * @param string     $redirectUri The website's return address, as every sign-in sends it.
     *
     * @return CredentialProbeResult The outcome and Tuurio's error code, if it sent one.
     */
    public function probe(Connection $connection, string $redirectUri): \TuurioId\Core\Oidc\Api\CredentialProbeResult
    {
        try {
            $secret = $this->secrets->clientSecret();
        } catch (\RuntimeException) {
            $this->logger->warning('tuurio-id.credential-check.result', ['outcome' => \TuurioId\Core\Oidc\Api\CredentialProbeResult::SECRET_UNREADABLE]);
            return new \TuurioId\Core\Oidc\Api\CredentialProbeResult(\TuurioId\Core\Oidc\Api\CredentialProbeResult::SECRET_UNREADABLE, null);
        }
        if ($secret === '') {
            return new \TuurioId\Core\Oidc\Api\CredentialProbeResult(\TuurioId\Core\Oidc\Api\CredentialProbeResult::NO_SECRET, null);
        }
        try {
            $metadata = $this->provider->metadata($connection->issuer);
            $this->exchange->redeem($metadata, $connection->clientId, self::CODE, $redirectUri, Base64Url::encode($this->random->bytes(32)));
            $result = new \TuurioId\Core\Oidc\Api\CredentialProbeResult(\TuurioId\Core\Oidc\Api\CredentialProbeResult::NOT_CHECKED, null);
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure $failure) {
            $result = new \TuurioId\Core\Oidc\Api\CredentialProbeResult(match ($failure->providerError) {
                'invalid_grant' => \TuurioId\Core\Oidc\Api\CredentialProbeResult::ACCEPTED,
                'invalid_client' => \TuurioId\Core\Oidc\Api\CredentialProbeResult::REJECTED,
                default => \TuurioId\Core\Oidc\Api\CredentialProbeResult::NOT_CHECKED,
            }, $failure->providerError);
        }
        $this->logger->info('tuurio-id.credential-check.result', ['outcome' => $result->outcome, 'error' => $result->error]);
        return $result;
    }
}

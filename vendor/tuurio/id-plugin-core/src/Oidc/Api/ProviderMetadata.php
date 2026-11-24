<?php

/**
 * The checked details of the tenant's discovery.
 *
 * Use case UC-12. Requirements ANF-KERN-308 (all endpoints come from the checked discovery of the
 * configured tenant domain), ANF-KERN-314 (only `https://`) and ANF-KERN-610 (branding).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\Issuer;
/**
 * Holds the endpoints and the branding of one tenant, after {@see ProviderDirectory} checked them.
 */
final class ProviderMetadata
{
    /**
     * Creates the metadata.
     *
     * @param Issuer        $issuer                The tenant domain; equal to the discovery's `issuer`.
     * @param string        $authorizationEndpoint `https://` address of the authorization endpoint.
     * @param string        $tokenEndpoint         `https://` address of the token endpoint.
     * @param string        $jwksUri               `https://` address of the key set.
     * @param string|null   $endSessionEndpoint    `https://` address of the logout endpoint, if named.
     * @param Branding|null $branding              The branding, if the discovery names a valid one.
     * @param string|null   $userinfoEndpoint      `https://` address of the UserInfo endpoint, if named; the
     *                                             core asks it only for the person's name (ANF-KERN-143).
     */
    public function __construct(public readonly Issuer $issuer, public readonly string $authorizationEndpoint, public readonly string $tokenEndpoint, public readonly string $jwksUri, public readonly ?string $endSessionEndpoint, public readonly ?\TuurioId\Core\Oidc\Api\Branding $branding, public readonly ?string $userinfoEndpoint = null)
    {
    }
}

<?php

/**
 * The tenant domain the website is connected to: the one issuer the core trusts.
 *
 * Use cases UC-12, UC-14, UC-08 and UC-01 (error F3). Requirements ANF-KERN-305 (4) and ANF-KERN-308
 * (`iss` and the discovery's `issuer` exactly equal to the configured tenant domain, never the main
 * domain), ANF-KERN-307 (the core is bound to exactly one tenant domain), ANF-KERN-603 (the main
 * domain is refused with a hint) and ANF-KERN-134.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Holds the configured tenant domain and the one comparison every check uses.
 *
 * The comparison is byte for byte ({@see self::equals()}): a trailing slash or another letter case is
 * a different issuer, as OpenID Connect Discovery section 4.3 requires. This is the single definition
 * of "same tenant domain" in the core. The main domain `id.tuurio.com` serves no
 * tenant's keys and is never accepted, in any letter case.
 */
final class Issuer
{
    /**
     * Tuurio's main domain, which is not a tenant domain (ANF-KERN-308).
     */
    public const MAIN_DOMAIN = 'id.tuurio.com';
    /**
     * Creates the issuer after validation.
     *
     * @param string $value The tenant domain, for example `https://customer.id.tuurio.com`.
     */
    private function __construct(public readonly string $value)
    {
    }
    /**
     * Validates a tenant domain.
     *
     * @param string $value The tenant domain as configured.
     *
     * @return self The issuer.
     *
     * @throws InvalidInput If the value is not an `https://` URL with a host and without user
     *                      information, query or fragment, or if it names the main domain.
     */
    public static function fromString(string $value): self
    {
        if (strlen($value) > 255 || preg_match('#^https://[A-Za-z0-9.-]+(?::[0-9]{1,5})?(?:/[A-Za-z0-9._~!$&\'()*+,;=:@%/-]*)?$#D', $value) !== 1) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Tenant domain is not an https URL without query, fragment or user information');
        }
        $host = parse_url($value, \PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Tenant domain has no host');
        }
        if (self::namesMainDomain($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Tenant domain is the main domain');
        }
        return new self($value);
    }
    /**
     * Tells whether an address names Tuurio's main domain.
     *
     * The one definition of "the main domain" in the core: the setup uses it to tell the administrator
     * that the general address of Tuurio was entered (UC-01 F3), and {@see self::fromString()} never
     * accepts such an address.
     *
     * @param string $value An address, as entered or configured.
     *
     * @return bool True if its host is {@see self::MAIN_DOMAIN}, in any letter case.
     */
    public static function namesMainDomain(string $value): bool
    {
        $host = parse_url($value, \PHP_URL_HOST);
        return is_string($host) && strtolower($host) === self::MAIN_DOMAIN;
    }
    /**
     * Tells whether another issuer value names this tenant domain.
     *
     * @param string $other An `iss` claim or a discovery `issuer`.
     *
     * @return bool True only if both strings are identical.
     */
    public function equals(string $other): bool
    {
        return $other === $this->value;
    }
    /**
     * Returns the address of the tenant's discovery document.
     *
     * @return string The issuer without a terminating slash, followed by
     *                `/.well-known/openid-configuration` (OpenID Connect Discovery section 4).
     */
    public function discoveryUrl(): string
    {
        return rtrim($this->value, '/') . '/.well-known/openid-configuration';
    }
}

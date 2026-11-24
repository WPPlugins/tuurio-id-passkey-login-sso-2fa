<?php

/**
 * The website's connection to its Tuurio tenant.
 *
 * Use case UC-12. Requirements ANF-KERN-307 (bound to exactly one tenant domain), ANF-KERN-304 (the
 * code is redeemed with the website's client ID) and ANF-KERN-136 (a flow relies on the connection it
 * began with; one definition of "the connection is unchanged").
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\Issuer;
/**
 * Holds tenant domain and client ID; the client secret stays with the system binding.
 */
final class Connection
{
    /**
     * Creates the connection.
     *
     * @param Issuer $issuer   The tenant domain.
     * @param string $clientId The website's client ID at Tuurio: 1 to 255 visible ASCII characters.
     */
    public function __construct(public readonly Issuer $issuer, public readonly string $clientId)
    {
    }
    /**
     * Tells whether another connection is this one.
     *
     * @param self $other The other connection.
     *
     * @return bool True if tenant domain and client ID are identical.
     */
    public function equals(self $other): bool
    {
        return $this->issuer->equals($other->issuer->value) && $other->clientId === $this->clientId;
    }
}

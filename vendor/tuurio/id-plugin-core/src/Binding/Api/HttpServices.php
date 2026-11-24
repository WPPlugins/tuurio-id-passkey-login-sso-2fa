<?php

/**
 * The HTTP services the system binding provides for calls to Tuurio.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-706 (HTTP only through PSR-18 with PSR-7 and
 * PSR-17), ANF-KERN-314 (TLS 1.2 or later with certificate check that cannot be switched off; no
 * redirects followed) and ANF-KERN-503 (a time limit per call).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioIdVendor\Psr\Http\Client\ClientInterface;
use TuurioIdVendor\Psr\Http\Message\RequestFactoryInterface;
use TuurioIdVendor\Psr\Http\Message\StreamFactoryInterface;
/**
 * Bundles the PSR-18 client and the PSR-17 factories.
 *
 * The client must verify certificates, use TLS 1.2 or later, follow no redirects and give up after
 * 10 seconds ("Fristen Block 5"); the core treats any redirect status it still receives as an error.
 * The guided setup may use a second client with the same guarantees that gives up after 15 seconds,
 * because Tuurio creates the website's client in one of its calls ({@see self::$provisioning};
 * ANF-KERN-503); without it the guided setup uses the first.
 * The contract test `HttpServicesContract` holds these guarantees; every binding runs it against its
 * own client with hosts for each case. The core also uses the client to call the website's own return
 * address from inside (check D14), so the client must not be limited to Tuurio's hosts.
 */
final class HttpServices
{
    /**
     * Creates the bundle.
     *
     * @param ClientInterface         $client   PSR-18 client configured as described above.
     * @param RequestFactoryInterface $requests PSR-17 factory for requests.
     * @param StreamFactoryInterface  $streams  PSR-17 factory for request bodies.
     * @param ClientInterface|null    $provisioning PSR-18 client for the guided setup, configured as
     *                                              described above but with a time limit of 15
     *                                              seconds; null to use `$client`.
     */
    public function __construct(public readonly ClientInterface $client, public readonly RequestFactoryInterface $requests, public readonly StreamFactoryInterface $streams, public readonly ?ClientInterface $provisioning = null)
    {
    }
}

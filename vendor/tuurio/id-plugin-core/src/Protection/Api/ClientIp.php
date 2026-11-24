<?php

/**
 * The IP address of a visitor, for limits and the log.
 *
 * Use case UC-12, step 0. Requirement ANF-KERN-430: the address is taken from the details of a
 * trusted upstream server (proxy) only, otherwise from the direct connection; `X-Forwarded-For` from
 * visitors is ignored.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\ClientAddressSource;
/**
 * Resolves the visitor's address from the binding's source or from the direct connection and trusted
 * proxies.
 *
 * One rule, never two: if the binding offers a {@see ClientAddressSource}, its answer alone counts and
 * the core's list of trusted proxies is not applied, because a second reading of `X-Forwarded-For` could
 * disagree with the host's and let a visitor pick the reading that suits them. Otherwise, if the
 * direct connection comes from a trusted proxy, the core reads `X-Forwarded-For` from the right and takes the first address that is not a trusted proxy itself. A malformed entry stops the walk,
 * and the last trusted hop counts; a visitor can therefore never choose the address that counts.
 */
final class ClientIp
{
    /**
     * Prevents instances; the class offers a static helper only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the visitor's IP address.
     *
     * @param ServerRequestInterface   $request        The request; `REMOTE_ADDR` is the direct connection.
     * @param list<string>             $trustedProxies IP addresses of trusted proxies; not applied while
     *                                                 a source is given.
     * @param ClientAddressSource|null $source         The host's own resolution, if the binding offers
     *                                                 one; null resolves from the request as before.
     *
     * @return string|null The address in canonical form; null if the direct connection has none, or if
     *                     the source has none or gives a value that is no address.
     *
     * @throws \Throwable Whatever the source throws, unchanged; every caller refuses within its last error
     *                    handling (ANF-KERN-502).
     */
    public static function resolve(ServerRequestInterface $request, array $trustedProxies, ?ClientAddressSource $source = null): ?string
    {
        if ($source !== null) {
            $delivered = $source->clientAddress($request);
            return $delivered === null ? null : self::canonical(trim($delivered));
        }
        $remote = $request->getServerParams()['REMOTE_ADDR'] ?? null;
        $address = is_string($remote) ? self::canonical($remote) : null;
        if ($address === null) {
            return null;
        }
        $trusted = array_filter(array_map(self::canonical(...), $trustedProxies));
        if (!in_array($address, $trusted, \true)) {
            return $address;
        }
        $hops = array_reverse(array_map('trim', explode(',', $request->getHeaderLine('X-Forwarded-For'))));
        foreach ($hops as $hop) {
            $hopAddress = self::canonical($hop);
            if ($hopAddress === null) {
                break;
            }
            if (!in_array($hopAddress, $trusted, \true)) {
                return $hopAddress;
            }
            $address = $hopAddress;
        }
        return $address;
    }
    /**
     * Brings an IP address into one spelling.
     *
     * @param string $address An IPv4 or IPv6 address.
     *
     * @return string|null The canonical spelling, or null if the value is not an IP address.
     */
    private static function canonical(string $address): ?string
    {
        if (filter_var($address, \FILTER_VALIDATE_IP) === \false) {
            return null;
        }
        $packed = inet_pton($address);
        $canonical = $packed === \false ? \false : inet_ntop($packed);
        return $canonical === \false ? null : $canonical;
    }
}

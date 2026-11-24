<?php

/**
 * Adds query parameters to an address, in front of its fragment.
 *
 * Use cases UC-12 and UC-13. Requirements ANF-KERN-301 (the authorization request carries its
 * parameters in the query of Tuurio's endpoint), ANF-KERN-312 and ANF-KERN-501 (a fixed message
 * reaches the page it is meant for).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Composes an address from a validated address and query parameters.
 *
 * This is the single place in the core that adds parameters to an address. The
 * parameters go into the query, never into the fragment: an address such as `…/settings#security`
 * becomes `…/settings?name=value#security`, and an address that already has a query gets them
 * appended with `&`. Names and values are percent-encoded as RFC 3986 section 3.4 requires, so no
 * value can end the query or begin a fragment. Appending text after the whole address would be wrong:
 * behind a `#` the parameters belong to the fragment, which the browser never sends to the server.
 */
final class AddressQuery
{
    /**
     * Prevents instances; the class offers a static helper only.
     */
    private function __construct()
    {
    }
    /**
     * Adds parameters to the query of an address.
     *
     * @param string                $address    An absolute address the caller has validated.
     * @param array<string, string> $parameters Names and values, in this order.
     *
     * @return string The address with the parameters at the end of its query, its fragment kept; the
     *                address unchanged if there are no parameters.
     */
    public static function append(string $address, array $parameters): string
    {
        $query = http_build_query($parameters, '', '&', \PHP_QUERY_RFC3986);
        if ($query === '') {
            return $address;
        }
        $hash = strpos($address, '#');
        $base = $hash === \false ? $address : substr($address, 0, $hash);
        $fragment = $hash === \false ? '' : substr($address, $hash);
        if (!str_contains($base, '?')) {
            $separator = '?';
        } elseif (str_ends_with($base, '?') || str_ends_with($base, '&')) {
            $separator = '';
        } else {
            $separator = '&';
        }
        return $base . $separator . $query . $fragment;
    }
}

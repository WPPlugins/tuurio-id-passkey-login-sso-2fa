<?php

/**
 * The shortened form of an IP address, the only form the core's log keeps.
 *
 * Use cases UC-26 and UC-40. Requirement ANF-KERN-631 with decision DR-004 (IP addresses are shortened
 * before they are stored in the log: IPv4 keeps its first three parts and ends in 0, IPv6 keeps its
 * first 48 bits).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Shortens IPv4 and IPv6 addresses; anything else is no address and is not kept.
 *
 * Why the cut lies there: the last part of an IPv4 address and everything after the first 48 bits of an
 * IPv6 address point to one connection, while the rest still shows the network a request came from,
 * which is what an administrator needs to follow an incident (data minimisation, STD-501 Art. 5 (1) (c)).
 * An IPv6 address that carries an IPv4 address (`::ffff:198.51.100.7`) is shortened as that IPv4
 * address, because its first 48 bits are always zero and would keep nothing useful.
 *
 * Example:
 *
 * ```php
 * LogIpAddress::shorten('198.51.100.7');        // '198.51.100.0'
 * LogIpAddress::shorten('2001:db8:85a3:8d3::1'); // '2001:db8:85a3::'
 * ```
 */
final class LogIpAddress
{
    /**
     * Prevents instances; the class offers its rule only.
     */
    private function __construct()
    {
    }
    /**
     * Shortens an address.
     *
     * @param string $address An IPv4 or IPv6 address, for example from the request.
     *
     * @return string|null The shortened address in its usual text form, or null if the value is no
     *                     address.
     */
    public static function shorten(string $address): ?string
    {
        $packed = @inet_pton(trim($address));
        if (!is_string($packed)) {
            return null;
        }
        if (strlen($packed) === 16 && str_starts_with($packed, str_repeat("\x00", 10) . "\xff\xff")) {
            $packed = substr($packed, 12);
        }
        $kept = strlen($packed) === 4 ? 3 : 6;
        $text = inet_ntop(substr($packed, 0, $kept) . str_repeat("\x00", strlen($packed) - $kept));
        return is_string($text) ? $text : null;
    }
}

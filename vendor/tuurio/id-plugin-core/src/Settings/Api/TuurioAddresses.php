<?php

/**
 * The addresses the administrator enters at Tuurio for this website and every area of it.
 *
 * Use case UC-01, required details, error F4. Requirements ANF-KERN-604 (the return address after
 * sign-in, the return address after sign-out and the address for logout notifications from server to
 * server, all built from the configured website address; a hint if the logout notification address is
 * not publicly reachable), ANF-KERN-138 (1) (the duties towards Tuurio refer to the list of website
 * addresses of every area), ANF-WP-112 (one website at Tuurio with the return and logout addresses of
 * every site) and ANF-KERN-430 (addresses come from the configuration, never from request headers).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Diagnostics\Api\RegisteredAddresses;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Takes the addresses from the website address the system binding configured, and judges whether
 * Tuurio can reach the logout notification address.
 *
 * The judgement looks at the address alone, without asking the network: Tuurio sends logout
 * notifications only to public `https://` addresses (UC-01 F4). An address counts as not public if
 * it is not `https://`, if its host is an IP address in a private or reserved range (private
 * networks, loopback, link-local and reserved ranges), if its host name has no dot, or if it ends in a
 * name that is not delegated on the internet: `localhost`, `local`, `test`, `invalid`, `example`,
 * `internal`, `home.arpa` and `lan`. An internal name below a public domain, such as
 * `intranet.example.com` in a company network, is not recognised, nor an address of a provider's
 * shared address space; the diagnosis checks the reachability itself later (ANF-KERN-621, D4).
 *
 * Tuurio keeps a set of return addresses per website but one address of logout notifications: the list
 * names the two return addresses of every address of every area, each once, and the logout
 * notification address of the main address only
 * ({@see \TuurioId\Core\Diagnostics\Api\RegisteredAddresses::mainAddress()}).
 */
final class TuurioAddresses
{
    /**
     * Names below which no address is reachable from the internet: special-use names (RFC 6761,
     * RFC 6762, RFC 8375), the name reserved for private use and the name home networks commonly use.
     */
    public const NOT_PUBLIC_NAMES = ['localhost', 'local', 'test', 'invalid', 'example', 'internal', 'home.arpa', 'lan'];
    /**
     * Creates the addresses.
     *
     * @param string       $loginReturn              Return address after the sign-in at Tuurio, of the main
     *                                               address.
     * @param string       $logoutReturn             Return address after the sign-out at Tuurio, of the
     *                                               main address.
     * @param string       $logoutNotification       Address for logout notifications from server to
     *                                               server, of the main address.
     * @param bool         $logoutNotificationPublic True if Tuurio can reach the logout notification
     *                                               address, as far as the address shows.
     * @param list<string> $loginReturns             Every return address after the sign-in, the main
     *                                               one first, each once.
     * @param list<string> $logoutReturns            Every return address after the sign-out, the main
     *                                               one first, each once.
     */
    private function __construct(public readonly string $loginReturn, public readonly string $logoutReturn, public readonly string $logoutNotification, public readonly bool $logoutNotificationPublic, public readonly array $loginReturns, public readonly array $logoutReturns)
    {
    }
    /**
     * Takes the addresses from the configured website address.
     *
     * @param SiteAddress $site The website address of the installation, as the binding configured it.
     *
     * @return self The addresses of the one website address and the judgement on its logout notification
     *              address.
     */
    public static function fromSite(SiteAddress $site): self
    {
        return self::fromAreas([new SiteArea('main', '', [$site])]);
    }
    /**
     * Takes the addresses from every area of the installation.
     *
     * @param list<SiteArea> $areas Every area with all its addresses, the main area first, as the
     *                              binding lists them.
     *
     * @return self The return addresses of every address of every area, each once, the logout
     *              notification address of the main address and the judgement on it.
     *
     * @throws \InvalidArgumentException If no area is given.
     */
    public static function fromAreas(array $areas): self
    {
        $main = RegisteredAddresses::mainAddress($areas);
        $loginReturns = [];
        $logoutReturns = [];
        foreach ($areas as $area) {
            foreach ($area->addresses as $address) {
                $loginReturns[] = $address->callbackUrl;
                $logoutReturns[] = $address->postLogoutUrl;
            }
        }
        return new self($main->callbackUrl, $main->postLogoutUrl, $main->backChannelLogoutUrl, self::isPublic($main->backChannelLogoutUrl), array_values(array_unique($loginReturns)), array_values(array_unique($logoutReturns)));
    }
    /**
     * Tells whether an address can be reached from the internet, judged from the address alone.
     *
     * @param string $url An absolute address.
     *
     * @return bool False if the address is not `https://` or names a host that is not public by the
     *              rules of the class; true otherwise.
     */
    public static function isPublic(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])) {
            return \false;
        }
        $host = rtrim(strtolower(trim($parts['host'], '[]')), '.');
        if (filter_var($host, \FILTER_VALIDATE_IP) !== \false) {
            return filter_var($host, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE) !== \false;
        }
        if (!str_contains($host, '.')) {
            return \false;
        }
        foreach (self::NOT_PUBLIC_NAMES as $name) {
            if ($host === $name || str_ends_with($host, '.' . $name)) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Returns the addresses in the order the page shows them, each with its label.
     *
     * @return list<array{UserMessage, string}> Label and address: every return address after sign-in,
     *                                          every return address after sign-out, then the one
     *                                          address of logout notifications; the labels are the ones
     *                                          Tuurio uses.
     */
    public function lines(): array
    {
        $lines = [];
        foreach ($this->loginReturns as $url) {
            $lines[] = [UserMessage::AddressLoginReturn, $url];
        }
        foreach ($this->logoutReturns as $url) {
            $lines[] = [UserMessage::AddressLogoutReturn, $url];
        }
        $lines[] = [UserMessage::AddressLogoutNotification, $this->logoutNotification];
        return $lines;
    }
    /**
     * Returns the hint the page shows below the addresses.
     *
     * @return UserMessage|null {@see UserMessage::LogoutAddressNotPublic} if Tuurio cannot reach the
     *                          logout notification address; null otherwise.
     */
    public function hint(): ?UserMessage
    {
        return $this->logoutNotificationPublic ? null : UserMessage::LogoutAddressNotPublic;
    }
}

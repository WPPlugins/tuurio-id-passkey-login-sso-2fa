<?php

/**
 * One configured address of the website and the fixed addresses the core uses on it.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-KERN-138 (one or more website addresses per
 * area; the return goes to the address where the sign-in began, and only if it is configured),
 * ANF-KERN-312 (redirect only to pages of the own website), ANF-KERN-430 (addresses come from the
 * configuration, never from request headers) and ANF-KERN-604 (the return, post-logout and
 * back-channel logout addresses).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Holds a base address and the core's addresses below it, and decides what is a page of this website.
 *
 * The system binding builds it from its own configuration. {@see self::contains()} is the single
 * definition of "a page of the own website" in the core: same scheme, same host
 * (letter case does not matter in host names), same port, and a path below the base path, without
 * user information, back-slashes, control characters or `.` and `..` segments. The scheme is `https`;
 * plain `http` is accepted only for `localhost`, `127.0.0.1` and `[::1]`, the loopback addresses that
 * Tuurio accepts without HTTPS for development.
 *
 * Every address is kept with its host in lower case, in the form in which Tuurio registers and returns
 * it, and otherwise exactly as configured (ANF-KERN-602 (b), ANF-KERN-604, ANF-TID-201): Tuurio writes
 * scheme and host of a registered address in lower case and keeps port, path and query character by
 * character (`ProvisioningApplicationIntentPolicy.kt` in `Tuurio/auth`, `rebuildExact()`), and it
 * compares the return address of a sign-in exactly with the registered one. A website configured as
 * `https://SHOP.example/` would otherwise show and send addresses that Tuurio's proof of the guided
 * setup names differently, and sign in with a return address that Tuurio does not know. Browsers
 * write host names in lower case too, so pages and redirects stay the same.
 */
final class SiteAddress
{
    /**
     * Hosts on which plain `http` is accepted: the loopback addresses that Tuurio accepts without HTTPS
     * for development (`ProvisioningApplicationIntentPolicy.kt` in `Tuurio/auth`,
     * `isExplicitLoopbackHost()`).
     */
    public const LOOPBACK_HOSTS = ['localhost', '127.0.0.1', '[::1]'];
    /**
     * Scheme, lower-case host and port of the base address.
     *
     * @var array{scheme: string, host: string, port: int}
     */
    private readonly array $origin;
    /**
     * Path of the base address, ending with `/`.
     */
    private readonly string $basePath;
    /**
     * Absolute base address of the website (area), ending with `/`, with its host in lower case.
     */
    public readonly string $baseUrl;
    /**
     * Start page; the target when no other target is valid.
     */
    public readonly string $homeUrl;
    /**
     * Sign-in page of the website, which shows the core's messages.
     */
    public readonly string $signInPageUrl;
    /**
     * Return address after the Tuurio sign-in (`redirect_uri`), with its host in lower case.
     */
    public readonly string $callbackUrl;
    /**
     * Return address after the Tuurio sign-out, with its host in lower case.
     */
    public readonly string $postLogoutUrl;
    /**
     * Address for logout tokens from server to server, with its host in lower case.
     */
    public readonly string $backChannelLogoutUrl;
    /**
     * Creates the address set after validation, each address with its host in lower case.
     *
     * @param string $baseUrl              Absolute base address of the website (area), ending with `/`.
     * @param string $homeUrl              Start page; the target when no other target is valid.
     * @param string $signInPageUrl        Sign-in page of the website, which shows the core's messages.
     * @param string $callbackUrl          Return address after the Tuurio sign-in (`redirect_uri`).
     * @param string $postLogoutUrl        Return address after the Tuurio sign-out.
     * @param string $backChannelLogoutUrl Address for logout tokens from server to server.
     *
     * @throws InvalidInput If the base address is not an absolute `https` address with a path ending
     *                      in `/`, or if another address is not a page of this website.
     */
    public function __construct(string $baseUrl, string $homeUrl, string $signInPageUrl, string $callbackUrl, string $postLogoutUrl, string $backChannelLogoutUrl)
    {
        $parts = self::parse($baseUrl);
        if ($parts === null || !str_ends_with($parts['path'], '/') || $parts['query'] || $parts['fragment']) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Base address is not an absolute address with a path ending in "/"');
        }
        $this->origin = ['scheme' => $parts['scheme'], 'host' => $parts['host'], 'port' => $parts['port']];
        $this->basePath = $parts['path'];
        foreach ([$homeUrl, $signInPageUrl, $callbackUrl, $postLogoutUrl, $backChannelLogoutUrl] as $url) {
            if (!$this->contains($url)) {
                throw new \TuurioId\Core\Shared\Api\InvalidInput('A configured address is not a page of this website');
            }
        }
        $this->baseUrl = self::withLowerCaseHost($baseUrl);
        $this->homeUrl = self::withLowerCaseHost($homeUrl);
        $this->signInPageUrl = self::withLowerCaseHost($signInPageUrl);
        $this->callbackUrl = self::withLowerCaseHost($callbackUrl);
        $this->postLogoutUrl = self::withLowerCaseHost($postLogoutUrl);
        $this->backChannelLogoutUrl = self::withLowerCaseHost($backChannelLogoutUrl);
    }
    /**
     * Tells whether an address is a page of this website.
     *
     * @param string $url An absolute address, for example a sign-in target.
     *
     * @return bool True if scheme, host and port match the base address and the path lies below its
     *              path; false for every other value, including relative addresses.
     */
    public function contains(string $url): bool
    {
        $parts = self::parse($url);
        if ($parts === null) {
            return \false;
        }
        return $parts['scheme'] === $this->origin['scheme'] && $parts['host'] === $this->origin['host'] && $parts['port'] === $this->origin['port'] && str_starts_with($parts['path'], $this->basePath);
    }
    /**
     * Tells whether a value has the form of a return address that Tuurio registers for a website.
     *
     * Use case UC-01, steps 3 and 4, and UC-03 D11 (ANF-KERN-602 (e), (7), ANF-KERN-604,
     * ANF-KERN-621): the one definition that the check of Tuurio's proof after the guided setup, the
     * record of the addresses shown for the setup by hand and the reading and writing of the stored
     * registration share. It accepts what a website's addresses may be: `https://`
     * with 1 to 2 040 visible ASCII characters after it, and plain `http://` only on one of
     * {@see self::LOOPBACK_HOSTS}, at most 2 048 characters in all and without user information, as
     * Tuurio registers such an address too. Without the exception for loopback addresses, the guided
     * setup of a development website on `http://localhost` would create a client at Tuurio and then
     * refuse its credentials.
     *
     * @param string $url The value.
     *
     * @return bool True for an `https://` address of visible ASCII, or an `http://` address on a
     *              loopback host.
     */
    public static function isReturnAddress(string $url): bool
    {
        if (preg_match('#^https://[\x21-\x7E]{1,2040}$#D', $url) === 1) {
            return \true;
        }
        if (strlen($url) > 2048 || preg_match('#^http://[\x21-\x7E]+$#D', $url) !== 1) {
            return \false;
        }
        $parts = parse_url($url);
        return is_array($parts) && !isset($parts['user']) && !isset($parts['pass']) && in_array(strtolower($parts['host'] ?? ''), self::LOOPBACK_HOSTS, \true);
    }
    /**
     * Writes the host of an address in lower case and leaves the rest as it is.
     *
     * @param string $url An address that {@see self::parse()} accepts, so without user information.
     *
     * @return string The address: the part between `://` and the first `/`, `?` or `#`, which is the
     *                host with its port, in lower case.
     */
    private static function withLowerCaseHost(string $url): string
    {
        return (string) preg_replace_callback('#^(https?://)([^/?\#]+)#', static fn(array $match): string => $match[1] . strtolower($match[2]), $url);
    }
    /**
     * Splits an absolute address into the parts the checks compare.
     *
     * @param string $url The address.
     *
     * @return array{scheme: string, host: string, port: int, path: string, query: bool, fragment: bool}|null
     *         The parts, or null if the address is not acceptable.
     */
    private static function parse(string $url): ?array
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7F\\\\]/', $url) === 1 || preg_match('#^https?://#D', $url) !== 1) {
            return null;
        }
        $parts = parse_url($url);
        if ($parts === \false || isset($parts['user']) || isset($parts['pass']) || !isset($parts['scheme'], $parts['host'])) {
            return null;
        }
        $scheme = $parts['scheme'];
        $host = strtolower($parts['host']);
        if ($host === '' || $scheme === 'http' && !in_array($host, self::LOOPBACK_HOSTS, \true)) {
            return null;
        }
        $path = $parts['path'] ?? '/';
        if (preg_match('#(^|/)\.{1,2}(/|$)#', $path) === 1 || stripos($path, '%2e') !== \false || stripos($path, '%2f') !== \false) {
            return null;
        }
        return ['scheme' => $scheme, 'host' => $host, 'port' => $parts['port'] ?? ($scheme === 'https' ? 443 : 80), 'path' => $path, 'query' => isset($parts['query']), 'fragment' => isset($parts['fragment'])];
    }
}

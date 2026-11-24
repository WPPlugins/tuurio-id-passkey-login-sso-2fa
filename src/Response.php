<?php

/**
 * An answer of the core, sent to the browser.
 *
 * Use cases UC-01 (way by hand), UC-12 and UC-13. Requirements ANF-KERN-429 (the answer to a form is
 * a redirect that carries only a fixed message key), ANF-WP-202 (the plugin's pages tell every cache
 * layer not to keep them, `Cache-Control: no-store` last), ANF-WP-305 (the answer that signs out reaches
 * the browser, also behind a web server with its default header buffer) and ANF-WP-402 (the plugin sets
 * its headers itself, last).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Shared\Api\DownloadFile;
/**
 * Sends status and headers of an answer as they are and ends the request.
 *
 * The answers are the core's redirects: the core has checked that their target is a page of this
 * website. They are sent without `wp_redirect()`, whose filters let other plugins change the target
 * or drop the headers. {@see self::no_cache()} is the one place that tells WordPress, the page caches
 * and the caching plugins with an interface of their own not to keep a page.
 */
final class Response
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Sends the answer and ends the request.
     *
     * @param ResponseInterface $response The answer of the core.
     */
    public static function send(ResponseInterface $response): never
    {
        self::emit($response);
        exit;
    }
    /**
     * Sends status and headers of an answer and writes its body, without ending the request.
     *
     * Status and headers go out only while PHP has sent none; the body is written in every case, so an
     * answer with a body is never lost. A file for download ({@see self::is_download()}) is written
     * byte for byte to PHP's output, because the browser saves it and never shows it and any escaping
     * would change the file. Every other body is text and is written escaped, so no answer can bring
     * markup of its own into a page.
     *
     * @param ResponseInterface $response The answer.
     */
    public static function emit(ResponseInterface $response): void
    {
        if (!headers_sent()) {
            status_header($response->getStatusCode());
            foreach (self::header_lines($response) as [$line, $replace]) {
                header($line, $replace);
            }
            self::merge_cookies();
        }
        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        if (!self::is_download($response)) {
            echo esc_html($body->getContents());
            return;
        }
        while (!$body->eof()) {
            $chunk = $body->read(8192);
            if ('' === $chunk) {
                break;
            }
            file_put_contents('php://output', $chunk);
        }
    }
    /**
     * Tells whether an answer hands the browser a file to save (ANF-KERN-428, ANF-KERN-432).
     *
     * True only with all three marks of the core's files ({@see DownloadFile::toResponse()}): the
     * browser is told to save the body as an attachment, not to guess its type, and the type is one a
     * file of the core can have, none of which a browser runs.
     *
     * @param ResponseInterface $response The answer.
     *
     * @return bool True for a file for download.
     */
    public static function is_download(ResponseInterface $response): bool
    {
        return str_starts_with($response->getHeaderLine('Content-Disposition'), 'attachment;') && 'nosniff' === $response->getHeaderLine('X-Content-Type-Options') && in_array($response->getHeaderLine('Content-Type'), DownloadFile::MEDIA_TYPES, \true);
    }
    /**
     * Returns the header lines of an answer in the order they are sent, each with whether it replaces
     * an earlier header of the same name.
     *
     * The first value of a header replaces what another plugin set before, so the plugin's value is
     * the one that counts; further values of the same header are added. Every
     * `Set-Cookie` is added and never replaces another, because each sets a cookie of its own.
     *
     * @param ResponseInterface $response The answer.
     *
     * @return list<array{0: string, 1: bool}> The lines and whether each replaces.
     */
    public static function header_lines(ResponseInterface $response): array
    {
        $lines = array();
        foreach ($response->getHeaders() as $name => $values) {
            $cookie = 0 === strcasecmp((string) $name, 'Set-Cookie');
            foreach (array_values($values) as $index => $value) {
                $lines[] = array($name . ': ' . $value, !$cookie && 0 === $index);
            }
        }
        return $lines;
    }
    /**
     * Sends headers and cookies, each header replacing an earlier one of the same name.
     *
     * @param array<string, string> $headers The headers by name.
     * @param string[]              $cookies `Set-Cookie` values.
     */
    public static function headers(array $headers, array $cookies = array()): void
    {
        if (headers_sent()) {
            return;
        }
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
        foreach ($cookies as $cookie) {
            header('Set-Cookie: ' . $cookie, \false);
        }
        self::merge_cookies();
    }
    /**
     * Drops the `Set-Cookie` lines of this answer that a later line makes void, so the answer's headers
     * fit the smallest buffer of a web server in front of PHP (ANF-WP-305, UC-13).
     *
     * WordPress clears its login cookies with two lines for the same cookie wherever two of its cookie
     * paths are equal, and clears or sets them a second time when the plugin ended or began the session
     * itself before WordPress did the same. On signing out that alone made more than 4096 bytes of
     * headers, which nginx with its default `proxy_buffer_size` or `fastcgi_buffer_size` of 4k refuses
     * with "502 Bad Gateway"; the session had ended, but the question about Tuurio never came. Only
     * lines whose effect a later line repeats are dropped ({@see self::last_cookies()}), and lines that
     * delete a cookie of WordPress's earlier versions the request proves the browser does not hold
     * ({@see self::without_absent_cookies()}), so the browser ends with the same cookies, for the
     * plugin's cookies and for those of WordPress or another plugin alike.
     */
    public static function merge_cookies(): void
    {
        if (headers_sent()) {
            return;
        }
        $cookies = array();
        foreach (headers_list() as $line) {
            if (0 === strncasecmp($line, 'Set-Cookie:', 11)) {
                // Only the spaces after the colon go: a control character at the start stays for the check.
                $cookies[] = ltrim(substr($line, 11), ' ');
            }
        }
        $kept = self::without_absent_cookies(self::last_cookies($cookies), self::request_view());
        if (count($kept) === count($cookies)) {
            return;
        }
        self::replace_cookies($kept);
    }
    /**
     * Replaces the `Set-Cookie` lines of this answer with the given values, in their order.
     *
     * @param string[] $cookies The values that remain.
     */
    public static function replace_cookies(array $cookies): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('Set-Cookie');
        foreach ($cookies as $cookie) {
            header('Set-Cookie: ' . $cookie, \false);
        }
    }
    /**
     * Returns what the request proves about the cookies of the browser, or null if it proves nothing.
     *
     * A browser sends with a request every cookie whose domain and path cover it, unless the cookie is
     * `Secure` and the address is not trustworthy, or its `SameSite` keeps it from a request another
     * site began, or the request comes from a frame of another site (RFC 6265, section 5.4; RFC 6265bis,
     * section 5.8.3). Fetch metadata tell which: browsers send `Sec-Fetch-*` only to trustworthy
     * addresses (HTTPS or the own machine), `Sec-Fetch-Dest: document` only for a page of the browser's
     * window itself, and `Sec-Fetch-Site` names who began the request (`none` for an address the person
     * typed or chose). Only with both, and a request this site or the person began, are the names in the
     * `Cookie` header all the cookies the browser holds for the address. The names are read from the
     * raw header, because PHP changes dots and spaces of names in `$_COOKIE` and the plugin removes the
     * login cookie from it after ending a session.
     *
     * @return array{names: array<string, true>, path: string, host: string}|null The names the browser
     *         sent, the request's path and host; null without that certainty.
     */
    public static function request_view(): ?array
    {
        $site = isset($_SERVER['HTTP_SEC_FETCH_SITE']) && is_string($_SERVER['HTTP_SEC_FETCH_SITE']) ? sanitize_key(wp_unslash($_SERVER['HTTP_SEC_FETCH_SITE'])) : '';
        $dest = isset($_SERVER['HTTP_SEC_FETCH_DEST']) && is_string($_SERVER['HTTP_SEC_FETCH_DEST']) ? sanitize_key(wp_unslash($_SERVER['HTTP_SEC_FETCH_DEST'])) : '';
        $host = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST']) ? strtolower((string) preg_replace('/:[0-9]+$/D', '', sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])))) : '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared byte for byte with cookie paths, as the browser compares them; sanitizing would change it. Nothing is stored or shown.
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        if ('document' !== $dest || !in_array($site, array('same-origin', 'same-site', 'none'), \true) || '' === $host || !str_starts_with($uri, '/')) {
            return null;
        }
        $names = array();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the names are read, as the browser wrote them; nothing is stored or shown.
        $header = isset($_SERVER['HTTP_COOKIE']) && is_string($_SERVER['HTTP_COOKIE']) ? wp_unslash($_SERVER['HTTP_COOKIE']) : '';
        foreach (explode(';', $header) as $pair) {
            $names[trim(explode('=', $pair, 2)[0])] = \true;
        }
        return array('names' => $names, 'path' => explode('?', $uri, 2)[0], 'host' => $host);
    }
    /**
     * Returns the `Set-Cookie` values without those that delete a cookie of WordPress's earlier
     * versions the browser does not hold, in the order sent (ANF-WP-305, UC-13).
     *
     * WordPress deletes with every sign-out, besides its three login cookies, the cookies `USER_COOKIE`
     * and `PASS_COOKIE`, which it has not set since its version 2.5 ({@see self::is_retired_cookie()}).
     * The lines of the authentication cookies always stay, also under paths where WordPress no longer
     * sets them: in a network in subdirectories such a path can be the path of the administration. Such
     * a line is dropped only where it certainly changes
     * nothing: the request proves which cookies the browser holds ({@see self::request_view()}), the
     * line's path covers the request's path (RFC 6265, section 5.1.4), its domain is missing or covers
     * the request's host (section 5.1.3), its effect is certain ({@see self::cookie_identity()}), the
     * request carries no cookie of that name, and no line before it in this answer that stays names a
     * cookie of that name, which the browser would then hold. Cookies WordPress still sets, such as
     * `wp-postpass_…` or `wp-settings-…`, and the cookies of other plugins are never dropped: a proxy or
     * a browser extension may hide them from the request while the browser keeps them.
     *
     * @param string[]                                                           $cookies The values, in the order sent.
     * @param array{names: array<string, true>, path: string, host: string}|null $request What the request proves, or null.
     *
     * @return list<string> The values that remain, in the order sent.
     */
    public static function without_absent_cookies(array $cookies, ?array $request): array
    {
        $cookies = array_values($cookies);
        if (null === $request) {
            return $cookies;
        }
        $kept = array();
        $named = array();
        foreach ($cookies as $cookie) {
            $line = self::describe_cookie($cookie);
            if ($line['certain'] && $line['deletes'] && !isset($named[$line['name']]) && !isset($request['names'][$line['name']]) && null !== $line['path'] && self::is_retired_cookie($line['name']) && self::path_covers($line['path'], $request['path']) && (null === $line['domain'] || self::domain_covers($line['domain'], $request['host']))) {
                continue;
            }
            $kept[] = $cookie;
            $named[$line['name']] = \true;
        }
        return $kept;
    }
    /**
     * Tells whether WordPress has not set a cookie of this name since its version 2.5, but still deletes
     * it on every sign-out (`wp_clear_auth_cookie()`).
     *
     * @param string $name The cookie's name.
     *
     * @return bool True for `USER_COOKIE` and `PASS_COOKIE`.
     */
    public static function is_retired_cookie(string $name): bool
    {
        return USER_COOKIE === $name || PASS_COOKIE === $name;
    }
    /**
     * Tells whether this answer ends with WordPress's login cookie deleted in the browser
     * ({@see self::login_cookie_deleted()}).
     *
     * @return bool True if the `Set-Cookie` lines of this answer delete it.
     */
    public static function deletes_login_cookie(): bool
    {
        $cookies = array();
        foreach (headers_list() as $line) {
            if (0 === strncasecmp($line, 'Set-Cookie:', 11)) {
                $cookies[] = ltrim(substr($line, 11), ' ');
            }
        }
        return self::login_cookie_deleted($cookies);
    }
    /**
     * Tells whether `Set-Cookie` values end with WordPress's login cookie deleted (UC-12, ANF-WP-402).
     *
     * The last line of the name `LOGGED_IN_COOKIE` decides: it deletes the cookie with a certain effect
     * under a path WordPress sets it (`COOKIEPATH` or `SITECOOKIEPATH`) and for the domain WordPress
     * sets it (`COOKIE_DOMAIN`, or none). A line under another path or domain is another cookie, and a
     * later line that sets the cookie, or whose effect is not certain, leaves it in the browser.
     *
     * @param string[] $cookies The values, in the order sent.
     *
     * @return bool True if the login cookie is deleted.
     */
    public static function login_cookie_deleted(array $cookies): bool
    {
        // WordPress defines COOKIE_DOMAIN as false unless the site configures a domain.
        $configured = defined('COOKIE_DOMAIN') ? constant('COOKIE_DOMAIN') : \false;
        $domain = is_string($configured) && '' !== $configured ? strtolower(ltrim($configured, '.')) : null;
        $deleted = \false;
        foreach ($cookies as $cookie) {
            $line = self::describe_cookie($cookie);
            if (LOGGED_IN_COOKIE !== $line['name']) {
                continue;
            }
            $same = in_array($line['path'], array(COOKIEPATH, SITECOOKIEPATH), \true) && (null === $line['domain'] ? null : strtolower(ltrim($line['domain'], '.'))) === $domain;
            if (!$line['certain'] || !$line['deletes']) {
                $deleted = \false;
            } elseif ($same) {
                $deleted = \true;
            }
        }
        return $deleted;
    }
    /**
     * Returns what a `Set-Cookie` value does, as far as it is certain.
     *
     * @param string $cookie The value.
     *
     * @return array{certain: bool, deletes: bool, name: string, path: string|null, domain: string|null}
     *         Whether its effect is certain ({@see self::cookie_identity()}), whether it deletes its
     *         cookie, the name, the path beginning with a slash or null, and the domain written last
     *         or null if none is written.
     */
    public static function describe_cookie(string $cookie): array
    {
        [$effect, $name, $path] = self::cookie_identity($cookie, 0);
        $certain = !str_starts_with($effect, "\x00");
        $parts = $certain ? explode("\n", $effect, 3) : array();
        $domain = null;
        foreach ('' === ($parts[2] ?? '') ? array() : explode(';', $parts[2]) as $attribute) {
            $pair = explode('=', $attribute, 2);
            if ('domain' === $pair[0]) {
                $domain = $pair[1] ?? '';
            }
        }
        return array('certain' => $certain && '' !== $domain, 'deletes' => 'deletes' === ($parts[1] ?? ''), 'name' => $name, 'path' => $path, 'domain' => $domain);
    }
    /**
     * Tells whether a cookie path covers the path of a request (RFC 6265, section 5.1.4).
     *
     * @param string $cookie_path  The cookie's path, beginning with a slash.
     * @param string $request_path The request's path, beginning with a slash.
     *
     * @return bool True if the browser sends a cookie of that path with the request.
     */
    public static function path_covers(string $cookie_path, string $request_path): bool
    {
        return $cookie_path === $request_path || str_starts_with($request_path, $cookie_path) && (str_ends_with($cookie_path, '/') || '/' === $request_path[strlen($cookie_path)]);
    }
    /**
     * Tells whether a cookie domain covers the host of a request (RFC 6265, sections 5.1.3 and 5.2.3).
     *
     * @param string $domain The `Domain` attribute as written, a leading dot ignored.
     * @param string $host   The request's host in lower case, without port.
     *
     * @return bool True if the host is the domain or lies below it.
     */
    public static function domain_covers(string $domain, string $host): bool
    {
        $domain = strtolower(ltrim($domain, '.'));
        return '' !== $domain && ($host === $domain || str_ends_with($host, '.' . $domain));
    }
    /**
     * Returns the `Set-Cookie` values without those a later value makes void, in the order sent.
     *
     * A value is dropped only if a later one repeats its effect exactly: the same name, the same kind
     * (both set the cookie or both delete it), the same attributes written alike in the same order
     * apart from `Expires`, and a later value a browser accepts (only the characters RFC 6265,
     * section 4.1.1, allows, name and value at most 4096 bytes). A browser then accepts or refuses both
     * lines alike, the later one replaces the earlier (RFC 6265, section 5.3, step 11) and keeps its
     * time of creation, so the cookies end the same. A value is kept if a line in between sets or
     * deletes a cookie of the same name whose path is the same or not certain, because the order of
     * their creation decides the order in which the browser sends them.
     *
     * Wherever the effect is not certain, the value stays: a control character anywhere in the line,
     * a `Max-Age` that is unreadable, written without a value or written twice, an `Expires` of any
     * form without `Max-Age` (whose date a browser reads by rules of its own), a path that is missing
     * or does not begin with a slash. Values written differently stay
     * apart as well, even where a browser might treat them as one cookie. So no cookie is ever lost or
     * changed; the lines of WordPress and PHP, which carry `Max-Age` with every date, are still
     * merged.
     *
     * @param string[] $cookies The values, in the order sent.
     *
     * @return list<string> The values that remain, in the order sent.
     */
    public static function last_cookies(array $cookies): array
    {
        $cookies = array_values($cookies);
        $identities = array();
        foreach ($cookies as $index => $cookie) {
            $identities[$index] = self::cookie_identity($cookie, $index);
        }
        $kept = array();
        foreach ($cookies as $index => $cookie) {
            [$effect, $name, $path] = $identities[$index];
            $void = \false;
            foreach (array_slice($identities, $index + 1) as [$later_effect, $later_name, $later_path]) {
                if ($later_effect === $effect) {
                    $void = \true;
                    break;
                }
                if ($later_name === $name && (null === $later_path || null === $path || $later_path === $path)) {
                    break;
                }
            }
            if (!$void) {
                $kept[] = $cookie;
            }
        }
        return $kept;
    }
    /**
     * Returns what a `Set-Cookie` value does, its cookie's name and its `Path` as written.
     *
     * @param string $cookie The value.
     * @param int    $index  Its place, which makes the effect of a value whose effect is not certain
     *                       unique.
     *
     * @return array{0: string, 1: string, 2: string|null} The effect (name, kind and the attributes
     *                                                     apart from `Expires`), the name and the path,
     *                                                     or null if none beginning with a slash is
     *                                                     written.
     */
    private static function cookie_identity(string $cookie, int $index): array
    {
        $parts = explode(';', $cookie);
        $pair = explode('=', (string) array_shift($parts), 2);
        $name = trim($pair[0]);
        $value = isset($pair[1]) ? trim($pair[1]) : '';
        $attributes = array();
        $path = null;
        $max_ages = array();
        $expires = \false;
        foreach ($parts as $part) {
            $attribute = explode('=', $part, 2);
            $key = strtolower(trim($attribute[0]));
            $text = isset($attribute[1]) ? trim($attribute[1]) : null;
            if ('expires' === $key) {
                $expires = \true;
                continue;
            }
            if ('max-age' === $key) {
                $max_ages[] = $text;
            } elseif ('path' === $key) {
                $path = null !== $text && str_starts_with($text, '/') ? $text : null;
            }
            $attributes[] = null === $text ? $key : $key . '=' . $text;
        }
        $uncertain = '' === $name || !isset($pair[1]) || strlen($name . $value) > 4096 || 1 === preg_match('/[\x00-\x1F\x7F]/', $cookie) || 1 !== preg_match('/^[\x21\x23-\x2B\x2D-\x3A\x3C-\x5B\x5D-\x7E]*$/D', $value) || count($max_ages) > 1 || array() !== $max_ages && 1 !== preg_match('/^-?[0-9]+$/D', (string) $max_ages[0]) || array() === $max_ages && $expires;
        if ($uncertain) {
            return array("\x00" . $index, $name, $path);
        }
        $deletes = array() !== $max_ages && (int) $max_ages[0] <= 0;
        return array(implode("\n", array($name, $deletes ? 'deletes' : 'sets', implode(';', $attributes))), $name, $path);
    }
    /**
     * Tells every cache layer not to keep the current page (ANF-WP-202).
     *
     * WordPress's own headers (`nocache_headers()`), the flag `DONOTCACHEPAGE` that page caches read
     * and LiteSpeed Cache's action `litespeed_control_set_nocache`. WP Rocket, W3 Total Cache and
     * LiteSpeed Cache are not part of the test installation, so their support for these is not tested.
     * `Cache-Control: no-store` itself is sent by the caller last, with the page's other
     * headers.
     */
    public static function no_cache(): void
    {
        if (!defined('DONOTCACHEPAGE')) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The flag page caches read, defined as they document it.
            define('DONOTCACHEPAGE', \true);
        }
        if (!headers_sent()) {
            nocache_headers();
        }
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The interface of LiteSpeed Cache.
        do_action('litespeed_control_set_nocache', 'tuurio-id: sign-in page');
    }
}

<?php

/**
 * The headers of the answer that signs out, kept within the smallest buffer of a web server.
 *
 * Use case UC-13. Requirements ANF-WP-305 (1) and ANF-WP-507 (signing out through WordPress and
 * WooCommerce reaches the question, also behind a web server with its default header buffer) and
 * ANF-KERN-205 (the answer with which the website session ends sends `Clear-Site-Data: "cache"`; the
 * question is bound to the browser).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
/**
 * Keeps the answer that signs out small and moves what it cannot carry to the question page.
 *
 * The web server nginx keeps the header block of an answer in a buffer of 4k or 8k by default (`proxy_buffer_size`,
 * `fastcgi_buffer_size`) and answers a larger block with "502 Bad Gateway": the session had ended, but
 * the person saw an unexplained error and never the question about Tuurio. Most of the block are
 * WordPress's lines that delete its cookies, one per cookie and path, each as long as the paths and the
 * cookie domain of the installation. The answer therefore carries only the headers it needs itself
 * ({@see self::redirect_headers()}); the page headers of the core come with the question page, which
 * sends them anyway. If the block would still be larger than {@see self::BUDGET}, only the lines that
 * delete WordPress's three login cookies under the paths WordPress sets them stay on the answer, with
 * every line that sets a cookie and every line whose effect is not certain; the other lines that delete
 * a cookie are kept on the server for the browser that holds the question's binding cookie and sent
 * with the question page ({@see self::deferred()}), as far as moving them changes nothing but the
 * moment ({@see self::split()}). That is safe because the session has ended on the
 * server before any of these lines is sent: a cookie the browser keeps one request longer opens no
 * session. Without a binding cookie, or if the server cannot keep the lines, every line stays on the
 * answer. Lines another plugin or the web server adds and that alone exceed the
 * buffer stay a residual risk; the handbook recommends 8k buffers for such installations.
 */
final class SignOutHeaders
{
    /**
     * Bytes of the header block PHP may send: the smallest default buffer of nginx, 4096 bytes, less
     * room for the lines a web server between nginx and PHP adds (status line, `Date`, `Server`, length
     * or chunking, connection).
     */
    public const BUDGET = 3584;
    /**
     * Bytes of the lines that follow after the measurement: `X-Redirect-By` of `wp_redirect()`, the
     * `Content-Type` PHP adds by itself and the CGI status line.
     */
    public const LATER_LINES = 96;
    /**
     * The headers of the core the answer that signs out carries.
     */
    public const REDIRECT_HEADERS = array('Cache-Control', 'Clear-Site-Data');
    /**
     * Prefix of the short-lived entry that keeps the lines for the question page, by the browser's
     * binding fingerprint.
     */
    public const DEFERRED_KEY = 'tuurio-id:wp:sign-out-cookies:';
    /**
     * Format of that entry; an entry of another format counts as none.
     */
    private const DEFERRED_FORMAT = 1;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the headers of the answer that signs out: `Cache-Control: no-store` and
     * `Clear-Site-Data: "cache"` of the core's headers.
     *
     * The page headers of the core (`Content-Security-Policy`, `X-Content-Type-Options`,
     * `Referrer-Policy`) belong to the pages it shows (ANF-KERN-432); the answer that signs out shows
     * none, it leads to the question page, which sends them.
     *
     * @param array<string, string> $headers The core's headers for signing out.
     *
     * @return array<string, string> The two headers, where the core gave them.
     */
    public static function redirect_headers(array $headers): array
    {
        return array_intersect_key($headers, array_flip(self::REDIRECT_HEADERS));
    }
    /**
     * Returns the core's redirect to the question without the page headers of the core
     * ({@see self::redirect_headers()}); target, status and `Cache-Control` stay as the core made them.
     *
     * @param ResponseInterface $redirect The core's redirect.
     *
     * @return ResponseInterface The redirect without `Content-Security-Policy`, `X-Content-Type-Options`
     *                           and `Referrer-Policy`.
     */
    public static function slim(ResponseInterface $redirect): ResponseInterface
    {
        foreach (array_diff(array_keys(PageHeaders::forCorePage()), self::REDIRECT_HEADERS) as $name) {
            $redirect = $redirect->withoutHeader($name);
        }
        return $redirect;
    }
    /**
     * Moves the lines that delete other cookies than the three login cookies to the question page if
     * the answer would not fit {@see self::BUDGET}.
     *
     * Called right before the answer is sent, after WordPress and WooCommerce deleted their cookies.
     * Lines kept for an earlier sign-out of the same browser are forgotten first, so the question page
     * never sends lines of a sign-out that is over.
     *
     * @param string      $location The address the answer leads to.
     * @param string|null $binding  The value of the question's binding cookie, or null without one.
     */
    public static function fit(string $location, ?string $binding): void
    {
        if (null === $binding) {
            return;
        }
        $key = self::DEFERRED_KEY . BrowserBinding::fingerprint($binding);
        try {
            \TuurioId\WordPress\CoreServices::instance()->parts->short_lived->delete($key);
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.wp.sign-out-cookies-not-kept', array('error' => $failure::class));
            return;
        }
        if (headers_sent()) {
            return;
        }
        $lines = headers_list();
        if (self::bytes($lines) + strlen('Location: ' . $location) + 2 + self::LATER_LINES <= self::BUDGET) {
            return;
        }
        $cookies = array();
        foreach ($lines as $line) {
            if (0 === strncasecmp($line, 'Set-Cookie:', 11)) {
                $cookies[] = ltrim(substr($line, 11), ' ');
            }
        }
        [$now, $later] = self::split($cookies);
        if (array() === $later) {
            return;
        }
        try {
            \TuurioId\WordPress\CoreServices::instance()->parts->short_lived->put($key, StrictJson::encode(array('f' => self::DEFERRED_FORMAT, 'cookies' => $later)), SignOut::FLOW_SECONDS);
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.wp.sign-out-cookies-not-kept', array('error' => $failure::class));
            return;
        }
        \TuurioId\WordPress\Response::replace_cookies($now);
    }
    /**
     * Returns, once, the lines kept for the browser of a request, to be sent with the question page.
     *
     * @param ServerRequestInterface $request The request of the question page.
     *
     * @return list<string> The `Set-Cookie` values, or none.
     */
    public static function deferred(ServerRequestInterface $request): array
    {
        $binding = BrowserBinding::fromRequest($request);
        if (null === $binding) {
            return array();
        }
        $stored = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived->take(self::DEFERRED_KEY . BrowserBinding::fingerprint($binding));
        if (null === $stored) {
            return array();
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($entry, 'f') !== self::DEFERRED_FORMAT || !is_array($entry['cookies'] ?? null)) {
                return array();
            }
        } catch (InvalidInput) {
            return array();
        }
        return array_values(array_filter($entry['cookies'], 'is_string'));
    }
    /**
     * Splits the `Set-Cookie` values of the answer that signs out into those sent now and those the
     * question page sends, each in the order sent.
     *
     * A value moves only if it may move by itself ({@see self::stays()}) and no other value of the
     * answer names a cookie of the same name under the same path, or under a path that is not certain:
     * moving it would change the order of their effects, for example delete a cookie another line sets
     * again after it.
     *
     * @param string[] $cookies The values, in the order sent.
     *
     * @return array{0: list<string>, 1: list<string>} The values sent now and those moved.
     */
    public static function split(array $cookies): array
    {
        $cookies = array_values($cookies);
        $lines = array_map(array(\TuurioId\WordPress\Response::class, 'describe_cookie'), $cookies);
        $now = array();
        $later = array();
        foreach ($cookies as $index => $cookie) {
            $alone = \true;
            foreach ($lines as $other => $line) {
                if ($other !== $index && $line['name'] === $lines[$index]['name'] && (null === $line['path'] || $line['path'] === $lines[$index]['path'])) {
                    $alone = \false;
                    break;
                }
            }
            if ($alone && !self::stays($cookie)) {
                $later[] = $cookie;
            } else {
                $now[] = $cookie;
            }
        }
        return array($now, $later);
    }
    /**
     * Tells whether a `Set-Cookie` value stays on the answer that signs out, whatever else it carries.
     *
     * It stays if it sets a cookie, if its effect is not certain, if it carries no path beginning with
     * a slash (the browser would give it the path of the page that sends it, so on the question page it
     * would name another cookie), or if it deletes one of WordPress's login cookies under a path
     * WordPress sets it (`wp_set_auth_cookie()`: the two authentication cookies under the paths of the
     * administration and of the plugins, the login cookie under the paths of the site and of
     * WordPress).
     *
     * @param string $cookie The value.
     *
     * @return bool True if it is sent now.
     */
    public static function stays(string $cookie): bool
    {
        $line = \TuurioId\WordPress\Response::describe_cookie($cookie);
        if (!$line['certain'] || !$line['deletes'] || null === $line['path']) {
            return \true;
        }
        $login = array(array(AUTH_COOKIE, ADMIN_COOKIE_PATH), array(SECURE_AUTH_COOKIE, ADMIN_COOKIE_PATH), array(AUTH_COOKIE, PLUGINS_COOKIE_PATH), array(SECURE_AUTH_COOKIE, PLUGINS_COOKIE_PATH), array(LOGGED_IN_COOKIE, COOKIEPATH), array(LOGGED_IN_COOKIE, SITECOOKIEPATH));
        return in_array(array($line['name'], $line['path']), $login, \true);
    }
    /**
     * Returns the bytes of header lines with their line breaks.
     *
     * @param string[] $lines The lines.
     *
     * @return int The bytes.
     */
    public static function bytes(array $lines): int
    {
        $bytes = 0;
        foreach ($lines as $line) {
            $bytes += strlen($line) + 2;
        }
        return $bytes;
    }
}

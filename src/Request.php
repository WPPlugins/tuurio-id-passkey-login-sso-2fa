<?php

/**
 * The current request of WordPress as the core reads it.
 *
 * Use cases UC-01 (way by hand), UC-12, UC-13 and UC-24. Requirements ANF-KERN-429 (forms are read as
 * `POST` with their protection value and the cookie that binds it to the browser), ANF-KERN-430
 * (addresses come from the settings of WordPress, never from the request) and ANF-WP-304 (the
 * visitor's address and the scheme of the request are taken from a forwarding server only when it is
 * entered as trusted).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Nyholm\Psr7\Factory\Psr17Factory;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\BrowserBinding;
/**
 * Builds a PSR-7 request with exactly what the core reads: method, media type, cookies, body, the
 * direct connection's address and the forwarding headers.
 *
 * WordPress adds slashes to the cookies of every request; they are removed here, so the core sees
 * the values the browser sent. The body is the raw text of the request, not PHP's parsed fields,
 * because the core reads every form field itself and refuses a field that occurs twice. The address
 * is the page's address as the plugin forms it, never the host or path the request names; only the
 * query of the request is added where a page reads it ({@see self::page_uri()}). The forwarding
 * headers are passed on as they came: the core uses them only when the direct connection is a
 * trusted server (`ClientIp`).
 */
final class Request
{
    /**
     * Headers of a forwarding server the core may read; nothing else of the request's headers.
     */
    private const FORWARDING_HEADERS = array('X-Forwarded-For' => 'HTTP_X_FORWARDED_FOR', 'X-Forwarded-Proto' => 'HTTP_X_FORWARDED_PROTO');
    /**
     * The method the request carries when the cleaning leaves nothing of the method it named.
     *
     * A valid method name that no page of the plugin and no part of the core answers: every page
     * treats it like any other method it does not take.
     */
    public const UNKNOWN_METHOD = 'UNKNOWN';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Builds the request from the current request of WordPress.
     *
     * A method that consists only of characters the cleaning removes, such as `!`, would be empty,
     * and the PSR-7 library refuses an empty method with an exception. That exception would be thrown
     * here, before the page decides its answer: the sender would get an error 500 in place of the
     * refusal the page gives another method, for example 405 at the logout address (ANF-KERN-310).
     * Such a request therefore carries {@see self::UNKNOWN_METHOD}. Every method with at least one
     * letter, digit, hyphen or underscore, so every registered method, is passed on as before.
     *
     * @param string $uri The address of the page, formed by the plugin.
     *
     * @return ServerRequestInterface The request.
     */
    public static function from_globals(string $uri): ServerRequestInterface
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        if ('' === $method) {
            $method = self::UNKNOWN_METHOD;
        }
        $type = isset($_SERVER['CONTENT_TYPE']) && is_string($_SERVER['CONTENT_TYPE']) ? sanitize_text_field(wp_unslash($_SERVER['CONTENT_TYPE'])) : '';
        $cookies = array();
        // The one cookie the core reads. Its value is base64url text, which the cleaning leaves as it is; the core then checks it exactly.
        if (isset($_COOKIE[BrowserBinding::COOKIE]) && is_string($_COOKIE[BrowserBinding::COOKIE])) {
            $cookies[BrowserBinding::COOKIE] = sanitize_text_field(wp_unslash($_COOKIE[BrowserBinding::COOKIE]));
        }
        $server = array();
        $address = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), \FILTER_VALIDATE_IP) : \false;
        if (is_string($address)) {
            $server['REMOTE_ADDR'] = $address;
        }
        $headers = array();
        foreach (self::FORWARDING_HEADERS as $header => $key) {
            if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
                $headers[$header] = sanitize_text_field(wp_unslash($_SERVER[$key]));
            }
        }
        $factory = new Psr17Factory();
        $body = 'POST' === $method ? $factory->createStreamFromFile('php://input', 'r') : $factory->createStream('');
        return self::build($method, $uri, $type, $cookies, '', $server, $headers)->withBody($body);
    }
    /**
     * Builds a request from its parts.
     *
     * @param string                $method        The method, for example `POST`.
     * @param string                $uri           The address of the page.
     * @param string                $content_type  The media type of the body, or an empty string.
     * @param array<string, string> $cookies       The cookies by name, without added slashes.
     * @param string                $body          The raw body.
     * @param array<string, string> $server_params Server parameters, for example `REMOTE_ADDR`.
     * @param array<string, string> $headers       Further headers by name.
     *
     * @return ServerRequestInterface The request.
     */
    public static function build(string $method, string $uri, string $content_type, array $cookies, string $body = '', array $server_params = array(), array $headers = array()): ServerRequestInterface
    {
        $factory = new Psr17Factory();
        $request = $factory->createServerRequest($method, $uri, $server_params)->withCookieParams($cookies)->withBody($factory->createStream($body));
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        return '' === $content_type ? $request : $request->withHeader('Content-Type', $content_type);
    }
    /**
     * Returns the address of one of the plugin's own pages with the query of the current request.
     *
     * Scheme, host and path come from {@see Site::address()}; only the query string is the
     * request's, because the return address and the confirmation page read
     * `code`, `state` and the link's value from it.
     *
     * @param string $page One of the plugin's pages.
     *
     * @return string The address.
     */
    public static function page_uri(string $page): string
    {
        $query = self::query_string();
        return '' === $query ? \TuurioId\WordPress\Site::address($page) : \TuurioId\WordPress\Site::address($page) . '?' . $query;
    }
    /**
     * Returns the address of the page the current request shows, for the check of the session at
     * Tuurio, which returns there.
     *
     * Scheme, host and port are the stored home address's; path and query are the request's. The
     * core accepts the address only if it is a page of this website.
     *
     * @return string The address, or the home address if the request names no usable path.
     */
    public static function current_uri(): string
    {
        $base = \TuurioId\WordPress\Site::base_url();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked for its form below; the core compares it with the website's address.
        $path = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        if (1 !== preg_match('#^/[\x21-\x7E]*$#D', $path) || str_starts_with($path, '//')) {
            return $base;
        }
        $scheme = wp_parse_url($base, \PHP_URL_SCHEME);
        $host = wp_parse_url($base, \PHP_URL_HOST);
        $port = wp_parse_url($base, \PHP_URL_PORT);
        if (!is_string($scheme) || !is_string($host)) {
            return $base;
        }
        return $scheme . '://' . $host . (is_int($port) ? ':' . $port : '') . $path;
    }
    /**
     * Returns the raw query string of the current request.
     *
     * @return string The query without `?`, or an empty string.
     */
    public static function query_string(): string
    {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The core reads each parameter itself and checks its form.
        $query = isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING']) ? wp_unslash($_SERVER['QUERY_STRING']) : '';
        return 1 === preg_match('/^[\x21-\x7E]*$/D', $query) ? $query : '';
    }
}

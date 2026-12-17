<?php

/**
 * The login cookies of WordPress around a session of the plugin: set, read and put back.
 *
 * Use cases UC-08, UC-12 and UC-13. Requirements ANF-WP-301 (a new session and a new key after every
 * sign-in, renewed sign-in and check), ANF-KERN-421 and ANF-KERN-502 (a step whose cookies cannot be set
 * is taken back, and the browser keeps the cookies it has). Part of the website sessions of
 * {@see SessionTable}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Sets the login cookies of a session, reads them as they are now and puts them back after a step
 * was taken back; only through the functions of WordPress.
 */
final class SessionCookies
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the login cookies as they are now: those the request carries and those the answer sets.
     *
     * @return array{request: array<string, mixed>, answer: list<string>} The request's login cookies by
     *               name, as stored, and every header line the answer holds so far.
     */
    public static function cookies_now(): array
    {
        return array('request' => array_intersect_key($_COOKIE, array_flip(self::login_cookie_names())), 'answer' => headers_list());
    }
    /**
     * Puts the login cookies back as {@see self::cookies_now()} read them, after a renewal or rotation
     * was taken back ({@see SessionTable::move_back()}).
     *
     * The browser must keep the cookies of the session that continues. A hook of another plugin may
     * have put the replacement's cookie into the request before a later hook threw, and WordPress may
     * already have added the replacement's cookies to the answer when the failure came after
     * `wp_set_auth_cookie()`. Both are this step's own change and are undone: the request's login
     * cookies get their previous values, and from the answer go exactly the login cookies added since,
     * while every other cookie line, also one another plugin added meanwhile, stays in its order.
     * Once the headers are sent, nothing was added that could be taken back.
     *
     * @param array{request: array<string, mixed>, answer: list<string>} $cookies The state to return to.
     */
    public static function restore_cookies(array $cookies): void
    {
        foreach (self::login_cookie_names() as $name) {
            unset($_COOKIE[$name]);
            if (array_key_exists($name, $cookies['request'])) {
                $_COOKIE[$name] = $cookies['request'][$name];
            }
        }
        if (headers_sent()) {
            return;
        }
        $added = self::new_login_cookies($cookies['answer']);
        if (array() === $added) {
            return;
        }
        $kept = array();
        foreach (headers_list() as $index => $line) {
            if (0 === stripos($line, 'Set-Cookie:') && !isset($added[$index])) {
                $kept[] = $line;
            }
        }
        header_remove('Set-Cookie');
        foreach ($kept as $line) {
            header($line, \false);
        }
    }
    /**
     * Returns the login cookies the answer holds that it did not hold before.
     *
     * @param string[] $before Every header line the answer held before.
     *
     * @return array<int, string> The added `Set-Cookie` lines of the login cookies of WordPress, by
     *                            their position among the answer's header lines.
     */
    public static function new_login_cookies(array $before): array
    {
        $login = '/^Set-Cookie:\s*(?:' . implode('|', array_map(static fn(string $name): string => preg_quote($name, '/'), self::login_cookie_names())) . ')=/i';
        $added = array();
        foreach (headers_list() as $index => $line) {
            if (1 === preg_match($login, $line) && !in_array($line, $before, \true)) {
                $added[$index] = $line;
            }
        }
        return $added;
    }
    /**
     * Returns the names of the login cookies of WordPress.
     *
     * @return list<string> The names of the authentication cookies and of the `logged_in` cookie.
     */
    private static function login_cookie_names(): array
    {
        return array(AUTH_COOKIE, SECURE_AUTH_COOKIE, LOGGED_IN_COOKIE);
    }
    /**
     * Sets the login cookies for a session and makes them the current request's cookie.
     *
     * @param int    $user_id    The account.
     * @param string $token      The session token.
     * @param int    $expiration Unix time at which the session expires.
     */
    public static function set_cookie(int $user_id, string $token, int $expiration): void
    {
        wp_set_auth_cookie($user_id, \false, '', $token);
        $_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie($user_id, $expiration, 'logged_in', $token);
    }
    /**
     * Returns how long a new session lasts at most, as WordPress decides it for a session without
     * "Remember me".
     *
     * @param int $user_id The account.
     *
     * @return int Seconds; at least one.
     */
    public static function lifetime(int $user_id): int
    {
        /** This filter is documented in wp-includes/pluggable.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The hook of WordPress itself, applied as wp_set_auth_cookie() applies it, so the session lasts as long as its cookie.
        $seconds = apply_filters('auth_cookie_expiration', 2 * DAY_IN_SECONDS, $user_id, \false);
        return is_numeric($seconds) && (int) $seconds > 0 ? (int) $seconds : 1;
    }
    /**
     * Returns the login cookies the request carries, as they are now.
     *
     * @return array<string, string> The cookies by name; an empty string for one the request lacks.
     */
    public static function request_cookies(): array
    {
        $cookies = array();
        foreach (self::login_cookie_names() as $name) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared with itself.
            $value = isset($_COOKIE[$name]) ? wp_unslash($_COOKIE[$name]) : '';
            $cookies[$name] = is_string($value) ? $value : '';
        }
        return $cookies;
    }
}

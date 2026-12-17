<?php

/**
 * The session of the current request: the token of the cookie WordPress signed the request in with.
 *
 * Use cases UC-08 and UC-12. Requirements ANF-KERN-206, ANF-KERN-207, ANF-WP-301 and ANF-WP-303 (the
 * limits of a session through Tuurio hold for the session the request really has). Part of the website
 * sessions of {@see SessionTable}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Holds the one definition of the request's session that every session operation of the plugin uses.
 */
final class RequestSession
{
    /**
     * The cookies WordPress validated in this request, by account, scheme and cookie: the token each
     * named. Read only when WordPress no longer accepts that very cookie because its key was deleted in
     * this request ({@see self::request_token()}).
     *
     * @var array<string, string>
     */
    private static array $validated = array();
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the identifier of the current request's session.
     *
     * See {@see self::request_token()}, the one definition of the request's session.
     *
     * @param int|null $user_id The account WordPress signed the request in with, as a hook on
     *                          `determine_current_user` is handed it; null for the account WordPress
     *                          has already set as the current one.
     *
     * @return string|null The identifier, or null if the request has no session of that account.
     */
    public static function current_verifier(?int $user_id = null): ?string
    {
        $token = self::request_token($user_id);
        return '' === $token ? null : self::verifier($token);
    }
    /**
     * Returns the session token of the cookie WordPress signed the current request in with.
     *
     * The one definition every session operation of the plugin uses: the token of
     * the cookie with which WordPress signed in the account it has already determined, read in the
     * order WordPress reads them, the authentication cookie (`auth`, or `secure_auth` by HTTPS) first,
     * then the `logged_in` cookie. A cookie counts only if WordPress validates it and it names that very
     * account; so a made-up cookie beside a valid one, or a valid cookie of another account, never
     * decides which session the request has, and the limits of a session through Tuurio hold
     * (ANF-KERN-206, ANF-KERN-207, ANF-WP-301, ANF-WP-303).
     *
     * The account is never asked for here: during `determine_current_user` WordPress is still working
     * it out, and asking would start that work again. A hook on that filter passes the account it is handed;
     * every other caller gets the
     * account WordPress has already set. Without such an account the request has no session.
     *
     * Only if none of the request's cookies is valid any more for that account, as after WordPress's
     * own sign-out deleted the key in this request, a cookie WordPress validated for that account
     * earlier in this same request still names the request's session; a cookie WordPress never
     * accepted never does. Ending and renewing decide before they write whether a session is the
     * request's.
     *
     * @param int|null $user_id The account WordPress signed the request in with, as a hook on
     *                          `determine_current_user` is handed it; null for the account WordPress
     *                          has already set as the current one.
     *
     * @return string The token, or an empty string if the request has no session of that account.
     */
    public static function request_token(?int $user_id = null): string
    {
        if (null === $user_id) {
            // The current account as WordPress has set it, read without resolving it.
            $current = $GLOBALS['current_user'] ?? null;
            $user_id = $current instanceof \WP_User ? $current->ID : 0;
        }
        if ($user_id <= 0) {
            return '';
        }
        $schemes = is_ssl() ? array('secure_auth' => SECURE_AUTH_COOKIE, 'logged_in' => LOGGED_IN_COOKIE) : array('auth' => AUTH_COOKIE, 'logged_in' => LOGGED_IN_COOKIE);
        foreach ($schemes as $scheme => $name) {
            $parsed = wp_parse_auth_cookie('', $scheme);
            if (is_array($parsed) && '' !== $parsed['token'] && wp_validate_auth_cookie('', $scheme) === $user_id) {
                self::$validated[self::validated_key($user_id, $scheme, $name)] = $parsed['token'];
                return $parsed['token'];
            }
        }
        // No cookie of the account is valid any more, for example because WordPress's own sign-out
        // deleted its key in this request: a cookie WordPress validated earlier in this request still
        // names the session.
        foreach ($schemes as $scheme => $name) {
            $token = self::$validated[self::validated_key($user_id, $scheme, $name)] ?? null;
            if (null !== $token) {
                return $token;
            }
        }
        return '';
    }
    /**
     * Names a cookie of the request for {@see self::$validated}.
     *
     * @param int    $user_id The account.
     * @param string $scheme  The cookie's scheme.
     * @param string $name    The cookie's name.
     *
     * @return string The key: account, scheme and the digest of the cookie as the request carries it.
     */
    private static function validated_key(int $user_id, string $scheme, string $name): string
    {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only hashed as a key; WordPress validated the cookie before.
        $cookie = isset($_COOKIE[$name]) ? wp_unslash($_COOKIE[$name]) : '';
        return $user_id . '|' . $scheme . '|' . hash('sha256', is_string($cookie) ? $cookie : '');
    }
    /**
     * Returns the key under which WordPress stores a session token.
     *
     * @param string $token The session token.
     *
     * @return string The SHA-256 hash in hexadecimal, as WordPress computes it.
     */
    public static function verifier(string $token): string
    {
        return hash('sha256', $token);
    }
}

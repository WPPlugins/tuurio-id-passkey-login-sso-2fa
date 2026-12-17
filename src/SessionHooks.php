<?php

/**
 * The website session on every request: the core's check, the login cookies and signing out.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-24. Requirements ANF-KERN-201 and ANF-KERN-207 (every request
 * runs the core's check; a plain page view may be sent to Tuurio for the check with `prompt=none`),
 * ANF-KERN-205 and ANF-KERN-206, ANF-WP-114 (in a network a Tuurio session counts as not signed in on
 * a site the account is no member of, except for super administrators), ANF-WP-203 and ANF-WP-210
 * (after a Tuurio sign-in the session is set without `wp_signon`, then `wp_login` fires exactly
 * once), ANF-WP-303 (the cookie lasts at most the remaining maximum duration, also with "Remember
 * me"), ANF-WP-304 (`Secure` and `HttpOnly` forced; no such session without HTTPS), ANF-WP-305 and
 * ANF-WP-507 (signing out through WordPress and through other plugins leads to the core's question).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Session\Api\SessionCheck;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Session\Api\SignOutQuestion;
use TuurioId\Core\Session\Api\TuurioSignInTime;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\WordPress\Pages\SignOutPage;
/**
 * Hooks the core's session rules into WordPress.
 *
 * "A Tuurio session" is, in one definition for every hook here, a session of
 * WordPress for which the core keeps a record: a session begun through Tuurio or through the emergency
 * access ({@see self::current_core_session()}). Cookie flags and lifetime are decided at the last
 * priority, so another plugin cannot weaken them on the way. Signing out runs the
 * core first, while WordPress still holds the session, and WordPress's own sign-out second; the
 * question is kept on the server for ten minutes, bound to the browser, and only read back on the
 * question page.
 *
 * Other plugins that sign out on a page of their own are reached through the building block of
 * other plugins ({@see OtherPlugins\Additions::sessions()}), which runs {@see self::sign_out_before_host()}
 * before them; the plugin redirects on `wp_logout`.
 */
final class SessionHooks
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Prefix of the short-lived entry that keeps the question after signing out, by the browser's
     * binding fingerprint.
     */
    public const QUESTION_KEY = 'tuurio-id:wp:sign-out-question:';
    /**
     * Format of that entry; an entry of another format counts as none.
     */
    private const QUESTION_FORMAT = 1;
    /**
     * True while the plugin sets the cookies of a session through Tuurio or the emergency access.
     *
     * @var bool
     */
    private static bool $tuurio_cookies = \false;
    /**
     * The core's session of this request as the check found it, for the end after a sign-out the core
     * did not see.
     *
     * @var HostSession|null
     */
    private static ?HostSession $checked = null;
    /**
     * Where the browser goes after signing out, with the headers and cookies of that answer.
     *
     * @var array{url: string, headers: array<string, string>, cookies: list<string>, binding: string|null}|null
     */
    private static ?array $after_sign_out = null;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        add_action('init', array(self::class, 'check_request'), 0);
        add_filter('auth_cookie_expiration', array(self::class, 'cookie_expiration'), \PHP_INT_MAX, 3);
        add_filter('secure_auth_cookie', array(self::class, 'secure_cookie'), \PHP_INT_MAX, 1);
        add_filter('secure_logged_in_cookie', array(self::class, 'secure_cookie'), \PHP_INT_MAX, 1);
        add_filter('determine_current_user', array(self::class, 'site_membership'), \PHP_INT_MAX);
        add_action('login_form_logout', array(self::class, 'sign_out_on_login_page'), 10, 0);
        \TuurioId\WordPress\OtherPlugins\Additions::sessions();
        add_action('wp_logout', array(self::class, 'after_logout'), \PHP_INT_MAX, 0);
        add_filter('logout_redirect', array(self::class, 'logout_redirect'), \PHP_INT_MAX, 1);
    }
    /**
     * Runs the core's check of the session; hooked into `init` early.
     *
     * The return address is left out: the core completes the sign-in there itself. A redirect to
     * Tuurio for the check is sent at once; an ended session leaves the request signed out. If the
     * check fails unexpectedly, the request counts as not signed in, without ending anything.
     */
    public static function check_request(): void
    {
        self::$checked = null;
        if (defined('WP_CLI') && WP_CLI || wp_doing_cron() || \TuurioId\WordPress\Site::PAGE_RETURN === \TuurioId\WordPress\Router::requested_page()) {
            return;
        }
        $core = \TuurioId\WordPress\CoreServices::instance();
        try {
            $check = $core->website_sessions->check(\TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\Request::current_uri()), self::is_plain_page_view());
            if (SessionCheck::STATE_REDIRECT === $check->state && null !== $check->response) {
                \TuurioId\WordPress\Response::send($check->response);
            }
            if (SessionCheck::STATE_VALID === $check->state) {
                self::$checked = self::current_core_session();
            }
        } catch (\Throwable $failure) {
            $core->log->error('tuurio-id.wp.session-check-failed', array('error' => $failure::class));
            wp_set_current_user(0);
        }
    }
    /**
     * Tells whether the current request is a plain page view, the only kind that may be sent to
     * Tuurio for the check (ANF-KERN-207).
     *
     * @return bool True for a `GET` of a page the browser navigates to; false for forms, scripts,
     *              the REST interface, prefetching and the plugin's own pages.
     */
    public static function is_plain_page_view(): bool
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';
        if ('GET' !== $method || wp_doing_ajax() || defined('XMLRPC_REQUEST') && XMLRPC_REQUEST || null !== \TuurioId\WordPress\Router::requested_page()) {
            return \false;
        }
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells the kind of request.
        if (isset($_GET['rest_route']) || str_contains($uri, '/' . rest_get_url_prefix() . '/') || str_contains($uri, 'wp-login.php')) {
            return \false;
        }
        $header = static fn(string $key): string => isset($_SERVER[$key]) && is_string($_SERVER[$key]) ? strtolower(sanitize_text_field(wp_unslash($_SERVER[$key]))) : '';
        if ('' !== $header('HTTP_X_REQUESTED_WITH') || str_contains($header('HTTP_SEC_PURPOSE') . $header('HTTP_PURPOSE'), 'prefetch')) {
            return \false;
        }
        $mode = $header('HTTP_SEC_FETCH_MODE');
        $dest = $header('HTTP_SEC_FETCH_DEST');
        return ('' === $mode || 'navigate' === $mode) && ('' === $dest || 'document' === $dest);
    }
    /**
     * Returns the session of the current request if the core keeps a record of it.
     *
     * @return HostSession|null The session through Tuurio or the emergency access, or null.
     */
    public static function current_core_session(): ?HostSession
    {
        $current = \TuurioId\WordPress\CoreServices::instance()->parts->sessions->current();
        return null !== $current && null !== $current->record ? $current : null;
    }
    /**
     * Limits the lifetime of the login cookie of a Tuurio session; hooked into
     * `auth_cookie_expiration` with the last priority (ANF-WP-303).
     *
     * The limit is the remaining maximum duration from the sign-in at Tuurio (`auth_time`), with
     * "Remember me" as without; for the emergency access the end of its period. While the plugin sets
     * the cookie of a session whose record is not yet the current one, the account's maximum duration
     * applies; the router sets the cookie once more with the exact limit right after.
     *
     * @param mixed $length   Seconds WordPress or another plugin chose.
     * @param mixed $user_id  The account.
     * @param mixed $remember Whether "Remember me" was chosen.
     *
     * @return mixed The seconds, limited for a Tuurio session; one second if the session or the
     *               limits cannot be read, so that a cookie whose limit is unknown never outlasts it.
     */
    public static function cookie_expiration(mixed $length, mixed $user_id = 0, mixed $remember = \false): mixed
    {
        unset($remember);
        if (!is_numeric($length) || !is_numeric($user_id)) {
            return $length;
        }
        try {
            $limit = self::remaining_seconds((int) $user_id);
        } catch (\RuntimeException) {
            return 1;
        }
        return null === $limit ? $length : max(1, min((int) $length, $limit));
    }
    /**
     * Returns how long the login cookie of an account's Tuurio session may last from now.
     *
     * @param int $user_id The account.
     *
     * @return int|null Seconds, or null if the cookie is not one of a Tuurio session.
     */
    public static function remaining_seconds(int $user_id): ?int
    {
        $session = self::current_core_session();
        if (null === $session || (string) $user_id !== $session->account->id) {
            if (!self::$tuurio_cookies) {
                return null;
            }
            $user = get_userdata($user_id);
            return $user instanceof \WP_User ? \TuurioId\WordPress\CoreServices::instance()->settings->sessionLimits(\TuurioId\WordPress\Accounts::has_backend_access($user))->maxSeconds : null;
        }
        $now = time();
        $emergency = EmergencySession::tryDecode($session->record);
        if (null !== $emergency) {
            return max(1, $emergency->endsAt - $now);
        }
        $signed_in = TuurioSignInTime::ofRecord($session->record);
        $user = get_userdata($user_id);
        if (null === $signed_in || !$user instanceof \WP_User) {
            return 1;
        }
        return max(1, $signed_in + \TuurioId\WordPress\CoreServices::instance()->settings->sessionLimits(\TuurioId\WordPress\Accounts::has_backend_access($user))->maxSeconds - $now);
    }
    /**
     * Forces `Secure` on the login cookies of a Tuurio session; hooked into `secure_auth_cookie` and
     * `secure_logged_in_cookie` with the last priority (ANF-WP-304).
     *
     * `HttpOnly` is set by WordPress's own `wp_set_auth_cookie()` on both cookies; that it is
     * WordPress's own is checked before such a session begins ({@see self::tuurio_session_possible()}).
     *
     * @param mixed $secure What WordPress or another plugin decided.
     *
     * @return mixed True for a Tuurio session, and if that cannot be read; otherwise unchanged.
     */
    public static function secure_cookie(mixed $secure): mixed
    {
        try {
            return self::$tuurio_cookies || null !== self::current_core_session() ? \true : $secure;
        } catch (\RuntimeException) {
            // Whether the cookie belongs to a Tuurio session cannot be read: it is marked Secure.
            return \true;
        }
    }
    /**
     * Runs a step of the core that may begin a session, with the cookies of a Tuurio session, and
     * fires `wp_login` afterwards if it began one: the one frame of every sign-in through Tuurio, at the
     * return address, the emergency access and the registration form of another plugin (ANF-WP-203,
     * ANF-WP-210).
     *
     * If the step or anything after it throws, for example a callback of another plugin on `wp_login`
     * or on the cookie hooks of WordPress, the session this request began is ended again with its
     * cookies before the failure goes on; a session that existed before stays (ANF-KERN-502).
     *
     * @template T
     *
     * @param callable(): T $step The step.
     *
     * @return T The step's result.
     *
     * @throws \Throwable What the step or a callback after it threw, once the new session ended.
     */
    public static function as_sign_in(callable $step): mixed
    {
        $before = \TuurioId\WordPress\SessionTable::request_token();
        $started = time();
        try {
            self::tuurio_cookies(\true);
            try {
                $result = $step();
            } finally {
                self::tuurio_cookies(\false);
            }
            self::after_core_sign_in($before, $started);
        } catch (\Throwable $failure) {
            self::discard_new_session($before);
            throw $failure;
        }
        return $result;
    }
    /**
     * Marks that the plugin now sets or stops setting the cookies of a Tuurio session.
     *
     * @param bool $on True while the core may begin or renew such a session.
     */
    public static function tuurio_cookies(bool $on): void
    {
        self::$tuurio_cookies = $on;
    }
    /**
     * Tells whether a session through Tuurio or the emergency access may begin on this request
     * (ANF-WP-301, ANF-WP-304).
     *
     * @return bool True if the request came by HTTPS, the cookies are set by WordPress's own
     *              function, which marks them `HttpOnly`, and WordPress keeps the sessions in its own
     *              store, in which the plugin begins and ends them.
     */
    public static function tuurio_session_possible(): bool
    {
        return self::is_secure_request() && self::auth_cookie_is_wordpress() && self::session_store_is_wordpress();
    }
    /**
     * Tells whether WordPress keeps the sessions of accounts in its own store (ANF-WP-301).
     *
     * The plugin writes and ends sessions in the user meta `session_tokens` ({@see SessionStore}). A
     * plugin that replaces the store through the filter `session_token_manager` keeps them elsewhere:
     * WordPress would then check a session the plugin began against a store that does not hold it,
     * and a session the plugin ends would stay open there.
     *
     * @return bool True if the filter names WordPress's own class.
     */
    public static function session_store_is_wordpress(): bool
    {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Runs the filter of WordPress as WP_Session_Tokens::get_instance() runs it.
        return 'WP_User_Meta_Session_Tokens' === apply_filters('session_token_manager', 'WP_User_Meta_Session_Tokens');
    }
    /**
     * Tells whether the current request came by HTTPS, directly or through a trusted forwarding
     * server.
     *
     * @return bool True for `is_ssl()`, or for a direct connection from an address entered under
     *              "trusted proxies" whose last `X-Forwarded-Proto` is `https`.
     */
    public static function is_secure_request(): bool
    {
        if (is_ssl()) {
            return \true;
        }
        $remote = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? inet_pton(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))) : \false;
        $proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && is_string($_SERVER['HTTP_X_FORWARDED_PROTO']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_PROTO'])) : '';
        $parts = explode(',', $proto);
        if (\false === $remote || 'https' !== strtolower(trim((string) end($parts)))) {
            return \false;
        }
        foreach (\TuurioId\WordPress\CoreServices::instance()->settings->trustedProxies() as $proxy) {
            $trusted = inet_pton($proxy);
            if (\false !== $trusted && hash_equals($trusted, $remote)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether `wp_set_auth_cookie()` is WordPress's own and not a replacement of another plugin.
     *
     * @return bool True if it is defined in `wp-includes/pluggable.php`.
     */
    public static function auth_cookie_is_wordpress(): bool
    {
        $file = (new \ReflectionFunction('wp_set_auth_cookie'))->getFileName();
        return is_string($file) && wp_normalize_path($file) === wp_normalize_path(ABSPATH . 'wp-includes/pluggable.php');
    }
    /**
     * Fires `wp_login` once after a sign-in that began a new session, and sets the cookie of a Tuurio
     * session with its exact lifetime (ANF-WP-203, ANF-WP-210, ANF-WP-303).
     *
     * Called by the router after the core answered on the return address or the emergency access
     * page. A new session is one that WordPress holds under another token than before the request
     * and that began during it; a renewed or rotated session keeps the time it began and fires
     * nothing. The decision is taken at the end, on the session the request ended with.
     *
     * @param string $token_before The session token before the core ran.
     * @param int    $started      Unix time at which the request began to run the core.
     */
    public static function after_core_sign_in(string $token_before, int $started): void
    {
        $user = wp_get_current_user();
        $token = \TuurioId\WordPress\SessionTable::request_token();
        if (0 === $user->ID || '' === $token || hash_equals($token_before, $token) || null === self::current_core_session()) {
            return;
        }
        self::$tuurio_cookies = \true;
        wp_set_auth_cookie($user->ID, \false, '', $token);
        self::$tuurio_cookies = \false;
        $session = \WP_Session_Tokens::get_instance($user->ID)->get($token);
        if (is_array($session) && is_numeric($session['login'] ?? null) && (int) $session['login'] >= $started) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own signal of a sign-in (ANF-WP-210).
            do_action('wp_login', $user->user_login, $user);
        }
    }
    /**
     * Ends the session a failed sign-in of this request began, and its cookies, and leaves every other
     * session as it is (ANF-KERN-502).
     *
     * Called by the router when a step after the core's sign-in failed, for example a callback of
     * another plugin on `wp_login` that threw: the core had begun a session and its cookies were set,
     * so without this the browser would stay signed in although the page says the sign-in failed. Only
     * a session under another token than before the request is ended, through the core's sessions
     * ({@see SessionTable::end()}: the key in WordPress, the plugin's row, the cookies and the current
     * account); a session the browser held before, or one of another browser, stays. If that fails,
     * WordPress's key of the new session is removed and the cookies are cleared all the same.
     *
     * @param string $token_before The session token before the core ran.
     */
    public static function discard_new_session(string $token_before): void
    {
        $token = \TuurioId\WordPress\SessionTable::request_token();
        if ('' === $token || hash_equals($token_before, $token)) {
            return;
        }
        $user = get_current_user_id();
        try {
            \TuurioId\WordPress\CoreServices::instance()->parts->sessions->end(hash('sha256', $token));
        } catch (\Throwable $failure) {
            \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.wp.discard-session-failed', array('error' => $failure::class));
            if ($user > 0) {
                \WP_Session_Tokens::get_instance($user)->destroy($token);
            }
            wp_clear_auth_cookie();
            unset($_COOKIE[LOGGED_IN_COOKIE]);
            wp_set_current_user(0);
        }
    }
    /**
     * Lets a Tuurio session count as not signed in on a site of a network the account is no member
     * of; hooked into `determine_current_user` with the last priority (ANF-WP-114).
     *
     * Super administrators count everywhere. The session itself stays: it is valid on the sites the
     * account belongs to. A sign-in on the other site runs the core's admission (ANF-KERN-139). If
     * the plugin's table cannot be read, the account counts as not signed in on that site as well.
     *
     * @param mixed $user_id The account WordPress determined, or false.
     *
     * @return mixed The same account, or false on a site the account is no member of.
     */
    public static function site_membership(mixed $user_id): mixed
    {
        if (!is_multisite() || !is_int($user_id) || $user_id <= 0 || is_super_admin($user_id) || is_user_member_of_blog($user_id, get_current_blog_id())) {
            return $user_id;
        }
        try {
            return self::cookie_is_core_session($user_id) ? \false : $user_id;
        } catch (\RuntimeException) {
            // Whether the session came from the core cannot be read: no account here.
            return \false;
        }
    }
    /**
     * Tells whether the request's session belongs to a session the core keeps a record of, read
     * without asking for the current account (which is being determined).
     *
     * The session is the one {@see SessionTable::request_token()} names for the account handed in,
     * the one definition of the request's session.
     *
     * @param int $user_id The account WordPress determined.
     *
     * @return bool True if the plugin's table has a row for the request's session and account.
     *
     * @throws \RuntimeException If the table cannot be read.
     */
    private static function cookie_is_core_session(int $user_id): bool
    {
        global $wpdb;
        $token = \TuurioId\WordPress\SessionTable::request_token($user_id);
        if ('' === $token) {
            return \false;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table, read fresh.
        $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE session_id = %s AND user_id = %d', \TuurioId\WordPress\Schema::table('sessions'), hash('sha256', $token), $user_id));
        return is_numeric($found) && (int) $found > 0;
    }
    /**
     * Runs the core's sign-out before WordPress's own on `wp-login.php?action=logout`; hooked into
     * `login_form_logout`.
     *
     * The nonce is checked first, exactly as WordPress checks it next.
     */
    public static function sign_out_on_login_page(): void
    {
        check_admin_referer('log-out');
        self::sign_out_before_host();
    }
    /**
     * Runs the core's sign-out right before WordPress or another plugin signs out itself, and leaves
     * them what their own sign-out needs (ANF-WP-305 (1), ANF-WP-507).
     *
     * Ending the session in the core clears the login cookie of the request and the current account
     * ({@see SessionTable::end()}). WordPress (`wp-login.php`) and the other plugin check
     * their nonce next, which belongs to that account and to the token of that cookie; without both the
     * check fails, WordPress shows its page "Do you really want to log out?" with status 403, the other
     * plugin its confirmation, and neither calls `wp_logout()`, so the question never follows. The account and
     * the cookie value of the request are therefore put back after the core ran; the session stays
     * ended in WordPress and in the core, and `wp_logout()` clears both right after.
     */
    public static function sign_out_before_host(): void
    {
        $user = get_current_user_id();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Kept unchanged, as WordPress stored it, and only put back for the nonce check of WordPress or another plugin.
        $cookie = isset($_COOKIE[LOGGED_IN_COOKIE]) && is_string($_COOKIE[LOGGED_IN_COOKIE]) ? $_COOKIE[LOGGED_IN_COOKIE] : null;
        self::sign_out_first();
        if ($user > 0 && 0 === get_current_user_id()) {
            if (null !== $cookie) {
                $_COOKIE[LOGGED_IN_COOKIE] = $cookie;
            }
            wp_set_current_user($user);
        }
    }
    /**
     * Lets the core end a Tuurio session and prepare its question, while WordPress still holds the
     * session (ANF-KERN-205).
     *
     * The question's protection value is kept on the server for the browser that holds the binding
     * cookie, so it never appears in an address; the question page reads it back. If the core fails,
     * WordPress's sign-out goes on all the same.
     */
    public static function sign_out_first(): void
    {
        if (null !== self::$after_sign_out || null === self::current_core_session()) {
            return;
        }
        $core = \TuurioId\WordPress\CoreServices::instance();
        try {
            $question = $core->sign_out->signOut(\TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\Request::current_uri()));
        } catch (\Throwable $failure) {
            $core->log->error('tuurio-id.wp.sign-out-failed', array('error' => $failure::class));
            return;
        }
        $url = \TuurioId\WordPress\Site::address(SignOutPage::PAGE);
        $binding = null;
        if (SignOutQuestion::STATE_ASK === $question->state && null !== $question->formToken) {
            $binding = self::binding_value($question->formToken->bindingCookie);
            if (null !== $binding) {
                $core->parts->short_lived->put(self::QUESTION_KEY . BrowserBinding::fingerprint($binding), StrictJson::encode(array('f' => self::QUESTION_FORMAT, 'token' => $question->formToken->value, 'service' => $question->serviceName)), SignOut::FLOW_SECONDS);
            }
        } elseif (SignOutQuestion::STATE_SIGNED_OUT === $question->state && null !== $question->message) {
            $url = add_query_arg(CoreResponses::MESSAGE_PARAMETER, $question->message->value, $url);
        } else {
            return;
        }
        self::$after_sign_out = array('url' => $url, 'headers' => \TuurioId\WordPress\SignOutHeaders::redirect_headers($question->headers()), 'cookies' => $question->setCookies(), 'binding' => $binding);
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
    /**
     * Reads back the question kept for the browser of a request.
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request The request of the question page.
     *
     * @return array{token: string, service: string|null}|null The protection value and the service's
     *                                                          name, or null if none is kept.
     */
    public static function kept_question(\TuurioIdVendor\Psr\Http\Message\ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        if (null === $binding) {
            return null;
        }
        $stored = \TuurioId\WordPress\CoreServices::instance()->parts->short_lived->get(self::QUESTION_KEY . BrowserBinding::fingerprint($binding));
        if (null === $stored) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($entry, 'f') !== self::QUESTION_FORMAT) {
                return null;
            }
            return array('token' => StrictJson::requiredString($entry, 'token'), 'service' => StrictJson::optionalString($entry, 'service'));
        } catch (\TuurioId\Core\Shared\Api\InvalidInput) {
            return null;
        }
    }
    /**
     * Forgets the question kept for the browser of a request.
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request The request.
     */
    public static function forget_question(\TuurioIdVendor\Psr\Http\Message\ServerRequestInterface $request): void
    {
        $binding = BrowserBinding::fromRequest($request);
        if (null !== $binding) {
            \TuurioId\WordPress\CoreServices::instance()->parts->short_lived->delete(self::QUESTION_KEY . BrowserBinding::fingerprint($binding));
        }
    }
    /**
     * Sends the browser to the question after WordPress signed out; hooked into `wp_logout` with the
     * last priority (ANF-WP-305, ANF-WP-507).
     *
     * On `wp-login.php` the filter `logout_redirect` takes the browser there; every other caller, for
     * example another plugin that redirects by itself, is redirected here. A Tuurio session that ended
     * through WordPress without the core seeing it is ended in the core's records as well.
     */
    public static function after_logout(): void
    {
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
        if (null === self::$after_sign_out) {
            if (null !== self::$checked) {
                try {
                    \TuurioId\WordPress\CoreServices::instance()->parts->sessions->end(self::$checked->id);
                } catch (\Throwable $failure) {
                    \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.wp.sign-out-failed', array('error' => $failure::class));
                }
                self::$checked = null;
            }
            return;
        }
        if ('wp-login.php' === $pagenow) {
            return;
        }
        $after = self::$after_sign_out;
        \TuurioId\WordPress\Response::headers($after['headers'], $after['cookies']);
        \TuurioId\WordPress\SignOutHeaders::fit($after['url'], $after['binding']);
        \TuurioId\WordPress\Response::send(\TuurioId\WordPress\SignOutHeaders::slim(\TuurioId\WordPress\CoreServices::instance()->responses->redirect($after['url'])));
    }
    /**
     * Leads `wp-login.php` to the question after signing out; hooked into `logout_redirect` with the
     * last priority (ANF-WP-305).
     *
     * @param mixed $redirect_to The target WordPress or another plugin chose.
     *
     * @return mixed The question page for a Tuurio session, otherwise unchanged.
     */
    public static function logout_redirect(mixed $redirect_to): mixed
    {
        if (null === self::$after_sign_out) {
            return $redirect_to;
        }
        \TuurioId\WordPress\Response::headers(self::$after_sign_out['headers'], self::$after_sign_out['cookies']);
        \TuurioId\WordPress\SignOutHeaders::fit(self::$after_sign_out['url'], self::$after_sign_out['binding']);
        return self::$after_sign_out['url'];
    }
    /**
     * Returns where the browser goes after the sign-out of this request, for tests and diagnosis.
     *
     * @return array{url: string, headers: array<string, string>, cookies: list<string>, binding: string|null}|null
     *         The target with headers, cookies and the value of the binding cookie, or null if the core
     *         did not sign out on this request.
     */
    public static function after_sign_out(): ?array
    {
        return self::$after_sign_out;
    }
    /**
     * Forgets the state of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$tuurio_cookies = \false;
        self::$checked = null;
        self::$after_sign_out = null;
    }
    /**
     * Reads the binding value from the `Set-Cookie` value of the core's binding cookie.
     *
     * @param string $cookie The header value.
     *
     * @return string|null The value, or null if it is not the binding cookie.
     */
    private static function binding_value(string $cookie): ?string
    {
        $prefix = BrowserBinding::COOKIE . '=';
        if (!str_starts_with($cookie, $prefix)) {
            return null;
        }
        $value = explode(';', substr($cookie, strlen($prefix)), 2)[0];
        return 1 === preg_match('/^[A-Za-z0-9_-]{43}$/D', $value) ? $value : null;
    }
}

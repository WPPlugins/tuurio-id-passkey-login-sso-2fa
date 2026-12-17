<?php

/**
 * What every taken-over registration family shares: the sign-in the core keeps for this browser, the
 * report of the account the other plugin created, and the refusal of that plugin's own session.
 *
 * Use case UC-10 steps 3, 7 and 8, F10. Requirements ANF-KERN-144 (the kept sign-in, read only for the
 * bound browser), ANF-KERN-145 and ANF-WP-512 (the account the form created in this request goes to the
 * core), ANF-WP-513 (for such an account no session of the other plugin stays) and ANF-WP-514.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Registrations;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\FormRegistrationLink;
use TuurioId\Core\AccountLink\Api\RegistrationBegun;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\SessionHooks;
use TuurioId\WordPress\SessionTable;
/**
 * Reads the kept sign-in once per request and reports created accounts to the core, for every family
 * ({@see WordPressRegistration} and the families of the building block of other plugins).
 *
 * One definition for all families: a family asks {@see self::for_entry()} with its entry
 * point and reports with {@see self::report()}; the refusal of the other plugin's session is the same hook
 * for all ({@see self::auth_cookies()}).
 */
final class KeptSignIn
{
    /**
     * Outcome of a report that failed with an error; the account then stays "link pending" or linked
     * without a session, as the core left it.
     */
    public const FAILED = 'failed';
    /**
     * True once the kept sign-in was looked up in this request.
     *
     * @var bool
     */
    private static bool $looked = \false;
    /**
     * The sign-in kept for this browser, of any entry point, or null.
     *
     * @var RegistrationBegun|null
     */
    private static ?RegistrationBegun $begun = null;
    /**
     * The accounts reported to the core in this request, with the outcome; the other plugin's own session
     * is refused for them.
     *
     * @var array<int, string>
     */
    private static array $reported = array();
    /**
     * The accounts WordPress inserted in this request (`user_register`), so that only an account that is
     * new in this request goes to the core; an account another plugin's filter turned
     * into an existing one is not.
     *
     * @var array<int, true>
     */
    private static array $created = array();
    /**
     * The accounts for which WordPress set the cookies of a session in this request, so that the end of the
     * guard ({@see self::guarded()}) also takes back a cookie another plugin set without signing the
     * account in for the request.
     *
     * @var array<int, true>
     */
    private static array $cookies_for = array();
    /**
     * The outcome of the last report in the person's own request ({@see self::report()}); a held
     * registration linked at an administrator's approval sets none.
     *
     * @var string|null
     */
    private static ?string $last = null;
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
        add_filter('send_auth_cookies', array(self::class, 'auth_cookies'), \PHP_INT_MAX, 6);
        add_action('user_register', array(self::class, 'inserted'), \PHP_INT_MIN, 1);
        add_action('set_logged_in_cookie', array(self::class, 'cookie_set'), \PHP_INT_MAX, 4);
    }
    /**
     * Notes that WordPress set the cookies of a session for an account; hooked into
     * `set_logged_in_cookie`.
     *
     * @param mixed $cookie     The cookie's value.
     * @param mixed $expire     When the cookie expires in the browser.
     * @param mixed $expiration When the session expires.
     * @param mixed $user_id    The account.
     */
    public static function cookie_set(mixed $cookie, mixed $expire = 0, mixed $expiration = 0, mixed $user_id = 0): void
    {
        unset($cookie, $expire, $expiration);
        if (is_numeric($user_id) && (int) $user_id > 0) {
            self::$cookies_for[(int) $user_id] = \true;
        }
    }
    /**
     * Notes an account WordPress inserted in this request; hooked into `user_register`.
     *
     * @param mixed $user_id The account.
     */
    public static function inserted(mixed $user_id): void
    {
        if (is_numeric($user_id) && (int) $user_id > 0) {
            self::$created[(int) $user_id] = \true;
        }
    }
    /**
     * Tells whether WordPress inserted an account in this request.
     *
     * @param int $user_id The account.
     *
     * @return bool True for an account that is new in this request.
     */
    public static function is_new(int $user_id): bool
    {
        return isset(self::$created[$user_id]);
    }
    /**
     * Returns the sign-in the core keeps for this browser at an entry point.
     *
     * Read once per request, not in the administration (apart from its AJAX requests) and only while the
     * website is connected; a kept sign-in of another entry point, account pool or area is none for the
     * asking family, so that a sign-in begun on one site of a network fills no form on another
     * (ANF-WP-114).
     *
     * @param string $entry The family's entry point.
     *
     * @return RegistrationBegun|null The address and entry point, or null.
     */
    public static function for_entry(string $entry): ?RegistrationBegun
    {
        if (!self::$looked) {
            self::$looked = \true;
            self::$begun = self::look_up();
        }
        if (null === self::$begun || $entry !== self::$begun->entry || Plugin::ACCOUNT_POOL !== self::$begun->pool) {
            return null;
        }
        return CoreServices::instance()->parts->areas->currentArea() === self::$begun->area ? self::$begun : null;
    }
    /**
     * Reports the account the other plugin created in this request to the core.
     *
     * Only an account WordPress inserted in this request goes to the core. The core
     * links it or keeps it "link pending" and begins the session through Tuurio, in the one frame of every
     * sign-in through Tuurio ({@see SessionHooks::as_sign_in()}: the cookies of a Tuurio session, `wp_login`
     * once, the new session ended again on a failure); where no Tuurio session may begin on this request,
     * the account is linked without one (ANF-KERN-145, ANF-WP-512, ANF-WP-513, ANF-WP-210, ANF-WP-304). From
     * before the report on, every session of this account that is not marked as a session through Tuurio
     * is refused, also one a callback begins during the report; one a callback began before the report is
     * ended after it: the one guard of every report ({@see self::guarded()}). With the own password sign-in off it is
     * refused also when the kept sign-in was redeemed meanwhile in another window, so that no session
     * without Tuurio begins.
     *
     * @param int $user_id The account.
     *
     * @return string The outcome: one of {@see FormRegistrationLink}'s, {@see \TuurioId\Core\Session\Api\SignIn::FORM_LINKED_ONLY}
     *                or {@see self::FAILED}.
     */
    public static function report(int $user_id): string
    {
        $core = CoreServices::instance();
        if (!self::is_new($user_id)) {
            $core->log->warning('tuurio-id.wp-registration.not-new', array('account' => (string) $user_id));
            if (!$core->paths->passwordSignInIsOn()) {
                self::$reported[$user_id] = FormRegistrationLink::NONE;
            }
            return FormRegistrationLink::NONE;
        }
        $request = Request::from_globals(Request::current_uri());
        $account = new AccountRef((string) $user_id, Plugin::ACCOUNT_POOL);
        $outcome = self::guarded($user_id, static function () use ($core, $request, $account): string {
            if (SessionHooks::tuurio_session_possible()) {
                return SessionHooks::as_sign_in(static fn(): string => $core->sign_in->completeFormRegistration($request, $account));
            }
            // No session through Tuurio can begin on this request (no HTTPS, a replaced cookie or a
            // replaced session store): the core links the account and starts no session at all, so
            // nothing has to be ended again in a store the plugin may not reach (ANF-WP-301, ANF-WP-304).
            return $core->sign_in->completeFormRegistration($request, $account, \false);
        });
        if (isset(self::$reported[$user_id])) {
            self::$last = $outcome;
        }
        return $outcome;
    }
    /**
     * Hands a held registration to the core when the plugin of a family created its account, at an administrator's
     * approval or the person's activation, in the one guard of every report (UC-10 F11, ANF-WP-512,
     * ANF-WP-513).
     *
     * No session through Tuurio begins there; a session another plugin begins for the account on the way
     * is refused or ended, a session of another account (the administrator's) stays.
     *
     * @param int    $user_id The account the plugin of the family created in this request.
     * @param string $held    The record the core gave when the registration was held back.
     *
     * @return string The outcome: one of {@see FormRegistrationLink}'s or {@see self::FAILED}.
     */
    public static function report_held(int $user_id, string $held): string
    {
        $core = CoreServices::instance();
        if (!self::is_new($user_id)) {
            // Only an account the plugin of the family inserted in this request.
            $core->log->warning('tuurio-id.wp-registration.not-new', array('account' => (string) $user_id));
            return FormRegistrationLink::NONE;
        }
        $account = new AccountRef((string) $user_id, Plugin::ACCOUNT_POOL);
        return self::guarded($user_id, static fn(): string => $core->accounts->formRegistrations->linkHeld($held, $account)->outcome, \false);
    }
    /**
     * Runs a report to the core inside the one guard against another plugin's session for the account
     * (ANF-WP-513, one rule for every way a reported account comes into being).
     *
     * Before the report every session of the account that is not marked as a session through Tuurio is
     * refused at `send_auth_cookies`; after it every such session that exists is ended, the result is read
     * back, and without a session through Tuurio the request ends without the account's cookies. A report
     * without a kept sign-in ("none") with the own password sign-in on is an ordinary registration of the
     * other plugin and is left as it is.
     *
     * @param int                $user_id The account, new in this request.
     * @param callable(): string $report The report; its outcome.
     * @param bool               $session True if the report may begin a session through Tuurio.
     *
     * @return string The outcome, or {@see self::FAILED} if the report threw.
     */
    private static function guarded(int $user_id, callable $report, bool $session = \true): string
    {
        $core = CoreServices::instance();
        self::$reported[$user_id] = self::FAILED;
        try {
            $outcome = $report();
        } catch (\Throwable $failure) {
            $outcome = self::FAILED;
            self::log_failure($core, $failure);
        }
        if (FormRegistrationLink::NONE === $outcome && $core->paths->passwordSignInIsOn()) {
            unset(self::$reported[$user_id]);
            return $outcome;
        }
        self::$reported[$user_id] = $outcome;
        self::end_other_sessions($core, $user_id, $session && FormRegistrationLink::LINKED === $outcome);
        return $outcome;
    }
    /**
     * Ends every session of a reported account that is not a session through Tuurio (ANF-WP-513).
     *
     * The account is new in this request, so every session it has began in this request: one that a
     * callback of another plugin began before the report, at an earlier priority of the same hook, goes;
     * the session through Tuurio, marked with {@see SessionTable::MARKER}, stays. The sessions are read
     * again from the database afterwards (ANF-KERN-142); one that is still there is logged
     * (`wp_registration.sessions_not_ended`) and its cookies go as well. Without a session through Tuurio
     * the request ends without the account's cookies, where this request signed it in or set them; the
     * session and cookies of another account, such as an approving administrator's, stay.
     *
     * Accepted residual risk: the list is written without a lock; a second sign-in
     * through Tuurio of this brand-new account at the same moment could lose its session.
     *
     * @param CoreServices $core    The core's services.
     * @param int          $user_id The account.
     * @param bool         $tuurio  True if a session through Tuurio began for it.
     */
    private static function end_other_sessions(CoreServices $core, int $user_id, bool $tuurio): void
    {
        $foreign = static fn(mixed $session): bool => !is_array($session) || empty($session[SessionTable::MARKER]);
        $sessions = get_user_meta($user_id, 'session_tokens', \true);
        if (is_array($sessions) && array() !== array_filter($sessions, $foreign)) {
            update_user_meta($user_id, 'session_tokens', array_filter($sessions, static fn(mixed $session): bool => !$foreign($session)));
            wp_cache_delete($user_id, 'user_meta');
            $after = get_user_meta($user_id, 'session_tokens', \true);
            if (is_array($after) && array() !== array_filter($after, $foreign)) {
                $tuurio = \false;
                try {
                    $core->log->error('tuurio-id.wp-registration.sessions-not-ended', array('account' => (string) $user_id));
                } catch (\Throwable) {
                    // Without the log the cookies still go below.
                    $tuurio = \false;
                }
            }
        }
        if (!$tuurio && (get_current_user_id() === $user_id || isset(self::$cookies_for[$user_id]))) {
            wp_clear_auth_cookie();
            unset($_COOKIE[LOGGED_IN_COOKIE]);
            if (get_current_user_id() === $user_id) {
                wp_set_current_user(0);
            }
        }
    }
    /**
     * Returns the outcome of the last report in this request.
     *
     * @return string|null The outcome, or null if no account was reported.
     */
    public static function last_outcome(): ?string
    {
        return self::$last;
    }
    /**
     * Returns where the person goes after a registration reported to the core, instead of the other
     * plugin's page that asks to check the e-mail or to activate the account.
     *
     * Signed in through Tuurio: the website's home page. "Link pending": the sign-in page with the message
     * that the access is under review. Otherwise the sign-in page.
     *
     * @return string|null The address, or null if no account was reported in this request.
     */
    public static function destination(): ?string
    {
        $outcome = self::last_outcome();
        if (null === $outcome) {
            return null;
        }
        if (FormRegistrationLink::LINKED === $outcome) {
            return home_url('/');
        }
        if (FormRegistrationLink::PENDING === $outcome) {
            return add_query_arg(CoreResponses::MESSAGE_PARAMETER, UserMessage::AccessUnderReview->value, wp_login_url());
        }
        return wp_login_url();
    }
    /**
     * Refuses the session another plugin begins for an account reported in this request; hooked into
     * `send_auth_cookies` (ANF-WP-513).
     *
     * WordPress has stored the new session before it asks; the plugin ends it again and sends no cookie of
     * it. A session marked as a session through Tuurio ({@see SessionTable::MARKER}) is the core's own and
     * keeps its cookies.
     *
     * @param mixed $send       Whether to send the cookies.
     * @param mixed $expire     When the cookie expires in the browser.
     * @param mixed $expiration When the session expires.
     * @param mixed $user_id    The account.
     * @param mixed $scheme     The scheme of the cookie.
     * @param mixed $token      The session's token.
     *
     * @return mixed False for such an account, otherwise unchanged.
     */
    public static function auth_cookies(mixed $send, mixed $expire = 0, mixed $expiration = 0, mixed $user_id = 0, mixed $scheme = '', mixed $token = ''): mixed
    {
        unset($expire, $expiration, $scheme);
        if (!is_numeric($user_id) || !isset(self::$reported[(int) $user_id])) {
            return $send;
        }
        if (is_string($token) && '' !== $token) {
            $sessions = \WP_Session_Tokens::get_instance((int) $user_id);
            $session = $sessions->get($token);
            if (is_array($session) && !empty($session[SessionTable::MARKER])) {
                return $send;
            }
            $sessions->destroy($token);
        }
        return \false;
    }
    /**
     * Forgets the state of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$looked = \false;
        self::$begun = null;
        self::$reported = array();
        self::$created = array();
        self::$cookies_for = array();
        self::$last = null;
    }
    /**
     * Looks the kept sign-in up in the core.
     *
     * @return RegistrationBegun|null The kept sign-in, or null.
     */
    private static function look_up(): ?RegistrationBegun
    {
        if (is_admin() && !wp_doing_ajax()) {
            return null;
        }
        $core = CoreServices::instance();
        if (!LoginPage::active($core)) {
            return null;
        }
        try {
            return $core->accounts->formRegistrations->begun(Request::from_globals(Request::current_uri()));
        } catch (\Throwable) {
            // Without the store nothing is kept; the forms stay as they are and the lock on the server applies.
            return null;
        }
    }
    /**
     * Logs a report that failed, with the class of the error only.
     *
     * @param CoreServices $core    The core's services.
     * @param \Throwable   $failure The failure.
     */
    public static function log_failure(CoreServices $core, \Throwable $failure): void
    {
        try {
            $core->log->error('tuurio-id.wp-registration.report-failed', array('error' => $failure::class));
        } catch (\Throwable) {
            // Without the log the account stays as the core left it: "link pending" or linked without a session.
            return;
        }
    }
}

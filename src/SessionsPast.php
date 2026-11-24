<?php

/**
 * Turns away a request that counts as signed in past the sign-in service.
 *
 * Use cases UC-03 (step 2), UC-12 and UC-WP-002. Requirements ANF-WP-214 (a request that counts as
 * signed in for an account that must use the sign-in service, without a session through that service
 * or the emergency access, is treated as not signed in and its session of WordPress ends; the
 * incident is logged, shown and reported to the administrators), ANF-WP-308 (the session the owner
 * keeps when linking the own account), ANF-KERN-201, ANF-KERN-402 and ANF-KERN-631.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Checks the result of the request, not the way that led to it: which account WordPress and every
 * other plugin determined, and which session the request has.
 *
 * The check is the last callback on `determine_current_user`, after the guard of ended sessions
 * ({@see SessionTable::guard()}), and it runs once more at the start of `init` for the account that
 * is set then ({@see self::recheck()}), so that a plugin that hooks in later with the same priority,
 * or sets the account without the filter, is met as well. An account a plugin sets later within the
 * same request is not seen in that request; the session it begins is turned away at the next one. An account "must use the sign-in service" exactly when it may not
 * use the website's own password, asked from the core at each request
 * ({@see \TuurioId\Core\Session\Api\SignInPaths::mayUsePassword()}: a linked account, an account that
 * is "address unchecked" or "link pending", and every account while the own password sign-in is off);
 * no second definition exists. Such an account passes with a session the core keeps a record of
 * ({@see SessionTable::is_core_session()}: the sign-in service or the emergency access) or with the
 * session its owner kept when linking it ({@see self::KEPT}). Every other request for it counts as
 * not signed in: the session of WordPress it came with ends, and the incident is recorded.
 *
 * What the check never does: it never stops the request, and it never depends on the record. If the
 * core cannot say whether the account must use the sign-in service, or the plugin's table cannot be
 * read, the request counts as not signed in and nothing is ended; if the session cannot be ended or
 * the incident cannot be recorded, the request counts as not signed in all the same, and so does
 * every later request of that session. Tasks without a visitor (the periodic run, the command line)
 * are left alone.
 *
 * The record ({@see self::OPTION}) holds no account: per incident the time, the kind of way, the
 * plugin if it can be told, and whether the own password sign-in was off. In a network it is one
 * record for all sites (ANF-WP-112). The log names the account, at most once a day per account and
 * way.
 *
 * Example: `add_filter( 'determine_current_user', array( SessionsPast::class, 'refuse' ), PHP_INT_MAX );`
 */
final class SessionsPast
{
    /**
     * Field in the information WordPress keeps about a session: the session the owner of an account
     * kept when linking that account (ANF-WP-308); it is no incident.
     */
    public const KEPT = 'tuurio_id_kept';
    /**
     * Field in the information WordPress keeps about a session: the folder of the plugin that began
     * the session, if it was not WordPress or this plugin.
     */
    public const ORIGIN = 'tuurio_id_origin';
    /**
     * Option with the record: `{incidents: list<{at: int, way: string, plugin: string, password_off:
     * bool}>, seen: array<string, string>}`; in a network a network option (ANF-WP-112).
     */
    public const OPTION = 'tuurio_id_sessions_past';
    /**
     * Way: a session of WordPress that did not begin through the sign-in service.
     */
    public const WAY_SESSION = 'session';
    /**
     * Way: another plugin determined the account for this request, without a session.
     */
    public const WAY_REQUEST = 'request';
    /**
     * How many incidents the record keeps, the newest last.
     */
    public const KEEP = 20;
    /**
     * The account the check let pass in this request, so that {@see self::recheck()} does not ask twice.
     *
     * @var int
     */
    private static int $passed = 0;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the check and the note of who began a session; called by {@see Plugin::boot()} after
     * {@see SessionHooks}, so that the check runs last.
     */
    public static function register(): void
    {
        add_filter('determine_current_user', array(self::class, 'refuse'), \PHP_INT_MAX);
        add_action('init', array(self::class, 'recheck'), -1, 0);
        add_action('set_logged_in_cookie', array(self::class, 'note_origin'), \PHP_INT_MAX, 6);
    }
    /**
     * Answers that no account is signed in for a request past the sign-in service; hooked into
     * `determine_current_user` with the last priority (ANF-WP-214).
     *
     * @param mixed $user_id The account WordPress and the other plugins determined, or false.
     *
     * @return mixed The same account, or false for a request that is turned away or cannot be checked.
     */
    public static function refuse(mixed $user_id): mixed
    {
        if (!is_int($user_id) || $user_id <= 0 || defined('WP_CLI') && WP_CLI || wp_doing_cron()) {
            return $user_id;
        }
        if (self::passes($user_id)) {
            self::$passed = $user_id;
            return $user_id;
        }
        return \false;
    }
    /**
     * Checks the account that is set when WordPress has loaded; hooked into `init` before the check
     * of the session ({@see SessionHooks::check_request()}).
     *
     * The account the filter let pass is not asked again. Any other account that is set now was set
     * past the filter: it passes the same check or the request goes on without an account.
     */
    public static function recheck(): void
    {
        if (defined('WP_CLI') && WP_CLI || wp_doing_cron()) {
            return;
        }
        $user_id = get_current_user_id();
        if ($user_id > 0 && $user_id !== self::$passed && !self::passes($user_id)) {
            wp_set_current_user(0);
        }
    }
    /**
     * Forgets what the check remembered within a request; for tests, which run several requests in
     * one process.
     */
    public static function reset(): void
    {
        self::$passed = 0;
    }
    /**
     * Decides for an account whether the request may count as signed in with it, and turns the
     * request's session away if not.
     *
     * @param int $user_id The account WordPress determined or set.
     *
     * @return bool True if the account may use the website's own sign-in, or the request has a session
     *              through the sign-in service, the emergency access or the one its owner kept; false
     *              if it is turned away or cannot be checked.
     */
    private static function passes(int $user_id): bool
    {
        try {
            $core = \TuurioId\WordPress\CoreServices::instance();
            if ($core->paths->mayUsePassword(new AccountRef((string) $user_id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL))) {
                return \true;
            }
            $password_off = !$core->paths->passwordSignInIsOn();
            // WordPress may still be determining the account: the one handed in is used, never asked for.
            $token = \TuurioId\WordPress\SessionTable::request_token($user_id);
            $known = '' === $token ? null : \TuurioId\WordPress\SessionTable::information($token, $user_id);
            if ('' !== $token && (\TuurioId\WordPress\SessionTable::is_core_session($token, $user_id) || !empty($known[self::KEPT]))) {
                return \true;
            }
        } catch (\Throwable) {
            // What the account must use, or which session the request has, cannot be read: no account,
            // and nothing is ended or recorded.
            return \false;
        }
        $origin = is_string($known[self::ORIGIN] ?? null) ? $known[self::ORIGIN] : '';
        try {
            \TuurioId\WordPress\SessionTable::turn_away($token, $user_id);
        } catch (\Throwable $failure) {
            // The session could not be ended; this and every later request of it stay turned away.
            unset($failure);
        }
        self::record($user_id, '' === $token ? self::WAY_REQUEST : self::WAY_SESSION, $origin, $password_off);
        return \false;
    }
    /**
     * Marks the session of the current request as the one its owner keeps, before the account is
     * linked (ANF-WP-308, ANF-WP-214).
     *
     * Called by {@see LinkTable::createLink()} before it stores the link, so that no request of that
     * session meets a linked account with an unmarked session. Nothing is marked if the request is not
     * signed in with that very account.
     *
     * @param int $user_id The account that is being linked.
     *
     * @return bool True if a session was marked now; the caller takes the mark back if no link is
     *              stored.
     */
    public static function keep_current(int $user_id): bool
    {
        return self::mark($user_id, \true);
    }
    /**
     * Takes the mark of {@see self::keep_current()} back, after no link was stored.
     *
     * @param int $user_id The account.
     */
    public static function forget_kept(int $user_id): void
    {
        self::mark($user_id, \false);
    }
    /**
     * Notes which plugin began a session of WordPress; hooked into `set_logged_in_cookie`.
     *
     * Only a session this plugin did not begin is looked at, and only the folder of the first plugin
     * in the chain of calls is kept, in the session's own information. A failure changes nothing: the
     * incident is then recorded without a name.
     *
     * @param mixed $cookie     The cookie's value; not used.
     * @param mixed $expire     When the cookie expires; not used.
     * @param mixed $expiration When the session expires; not used.
     * @param mixed $user_id    The account.
     * @param mixed $scheme     The cookie's scheme; not used.
     * @param mixed $token      The session's token.
     */
    public static function note_origin(mixed $cookie = '', mixed $expire = 0, mixed $expiration = 0, mixed $user_id = 0, mixed $scheme = '', mixed $token = ''): void
    {
        unset($cookie, $expire, $expiration, $scheme);
        if (!is_int($user_id) || $user_id <= 0 || !is_string($token) || '' === $token) {
            return;
        }
        try {
            $manager = \WP_Session_Tokens::get_instance($user_id);
            $session = $manager->get($token);
            if (!is_array($session) || !empty($session[\TuurioId\WordPress\SessionTable::MARKER]) || isset($session[self::ORIGIN])) {
                return;
            }
            $owners = new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
            // The chain of calls names the plugin that began the session; nothing of it is shown or stored but that folder.
            foreach (CallbackOwners::calling_files() as $file) {
                $folder = $owners->folder_of_file($file);
                if (null !== $folder) {
                    $session[self::ORIGIN] = $folder;
                    $manager->update($token, $session);
                    return;
                }
            }
        } catch (\Throwable) {
            return;
        }
    }
    /**
     * Returns the recorded incidents, the newest first.
     *
     * @return list<array{at: int, way: string, plugin: string, password_off: bool}> Per incident the
     *         time, the way ({@see self::WAY_SESSION} or {@see self::WAY_REQUEST}), the folder of the
     *         plugin or an empty string, and whether the own password sign-in was off.
     */
    public static function incidents(): array
    {
        $stored = get_site_option(self::OPTION, null);
        $found = array();
        foreach (is_array($stored) && is_array($stored['incidents'] ?? null) ? $stored['incidents'] : array() as $incident) {
            if (is_array($incident) && is_int($incident['at'] ?? null) && $incident['at'] > 0) {
                $found[] = array('at' => $incident['at'], 'way' => self::WAY_REQUEST === ($incident['way'] ?? '') ? self::WAY_REQUEST : self::WAY_SESSION, 'plugin' => is_string($incident['plugin'] ?? null) ? $incident['plugin'] : '', 'password_off' => !empty($incident['password_off']));
            }
        }
        return array_reverse($found);
    }
    /**
     * Sets or removes the mark of the session the owner keeps.
     *
     * @param int  $user_id The account.
     * @param bool $kept    True to set the mark, false to remove it.
     *
     * @return bool True if the information of the request's session was changed.
     */
    private static function mark(int $user_id, bool $kept): bool
    {
        try {
            if (get_current_user_id() !== $user_id) {
                return \false;
            }
            $token = \TuurioId\WordPress\SessionTable::request_token();
            if ('' === $token) {
                return \false;
            }
            $manager = \WP_Session_Tokens::get_instance($user_id);
            $session = $manager->get($token);
            if (!is_array($session) || !empty($session[self::KEPT]) === $kept) {
                return \false;
            }
            if ($kept) {
                $session[self::KEPT] = \true;
            } else {
                unset($session[self::KEPT]);
            }
            $manager->update($token, $session);
            return \true;
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Records and logs an incident; never throws, because turning away does not depend on it.
     *
     * The log entry is written at most once a day per account and way; the record of that is the
     * `seen` part of the option, with a hash in place of the account. Two requests at the same moment
     * may both write: at most a second entry.
     *
     * @param int    $user_id      The account.
     * @param string $way          {@see self::WAY_SESSION} or {@see self::WAY_REQUEST}.
     * @param string $origin       The folder of the plugin that began the session, or an empty string.
     * @param bool   $password_off Whether the own password sign-in was off.
     */
    private static function record(int $user_id, string $way, string $origin, bool $password_off): void
    {
        try {
            if ('' === $origin && self::WAY_REQUEST === $way) {
                $origin = self::only_plugin_that_determines();
            }
            $today = gmdate('Y-m-d');
            $key = hash('sha256', wp_salt('auth') . '|' . $user_id . '|' . $way);
            $stored = get_site_option(self::OPTION, null);
            $seen = array();
            foreach (is_array($stored) && is_array($stored['seen'] ?? null) ? $stored['seen'] : array() as $hash => $day) {
                if ($day === $today && is_string($hash)) {
                    $seen[$hash] = $day;
                }
            }
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = $today;
            $incidents = array_reverse(self::incidents());
            $incidents[] = array('at' => time(), 'way' => $way, 'plugin' => $origin, 'password_off' => $password_off);
            update_site_option(self::OPTION, array('incidents' => array_slice($incidents, -self::KEEP), 'seen' => $seen));
            \TuurioId\WordPress\CoreServices::instance()->log->warning('tuurio-id.wp.session-past', array('account' => (string) $user_id, 'pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL, 'way' => $way, 'plugin' => $origin));
        } catch (\Throwable) {
            return;
        }
    }
    /**
     * Returns the plugin that hangs on `determine_current_user`, if it is exactly one.
     *
     * The plugins of the supported system itself ({@see KnownPlugins::SUPPORTED_SYSTEM_FOLDERS}) do not
     * count: their ways are closed for these accounts elsewhere ({@see PasswordGuard}).
     *
     * @return string The plugin's folder, or an empty string if none or several hang there.
     */
    private static function only_plugin_that_determines(): string
    {
        $owners = array_keys((new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR))->on(array('determine_current_user')));
        $owners = array_values(array_diff($owners, KnownPlugins::SUPPORTED_SYSTEM_FOLDERS));
        return 1 === count($owners) ? $owners[0] : '';
    }
}

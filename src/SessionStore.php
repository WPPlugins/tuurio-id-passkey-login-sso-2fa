<?php

/**
 * The stored sessions of WordPress and the plugin's rows of them, read and written past every cache.
 *
 * Use cases UC-08, UC-12, UC-13 and UC-14. Requirements ANF-WP-301 (a session through Tuurio is one
 * session of WordPress), ANF-WP-302 (ending a session deletes its key in WordPress), ANF-WP-113 (own
 * table, transactions and row locks) and ANF-KERN-201 to ANF-KERN-204. Part of the website sessions of
 * {@see SessionTable}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Reads and writes the entry in which WordPress keeps the sessions of an account, and reads the
 * plugin's row of a session; every read goes past the caches, every write runs inside the transaction
 * of {@see SessionTable} that locked the entry.
 */
final class SessionStore
{
    /**
     * User meta key under which WordPress stores the sessions of an account.
     */
    public const META_KEY = 'session_tokens';
    /**
     * The accounts whose sessions of WordPress the plugin wrote or ended in this request, by account.
     *
     * {@see MarkedSessions::end_marked_sessions_checked()} checks the cache of each of them as well: a write that
     * reached the database while the cache could not be cleared leaves the cache with the old sessions,
     * and the database alone no longer shows such an account (ANF-KERN-142).
     *
     * @var array<int, true>
     */
    private static array $touched = array();
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Notes that the plugin wrote or ended sessions of an account in this request.
     *
     * @param int $user_id The account.
     */
    public static function touch(int $user_id): void
    {
        self::$touched[$user_id] = \true;
    }
    /**
     * Returns the accounts whose sessions of WordPress the plugin wrote or ended in this request.
     *
     * @return list<int> The accounts, in the order they were first noted.
     */
    public static function touched(): array
    {
        return array_keys(self::$touched);
    }
    /**
     * Reads the plugin's row of a session with its lookup keys and locks the row; only inside a
     * transaction.
     *
     * What {@see SessionTable::move()} keeps of a session before it moves it, and what {@see SessionTable::move_back()}
     * compares before it takes the step back.
     *
     * @param string $verifier The session's identifier.
     * @param int    $user_id  The account the session must belong to.
     *
     * @return array{record: string, created_at: int, keys: list<string>}|null The core's record, the
     *               time the row was created and the lookup keys in a fixed order; null if the plugin
     *               has no row for the session.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function locked_row(string $verifier, int $user_id): ?array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the row lock holds until the transaction ends (ANF-WP-113).
        $row = \TuurioId\WordPress\Database::row($wpdb->prepare('SELECT record, created_at FROM %i WHERE session_id = %s AND user_id = %d FOR UPDATE', \TuurioId\WordPress\Schema::table('sessions'), $verifier, $user_id));
        if (null === $row || !is_string($row['record'] ?? null) || !is_numeric($row['created_at'] ?? null)) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
        $keys = \TuurioId\WordPress\Database::column($wpdb->prepare('SELECT lookup_key FROM %i WHERE session_id = %s ORDER BY lookup_key', \TuurioId\WordPress\Schema::table('session_keys'), $verifier));
        return array('record' => $row['record'], 'created_at' => (int) $row['created_at'], 'keys' => array_values(array_filter($keys, 'is_string')));
    }
    /**
     * Reads the core's record of a session.
     *
     * @param string $verifier The session's identifier.
     * @param int    $user_id  The account the session must belong to.
     * @param bool   $lock     True to lock the row until the end of the running transaction.
     *
     * @return string|null The record, or null if the plugin has no row for the session.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function record(string $verifier, int $user_id, bool $lock = \false): ?string
    {
        global $wpdb;
        if ($lock) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the row lock holds until the transaction ends (ANF-WP-113).
            $record = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT record FROM %i WHERE session_id = %s AND user_id = %d FOR UPDATE', \TuurioId\WordPress\Schema::table('sessions'), $verifier, $user_id));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
            $record = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT record FROM %i WHERE session_id = %s AND user_id = %d', \TuurioId\WordPress\Schema::table('sessions'), $verifier, $user_id));
        }
        return is_string($record) ? $record : null;
    }
    /**
     * Reads an account's sessions with a lock on the entry; only inside a transaction.
     *
     * Another change of the same account's sessions through the plugin waits until the transaction
     * ends; a write of WordPress itself waits as well and then writes over the result, which can
     * only end sessions, never let an ended session through {@see SessionTable::guard()}.
     *
     * @param int $user_id The account.
     *
     * @return array{0: array<string, array<string, mixed>>, 1: bool} The valid sessions by
     *               identifier, and whether the entry exists.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function locked_sessions(int $user_id): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The lock exists only in the database; the entry is read past every cache (ANF-WP-113).
        $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s ORDER BY umeta_id LIMIT 1 FOR UPDATE', $wpdb->usermeta, $user_id, self::META_KEY));
        return array(self::valid_sessions($value), null !== $value);
    }
    /**
     * Reads an account's sessions from the database, past every cache.
     *
     * @param int $user_id The account.
     *
     * @return array<string, array<string, mixed>> The valid sessions by identifier.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function fresh_sessions(int $user_id): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The entry is read past every cache.
        $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s ORDER BY umeta_id LIMIT 1', $wpdb->usermeta, $user_id, self::META_KEY));
        return self::valid_sessions($value);
    }
    /**
     * Decodes the stored entry the way WordPress reads it and keeps the sessions that are still valid.
     *
     * @param mixed $value The stored entry, or null.
     *
     * @return array<string, array<string, mixed>> The valid sessions by identifier.
     */
    private static function valid_sessions(mixed $value): array
    {
        $decoded = is_string($value) ? maybe_unserialize($value) : array();
        $valid = array();
        foreach (is_array($decoded) ? $decoded : array() as $verifier => $session) {
            $session = is_int($session) ? array('expiration' => $session) : $session;
            if (is_string($verifier) && is_array($session) && is_numeric($session['expiration'] ?? null) && (int) $session['expiration'] >= time()) {
                $valid[$verifier] = $session;
            }
        }
        return $valid;
    }
    /**
     * Writes an account's sessions back inside the transaction that locked them.
     *
     * @param int                                 $user_id  The account.
     * @param array<string, array<string, mixed>> $sessions The sessions to keep.
     * @param bool                                $stored   Whether the entry exists.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function store_sessions(int $user_id, array $sessions, bool $stored): void
    {
        global $wpdb;
        self::touch($user_id);
        if (array() === $sessions) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Written inside the locking transaction; the cache is cleared after the commit (ANF-WP-113).
            $written = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE user_id = %d AND meta_key = %s', $wpdb->usermeta, $user_id, self::META_KEY));
        } elseif ($stored) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $written = $wpdb->query($wpdb->prepare('UPDATE %i SET meta_value = %s WHERE user_id = %d AND meta_key = %s', $wpdb->usermeta, maybe_serialize($sessions), $user_id, self::META_KEY));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $written = $wpdb->query($wpdb->prepare('INSERT INTO %i (user_id, meta_key, meta_value) VALUES (%d, %s, %s)', $wpdb->usermeta, $user_id, self::META_KEY, maybe_serialize($sessions)));
        }
        if (\false === $written) {
            throw new \RuntimeException('The sessions of the account could not be stored');
        }
    }
    /**
     * Builds the information WordPress keeps with a new session, as `WP_Session_Tokens::create()`
     * does, with the marker of a session begun through Tuurio.
     *
     * @param int $user_id    The account.
     * @param int $expiration Unix time at which the session expires.
     *
     * @return array<string, mixed> The information.
     */
    public static function new_session_information(int $user_id, int $expiration): array
    {
        /** This filter is documented in wp-includes/class-wp-session-tokens.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The hook of WordPress itself, applied as WP_Session_Tokens::create() applies it (ANF-WP-301).
        $session = apply_filters('attach_session_information', array(), $user_id);
        $session = is_array($session) ? $session : array();
        $session['expiration'] = $expiration;
        $session[\TuurioId\WordPress\SessionTable::MARKER] = \true;
        $address = isset($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), \FILTER_VALIDATE_IP) : \false;
        if (is_string($address)) {
            $session['ip'] = $address;
        }
        if (isset($_SERVER['HTTP_USER_AGENT']) && is_string($_SERVER['HTTP_USER_AGENT'])) {
            $session['ua'] = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']));
        }
        $session['login'] = time();
        return $session;
    }
    /**
     * Finds the account a session belongs to: by the plugin's row, by the current request, or by the
     * entries of WordPress.
     *
     * @param string   $session_id   The session's identifier.
     * @param int|null $request_user The account WordPress signed the request in with, while it is
     *                               still being determined; null for the current account.
     *
     * @return int|null The account, or null if no account holds the session.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function owner(string $session_id, ?int $request_user = null): ?int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $user_id = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT user_id FROM %i WHERE session_id = %s', \TuurioId\WordPress\Schema::table('sessions'), $session_id));
        if (is_numeric($user_id)) {
            return (int) $user_id;
        }
        if (\TuurioId\WordPress\RequestSession::current_verifier($request_user) === $session_id) {
            // The request's session: its account is the one the request is signed in with.
            if (null !== $request_user) {
                return $request_user;
            }
            $current = $GLOBALS['current_user'] ?? null;
            if ($current instanceof \WP_User && $current->ID > 0) {
                return $current->ID;
            }
        }
        if (1 !== preg_match('/^[0-9a-f]{64}$/D', $session_id)) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The entries of WordPress are searched for the session's key, past every cache.
        $user_id = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT user_id FROM %i WHERE meta_key = %s AND meta_value LIKE %s LIMIT 1', $wpdb->usermeta, self::META_KEY, '%' . $wpdb->esc_like('"' . $session_id . '"') . '%'));
        return is_numeric($user_id) ? (int) $user_id : null;
    }
    /**
     * Deletes the plugin's row of a session and its lookup keys.
     *
     * @param string $verifier The session's identifier.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function delete_row(string $verifier): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        $row = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE session_id = %s', \TuurioId\WordPress\Schema::table('sessions'), $verifier));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
        $keys = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE session_id = %s', \TuurioId\WordPress\Schema::table('session_keys'), $verifier));
        if (\false === $row || \false === $keys) {
            throw new \RuntimeException('The session record could not be removed');
        }
    }
}

<?php

/**
 * The website sessions: sessions of WordPress, with the core's record in a table of the plugin.
 *
 * Use cases UC-08, UC-12, UC-13 and UC-14. Requirements ANF-WP-301 (a session through Tuurio is one
 * session of WordPress; a new session and a new key after every sign-in, renewed sign-in and check),
 * ANF-WP-302 (ending a session deletes its key in WordPress), ANF-WP-113 (own table, transactions
 * and row locks), ANF-KERN-201, ANF-KERN-202, ANF-KERN-203 and ANF-KERN-204, and the binding
 * contract of `HostSessions::renew()` and `rotate()` (only while the session exists, in one step).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\SystemClock;
/**
 * Creates, renews and ends sessions of WordPress, each in one transaction.
 *
 * The identifier the core sees is the key under which WordPress stores the session (the SHA-256
 * hash of the session token in the cookie); it never leaves the server. WordPress keeps all sessions
 * of an account in one user meta entry and writes it back as a whole. Every change here therefore
 * locks that entry, reads it from the database, changes only the sessions concerned and writes it
 * back, together with the plugin's own rows, in one transaction. A renewal or rotation of a session
 * that no longer exists fails, and no moment exists in which the old session is ended while the new
 * one is not yet stored. A renewal or rotation whose cookies cannot be set is taken back: the session
 * continues under its previous identifier with its previous record, and the browser keeps the cookies
 * it has ({@see self::move_back()}; ANF-KERN-421, ANF-KERN-502).
 *
 * A session begun through Tuurio carries a marker in the session's information in WordPress, and
 * the core's record and lookup keys stand in the plugin's tables under the session's identifier.
 * Such a session counts only while its row exists: {@see self::guard()} turns away a marked session
 * without a row at every request, also one that a write of WordPress based on an older state brought
 * back.
 */
final class SessionTable implements HostSessions
{
    /**
     * Key of the marker in the session's information in WordPress.
     */
    public const MARKER = 'tuurio_id';
    /**
     * User meta key under which WordPress stores the sessions of an account.
     */
    private const META_KEY = 'session_tokens';
    /**
     * Beginning of the key that notes a renewal or rotation whose cookies are not set yet.
     *
     * The note stands in the table of the lookup keys under the previous identifier, with the
     * replacement's identifier in its key, from the transaction of the step until its cookies are set
     * or the step is settled otherwise. Whoever ends the previous identifier meanwhile deletes it with
     * that identifier's other keys, and {@see self::move_back()} takes a step back only while its note
     * exists (ANF-KERN-204). The core's lookup keys never begin like this.
     */
    private const MOVING = 'wp-moving:';
    /**
     * The cookies WordPress validated in this request, by account, scheme and cookie: the token each
     * named. Read only when WordPress no longer accepts that very cookie because its key was deleted in
     * this request ({@see self::request_token()}).
     *
     * @var array<string, string>
     */
    private static array $validated = array();
    /**
     * The accounts whose sessions of WordPress the plugin wrote or ended in this request, by account.
     *
     * {@see self::end_marked_sessions_checked()} checks the cache of each of them as well: a write that
     * reached the database while the cache could not be cleared leaves the cache with the old sessions,
     * and the database alone no longer shows such an account (ANF-KERN-142).
     *
     * @var array<int, true>
     */
    private static array $touched = array();
    /**
     * Creates the session handling.
     *
     * @param Clock $clock The core's clock, for the time a row was created.
     */
    public function __construct(private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     *
     * The browser's current session ends first; then the new session, its row and its lookup keys
     * are stored in one transaction, the account becomes the current one (ANF-WP-203: before the
     * cookies, so that the cookie hooks see it) and the login cookie is set. If setting the cookies
     * fails, the new session ends again and the cookies are cleared before the failure goes on, so no
     * browser can use a session the core counts as not begun (ANF-KERN-502).
     *
     * @param AccountRef $account     The account to sign in.
     * @param string     $record      The core's record for this session.
     * @param string[]   $lookup_keys Keys under which {@see self::findByLookupKey()} finds it.
     */
    public function start(AccountRef $account, string $record, array $lookup_keys): string
    {
        $user_id = self::user_id($account);
        $current = self::current_verifier();
        if (null !== $current) {
            $this->end($current);
        }
        $token = wp_generate_password(43, \false, \false);
        $verifier = self::verifier($token);
        $expiration = time() + self::lifetime($user_id);
        \TuurioId\WordPress\Database::transaction(function () use ($user_id, $verifier, $expiration, $record, $lookup_keys): void {
            [$sessions, $stored] = self::locked_sessions($user_id);
            $sessions[$verifier] = self::new_session_information($user_id, $expiration);
            self::store_sessions($user_id, $sessions, $stored);
            $this->insert_row($verifier, $user_id, $record, $lookup_keys);
        });
        wp_cache_delete($user_id, 'user_meta');
        wp_set_current_user($user_id);
        $this->set_cookie_or_end($user_id, $token, $verifier, $expiration);
        return $verifier;
    }
    /**
     * {@inheritDoc}
     */
    public function current(): ?HostSession
    {
        $user_id = get_current_user_id();
        $verifier = self::current_verifier();
        if (0 === $user_id || null === $verifier) {
            return null;
        }
        $session = self::fresh_sessions($user_id)[$verifier] ?? null;
        if (null === $session) {
            return null;
        }
        $record = self::record($verifier, $user_id);
        if (null === $record && !empty($session[self::MARKER])) {
            return null;
        }
        return new HostSession($verifier, self::account($user_id), $record);
    }
    /**
     * {@inheritDoc}
     *
     * @param string   $session_id  The session's current identifier.
     * @param string   $record      The core's new record.
     * @param string[] $lookup_keys The keys that replace the session's previous lookup keys.
     */
    public function renew(string $session_id, string $record, array $lookup_keys): string
    {
        return $this->move($session_id, function (string $old, string $verifier, int $user_id) use ($record, $lookup_keys): void {
            $this->delete_row($old);
            $this->insert_row($verifier, $user_id, $record, $lookup_keys);
        }, \true);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $session_id The session's current identifier.
     */
    public function rotate(string $session_id): string
    {
        return $this->move($session_id, function (string $old, string $verifier): void {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, inside the transaction of the rotation (ANF-WP-113).
            $moved = $wpdb->query($wpdb->prepare('UPDATE %i SET session_id = %s WHERE session_id = %s', \TuurioId\WordPress\Schema::table('sessions'), $verifier, $old));
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $keys = $wpdb->query($wpdb->prepare('UPDATE %i SET session_id = %s WHERE session_id = %s', \TuurioId\WordPress\Schema::table('session_keys'), $verifier, $old));
            if (\false === $moved || \false === $keys) {
                throw new \RuntimeException('The session record could not be moved');
            }
        }, \false);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $session_id The session's identifier.
     * @param string $record     The core's new record.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function updateRecord(string $session_id, string $record): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        if (\false === $wpdb->query($wpdb->prepare('UPDATE %i SET record = %s WHERE session_id = %s', \TuurioId\WordPress\Schema::table('sessions'), $record, $session_id))) {
            throw new \RuntimeException('The session record could not be stored');
        }
    }
    /**
     * {@inheritDoc}
     *
     * Deletes the session's key in WordPress and the plugin's row in one transaction (ANF-WP-302).
     * If it is the session of the current request, the login cookies are cleared as well.
     *
     * @param string $session_id The session's identifier.
     */
    public function end(string $session_id): void
    {
        $this->end_session($session_id, null);
    }
    /**
     * Ends a session, knowing the account the request is signed in with.
     *
     * @param string   $session_id   The session's identifier.
     * @param int|null $request_user The account WordPress signed the request in with, while it is
     *                               still being determined; null for the current account.
     */
    private function end_session(string $session_id, ?int $request_user): void
    {
        // Whether it is the request's own session is decided before the key is deleted: afterwards
        // WordPress no longer accepts the cookie the request carries.
        $is_current = self::current_verifier($request_user) === $session_id;
        $user_id = self::owner($session_id, $request_user);
        if (null !== $user_id) {
            self::$touched[$user_id] = \true;
            \TuurioId\WordPress\Database::transaction(function () use ($user_id, $session_id): void {
                [$sessions, $stored] = self::locked_sessions($user_id);
                if (isset($sessions[$session_id])) {
                    unset($sessions[$session_id]);
                    self::store_sessions($user_id, $sessions, $stored);
                }
                $this->delete_row($session_id);
            });
            wp_cache_delete($user_id, 'user_meta');
        } else {
            $this->delete_row($session_id);
            // The session may just be on its way back to this identifier: a renewal or rotation that is
            // taken back ({@see self::move_back()}). Deleting the rows has cancelled that way back if it
            // had not happened yet; if it has happened meanwhile, the session is found now and ends
            // under the lock (ANF-KERN-204).
            $user_id = self::owner($session_id, $request_user);
            if (null !== $user_id) {
                $this->end_session($session_id, $request_user);
                return;
            }
        }
        if (!$is_current) {
            return;
        }
        if (null === $request_user) {
            wp_clear_auth_cookie();
            unset($_COOKIE[LOGGED_IN_COOKIE]);
            wp_set_current_user(0);
            return;
        }
        // WordPress is still determining the account: clearing the cookies now would ask for the
        // current account and start that work again. The hook answers that no account is signed in; the cookies are
        // cleared as soon as WordPress has set that account, once, and only if the request still
        // carries the cookies of this session, so that a sign-in later in the request keeps its own.
        $turned_away = self::request_cookies();
        $clear = static function () use (&$clear, $turned_away): void {
            remove_action('set_current_user', $clear, \PHP_INT_MIN);
            if (self::request_cookies() === $turned_away) {
                wp_clear_auth_cookie();
                unset($_COOKIE[LOGGED_IN_COOKIE]);
            }
        };
        add_action('set_current_user', $clear, \PHP_INT_MIN);
    }
    /**
     * {@inheritDoc}
     *
     * @param string $lookup_key A key given to {@see self::start()}.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function findByLookupKey(string $lookup_key): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables, read without a cache (ANF-WP-113).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT k.session_id, s.user_id FROM %i k JOIN %i s ON s.session_id = k.session_id WHERE k.lookup_key = %s ORDER BY s.created_at, k.session_id', \TuurioId\WordPress\Schema::table('session_keys'), \TuurioId\WordPress\Schema::table('sessions'), $lookup_key));
        $found = array();
        $sessions = array();
        foreach ($rows as $row) {
            if (!is_string($row['session_id'] ?? null) || !is_numeric($row['user_id'] ?? null)) {
                continue;
            }
            $user_id = (int) $row['user_id'];
            $sessions[$user_id] = $sessions[$user_id] ?? self::fresh_sessions($user_id);
            if (isset($sessions[$user_id][$row['session_id']])) {
                $found[] = $row['session_id'];
            }
        }
        return $found;
    }
    /**
     * {@inheritDoc}
     *
     * A session through Tuurio is one with a row in the plugin's table; it is listed while WordPress
     * still holds its key, so a session that expired or that WordPress ended by itself is left out
     * (ANF-KERN-628, ANF-KERN-629).
     *
     * @return list<string> The identifiers, in the order the sessions began.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function coreSessions(): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT session_id, user_id FROM %i ORDER BY created_at, session_id', \TuurioId\WordPress\Schema::table('sessions')));
        $found = array();
        $sessions = array();
        foreach ($rows as $row) {
            if (!is_string($row['session_id'] ?? null) || !is_numeric($row['user_id'] ?? null)) {
                continue;
            }
            $user_id = (int) $row['user_id'];
            $sessions[$user_id] = $sessions[$user_id] ?? self::fresh_sessions($user_id);
            if (isset($sessions[$user_id][$row['session_id']])) {
                $found[] = $row['session_id'];
            }
        }
        return $found;
    }
    /**
     * Ends an account's sessions that began through Tuurio through WordPress's own functions, under a
     * lock of its stored sessions; inside a transaction (ANF-KERN-204, ANF-KERN-629, ANF-WP-301).
     *
     * The first way of {@see self::end_marked_sessions_checked()}. The account's rows of WordPress's
     * sessions are locked and read past every cache, so that a session another request stores meanwhile
     * waits for this write instead of being overwritten. Every session the plugin
     * marked with {@see self::MARKER} goes, the others stay. WordPress writes only under the condition that
     * the entry still holds the value read here, so that a session a hook of the same request stores
     * while the write runs is never overwritten; any such deviation leaves the entry as it is, for the
     * direct way. That way also takes an account with more than one row, because WordPress's write would
     * put the first row's sessions into every row, and an account left without sessions, because
     * WordPress deletes such an entry after its hooks ran, with what they stored.
     *
     * @param int $user_id The account.
     *
     * @throws \RuntimeException If the database reports an error; the transaction is rolled back.
     */
    private static function end_marked_through_wordpress(int $user_id): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The lock exists only in the database; the rows are read past every cache.
        $values = \TuurioId\WordPress\Database::column($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s FOR UPDATE', $wpdb->usermeta, $user_id, self::META_KEY));
        if (1 !== count($values)) {
            return;
        }
        $decoded = is_string($values[0]) ? maybe_unserialize($values[0]) : null;
        $marked = self::marked_in($values[0]);
        if (!is_array($decoded) || array() === $marked) {
            return;
        }
        $kept = array_diff_key($decoded, $marked);
        if (array() === $kept) {
            return;
        }
        update_user_meta($user_id, self::META_KEY, $kept, $decoded);
        \TuurioId\WordPress\Database::fail_on_error();
    }
    /**
     * Ends every session of WordPress that began through Tuurio and checks after writing that none is
     * left (ANF-KERN-628, ANF-KERN-629, ANF-KERN-142, ANF-KERN-204).
     *
     * The check at the end of switching the plugin off and of removing it, whatever the core reported
     * (check at the end instead of preventing on the way). The accounts with a marked
     * session are read past every cache. First their marked sessions are ended through WordPress's own
     * functions ({@see self::end_marked_through_wordpress()}). Then WordPress's sessions are read again
     * past every cache. If a marked session is still there — because the database failed, or because
     * another plugin answered the write of the user meta as done without writing — it is removed directly
     * in the database, row by row under a lock ({@see self::remove_marked_directly()}). Then the cache of
     * the user meta of every account concerned — every account found with a marked session, and every
     * account whose sessions the plugin wrote or ended in this request ({@see self::$touched}), as the
     * core does before this check — is cleared, filled again from the database and checked
     * ({@see self::forget_cached_sessions()}), also where WordPress's write seemed to work, because a
     * write past WordPress leaves the cache as it was, and the sessions are read once
     * more. Only sessions with {@see self::MARKER} go; every other session of WordPress stays. A failure
     * of one account or of the cache never stops the others; it makes the result unresolved instead.
     *
     * @return int|null The number of marked sessions left in the database; 0 only if none is left there
     *                  and the cache of every account concerned provably holds none either; null if the
     *                  extent is unknown: the sessions could not be read, or the database holds none but
     *                  the cache of an account could not be confirmed. Never throws.
     */
    public static function end_marked_sessions_checked(): ?int
    {
        try {
            $accounts = array_unique(array_column(self::marked_rows(), 'user_id'));
        } catch (\Throwable $failure) {
            unset($failure);
            return null;
        }
        foreach ($accounts as $user_id) {
            self::in_transaction(static fn() => self::end_marked_through_wordpress($user_id));
        }
        try {
            $left = array_unique(array_column(self::marked_rows(), 'user_id'));
        } catch (\Throwable $failure) {
            // The direct way then tries every account read at the start.
            unset($failure);
            $left = $accounts;
        }
        foreach ($left as $user_id) {
            self::in_transaction(static fn() => self::remove_marked_directly($user_id));
        }
        $cleared = \true;
        foreach (array_unique(array_merge($accounts, $left, array_keys(self::$touched))) as $user_id) {
            $cleared = self::forget_cached_sessions($user_id) && $cleared;
        }
        try {
            $count = array_sum(array_column(self::marked_rows(), 'marked'));
        } catch (\Throwable $failure) {
            unset($failure);
            return null;
        }
        // Sessions left in the database are a known number; the cache, filled again from the database,
        // then holds them as well. Only "nothing left" needs the cache's confirmation.
        return $count > 0 || $cleared ? $count : null;
    }
    /**
     * Runs one account's step of {@see self::end_marked_sessions_checked()} in a transaction and
     * contains its failure, so that the other accounts are still handled; the final check counts what
     * the step left.
     *
     * @param callable(): void $step The step.
     */
    private static function in_transaction(callable $step): void
    {
        try {
            \TuurioId\WordPress\Database::transaction($step);
        } catch (\Throwable $failure) {
            unset($failure);
        }
    }
    /**
     * Clears the cache of an account's user meta, fills it again from the database and checks that it
     * provably holds no marked session any more.
     *
     * A cache that answers neither the delete nor the read, for example a persistent cache that is down
     * for a moment, may still hold the marked session once it is back. So the result counts only if the
     * cache, filled again through WordPress's own function, positively holds the account's user meta
     * without a marked session. Another request may have filled the cache again in the meantime from the
     * database; that is fine as long as the cached sessions carry no marker. While WordPress does not add
     * to its cache (`wp_suspend_cache_addition()`, for example during an import), the cache holds nothing
     * and the result counts as unresolved, though nothing may be left: a false alarm in the log, accepted
     * as the price of never reporting success on a cache that was not seen.
     *
     * @param int $user_id The account.
     *
     * @return bool True if the cache holds the account's user meta without a marked session; false if it
     *              still holds one, holds nothing, or failed.
     */
    private static function forget_cached_sessions(int $user_id): bool
    {
        try {
            wp_cache_delete($user_id, 'user_meta');
            update_meta_cache('user', array($user_id));
            $cached = wp_cache_get($user_id, 'user_meta');
            if (!is_array($cached)) {
                return \false;
            }
            foreach ((array) ($cached[self::META_KEY] ?? array()) as $value) {
                if (array() !== self::marked_in($value)) {
                    return \false;
                }
            }
            return \true;
        } catch (\Throwable $failure) {
            unset($failure);
            return \false;
        }
    }
    /**
     * Reads every entry of WordPress's sessions that holds a marked session, past every cache.
     *
     * Every row counts, also a second row of the same account, so that no marked session can hide in
     * a row WordPress does not read first.
     *
     * @return list<array{user_id: int, marked: int}> The rows with marked sessions: the account and
     *                                                 the number of marked sessions in the row.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function marked_rows(): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The check after writing reads past every cache (ANF-KERN-142).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT user_id, meta_value FROM %i WHERE meta_key = %s AND meta_value LIKE %s', $wpdb->usermeta, self::META_KEY, '%' . $wpdb->esc_like(self::MARKER) . '%'));
        $found = array();
        foreach ($rows as $row) {
            if (!is_numeric($row['user_id'] ?? null)) {
                continue;
            }
            $marked = count(self::marked_in($row['meta_value'] ?? null));
            if ($marked > 0) {
                $found[] = array('user_id' => (int) $row['user_id'], 'marked' => $marked);
            }
        }
        return $found;
    }
    /**
     * Removes an account's marked sessions directly in the database, row by row; inside a transaction.
     *
     * Each row is locked and read before it is written, so that a session WordPress stores meanwhile is
     * kept. A row left without sessions is deleted, as WordPress deletes the entry of
     * an account without sessions. The write goes past the functions and filters of WordPress, because
     * their write is what left the session.
     *
     * @param int $user_id The account.
     *
     * @throws \RuntimeException If the database reports an error; the transaction is rolled back.
     */
    private static function remove_marked_directly(int $user_id): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The lock exists only in the database; the rows are read past every cache.
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT umeta_id, meta_value FROM %i WHERE user_id = %d AND meta_key = %s FOR UPDATE', $wpdb->usermeta, $user_id, self::META_KEY));
        foreach ($rows as $row) {
            if (!is_numeric($row['umeta_id'] ?? null)) {
                continue;
            }
            $decoded = is_string($row['meta_value'] ?? null) ? maybe_unserialize($row['meta_value']) : null;
            $marked = self::marked_in($row['meta_value'] ?? null);
            if (!is_array($decoded) || array() === $marked) {
                continue;
            }
            $kept = array_diff_key($decoded, $marked);
            if (array() === $kept) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Written inside the locking transaction; the cache is cleared after the commit.
                $written = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE umeta_id = %d', $wpdb->usermeta, (int) $row['umeta_id']));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
                $written = $wpdb->query($wpdb->prepare('UPDATE %i SET meta_value = %s WHERE umeta_id = %d', $wpdb->usermeta, maybe_serialize($kept), (int) $row['umeta_id']));
            }
            if (\false === $written) {
                throw new \RuntimeException('The marked sessions of the account could not be removed');
            }
        }
    }
    /**
     * Returns the marked sessions of a stored entry of WordPress's sessions.
     *
     * @param mixed $value The stored entry as the database or a cache holds it: serialized text, the
     *                     decoded list, or null.
     *
     * @return array<array-key, mixed> The marked sessions by identifier.
     */
    private static function marked_in(mixed $value): array
    {
        $decoded = is_string($value) ? maybe_unserialize($value) : $value;
        $marked = array();
        foreach (is_array($decoded) ? $decoded : array() as $verifier => $session) {
            if (is_array($session) && !empty($session[self::MARKER])) {
                $marked[$verifier] = $session;
            }
        }
        return $marked;
    }
    /**
     * Turns away a session begun through Tuurio whose row no longer exists; hooked into
     * `determine_current_user` with the last priority.
     *
     * Such a session was ended, but WordPress may still hold its key, for example because a write of
     * WordPress based on an older state of the account's sessions brought it back. Its key is
     * deleted, the cookies are cleared, and the request counts as not signed in. If
     * the sessions cannot be read, the request counts as not signed in as well, and nothing is ended:
     * a check that cannot be made refuses, and never stops the request.
     *
     * @param mixed $user_id The account WordPress determined, or false.
     *
     * @return mixed The same account, or false for a session that is turned away or cannot be checked.
     */
    public static function guard(mixed $user_id): mixed
    {
        if (!is_int($user_id) || $user_id <= 0) {
            return $user_id;
        }
        try {
            // WordPress is still determining the account: the one handed in is used, never asked for.
            $verifier = self::current_verifier($user_id);
            if (null === $verifier) {
                return $user_id;
            }
            $session = self::fresh_sessions($user_id)[$verifier] ?? null;
            if (null === $session || empty($session[self::MARKER]) || null !== self::record($verifier, $user_id)) {
                return $user_id;
            }
            (new self(new SystemClock()))->end_session($verifier, $user_id);
        } catch (\RuntimeException) {
            return \false;
        }
        return \false;
    }
    /**
     * Tells whether the core keeps a record of a session of an account: a session through the sign-in
     * service or the emergency access (ANF-WP-214, ANF-KERN-201).
     *
     * The one question every rule about "a session through the sign-in service" asks; read without a
     * cache and without asking for the current account.
     *
     * @param string $token   The session's token, as {@see self::request_token()} returns it.
     * @param int    $user_id The account the session must belong to.
     *
     * @return bool True if the plugin's table has a row for the session and the account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function is_core_session(string $token, int $user_id): bool
    {
        return '' !== $token && null !== self::record(self::verifier($token), $user_id);
    }
    /**
     * Returns what WordPress keeps about a session of an account, read fresh.
     *
     * @param string $token   The session's token.
     * @param int    $user_id The account.
     *
     * @return array<string, mixed>|null The session's information, or null if WordPress holds no valid
     *                                   session with that token for the account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function information(string $token, int $user_id): ?array
    {
        return '' === $token ? null : self::fresh_sessions($user_id)[self::verifier($token)] ?? null;
    }
    /**
     * Ends a session of the account WordPress is still determining for the request, with its key in
     * WordPress, and clears the request's login cookies once WordPress has set the account
     * (ANF-WP-214).
     *
     * For a session that must not sign the request in, whoever began it; the caller answers the hook
     * `determine_current_user` with false.
     *
     * @param string $token   The session's token.
     * @param int    $user_id The account WordPress determined.
     *
     * @throws \RuntimeException If the database reports an error; the session may still exist then.
     */
    public static function turn_away(string $token, int $user_id): void
    {
        if ('' !== $token) {
            (new self(new SystemClock()))->end_session(self::verifier($token), $user_id);
        }
    }
    /**
     * Removes the rows of sessions that WordPress no longer holds, for example expired ones; run by
     * the regular clean-up.
     *
     * The notes of renewals and rotations ({@see self::MOVING}) go as well; they are left only by a
     * request that stopped part-way. A step that waits for its cookies at that very moment loses its
     * way back and ends in the safe stop of {@see self::move()}.
     *
     * @return int The number of removed rows of sessions.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function purge_ended(): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT session_id, user_id FROM %i', \TuurioId\WordPress\Schema::table('sessions')));
        $removed = 0;
        $sessions = array();
        foreach ($rows as $row) {
            if (!is_string($row['session_id'] ?? null) || !is_numeric($row['user_id'] ?? null)) {
                continue;
            }
            $user_id = (int) $row['user_id'];
            $sessions[$user_id] = $sessions[$user_id] ?? self::fresh_sessions($user_id);
            if (!isset($sessions[$user_id][$row['session_id']])) {
                $this->delete_row($row['session_id']);
                ++$removed;
            }
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE lookup_key LIKE %s', \TuurioId\WordPress\Schema::table('session_keys'), $wpdb->esc_like(self::MOVING) . '%'))) {
            throw new \RuntimeException('The notes of renewals could not be removed');
        }
        return $removed;
    }
    /**
     * Moves a session to a new identifier in one transaction; the step of renewal and rotation.
     *
     * If it is the session of the current request, its cookies are set after the transaction. If that
     * fails, for example because a hook of another plugin on the login cookies throws, the session must
     * not end: a renewed sign-in that fails leaves the running website session (ANF-KERN-421,
     * ANF-KERN-502), and a check ends it only if Tuurio refuses (ANF-KERN-207). So the step is taken
     * back ({@see self::move_back()}) and the cookies of the request and of the answer are put back as
     * they were ({@see self::restore_cookies()}), before the failure goes on. Only if the step cannot be
     * taken back, because the replacement is no longer as this step stored it, the previous identifier
     * was ended meanwhile or the database fails, the replacement ends and the cookies are cleared, so
     * that no browser can use a session the core counts as not renewed (ANF-KERN-142: undo only the own
     * change).
     *
     * While the cookies are not set, a note under the previous identifier ({@see self::MOVING}) lets
     * every end of that identifier cancel the way back. If the failure comes after the replacement's
     * cookies were sent to the browser, because a hook flushed the answer before it threw, the browser
     * holds those cookies and nothing can take them back: then the replacement stays, as the session
     * the browser can use, and only the failure goes on.
     *
     * @param string                              $session_id The session's current identifier.
     * @param callable(string, string, int): void $rows       Changes the plugin's rows inside the
     *                                                        transaction: old identifier, new
     *                                                        identifier, account.
     * @param bool                                $mark       True to mark the session as begun
     *                                                        through Tuurio.
     *
     * @return string The new identifier.
     *
     * @throws \RuntimeException If the session no longer exists or cannot be moved; then nothing
     *                           changed.
     * @throws \Throwable        What setting the cookies threw, after the step was taken back or the
     *                           replacement ended.
     */
    private function move(string $session_id, callable $rows, bool $mark): string
    {
        $is_current = self::current_verifier() === $session_id;
        $user_id = self::owner($session_id);
        if (null === $user_id) {
            throw new \RuntimeException('The session no longer exists');
        }
        $token = wp_generate_password(43, \false, \false);
        $verifier = self::verifier($token);
        $moved = \TuurioId\WordPress\Database::transaction(function () use ($session_id, $user_id, $verifier, $rows, $mark, $is_current): array {
            [$sessions, $stored] = self::locked_sessions($user_id);
            $previous = $sessions[$session_id] ?? null;
            if (null === $previous) {
                throw new \RuntimeException('The session no longer exists');
            }
            $row = self::locked_row($session_id, $user_id);
            if (!empty($previous[self::MARKER]) && null === $row) {
                throw new \RuntimeException('The session has ended');
            }
            $session = $previous;
            if ($mark) {
                $session[self::MARKER] = \true;
            }
            unset($sessions[$session_id]);
            $sessions[$verifier] = $session;
            self::store_sessions($user_id, $sessions, $stored);
            $rows($session_id, $verifier, $user_id);
            if ($is_current) {
                $this->note_moving($session_id, $verifier);
            }
            return array('previous' => $previous, 'previous_row' => $row, 'session' => $session, 'row' => self::locked_row($verifier, $user_id));
        });
        wp_cache_delete($user_id, 'user_meta');
        if ($is_current) {
            $expiration = is_numeric($moved['session']['expiration'] ?? null) ? (int) $moved['session']['expiration'] : time();
            $cookies = self::cookies_now();
            try {
                self::set_cookie($user_id, $token, $expiration);
            } catch (\Throwable $failure) {
                if (headers_sent() && array() !== self::new_login_cookies($cookies['answer'])) {
                    // The browser has the replacement's cookies already: the replacement stays.
                    $this->forget_moving($verifier);
                    throw $failure;
                }
                if ($this->move_back($session_id, $verifier, $user_id, $moved)) {
                    self::restore_cookies($cookies);
                } else {
                    $this->end_without_cookies($verifier);
                    $this->forget_moving($verifier);
                }
                throw $failure;
            }
            $this->forget_moving($verifier);
        }
        return $verifier;
    }
    /**
     * Takes back a renewal or rotation whose cookies could not be set; the session continues under its
     * previous identifier (ANF-KERN-421, ANF-KERN-502, ANF-KERN-142).
     *
     * Only this step's own change is undone, in one transaction under the lock of the account's
     * sessions, and only while the state is exactly the one the step left: the replacement is still
     * stored as the step stored it, with the row and lookup keys the step gave it, the previous
     * identifier is still free, and the step's note under the previous identifier still exists
     * ({@see self::MOVING}): whoever ended the previous identifier since the step, for example a
     * sign-out or a logout message from Tuurio that had read it before, deleted the note, and an ended
     * identifier is never brought back. Then the session of WordPress, the plugin's row with its record and
     * the time it was created, and the lookup keys return to the previous identifier, and every other
     * session of the account stays as it is. A replacement that another request ended or changed
     * meanwhile is never brought back under the old identifier (ANF-KERN-204): then
     * nothing is written and the caller ends what is left.
     *
     * @param string               $session_id The previous identifier.
     * @param string               $verifier   The replacement's identifier.
     * @param int                  $user_id    The account.
     * @param array<string, mixed> $moved      What the step read and stored: the session of WordPress
     *                                         before (`previous`) and after (`session`), and the
     *                                         plugin's row before (`previous_row`) and after (`row`),
     *                                         each as {@see self::locked_row()} reads it.
     *
     * @phpstan-param array{previous: array<string, mixed>, previous_row: array{record: string, created_at: int, keys: list<string>}|null, session: array<string, mixed>, row: array{record: string, created_at: int, keys: list<string>}|null} $moved
     *
     * @return bool True if the session continues under its previous identifier; false if nothing was
     *              taken back. Never throws.
     */
    private function move_back(string $session_id, string $verifier, int $user_id, array $moved): bool
    {
        try {
            $restored = \TuurioId\WordPress\Database::transaction(function () use ($session_id, $verifier, $user_id, $moved): bool {
                [$sessions, $stored] = self::locked_sessions($user_id);
                if (isset($sessions[$session_id]) || ($sessions[$verifier] ?? null) !== $moved['session'] || self::locked_row($verifier, $user_id) !== $moved['row'] || !self::moving($session_id, $verifier)) {
                    return \false;
                }
                unset($sessions[$verifier]);
                $sessions[$session_id] = $moved['previous'];
                self::store_sessions($user_id, $sessions, $stored);
                $this->delete_row($verifier);
                $this->delete_row($session_id);
                if (null !== $moved['previous_row']) {
                    $this->insert_row($session_id, $user_id, $moved['previous_row']['record'], $moved['previous_row']['keys'], $moved['previous_row']['created_at']);
                }
                return \true;
            });
            wp_cache_delete($user_id, 'user_meta');
            return $restored;
        } catch (\Throwable $failure) {
            unset($failure);
            return \false;
        }
    }
    /**
     * Notes under the previous identifier that a renewal or rotation waits for its cookies; inside the
     * transaction of the step ({@see self::MOVING}).
     *
     * @param string $session_id The previous identifier.
     * @param string $verifier   The replacement's identifier.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private function note_moving(string $session_id, string $verifier): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, inside the caller's transaction (ANF-WP-113).
        if (1 !== $wpdb->query($wpdb->prepare('INSERT INTO %i (lookup_key, session_id) VALUES (%s, %s)', \TuurioId\WordPress\Schema::table('session_keys'), self::MOVING . $verifier, $session_id))) {
            throw new \RuntimeException('The renewal of the session could not be noted');
        }
    }
    /**
     * Tells whether the note of a renewal or rotation still exists, and locks it; only inside a
     * transaction.
     *
     * @param string $session_id The previous identifier.
     * @param string $verifier   The replacement's identifier.
     *
     * @return bool False if the previous identifier was ended since the step.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function moving(string $session_id, string $verifier): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the row lock holds until the transaction ends (ANF-WP-113).
        return null !== \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT session_id FROM %i WHERE lookup_key = %s AND session_id = %s FOR UPDATE', \TuurioId\WordPress\Schema::table('session_keys'), self::MOVING . $verifier, $session_id));
    }
    /**
     * Removes the note of a renewal or rotation that is settled.
     *
     * A note that cannot be removed changes no result: it allows nothing by itself, and the regular
     * clean-up removes it ({@see self::purge_ended()}). Never throws.
     *
     * @param string $verifier The replacement's identifier.
     */
    private function forget_moving(string $verifier): void
    {
        global $wpdb;
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
            $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE lookup_key = %s', \TuurioId\WordPress\Schema::table('session_keys'), self::MOVING . $verifier));
        } catch (\Throwable $failure) {
            unset($failure);
        }
    }
    /**
     * Reads the plugin's row of a session with its lookup keys and locks the row; only inside a
     * transaction.
     *
     * What {@see self::move()} keeps of a session before it moves it, and what {@see self::move_back()}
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
    private static function locked_row(string $verifier, int $user_id): ?array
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
     * Stores the plugin's row of a session and its lookup keys.
     *
     * @param string   $verifier    The session's identifier.
     * @param int      $user_id     The account.
     * @param string   $record      The core's record.
     * @param string[] $lookup_keys The lookup keys.
     * @param int|null $created_at  The time the row was created, for a row that is put back
     *                              ({@see self::move_back()}); null for now.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private function insert_row(string $verifier, int $user_id, string $record, array $lookup_keys, ?int $created_at = null): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, inside the caller's transaction (ANF-WP-113).
        $stored = $wpdb->query($wpdb->prepare('INSERT INTO %i (session_id, user_id, record, created_at) VALUES (%s, %d, %s, %d)', \TuurioId\WordPress\Schema::table('sessions'), $verifier, $user_id, $record, $created_at ?? $this->clock->now()));
        if (1 !== $stored) {
            throw new \RuntimeException('The session record could not be stored');
        }
        foreach (array_unique($lookup_keys) as $lookup_key) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            if (1 !== $wpdb->query($wpdb->prepare('INSERT INTO %i (lookup_key, session_id) VALUES (%s, %s)', \TuurioId\WordPress\Schema::table('session_keys'), $lookup_key, $verifier))) {
                throw new \RuntimeException('The session lookup key could not be stored');
            }
        }
    }
    /**
     * Deletes the plugin's row of a session and its lookup keys.
     *
     * @param string $verifier The session's identifier.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private function delete_row(string $verifier): void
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
    private static function record(string $verifier, int $user_id, bool $lock = \false): ?string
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
     * only end sessions, never let an ended session through {@see self::guard()}.
     *
     * @param int $user_id The account.
     *
     * @return array{0: array<string, array<string, mixed>>, 1: bool} The valid sessions by
     *               identifier, and whether the entry exists.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function locked_sessions(int $user_id): array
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
    private static function fresh_sessions(int $user_id): array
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
    private static function store_sessions(int $user_id, array $sessions, bool $stored): void
    {
        global $wpdb;
        self::$touched[$user_id] = \true;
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
    private static function new_session_information(int $user_id, int $expiration): array
    {
        /** This filter is documented in wp-includes/class-wp-session-tokens.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The hook of WordPress itself, applied as WP_Session_Tokens::create() applies it (ANF-WP-301).
        $session = apply_filters('attach_session_information', array(), $user_id);
        $session = is_array($session) ? $session : array();
        $session['expiration'] = $expiration;
        $session[self::MARKER] = \true;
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
     * Sets the login cookies of a session just begun, or ends that session if they cannot be set.
     *
     * @param int    $user_id    The account.
     * @param string $token      The session's token.
     * @param string $verifier   The session's identifier.
     * @param int    $expiration When the cookies expire.
     *
     * @throws \Throwable What setting the cookies threw, after the session ended.
     */
    private function set_cookie_or_end(int $user_id, string $token, string $verifier, int $expiration): void
    {
        try {
            self::set_cookie($user_id, $token, $expiration);
        } catch (\Throwable $failure) {
            $this->end_without_cookies($verifier);
            throw $failure;
        }
    }
    /**
     * Ends a session just stored whose login cookies could not be set, and clears the cookies.
     *
     * The session is ended by its own identifier, not by the cookie of the request, which may not be
     * set yet when a hook of another plugin throws part-way. Then the cookies are
     * cleared and the request counts as not signed in. Never throws what ending or clearing throws.
     *
     * @param string $verifier The session's identifier.
     */
    private function end_without_cookies(string $verifier): void
    {
        try {
            $this->end($verifier);
        } catch (\Throwable) {
            // The row and the session are tried; what is left has no cookie of this request.
            unset($_COOKIE[LOGGED_IN_COOKIE]);
        }
        try {
            wp_clear_auth_cookie();
        } catch (\Throwable) {
            // A hook of another plugin on clearing the cookies failed; the session has ended.
            unset($_COOKIE[LOGGED_IN_COOKIE]);
        }
        unset($_COOKIE[LOGGED_IN_COOKIE]);
        wp_set_current_user(0);
    }
    /**
     * Returns the login cookies as they are now: those the request carries and those the answer sets.
     *
     * @return array{request: array<string, mixed>, answer: list<string>} The request's login cookies by
     *               name, as stored, and every header line the answer holds so far.
     */
    private static function cookies_now(): array
    {
        return array('request' => array_intersect_key($_COOKIE, array_flip(self::login_cookie_names())), 'answer' => headers_list());
    }
    /**
     * Puts the login cookies back as {@see self::cookies_now()} read them, after a renewal or rotation
     * was taken back ({@see self::move_back()}).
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
    private static function restore_cookies(array $cookies): void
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
    private static function new_login_cookies(array $before): array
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
    private static function set_cookie(int $user_id, string $token, int $expiration): void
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
    private static function lifetime(int $user_id): int
    {
        /** This filter is documented in wp-includes/pluggable.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The hook of WordPress itself, applied as wp_set_auth_cookie() applies it, so the session lasts as long as its cookie.
        $seconds = apply_filters('auth_cookie_expiration', 2 * DAY_IN_SECONDS, $user_id, \false);
        return is_numeric($seconds) && (int) $seconds > 0 ? (int) $seconds : 1;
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
    private static function current_verifier(?int $user_id = null): ?string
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
     * Returns the login cookies the request carries, as they are now.
     *
     * @return array<string, string> The cookies by name; an empty string for one the request lacks.
     */
    private static function request_cookies(): array
    {
        $cookies = array();
        foreach (self::login_cookie_names() as $name) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared with itself.
            $value = isset($_COOKIE[$name]) ? wp_unslash($_COOKIE[$name]) : '';
            $cookies[$name] = is_string($value) ? $value : '';
        }
        return $cookies;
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
    private static function owner(string $session_id, ?int $request_user = null): ?int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $user_id = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT user_id FROM %i WHERE session_id = %s', \TuurioId\WordPress\Schema::table('sessions'), $session_id));
        if (is_numeric($user_id)) {
            return (int) $user_id;
        }
        if (self::current_verifier($request_user) === $session_id) {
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
     * Returns the account ID of a website account of this binding.
     *
     * @param AccountRef $account The account.
     *
     * @return int The account ID.
     *
     * @throws \RuntimeException If the account is not one of this website's accounts.
     */
    private static function user_id(AccountRef $account): int
    {
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $account->pool || 1 !== preg_match('/^[1-9][0-9]*$/D', $account->id) || \false === get_userdata((int) $account->id)) {
            throw new \RuntimeException('The account does not exist on this website');
        }
        return (int) $account->id;
    }
    /**
     * Returns the core's reference to a website account.
     *
     * @param int $user_id The account ID.
     *
     * @return AccountRef The reference.
     */
    private static function account(int $user_id): AccountRef
    {
        return new AccountRef((string) $user_id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
    }
    /**
     * Returns the key under which WordPress stores a session token.
     *
     * @param string $token The session token.
     *
     * @return string The SHA-256 hash in hexadecimal, as WordPress computes it.
     */
    private static function verifier(string $token): string
    {
        return hash('sha256', $token);
    }
}

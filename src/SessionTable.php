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
        $current = \TuurioId\WordPress\RequestSession::current_verifier();
        if (null !== $current) {
            $this->end($current);
        }
        $token = wp_generate_password(43, \false, \false);
        $verifier = \TuurioId\WordPress\RequestSession::verifier($token);
        $expiration = time() + \TuurioId\WordPress\SessionCookies::lifetime($user_id);
        \TuurioId\WordPress\Database::transaction(function () use ($user_id, $verifier, $expiration, $record, $lookup_keys): void {
            [$sessions, $stored] = \TuurioId\WordPress\SessionStore::locked_sessions($user_id);
            $sessions[$verifier] = \TuurioId\WordPress\SessionStore::new_session_information($user_id, $expiration);
            \TuurioId\WordPress\SessionStore::store_sessions($user_id, $sessions, $stored);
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
        $verifier = \TuurioId\WordPress\RequestSession::current_verifier();
        if (0 === $user_id || null === $verifier) {
            return null;
        }
        $session = \TuurioId\WordPress\SessionStore::fresh_sessions($user_id)[$verifier] ?? null;
        if (null === $session) {
            return null;
        }
        $record = \TuurioId\WordPress\SessionStore::record($verifier, $user_id);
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
            \TuurioId\WordPress\SessionStore::delete_row($old);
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
        $is_current = \TuurioId\WordPress\RequestSession::current_verifier($request_user) === $session_id;
        $user_id = \TuurioId\WordPress\SessionStore::owner($session_id, $request_user);
        if (null !== $user_id) {
            \TuurioId\WordPress\SessionStore::touch($user_id);
            \TuurioId\WordPress\Database::transaction(function () use ($user_id, $session_id): void {
                [$sessions, $stored] = \TuurioId\WordPress\SessionStore::locked_sessions($user_id);
                if (isset($sessions[$session_id])) {
                    unset($sessions[$session_id]);
                    \TuurioId\WordPress\SessionStore::store_sessions($user_id, $sessions, $stored);
                }
                \TuurioId\WordPress\SessionStore::delete_row($session_id);
            });
            wp_cache_delete($user_id, 'user_meta');
        } else {
            \TuurioId\WordPress\SessionStore::delete_row($session_id);
            // The session may just be on its way back to this identifier: a renewal or rotation that is
            // taken back ({@see self::move_back()}). Deleting the rows has cancelled that way back if it
            // had not happened yet; if it has happened meanwhile, the session is found now and ends
            // under the lock (ANF-KERN-204).
            $user_id = \TuurioId\WordPress\SessionStore::owner($session_id, $request_user);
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
        $turned_away = \TuurioId\WordPress\SessionCookies::request_cookies();
        $clear = static function () use (&$clear, $turned_away): void {
            remove_action('set_current_user', $clear, \PHP_INT_MIN);
            if (\TuurioId\WordPress\SessionCookies::request_cookies() === $turned_away) {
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
            $sessions[$user_id] = $sessions[$user_id] ?? \TuurioId\WordPress\SessionStore::fresh_sessions($user_id);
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
            $sessions[$user_id] = $sessions[$user_id] ?? \TuurioId\WordPress\SessionStore::fresh_sessions($user_id);
            if (isset($sessions[$user_id][$row['session_id']])) {
                $found[] = $row['session_id'];
            }
        }
        return $found;
    }
    /**
     * Ends every session of WordPress that began through Tuurio and checks after writing that none is
     * left (ANF-KERN-628, ANF-KERN-629, ANF-KERN-142, ANF-KERN-204).
     *
     * See {@see MarkedSessions::end_marked_sessions_checked()}.
     *
     * @return int|null The number of marked sessions left in the database; 0 only if none is left there
     *                  and the cache of every account concerned provably holds none either; null if the
     *                  extent is unknown. Never throws.
     */
    public static function end_marked_sessions_checked(): ?int
    {
        return \TuurioId\WordPress\MarkedSessions::end_marked_sessions_checked();
    }
    /**
     * Returns the session token of the cookie WordPress signed the current request in with.
     *
     * The one definition every session operation of the plugin uses; see
     * {@see RequestSession::request_token()} (ANF-KERN-206, ANF-KERN-207, ANF-WP-301, ANF-WP-303).
     *
     * @param int|null $user_id The account WordPress signed the request in with, as a hook on
     *                          `determine_current_user` is handed it; null for the account WordPress
     *                          has already set as the current one.
     *
     * @return string The token, or an empty string if the request has no session of that account.
     */
    public static function request_token(?int $user_id = null): string
    {
        return \TuurioId\WordPress\RequestSession::request_token($user_id);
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
            $verifier = \TuurioId\WordPress\RequestSession::current_verifier($user_id);
            if (null === $verifier) {
                return $user_id;
            }
            $session = \TuurioId\WordPress\SessionStore::fresh_sessions($user_id)[$verifier] ?? null;
            if (null === $session || empty($session[self::MARKER]) || null !== \TuurioId\WordPress\SessionStore::record($verifier, $user_id)) {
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
     * @param string $token   The session's token, as {@see RequestSession::request_token()} returns it.
     * @param int    $user_id The account the session must belong to.
     *
     * @return bool True if the plugin's table has a row for the session and the account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function is_core_session(string $token, int $user_id): bool
    {
        return '' !== $token && null !== \TuurioId\WordPress\SessionStore::record(\TuurioId\WordPress\RequestSession::verifier($token), $user_id);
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
        return '' === $token ? null : \TuurioId\WordPress\SessionStore::fresh_sessions($user_id)[\TuurioId\WordPress\RequestSession::verifier($token)] ?? null;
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
            (new self(new SystemClock()))->end_session(\TuurioId\WordPress\RequestSession::verifier($token), $user_id);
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
            $sessions[$user_id] = $sessions[$user_id] ?? \TuurioId\WordPress\SessionStore::fresh_sessions($user_id);
            if (!isset($sessions[$user_id][$row['session_id']])) {
                \TuurioId\WordPress\SessionStore::delete_row($row['session_id']);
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
     * they were ({@see SessionCookies::restore_cookies()}), before the failure goes on. Only if the step cannot be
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
        $is_current = \TuurioId\WordPress\RequestSession::current_verifier() === $session_id;
        $user_id = \TuurioId\WordPress\SessionStore::owner($session_id);
        if (null === $user_id) {
            throw new \RuntimeException('The session no longer exists');
        }
        $token = wp_generate_password(43, \false, \false);
        $verifier = \TuurioId\WordPress\RequestSession::verifier($token);
        $moved = \TuurioId\WordPress\Database::transaction(function () use ($session_id, $user_id, $verifier, $rows, $mark, $is_current): array {
            [$sessions, $stored] = \TuurioId\WordPress\SessionStore::locked_sessions($user_id);
            $previous = $sessions[$session_id] ?? null;
            if (null === $previous) {
                throw new \RuntimeException('The session no longer exists');
            }
            $row = \TuurioId\WordPress\SessionStore::locked_row($session_id, $user_id);
            if (!empty($previous[self::MARKER]) && null === $row) {
                throw new \RuntimeException('The session has ended');
            }
            $session = $previous;
            if ($mark) {
                $session[self::MARKER] = \true;
            }
            unset($sessions[$session_id]);
            $sessions[$verifier] = $session;
            \TuurioId\WordPress\SessionStore::store_sessions($user_id, $sessions, $stored);
            $rows($session_id, $verifier, $user_id);
            if ($is_current) {
                $this->note_moving($session_id, $verifier);
            }
            return array('previous' => $previous, 'previous_row' => $row, 'session' => $session, 'row' => \TuurioId\WordPress\SessionStore::locked_row($verifier, $user_id));
        });
        wp_cache_delete($user_id, 'user_meta');
        if ($is_current) {
            $expiration = is_numeric($moved['session']['expiration'] ?? null) ? (int) $moved['session']['expiration'] : time();
            $cookies = \TuurioId\WordPress\SessionCookies::cookies_now();
            try {
                \TuurioId\WordPress\SessionCookies::set_cookie($user_id, $token, $expiration);
            } catch (\Throwable $failure) {
                if (headers_sent() && array() !== \TuurioId\WordPress\SessionCookies::new_login_cookies($cookies['answer'])) {
                    // The browser has the replacement's cookies already: the replacement stays.
                    $this->forget_moving($verifier);
                    throw $failure;
                }
                if ($this->move_back($session_id, $verifier, $user_id, $moved)) {
                    \TuurioId\WordPress\SessionCookies::restore_cookies($cookies);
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
     *                                         each as {@see SessionStore::locked_row()} reads it.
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
                [$sessions, $stored] = \TuurioId\WordPress\SessionStore::locked_sessions($user_id);
                if (isset($sessions[$session_id]) || ($sessions[$verifier] ?? null) !== $moved['session'] || \TuurioId\WordPress\SessionStore::locked_row($verifier, $user_id) !== $moved['row'] || !self::moving($session_id, $verifier)) {
                    return \false;
                }
                unset($sessions[$verifier]);
                $sessions[$session_id] = $moved['previous'];
                \TuurioId\WordPress\SessionStore::store_sessions($user_id, $sessions, $stored);
                \TuurioId\WordPress\SessionStore::delete_row($verifier);
                \TuurioId\WordPress\SessionStore::delete_row($session_id);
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
            \TuurioId\WordPress\SessionCookies::set_cookie($user_id, $token, $expiration);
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
}

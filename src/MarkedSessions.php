<?php

/**
 * The end of every session of WordPress that began through Tuurio, checked after writing.
 *
 * Use cases UC-05 and UC-14. Requirements ANF-KERN-628 and ANF-KERN-629 (switching the plugin off or
 * removing it ends every session through Tuurio), ANF-KERN-142 (check the result after writing) and
 * ANF-KERN-204. Part of the website sessions of {@see SessionTable}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Ends the marked sessions of every account and checks the database and the cache afterwards; only
 * sessions with {@see SessionTable::MARKER} go.
 */
final class MarkedSessions
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Ends an account's sessions that began through Tuurio through WordPress's own functions, under a
     * lock of its stored sessions; inside a transaction (ANF-KERN-204, ANF-KERN-629, ANF-WP-301).
     *
     * The first way of {@see self::end_marked_sessions_checked()}. The account's rows of WordPress's
     * sessions are locked and read past every cache, so that a session another request stores meanwhile
     * waits for this write instead of being overwritten. Every session the plugin
     * marked with {@see SessionTable::MARKER} goes, the others stay. WordPress writes only under the condition that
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
        $values = \TuurioId\WordPress\Database::column($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s FOR UPDATE', $wpdb->usermeta, $user_id, \TuurioId\WordPress\SessionStore::META_KEY));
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
        update_user_meta($user_id, \TuurioId\WordPress\SessionStore::META_KEY, $kept, $decoded);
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
     * account whose sessions the plugin wrote or ended in this request ({@see SessionStore::$touched}), as the
     * core does before this check — is cleared, filled again from the database and checked
     * ({@see self::forget_cached_sessions()}), also where WordPress's write seemed to work, because a
     * write past WordPress leaves the cache as it was, and the sessions are read once
     * more. Only sessions with {@see SessionTable::MARKER} go; every other session of WordPress stays. A failure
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
        foreach (array_unique(array_merge($accounts, $left, \TuurioId\WordPress\SessionStore::touched())) as $user_id) {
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
            foreach ((array) ($cached[\TuurioId\WordPress\SessionStore::META_KEY] ?? array()) as $value) {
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
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT user_id, meta_value FROM %i WHERE meta_key = %s AND meta_value LIKE %s', $wpdb->usermeta, \TuurioId\WordPress\SessionStore::META_KEY, '%' . $wpdb->esc_like(\TuurioId\WordPress\SessionTable::MARKER) . '%'));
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
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT umeta_id, meta_value FROM %i WHERE user_id = %d AND meta_key = %s FOR UPDATE', $wpdb->usermeta, $user_id, \TuurioId\WordPress\SessionStore::META_KEY));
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
            if (is_array($session) && !empty($session[\TuurioId\WordPress\SessionTable::MARKER])) {
                $marked[$verifier] = $session;
            }
        }
        return $marked;
    }
}

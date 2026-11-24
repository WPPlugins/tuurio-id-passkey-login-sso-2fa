<?php

/**
 * Locking website accounts: the spam mark of a network and the plugin's own lock on a single site.
 *
 * Use cases UC-04, UC-05 and UC-21. Requirements ANF-WP-306 (in a network the mark "spam" is the lock
 * the binding reports and uses), ANF-WP-307 (on a single site the plugin's own lock: refused at
 * `authenticate`, no "forgot password", sessions end; only while the plugin is active),
 * ANF-KERN-132, ANF-KERN-628 and ANF-KERN-630.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
/**
 * Sets and lifts the lock of an account and answers whether the plugin's own lock is set.
 *
 * Only the spam mark of a network keeps working when the plugin is switched off: WordPress itself
 * refuses the sign-in of such an account (`wp_authenticate_spam_check`). So {@see self::hostHasLock()}
 * is true only in a network, and {@see self::lock()} and {@see self::unlock()} refuse on a single site
 * (ANF-KERN-628, exception for single sites). The plugin's own lock of a single site lies in the user
 * meta {@see self::META_KEY}; {@see self::set_own_lock()} sets it, {@see self::refuse_sign_in()} and
 * {@see self::refuse_password_reset()} make it work while the plugin is active. Either lock shows in
 * {@see Accounts::status()}. Locking ends the account's sessions of WordPress, so a locked account is
 * signed out at once (ANF-KERN-132).
 */
final class AccountLock implements AccountLocks
{
    /**
     * User meta of the plugin's own lock of a single site (ANF-WP-307); `1` while locked.
     */
    public const META_KEY = 'tuurio_id_locked';
    /**
     * {@inheritDoc}
     *
     * @return bool True in a network, whose spam mark WordPress enforces without the plugin; false on a
     *              single site, whose lock is the plugin's own (ANF-WP-306, ANF-WP-307).
     */
    public function hostHasLock(): bool
    {
        return is_multisite();
    }
    /**
     * {@inheritDoc}
     *
     * Marks the account as spam with `wp_update_user()`, which fires `make_spam_user`, and ends its
     * sessions.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the installation is a single site, the account does not exist or
     *                           WordPress refuses the change.
     */
    public function lock(AccountRef $account): void
    {
        $user = $this->network_user($account);
        if (self::stored_spam($user->ID)) {
            return;
        }
        self::set_spam($user, \true);
        self::end_sessions($user);
    }
    /**
     * {@inheritDoc}
     *
     * Lifts the spam mark with `wp_update_user()`, which fires `make_ham_user`.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the installation is a single site, the account does not exist or
     *                           WordPress refuses the change.
     */
    public function unlock(AccountRef $account): void
    {
        $user = $this->network_user($account);
        if (self::stored_spam($user->ID)) {
            self::set_spam($user, \false);
        }
    }
    /**
     * Tells whether the plugin's own lock of an account is set (ANF-WP-307).
     *
     * Read as the database stores it now ({@see self::stored_own_lock()}). A state that cannot be read
     * counts as locked, so a failing database never opens a locked account, and is logged
     * ({@see self::unreadable_counts_as_locked()}).
     *
     * @param \WP_User $user The account.
     *
     * @return bool True if it is set, and if it cannot be read.
     */
    public static function has_own_lock(\WP_User $user): bool
    {
        try {
            return self::stored_own_lock($user->ID);
        } catch (\RuntimeException) {
            return self::unreadable_counts_as_locked();
        }
    }
    /**
     * Counts a lock state that cannot be read as locked and logs that it could not be read
     * (ANF-WP-307).
     *
     * The entry has a fixed name and names only the account pool, so that administrators can tell a
     * storage failure from a lock without the log holding anything of the account. The log is a
     * record: if it fails as well, the account still counts as locked.
     *
     * @return bool Always true.
     */
    public static function unreadable_counts_as_locked(): bool
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->log('error', 'tuurio-id.wp-guard.lock-read-failed', array('pool' => \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        } catch (\Throwable) {
            // The log is a record; the decision does not depend on it.
            return \true;
        }
        return \true;
    }
    /**
     * Reads the plugin's own lock of an account as the database stores it now (ANF-WP-307,
     * ANF-KERN-132).
     *
     * Read past the caches and filters of WordPress, as `get_user_meta()` would find the first value:
     * a lock set or lifted earlier in the same request, by the plugin or by another plugin, counts at
     * once, and a lock that a filter only reported as stored does not.
     *
     * @param int $user_id The account.
     *
     * @return bool True if it is set.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function stored_own_lock(int $user_id): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The stored state itself, past caches and filters.
        $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT meta_value FROM %i WHERE user_id = %d AND meta_key = %s ORDER BY umeta_id ASC LIMIT 1', $wpdb->usermeta, $user_id, self::META_KEY));
        return '1' === $value;
    }
    /**
     * Reads the spam mark of an account in a network as the database stores it now (ANF-WP-306,
     * ANF-KERN-132).
     *
     * Read past the cache of WordPress and the account object a hook was given, so a mark set or lifted
     * earlier in the same request counts at once. WordPress compares the mark
     * the same way (`is_user_spammy()`).
     *
     * @param int $user_id The account.
     *
     * @return bool True if it is marked.
     *
     * @throws \RuntimeException If the database reports an error or the account does not exist.
     */
    public static function stored_spam(int $user_id): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The stored state itself, past caches.
        $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT spam FROM %i WHERE ID = %d', $wpdb->users, $user_id));
        if (null === $value) {
            throw new \RuntimeException('The account does not exist');
        }
        return '1' === (string) $value;
    }
    /**
     * Sets or lifts the plugin's own lock of an account (ANF-WP-307); setting it ends the account's
     * sessions.
     *
     * Used on a single site by the administrators' action in the user list and by the disabling of an
     * account the core created ({@see NewAccounts::disableAccount()}).
     *
     * The result counts, not the answer of WordPress (ANF-KERN-142): after the whole operation the
     * stored lock is read again ({@see self::stored_own_lock()}), so a filter that answers "stored"
     * without storing, or a hook that undoes the change on the way, makes it fail instead of reporting
     * a lock that does not hold. Nothing else was changed then that would need undoing: ending the
     * sessions of an account that was to be locked is safe either way.
     *
     * @param \WP_User $user   The account.
     * @param bool     $locked True to lock, false to unlock.
     *
     * @throws \RuntimeException If WordPress does not store the change, the stored lock differs from
     *                           the one requested afterwards, or the database cannot be read.
     */
    public static function set_own_lock(\WP_User $user, bool $locked): void
    {
        if (self::stored_own_lock($user->ID) !== $locked) {
            $stored = $locked ? update_user_meta($user->ID, self::META_KEY, '1') : delete_user_meta($user->ID, self::META_KEY);
            if (\false === $stored) {
                throw new \RuntimeException('The lock of the account could not be stored');
            }
        }
        if ($locked) {
            self::end_sessions($user);
        }
        if (self::stored_own_lock($user->ID) !== $locked) {
            throw new \RuntimeException('The lock of the account is not stored as requested');
        }
    }
    /**
     * Refuses the sign-in of an account with the plugin's own lock; hooked into `authenticate` after
     * the password check of WordPress (ANF-WP-307).
     *
     * Only an account that has passed every earlier check is refused, so the refusal tells nobody
     * without the password that the account is locked.
     *
     * @param mixed $user The result of the earlier checks.
     *
     * @return mixed The result as it came in; an error for a locked account.
     */
    public static function refuse_sign_in(mixed $user): mixed
    {
        if ($user instanceof \WP_User && self::has_own_lock($user)) {
            return self::lock_error();
        }
        return $user;
    }
    /**
     * Returns the refusal of a locked account's sign-in (ANF-WP-307, ANF-WP-306).
     *
     * @return \WP_Error The error, the same for every locked account.
     */
    public static function lock_error(): \WP_Error
    {
        return new \WP_Error('tuurio_id_locked', esc_html__('This account is locked. Please contact the administrator of this website.', 'tuurio-id-passkey-login-sso-2fa'));
    }
    /**
     * Refuses "forgot password" for an account with the plugin's own lock; hooked into
     * `allow_password_reset`, which WordPress and WooCommerce ask before they send a reset link
     * (ANF-WP-307).
     *
     * @param mixed $allowed Whether the reset is allowed so far.
     * @param mixed $user_id The account's ID.
     *
     * @return mixed False for a locked account; otherwise the value as it came in.
     */
    public static function refuse_password_reset(mixed $allowed, mixed $user_id): mixed
    {
        $user = is_numeric($user_id) ? get_userdata((int) $user_id) : \false;
        return $user instanceof \WP_User && self::has_own_lock($user) ? \false : $allowed;
    }
    /**
     * Returns the user of an account in a network.
     *
     * @param AccountRef $account The account.
     *
     * @return \WP_User The user.
     *
     * @throws \RuntimeException If the installation is a single site or the account does not exist.
     */
    private function network_user(AccountRef $account): \WP_User
    {
        if (!$this->hostHasLock()) {
            throw new \RuntimeException('A single site of WordPress has no lock that lasts without the plugin');
        }
        $user = \TuurioId\WordPress\Accounts::user($account);
        if (null === $user) {
            throw new \RuntimeException('The account does not exist');
        }
        return $user;
    }
    /**
     * Sets or lifts the spam mark of an account in a network.
     *
     * @param \WP_User $user The account.
     * @param bool     $spam True to mark it.
     *
     * @throws \RuntimeException If WordPress refuses the change or the mark does not show afterwards.
     */
    private static function set_spam(\WP_User $user, bool $spam): void
    {
        $result = wp_update_user(array(
            'ID' => $user->ID,
            // WordPress fires make_spam_user only for the string '1' and make_ham_user for every
            // other value (WP 7.1.4 wp-includes/user.php:2681), so the flag goes as '1' or '0'.
            'spam' => $spam ? '1' : '0',
        ));
        clean_user_cache($user->ID);
        if (is_wp_error($result) || self::stored_spam($user->ID) !== $spam) {
            throw new \RuntimeException('The spam mark of the account could not be changed');
        }
    }
    /**
     * Ends every session of WordPress of an account.
     *
     * @param \WP_User $user The account.
     */
    private static function end_sessions(\WP_User $user): void
    {
        \WP_Session_Tokens::get_instance($user->ID)->destroy_all();
    }
}

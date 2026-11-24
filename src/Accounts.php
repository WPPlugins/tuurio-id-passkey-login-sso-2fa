<?php

/**
 * The website's accounts, as far as the core needs them: state, profile and address.
 *
 * Use cases UC-01, UC-08, UC-12 and UC-22. Requirements ANF-WP-101 (when an account has backend
 * access, defined in {@see Roles}), ANF-WP-104 (every account with an e-mail address, whatever its
 * letter case), ANF-WP-106 and ANF-KERN-118 (who administers the installation), ANF-WP-107 (the
 * address is changed with `wp_update_user()` without the notice of WordPress), ANF-WP-306 and
 * ANF-WP-307 (locks), ANF-KERN-132 (a locked account is not signed in), ANF-KERN-117 (the accounts
 * with backend access), ANF-KERN-127 (no two accounts with one address), ANF-KERN-143 (the name from
 * Tuurio for an account that still has the default name) and ANF-KERN-607 (1).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountNames;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AccountProfileData;
use TuurioId\Core\Binding\Api\AccountStatus;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Answers from the user management of WordPress at every query, never from a copy of its own.
 *
 * Whether an account has backend access is answered by {@see Roles::has_backend_access()}, the single
 * definition in the binding. Every check of an address and the change that depends
 * on it run under one lock of the database per address ({@see self::with_address_lock()}), shared with
 * the creation of accounts ({@see NewAccounts}), so two requests never give one address to two accounts
 * (ANF-KERN-127, ANF-KERN-116 (3)). Code of other plugins does not ask for that lock, so a change of an
 * address also reads the holders of the address again after writing ({@see self::changeEmail()},
 * ANF-KERN-142).
 */
final class Accounts implements AccountDirectory, AccountProfile, AccountNames
{
    /**
     * Seconds a request waits for the lock of an address held by another request.
     */
    public const ADDRESS_LOCK_SECONDS = 10;
    /**
     * {@inheritDoc}
     *
     * The user is read anew, so a role changed in this request or elsewhere counts at once.
     *
     * @param AccountRef $account The account.
     */
    public function status(AccountRef $account): AccountStatus
    {
        $user = self::user($account);
        if (null === $user) {
            return AccountStatus::missing();
        }
        return new AccountStatus(\true, self::is_locked($user), self::has_backend_access($user), self::is_installation_admin($user));
    }
    /**
     * {@inheritDoc}
     *
     * The database finds the candidates with the collation of the user table; only those whose
     * address equals the given one apart from letter case are kept, so an address that the
     * collation also matches for accents or trailing spaces is not taken for the same address.
     *
     * @param string $email The address as entered.
     * @param string $pool  The account pool to search.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function findByEmail(string $email, string $pool): array
    {
        global $wpdb;
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $pool || '' === $email) {
            return array();
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress finds only the first account of an address (email_exists()); every one is needed (ANF-WP-104).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT ID, user_email FROM %i WHERE user_email = %s ORDER BY ID', $wpdb->users, $email));
        $wanted = self::lower($email);
        $accounts = array();
        foreach ($rows as $row) {
            if (is_numeric($row['ID'] ?? null) && is_string($row['user_email'] ?? null) && self::lower($row['user_email']) === $wanted) {
                $accounts[] = new AccountRef((string) $row['ID'], \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
            }
        }
        return $accounts;
    }
    /**
     * {@inheritDoc}
     *
     * The database leaves out every account whose stored capabilities are exactly one role without
     * backend access; every other account with capabilities on a site, and every super
     * administrator, is checked with {@see self::has_backend_access()}.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function accountsWithBackendAccess(): array
    {
        global $wpdb;
        $candidates = array();
        foreach (is_multisite() ? get_super_admins() : array() as $login) {
            $user = get_user_by('login', $login);
            if ($user instanceof \WP_User) {
                $candidates[$user->ID] = \true;
            }
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- The exact form WordPress stores, to compare with the stored values.
        $plain = array_map(static fn(string $role): string => serialize(array($role => \true)), \TuurioId\WordPress\Roles::roles_without_backend_access());
        foreach (self::site_ids() as $site_id) {
            $key = $wpdb->get_blog_prefix($site_id) . 'capabilities';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- One query over all accounts instead of one per account, read without a cache; one placeholder per role, the replacements are spread from the same list.
            $ids = \TuurioId\WordPress\Database::column($wpdb->prepare('SELECT user_id FROM %i WHERE meta_key = %s AND meta_value NOT IN (' . implode(', ', array_fill(0, count($plain) + 1, '%s')) . ')', $wpdb->usermeta, $key, '', ...$plain));
            foreach ($ids as $id) {
                if (is_numeric($id)) {
                    $candidates[(int) $id] = \true;
                }
            }
        }
        $accounts = array();
        foreach (array_keys($candidates) as $id) {
            $user = get_userdata($id);
            if ($user instanceof \WP_User && self::has_backend_access($user)) {
                $accounts[] = new AccountRef((string) $id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
            }
        }
        return $accounts;
    }
    /**
     * Tells whether an account has backend access (ANF-WP-101).
     *
     * @param \WP_User $user The account.
     *
     * @return bool The answer of {@see Roles::has_backend_access()}.
     */
    public static function has_backend_access(\WP_User $user): bool
    {
        return \TuurioId\WordPress\Roles::has_backend_access($user);
    }
    /**
     * Tells whether the website has locked an account (ANF-KERN-132).
     *
     * In a network an account marked as spam is locked (ANF-WP-306); on a single site an account with
     * the plugin's own lock (ANF-WP-307). An own lock left from a time before the site became a network
     * still counts, so no lock is lost.
     *
     * Both are read by the account's ID as the database stores them now, never from the object handed
     * in, which a hook may have been given before the lock changed ({@see AccountLock::stored_own_lock()},
     * {@see AccountLock::stored_spam()}). An account whose state cannot be read, or
     * that no longer exists, counts as locked, and the failed read is logged.
     *
     * @param \WP_User $user The account.
     *
     * @return bool True if the account is locked, and if its state cannot be read.
     */
    public static function is_locked(\WP_User $user): bool
    {
        try {
            return \TuurioId\WordPress\AccountLock::stored_own_lock($user->ID) || is_multisite() && \TuurioId\WordPress\AccountLock::stored_spam($user->ID);
        } catch (\RuntimeException) {
            return \TuurioId\WordPress\AccountLock::unreadable_counts_as_locked();
        }
    }
    /**
     * Tells whether an account administers the whole installation and may open the plugin's
     * settings (ANF-WP-106, ANF-KERN-118, ANF-KERN-140).
     *
     * @param \WP_User $user The account.
     *
     * @return bool On a single site: may manage the options; in a network: is a super administrator.
     */
    public static function is_installation_admin(\WP_User $user): bool
    {
        return is_multisite() ? is_super_admin($user->ID) : user_can($user, \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY);
    }
    /**
     * Returns the user of an account of this website.
     *
     * @param AccountRef $account The account.
     *
     * @return \WP_User|null The user, read anew; null for another pool or an unknown account.
     */
    public static function user(AccountRef $account): ?\WP_User
    {
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $account->pool || 1 !== preg_match('/^[1-9][0-9]*$/D', $account->id)) {
            return null;
        }
        $user = new \WP_User((int) $account->id);
        return $user->exists() ? $user : null;
    }
    /**
     * Returns the name by which the plugin's pages name a user: the display name, with the user name
     * in brackets when the two differ (the core's {@see AccountProfileData::label()}).
     *
     * @param \WP_User $user The user.
     *
     * @return string The name, cleaned to one line; the user's ID if both names are empty.
     */
    public static function name(\WP_User $user): string
    {
        return (new AccountProfileData(null, (string) $user->display_name, (string) $user->user_login))->label((string) $user->ID);
    }
    /**
     * Lists the sites whose rights count: the current site, in a network every site.
     *
     * @return list<int> Site IDs.
     */
    private static function site_ids(): array
    {
        if (!is_multisite()) {
            return array(get_current_blog_id());
        }
        return array_values(array_map('intval', get_sites(array('fields' => 'ids', 'number' => 0))));
    }
    /**
     * Returns an address in lower case, for the comparison without letter case (ANF-WP-104).
     *
     * @param string $email The address.
     *
     * @return string The address in lower case; letters beyond ASCII too where PHP's multibyte
     *                functions are available.
     */
    public static function lower(string $email): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
    }
    /**
     * {@inheritDoc}
     *
     * Asks the user table for one account with another ID; every account counts, locked ones and
     * those without a role too. An administrator who is no account of this website counts as no one,
     * so then any account is another one.
     *
     * @param AccountRef $admin The administrator who sets the website up.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function hasAccountsBesides(AccountRef $admin): bool
    {
        global $wpdb;
        $own = self::user($admin);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One row is enough; read without a cache.
        $other = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT ID FROM %i WHERE ID <> %d LIMIT 1', $wpdb->users, null === $own ? 0 : $own->ID));
        return null !== $other;
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef $account The account.
     *
     * @return AccountProfileData|null The stored address (null if empty), the display name and the
     *                                 user name of WordPress; null for a missing account.
     */
    public function profile(AccountRef $account): ?AccountProfileData
    {
        $user = self::user($account);
        if (null === $user) {
            return null;
        }
        $email = (string) $user->user_email;
        return new AccountProfileData('' === $email ? null : $email, (string) $user->display_name, (string) $user->user_login);
    }
    /**
     * {@inheritDoc}
     *
     * One conditional write of the display name, so that a name the person or another plugin sets at
     * the same moment stays; the account's cache is cleared after it. The nickname,
     * which a new account gets with the same name, follows only while it still is the default name.
     * `wp_update_user()` cannot compare and write in one step, so its hooks do not fire for this change
     * of a name only shown.
     *
     * @param AccountRef $account      The account.
     * @param string     $default_name The default name the account must still carry.
     * @param string     $name         The new name.
     *
     * @return bool True if the name was changed.
     */
    public function replaceDefaultName(AccountRef $account, string $default_name, string $name): bool
    {
        global $wpdb;
        $user = self::user($account);
        if (null === $user) {
            return \false;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Compare and write in one step; the cache is cleared right after.
        $changed = $wpdb->update($wpdb->users, array('display_name' => $name), array('ID' => $user->ID, 'display_name' => $default_name), array('%s'), array('%d', '%s'));
        clean_user_cache($user->ID);
        if (1 !== $changed) {
            return \false;
        }
        update_user_meta($user->ID, 'nickname', $name, $default_name);
        return \true;
    }
    /**
     * {@inheritDoc}
     *
     * Compares like the sign-in of WordPress: the name is cleaned with `sanitize_user()` and looked up
     * as a user name, never as an address.
     *
     * @param string $login_name The name as entered.
     * @param string $pool      The account pool to search.
     */
    public function findByLoginName(string $login_name, string $pool): ?AccountRef
    {
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $pool || '' === $login_name) {
            return null;
        }
        $user = get_user_by('login', sanitize_user($login_name));
        return $user instanceof \WP_User ? new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL) : null;
    }
    /**
     * {@inheritDoc}
     *
     * Under the lock of the new address: if another account holds it apart from letter case, nothing
     * changes; otherwise `wp_update_user()` stores it, with the notice WordPress would send to the old
     * address switched off (`send_email_change_email`), because it names the new address and the core
     * sends its own messages (ANF-WP-107). WordPress refusing the address because another account has
     * it also counts as taken. The check before writing does not see what a hook of another plugin or
     * an import does during `wp_update_user()` without the lock, so the result is checked after writing
     * (ANF-KERN-142): the account must have the address, and every holder of
     * the address is read again with the same definition as before ({@see self::held_by_another()}).
     * If another account holds it now, the own change is undone and the answer is the conflict, so the
     * core keeps the account as "address reconciliation open" instead of ending that state
     * (ANF-KERN-127); the other account is not touched. If the holders cannot be read after writing,
     * the change cannot be checked: the own change is undone in the same conditional way and the
     * failure goes on, so a failure leaves the address unchanged here too.
     *
     * If a hook of another plugin throws during the change, for example on
     * `profile_update` after the address was stored, the old address is written back past the hooks
     * before the failure goes on, so a failure leaves the address unchanged, as the interface promises
     * (ANF-KERN-142, ANF-KERN-502). Only the own change is undone: the old address comes back only
     * while the account still has the new one, so a change another request made in between stays
     * ({@see self::restore_email()}).
     *
     * @param AccountRef $account The account.
     * @param string     $email   The new address.
     *
     * @throws \RuntimeException If the lock is not given, WordPress refuses the address for another
     *                           reason, or the database fails.
     * @throws \Throwable        What a hook of another plugin threw, after the old address is back.
     */
    public function changeEmail(AccountRef $account, string $email): string
    {
        return self::with_address_lock($email, function () use ($account, $email): string {
            $user = self::user($account);
            if (null === $user) {
                return self::EMAIL_ACCOUNT_MISSING;
            }
            if ($email === $user->user_email) {
                return self::EMAIL_CHANGED;
            }
            if ($this->held_by_another($account, $email)) {
                return self::EMAIL_TAKEN;
            }
            add_filter('send_email_change_email', '__return_false', \PHP_INT_MAX);
            // What this update really stores, captured before the hooks of other plugins run.
            $write = \TuurioId\WordPress\OwnUserWrite::arm(\TuurioId\WordPress\OwnUserWrite::UPDATE, (string) $user->ID);
            try {
                $result = wp_update_user(array('ID' => $user->ID, 'user_email' => $email));
            } catch (\Throwable $failure) {
                self::restore_email($user->ID, $user->user_email, $write->email());
                throw $failure;
            } finally {
                $write->disarm();
                remove_filter('send_email_change_email', '__return_false', \PHP_INT_MAX);
            }
            if (is_wp_error($result)) {
                if ('existing_user_email' === $result->get_error_code()) {
                    return self::EMAIL_TAKEN;
                }
                throw new \RuntimeException('WordPress refused the address');
            }
            clean_user_cache($user->ID);
            $fresh = get_userdata($user->ID);
            if (!$fresh instanceof \WP_User || $fresh->user_email !== $email) {
                // Another plugin changed the address on the way: undo the own change (ANF-KERN-142).
                self::restore_email($user->ID, $user->user_email, $write->email());
                throw new \RuntimeException('WordPress stored another address than the one given');
            }
            try {
                $taken = $this->held_by_another($account, $email);
            } catch (\Throwable $failure) {
                // The holders could not be read: a change that cannot be checked does not stay (ANF-KERN-142).
                self::restore_email($user->ID, $user->user_email, $write->email());
                throw $failure;
            }
            if ($taken) {
                // Another account got the address on the way: undo the own change, report the conflict (ANF-KERN-127, ANF-KERN-142).
                self::restore_email($user->ID, $user->user_email, $write->email());
                return self::EMAIL_TAKEN;
            }
            return self::EMAIL_CHANGED;
        });
    }
    /**
     * Tells whether an account other than the given one holds an address, as the database stores it
     * now (ANF-KERN-127).
     *
     * The one definition of "the address is taken" for the check before a change and the check after
     * it (ANF-KERN-142): every account {@see self::findByEmail()} finds, whatever the
     * letter case, read past the caches of WordPress. Every call reads the database anew, so the answer
     * after a write can differ from the one before it.
     *
     * @param AccountRef $account The account that may hold the address.
     * @param string     $email   The address.
     *
     * @return bool True if at least one other account holds the address.
     *
     * @throws \RuntimeException If the database reports an error.
     *
     * @phpstan-impure
     */
    private function held_by_another(AccountRef $account, string $email): bool
    {
        foreach ($this->findByEmail($email, \TuurioId\WordPress\Plugin::ACCOUNT_POOL) as $holder) {
            if ($holder->id !== $account->id) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Writes an account's previous address back, past the hooks of WordPress, after a change failed
     * part-way or ended with an address two accounts hold, but only while the account still has the address this change really stored
     * (ANF-KERN-142: undo only the own change).
     *
     * The stored address is the one {@see OwnUserWrite} captured, after every filter of other plugins,
     * not the one asked for. The lock of {@see self::changeEmail()} is that of the new address, so
     * another request can change the same account to a third address meanwhile; that change stays.
     * If the change stored nothing, nothing is written either.
     *
     * @param int         $user_id  The account.
     * @param string      $previous The address it had before.
     * @param string|null $written  The address this change stored, or null if it stored none.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function restore_email(int $user_id, string $previous, ?string $written): void
    {
        global $wpdb;
        if (null === $written || $written === $previous) {
            return;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Past the hooks of wp_update_user(), one of which just threw; conditional on the own change; the cache is cleared right after.
        $restored = $wpdb->update($wpdb->users, array('user_email' => $previous), array('ID' => $user_id, 'user_email' => $written), array('%s'), array('%d', '%s'));
        clean_user_cache($user_id);
        if (\false === $restored) {
            throw new \RuntimeException('The previous address of the account could not be stored again');
        }
    }
    /**
     * Runs work while holding the lock of the database for one address.
     *
     * A named lock of MySQL (`GET_LOCK`), keyed by a hash of the address in lower case, serialises
     * every check of that address with the change or creation that follows it, across requests and
     * processes (ANF-KERN-116 (3), ANF-KERN-127). The connection holds it, so it ends with the
     * connection even if the request breaks off.
     *
     * @template T
     *
     * @param string        $email   The address.
     * @param callable(): T $work    The work.
     * @param int           $seconds Seconds to wait for a lock another request holds.
     *
     * @return T What the work returned.
     *
     * @throws \RuntimeException If the lock is not given within the time or cannot be asked for; then
     *                           the work does not run.
     *                           What the work throws passes through after the lock is released.
     */
    public static function with_address_lock(string $email, callable $work, int $seconds = self::ADDRESS_LOCK_SECONDS): mixed
    {
        global $wpdb;
        $name = self::address_lock_name($email);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A named lock exists only on the connection itself.
        $taken = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $name, $seconds));
        if ('1' !== $taken) {
            throw new \RuntimeException('The lock of the address was not given');
        }
        try {
            return $work();
        } finally {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $name));
        }
    }
    /**
     * Returns the name of the database lock of an address.
     *
     * @param string $email The address.
     *
     * @return string A name of 64 characters at most, the same for every letter case of the address.
     */
    public static function address_lock_name(string $email): string
    {
        return 'tuurio_id_' . substr(hash('sha256', self::lower($email)), 0, 40);
    }
}

<?php

/**
 * Creating, withdrawing and disabling website accounts for the core.
 *
 * Use cases UC-10 and UC-11. Requirements ANF-WP-102 (the role is checked again immediately before
 * every creation), ANF-WP-103 (`wp_insert_user()` with an explicit role and a random password nobody
 * sees, without the notices of WordPress for new users; afterwards exactly one account with the
 * address, otherwise the new account is deleted), ANF-WP-114 (in a network the account is created on
 * the site of its area), ANF-KERN-105, ANF-KERN-116 and ANF-KERN-142.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AccountCreation;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\NewAccount;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Creates an account in one step under the lock of its address and checks the result afterwards.
 *
 * Under {@see Accounts::with_address_lock()}, shared with every change of an address, the creation
 * reads the role fresh ({@see Roles::role_gives_backend_access()}) and looks for an account with the
 * address; only then does it call `wp_insert_user()`. Afterwards it reads the new account again: if
 * another plugin gave it a further role or a capability with backend access while it was created, or
 * if a second account with the address exists (one created without the lock, for example through an
 * import), the new account is deleted again (ANF-WP-103, ANF-KERN-142 (1): check the result after
 * writing, undo only the own change). The password is 64 characters from `wp_generate_password()`,
 * which draws from the random source of PHP; it is neither stored elsewhere, shown nor sent.
 */
final class NewAccounts implements AccountProvisioning
{
    /**
     * Creates the service.
     *
     * @param int $lock_seconds Seconds a creation waits for the lock of its address
     *                          ({@see Accounts::with_address_lock()}).
     */
    public function __construct(private readonly int $lock_seconds = \TuurioId\WordPress\Accounts::ADDRESS_LOCK_SECONDS)
    {
    }
    /**
     * {@inheritDoc}
     *
     * In a network the account is created on the site of the request's area and becomes a member of it
     * with the role; without an area, on the current site.
     *
     * @param NewAccount $account What to create.
     *
     * @throws \RuntimeException If the pool, the area or the role is unknown, the lock of the address is
     *                           not given, or WordPress fails; then no account exists.
     * @throws \Throwable What a hook threw, after the new account is removed or disabled.
     */
    public function createAccount(NewAccount $account): AccountCreation
    {
        if (\TuurioId\WordPress\Plugin::ACCOUNT_POOL !== $account->pool) {
            throw new \RuntimeException('WordPress has no such account pool');
        }
        $site_id = null === $account->area ? get_current_blog_id() : \TuurioId\WordPress\Areas::site_id($account->area);
        if (null === $site_id) {
            throw new \RuntimeException('WordPress has no such area');
        }
        $created = null;
        try {
            return \TuurioId\WordPress\NetworkSites::on_site($site_id, function () use ($account, $site_id, &$created): AccountCreation {
                return \TuurioId\WordPress\Accounts::with_address_lock($account->email, function () use ($account, $site_id, &$created): AccountCreation {
                    if (get_current_blog_id() !== $site_id) {
                        throw new \RuntimeException('The selected site changed while acquiring the lock');
                    }
                    $result = $this->create_locked($account);
                    $created = $result->account;
                    return $result;
                }, $this->lock_seconds);
            });
        } catch (\Throwable $failure) {
            // A failure releasing the lock or switching back must not leave the new account unlinked.
            if (null !== $created) {
                self::remove_or_disable((int) $created->id);
            }
            throw $failure;
        }
    }
    /**
     * {@inheritDoc}
     *
     * In a network the account is deleted from the whole network, not only from a site.
     *
     * @param AccountRef $account The account to delete.
     *
     * @throws \RuntimeException If WordPress does not delete it.
     */
    public function withdrawAccount(AccountRef $account): bool
    {
        $user = \TuurioId\WordPress\Accounts::user($account);
        if (null === $user) {
            return \false;
        }
        self::delete($user->ID);
        return \true;
    }
    /**
     * {@inheritDoc}
     *
     * Takes every role and capability on every site, takes away the super administrator rights, sets
     * a new random password, ends every session and locks the account: in a network with the spam
     * mark, which WordPress enforces without the plugin; on a single site with the plugin's own lock,
     * while the account keeps no role and no password anyone knows when the plugin is off
     * (ANF-KERN-142 (2), ANF-WP-306, ANF-WP-307).
     *
     * Every step runs even if an earlier one failed, for example because a hook of another plugin on
     * a change of roles or of the password threw: the account is disabled as far as WordPress lets
     * it, and the first failure, also one of another plugin's hook, goes on afterwards
     * (ANF-KERN-502).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If WordPress does not store a step.
     */
    public function disableAccount(AccountRef $account): void
    {
        $user = \TuurioId\WordPress\Accounts::user($account);
        if (null === $user) {
            return;
        }
        $steps = array(static fn() => self::take_rights($user), static fn() => wp_set_password(wp_generate_password(64, \true, \true), $user->ID), static function () use ($account, $user): void {
            clean_user_cache($user->ID);
            if (is_multisite()) {
                (new \TuurioId\WordPress\AccountLock())->lock($account);
            } else {
                \TuurioId\WordPress\AccountLock::set_own_lock(new \WP_User($user->ID), \true);
            }
        }, static fn() => \WP_Session_Tokens::get_instance($user->ID)->destroy_all());
        $failure = null;
        foreach ($steps as $step) {
            try {
                $step();
            } catch (\Throwable $thrown) {
                $failure = $failure ?? $thrown;
            }
        }
        clean_user_cache($user->ID);
        if (null !== $failure) {
            throw $failure;
        }
        if (\TuurioId\WordPress\Roles::has_backend_access(new \WP_User($user->ID))) {
            throw new \RuntimeException('The account keeps backend access');
        }
    }
    /**
     * Takes every role and capability of an account on every site, and in a network the super
     * administrator rights.
     *
     * @param \WP_User $user The account.
     *
     * @throws \RuntimeException If the memberships are unclear or super administrator rights remain.
     */
    private static function take_rights(\WP_User $user): void
    {
        if (!is_multisite()) {
            $user->remove_all_caps();
            return;
        }
        if (is_super_admin($user->ID) && !revoke_super_admin($user->ID)) {
            throw new \RuntimeException('The super administrator rights could not be taken away');
        }
        $done = \TuurioId\WordPress\NetworkSites::memberships($user->ID)->clean(static function () use ($user): bool {
            // Bind the capabilities key to this site. Account hooks can check the other sites.
            $site = get_current_blog_id();
            $on_site = new \WP_User($user->ID, '', $site);
            if (get_current_blog_id() !== $site || $on_site->get_site_id() !== $site) {
                return \false;
            }
            $on_site->remove_all_caps();
            return \true;
        });
        if (!$done) {
            throw new \RuntimeException('Incomplete network membership list');
        }
    }
    /**
     * Creates the account while the lock of its address is held.
     *
     * @param NewAccount $account What to create.
     *
     * @return AccountCreation The outcome.
     *
     * WordPress fires hooks of other plugins while it stores the account (`user_register`, the role
     * hooks); one that throws ends `wp_insert_user()` after the account was stored and before its ID
     * is returned. The account is then found by what this insert really stored ({@see OwnUserWrite}:
     * its ID, or the login stored) and deleted before the failure goes on, so the core gets a failure
     * and no account is left without a link; an account another plugin created meanwhile stays
     * (ANF-KERN-142, ANF-KERN-502).
     *
     * @throws \RuntimeException If the role is unknown or WordPress fails; then no account exists.
     * @throws \Throwable        What a hook of another plugin or the check of the new account threw,
     *                           after the account is deleted.
     */
    private function create_locked(NewAccount $account): AccountCreation
    {
        $backend = \TuurioId\WordPress\Roles::role_gives_backend_access($account->role);
        if (null === $backend || !wp_roles()->is_role($account->role)) {
            throw new \RuntimeException('The role does not exist on the site');
        }
        if ($backend) {
            return AccountCreation::roleGivesBackendAccess();
        }
        $accounts = new \TuurioId\WordPress\Accounts();
        if (array() !== $accounts->findByEmail($account->email, \TuurioId\WordPress\Plugin::ACCOUNT_POOL)) {
            return AccountCreation::addressTaken();
        }
        $login = 'tuurio-id-' . bin2hex(random_bytes(6));
        // What this insert really stores, captured before the hooks of other plugins run: they may
        // change the login on the way or create further accounts from their callbacks.
        $write = \TuurioId\WordPress\OwnUserWrite::arm(\TuurioId\WordPress\OwnUserWrite::INSERT, $login);
        add_filter('wp_send_new_user_notification_to_user', '__return_false', \PHP_INT_MAX);
        add_filter('wp_send_new_user_notification_to_admin', '__return_false', \PHP_INT_MAX);
        try {
            // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- A property of the core, named in the core's style.
            $id = wp_insert_user(array('user_login' => $login, 'user_nicename' => $login, 'user_email' => $account->email, 'user_pass' => wp_generate_password(64, \true, \true), 'display_name' => $account->displayName, 'nickname' => $account->displayName, 'role' => $account->role));
            // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
        } catch (\Throwable $failure) {
            self::delete_own($write);
            throw $failure;
        } finally {
            $write->disarm();
            remove_filter('wp_send_new_user_notification_to_user', '__return_false', \PHP_INT_MAX);
            remove_filter('wp_send_new_user_notification_to_admin', '__return_false', \PHP_INT_MAX);
        }
        if (is_wp_error($id)) {
            if ('existing_user_email' === $id->get_error_code()) {
                return AccountCreation::addressTaken();
            }
            throw new \RuntimeException('WordPress could not create the account');
        }
        try {
            return $this->checked($id, $account, $accounts);
        } catch (\Throwable $failure) {
            clean_user_cache($id);
            if ((new \WP_User($id))->exists()) {
                self::remove_or_disable($id);
            }
            throw $failure;
        }
    }
    /**
     * Checks a just created account and deletes it if it is not exactly what was asked for.
     *
     * @param int        $id       The new account's ID.
     * @param NewAccount $account  What was asked for.
     * @param Accounts   $accounts The directory.
     *
     * @return AccountCreation Created; or the reason after the account was deleted again.
     *
     * @throws \RuntimeException If the database fails.
     */
    private function checked(int $id, NewAccount $account, \TuurioId\WordPress\Accounts $accounts): AccountCreation
    {
        clean_user_cache($id);
        $user = new \WP_User($id);
        if (array($account->role) !== array_values($user->roles) || \TuurioId\WordPress\Roles::has_backend_access($user)) {
            self::remove_or_disable($id);
            return AccountCreation::roleGivesBackendAccess();
        }
        if (1 !== count($accounts->findByEmail($account->email, \TuurioId\WordPress\Plugin::ACCOUNT_POOL))) {
            self::remove_or_disable($id);
            return AccountCreation::addressTaken();
        }
        return AccountCreation::created(new AccountRef((string) $id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
    }
    /**
     * Deletes the account this insert created, after a hook of another plugin threw part-way
     * (ANF-KERN-142: undo only the own change, ANF-KERN-502).
     *
     * The account is found by the ID the insert's closing action reported, or, if a hook threw before
     * that action, by the login the insert stored ({@see OwnUserWrite}); an account another plugin's
     * callback created meanwhile is neither of them and stays. If the insert stored nothing, nothing is
     * deleted. If the login cannot be looked up, nothing is deleted either: a read that did not run
     * would name another account.
     *
     * @param OwnUserWrite $write What the insert stored.
     *
     * @throws \RuntimeException If WordPress does not delete it, or the login cannot be looked up.
     */
    private static function delete_own(\TuurioId\WordPress\OwnUserWrite $write): void
    {
        global $wpdb;
        $id = $write->user_id();
        $login = $write->login();
        if (null === $id && null !== $login) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read past the cache, which a failed wp_insert_user() may have left without the new account.
            $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT ID FROM %i WHERE user_login = %s', $wpdb->users, $login));
            $id = is_numeric($found) ? (int) $found : null;
        }
        if (null !== $id && $id > 0) {
            clean_user_cache($id);
            if ((new \WP_User($id))->exists()) {
                self::remove_or_disable($id);
            }
        }
    }
    /**
     * Undoes the creation of an account the core holds no reference to: deletes it, or, if WordPress
     * does not delete it, makes it unusable (ANF-KERN-142 (2), ANF-KERN-502).
     *
     * The core gets only the failure, not the account, so it cannot disable the account itself; an
     * account left as it was would be usable and unlinked. Unusable means what
     * {@see self::disableAccount()} does. The safety stop is logged.
     *
     * @param int $id The new account's ID.
     *
     * @throws \RuntimeException If WordPress does not delete it; after it was made unusable as far as
     *                           WordPress lets it.
     */
    private static function remove_or_disable(int $id): void
    {
        try {
            self::delete($id);
        } catch (\Throwable $failure) {
            $account = new AccountRef((string) $id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
            $disabled = \true;
            try {
                (new self())->disableAccount($account);
            } catch (\Throwable) {
                $disabled = \false;
            }
            self::log_safety_stop($account, $disabled);
            throw $failure;
        }
    }
    /**
     * Logs the safety stop of an own new account that could not be deleted; a failing log changes
     * nothing.
     *
     * @param AccountRef $account  The account.
     * @param bool       $disabled True if it was made unusable.
     */
    private static function log_safety_stop(AccountRef $account, bool $disabled): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->warning('tuurio-id.wp.new-account-safety-stop', array('account' => $account->id, 'pool' => $account->pool, 'disabled' => $disabled ? 'yes' : 'no'));
        } catch (\Throwable) {
            // The log is a record; the clean-up does not depend on it.
            return;
        }
    }
    /**
     * Deletes an account with everything WordPress keeps for it; in a network from the whole network.
     *
     * @param int $id The account's ID.
     *
     * @throws \RuntimeException If WordPress does not delete it.
     */
    private static function delete(int $id): void
    {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        if (is_multisite()) {
            require_once ABSPATH . 'wp-admin/includes/ms.php';
            $deleted = wpmu_delete_user($id);
        } else {
            $deleted = wp_delete_user($id);
        }
        clean_user_cache($id);
        if (!$deleted || (new \WP_User($id))->exists()) {
            throw new \RuntimeException('WordPress could not delete the account');
        }
    }
}

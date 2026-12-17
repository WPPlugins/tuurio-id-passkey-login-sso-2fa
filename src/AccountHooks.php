<?php

/**
 * Reports of WordPress about accounts, handed to the core.
 *
 * Use cases UC-26, UC-12 (F10) and UC-21 (F1). Requirements ANF-WP-109 (every change of rights
 * WordPress announces is reported; the core re-reads the backend access at every sign-in through
 * `AccountDirectory::status()`), ANF-WP-111 (deleting an account and removing it from a site of a
 * network are reported; the warning of ANF-KERN-123 on the confirmation page of a deletion and in the
 * profile when rights are withdrawn), ANF-WP-306 (the spam mark of a network is reported as a lock)
 * and ANF-WP-107 (the core changes addresses through `Accounts::changeEmail()`, which suppresses
 * WordPress's own notice for that path only); ANF-KERN-123, ANF-KERN-124, ANF-KERN-130 and
 * ANF-KERN-132.
 *
 * ANF-WP-110 (giving backend access to a linked account as a critical operation) is not offered: the
 * core's register of critical operations is built inside `CoreServices` and not reachable for a
 * module, the operation `link_or_unlink_backend_account` belongs to the core's own handler of links,
 * and a role change in the profile has no point at which it could be held back until the renewed
 * sign-in returns.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Turns the hooks of WordPress into the core's account reports.
 *
 * A raise of rights is reported only when an account goes from no backend access to backend access
 * (ANF-KERN-124): the access before a change is read when WordPress is about to write the account's
 * capabilities or super administrators, the access after it when WordPress announces the change, each
 * read fresh through {@see Roles::has_backend_access()}. A change without a
 * write seen before is not reported; the core's check at the next sign-in covers it.
 *
 * In a network, `delete_user` only removes the account from one site; only `wpmu_delete_user`
 * deletes it, and only that is reported as a deletion.
 */
final class AccountHooks
{
    /**
     * Prefix of the transient that carries warnings to the acting administrator's next page.
     */
    public const WARNING_TRANSIENT = 'tuurio_id_account_warning_';
    /**
     * Backend access of accounts before the change running in this request, by account ID.
     *
     * @var array<int, bool>
     */
    private static array $before = array();
    /**
     * Warnings of the core about the account whose rights are about to be withdrawn, by account ID.
     *
     * @var array<int, list<UserMessage>>
     */
    private static array $warnings = array();
    /**
     * The accounts that administered the whole installation before a change of their rights, each with
     * the core's warning about losing that right (ANF-KERN-123).
     *
     * @var array<int, list<UserMessage>>
     */
    private static array $administered = array();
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
        foreach (array('add_user_metadata', 'update_user_metadata', 'delete_user_metadata') as $filter) {
            add_filter($filter, array(self::class, 'before_capabilities'), 10, 3);
        }
        add_action('grant_super_admin', array(self::class, 'remember'));
        add_action('revoke_super_admin', array(self::class, 'remember'));
        foreach (array('add_user_role', 'remove_user_role', 'set_user_role', 'granted_super_admin', 'revoked_super_admin', 'add_user_to_blog') as $action) {
            add_action($action, array(self::class, 'rights_changed'), \PHP_INT_MAX);
        }
        add_action('delete_user', array(self::class, 'delete_user'));
        add_action('wpmu_delete_user', array(self::class, 'network_delete_user'));
        add_action('remove_user_from_blog', array(self::class, 'removed_from_site'));
        add_action('make_spam_user', array(self::class, 'marked_as_spam'));
        add_action('make_ham_user', array(self::class, 'spam_mark_lifted'));
        add_action('delete_user_form', array(self::class, 'delete_warning'), 10, 2);
        add_action('admin_notices', array(self::class, 'show_warnings'));
        add_action('network_admin_notices', array(self::class, 'show_warnings'));
    }
    /**
     * Remembers an account's backend access before WordPress writes its capabilities (ANF-WP-109).
     *
     * Hooked into the filters WordPress applies before it adds, changes or deletes user meta; the
     * value is passed on unchanged.
     *
     * @param mixed $check     The value of the filter; null lets WordPress write.
     * @param mixed $object_id The account.
     * @param mixed $meta_key  The key of the meta entry.
     *
     * @return mixed The value as it came in.
     */
    public static function before_capabilities(mixed $check, mixed $object_id = 0, mixed $meta_key = ''): mixed
    {
        if (is_numeric($object_id) && is_string($meta_key) && str_ends_with($meta_key, 'capabilities')) {
            self::remember($object_id);
        }
        return $check;
    }
    /**
     * Remembers an account's backend access before a change, once per change (ANF-WP-109, ANF-WP-111).
     *
     * For an account with backend access, the core's warnings about withdrawing it are read as well,
     * while the state is still the one before the change (ANF-KERN-123).
     *
     * @param mixed $user_id The account.
     */
    public static function remember(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0 || isset(self::$before[$id])) {
            return;
        }
        $user = get_userdata($id);
        if (!$user instanceof \WP_User) {
            self::$before[$id] = \false;
            return;
        }
        self::$before[$id] = \TuurioId\WordPress\Roles::has_backend_access(new \WP_User($id));
        if (self::$before[$id]) {
            self::$warnings[$id] = self::before_change($id, HostEvents::CHANGE_WITHDRAW_BACKEND_ACCESS);
        }
        if (\TuurioId\WordPress\Accounts::is_installation_admin($user)) {
            // WordPress does not ask before it changes a role: the core's warning for the case that only
            // one connected administrator is left is read now and shown right after the change.
            self::$administered[$id] = self::before_change($id, HostEvents::CHANGE_WITHDRAW_ADMINISTRATION);
        }
    }
    /**
     * Reports a change of rights WordPress announced (ANF-WP-109, ANF-WP-111).
     *
     * A gain of backend access goes to the core as `rightsRaised()`, which logs it and tells the
     * linked administrators if the account is linked. A loss of backend access that removes the last
     * way into the backend leaves the core's warning for the acting administrator's next page, the
     * profile the change was made in. An account that administered the website and no longer does is
     * reported as `administratorRightsLost()`; if only one connected administrator is left, the core's
     * warning of its own is left for the next page as well and the core mails both accounts
     * (ANF-KERN-123).
     *
     * @param mixed $user_id The account.
     */
    public static function rights_changed(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0 || !isset(self::$before[$id])) {
            return;
        }
        $before = self::$before[$id];
        $warnings = self::$warnings[$id] ?? array();
        $administered = self::$administered[$id] ?? null;
        unset(self::$before[$id], self::$warnings[$id], self::$administered[$id]);
        clean_user_cache($id);
        $user = get_userdata($id);
        if (!$user instanceof \WP_User) {
            return;
        }
        $after = \TuurioId\WordPress\Roles::has_backend_access(new \WP_User($id));
        $lost = null !== $administered && !\TuurioId\WordPress\Accounts::is_installation_admin(new \WP_User($id));
        if ($lost) {
            // The account administered the website and no longer does: the core tells the account and the
            // remaining administrator if only one connected administrator is left (ANF-KERN-123).
            self::events(static fn(HostEvents $events): bool => $events->administratorRightsLost(self::account($id)));
        }
        if (!$before && $after) {
            self::events(static fn(HostEvents $events): bool => $events->rightsRaised(self::account($id)));
        } elseif ($before && !$after && array() !== $warnings) {
            self::keep_warnings(array_merge($warnings, $lost ? $administered : array()));
        } elseif ($lost && array() !== $administered) {
            self::keep_warnings($administered);
        }
    }
    /**
     * Reports an account WordPress is about to delete on a single site (ANF-WP-111, ANF-KERN-130).
     *
     * @param mixed $user_id The account.
     */
    public static function delete_user(mixed $user_id): void
    {
        if (is_multisite()) {
            return;
        }
        self::deleted($user_id);
    }
    /**
     * Reports an account a network is about to delete (ANF-WP-111, ANF-KERN-130).
     *
     * @param mixed $user_id The account.
     */
    public static function network_delete_user(mixed $user_id): void
    {
        self::deleted($user_id);
    }
    /**
     * Reports to the core that an account is about to be removed from a site of a network
     * (ANF-WP-111).
     *
     * The removal can take away the account's backend access; the core is asked about that change,
     * and its warning is left for the acting administrator's next page.
     *
     * @param mixed $user_id The account.
     */
    public static function removed_from_site(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0 || !is_multisite()) {
            return;
        }
        $warnings = self::before_change($id, HostEvents::CHANGE_WITHDRAW_BACKEND_ACCESS);
        if (array() !== $warnings) {
            self::keep_warnings($warnings);
        }
    }
    /**
     * Reports the spam mark of a network as a lock and ends every session of the account
     * (ANF-WP-306, ANF-KERN-132).
     *
     * @param mixed $user_id The account.
     */
    public static function marked_as_spam(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0) {
            return;
        }
        try {
            \TuurioId\WordPress\PasswordGuard::end_sessions($id, \false);
        } catch (\Throwable $failure) {
            self::log_failure('make_spam_user', $failure);
        }
        self::events(static fn(HostEvents $events): bool => $events->accountLocked(self::account($id)));
    }
    /**
     * Reports that the spam mark of a network was lifted, as a lifted lock (ANF-KERN-735, ANF-KERN-630).
     *
     * The core reads the account's state itself. An account the plugin locked when it was switched off
     * and that no administrator unlocked on the plugin's page is locked again, and the connected
     * administrators are told by e-mail, at most once per account in 24 hours; when the plugin itself
     * lifts the mark, the record of the account is gone before, so nothing happens here.
     *
     * @param mixed $user_id The account.
     */
    public static function spam_mark_lifted(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0) {
            return;
        }
        self::events(static fn(HostEvents $events): bool => $events->accountUnlocked(self::account($id)));
    }
    /**
     * Shows the core's warning on the confirmation page of a deletion when deleting removes the last
     * way into the backend (ANF-WP-111, ANF-KERN-123).
     *
     * @param mixed $current_user The acting administrator.
     * @param mixed $user_ids     The accounts to delete.
     */
    public static function delete_warning(mixed $current_user = null, mixed $user_ids = array()): void
    {
        unset($current_user);
        $messages = array();
        $accounts = array();
        foreach (is_array($user_ids) ? $user_ids : array() as $user_id) {
            if (is_numeric($user_id) && (int) $user_id > 0) {
                $accounts[] = self::account((int) $user_id);
                foreach (self::before_change((int) $user_id, HostEvents::CHANGE_DELETE) as $message) {
                    $messages[$message->value] = $message;
                }
            }
        }
        // Deleted in one step, several accounts can leave one connected administrator although each on
        // its own leaves more: the warning looks at the whole set (ANF-KERN-123).
        if (count($accounts) > 1 && !isset($messages[UserMessage::DeleteSoleAdminWarning->value]) && self::sole_without_all($accounts)) {
            $messages[UserMessage::DeleteSoleAdminWarning->value] = UserMessage::DeleteSoleAdminWarning;
        }
        self::print_warnings(array_values($messages));
    }
    /**
     * Shows the warnings left for the acting administrator and forgets them.
     */
    public static function show_warnings(): void
    {
        $user_id = get_current_user_id();
        if ($user_id <= 0) {
            return;
        }
        // A site transient: in a network the removal from a site runs switched to that site, while the
        // warning is shown in the network administration (ANF-WP-111).
        $stored = get_site_transient(self::WARNING_TRANSIENT . $user_id);
        if (!is_array($stored)) {
            return;
        }
        delete_site_transient(self::WARNING_TRANSIENT . $user_id);
        $messages = array();
        foreach ($stored as $value) {
            $message = is_string($value) ? UserMessage::tryFrom($value) : null;
            if (null !== $message) {
                $messages[] = $message;
            }
        }
        self::print_warnings($messages);
    }
    /**
     * Reports a deletion to the core, after every session of the account ended with the plugin's rows
     * of them.
     *
     * The core ends the sessions it finds under the account's key; ending all of them here first also
     * removes the plugin's rows of sessions the core did not begin, so nothing of the account stays in
     * the plugin's tables (ANF-KERN-130).
     *
     * @param mixed $user_id The account.
     */
    private static function deleted(mixed $user_id): void
    {
        $id = is_numeric($user_id) ? (int) $user_id : 0;
        if ($id <= 0) {
            return;
        }
        try {
            \TuurioId\WordPress\PasswordGuard::end_sessions($id, \false);
        } catch (\Throwable $failure) {
            self::log_failure('delete_user', $failure);
        }
        self::events(static fn(HostEvents $events): bool => $events->accountDeleted(self::account($id)));
    }
    /**
     * Tells whether deleting several accounts at once leaves one connected administrator (ANF-KERN-123).
     *
     * @param AccountRef[] $accounts The accounts to delete.
     *
     * @phpstan-param list<AccountRef> $accounts
     *
     * @return bool True if exactly one connected administrator stays; false also if the core cannot be
     *              asked, which is logged.
     */
    private static function sole_without_all(array $accounts): bool
    {
        try {
            return null !== \TuurioId\WordPress\CoreServices::instance()->links->soleAdministratorWithoutAll($accounts);
        } catch (\Throwable $failure) {
            self::log_failure('before_account_change', $failure);
            return \false;
        }
    }
    /**
     * Asks the core before a change of an account.
     *
     * @param int    $user_id The account.
     * @param string $change  One of the changes of {@see HostEvents}.
     *
     * @return list<UserMessage> The warnings; empty if the core cannot be asked.
     */
    private static function before_change(int $user_id, string $change): array
    {
        try {
            return \TuurioId\WordPress\CoreServices::instance()->host_events->beforeAccountChange(self::account($user_id), $change);
        } catch (\Throwable $failure) {
            self::log_failure('before_account_change', $failure);
            return array();
        }
    }
    /**
     * Hands a report to the core; a failure is logged and the change of WordPress goes on.
     *
     * @param \Closure $report The report; it receives the core's `HostEvents`.
     *
     * @phpstan-param \Closure(HostEvents): bool $report
     */
    private static function events(\Closure $report): void
    {
        try {
            $report(\TuurioId\WordPress\CoreServices::instance()->host_events);
        } catch (\Throwable $failure) {
            self::log_failure('host_event', $failure);
        }
    }
    /**
     * Leaves warnings for the acting administrator's next page.
     *
     * @param UserMessage[] $warnings The warnings.
     *
     * @phpstan-param list<UserMessage> $warnings
     */
    private static function keep_warnings(array $warnings): void
    {
        $user_id = get_current_user_id();
        if ($user_id > 0) {
            // The same warning can come from the loss of backend access and of the administration.
            set_site_transient(self::WARNING_TRANSIENT . $user_id, array_values(array_unique(array_map(static fn(UserMessage $message): string => $message->value, $warnings))), 10 * MINUTE_IN_SECONDS);
        }
    }
    /**
     * Prints warnings with the markup of WordPress's notices.
     *
     * @param UserMessage[] $messages The warnings.
     *
     * @phpstan-param list<UserMessage> $messages
     */
    private static function print_warnings(array $messages): void
    {
        foreach ($messages as $message) {
            echo '<div class="notice notice-warning"><p>' . esc_html(\TuurioId\WordPress\Wording::text($message)) . ' <a href="' . esc_url(\TuurioId\WordPress\Site::address(\TuurioId\WordPress\Site::PAGE_HANDBOOK)) . '">' . esc_html__('How emergency access works', 'tuurio-id-passkey-login-sso-2fa') . '</a></p></div>';
        }
    }
    /**
     * Returns the core's reference of an account of WordPress.
     *
     * @param int $user_id The account.
     *
     * @return AccountRef The reference.
     */
    private static function account(int $user_id): AccountRef
    {
        return new AccountRef((string) $user_id, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
    }
    /**
     * Logs a report that could not be handed to the core, with the class of the failure only.
     *
     * @param string     $report  The report.
     * @param \Throwable $failure The failure.
     */
    private static function log_failure(string $report, \Throwable $failure): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.wp-account.report-failed', array('report' => $report, 'error' => $failure::class));
        } catch (\Throwable) {
            return;
        }
    }
}

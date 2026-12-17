<?php

/**
 * Entry point of the plugin: registers what WordPress has to call.
 *
 * Use cases UC-40 and UC-01. Requirements ANF-WP-113 (the own tables are created on activation and brought to
 * the current layout after an update), ANF-WP-301 and ANF-WP-302 (a session through Tuurio counts
 * only while the plugin holds it), ANF-WP-410 (3) (every option registered with its clean-up),
 * ANF-WP-408 (until the consent in the setup the plugin connects
 * to nothing outside the website; registering hooks sends nothing) and ANF-WP-106 (one capability
 * makes an administrator of the website, who alone reaches the plugin's pages and forms in the
 * administration) and ANF-WP-417 (the notice of an unfinished setup).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\SystemClock;
/**
 * Holds the names the whole binding shares and registers the hooks.
 *
 * Edge-case rule 7: the text domain, the prefix of the plugin's own names, the account pool and the
 * capability of an administrator are defined here once. The prefix of tables, options and hooks stays the same when the plugin's name
 * changes; the text domain follows the plugin's slug.
 */
final class Plugin
{
    /**
     * Text domain of every text of the plugin (ANF-WP-409, ANF-WP-416); the same as the slug.
     */
    public const TEXT_DOMAIN = 'tuurio-id-passkey-login-sso-2fa';
    /**
     * Prefix of the plugin's own options, tables and hooks.
     */
    public const PREFIX = 'tuurio_id';
    /**
     * The one account pool of WordPress: every account of the user table, in a network for every
     * site (ANF-WP-101, ANF-WP-112, ANF-WP-114).
     */
    public const ACCOUNT_POOL = 'wordpress';
    /**
     * Version of the plugin, the same as in the header of the main file.
     */
    public const VERSION = '1.3.0';
    /**
     * The support address of this plugin, named wherever the plugin shows a contact (ANF-KERN-711).
     */
    public const SUPPORT_ADDRESS = 'wpsupport@tuurio.com';
    /**
     * Capability of an administrator of the website: only such accounts reach the plugin's pages in
     * the administration and its setup (ANF-WP-106).
     */
    public const ADMIN_CAPABILITY = 'manage_options';
    /**
     * Hook of the regular clean-up of expired entries, ended sessions and old log entries; the same
     * hourly event as the core's periodic tasks ({@see Cron::HOOK}, ANF-WP-405).
     */
    public const CLEANUP_HOOK = \TuurioId\WordPress\Cron::HOOK;
    /**
     * The binding's modules that register their own hooks, each through a static `register()`.
     *
     * Each module keeps its hooks in one class, so that the hooks of one requirement stay together
     * and can be checked in one place.
     *
     * @var list<class-string>
     */
    private const MODULES = array(\TuurioId\WordPress\SessionStoreSwitch::class, \TuurioId\WordPress\Router::class, \TuurioId\WordPress\LoginPage::class, \TuurioId\WordPress\SessionHooks::class, \TuurioId\WordPress\SessionsPast::class, \TuurioId\WordPress\SignOutButton::class, \TuurioId\WordPress\PasswordGuard::class, \TuurioId\WordPress\AccountHooks::class, \TuurioId\WordPress\ProfileFields::class, \TuurioId\WordPress\AdminScreens::class, \TuurioId\WordPress\Notices::class, \TuurioId\WordPress\PluginLifecycle::class, \TuurioId\WordPress\SetupRedirect::class, \TuurioId\WordPress\Cron::class, \TuurioId\WordPress\OtherPluginNotices::class, \TuurioId\WordPress\OtherPlugins\VersionWatch::class, \TuurioId\WordPress\Privacy::class, ...\TuurioId\WordPress\OtherPlugins\Additions::MODULES_BEFORE_KEPT_SIGN_IN, \TuurioId\WordPress\Registrations\KeptSignIn::class, \TuurioId\WordPress\OtherPlugins\ForeignNotes::class, ...\TuurioId\WordPress\OtherPlugins\Additions::MODULES_BEFORE_WORDPRESS_REGISTRATION, \TuurioId\WordPress\Registrations\WordPressRegistration::class, ...\TuurioId\WordPress\OtherPlugins\Additions::MODULES_AFTER_WORDPRESS_REGISTRATION, \TuurioId\WordPress\Registrations\RegistrationsSeen::class);
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks; called once from the main file.
     *
     * The check of sessions runs with the last priority, after every plugin that determines the
     * current account.
     *
     * @param string $main_file Path of the main file, for the activation and deactivation hooks.
     */
    public static function boot(string $main_file): void
    {
        register_activation_hook($main_file, array(self::class, 'activate'));
        register_deactivation_hook($main_file, array(self::class, 'deactivate'));
        add_action('plugins_loaded', array(self::class, 'upgrade'));
        add_filter('determine_current_user', array(\TuurioId\WordPress\SessionTable::class, 'guard'), \PHP_INT_MAX);
        add_action('init', array(\TuurioId\WordPress\Settings::class, 'register'));
        foreach (self::MODULES as $module) {
            if (class_exists($module)) {
                call_user_func(array($module, 'register'));
            }
        }
    }
    /**
     * Activates the plugin: refuses where it may not run, creates the own tables, schedules the
     * periodic checks and reports the activation to the core ({@see PluginLifecycle::activate()}).
     *
     * The tables lie once per installation (ANF-WP-113), so activating for a whole network creates
     * the same tables as on a single site; in a network only that activation is allowed
     * (ANF-WP-112 (1)).
     *
     * @param bool $network_wide True if the plugin is activated for the whole network.
     */
    public static function activate(bool $network_wide): void
    {
        \TuurioId\WordPress\PluginLifecycle::activate($network_wide);
    }
    /**
     * Brings tables, schedule and stored data to the current version on every request
     * ({@see PluginLifecycle::upgrade()}, ANF-WP-113, ANF-WP-406).
     */
    public static function upgrade(): void
    {
        \TuurioId\WordPress\PluginLifecycle::upgrade();
    }
    /**
     * Stops the periodic checks and ends the sign-in through Tuurio when the plugin is deactivated;
     * the data stay (ANF-WP-407 (2), ANF-KERN-628, ANF-KERN-630; {@see PluginLifecycle::deactivate()}).
     */
    public static function deactivate(): void
    {
        \TuurioId\WordPress\PluginLifecycle::deactivate();
    }
    /**
     * Removes expired short-lived entries and the rows of sessions WordPress no longer holds
     * (ANF-WP-414, ANF-KERN-137); run with the core's periodic tasks by {@see Cron::run()}.
     *
     * Old log entries are the core's periodic task `AuditRetention` (ANF-KERN-631), expired durable
     * entries its periodic task `ExpiredEntriesCleanup`, once a day (ANF-KERN-137); both are
     * registered with the core's periodic tasks in {@see CoreServices}. Expired durable entries are
     * invisible before they are removed.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function clean_up(): void
    {
        $clock = new SystemClock();
        (new \TuurioId\WordPress\ShortLivedTable($clock))->purge_expired();
        (new \TuurioId\WordPress\SessionTable($clock))->purge_ended();
    }
}

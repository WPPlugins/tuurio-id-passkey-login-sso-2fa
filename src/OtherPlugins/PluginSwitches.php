<?php

/**
 * The switches of known plugins whose property depends on their own settings.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-210 (a second step of another plugin, read at its own
 * switch), ANF-WP-210 (3) (a plugin that cannot cope with a sign-in through another service only while
 * its switch is on), ANF-WP-202 (a cache that ignores `Cache-Control` only with its setting on) and
 * ANF-KERN-621 (a switch that could not be read never counts as in order).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Database;
/**
 * Reads the setting of a known plugin that turns one of its properties on, each read the way the
 * plugin itself reads it; {@see KnownPlugins::flags()} adds the property while the switch is on.
 */
final class PluginSwitches
{
    /**
     * The known plugins whose property hangs on a switch of their own, with that property: Really
     * Simple Security with its two-factor step (ANF-WP-210 (3)), the Cloudflare plugin with Automatic
     * Platform Optimization (ANF-WP-202), Security Optimizer and Wordfence with their two-factor
     * authentication (ANF-WP-210).
     */
    public const PROPERTIES = array('really-simple-security' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::FOREIGN_SIGN_IN_CONFLICT, 'cloudflare' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::IGNORES_CACHE_CONTROL, 'security-optimizer' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::SECOND_STEP, 'wordfence' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::SECOND_STEP_NOT_ASKED);
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Reads the switch of a known plugin.
     *
     * The one place where a failure while reading another plugin's setting is caught: nothing is
     * reported that was not read (rule of class 1), and one unreadable plugin never ends the reading of
     * the others, in the lock, the diagnosis, the notices or the decisions (class 3, ANF-WP-210).
     *
     * @param string $slug The plugin's slug.
     *
     * @return bool|null True if the switch was read as on, false if it was read as off or the plugin has
     *                   no such switch, null if reading it failed.
     */
    public static function read(string $slug): ?bool
    {
        try {
            return match ($slug) {
                'really-simple-security' => self::really_simple_security_two_factor_on(),
                'cloudflare' => self::cloudflare_apo_on(),
                'security-optimizer' => self::security_optimizer_two_factor_on(),
                'wordfence' => self::wordfence_two_factor_on(),
                default => \false,
            };
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * Tells whether the two-factor step of Really Simple Security is on.
     *
     * Really Simple Security keeps its settings in the option `rsssl_options`, in a network where it is
     * active for the whole network in the network option of that name (functions.php:17-23 of version
     * 9.8.4, with `rsssl_plugin` the main file of the edition in use, rlrsssl-really-simple-ssl.php:35-36
     * and functions.php:316-328). It loads its two-factor module only while the key
     * `login_protection_enabled` is set (security/integrations.php:56-60 and 86-110); the roles with a
     * second factor
     * (`two_fa_enabled_roles_<method>`) take effect only through that module, so they do not count on
     * their own.
     *
     * @return bool True if the switch is on.
     */
    private static function really_simple_security_two_factor_on(): bool
    {
        $network = \false;
        if (is_multisite()) {
            $sitewide = get_site_option('active_sitewide_plugins', array());
            $sitewide = is_array($sitewide) ? array_keys($sitewide) : array();
            $network = array() !== array_intersect(\TuurioId\WordPress\OtherPlugins\KnownPlugins::PLUGINS['really-simple-security']['files'], $sitewide);
        }
        $options = $network ? get_site_option('rsssl_options', array()) : get_option('rsssl_options', array());
        return is_array($options) && !empty($options['login_protection_enabled']);
    }
    /**
     * Tells whether the two-factor authentication of Security Optimizer is on.
     *
     * Security Optimizer keeps the setting in the option `sg_security_sg2fa` of the site (version
     * 1.7.0: core/Config/Config.php:35 names the option, core/Options_Service/Options_Service.php:24-33
     * reads it with `get_option()` and takes exactly the value 1 for on). It hooks its second step into
     * `wp_login` only while the setting is on (core/Loader/Loader.php:342-349).
     *
     * @return bool True if the setting is on.
     */
    private static function security_optimizer_two_factor_on(): bool
    {
        $setting = get_option('sg_security_sg2fa');
        return is_scalar($setting) && 1 === (int) $setting;
    }
    /**
     * Tells whether the two-factor authentication of Wordfence is on.
     *
     * Wordfence keeps the settings of its login security in a table of its own, `wfls_settings` with
     * the prefix of the main site, as rows of `name` and `value` (version 9.1.0, below
     * modules/login-security/classes: controller/db.php:10, 35-48 and 145-150). The row `enable-2fa`
     * holds the switch (controller/settings.php:12); Wordfence takes a missing row for on
     * (settings.php:16 and 582-584) and reads the value as utility/number.php:25-45 does: a number is
     * on unless it is zero, `f`, `false`, `n`, `no` and `off` are off, every other text that is not
     * empty is on. The decision here follows that reading. Wordfence asks for its second step in the
     * filter `authenticate` (controller/wordfencels.php:74).
     *
     * Without the table the switch counts as off: the diagnosis then names Wordfence as a known plugin
     * only. If the table cannot be read, the failure goes to {@see self::read()}, so that the
     * check reports that it could not run.
     *
     * @return bool True if the switch is on.
     *
     * @throws \RuntimeException If the database cannot be read.
     */
    private static function wordfence_two_factor_on(): bool
    {
        global $wpdb;
        $table = $wpdb->base_prefix . 'wfls_settings';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Whether the table of Wordfence exists, asked fresh.
        if (Database::value($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
            return \false;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One setting of Wordfence, read fresh from its own table.
        $row = Database::row($wpdb->prepare('SELECT `value` FROM %i WHERE `name` = %s', $table, 'enable-2fa'));
        if (null === $row) {
            return \true;
        }
        $value = $row['value'] ?? null;
        if (null === $value) {
            return \false;
        }
        $value = is_scalar($value) ? (string) $value : '';
        if (is_numeric($value)) {
            return 0.0 !== (float) $value;
        }
        return '' !== $value && 1 !== preg_match('/^(?:f(?:alse)?|no?|off)$/i', $value);
    }
    /**
     * Tells whether Automatic Platform Optimization of the Cloudflare plugin is on.
     *
     * The Cloudflare plugin keeps the setting in the option `automatic_platform_optimization`, without a
     * prefix, as an array with the key `value` (version 4.14.5: src/API/Plugin.php:18 and 22,
     * src/WordPress/DataStore.php:136-160, src/WordPress/WordPressWrapper.php:9-12). The decision
     * follows the plugin's own: an empty or missing setting is off, otherwise every value but `false`
     * and `'off'` is on (src/WordPress/Hooks.php:398-410).
     *
     * @return bool True if the setting is on.
     */
    private static function cloudflare_apo_on(): bool
    {
        $setting = get_option('automatic_platform_optimization', null);
        if (!is_array($setting) || array() === $setting) {
            return \false;
        }
        $value = $setting['value'] ?? null;
        return \false !== $value && 'off' !== $value;
    }
}

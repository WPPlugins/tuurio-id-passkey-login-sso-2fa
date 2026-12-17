<?php

/**
 * The look at the installed versions of the other plugins that take hold of the sign-in.
 *
 * Use cases UC-04 and UC-WP-002. Requirement ANF-WP-216 (the installed version of every detected
 * plugin is stored at its first detection and compared at the hourly run and after every update of
 * plugins; a version higher than the approved one in its first or second part moves the plugin into
 * group (b), whose line names calmly up to which version it is tested; a new version alone asks for no
 * decision and brings no deadline, e-mail or reminder; a new version switches nothing off), with
 * ANF-WP-211 (the groups) and ANF-WP-215 (the approved version stands in the plugin's entry).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
/**
 * Hands the detected plugins with their installed versions to the core, which stores and compares
 * them ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}); no version is handed in as
 * pending, so the core mails nothing and ends what an earlier rule had pending.
 *
 * When it looks: at every hourly run ({@see \TuurioId\WordPress\Cron::run()}), when WordPress reports
 * that a plugin was activated or deactivated ({@see \TuurioId\WordPress\OtherPluginNotices::changed()}),
 * and right after WordPress updated plugins, themes or itself (`upgrader_process_complete`). An update
 * of this plugin is such an update too, so a list of approved versions that came with it takes
 * effect in the same request or at the next hourly run.
 *
 * Nothing is looked at before the website is connected, because there is no sign-in to protect yet.
 * In a network only the main site looks, as for the other notices about plugins: the store belongs to
 * the installation.
 *
 * The class reads headers of plugin files and writes the core's store. It contacts no other server,
 * and it switches neither another plugin nor the sign-in off.
 *
 * Example: `VersionWatch::look();`
 */
final class VersionWatch
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the look after an update.
     */
    public static function register(): void
    {
        add_action('upgrader_process_complete', array(self::class, 'updated'), \PHP_INT_MAX, 0);
    }
    /**
     * Looks after WordPress updated something; a failure is logged and never stops the update.
     *
     * WordPress keeps the headers of the plugins it read in this request and empties that memory only
     * after it reports the update, so the look empties it first and reads the new versions.
     */
    public static function updated(): void
    {
        try {
            if (!function_exists('wp_clean_plugins_cache')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            wp_clean_plugins_cache(\false);
            self::look();
        } catch (\Throwable $failure) {
            try {
                CoreServices::instance()->log->error('tuurio-id.other-plugins.failed', array('failure' => $failure::class));
            } catch (\Throwable $unlogged) {
                // Nothing else can be done; the next hourly run looks again.
                unset($unlogged);
            }
        }
    }
    /**
     * Stores and compares the versions of the detected plugins; nothing is pending, so nothing is sent.
     *
     * @param array<int|string, array{name: string, version: string, approved: string|null}>|null $found The
     *        detected plugins as {@see Detection::found()} returns them, or null to detect them now.
     *
     * @return array{first: int, reminded: int} How many plugins were mailed for the first time for
     *                                          their version, and how many were reminded of: always none.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function look(?array $found = null): array
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state() || is_multisite() && !is_main_site()) {
            return array('first' => 0, 'reminded' => 0);
        }
        $plugins = array();
        foreach ($found ?? \TuurioId\WordPress\OtherPlugins\Detection::found() as $id => $plugin) {
            $plugins[$id] = array('version' => $plugin['version'], 'pending' => \false, 'name' => $plugin['name'], 'approved' => (string) $plugin['approved']);
        }
        return $core->extension_versions->look(
            $plugins,
            home_url('/'),
            AdminPages::url(AdminPages::OTHER_PLUGINS),
            // The core asks for the day only for a pending version, of which there is none.
            static fn(int $time): string => gmdate('Y-m-d', $time)
        );
    }
}

<?php

/**
 * Which tabs of other plugins an administrator has saved once: "Please have a look once".
 *
 * Use cases UC-03 and UC-WP-002. Requirement ANF-WP-211 (when a plugin with a tab of its own becomes
 * active for the first time, its tab says calmly "Please have a look once" until an administrator has
 * saved the tab once; that is no open decision) and ANF-WP-502 (g) (replaced by that general rule).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Plugin;
/**
 * Keeps the identifiers of the plugins whose tab was saved, in an option of the installation (a network
 * option in a network, ANF-WP-112), removed with the plugin's data by its prefix.
 *
 * Example: `if ( ! TabsSeen::seen( $id ) ) { echo 'Please have a look once'; }`
 */
final class TabsSeen
{
    /**
     * The option with the identifiers.
     */
    public const OPTION = Plugin::PREFIX . '_other_plugin_tabs_seen';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether the tab of a plugin was saved once.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return bool True once an administrator has saved its tab.
     */
    public static function seen(string $id): bool
    {
        $stored = get_site_option(self::OPTION, array());
        return is_array($stored) && in_array($id, $stored, \true);
    }
    /**
     * Records that the tab of a plugin was saved; after the form of its tab was handled.
     *
     * @param string $id The identifier of the plugin; an empty text records nothing.
     */
    public static function mark(string $id): void
    {
        if ('' === $id || self::seen($id)) {
            return;
        }
        $stored = get_site_option(self::OPTION, array());
        $stored = is_array($stored) ? array_values(array_filter($stored, 'is_string')) : array();
        $stored[] = $id;
        update_site_option(self::OPTION, $stored);
    }
}

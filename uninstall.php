<?php

namespace TuurioIdVendor;

/**
 * Removal of the plugin: deletes every piece of its data.
 *
 * Use case UC-05. Requirements ANF-WP-407 (3) (removing the plugin through WordPress deletes every
 * piece of its data through `uninstall.php`, which checks `WP_UNINSTALL_PLUGIN`) and ANF-KERN-629 (every
 * session through Tuurio ends before the data are deleted; website accounts stay). WordPress runs this
 * file without loading the plugin, once for the whole installation, also in a network.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
\defined('WP_UNINSTALL_PLUGIN') || exit;
// The plugin's code needs PHP 8.2; on an older version it cannot run, and the handbook describes how
// to delete the data by hand (ANF-KERN-606).
if (\version_compare((string) \phpversion(), '8.2', '<')) {
    return;
}
if (\is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
\TuurioId\WordPress\PluginLifecycle::uninstall();

<?php

namespace TuurioIdVendor;

/**
 * Plugin Name:          Tuurio ID – Passkey Login, SSO & 2FA
 * Description:          WordPress login with Tuurio ID and support for other plugins.
 * Version:              1.3.0
 * Requires at least:    7.0
 * Requires PHP:         8.2
 * Author:               Tuurio
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          tuurio-id-passkey-login-sso-2fa
 * Network:              true
 * WC requires at least: 11.1
 * WC tested up to:      11.2
 *
 * Main file of the plugin. Use cases UC-40 and UC-04; requirements ANF-WP-409 (header: minimum
 * versions of WordPress and PHP, licence, text domain), ANF-WP-112 (1) (`Network: true`: in a network
 * the plugin is activated for the whole network only), ANF-WP-510 (the two header lines another plugin
 * reads there: the newest tested version and the oldest supported major version of that plugin, the
 * previous one after ANF-WP-415, both from its entry in the building block of other plugins) and ANF-KERN-606 (below PHP 8.2 the plugin loads
 * nothing and says which version it needs). It loads the class map of the package, which holds the
 * core, the binding and the bundled libraries, and hands over to the binding.
 *
 * This file must stay readable for old PHP versions, so that the check of the version can speak:
 * it uses no syntax newer than PHP 5.6 and loads no other file of the plugin before the check.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
\defined('ABSPATH') || exit;
if (\version_compare((string) \phpversion(), '8.2', '<')) {
    add_action('admin_notices', function () {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>' . esc_html__('Tuurio ID isn\'t running because this site uses a PHP version older than 8.2. Ask your hosting provider to update PHP to 8.2 or later.', 'tuurio-id-passkey-login-sso-2fa') . '</p></div>';
        }
    });
    return;
}
if (\is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
\TuurioId\WordPress\Plugin::boot(__FILE__);

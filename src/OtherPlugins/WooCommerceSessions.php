<?php

/**
 * Signing out through "My account" of WooCommerce.
 *
 * Use case UC-13. Requirements ANF-WP-507 (signing out through "My account" of WooCommerce leads to the
 * core's question as well; the plugin hooks in before WooCommerce) and ANF-WP-215 (a development of its
 * own for the entry of WooCommerce, in the building block "other plugins").
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\SessionHooks;
/**
 * Runs the core's sign-out before WooCommerce's own.
 *
 * WooCommerce 11.2.1 signs out on its endpoint `customer-logout` in `wc_template_redirect()` with the
 * nonce `customer-logout`, calls `wp_logout()` and redirects itself (`includes/wc-template-functions.php`
 * lines 48 to 53, hooked into `template_redirect` with priority 10 on line 94); the plugin runs the core
 * before it with priority 9 ({@see SessionHooks::sign_out_before_host()}) and redirects on `wp_logout`
 * ({@see SessionHooks::after_logout()}).
 *
 * Example: `WooCommerceSessions::register();`
 */
final class WooCommerceSessions
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hook; called by {@see SessionHooks::register()} through {@see Additions::sessions()}.
     */
    public static function register(): void
    {
        add_action('template_redirect', array(self::class, 'sign_out_on_woocommerce'), 9, 0);
    }
    /**
     * Runs the core's sign-out before WooCommerce's own on the endpoint `customer-logout`; hooked into
     * `template_redirect` before WooCommerce (ANF-WP-507).
     */
    public static function sign_out_on_woocommerce(): void
    {
        global $wp;
        if (!$wp instanceof \WP || !isset($wp->query_vars['customer-logout'])) {
            return;
        }
        $nonce = isset($_REQUEST['_wpnonce']) && is_string($_REQUEST['_wpnonce']) ? sanitize_key(wp_unslash($_REQUEST['_wpnonce'])) : '';
        if ('' !== $nonce && \false !== wp_verify_nonce($nonce, 'customer-logout')) {
            SessionHooks::sign_out_before_host();
        }
    }
}

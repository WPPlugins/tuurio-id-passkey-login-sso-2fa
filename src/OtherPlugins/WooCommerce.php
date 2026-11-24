<?php

/**
 * Compatibility of the plugin with WooCommerce's order storage.
 *
 * Use cases UC-01 and UC-04. Requirement ANF-WP-510 (the plugin declares in `before_woocommerce_init`
 * that it is compatible with the High-Performance Order Storage, so that WooCommerce lets it be
 * switched on while the plugin is active; no access to orders except through WooCommerce) and
 * ANF-WP-506 with UC-WP-001 (the plugin never sets WooCommerce's confirmation of an e-mail address;
 * earlier guest orders are assigned only by WooCommerce after its own confirmation).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use Automattic\WooCommerce\Utilities\FeaturesUtil;
use TuurioId\WordPress\PluginLifecycle;
/**
 * Declares the compatibility with the order storage.
 *
 * The declaration is true because the plugin neither reads nor writes orders: it signs people in to
 * their accounts, and WooCommerce alone assigns earlier guest orders to an account after the
 * customer confirmed the address with WooCommerce's own link (ANF-WP-510, UC-WP-001). A code check in
 * the tests keeps it that way. Without WooCommerce nothing happens.
 */
final class WooCommerce
{
    /**
     * The feature of WooCommerce for the High-Performance Order Storage.
     */
    public const ORDER_STORAGE_FEATURE = 'custom_order_tables';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the declaration to the event WooCommerce reads it in.
     */
    public static function register(): void
    {
        add_action('before_woocommerce_init', array(self::class, 'declare_compatibility'));
    }
    /**
     * Declares the compatibility with the order storage; hooked into `before_woocommerce_init`.
     *
     * WooCommerce takes the declaration only while it runs this event; without WooCommerce nothing
     * happens.
     */
    public static function declare_compatibility(): void
    {
        if (class_exists(FeaturesUtil::class)) {
            FeaturesUtil::declare_compatibility(self::ORDER_STORAGE_FEATURE, PluginLifecycle::main_file(), \true);
        }
    }
}

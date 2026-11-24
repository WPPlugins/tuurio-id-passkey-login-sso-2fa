<?php

/**
 * The one list of the taken-over registration families and of the marks of an own registration.
 *
 * Use cases UC-03 and UC-10. Requirements ANF-WP-511 (the families: WooCommerce with the plugins that hand
 * their form to WooCommerce, WordPress, BuddyPress) and ANF-WP-211 (the marks of an own registration:
 * callbacks on the hooks of a registration, roles and taxonomies for users that are not WordPress's);
 * the diagnosis, the recorder of accounts and the families read the same list.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
/**
 * Names the families, the plugin folders and the roles and taxonomies that belong to them.
 */
final class Families
{
    /**
     * Hooks of a registration whose callbacks mark an own registration (ANF-WP-211).
     *
     * @var list<string>
     */
    public const REGISTRATION_HOOKS = array('register_form', 'register_post', 'registration_errors', 'user_register', 'woocommerce_register_form', 'woocommerce_register_post', 'woocommerce_registration_errors', 'woocommerce_process_registration_errors', 'woocommerce_new_customer_data', 'woocommerce_created_customer', 'wpmu_validate_user_signup');
    /**
     * Plugin folders whose registration is taken over, with the name of their family.
     *
     * Dokan hands its vendor form to WooCommerce's registration, so it belongs to WooCommerce's family.
     *
     * @var array<string, string>
     */
    public const FOLDERS = array('woocommerce' => 'WooCommerce', 'dokan-lite' => 'WooCommerce', 'buddypress' => 'BuddyPress');
    /**
     * Roles of WordPress itself.
     *
     * @var list<string>
     */
    public const WORDPRESS_ROLES = array('administrator', 'editor', 'author', 'contributor', 'subscriber');
    /**
     * Roles the plugins of the taken-over families give.
     *
     * Sources: WooCommerce 11.3.0 `includes/class-wc-install.php` (`customer`, `shop_manager`); Dokan Lite
     * 5.3.4 `includes/Install/Installer.php:174-199` (`seller`, `vendor_staff`).
     *
     * @var list<string>
     */
    public const FAMILY_ROLES = array('customer', 'shop_manager', 'seller', 'vendor_staff');
    /**
     * Taxonomies for users of the taken-over families (BuddyPress 14.5.4: member types).
     *
     * @var list<string>
     */
    public const FAMILY_TAXONOMIES = array('bp_member_type');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether a plugin folder belongs to a taken-over family.
     *
     * @param string $folder The plugin folder.
     *
     * @return bool True for WooCommerce, Dokan and BuddyPress.
     */
    public static function taken_over(string $folder): bool
    {
        return isset(self::FOLDERS[$folder]);
    }
}

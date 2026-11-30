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
     * The marks in code of each family, as the entries of its plugins name them (ANF-WP-215): the
     * beginnings of the hooks, functions and classes of the plugins of the family, which the check of
     * the building block's boundary searches for (ANF-KERN-728). The registration of WordPress is
     * WordPress itself and has no family here.
     *
     * @var array<string, list<string>>
     */
    public const IDENTIFIERS = array('WooCommerce' => array('woocommerce_', 'wc_', 'WC_', '\WooCommerce', 'dokan_', 'WeDevs_Dokan'), 'BuddyPress' => array('bp_', 'BP_'));
    /**
     * The entry point of the website whose accounts the plugins of a family create, by family
     * ({@see \TuurioId\WordPress\EntryPointList}).
     *
     * @var array<string, string>
     */
    public const ENTRY_POINTS = array('WooCommerce' => self::WOOCOMMERCE_ENTRY, 'BuddyPress' => self::BUDDYPRESS_ENTRY);
    /**
     * The entry point of the shop's forms: "My account", the checkout and the order confirmation.
     */
    public const WOOCOMMERCE_ENTRY = 'woocommerce';
    /**
     * The entry point of the community's registration form, whose accounts that plugin creates
     * (ANF-WP-511).
     */
    public const BUDDYPRESS_ENTRY = 'buddypress';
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
     * @return bool True for a folder of {@see self::FOLDERS}.
     */
    public static function taken_over(string $folder): bool
    {
        return isset(self::FOLDERS[$folder]);
    }
    /**
     * Returns the family of a detected plugin.
     *
     * @param string $id The identifier of the plugin: the slug of its entry, or its folder behind
     *                   {@see Detection::TAKEN_OVER}.
     *
     * @return string|null The name of the family, a value of {@see self::FOLDERS}, or null.
     */
    public static function family_of(string $id): ?string
    {
        if (str_starts_with($id, \TuurioId\WordPress\OtherPlugins\Detection::TAKEN_OVER)) {
            return self::FOLDERS[substr($id, strlen(\TuurioId\WordPress\OtherPlugins\Detection::TAKEN_OVER))] ?? null;
        }
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$id]['files'] ?? array() as $file) {
            $family = self::FOLDERS[(string) strtok($file, '/')] ?? null;
            if (null !== $family) {
                return $family;
            }
        }
        return null;
    }
    /**
     * Returns the identifiers an earlier version gave the plugins of the families, with the identifier
     * used now (ANF-KERN-627): before every plugin got an entry, a plugin of a family was named by its
     * folder behind {@see Detection::TAKEN_OVER}; now a plugin with an entry is named by the slug of its
     * entry, as {@see \TuurioId\WordPress\OtherPluginNotices::found()} does.
     *
     * @return array<string, string> By earlier identifier: the slug of the entry.
     */
    public static function earlier_identifiers(): array
    {
        $renamed = array();
        foreach (array_keys(self::FOLDERS) as $folder) {
            $slug = \TuurioId\WordPress\OtherPlugins\KnownPlugins::slug_of_folder($folder);
            if (null !== $slug) {
                $renamed[\TuurioId\WordPress\OtherPlugins\Detection::TAKEN_OVER . $folder] = $slug;
            }
        }
        return $renamed;
    }
    /**
     * Tells whether the registration of a family's plugin is taken over now: the plugin is active on
     * this site or in the whole network ({@see KnownPlugins::active_files()}), and the website reports
     * the entry point of its family with the accounts created by the other plugin (ANF-WP-511).
     *
     * @param string $folder The plugin's folder, a key of {@see self::FOLDERS}.
     *
     * @return bool True while its form offers the registration that is taken over.
     */
    public static function offered(string $folder): bool
    {
        $family = self::FOLDERS[$folder] ?? null;
        if (null === $family) {
            return \false;
        }
        $active = \false;
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::active_files() as $candidate) {
            if (str_starts_with($candidate, $folder . '/')) {
                $active = \true;
                break;
            }
        }
        if (!$active) {
            return \false;
        }
        foreach ((new \TuurioId\WordPress\EntryPointList())->entryPoints() as $point) {
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
            if (self::ENTRY_POINTS[$family] === $point->id && $point->roleByExtension) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether a detected plugin needs the confirmation of its entry points although its version
     * is approved: it belongs to a family whose registration is taken over now (ANF-WP-502 (g),
     * ANF-WP-217: a plugin of group (a) needs no decision unless another requirement asks for one).
     *
     * @param string $id The identifier of the plugin.
     *
     * @return bool True for a plugin of a family whose form is offered now.
     */
    public static function needs_confirmation(string $id): bool
    {
        if (str_starts_with($id, \TuurioId\WordPress\OtherPlugins\Detection::TAKEN_OVER)) {
            return \true;
        }
        if (null === self::family_of($id)) {
            return \false;
        }
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$id]['files'] ?? array() as $file) {
            if (self::offered((string) strtok($file, '/'))) {
                return \true;
            }
        }
        return \false;
    }
}

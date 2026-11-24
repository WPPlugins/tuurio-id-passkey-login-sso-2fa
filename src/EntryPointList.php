<?php

/**
 * The entry points of the website for the core: where a sign-in with the sign-in service can begin.
 *
 * Use cases UC-02 and UC-10. Requirements ANF-KERN-144 (the entry point is bound to the sign-in at its
 * start), ANF-KERN-607 (settings per entry point) and ANF-WP-102 (accounts the plugin creates from the
 * entry point of WooCommerce get `customer`, the others WordPress's `default_role`).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
use TuurioId\WordPress\Pages\Markup;
/**
 * Reports the entry points that exist on the website right now and reads the one a form of the plugin
 * names.
 *
 * Up to three entry points exist: the sign-in of WordPress; the registration form while the registration
 * is on (not in a network, where `wp-signup.php` takes its place), BuddyPress's while BuddyPress takes the
 * registration over, otherwise WordPress's; and the sign-in and registration forms of WooCommerce while it
 * is active. A form of the plugin names its entry point in the field
 * {@see self::FIELD}; only an entry point reported at that moment is passed on, so a form cannot name one
 * the website does not have (ANF-KERN-144). The entry point is no protection, which the settings say
 * (ANF-KERN-607).
 */
final class EntryPointList implements EntryPoints
{
    /**
     * The entry point of WordPress's own sign-in.
     */
    public const WORDPRESS = 'wordpress';
    /**
     * The entry point of WordPress's own registration form (`wp-login.php?action=register`), whose accounts
     * WordPress creates (ANF-WP-511).
     */
    public const WORDPRESS_REGISTRATION = 'wordpress-registration';
    /**
     * The entry point of BuddyPress's registration form, whose accounts BuddyPress creates (ANF-WP-511).
     */
    public const BUDDYPRESS = 'buddypress';
    /**
     * The entry point of WooCommerce's forms: "My account", the checkout and the order confirmation.
     */
    public const WOOCOMMERCE = 'woocommerce';
    /**
     * Name of the hidden field with which a form of the plugin names its entry point.
     */
    public const FIELD = 'tuurio-id-entry';
    /**
     * {@inheritDoc}
     *
     * The entry point of WooCommerce admits at once and gives `customer`, as WooCommerce's own registration
     * does; only while no site defines that role does it follow the area (ANF-WP-102). A `customer` that
     * gives backend access is not replaced by another role: the core then creates no account, puts the
     * person into the waiting room and tells the administrators (ANF-KERN-116).
     * While WooCommerce or Dokan offers a registration form, WooCommerce creates the accounts of this entry
     * point itself, with its role, fields and consents (ANF-WP-511, variant F); the core then sends the
     * person back into the form instead of creating an account (ANF-KERN-144).
     */
    public function entryPoints(): array
    {
        $points = array(new EntryPointInfo(self::WORDPRESS, __('Sign-in of WordPress', 'tuurio-id-passkey-login-sso-2fa'), \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        if (\TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::registers()) {
            // BuddyPress takes WordPress's registration over and creates the account at its activation (ANF-WP-511).
            $points[] = new EntryPointInfo(self::BUDDYPRESS, __('BuddyPress: registration', 'tuurio-id-passkey-login-sso-2fa'), \TuurioId\WordPress\Plugin::ACCOUNT_POOL, null, null, \true, \TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::facts());
        } elseif (!is_multisite() && get_option('users_can_register')) {
            // WordPress creates the account with its role and the fields of other plugins (ANF-WP-511).
            $points[] = new EntryPointInfo(self::WORDPRESS_REGISTRATION, __('Registration of WordPress', 'tuurio-id-passkey-login-sso-2fa'), \TuurioId\WordPress\Plugin::ACCOUNT_POOL, null, null, \true, \TuurioId\WordPress\Registrations\WordPressRegistration::facts());
        }
        if (self::woocommerce_active()) {
            $customer = null === \TuurioId\WordPress\Roles::role_gives_backend_access('customer') ? null : 'customer';
            $points[] = new EntryPointInfo(self::WOOCOMMERCE, __('WooCommerce: My account and checkout', 'tuurio-id-passkey-login-sso-2fa'), \TuurioId\WordPress\Plugin::ACCOUNT_POOL, null === $customer ? null : \true, $customer, self::woocommerce_registers(), self::woocommerce_registers() ? \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::facts() : array());
        }
        return $points;
    }
    /**
     * Reads the entry point a submitted form of the plugin names.
     *
     * @return string|null The identifier, or null if the form names none or one the website does not
     *                     report now.
     */
    public static function posted(): ?string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read after the form's nonce was checked; the value only chooses among the reported entry points.
        $entry = isset($_POST[self::FIELD]) && is_string($_POST[self::FIELD]) ? sanitize_key(wp_unslash($_POST[self::FIELD])) : '';
        if ('' === $entry) {
            return null;
        }
        foreach ((new self())->entryPoints() as $point) {
            if ($point->id === $entry) {
                return $entry;
            }
        }
        return null;
    }
    /**
     * Returns the hidden field with which a form names its entry point.
     *
     * @param string $entry The entry point, one of the constants of this class.
     *
     * @return string The markup.
     */
    public static function field(string $entry): string
    {
        return Markup::hidden(self::FIELD, $entry);
    }
    /**
     * Tells whether a registration form of WooCommerce's family exists: on "My account", at the checkout,
     * or Dokan's vendor registration (R1 of ANF-WP-511).
     *
     * @return bool True if one is switched on.
     */
    private static function woocommerce_registers(): bool
    {
        return 'yes' === get_option('woocommerce_enable_myaccount_registration') || 'yes' === get_option('woocommerce_enable_signup_and_login_from_checkout') || class_exists('WeDevs_Dokan', \false);
    }
    /**
     * Tells whether WooCommerce is active.
     *
     * @return bool True while WooCommerce is loaded.
     */
    private static function woocommerce_active(): bool
    {
        return class_exists(\WooCommerce::class, \false);
    }
}

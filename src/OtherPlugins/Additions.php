<?php

/**
 * The connection points through which the general parts of the plugin reach the developments of
 * their own for other plugins.
 *
 * Use cases UC-03, UC-10, UC-12, UC-40 and UC-WP-002. Requirements ANF-KERN-728 and ANF-WP-215 (what
 * the plugin knows about another plugin and does for it lies in the building block "other plugins";
 * developments for one plugin hang on its entry; outside the building block no part of the program
 * names another plugin), ANF-WP-202 (caches), ANF-WP-415 and ANF-WP-501 (checks of the diagnosis),
 * ANF-WP-509 (capabilities other plugins give for the frontend) and ANF-WP-511 (entry points of taken-over
 * registrations).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\PasswordGuard;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\Roles;
/**
 * Names, for each connection point of a general part, what the developments of this building block
 * add there; the general part asks here and names no other plugin itself.
 *
 * Every addition belongs to the entry of one plugin ({@see KnownPlugins::PLUGINS}, `standard` false)
 * and does nothing while that plugin is not active. The lists keep the order in which the general
 * parts registered the same hooks before, so that every hook runs in the same order as without this
 * class between.
 *
 * Example: `array( ...Additions::MODULES_BEFORE_KEPT_SIGN_IN, KeptSignIn::class )`
 */
final class Additions
{
    /**
     * Modules registered right before the kept sign-in of the registrations: the declaration for the
     * order storage of the shop entry (ANF-WP-510).
     *
     * @var list<class-string>
     */
    public const MODULES_BEFORE_KEPT_SIGN_IN = array(\TuurioId\WordPress\OtherPlugins\WooCommerce::class);
    /**
     * Modules registered right before the registration of WordPress: the taken-over registration of the
     * shop entry (ANF-WP-511).
     *
     * @var list<class-string>
     */
    public const MODULES_BEFORE_WORDPRESS_REGISTRATION = array(\TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::class);
    /**
     * Modules registered right after the registration of WordPress: the taken-over registration of the
     * community entry, which replaces the one of WordPress (ANF-WP-511).
     *
     * @var list<class-string>
     */
    public const MODULES_AFTER_WORDPRESS_REGISTRATION = array(\TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::class);
    /**
     * Capabilities that other plugins give every role for the frontend only and whose effect is
     * checked, so that they give no access to the backend (ANF-WP-509, ANF-WP-101).
     *
     * Wordfence gives the three capabilities below to every role when it is installed and when it adds
     * passkeys (Wordfence 9.1.1, `modules/login-security/classes/controller/wordfencels.php`, `install()`,
     * and `controller/permissions.php`, `install()`). They only let an account set up two-factor sign-in
     * and passkeys for itself on Wordfence's own page; that page lies in the backend, but the capability
     * itself opens nothing there.
     *
     * Without these entries every role counts as one with backend access on a website with Wordfence,
     * subscribers and customers included, and no account can be created. Wordfence's capabilities that
     * act on others (`wf2fa_manage_settings` and `wfls_manage_passkey_others`) are not listed and keep
     * counting as backend access.
     *
     * @var list<string>
     */
    public const FRONTEND_ONLY_CAPABILITIES = array('wf2fa_activate_2fa_self', 'wfls_show_login_security', 'wfls_manage_passkey_self');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the developments for the sign-in forms of other plugins; called by
     * {@see \TuurioId\WordPress\LoginPage::register()} after its own hooks.
     */
    public static function login_page(): void
    {
        \TuurioId\WordPress\OtherPlugins\WooCommerceForms::register();
    }
    /**
     * Registers the developments for signing out through other plugins; called by
     * {@see \TuurioId\WordPress\SessionHooks::register()} in place of its own hook for them.
     */
    public static function sessions(): void
    {
        \TuurioId\WordPress\OtherPlugins\WooCommerceSessions::register();
    }
    /**
     * Registers the developments for the account pages of other plugins; called by
     * {@see \TuurioId\WordPress\ProfileFields::register()} after its own hooks.
     */
    public static function profile(): void
    {
        \TuurioId\WordPress\OtherPlugins\WooCommerceProfile::register();
    }
    /**
     * Registers the developments for the ways in of other plugins; called by
     * {@see \TuurioId\WordPress\PasswordGuard::register()} after its hook on `wpmu_validate_user_signup`.
     *
     * The registration of BuddyPress is checked as a sign-up of a network
     * ({@see \TuurioId\WordPress\PasswordGuard::network_signup()}). BuddyBoss Platform offers a
     * support access per account, switched off for accounts that may not use their own credentials
     * ({@see \TuurioId\WordPress\PasswordGuard::other_plugin_way()}); BuddyBoss Platform is not
     * installed on the test website: the name of the filter `bb_support_access_allow_login` and its
     * arguments are not confirmed by a vendor source. The ways of WooCommerce are guarded by
     * {@see WooCommerceGuard}.
     */
    public static function password_guard(): void
    {
        add_filter('bp_core_validate_user_signup', array(PasswordGuard::class, 'network_signup'), \PHP_INT_MAX);
        add_filter('bb_support_access_allow_login', array(PasswordGuard::class, 'other_plugin_way'), \PHP_INT_MAX, 3);
        \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::register();
    }
    /**
     * Tells whether a registration of another plugin that is checked as a sign-up of a network began
     * through Tuurio in this browser (ANF-WP-511).
     *
     * @return bool True while a sign-in through Tuurio is kept for that form.
     */
    public static function sign_up_begun(): bool
    {
        return null !== \TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::begun();
    }
    /**
     * Lets another plugin's form "lost password" end with its own confirmation after the core refused
     * the reset (ANF-WP-504); ends the request where such a form was sent.
     */
    public static function refused_reset(): void
    {
        \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::refused_reset();
    }
    /**
     * Revokes the keys other plugins gave an account, on every site (ANF-WP-505).
     *
     * @param int $user_id The account.
     *
     * @return int How many keys were revoked.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function revoke_keys(int $user_id): int
    {
        return \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::delete_api_keys($user_id);
    }
    /**
     * Counts the keys other plugins gave an account, on every site (ANF-WP-505).
     *
     * @param int $user_id The account.
     *
     * @return int The number.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public static function count_keys(int $user_id): int
    {
        return \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::count_api_keys($user_id);
    }
    /**
     * Returns the warning of the page that links an account with application passwords or keys of
     * other plugins (ANF-WP-505 (3) and (4)).
     *
     * @return string The warning as plain text, to be escaped where shown.
     */
    public static function linking_warning(): string
    {
        return \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::linking_warning_text();
    }
    /**
     * Forgets what the developments for the sign-in forms did in this request; called by
     * {@see \TuurioId\WordPress\LoginPage::reset()}.
     */
    public static function reset(): void
    {
        \TuurioId\WordPress\OtherPlugins\WooCommerceForms::reset();
    }
    /**
     * Returns the account page a person without backend access lands on after signing in, if a plugin
     * of the list has one (ANF-KERN-312): "My account" of the shop entry.
     *
     * @return string|null The address, or null where no active plugin offers one.
     */
    public static function account_landing(): ?string
    {
        if (function_exists('wc_get_page_permalink')) {
            $account = wc_get_page_permalink('myaccount', home_url('/'));
            if ('' !== $account) {
                return $account;
            }
        }
        return null;
    }
    /**
     * Tells the caches of other plugins not to keep the current page (ANF-WP-202): the action of
     * LiteSpeed Cache, `litespeed_control_set_nocache`. LiteSpeed Cache is not part of the test
     * installation, so its support for the action is not tested.
     */
    public static function no_cache(): void
    {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The interface of LiteSpeed Cache.
        do_action('litespeed_control_set_nocache', 'tuurio-id: sign-in page');
    }
    /**
     * Returns the checks of the diagnosis that follow the check of WordPress's version: the versions of
     * the entries that name an oldest one (ANF-WP-415) and the templates of the shop entry (ANF-WP-501).
     *
     * @return list<HostDiagnosisCheck> The checks, in their order.
     */
    public static function checks_after_versions(): array
    {
        return array(...\TuurioId\WordPress\OtherPlugins\EntryVersionsCheck::all(), new \TuurioId\WordPress\OtherPlugins\WooCommerceTemplatesCheck());
    }
    /**
     * Returns where the properties of the registration of an entry point of another plugin stand in the
     * code (ANF-WP-511 (5)), for the settings to show apart from its sentences.
     *
     * @param string $entry_id The identifier of the entry point.
     *
     * @return list<string> The references; empty for an entry point of no other plugin.
     */
    public static function sources_of(string $entry_id): array
    {
        return match ($entry_id) {
            \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY => \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::sources(),
            \TuurioId\WordPress\OtherPlugins\Families::BUDDYPRESS_ENTRY => \TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::sources(),
            default => array(),
        };
    }
    /**
     * Returns the entry point of a plugin that takes the registration of WordPress over while it
     * registers, whose accounts that plugin creates (ANF-WP-511).
     *
     * @return EntryPointInfo|null The entry point, or null while no plugin takes the registration over.
     */
    public static function registration_entry_point(): ?EntryPointInfo
    {
        if (!\TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::registers()) {
            return null;
        }
        $describe = did_action('init') > 0;
        return new EntryPointInfo(\TuurioId\WordPress\OtherPlugins\Families::BUDDYPRESS_ENTRY, $describe ? __('BuddyPress: registration', 'tuurio-id-passkey-login-sso-2fa') : \TuurioId\WordPress\OtherPlugins\Families::BUDDYPRESS_ENTRY, Plugin::ACCOUNT_POOL, null, null, \true, $describe ? \TuurioId\WordPress\OtherPlugins\BuddyPressRegistration::facts() : array());
    }
    /**
     * Returns the further entry points of active plugins: the forms of the shop entry, "My account",
     * the checkout and the order confirmation.
     *
     * The entry point of the shop admits at once and gives `customer`, as the shop's own registration
     * does; only while no site defines that role does it follow the area (ANF-WP-102). A `customer` that
     * gives backend access is not replaced by another role: the core then creates no account, puts the
     * person into the waiting room and tells the administrators (ANF-KERN-116). While the shop or Dokan
     * offers a registration form, the shop creates the accounts of this entry point itself, with its role,
     * fields and consents (ANF-WP-511, variant F); the core then sends the person back into the form
     * instead of creating an account (ANF-KERN-144). While neither offers one, the shop decides that no
     * new customer comes in: the entry point opens no new accounts, and a person without one gets the
     * fixed message (ANF-WP-502 (i)). One entry point serves "My account" and the checkout, so one
     * switch on is enough for both.
     *
     * @return list<EntryPointInfo> The entry points.
     */
    public static function entry_points(): array
    {
        if (!class_exists(\WooCommerce::class, \false)) {
            return array();
        }
        $customer = null === Roles::role_gives_backend_access('customer') ? null : 'customer';
        $registers = self::shop_registers();
        $describe = did_action('init') > 0;
        return array(new EntryPointInfo(\TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY, $describe ? __('WooCommerce: My account and checkout', 'tuurio-id-passkey-login-sso-2fa') : \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY, Plugin::ACCOUNT_POOL, null === $customer ? null : \true, $customer, $registers, $describe && $registers ? \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::facts() : array(), $registers));
    }
    /**
     * Tells whether the shop or Dokan offers a registration form now: "My account", the checkout or the
     * vendor registration of Dokan (ANF-WP-502 (e), (i)).
     *
     * @return bool True while new customers can register in the shop.
     */
    public static function shop_registers(): bool
    {
        return 'yes' === get_option('woocommerce_enable_myaccount_registration') || 'yes' === get_option('woocommerce_enable_signup_and_login_from_checkout') || class_exists('WeDevs_Dokan', \false);
    }
    /**
     * Returns the examples of plugins with a registration of their own the settings name: the plugins of
     * the shop's family, from their entries.
     *
     * @return string The names, joined by "or", for example `WooCommerce or Dokan`.
     */
    public static function registration_examples(): string
    {
        $names = array();
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries() as $slug => $entry) {
            if ('WooCommerce' === \TuurioId\WordPress\OtherPlugins\Families::family_of($slug)) {
                $names[] = $entry['name'];
            }
        }
        /* translators: Joins the names of two plugins, for example "WooCommerce or Dokan". */
        return implode(__(' or ', 'tuurio-id-passkey-login-sso-2fa'), $names);
    }
}

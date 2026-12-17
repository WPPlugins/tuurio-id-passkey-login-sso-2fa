<?php

/**
 * Two fields of an entry of the list of known plugins: where its settings are, and the calm sentence
 * on how it overlaps with the sign-in.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-215 (the place of the settings of the plugin in the
 * administration, per kind of intervention, read in the source with its version, and the sentence on the
 * overlap for the overview, calm, without a warning, per state of the switch; both may be empty, then the
 * link is left out; for the plugins in the test scope of the release they are filled) and ANF-WP-211 (the
 * overview links the settings of the plugin where the entry names them).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
/**
 * Keeps the two fields apart from {@see KnownPluginList}, keyed by the same slug, so that the list keeps
 * its shape for every entry while only the entries in the test scope carry the fields.
 *
 * Example: `$link = KnownPluginPlaces::settings( 'woocommerce' );`
 */
final class KnownPluginPlaces
{
    /**
     * The place of the settings, relative to the administration, by slug.
     *
     * WooCommerce 11.2.1: the options of the registration (`woocommerce_enable_myaccount_registration`,
     * `woocommerce_enable_signup_and_login_from_checkout`) stand in the tab "Accounts & Privacy" of its
     * settings (includes/admin/settings/class-wc-settings-accounts.php:26 `$this->id = 'account'`, :104 and :113).
     */
    private const SETTINGS = array('woocommerce' => 'admin.php?page=wc-settings&tab=account');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the address of the settings of a known plugin.
     *
     * @param string $slug The plugin's slug.
     *
     * @return string|null The absolute address in the administration, or null if the entry names none.
     */
    public static function settings(string $slug): ?string
    {
        $path = self::SETTINGS[$slug] ?? null;
        return null === $path ? null : admin_url($path);
    }
    /**
     * Describes the two shop forms and the optional exception to their shared sign-in (ANF-WP-502, ANF-WP-217).
     *
     * @param string $slug    The plugin identifier.
     * @param string $service The configured name of the sign-in service.
     *
     * @return array<string, string> The translated texts for the shop, empty for other plugins.
     */
    public static function shop_guide(string $slug, string $service): array
    {
        if ('woocommerce' !== $slug) {
            return array();
        }
        return array(
            'details' => __('How the shop creates accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'title' => __('How customers log in to your shop', 'tuurio-id-passkey-login-sso-2fa'),
            'account' => __('My account', 'tuurio-id-passkey-login-sso-2fa'),
            'account_body' => __('Returning customers log in here to see their orders. New customers can create an account if the shop allows it.', 'tuurio-id-passkey-login-sso-2fa'),
            'checkout' => __('Checkout', 'tuurio-id-passkey-login-sso-2fa'),
            'checkout_body' => __('Depending on the shop settings, customers can log in or create an account when ordering. Guest orders are unaffected.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'link' => sprintf(__('Customers can log in with %1$s. When they register this way, WooCommerce creates the customer account and the plugin links it to %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            'pause' => __('Separate shop login', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'effect' => sprintf(__('Linked customers can still use %1$s on the WordPress login page. Their WordPress password stays disabled.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'paused' => sprintf(__('The approval rule below applies again when you offer %1$s in these forms and the shop allows registration.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'parallel' => sprintf(__('If WordPress password login is on, the shop can also accept registrations without %1$s. Those accounts stay unlinked.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            'approval' => __('Approval for new customers', 'tuurio-id-passkey-login-sso-2fa'),
        );
    }
    /**
     * Explains which forms share the choice about new accounts.
     *
     * @param string $slug The plugin identifier.
     *
     * @return string The guidance for this tab, or an empty string.
     */
    public static function account_guidance(string $slug): string
    {
        return 'woocommerce' === $slug ? __('The same rule applies to My account and checkout. Automatic approval skips the manual review.', 'tuurio-id-passkey-login-sso-2fa') : '';
    }
    /**
     * Returns the sentence on the overlap with the sign-in, for the state of the plugin's switch.
     *
     * @param string    $slug    The plugin's slug.
     * @param bool|null $on      The state of the switch: on, off, or null if it could not be read.
     * @param string    $service The name of the sign-in service.
     *
     * @return string The sentence, translated and not escaped; empty if the entry names none.
     */
    public static function overlap(string $slug, ?bool $on, string $service): string
    {
        if ('wordfence' === $slug) {
            /* translators: 1: The name of the sign-in service. */
            return sprintf(__('Wordfence 2FA needs the password check that %1$s skips. Set up a second factor at %1$s for linked accounts.', 'tuurio-id-passkey-login-sso-2fa'), $service);
        }
        if ('user-switching' === $slug) {
            return __('Administrators can switch accounts without logging in again. Limit this permission to people who need it.', 'tuurio-id-passkey-login-sso-2fa');
        }
        if ('woocommerce' !== $slug) {
            return '';
        }
        return match ($on) {
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            \true => sprintf(__('Customers can register in the shop. With %1$s enabled, you can review new accounts before granting access.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            \false => sprintf(__('Shop registration is off. The approval setting for %1$s only takes effect when the shop allows registration.', 'tuurio-id-passkey-login-sso-2fa'), $service),
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            null => sprintf(__('Customers log in to the shop with %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service),
        };
    }
}

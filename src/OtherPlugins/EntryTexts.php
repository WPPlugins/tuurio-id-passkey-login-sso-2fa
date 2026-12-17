<?php

/**
 * The texts the diagnosis, the e-mails and the page "Other plugins" show about other plugins.
 *
 * Use cases UC-03 (steps 2 and 3) and UC-WP-002. Requirements ANF-WP-215 (the texts for the
 * administrator are a field of a plugin's entry and lie in the building block "other plugins"),
 * ANF-WP-211 (per known plugin what it influences and what to do), ANF-KERN-728 (outside the building
 * block no part of the program names another plugin), ANF-WP-416 and ANF-KERN-613 (every text through
 * the translation of WordPress, a note for translators before every text with placeholders).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
/**
 * Holds the texts of the entries (`plugin.<slug>`, `plugin_next.<slug>`) and the texts of the checks of
 * this building block that name a plugin.
 *
 * The diagnosis asks here first ({@see \TuurioId\WordPress\HostDiagnosisTexts::text()}), so that its
 * general texts stay free of the names of other plugins. Placeholder 1 of an entry's text is the
 * plugin's name, 2 the name of the provider; a check's text has the values of its result first and
 * the name of the provider last.
 *
 * Example: `$text = EntryTexts::template( 'plugin.wps-hide-login' );`
 */
final class EntryTexts
{
    /**
     * The key of the next step of each key of this building block whose state asks for one.
     */
    public const NEXT_STEPS = array('woocommerce_templates_without_hooks' => 'next_woocommerce_templates_without_hooks');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the title of a check of this building block on the diagnosis page (ANF-KERN-621).
     *
     * @param string $check The identifier of the check.
     *
     * @return string|null The title, translated and not escaped; null for a check of another part.
     */
    public static function check_title(string $check): ?string
    {
        return match ($check) {
            \TuurioId\WordPress\OtherPlugins\EntryVersionsCheck::ID_PREFIX . 'WOOCOMMERCE' => __('WooCommerce version', 'tuurio-id-passkey-login-sso-2fa'),
            \TuurioId\WordPress\OtherPlugins\WooCommerceTemplatesCheck::ID => __('WooCommerce templates', 'tuurio-id-passkey-login-sso-2fa'),
            default => null,
        };
    }
    /**
     * Returns the translated text of a key with its placeholders unfilled.
     *
     * @param string $key The key.
     *
     * @return string|null The text, or null for a key that is not one of this building block.
     */
    public static function template(string $key): ?string
    {
        switch ($key) {
            case 'shop_registration_tenant':
                /* translators: 1: The address of the administration of the tenant at Tuurio, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('New customers can register in the shop if your organization at %2$s allows self-registration. The plugin cannot check this for you.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_registration_tenant_waiting':
                /* translators: 1: The address of the administration of the tenant at Tuurio, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('New customers can register if your organization at %2$s allows self-registration. Each one then waits for an administrator\'s approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_registration_tenant':
                /* translators: 1: The address of the administration of the tenant at Tuurio, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Check that self-registration is turned on in the Tuurio ID admin dashboard: %1$s', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_registration_tenant_waiting':
                /* translators: 1: The address of the administration of the tenant at Tuurio, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Allow self-registration at Tuurio ID: %1$s. To skip approvals, select "Approve new users automatically" in "Other plugins" → "WooCommerce".', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_not_active':
                return __('WooCommerce is not active, so there is nothing to check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_cache_ignores_cache_control':
                return __('In Cloudflare, switch Automatic Platform Optimization off or bypass the cache for wp-login.php, the account pages and /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_ok':
                /* translators: 1: Name of a theme. */
                return __('The WooCommerce login forms in the %1$s theme support asking for the user\'s email address before the password.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('The %1$s theme overrides WooCommerce login templates (%2$s) and shows the usual form. It still rejects passwords for linked accounts.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('Ask the vendor of the %1$s theme to add the woocommerce_login_form_end hook to the templates (%2$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.woocommerce':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its own login and registration forms on the “My account” page and at checkout. With integration enabled, supported forms offer login or registration with %2$s, and login forms can also ask for an email address first.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.woocommerce':
                return __('On its page under "Other plugins", check whether new customers from its forms are approved automatically or wait for approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.dokan':
            case 'plugin.buddypress':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its own registration form. With the integration on, users can register with %2$s, but linking may need an administrator\'s approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.dokan':
            case 'plugin_next.buddypress':
                return __('On its page under "Other plugins", check whether new accounts from its form are approved automatically or wait for approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.wps-hide-login':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes the address of the login page. At the new address, users can still enter their email address first.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wps-hide-login':
                return __('If the new login address shows the old form or an error page, clear the caches and reload the page. If the problem persists, select “Download report for support” in Diagnostics and email the report to the address on the dashboard.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.all-in-one-wp-security':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can rename the login page, lock out addresses after failed logins and add a CAPTCHA to the login form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.all-in-one-wp-security':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If logins with %2$s fail, check that %1$s does not lock out or block addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.translatepress':
            case 'plugin.wpml':
            case 'plugin.polylang':
                /* translators: 1: Name of a plugin. */
                return __('%1$s adds language prefixes to the addresses of the website. The Tuurio ID plugin keeps its own addresses without a prefix.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.translatepress':
            case 'plugin_next.wpml':
            case 'plugin_next.polylang':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If returning from %2$s fails or shows the wrong language, make sure %1$s does not redirect addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.litespeed-cache':
            case 'plugin.wp-rocket':
            case 'plugin.w3-total-cache':
                /* translators: 1: Name of a plugin. */
                return __('%1$s caches pages. If it supports cache exclusions, the Tuurio ID plugin marks its login pages as unsuitable for caching.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.litespeed-cache':
            case 'plugin_next.wp-rocket':
            case 'plugin_next.w3-total-cache':
                /* translators: 1: Name of a plugin. */
                return __('If the login shows outdated pages or fails, clear the %1$s cache and exclude wp-login.php, the account pages and /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare':
                /* translators: 1: Name of a plugin. */
                return __('%1$s connects the website to Cloudflare. With Automatic Platform Optimization on, Cloudflare caches pages even when told not to.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare':
                return __('Keep Automatic Platform Optimization off, or bypass the Cloudflare cache for wp-login.php, the account pages and /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds two-factor authentication (2FA), a CAPTCHA and lockouts to the WordPress login. Its 2FA needs the password check that %2$s skips.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor at %2$s for the accounts that log in with %2$s. If logins are blocked, check the lockouts in %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.two-factor':
            case 'plugin.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds two-factor authentication (2FA) to the WordPress login. Its 2FA also appears after a login with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.two-factor':
            case 'plugin_next.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('While active, %1$s blocks login with %2$s even for accounts with 2FA off. Set up a second factor at %2$s, then deactivate the other plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.really-simple-security':
            case 'plugin.security-optimizer':
                /* translators: 1: Name of a plugin. */
                return __('%1$s adds security features to WordPress, including its own two-factor authentication (2FA) for login.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.really-simple-security':
            case 'plugin_next.security-optimizer':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If two-factor authentication (2FA) is on in %1$s, set up a second factor at %2$s, then turn off 2FA in the plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare-turnstile':
            case 'plugin.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds a CAPTCHA to the WordPress login form. Login with %2$s does not need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare-turnstile':
            case 'plugin_next.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the login form rejects every attempt or shows no CAPTCHA, turn off the login form CAPTCHA in %1$s. %2$s protects its own login.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ninjafirewall':
                /* translators: 1: Name of a plugin. */
                return __('%1$s runs before WordPress and can set or overwrite the security settings that pages send to the browser.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ninjafirewall':
                /* translators: 1: Name of a plugin. */
                return __('In the %1$s settings, keep the headers other plugins send, or set the same values there: frame-ancestors \'self\', nosniff and no-referrer.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s limits the number of sessions per account. This includes sessions started with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If users are logged out right after logging in with %2$s, raise the limit in %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.buddyboss':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers support access, which lets its vendor\'s support team log in with a link and skip the WordPress password check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.buddyboss':
                /* translators: 1: Name of a plugin. */
                return __('Turn off support access in %1$s if you don\'t need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.user-switching':
                /* translators: 1: Name of a plugin. */
                return __('%1$s lets administrators switch to other accounts without logging in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.user-switching':
                /* translators: 1: Name of a plugin. */
                return __('Allow switching only for the users who need it, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.magic-login':
            case 'plugin.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s logs users in with a link sent by email, without the WordPress password check and without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.magic-login':
            case 'plugin_next.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Turn off the login links or deactivate %1$s. Users whose account is linked to %2$s log in with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.temporary-login-without-password':
                /* translators: 1: Name of a plugin. */
                return __('%1$s creates temporary logins for support or testing. These let users log in without the WordPress password check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.temporary-login-without-password':
                /* translators: 1: Name of a plugin. */
                return __('Delete temporary logins you no longer need, then deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ultimate-member':
            case 'plugin.theme-my-login':
                /* translators: 1: Name of a plugin. */
                return __('%1$s shows its own login forms on pages of the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ultimate-member':
            case 'plugin_next.theme-my-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Link to the WordPress login page instead. The %1$s forms reject passwords of accounts linked to %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.nextend-social-login':
            case 'plugin.openid-connect-generic':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers login through another service, without the WordPress password check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.nextend-social-login':
            case 'plugin_next.openid-connect-generic':
                /* translators: 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Decide which of the two login options to keep. With both, users may end up with two accounts or log in without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
}

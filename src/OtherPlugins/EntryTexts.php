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
            case 'shop_none':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('WooCommerce is not active.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_entry_waiting_room':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('The entry point of WooCommerce puts new customers into the waiting room: they get into their account only after an administrator has admitted them.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_entry_waiting_room':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Set the entry point of WooCommerce to "admit immediately" in the settings, tab "Sign-in on the website", unless every new customer is to be checked.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_not_active':
                return __('WooCommerce is not active; there is nothing to check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_cache_ignores_cache_control':
                return __('In Cloudflare, add a cache rule that bypasses the cache for wp-login.php, the account pages and every address containing /index.php/tuurio-id/, or switch Automatic Platform Optimization off.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_ok':
                /* translators: 1: Name of a theme. */
                return __('The WooCommerce login forms in the theme %1$s offer the hooks the e-mail-first sign-in needs.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('The theme %1$s replaces login templates of WooCommerce without the hooks the e-mail-first sign-in needs (%2$s). There the usual password form appears; passwords of connected accounts are still refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('Ask the vendor of the theme %1$s to update the templates (%2$s) to the current templates of WooCommerce, which contain the hooks woocommerce_login_form_start and woocommerce_login_form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.woocommerce':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has sign-in and registration forms of its own on "My account" and at the checkout; this plugin adds the e-mail-first sign-in to them and offers %2$s in them.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.woocommerce':
                return __('Check on its page under "Other plugins" whether new customers from its forms are admitted at once or wait for an administrator.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.dokan':
            case 'plugin.buddypress':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a registration of its own; this plugin offers %2$s in its form and connects the accounts from it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.dokan':
            case 'plugin_next.buddypress':
                return __('Check on its page under "Other plugins" whether new accounts from its form are admitted at once or wait for an administrator.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.wps-hide-login':
                /* translators: 1: Name of a plugin. */
                return __('%1$s moves the login page to another address; the e-mail-first sign-in follows it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wps-hide-login':
                return __('If the new login address shows the old form or an error page, clear the caches and open it again; otherwise send the support report to support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.all-in-one-wp-security':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can rename the login page, lock out addresses after failed sign-ins and add a CAPTCHA to the login form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.all-in-one-wp-security':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If sign-ins through %2$s fail, check the lockouts and blocked paths of %1$s and make sure it does not block addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.translatepress':
            case 'plugin.wpml':
            case 'plugin.polylang':
                /* translators: 1: Name of a plugin. */
                return __('%1$s adds language prefixes to the addresses of the website; the addresses of this plugin stay without a prefix.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.translatepress':
            case 'plugin_next.wpml':
            case 'plugin_next.polylang':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the return from %2$s ends on an error page or in the wrong language, make sure %1$s does not redirect addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.litespeed-cache':
            case 'plugin.wp-rocket':
            case 'plugin.w3-total-cache':
                /* translators: 1: Name of a plugin. */
                return __('%1$s caches pages; the sign-in pages are marked as not to be cached, through its interface where it has one.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.litespeed-cache':
            case 'plugin_next.wp-rocket':
            case 'plugin_next.w3-total-cache':
                /* translators: 1: Name of a plugin. */
                return __('If the sign-in shows an old page or fails after the return, purge the cache of %1$s and exclude wp-login.php, the account pages and addresses containing /index.php/tuurio-id/ from caching.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare':
                /* translators: 1: Name of a plugin. */
                return __('%1$s connects the website with Cloudflare; with Automatic Platform Optimization on, Cloudflare caches pages and ignores the Cache-Control header.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare':
                return __('Keep Automatic Platform Optimization off, or add a cache rule in Cloudflare that bypasses the cache for wp-login.php, the account pages and addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds its own second step, a CAPTCHA and lockouts to the WordPress sign-in; its second step is tied to the password check, which a sign-in through %2$s skips.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor at %2$s for the accounts that sign in through %2$s; if sign-ins are blocked, check the lockouts of %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.two-factor':
            case 'plugin.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds a second step to the WordPress sign-in; it also appears after a sign-in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.two-factor':
            case 'plugin_next.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor at %2$s and switch %1$s off for the accounts that sign in through %2$s; otherwise people are asked twice.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.really-simple-security':
            case 'plugin.security-optimizer':
                /* translators: 1: Name of a plugin. */
                return __('%1$s adds security functions to WordPress, among them a second step of its own for the sign-in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.really-simple-security':
            case 'plugin_next.security-optimizer':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If its two-factor step is on, set up a second factor at %2$s and switch the two-factor step of %1$s off.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare-turnstile':
            case 'plugin.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds a CAPTCHA to the login form of WordPress; the sign-in through %2$s does not need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare-turnstile':
            case 'plugin_next.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the login form refuses every attempt or shows no CAPTCHA, switch the CAPTCHA for the login form off in %1$s; %2$s protects its own sign-in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ninjafirewall':
                /* translators: 1: Name of a plugin. */
                return __('%1$s runs before WordPress and can set or overwrite security headers.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ninjafirewall':
                /* translators: 1: Name of a plugin. */
                return __('In the settings of %1$s, keep the headers other plugins send, or set the same values there: frame-ancestors \'self\', nosniff and no-referrer.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s limits the number of sessions per account; sessions through %2$s count as well.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If people are signed out right after a sign-in through %2$s, raise the limit of %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.buddyboss':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers support access through which the support team of its vendor signs in through a link, past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.buddyboss':
                /* translators: 1: Name of a plugin. */
                return __('Switch the support access off in %1$s if you do not need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.user-switching':
                /* translators: 1: Name of a plugin. */
                return __('%1$s lets administrators switch to other accounts without signing in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.user-switching':
                /* translators: 1: Name of a plugin. */
                return __('Allow switching only for the people who need it, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.magic-login':
            case 'plugin.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s signs people in with a link sent by e-mail, past the password check of WordPress and past %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.magic-login':
            case 'plugin_next.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Switch the login links off or deactivate %1$s; people with an account connected with %2$s sign in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.temporary-login-without-password':
                /* translators: 1: Name of a plugin. */
                return __('%1$s creates temporary logins for support or tests that sign in past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.temporary-login-without-password':
                /* translators: 1: Name of a plugin. */
                return __('Delete temporary logins that are no longer needed, and deactivate %1$s afterwards.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ultimate-member':
            case 'plugin.theme-my-login':
                /* translators: 1: Name of a plugin. */
                return __('%1$s shows sign-in forms of its own on pages of the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ultimate-member':
            case 'plugin_next.theme-my-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Link to the login page of WordPress instead; on the forms of %1$s, passwords of accounts connected with %2$s are refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.nextend-social-login':
            case 'plugin.openid-connect-generic':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers a sign-in through another service, past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.nextend-social-login':
            case 'plugin_next.openid-connect-generic':
                /* translators: 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Decide which sign-in service to keep; with both, people may get two accounts or sign in past %2$s.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
}

<?php

/**
 * The texts of the settings page: its tabs, groups, fields and the file of the settings.
 *
 * Use cases UC-01, UC-03 and UC-25. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
 * translation of WordPress, a note for translators before every text with a placeholder; the German
 * translation lies in `translations/de/admin.json`), ANF-WP-410 (4) (no language files in the package)
 * and ANF-WP-417 (no advertising).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\WordPress\OtherPlugins\Additions;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it.
 */
final class SettingsTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the tab of the settings of an area.
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_sign_in(): string
    {
        return __('Login on this website', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the tab of the settings of the installation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_security(): string
    {
        return __('Security', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the tab of the settings with the connection to Tuurio ID and
     * the ways to change it (ANF-WP-516 (a)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_configuration(): string
    {
        return __('Tuurio ID configuration', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: on the tab "New accounts", that the sign-in page and the
     * registration form of WordPress follow its settings (ANF-WP-511, ANF-WP-516 (a)).
     *
     * @param string $service The name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function new_accounts_wordpress(string $service): string
    {
        /* translators: %1$s: the name of the sign-in service. */
        return sprintf(__('These settings apply to the WordPress login page and registration form when someone logs in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the plugin's pages: the folded details with the properties of the registration of
     * WordPress on the tab "New accounts" (ANF-WP-516 (a)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function new_accounts_registration(): string
    {
        return __('How WordPress registration works', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the heading of the folded references to the code behind the properties of a
     * registration (ANF-WP-511 (5)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function registration_sources(): string
    {
        return __('Technical details', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the heading of a group of settings (ANF-KERN-607, ANF-WP-413).
     *
     * @param string $group The group: accounts, help, sign_in, sessions, waiting or technical.
     *
     * @return string The heading, translated.
     */
    public static function settings_group(string $group): string
    {
        return match ($group) {
            'accounts' => __('New accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'help' => __('Help and emails', 'tuurio-id-passkey-login-sso-2fa'),
            'sign_in' => __('Login', 'tuurio-id-passkey-login-sso-2fa'),
            'sessions' => __('Session length', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting' => __('Logins awaiting approval', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('Technical', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a text of the plugin's pages: the tab of the change of the tenant domain (UC-06).
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_tenant_change(): string
    {
        return __('Change the tenant domain', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the settings file.
     *
     * @return string The text, translated; not escaped.
     */
    public static function file_heading(): string
    {
        return __('Settings as a file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the settings file (ANF-KERN-609).
     *
     * @return string The text, translated; not escaped.
     */
    public static function file_intro(): string
    {
        return __('Export or import the settings as a file, without client credentials or other secrets. An import counts as a settings change.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that downloads the settings.
     *
     * @return string The text, translated; not escaped.
     */
    public static function export_settings(): string
    {
        return __('Download the settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the field of the settings file.
     *
     * @return string The text, translated; not escaped.
     */
    public static function import_file(): string
    {
        return __('Settings file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that takes a file over.
     *
     * @return string The text, translated; not escaped.
     */
    public static function import_settings(): string
    {
        return __('Import the settings from the file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the one button that chooses a settings file and imports it
     * at once, where the browser runs the page's script.
     *
     * @return string The text, translated; not escaped.
     */
    public static function import_choose(): string
    {
        return __('Choose a file and import', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the choice of a site in a network.
     *
     * @return string The text, translated; not escaped.
     */
    public static function choose_site(): string
    {
        return __('Site', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that shows the settings of a site.
     *
     * @return string The text, translated; not escaped.
     */
    public static function show_site(): string
    {
        return __('Show the settings of this site', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence above the settings of an area (ANF-WP-112).
     *
     * @return string The text, translated; not escaped.
     */
    public static function sign_in_intro(): string
    {
        return __('These settings apply to this site.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the new tenant domain.
     *
     * @return string The text, translated; not escaped.
     */
    public static function new_tenant_domain(): string
    {
        return __('New tenant domain', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence the field of the tenant domain shows while a character is typed that
     * cannot be part of a domain (UC-01 F3, ANF-KERN-602).
     *
     * The page's script puts the character in the place of `%s`; the text is therefore not passed
     * through `sprintf()` here.
     *
     * @return string The text with its placeholder, translated; not escaped.
     */
    public static function tenant_domain_character(): string
    {
        /* translators: %s: The character that was typed, for example "!". Keep %s as it is. */
        return __('The character "%s" cannot be used in a tenant domain. Use only letters, digits, dots and hyphens.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence the field of the tenant domain shows for an underscore: the name of a
     * client often has one, a tenant domain never (UC-01 F3, ANF-KERN-602).
     *
     * @return string The text, translated; not escaped.
     */
    public static function tenant_domain_underscore(): string
    {
        return __('A tenant domain has no underscore, so this may be the name of the client. Enter the address from your browser’s address bar instead.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the unit after a field in seconds.
     *
     * @return string The text, translated; not escaped.
     */
    public static function seconds(): string
    {
        return __('seconds', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: where WordPress sets the role of new accounts (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_where(): string
    {
        return __('New accounts get the default role WordPress gives new users. You can change it under Settings → General.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: the link to WordPress's general settings (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_link(): string
    {
        return __('Open the general settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: who gives which roles (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_rules(): string
    {
        /* translators: 1: Names of plugins with a registration of their own, taken from their entries. */
        return sprintf(__('Grant rights in Users. The Tuurio ID plugin keeps roles from registration plugins like %1$s and creates no accounts with admin area access.', 'tuurio-id-passkey-login-sso-2fa'), Additions::registration_examples());
    }
    /**
     * Returns a text of the settings: the warning while the role of new accounts gives backend access
     * (ANF-WP-102, ANF-KERN-116).
     *
     * @param string $role The name of the role.
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_backend(string $role): string
    {
        /* translators: 1: The name of a role, for example Editor. */
        return sprintf(__('%1$s gives admin area access, so the plugin can\'t create accounts automatically and new users need approval. In Settings → General pick a role without that access, like Subscriber.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the settings: the warning while WordPress names no role for new users
     * (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_missing(): string
    {
        return __('WordPress has no default role, so the plugin cannot create accounts automatically and new users must wait for approval. Choose one under Settings → General, such as Subscriber.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: the role of accounts the plugin creates from an entry point
     * (ANF-WP-102).
     *
     * @param string $role The name of the role.
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_entry_role(string $role): string
    {
        /* translators: 1: The name of a role, for example Customer. */
        return sprintf(__('Accounts the plugin creates through this form get the %1$s role.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the plugin's pages: the last part of the example address in the field of the
     * imprint, after the address of the website (ANF-KERN-616 (3)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function imprint_example_path(): string
    {
        /* translators: Last part of an example address of the page with the legal notice, after the address of the website; lower case, no spaces. */
        return __('legal-notice', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that saves the settings.
     *
     * @return string The text, translated; not escaped.
     */
    public static function save_settings(): string
    {
        return __('Save settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of an open point of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function point_open(): string
    {
        return __('Open', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of a ticked point of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function point_done(): string
    {
        return __('Done', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence after linking when the preset switched the password sign-in off.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function password_now_off(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('WordPress password login is now off on this website, so users can log in only with %1$s. You can change this under Settings → Security.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the mark of the recommended way.
     *
     * @return string The text, translated; not escaped.
     */
    public static function recommended(): string
    {
        return __('Recommended.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the way by hand, offered on every step of the guided way.
     *
     * @return string The text, translated; not escaped.
     */
    public static function connect_manually(): string
    {
        return __('Connect manually instead', 'tuurio-id-passkey-login-sso-2fa');
    }
}

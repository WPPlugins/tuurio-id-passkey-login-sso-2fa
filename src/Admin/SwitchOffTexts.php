<?php

/**
 * The texts of the page for switching off the plugin and of a change of the connection.
 *
 * Use cases UC-05 and UC-25. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
 * translation of WordPress, a note for translators before every text with a placeholder; the German
 * translation lies in `translations/de/admin.json`) and ANF-WP-410 (4) (no language files in the
 * package).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it.
 */
final class SwitchOffTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the title of the page before switching off.
     *
     * @return string The text, translated; not escaped.
     */
    public static function switch_off_title(): string
    {
        return __('Before you deactivate the plugin', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the offer to set a password (ANF-WP-407 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_password_heading(): string
    {
        return __('Logging in after deactivation', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the offer to set a password for the own account.
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_password_offer(): string
    {
        return __('After deactivation, you log in with your WordPress password. If you don\'t know it, set one now.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the own profile.
     *
     * @return string The text, translated; not escaped.
     */
    public static function set_password(): string
    {
        return __('Set a password for my account', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the affected accounts (ANF-KERN-628 (1)).
     *
     * @param int $count The number.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_heading(int $count): string
    {
        return sprintf(
            /* translators: 1: The number of accounts. */
            _n('%1$s account is affected', '%1$s accounts are affected', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count)
        );
    }
    /**
     * Returns a text of the plugin's pages: the line without affected accounts.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_none(): string
    {
        return __('No account is linked, and no account has an unconfirmed email address.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line for accounts not named one by one.
     *
     * @param int $count The number.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_more(int $count): string
    {
        return sprintf(
            /* translators: 1: A number of accounts. */
            _n('and %1$s more account', 'and %1$s more accounts', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count)
        );
    }
    /**
     * Returns a text of the plugin's pages: the heading of the lock list (ANF-WP-407 (1), ANF-WP-306).
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_heading(): string
    {
        return __('Lock the accounts listed below: linked accounts and accounts with pending links or unresolved email address issues', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the legend of the lock list.
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_legend(): string
    {
        return __('Check accounts to keep unlocked. The plugin locks the rest by marking them as spam, except yours and those of admins who approve removal.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the tick box that keeps an account unlocked.
     *
     * @param string $name The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function keep_unlocked(string $name): string
    {
        return sprintf(
            /* translators: 1: The display name of an account. */
            __('Leave %1$s unlocked', 'tuurio-id-passkey-login-sso-2fa'),
            $name
        );
    }
    /**
     * Returns a text of the plugin's pages: the button that locks and leads to the deactivation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_and_deactivate(): string
    {
        return __('Lock the accounts and deactivate', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the deactivation of WordPress.
     *
     * @return string The text, translated; not escaped.
     */
    public static function deactivate_now(): string
    {
        return __('Deactivate now', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the deactivation of WordPress while the page
     * offers a lock. That way locks every account of the list, as deactivating past the page does
     * (ANF-KERN-628).
     *
     * @return string The text, translated; not escaped.
     */
    public static function deactivate_locking_all(): string
    {
        return __('Deactivate and lock all listed accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link in the plugin list (ANF-WP-407 (1)).
     *
     * @param int    $count The number.
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function before_deactivating_accounts(int $count, string $service): string
    {
        return sprintf(
            /* translators: 1: The number of accounts. 2: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            _n('Deactivation: %1$s account uses %2$s', 'Deactivation: %1$s accounts use %2$s', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the link in the plugin list while the own password sign-in is off.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function before_deactivating_password_off(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Users currently log in only with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the tab "Connection": the heading and the lead of what can still be changed
     * about the connection of a connected website, or the title or the text of one of its cases
     * (UC-01 F8, UC-06, ANF-KERN-602).
     *
     * The cases: `secret` (a new secret of the client in use), `client` (another client of the same
     * tenant), `address` (the same tenant under a new address) and `tenant` (another tenant). The way
     * to a new client of the same tenant takes its texts from the core (ANF-KERN-749).
     *
     * @param string $id      `heading`, `lead` or one of the cases.
     * @param string $part    `title` or `text`; ignored for `heading` and `lead`.
     * @param string $service The name of the sign-in service.
     * @param string $client  The client ID in use, for the case `secret`.
     *
     * @return string The text, translated; not escaped. An empty string for a case without that part.
     */
    public static function connection_change(string $id, string $part, string $service, string $client = ''): string
    {
        $texts = array('heading' => array('title' => __('Change the connection', 'tuurio-id-passkey-login-sso-2fa')), 'lead' => array('title' => __('You can\'t change the organization (tenant) of this website, because all linked accounts belong to it. Here is what you can change, and how:', 'tuurio-id-passkey-login-sso-2fa')), 'secret' => array(
            'title' => __('A new client secret for this client', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The client ID. */
            'text' => __('In the %1$s admin dashboard, create a new client secret for %2$s under “Clients” and enter it here. Account links and settings won’t change.', 'tuurio-id-passkey-login-sso-2fa'),
        ), 'client' => array(
            'title' => __('Another client in the same organization', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            'text' => __('In %1$s, create a client just for this website and enter its Client ID and Client secret here. Account links and settings stay as they are.', 'tuurio-id-passkey-login-sso-2fa'),
        ), 'address' => array('title' => __('Same organization, new or custom domain', 'tuurio-id-passkey-login-sso-2fa')), 'tenant' => array('title' => __('Another organization', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('To switch organizations, select “Remove all plugin data” and set up the plugin again. Relink all previously linked accounts.', 'tuurio-id-passkey-login-sso-2fa')));
        return sprintf($texts[$id][in_array($id, array('heading', 'lead'), \true) ? 'title' : $part] ?? '', $service, $client);
    }
}

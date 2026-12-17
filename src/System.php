<?php

/**
 * Facts about WordPress and the plugin, the server's configuration constants and the places the core
 * links to.
 *
 * Use cases UC-01, UC-03, UC-30 and UC-41. Requirements ANF-WP-209 (the emergency access code only
 * from a constant in `wp-config.php`, never from the database or the backend; in a network for the
 * whole installation), ANF-WP-201 (the plugin's own pages), ANF-KERN-405 (the public handbook page on
 * the emergency access), ANF-KERN-406, ANF-KERN-426 (the host's page to set up a further
 * administrator), ANF-KERN-602, ANF-KERN-621, ANF-KERN-625 and ANF-KERN-707.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\PluginPages;
use TuurioId\Core\Binding\Api\ServerConfiguration;
use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Answers from the values WordPress holds for the current request.
 *
 * A value of the server's configuration is read only from a PHP constant, which `wp-config.php`
 * defines before any plugin loads; no option, no setting of the backend and no environment variable is
 * asked, so nobody without access to the server's files can set it (ANF-WP-209). A plugin
 * that defines such a constant itself while `wp-config.php` does not could set it as well; a plugin can
 * run any code anyway, so this opens no further way in.
 */
final class System implements SystemInfo, ServerConfiguration, PluginPages
{
    /**
     * The name of the host system as its maker writes it.
     */
    public const SYSTEM_NAME = 'WordPress';
    /**
     * The longest website name Tuurio takes as `projectName`.
     */
    public const WEBSITE_NAME_LIMIT = 120;
    /**
     * Creates the service.
     *
     * @param (\Closure(string): mixed)|null $constant Reads a constant by name and returns its value, or
     *                                                 null if it is not defined; null for the constants
     *                                                 of PHP. Only the contract test gives another one,
     *                                                 because a constant of PHP cannot be removed again.
     */
    public function __construct(private readonly ?\Closure $constant = null)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function systemName(): string
    {
        return self::SYSTEM_NAME;
    }
    /**
     * {@inheritDoc}
     *
     * @return string The version of WordPress, from `wp-includes/version.php`.
     */
    public function systemVersion(): string
    {
        $version = get_bloginfo('version');
        return '' === $version ? 'unknown' : $version;
    }
    /**
     * {@inheritDoc}
     */
    public function pluginVersion(): string
    {
        return \TuurioId\WordPress\Plugin::VERSION;
    }
    /**
     * {@inheritDoc}
     *
     * On a single site the title of the site, in a network the name of the network, because the
     * network is one website at Tuurio (ANF-WP-112). WordPress stores the name with HTML entities;
     * they are decoded, and the name is cut to {@see self::WEBSITE_NAME_LIMIT} characters.
     */
    public function websiteName(): string
    {
        $name = is_multisite() ? get_network()?->site_name : get_option('blogname');
        $name = trim(html_entity_decode(is_string($name) ? $name : '', \ENT_QUOTES, 'UTF-8'));
        return function_exists('mb_substr') ? mb_substr($name, 0, self::WEBSITE_NAME_LIMIT, 'UTF-8') : substr($name, 0, self::WEBSITE_NAME_LIMIT);
    }
    /**
     * {@inheritDoc}
     *
     * The time zone of the settings of WordPress (General → Timezone): a city, or an offset from UTC
     * such as `+01:00` where the operator chose one.
     */
    public function timeZone(): string
    {
        $zone = wp_timezone_string();
        return '' === $zone ? 'UTC' : $zone;
    }
    /**
     * {@inheritDoc}
     *
     * Reads what the last update check of WordPress stored for the plugin (`update_plugins`); it sends
     * nothing.
     *
     * @return string|null The newer version, or null if WordPress knows of none.
     */
    public function availableUpdate(): ?string
    {
        $updates = get_site_transient('update_plugins');
        $offers = is_object($updates) && isset($updates->response) && is_array($updates->response) ? $updates->response : array();
        $offer = $offers[plugin_basename(dirname(__DIR__) . '/tuurio-id-passkey-login-sso-2fa.php')] ?? null;
        $version = is_object($offer) && isset($offer->new_version) && is_string($offer->new_version) ? $offer->new_version : null;
        return null !== $version && version_compare($version, \TuurioId\WordPress\Plugin::VERSION, '>') ? $version : null;
    }
    /**
     * {@inheritDoc}
     *
     * The update information of WordPress does not say whether an update fixes a security issue.
     *
     * @return bool|null Always null.
     */
    public function updateIsSecurityFix(): ?bool
    {
        return null;
    }
    /**
     * {@inheritDoc}
     *
     * Only a constant of that name counts, and only a string value; any other value counts as not set.
     *
     * @param string $name A name that matches {@see self::NAME_PATTERN}.
     *
     * @throws \InvalidArgumentException If the name does not match {@see self::NAME_PATTERN}.
     */
    public function value(string $name): ?string
    {
        if (1 !== preg_match(self::NAME_PATTERN, $name)) {
            throw new \InvalidArgumentException('The core asks for no such value of the configuration');
        }
        $value = null === $this->constant ? defined($name) ? constant($name) : null : ($this->constant)($name);
        return is_string($value) ? $value : null;
    }
    /**
     * {@inheritDoc}
     *
     * The plugin's page {@see Site::PAGE_HANDBOOK} on the main site, which the plugin serves to everyone
     * without signing in; it lies on the fixed path of the plugin's pages, without query and without a
     * value of a person (ANF-WP-201).
     */
    public function handbookPage(): string
    {
        $home = is_multisite() ? get_blog_option(get_main_site_id(), 'home') : get_option('home');
        return trailingslashit(is_string($home) ? $home : '') . \TuurioId\WordPress\Site::PAGE_PATH . \TuurioId\WordPress\Site::PAGE_HANDBOOK;
    }
    /**
     * {@inheritDoc}
     *
     * The page "Add New User" of WordPress; in a network that of the network administration, where a
     * super administrator is set up.
     */
    public function addAdministratorPage(): string
    {
        return is_multisite() ? network_admin_url('user-new.php') : admin_url('user-new.php');
    }
    /**
     * {@inheritDoc}
     *
     * The login page of WordPress as `wp_login_url()` names it, without a target to return to; the
     * button of the sign-in service stands there (ANF-WP-201).
     */
    public function signInPage(): string
    {
        return wp_login_url();
    }
    /**
     * {@inheritDoc}
     *
     * The plugin's page of the connected accounts, which marks the accounts that administer the website
     * and names the next step for an administrator who is not connected (ANF-KERN-426 (d)); WordPress
     * asks for the sign-in first.
     */
    public function linkedAccountsPage(): string
    {
        return \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS);
    }
    /**
     * {@inheritDoc}
     *
     * The plugin's pages and tabs as the menu of the plugin names them; in a network the pages of the
     * installation lie in the network administration ({@see AdminPages::url()}).
     *
     * @param AdminPage $page The page.
     *
     * @return string The address.
     */
    public function adminPage(AdminPage $page): string
    {
        return match ($page) {
            AdminPage::SettingsSignIn => \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, \TuurioId\WordPress\SettingsScreen::NEW_ACCOUNTS),
            AdminPage::SettingsSecurity => \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'security'),
            AdminPage::SettingsConnection => \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'connection'),
            AdminPage::YourAccess => \TuurioId\WordPress\AdminPages::tab(\TuurioId\WordPress\AdminPages::SETTINGS, 'my-account'),
            AdminPage::WaitingRoom => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::WAITING),
            AdminPage::LinkedAccounts => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS),
            AdminPage::LinkedAdministrators => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LINKS, '', array(\TuurioId\WordPress\Admin\LinkedAccountsScreen::SHOW_PARAMETER => \TuurioId\WordPress\Admin\LinkedAccountsScreen::SHOW_ADMINISTRATORS)),
            AdminPage::Approvals => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::APPROVALS),
            AdminPage::Diagnosis => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::DIAGNOSIS),
            AdminPage::OtherExtensions => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS),
            AdminPage::SwitchOff => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SWITCH_OFF),
            AdminPage::Limits => \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::LIMITS),
        };
    }
    /**
     * {@inheritDoc}
     *
     * The page of the plugin in the plugin's list of other plugins.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return string The address.
     */
    public function extensionPage(string $id): string
    {
        return \TuurioId\WordPress\Admin\OtherPluginsScreen::address($id);
    }
    /**
     * {@inheritDoc}
     *
     * The page "Edit User" of WordPress; in a network that of the network administration, where every
     * account of the network is edited.
     *
     * @param AccountRef $account The account.
     *
     * @return string The address.
     */
    public function accountPage(AccountRef $account): string
    {
        $path = 'user-edit.php?user_id=' . rawurlencode($account->id);
        return is_multisite() ? network_admin_url($path) : admin_url($path);
    }
}

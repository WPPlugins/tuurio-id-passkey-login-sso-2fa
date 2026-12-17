<?php

/**
 * Facts about the website and the current request that only WordPress knows.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-WP-114 (each site is an area with its own
 * address; one account pool for the whole installation), ANF-WP-201 (the plugin's own pages under
 * fixed addresses that contain neither "login" nor "admin", work without pretty permalinks and are
 * not changed by language prefixes), ANF-WP-416 (the language of the page from WordPress),
 * ANF-KERN-138, ANF-KERN-312 (where a sign-in without a target leads, by kind of account),
 * ANF-KERN-430 and ANF-KERN-604.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SignInLandings;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Builds the website's addresses from the settings of WordPress, never from the request.
 *
 * The address of the current site is its stored home address (`home`), read without the filters of
 * `home_url()`, through which translation plugins add language prefixes. The plugin's own pages lie
 * below that address on a fixed path through the front controller of WordPress, for example
 * `https://example.org/index.php/tuurio-id/return`, without query (the core's contracts ask for the
 * confirmation page and the handbook page without one). The front controller receives such a request
 * with and without pretty permalinks (PATH_INFO, or the fallback to `/index.php` of the web server),
 * so the pages do not move when the permalinks change. {@see self::address()} is the one place that
 * forms them and {@see self::page_of_request()} the one place that recognises them.
 */
final class Site implements SiteContext, SignInLandings
{
    /**
     * Path of the plugin's pages below the home address of a site, through the front controller.
     */
    public const PAGE_PATH = 'index.php/tuurio-id/';
    /**
     * Page to which Tuurio returns after the sign-in.
     */
    public const PAGE_RETURN = 'return';
    /**
     * Page to which Tuurio returns after the sign-out.
     */
    public const PAGE_SIGNED_OUT = 'signed-out';
    /**
     * Address for logout messages from Tuurio, server to server.
     */
    public const PAGE_BACKCHANNEL = 'backchannel';
    /**
     * Page on which the core's confirmation of a link or of a critical operation is shown; a link in
     * an e-mail leads there (ANF-KERN-107, ANF-KERN-425).
     */
    public const PAGE_CONFIRM = 'confirm';
    /**
     * Public handbook page on the emergency access, for a person who is locked out (ANF-KERN-405).
     */
    public const PAGE_HANDBOOK = 'help-locked-out';
    /**
     * The question after signing out of the website (UC-13, ANF-KERN-205).
     */
    public const PAGE_SIGN_OUT = 'sign-out';
    /**
     * The emergency access (ANF-KERN-405 to ANF-KERN-407, ANF-WP-209).
     */
    public const PAGE_EMERGENCY = 'emergency';
    /**
     * The approval of a four-eyes request by a second administrator (ANF-KERN-423).
     */
    public const PAGE_APPROVE = 'approve';
    /**
     * Every page of the plugin, so that a request can be matched against them.
     */
    public const PAGES = array(self::PAGE_RETURN, self::PAGE_SIGNED_OUT, self::PAGE_BACKCHANNEL, self::PAGE_CONFIRM, self::PAGE_HANDBOOK, self::PAGE_SIGN_OUT, self::PAGE_EMERGENCY, self::PAGE_APPROVE);
    /**
     * {@inheritDoc}
     *
     * @throws \TuurioId\Core\Shared\Api\InvalidInput If the stored address is not an `https` address
     *                                                (plain `http` only for the loopback addresses).
     */
    public function currentSite(): SiteAddress
    {
        $base = self::base_url();
        return new SiteAddress($base, $base, wp_login_url(), self::address(self::PAGE_RETURN), self::address(self::PAGE_SIGNED_OUT), self::address(self::PAGE_BACKCHANNEL));
    }
    /**
     * {@inheritDoc}
     *
     * WordPress has one account pool: the user table is shared by every site (ANF-WP-114).
     */
    public function accountPool(): string
    {
        return \TuurioId\WordPress\Plugin::ACCOUNT_POOL;
    }
    /**
     * {@inheritDoc}
     *
     * Read with `get_bloginfo( 'language' )` (ANF-WP-416), which follows the locale of the request.
     *
     * @return string|null The language tag WordPress names for the page, for example `de-DE`.
     */
    public function pageLanguage(): ?string
    {
        $language = get_bloginfo('language');
        return '' === $language ? null : $language;
    }
    /**
     * Returns the address of one of the plugin's pages on the current site.
     *
     * @param string $page One of {@see self::PAGES}.
     *
     * @return string The absolute address.
     */
    public static function address(string $page): string
    {
        return self::base_url() . self::PAGE_PATH . $page;
    }
    /**
     * Tells which page of the plugin a request asks for.
     *
     * The path of the request, without query and fragment, must be the path of the current site's home
     * address followed by {@see self::PAGE_PATH} and the name of a page of {@see self::PAGES}, with or
     * without a trailing `/`. In a network with subfolders the path is taken relative to the home path of
     * the current site, so a page of another site does not match. Letter case and encoding count as
     * written: an address the plugin did not form is no page of it.
     *
     * @param string $request_uri The request URI as the web server reports it, for example
     *                            `/shop/index.php/tuurio-id/return?code=…`.
     *
     * @return string|null The page's name; null if the request is for no page of the plugin.
     */
    public static function page_of_request(string $request_uri): ?string
    {
        $path = (string) preg_replace('/[?#].*$/s', '', $request_uri);
        $home = wp_parse_url(self::base_url(), \PHP_URL_PATH);
        $base = (is_string($home) && '' !== $home ? $home : '/') . self::PAGE_PATH;
        if (!str_starts_with($path, $base)) {
            return null;
        }
        $page = substr($path, strlen($base));
        $page = str_ends_with($page, '/') ? substr($page, 0, -1) : $page;
        return in_array($page, self::PAGES, \true) ? $page : null;
    }
    /**
     * Reads a global variable of WordPress that names the current page of the administration, without
     * creating it.
     *
     * A `global` statement creates a missing global variable; the plugin writes into no global variable
     * of WordPress (id_plugins/AGENTS.md section 6, rule 7), so it reads them this way.
     *
     * @param string $name `pagenow` or `plugin_page`.
     *
     * @return string The value, or an empty string where WordPress set none.
     */
    public static function admin_page_global(string $name): string
    {
        $value = $GLOBALS[$name] ?? null;
        return is_string($value) ? $value : '';
    }
    /**
     * Returns the stored home address of the current site, ending with `/`.
     *
     * @return string The address.
     */
    public static function base_url(): string
    {
        $home = get_option('home');
        return trailingslashit(is_string($home) ? $home : '');
    }
    /**
     * {@inheritDoc}
     *
     * The plugin's page {@see self::PAGE_CONFIRM} of the current site, on the fixed path of the plugin's
     * pages and without query (ANF-WP-201); the core adds its own parameters.
     */
    public function confirmationPage(): string
    {
        return self::address(self::PAGE_CONFIRM);
    }
    /**
     * {@inheritDoc}
     *
     * The dashboard of the current site; an account with backend access by ANF-WP-101 goes there.
     */
    public function backendLanding(): string
    {
        return admin_url();
    }
    /**
     * {@inheritDoc}
     *
     * The account page of another plugin where one is active ({@see OtherPlugins\Additions::account_landing()}),
     * otherwise the home page of the current site.
     */
    public function accountLanding(): string
    {
        return \TuurioId\WordPress\OtherPlugins\Additions::account_landing() ?? home_url('/');
    }
}

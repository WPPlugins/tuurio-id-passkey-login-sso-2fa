<?php

/**
 * The plugin's pages in the administration of WordPress: menus, addresses, headers, styles.
 *
 * Use cases UC-01 to UC-03, UC-05, UC-08, UC-20 to UC-22 and UC-25. Requirements ANF-WP-421 (2) (the
 * menu opens the start page, before the setup the setup), ANF-WP-106 (only
 * administrators of the website reach the pages; in a network the settings of the installation only
 * super administrators), ANF-WP-112 (in a network the settings of the installation only in the
 * network administration; waiting room per site), ANF-WP-402 (headers of the plugin's pages in the
 * administration), ANF-WP-410 (2) (styles and scripts only through the functions of WordPress and
 * only on the plugin's own pages), ANF-WP-413 (components of the administration), ANF-WP-414 (the
 * log only with `manage_options`); the plugin has one own icon, an SVG with `fill`.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\AdminTexts;
use TuurioId\WordPress\Admin\DiagnosisTexts;
use TuurioId\WordPress\Admin\LimitsTexts;
use TuurioId\WordPress\Admin\LinksTexts;
use TuurioId\WordPress\Admin\LogTexts;
use TuurioId\WordPress\Admin\StartTexts;
use TuurioId\WordPress\Admin\SwitchOffTexts;
use TuurioId\WordPress\Admin\ApprovalsScreen;
use TuurioId\WordPress\Admin\DiagnosisScreen;
use TuurioId\WordPress\Admin\LimitsScreen;
use TuurioId\WordPress\Admin\LinkedAccountsScreen;
use TuurioId\WordPress\Admin\LogScreen;
use TuurioId\WordPress\Admin\MenuCounts;
use TuurioId\WordPress\Admin\OtherPluginsScreen;
use TuurioId\WordPress\Admin\StartScreen;
use TuurioId\WordPress\Admin\SwitchOffScreen;
use TuurioId\WordPress\Admin\WaitingRoomScreen;
/**
 * Registers the menu "Tuurio ID" with its pages, and forms their addresses.
 *
 * On a single site every page lies in the administration and needs {@see Plugin::ADMIN_CAPABILITY}.
 * In a network the pages of the installation (setup, settings, diagnosis, log, limits, switching off)
 * lie in the network administration and need {@see self::NETWORK_CAPABILITY}; the waiting room, the
 * linked accounts and the four-eyes requests stay with each site and its administrators, each with a
 * menu entry of its own (ANF-KERN-140). WordPress refuses
 * everyone else before a page loads. {@see self::url()} is the one place that forms the address of a
 * page. The headers are sent by each page's load hook, the last step before the
 * administration writes any output, so they are the plugin's own.
 */
final class AdminPages
{
    /**
     * Slug of the start page; once the website is connected, the menu "Tuurio ID" opens it
     * (ANF-KERN-638, ANF-WP-421 (2)).
     */
    public const START = 'tuurio-id-start';
    /**
     * Slug of the setup page; until the website is connected, the menu "Tuurio ID" opens it.
     */
    public const SETUP = 'tuurio-id-setup';
    /**
     * Slug of the settings page.
     */
    public const SETTINGS = 'tuurio-id-settings';
    /**
     * Slug of the waiting room (UC-20).
     */
    public const WAITING = 'tuurio-id-waiting-room';
    /**
     * Slug of the overview of the linked accounts (UC-21, UC-22).
     */
    public const LINKS = 'tuurio-id-linked-accounts';
    /**
     * Slug of the diagnosis (UC-03).
     */
    public const DIAGNOSIS = 'tuurio-id-diagnosis';
    /**
     * Slug of the log (ANF-WP-414).
     */
    public const LOG = 'tuurio-id-log';
    /**
     * Slug of the hints, the limits and residual risks (ANF-KERN-634); it matches the page's title and
     * menu entry "Hints" (ANF-WP-421 (3)).
     */
    public const LIMITS = 'tuurio-id-hints';
    /**
     * Earlier slugs of pages, each to the slug that took its place, so that an address kept from before
     * still leads to its page ({@see self::redirect_old_page()}).
     */
    public const OLD_SLUGS = array('tuurio-id-limits' => self::LIMITS);
    /**
     * Slug of the four-eyes requests (UC-25).
     */
    public const APPROVALS = 'tuurio-id-approvals';
    /**
     * Slug of the page before switching the plugin off (ANF-WP-407 (1)); it has no menu entry.
     */
    public const SWITCH_OFF = 'tuurio-id-switch-off';
    /**
     * Slug of the page of the other plugins that take hold of the sign-in (ANF-WP-211).
     */
    public const OTHER_PLUGINS = 'tuurio-id-other-plugins';
    /**
     * The pages that belong to the whole installation; in a network they lie in the network
     * administration.
     */
    public const INSTALLATION_PAGES = array(self::START, self::SETUP, self::SETTINGS, self::DIAGNOSIS, self::LOG, self::LIMITS, self::SWITCH_OFF, self::OTHER_PLUGINS);
    /**
     * Query parameter that names the step of the setup.
     */
    public const STEP_PARAMETER = 'tuurio-id-step';
    /**
     * Query parameter that names the tab of a page.
     */
    public const TAB_PARAMETER = 'tuurio-id-tab';
    /**
     * Capability of a super administrator, who alone changes the settings of a network (ANF-WP-106).
     */
    public const NETWORK_CAPABILITY = 'manage_network_options';
    /**
     * The menu icon: the shield of Tuurio ID (icon "shield-lock-fill" of Bootstrap Icons, MIT licence,
     * `assets/LICENSE-bootstrap-icons.txt`), as an SVG whose `fill` the administration colours (rule F7).
     */
    public const ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxNiAxNiI+PHBhdGggZmlsbD0iYmxhY2siIGZpbGwtcnVsZT0iZXZlbm9kZCIgZD0iTTggMGMtLjY5IDAtMS44NDMuMjY1LTIuOTI4LjU2LTEuMTEuMy0yLjIyOS42NTUtMi44ODcuODdhMS41NCAxLjU0IDAgMCAwLTEuMDQ0IDEuMjYyYy0uNTk2IDQuNDc3Ljc4NyA3Ljc5NSAyLjQ2NSA5Ljk5YTExLjggMTEuOCAwIDAgMCAyLjUxNyAyLjQ1M2MuMzg2LjI3My43NDQuNDgyIDEuMDQ4LjYyNS4yOC4xMzIuNTgxLjI0LjgyOS4yNHMuNTQ4LS4xMDguODI5LS4yNGE3IDcgMCAwIDAgMS4wNDgtLjYyNSAxMS44IDExLjggMCAwIDAgMi41MTctMi40NTNjMS42NzgtMi4xOTUgMy4wNjEtNS41MTMgMi40NjUtOS45OWExLjU0IDEuNTQgMCAwIDAtMS4wNDQtMS4yNjMgNjMgNjMgMCAwIDAtMi44ODctLjg3QzkuODQzLjI2NiA4LjY5IDAgOCAwbTAgNWExLjUgMS41IDAgMCAxIC41IDIuOTE1bC4zODUgMS45OWEuNS41IDAgMCAxLS40OTEuNTk1aC0uNzg4YS41LjUgMCAwIDEtLjQ5LS41OTVsLjM4NC0xLjk5QTEuNSAxLjUgMCAwIDEgOCA1Ii8+PC9zdmc+';
    /**
     * Priority of the pages' callbacks on their load hooks: the last one, so that the headers of
     * ANF-WP-402 sent there come after those of any other plugin on the same hook.
     */
    public const LOAD_PRIORITY = \PHP_INT_MAX;
    /**
     * Hook suffixes of the plugin's pages, as WordPress named them when they were registered.
     *
     * @var list<string>
     */
    private static array $hooks = array();
    /**
     * Slugs of the plugin's pages that have no menu entry of their own.
     *
     * @var list<string>
     */
    private static array $without_entry = array();
    /**
     * The slug the plugin's menu was registered with, once it is.
     *
     * @var string
     */
    private static string $parent = '';
    /**
     * The label the plugin's menu was registered with, with its counter if it has one.
     *
     * @var string
     */
    private static string $menu_label = '';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the menu of the administration of the current site; hooked into `admin_menu`.
     *
     * On a single site it holds every page; in a network only the waiting room, the four-eyes
     * requests and the linked accounts of the site.
     */
    public static function register(): void
    {
        self::$without_entry = array();
        if (is_multisite()) {
            $accounts = self::account_counts();
            self::menu(self::site_pages($accounts), $accounts['waiting'] + $accounts['requests']);
            self::account_tabs();
            return;
        }
        self::installation_pages(\TuurioId\WordPress\Plugin::ADMIN_CAPABILITY, \true);
    }
    /**
     * Registers the menu of the network administration; hooked into `network_admin_menu`.
     */
    public static function register_network(): void
    {
        self::$without_entry = array();
        self::installation_pages(self::NETWORK_CAPABILITY, \false);
    }
    /**
     * Returns the capability a page needs.
     *
     * @param string $page One of the slugs of this class.
     *
     * @return string `manage_network_options` for a page of the installation in a network, otherwise
     *                {@see Plugin::ADMIN_CAPABILITY}.
     */
    public static function capability(string $page): string
    {
        return is_multisite() && in_array($page, self::INSTALLATION_PAGES, \true) ? self::NETWORK_CAPABILITY : \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY;
    }
    /**
     * Returns the address of one of the plugin's pages.
     *
     * @param string                $page One of the slugs of this class.
     * @param string                $step A step of the setup ({@see SetupScreen}), or an empty string.
     * @param array<string, string> $args Further values of the address, for example the tab.
     *
     * @return string The absolute address in the administration that holds the page.
     */
    public static function url(string $page, string $step = '', array $args = array()): string
    {
        $base = is_multisite() && in_array($page, self::INSTALLATION_PAGES, \true) ? network_admin_url('admin.php') : admin_url('admin.php');
        $url = add_query_arg('page', $page, $base);
        if ('' !== $step) {
            $url = add_query_arg(self::STEP_PARAMETER, $step, $url);
        }
        return array() === $args ? $url : add_query_arg(array_map('rawurlencode', $args), $url);
    }
    /**
     * Returns where an address with an earlier slug leads now.
     *
     * @param string $slug The slug the address names.
     *
     * @return string|null The address of the page that took its place, or null for any other slug.
     */
    public static function old_page_address(string $slug): ?string
    {
        $page = self::OLD_SLUGS[$slug] ?? null;
        return null === $page ? null : self::url($page);
    }
    /**
     * Leads an address with an earlier slug to the page that took its place; hooked into
     * `admin_page_access_denied`, which WordPress calls before it refuses a page it does not know.
     *
     * Only an account that may open the page is led on; for everyone else WordPress refuses as before.
     */
    public static function redirect_old_page(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells which page was asked for; nothing changes.
        $slug = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        $address = self::old_page_address($slug);
        if (null !== $address && current_user_can(self::capability(self::OLD_SLUGS[$slug])) && wp_safe_redirect($address)) {
            exit;
        }
    }
    /**
     * Returns the address of a tab of a page.
     *
     * @param string                $page One of the slugs of this class.
     * @param string                $tab  The tab's key.
     * @param array<string, string> $args Further values of the address.
     *
     * @return string The absolute address.
     */
    public static function tab(string $page, string $tab, array $args = array()): string
    {
        return self::url($page, '', array(self::TAB_PARAMETER => $tab) + $args);
    }
    /**
     * Returns the headers of the plugin's pages in the administration (ANF-WP-402).
     *
     * The full policy of the core's own pages would stop the scripts the administration of WordPress
     * writes into its pages; ANF-WP-402 asks for it only as far as the administration works with it.
     *
     * @return array<string, string> The headers by name.
     */
    public static function headers(): array
    {
        return array('Content-Security-Policy' => "frame-ancestors 'self'", 'X-Frame-Options' => 'SAMEORIGIN', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store');
    }
    /**
     * Sends the headers of the plugin's pages and the cookies of a page.
     *
     * @param string[] $set_cookies Values of `Set-Cookie` the page sends, for example the cookie that
     *                              binds a form's protection value to the browser.
     */
    public static function send_headers(array $set_cookies = array()): void
    {
        if (headers_sent()) {
            return;
        }
        foreach (self::headers() as $name => $value) {
            header($name . ': ' . $value);
        }
        foreach ($set_cookies as $cookie) {
            header('Set-Cookie: ' . $cookie, \false);
        }
        \TuurioId\WordPress\Response::merge_cookies();
    }
    /**
     * Tells whether WordPress shows one of the plugin's pages.
     *
     * @return bool True on a page of the plugin.
     */
    public static function on_own_page(): bool
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        return str_starts_with($plugin_page, 'tuurio-id-');
    }
    /**
     * Tells whether WordPress shows the page of the setup.
     *
     * @return bool True on the page of the setup.
     */
    public static function on_setup_page(): bool
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        return self::SETUP === $plugin_page;
    }
    /**
     * Returns the small shield of Tuurio ID that stands before the plugin's notices, so that an
     * administrator sees at once which plugin speaks (ANF-WP-417). The image is a file of the plugin,
     * never loaded from a server of Tuurio (guideline 7 of the plugin directory).
     *
     * @return string The address of the image; not escaped.
     */
    public static function mark_url(): string
    {
        return plugins_url('assets/tuurio-mark.svg', dirname(__DIR__) . '/' . \TuurioId\WordPress\Plugin::TEXT_DOMAIN . '.php');
    }
    /**
     * Adds the plugin's styles and script to its own pages only; hooked into `admin_enqueue_scripts`.
     *
     * @param string $hook_suffix The hook suffix of the page WordPress shows.
     */
    public static function enqueue(string $hook_suffix): void
    {
        if (!in_array($hook_suffix, self::$hooks, \true)) {
            return;
        }
        $main_file = dirname(__DIR__) . '/' . \TuurioId\WordPress\Plugin::TEXT_DOMAIN . '.php';
        $styles = array();
        $scripts = array('wp-a11y');
        // The settings get the colour picker and the media library of WordPress for the look of the
        // e-mails (ANF-KERN-616); the other pages do not load them.
        if (str_ends_with($hook_suffix, self::SETTINGS)) {
            wp_enqueue_media();
            $styles[] = 'wp-color-picker';
            $scripts[] = 'wp-color-picker';
        }
        wp_enqueue_style('tuurio-id-admin', plugins_url('assets/admin.css', $main_file), $styles, \TuurioId\WordPress\Plugin::VERSION . '-r03');
        wp_enqueue_script('tuurio-id-admin', plugins_url('assets/admin.js', $main_file), $scripts, \TuurioId\WordPress\Plugin::VERSION, array('in_footer' => \true));
    }
    /**
     * Registers the pages of the installation, in the order an administrator looks for them.
     *
     * Until the website is connected the setup stands first, so that the menu opens it. Once it is
     * connected, the start page stands first (ANF-WP-421 (2)), then the pages that ask for a decision
     * (the pages of the site, where the menu holds them, and the other plugins that take hold of the
     * sign-in), then the settings, the diagnosis, the log and the hints, and the setup last (UC-01,
     * ANF-KERN-607). Before the connection the start page has an address without a menu entry, which
     * leads to the setup.
     *
     * @param string $capability The capability they need.
     * @param bool   $site_pages True where the menu also holds the pages of the site.
     */
    private static function installation_pages(string $capability, bool $site_pages): void
    {
        try {
            $connected = SetupState::Connected === \TuurioId\WordPress\CoreServices::instance()->setup->state();
        } catch (\RuntimeException) {
            // Without the stored state the menu opens the setup, which reports the failure.
            $connected = \false;
        }
        $setup = array(self::SETUP, \TuurioId\WordPress\Wording::text(UserMessage::SetupTitle), \TuurioId\WordPress\Texts::text(UserMessage::SetupMenu), $capability, array(\TuurioId\WordPress\SetupScreen::class, 'show'), array(\TuurioId\WordPress\SetupScreen::class, 'load'));
        $start = array(self::START, StartTexts::start('title', \TuurioId\WordPress\Wording::product()), StartTexts::start('menu'), $capability, array(StartScreen::class, 'show'), array(StartScreen::class, 'load'));
        // A counter is read only for an account that may open the page behind it (ANF-WP-516 (b)).
        $accounts = $site_pages ? self::account_counts() : array('waiting' => 0, 'requests' => 0);
        $decisions = current_user_can($capability) ? MenuCounts::decisions() : 0;
        $pages = array_merge($connected ? array($start) : array($setup), $site_pages ? self::site_pages($accounts) : array(), array(array(self::OTHER_PLUGINS, DiagnosisTexts::other_plugins_title(), MenuCounts::decisions_label(DiagnosisTexts::other_plugins_title(), $decisions), $capability, array(OtherPluginsScreen::class, 'show'), array(OtherPluginsScreen::class, 'load')), array(self::SETTINGS, \TuurioId\WordPress\Wording::text(UserMessage::SettingsTitle), \TuurioId\WordPress\Texts::text(UserMessage::SettingsMenu), $capability, array(\TuurioId\WordPress\SettingsScreen::class, 'show'), array(\TuurioId\WordPress\SettingsScreen::class, 'load')), array(self::DIAGNOSIS, \TuurioId\WordPress\Wording::text(UserMessage::DiagnosisTitle), \TuurioId\WordPress\Texts::text(UserMessage::DiagnosisMenu), $capability, array(DiagnosisScreen::class, 'show'), array(DiagnosisScreen::class, 'load')), array(self::LOG, LogTexts::log_title(), LogTexts::log_menu(), $capability, array(LogScreen::class, 'show'), array(LogScreen::class, 'load')), array(self::LIMITS, \TuurioId\WordPress\Texts::text(UserMessage::RisksHeading), LimitsTexts::limits_menu(), $capability, array(LimitsScreen::class, 'show'), array(LimitsScreen::class, 'load'))), $connected ? array($setup) : array());
        self::menu($pages, $accounts['waiting'] + $accounts['requests'] + $decisions);
        if ($site_pages) {
            self::account_tabs();
        }
        if (!$connected) {
            self::page_without_entry($start[1], $start[2], $capability, self::START, $start[4], $start[5]);
        }
        // The page has no menu entry; the plugin list links to it.
        self::page_without_entry(SwitchOffTexts::switch_off_title(), SwitchOffTexts::switch_off_title(), $capability, self::SWITCH_OFF, array(SwitchOffScreen::class, 'show'), array(SwitchOffScreen::class, 'load'));
    }
    /**
     * Registers a page of the plugin that has no menu entry of its own.
     *
     * The page is registered below the plugin's menu like every other, so that WordPress knows its
     * title and its menu, and its entry is taken out again just before WordPress draws the menu
     * ({@see self::hide_entries()}). A page registered without a parent has no title for WordPress,
     * and WordPress's header then passes null where PHP expects text, which PHP reports since 8.1
     * (ANF-WP-410 (1) (c)).
     *
     * @param string   $title      The page's title.
     * @param string   $menu_title The label WordPress keeps for the entry.
     * @param string   $capability The capability the page needs.
     * @param string   $slug       The page's slug.
     * @param callable $show       What writes the page.
     * @param callable $load       What prepares the page.
     *
     * @phpstan-param callable(): void $show
     * @phpstan-param callable(): void $load
     */
    private static function page_without_entry(string $title, string $menu_title, string $capability, string $slug, callable $show, callable $load): void
    {
        self::hooked(add_submenu_page(self::$parent, $title, $menu_title, $capability, $slug, $show), $load);
        if (!in_array($slug, self::$without_entry, \true)) {
            self::$without_entry[] = $slug;
        }
        if (\false === has_action('admin_head', array(self::class, 'hide_entries'))) {
            add_action('admin_head', array(self::class, 'hide_entries'), \PHP_INT_MAX, 0);
        }
    }
    /**
     * Takes the entries of the pages without a menu entry out of the plugin's menu; hooked into
     * `admin_head`, after WordPress has read the page's title and menu and before it draws the menu.
     *
     * The pages keep their addresses, their capability and their load hooks, which WordPress fixed when
     * they were registered; only the list WordPress draws the menu from loses the entries. While such a
     * page is shown, the plugin's menu stays open, because WordPress found the page's menu before.
     */
    public static function hide_entries(): void
    {
        foreach (self::$without_entry as $slug) {
            remove_submenu_page(self::$parent, $slug);
        }
    }
    /**
     * Returns the menu entry of the pages each site keeps: one entry "Accounts and approvals", which
     * opens the waiting room; the four-eyes requests and the linked accounts are its other tabs
     * ({@see self::account_tabs()}). Its label carries the counter of what waits there.
     *
     * @param array{waiting: int, requests: int} $counts The numbers of {@see self::account_counts()}.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: callable(): void, 5: callable(): void}> Per
     *                                                 page: slug, title, menu entry, capability, what
     *                                                 writes the page and what prepares it.
     */
    private static function site_pages(array $counts): array
    {
        return array(array(self::WAITING, AdminTexts::waiting_title(), MenuCounts::accounts_label(AdminTexts::accounts_menu(), $counts), \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY, array(WaitingRoomScreen::class, 'show'), array(WaitingRoomScreen::class, 'load')));
    }
    /**
     * Returns what waits behind "Accounts and approvals", for its counter (ANF-WP-516 (b)).
     *
     * @return array{waiting: int, requests: int} The numbers; both 0, without reading anything, for an
     *                                            account that may not open the page.
     */
    private static function account_counts(): array
    {
        if (!current_user_can(\TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
            return array('waiting' => 0, 'requests' => 0);
        }
        return MenuCounts::accounts();
    }
    /**
     * Registers the other tabs of "Accounts and approvals" without an entry of their own
     * ({@see self::page_without_entry()}): the four-eyes requests and the linked accounts keep their
     * addresses, forms and capability, and the menu marks the one entry while they are shown.
     */
    private static function account_tabs(): void
    {
        self::page_without_entry(LinksTexts::approvals_title(), LinksTexts::approvals_menu(), \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY, self::APPROVALS, array(ApprovalsScreen::class, 'show'), array(ApprovalsScreen::class, 'load'));
        self::page_without_entry(AdminTexts::links_title(), AdminTexts::links_menu(), \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY, self::LINKS, array(LinkedAccountsScreen::class, 'show'), array(LinkedAccountsScreen::class, 'load'));
        add_filter('submenu_file', array(self::class, 'menu_entry'));
    }
    /**
     * Tells whether WordPress shows a tab of "Accounts and approvals" that has no menu entry.
     *
     * @return bool True on the four-eyes requests or the linked accounts.
     */
    private static function on_account_tab(): bool
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        return in_array($plugin_page, array(self::APPROVALS, self::LINKS), \true);
    }
    /**
     * Marks the entry "Accounts and approvals" while one of its other tabs is shown; hooked into
     * `submenu_file`.
     *
     * @param mixed $file The entry WordPress found.
     *
     * @return mixed The waiting room's entry on such a tab, otherwise what WordPress found.
     */
    public static function menu_entry(mixed $file): mixed
    {
        return self::on_account_tab() ? self::WAITING : $file;
    }
    /**
     * Returns the tabs of "Accounts and approvals", in their order: the waiting room, the four-eyes
     * requests and the linked accounts.
     *
     * @return array<string, array{0: string, 1: string}> Per page its tab: the name and the address.
     */
    public static function account_tab_list(): array
    {
        return array(self::WAITING => array(AdminTexts::waiting_menu(), self::url(self::WAITING)), self::APPROVALS => array(LinksTexts::approvals_menu(), self::url(self::APPROVALS)), self::LINKS => array(AdminTexts::links_menu(), self::url(self::LINKS)));
    }
    /**
     * Registers pages as the plugin's menu, in their order.
     *
     * WordPress opens a menu with its first entry and puts the page the menu was registered with
     * first. The menu is therefore registered with the first page of the order, so that no entry
     * stands twice and none stands ahead of the order; the address of a page does not depend on it.
     *
     * The label of the menu carries the sum of the counters of its entries (ANF-WP-516 (b)). WordPress
     * derives the hook names of all pages below a menu from the label of the menu, so a label with a
     * number in it would rename every page of the plugin whenever the number changes. While the menu is
     * registered, the name WordPress derives is therefore held to the one of the bare label
     * ({@see self::hook_name()}).
     *
     * @param array<int, array{0: string, 1: string, 2: string, 3: string, 4: callable(): void, 5: callable(): void}> $pages Per
     *                                                 page: slug, title, menu entry, capability, what
     *                                                 writes the page and what prepares it.
     * @param int                                                                                                     $sum   The
     *                                                 sum of the counters of the entries; 0 for none.
     */
    private static function menu(array $pages, int $sum): void
    {
        $first = $pages[0] ?? null;
        if (null === $first) {
            return;
        }
        self::$parent = $first[0];
        self::$menu_label = MenuCounts::sum_label(\TuurioId\WordPress\Wording::product(), $sum);
        add_filter('sanitize_title', array(self::class, 'hook_name'), \PHP_INT_MAX, 2);
        $hook = add_menu_page($first[1], self::$menu_label, $first[3], $first[0], $first[4], self::ICON);
        remove_filter('sanitize_title', array(self::class, 'hook_name'), \PHP_INT_MAX);
        self::hooked($hook, $first[5]);
        foreach ($pages as $page) {
            self::hooked(add_submenu_page($first[0], $page[1], $page[2], $page[3], $page[0], $page[4]), $page[5]);
        }
    }
    /**
     * Keeps the name WordPress derives from the label of the menu free of the counter; hooked into
     * `sanitize_title` only while the menu is registered.
     *
     * @param mixed $title The name WordPress derived so far.
     * @param mixed $raw   The text it was derived from.
     *
     * @return mixed For the label of the menu with a counter the name of the bare label, otherwise the
     *               name unchanged; the bare label itself is left to WordPress, so the name it gets is
     *               the one every other text gets.
     */
    public static function hook_name(mixed $title, mixed $raw = ''): mixed
    {
        $bare = \TuurioId\WordPress\Wording::product();
        return self::$menu_label !== $bare && self::$menu_label === $raw ? sanitize_title($bare) : $title;
    }
    /**
     * Notes a page's hook suffix and adds its load hook, last.
     *
     * @param string|false $hook The hook suffix WordPress returned, or false if it refused the page.
     * @param callable     $load The page's load callback.
     */
    private static function hooked(string|false $hook, callable $load): void
    {
        if (\false === $hook || '' === $hook) {
            return;
        }
        if (!in_array($hook, self::$hooks, \true)) {
            self::$hooks[] = $hook;
        }
        add_action('load-' . $hook, $load, self::LOAD_PRIORITY);
    }
}

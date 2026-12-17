<?php

/**
 * The way to the setup right after the plugin was activated in the list of plugins.
 *
 * Use case UC-01 step 1. Requirement ANF-WP-421 (1): after the activation through the list of plugins
 * the administrator who activated is led to the setup once; not when several plugins are activated
 * together, not for an activation through the command line or an interface, and not on a website
 * that is connected already. Nothing outside the website is contacted for it (ANF-WP-408).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\SetupState;
/**
 * Remembers at the activation who activated, and leads that administrator to the setup with the next
 * page of the administration.
 *
 * WordPress activates a plugin in a request of its own and then loads the list of plugins; the hook of
 * the activation cannot redirect itself. So the activation leaves a mark for the acting account, and
 * the next page of the administration that account opens takes the mark and redirects.
 *
 * Why a positive rule at the activation: only the request "activate this one plugin" of the list of
 * plugins leaves the mark ({@see self::single_activation()}). Activating several plugins together, the
 * command line, the REST interface and an activation by code are all other requests and leave none,
 * so no case has to be listed and none can be forgotten.
 *
 * The mark is taken before the redirect, so a failure after it leads nobody in circles, and it expires
 * by itself. Example: `SetupRedirect::remember(); $address = SetupRedirect::due();`
 */
final class SetupRedirect
{
    /**
     * The beginning of the key of the mark in the short-lived store; the account follows.
     */
    private const KEY = 'setup-redirect:';
    /**
     * How long the mark holds, in seconds: the time between the activation and the next page.
     */
    private const SECONDS = 120;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the redirect to the pages of the administration.
     */
    public static function register(): void
    {
        add_action('admin_init', array(self::class, 'redirect'), 1, 0);
    }
    /**
     * Leaves the mark for the acting account, if this request activates this one plugin through the
     * list of plugins and the website is not connected yet; called at the end of the activation.
     *
     * A failure leaves no mark and never stops the activation.
     */
    public static function remember(): void
    {
        try {
            $user = get_current_user_id();
            $core = \TuurioId\WordPress\CoreServices::instance();
            if ($user > 0 && self::single_activation() && SetupState::Connected !== $core->setup->state()) {
                $core->parts->short_lived->put(self::KEY . $user, '1', self::SECONDS);
            }
        } catch (\Throwable $failure) {
            unset($failure);
        }
    }
    /**
     * Takes the mark of the acting account and returns where to lead it.
     *
     * @return string|null The address of the setup; null without a mark, for an account that may not
     *                     open the setup, on a connected website, and in a request that shows no page
     *                     (a background request, or the list of plugins after several plugins were
     *                     activated together).
     */
    public static function due(): ?string
    {
        $user = get_current_user_id();
        if ($user <= 0 || wp_doing_ajax() || wp_doing_cron() || defined('REST_REQUEST') && REST_REQUEST) {
            return null;
        }
        try {
            $core = \TuurioId\WordPress\CoreServices::instance();
            if (null === $core->parts->short_lived->take(self::KEY . $user)) {
                return null;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells which page WordPress shows; nothing changes.
            if (isset($_GET['activate-multi']) || !current_user_can(\TuurioId\WordPress\AdminPages::capability(\TuurioId\WordPress\AdminPages::SETUP)) || SetupState::Connected === $core->setup->state()) {
                return null;
            }
        } catch (\Throwable $failure) {
            unset($failure);
            return null;
        }
        return \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP);
    }
    /**
     * Leads the account that just activated the plugin to the setup; hooked into `admin_init`.
     */
    public static function redirect(): void
    {
        $address = self::due();
        if (null !== $address && wp_safe_redirect($address)) {
            exit;
        }
    }
    /**
     * Tells whether this request is "activate this one plugin" of the list of plugins.
     *
     * @return bool True for `plugins.php?action=activate&plugin=…` with this plugin's main file.
     */
    private static function single_activation(): bool
    {
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- WordPress checked the nonce of the activation before it called the hook; this only reads which request it is.
        $action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        $plugin = isset($_GET['plugin']) && is_string($_GET['plugin']) ? sanitize_text_field(wp_unslash($_GET['plugin'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        return is_admin() && 'plugins.php' === $pagenow && 'activate' === $action && plugin_basename(\TuurioId\WordPress\PluginLifecycle::main_file()) === $plugin && !(defined('WP_CLI') && WP_CLI);
    }
}

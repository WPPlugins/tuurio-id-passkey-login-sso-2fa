<?php

/**
 * Deactivates the plugin when another plugin keeps the sessions of WordPress in a store of its own.
 *
 * Use cases UC-03, UC-05 and UC-12. Requirement ANF-WP-301: the plugin begins and ends sessions in the
 * store of WordPress ({@see SessionStore}); in another store it could neither begin a session that
 * WordPress accepts nor end one safely. Once the website is connected, the plugin then deactivates
 * itself through WordPress, so that everybody signs in with a password again, locks no account, mails
 * the administrators the plugin it found and their options, and shows the acting administrator a
 * notice, or a page of its own where the deactivation ended their session. Activating it again is refused while the store is replaced ({@see PluginLifecycle::refusals()}).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\SessionStoreCheck;
use TuurioId\WordPress\CoreTexts\LabelTexts;
/**
 * Looks once per request, after every plugin added its filters, whether WordPress keeps the sessions
 * itself, and switches the plugin off if not.
 *
 * Example: `SessionStoreSwitch::register();` from {@see Plugin::boot()}.
 */
final class SessionStoreSwitch
{
    /**
     * True while the plugin deactivates itself, inside the call of `deactivate_plugins()`.
     *
     * @var bool
     */
    private static bool $switching_off = \false;
    /**
     * The names of the plugins found in this request, for the notice.
     *
     * @var string
     */
    private static string $names = '';
    /**
     * True if the account of this request administered the website before the deactivation ended its
     * session through Tuurio; it is the acting administrator and sees the notice.
     *
     * @var bool
     */
    private static bool $administrator = \false;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the look at the store; on `wp_loaded`, after every plugin and the theme added their filters.
     */
    public static function register(): void
    {
        add_action('wp_loaded', array(self::class, 'look'), \PHP_INT_MAX, 0);
    }
    /**
     * Deactivates the plugin if another plugin keeps the sessions and the website is connected.
     *
     * A website that is not connected has no sign-in through Tuurio to stop; its diagnosis shows the
     * state ({@see SessionStoreCheck}). The e-mail goes out first, so that the administrators learn of it
     * even if the deactivation fails; a failing e-mail stops nothing.
     */
    public static function look(): void
    {
        self::$administrator = \false;
        if (\TuurioId\WordPress\SessionHooks::session_store_is_wordpress()) {
            return;
        }
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (null === $core->settings->connection()) {
            return;
        }
        $owners = new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        self::$names = SessionStoreCheck::names($owners);
        $core->log->warning('tuurio-id.wp.session-store-replaced', array('plugins' => array_keys($owners->on(array(SessionStoreCheck::HOOK)))));
        try {
            $core->session_store_notices->report(SessionStoreCheck::CAUSE, home_url('/'), self::$names);
        } catch (\Throwable $failure) {
            $core->log->error('tuurio-id.wp.session-store-mail-failed', array('error' => $failure::class));
        }
        if (!function_exists('deactivate_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        // Read before the deactivation: it ends the acting administrator's session through Tuurio and
        // with it the signed-in account of this request, which would hide the notice from them.
        self::$administrator = is_admin() && current_user_can(\TuurioId\WordPress\Plugin::ADMIN_CAPABILITY);
        self::$switching_off = \true;
        try {
            deactivate_plugins(plugin_basename(\TuurioId\WordPress\PluginLifecycle::main_file()), \false, is_multisite());
        } finally {
            self::$switching_off = \false;
        }
        if (!is_admin()) {
            return;
        }
        if (self::$administrator && !is_user_logged_in()) {
            // The deactivation ended the acting administrator's session through Tuurio; WordPress would
            // now send them to the sign-in page before any notice of the admin area. This answer is the
            // last one the plugin gives, so it explains itself here and leads to the sign-in with a
            // password, which works again.
            wp_die(esc_html(self::notice_text()), esc_html(\TuurioId\WordPress\Wording::product()), array('response' => 200, 'link_url' => esc_url(wp_login_url(admin_url('plugins.php'))), 'link_text' => esc_html(LabelTexts::text(UserMessage::LinkRenewedSignInButton))));
        }
        add_action('admin_notices', array(self::class, 'notice'));
        add_action('network_admin_notices', array(self::class, 'notice'));
    }
    /**
     * Returns the explanation for the acting administrator.
     *
     * @return string The text, not escaped.
     */
    private static function notice_text(): string
    {
        return \TuurioId\WordPress\HostDiagnosisTexts::text('session_store_switched_off', array(self::$names));
    }
    /**
     * Tells whether the plugin deactivates itself in this request, so that the deactivation locks no
     * account ({@see PluginLifecycle::deactivate()}).
     *
     * @return bool True while it does.
     */
    public static function switching_off(): bool
    {
        return self::$switching_off;
    }
    /**
     * Shows the acting administrator why the plugin is no longer active; hooked into `admin_notices`.
     *
     * The plugin is inactive from the next request on, so this request is the only one that can show
     * it; whether the account may see it was read before the deactivation ended its session.
     */
    public static function notice(): void
    {
        if (!self::$administrator) {
            return;
        }
        echo '<div class="notice notice-error"><p>' . esc_html(self::notice_text()) . '</p></div>';
    }
}

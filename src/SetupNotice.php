<?php

/**
 * The notice in the administration while the setup is not finished.
 *
 * Use case UC-01. Requirements ANF-WP-417 (notices only for accounts with backend access, with
 * occasion and way out; outside the plugin's pages only if they disappear once resolved) and
 * ANF-KERN-601 (reading the state sends nothing). Guideline 11 of the plugin directory: notices are
 * limited in scope, so the reminder stands only where an administrator looks for it.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells an administrator of the website that the setup is not finished, with a link to continue it:
 * on the dashboard, on the list of plugins and on the plugin's own pages ({@see self::PAGES}).
 *
 * It cannot be dismissed and disappears once the website is connected ({@see SetupState::Connected},
 * the core's one definition). Only accounts that can follow the link see it; the setup page itself
 * leaves it out.
 */
final class SetupNotice
{
    /**
     * The pages of WordPress besides the plugin's own on which the reminder stands: the dashboard and
     * the list of plugins, where an administrator returns after activating the plugin.
     */
    public const PAGES = array('index.php', 'plugins.php');
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the notice if it is due; hooked into `admin_notices`.
     */
    public static function show(): void
    {
        $plugin_page = \TuurioId\WordPress\Site::admin_page_global('plugin_page');
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
        if (\TuurioId\WordPress\AdminPages::SETUP === $plugin_page || !current_user_can(\TuurioId\WordPress\AdminPages::capability(\TuurioId\WordPress\AdminPages::SETUP))) {
            return;
        }
        if (!\TuurioId\WordPress\AdminPages::on_own_page() && !in_array($pagenow, self::PAGES, \true)) {
            return;
        }
        try {
            $state = \TuurioId\WordPress\CoreServices::from_wordpress()->setup->state();
        } catch (\RuntimeException) {
            return;
        }
        if (SetupState::Connected === $state) {
            return;
        }
        echo '<div class="notice notice-warning"><p><img class="tuurio-id-mark" src="' . esc_url(\TuurioId\WordPress\AdminPages::mark_url()) . '" width="16" height="16" alt="" style="vertical-align:text-bottom;margin-right:4px"> ' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::NoticeSetupUnfinished)) . ' <a href="' . esc_url(\TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::SETUP)) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::NoticeContinueSetup)) . '</a></p></div>';
    }
}

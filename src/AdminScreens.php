<?php

/**
 * The module of the plugin's pages in the administration: menus, styles, forms and the plugin list.
 *
 * Use cases UC-01 to UC-03, UC-05 to UC-08, UC-20 to UC-22, UC-24 and UC-25. Requirements ANF-WP-106,
 * ANF-WP-112 (in a network the settings of the installation in the network administration),
 * ANF-WP-402, ANF-WP-407 (1) (the link next to "Deactivate"), ANF-WP-410 (2) (styles and scripts
 * only through the functions of WordPress) and ANF-WP-413.
 *
 * Module description. Purpose: the binding's pages in the administration render what the core's page
 * objects say and pass their forms to the core. API: {@see self::register()}; the pages are
 * {@see SetupScreen}, {@see SettingsScreen} and the classes in `Admin\`, their forms
 * {@see Admin\Forms} and {@see SetupForms}. Dependencies: {@see CoreServices}, the administration of
 * WordPress. Errors: a form with a wrong nonce ends with WordPress's own page; every other refusal is
 * the core's message on the page. Side effects: only the core writes; the binding sends headers and
 * cookies on the pages' load hooks. Example: `AdminScreens::register();` once while the plugin boots
 * adds the menu "Tuurio ID" for administrators.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Admin\Forms;
use TuurioId\WordPress\Admin\SwitchOffScreen;
/**
 * Adds the hooks of the plugin's pages in the administration.
 *
 * Registering the same callback on the same hook and priority twice keeps one registration in
 * WordPress, so this module may run beside the registrations {@see Plugin::boot()} still adds itself.
 */
final class AdminScreens
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the menus, the styles, the forms and the link in the plugin list.
     */
    public static function register(): void
    {
        add_action('admin_menu', array(\TuurioId\WordPress\AdminPages::class, 'register'));
        add_action('network_admin_menu', array(\TuurioId\WordPress\AdminPages::class, 'register_network'));
        add_action('admin_enqueue_scripts', array(\TuurioId\WordPress\AdminPages::class, 'enqueue'));
        add_action('admin_page_access_denied', array(\TuurioId\WordPress\AdminPages::class, 'redirect_old_page'));
        \TuurioId\WordPress\SetupForms::register();
        Forms::register();
        $file = SwitchOffScreen::plugin_file();
        add_filter('plugin_action_links_' . $file, array(SwitchOffScreen::class, 'action_link'));
        add_filter('network_admin_plugin_action_links_' . $file, array(SwitchOffScreen::class, 'action_link'));
    }
}

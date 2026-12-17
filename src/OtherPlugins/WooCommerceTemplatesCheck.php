<?php

/**
 * The check of templates of WooCommerce a theme replaces.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-501 (diagnosis part): a theme that replaces the login
 * templates of WooCommerce ("My account" and checkout) without the action hooks the plugin needs for
 * the two-step form is named; the server-side lock (ANF-WP-205) applies unchanged.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
/**
 * Looks for the templates in the active theme (child theme first, then its parent), as WooCommerce
 * does, and scans each replaced template for the hooks.
 *
 * The login form of "My account" needs `woocommerce_login_form_end`, where the plugin adds "Sign in with …"
 * ({@see WooCommerceForms::register()}); the two steps come from the form's class, not from a hook;
 * the checkout's template may call `woocommerce_login_form()` instead, which loads the shared login
 * template `global/form-login.php`, checked the same way when the theme replaces it. Without
 * WooCommerce there is nothing to check, which is in order.
 */
final class WooCommerceTemplatesCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-501';
    /**
     * The hooks the plugin hangs on in the login form: the action that shows "Sign in with …"
     * ({@see WooCommerceForms::register()}).
     */
    public const HOOKS = array('woocommerce_login_form_end');
    /**
     * Templates with a login form, relative to the template folder of WooCommerce, and whether a call
     * of `woocommerce_login_form()` in them is enough.
     */
    public const TEMPLATES = array('myaccount/form-login.php' => \false, 'checkout/form-login.php' => \true, 'global/form-login.php' => \false);
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'templates of the active theme';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        if (!function_exists('WC') || !class_exists('WooCommerce', \false)) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'woocommerce_not_active');
        }
        $folder = WC()->template_path();
        $missing = array();
        foreach (self::TEMPLATES as $template => $call_is_enough) {
            $file = self::replaced($folder . $template);
            if (null === $file) {
                continue;
            }
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file of the active theme.
            $content = (string) file_get_contents($file);
            if (!self::has_hooks($content, $call_is_enough)) {
                $missing[] = $template;
            }
        }
        $theme = (string) wp_get_theme()->get('Name');
        if (array() === $missing) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'woocommerce_templates_ok', array($theme), array('theme' => $theme));
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'woocommerce_templates_without_hooks', array($theme, implode(', ', $missing)), array('theme' => $theme, 'templates' => $missing));
    }
    /**
     * Returns the theme's file that replaces a template of WooCommerce.
     *
     * @param string $template The template, relative to the theme's folder.
     *
     * @return string|null The file, or null if the theme does not replace the template.
     */
    private static function replaced(string $template): ?string
    {
        foreach (array_unique(array(get_stylesheet_directory(), get_template_directory())) as $directory) {
            $file = trailingslashit($directory) . $template;
            if (is_readable($file)) {
                return $file;
            }
        }
        return null;
    }
    /**
     * Tells whether a template offers the hooks.
     *
     * @param string $content        The template's code.
     * @param bool   $call_is_enough Whether a call of `woocommerce_login_form()` is enough.
     *
     * @return bool True if every hook is named, or the call is there where it is enough.
     */
    private static function has_hooks(string $content, bool $call_is_enough): bool
    {
        if ($call_is_enough && 1 === preg_match('/\bwoocommerce_login_form\s*\(/', $content)) {
            return \true;
        }
        foreach (self::HOOKS as $hook) {
            if (1 !== preg_match('/[\'"]' . preg_quote($hook, '/') . '[\'"]/', $content)) {
                return \false;
            }
        }
        return \true;
    }
}

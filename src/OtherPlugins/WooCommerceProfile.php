<?php

/**
 * The profile of a linked account on WooCommerce's account pages.
 *
 * Use cases UC-16 (steps 2 and 4, F2) and UC-22 (step 5). Requirements ANF-WP-503 (WooCommerce's
 * "Account details": the address read-only, no password fields, a submitted change of address or
 * password refused), ANF-WP-508 (the box of the core on "Account details" and the dashboard of "My
 * account"), ANF-WP-413 and ANF-KERN-614 (markup and classes of WooCommerce, no stylesheet of its own),
 * ANF-KERN-433 (every value escaped for its place) and ANF-WP-215 (a development of its own for the
 * entry of WooCommerce, in the building block "other plugins").
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\ProfileFields;
/**
 * Shows the box of the core and the address only for reading on WooCommerce's pages, with the rules
 * of {@see ProfileFields}.
 *
 * WooCommerce has no filter for its address field. Its "Account details" are changed where WordPress
 * hands over what the shortcode of "My account" wrote ({@see self::account_details()}). If a theme or a
 * later version writes the field differently and the field is not found, or WooCommerce writes
 * "Account details" outside its shortcode, the page stays as it is and the refusal of every submitted
 * change still protects the address.
 *
 * Names of WooCommerce, checked in WooCommerce 11.2.1: the template `myaccount/form-edit-account.php`
 * (templates/myaccount/form-edit-account.php, template version 11.0.0: field `account_email`, the
 * fieldset with `password_current`, `password_1` and `password_2`, the action
 * `woocommerce_before_edit_account_form` at line 25), the shortcode `woocommerce_my_account`
 * (includes/class-wc-shortcodes.php), whose output WordPress hands to `do_shortcode_tag`
 * (wp-includes/shortcodes.php:447),
 * `woocommerce_account_dashboard` (templates/myaccount/dashboard.php:65) and
 * `woocommerce_save_account_details_errors` with the submitted values `user_email` and `user_pass`
 * (includes/class-wc-form-handler.php:437, :458 and :463).
 *
 * Example: `WooCommerceProfile::register();`
 */
final class WooCommerceProfile
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks; called by {@see ProfileFields::register()} through {@see Additions::profile()},
     * after the hooks of WordPress's profile.
     */
    public static function register(): void
    {
        add_filter('do_shortcode_tag', array(self::class, 'account_details'), \PHP_INT_MAX, 2);
        add_action('woocommerce_before_edit_account_form', array(self::class, 'woocommerce_box'));
        add_action('woocommerce_account_dashboard', array(self::class, 'woocommerce_box'));
        add_action('woocommerce_save_account_details_errors', array(self::class, 'refuse_account_details'), \PHP_INT_MAX, 2);
    }
    /**
     * The template of WooCommerce's "Account details".
     */
    public const ACCOUNT_TEMPLATE = 'myaccount/form-edit-account.php';
    /**
     * The shortcode of WooCommerce that writes "My account" with its "Account details".
     */
    public const ACCOUNT_SHORTCODE = 'woocommerce_my_account';
    /**
     * Shows the box of the core on WooCommerce's "Account details" and dashboard (ANF-WP-508), with
     * the markup of WooCommerce's notices.
     */
    public static function woocommerce_box(): void
    {
        $user = wp_get_current_user();
        $box = $user->exists() ? ProfileFields::box($user) : null;
        if (null === $box) {
            return;
        }
        echo '<div class="woocommerce-info" role="status">';
        ProfileFields::print_box_body($box, ProfileFields::service_name($box));
        echo '</div>';
    }
    /**
     * Makes the address read-only and takes the password fields out of WooCommerce's "Account details"
     * of a linked account; hooked into `do_shortcode_tag`, where WordPress hands over what the shortcode
     * of "My account" wrote (ANF-WP-503).
     *
     * WordPress prints what this filter returns; the plugin captures and prints nothing itself. Only an
     * output that holds the address field of "Account details" is changed, so the other pages of
     * "My account" stay as they are.
     *
     * @param mixed $output What the shortcode wrote.
     * @param mixed $tag    The shortcode.
     *
     * @return mixed The output.
     */
    public static function account_details(mixed $output, mixed $tag = ''): mixed
    {
        if (!is_string($output) || self::ACCOUNT_SHORTCODE !== $tag) {
            return $output;
        }
        $user = wp_get_current_user();
        if (!$user->exists() || !ProfileFields::is_linked($user)) {
            return $output;
        }
        $box = ProfileFields::box($user);
        if (null === $box) {
            return $output;
        }
        $fixed = ProfileFields::read_only_email($output, 'account_email', ProfileFields::note($box));
        return $fixed === $output ? $output : self::without_password_fields($fixed);
    }
    /**
     * Refuses a change of address or password of a linked account sent with "Account details"
     * (ANF-WP-503).
     *
     * @param mixed $errors The errors of the form.
     * @param mixed $user   The submitted values.
     */
    public static function refuse_account_details(mixed $errors = null, mixed $user = null): void
    {
        if (!$errors instanceof \WP_Error || !is_object($user) || !isset($user->ID) || !is_numeric($user->ID)) {
            return;
        }
        $stored = get_userdata((int) $user->ID);
        if (!$stored instanceof \WP_User || !ProfileFields::is_linked($stored)) {
            return;
        }
        if (isset($user->user_email) && is_string($user->user_email) && ProfileFields::is_changed($stored->user_email, $user->user_email)) {
            $errors->add('tuurio_id_email_refused', ProfileFields::refused_text());
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the nonce before it fired the action; only whether a field was sent is read.
        if (isset($user->user_pass) || !empty($_POST['password_1']) || !empty($_POST['password_current'])) {
            $errors->add('tuurio_id_password_refused', esc_html__('This account uses the login service. You can\'t use or change a WordPress password for this account.', 'tuurio-id-passkey-login-sso-2fa'));
        }
    }
    /**
     * Removes the password fields of WooCommerce's "Account details".
     *
     * The fieldset that holds the new password goes as a whole; if the markup has no such fieldset,
     * each paragraph with a password field goes.
     *
     * @param string $html The markup of the form.
     *
     * @return string The markup without password fields.
     */
    public static function without_password_fields(string $html): string
    {
        $without = (string) preg_replace('/<fieldset\b[^>]*>(?:(?!<\/fieldset>).)*?\bname=(["\'])password_1\1.*?<\/fieldset>/si', '', $html);
        if ($without !== $html) {
            return $without;
        }
        return (string) preg_replace('/<p\b[^>]*>(?:(?!<\/p>).)*?<input\b[^>]*\btype=(["\'])password\1.*?<\/p>/si', '', $html);
    }
}

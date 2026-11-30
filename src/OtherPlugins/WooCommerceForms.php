<?php

/**
 * The sign-in and registration forms of WooCommerce in two steps.
 *
 * Use cases UC-12 steps 0 and 1 and UC-10 step 1. Requirements ANF-WP-501 (the login forms of "My
 * account" and the checkout in two steps, with the sign-in button of ANF-KERN-610), ANF-WP-502 (the
 * button "Register with …"; with the own password sign-in off only that button), ANF-WP-402
 * (`frame-ancestors 'self'` on these pages), ANF-WP-202 (step 1 not cached) and ANF-WP-215 (a
 * development of its own for the entry of WooCommerce, in the building block "other plugins").
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\Response;
use TuurioId\WordPress\Router;
/**
 * Makes the sign-in of WooCommerce two-step and offers the sign-in through Tuurio there, with the steps
 * of {@see LoginPage}.
 *
 * On WooCommerce the inside of its login form is replaced, so the theme's template, its opening tag
 * and its classes stay. While the website is not connected to Tuurio, or while an administrator
 * suspended the sign-in service in the forms of WooCommerce, the plugin leaves every form as it is.
 *
 * Names of WooCommerce relied on, checked in WooCommerce 11.2.1 of the test installation:
 * `woocommerce_before_template_part` and `woocommerce_after_template_part` (`includes/wc-core-functions.php`
 * lines 350 and 354), the login form with the classes `woocommerce-form-login` and the field `username`
 * and the action `woocommerce_login_form_end` (`templates/myaccount/form-login.php` lines 34, 40, 60;
 * `templates/global/form-login.php` lines 27, 35, 59), the registration form `woocommerce-form-register`
 * (`templates/myaccount/form-login.php` line 72), its sign-in handled on `wp_loaded` with priority 20
 * (`includes/class-wc-form-handler.php` line 53), `woocommerce_checkout_registration_enabled`
 * (`includes/class-wc-checkout.php` line 238), the option `woocommerce_enable_delayed_account_creation`
 * (`src/Blocks/BlockTypes/OrderConfirmation/CreateAccount.php` line 112), `woocommerce_before_checkout_form`
 * (`templates/checkout/form-checkout.php` line 22) and `woocommerce_thankyou`
 * (`templates/checkout/thankyou.php` line 97).
 *
 * Example: `WooCommerceForms::register();`
 */
final class WooCommerceForms
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks; called by {@see LoginPage::register()} through {@see Additions::login_page()},
     * after the hooks of the sign-in page of WordPress.
     */
    public static function register(): void
    {
        add_action('template_redirect', array(self::class, 'woocommerce_headers'), \PHP_INT_MAX, 0);
        add_filter('do_shortcode_tag', array(self::class, 'woocommerce_shortcode'), \PHP_INT_MAX - 1, 2);
        add_filter('render_block_woocommerce/classic-shortcode', array(self::class, 'woocommerce_checkout_block'), \PHP_INT_MAX - 1, 1);
        add_action('woocommerce_login_form_end', array(self::class, 'tuurio_button'), 10, 0);
        add_filter('woocommerce_checkout_registration_enabled', array(self::class, 'woocommerce_registration'), \PHP_INT_MAX, 1);
        add_filter('pre_option_woocommerce_enable_delayed_account_creation', array(self::class, 'delayed_account_creation'), \PHP_INT_MAX, 1);
        add_action('woocommerce_before_checkout_form', array(self::class, 'checkout_register_button'), 5, 0);
        add_action('woocommerce_thankyou', array(self::class, 'checkout_register_button'), 5, 0);
    }
    /**
     * Adds "Sign in with …" to WooCommerce's password forms; hooked into `woocommerce_login_form_end`.
     *
     * The same button as on the sign-in page of WordPress ({@see LoginPage::tuurio_button()}), but not
     * while an administrator suspended the sign-in service in the forms of WooCommerce (ANF-WP-217 (1a)).
     */
    public static function tuurio_button(): void
    {
        if (\TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::suspended()) {
            return;
        }
        LoginPage::tuurio_button();
    }
    /**
     * Forgets what this request did; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$checkout_shown = \false;
    }
    /**
     * Shortcodes of WooCommerce that write a sign-in form, each with the template of WooCommerce its
     * output is made of for a visitor who is not signed in.
     *
     * @var array<string, string>
     */
    public const WOOCOMMERCE_SHORTCODES = array('woocommerce_my_account' => 'myaccount/form-login.php', 'woocommerce_checkout' => 'global/form-login.php');
    /**
     * True once the page has its "Register with …" above the checkout or the order confirmation; the
     * classic hooks and the blocks may both ask on one page.
     *
     * @var bool
     */
    private static bool $checkout_shown = \false;
    /**
     * Sends the headers of WooCommerce's sign-in forms; hooked into `template_redirect` with the last
     * priority (ANF-WP-202, ANF-WP-402).
     */
    public static function woocommerce_headers(): void
    {
        if (is_user_logged_in() || !function_exists('is_account_page') || !function_exists('is_checkout') || !(is_account_page() || is_checkout()) || !LoginPage::active(CoreServices::instance())) {
            return;
        }
        Response::no_cache();
        Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
    }
    /**
     * Makes the sign-in forms in the output of WooCommerce's shortcodes two-step; hooked into
     * `do_shortcode_tag`, where WordPress hands over what a shortcode wrote (ANF-WP-501, ANF-WP-502).
     *
     * WooCommerce writes "My account" and the classic checkout through these shortcodes, and WordPress
     * prints what this filter returns; the plugin captures and prints nothing itself. A sign-in form
     * WooCommerce writes anywhere else, for example in a theme's own dialog, stays as WooCommerce
     * writes it and carries "Sign in with …" ({@see LoginPage::tuurio_button()}); the lock on the server
     * applies all the same.
     *
     * @param mixed $output What the shortcode wrote.
     * @param mixed $tag    The shortcode.
     *
     * @return mixed The output.
     */
    public static function woocommerce_shortcode(mixed $output, mixed $tag = ''): mixed
    {
        if (!is_string($output) || !is_string($tag) || !isset(self::WOOCOMMERCE_SHORTCODES[$tag])) {
            return $output;
        }
        return self::woocommerce_output($output, self::WOOCOMMERCE_SHORTCODES[$tag]);
    }
    /**
     * Does the same for the classic checkout inside WooCommerce's block for its shortcodes, which calls
     * the checkout without WordPress's shortcodes; hooked into `render_block_woocommerce/classic-shortcode`.
     *
     * @param mixed $content What the block wrote.
     *
     * @return mixed The output.
     */
    public static function woocommerce_checkout_block(mixed $content): mixed
    {
        return is_string($content) ? self::woocommerce_output($content, 'global/form-login.php') : $content;
    }
    /**
     * Returns the output of WooCommerce with its sign-in form in two steps, for a visitor who is not
     * signed in.
     *
     * While an administrator suspended the sign-in service in the forms of WooCommerce, they stay as
     * they are (ANF-WP-217 (1a)).
     *
     * @param string $html     The output.
     * @param string $template The template of WooCommerce the output is made of.
     *
     * @return string The output.
     */
    private static function woocommerce_output(string $html, string $template): string
    {
        $core = CoreServices::instance();
        if ('' === $html || is_user_logged_in() || !LoginPage::active($core) || \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::suspended()) {
            return $html;
        }
        return self::transform_woocommerce($core, $html, $template);
    }
    /**
     * Turns a login template of WooCommerce into the two-step form (ANF-WP-501, ANF-WP-502).
     *
     * The inside of the form with the class `woocommerce-form-login` becomes step 1 unless the core
     * chose the password step; its opening tag stays, with the theme's classes and its hiding at the
     * checkout. On "My account" the registration form stays and gets the sign-in through Tuurio inside it
     * ({@see WooCommerceRegistration::form()}). A template without these classes stays as it is; the
     * lock on the server applies all the same.
     *
     * The target after signing in is the one the form itself carries in its field `redirect`.
     *
     * @param CoreServices $core     The core's services.
     * @param string       $html     The output with the template.
     * @param string       $template The template's name.
     *
     * @return string The output.
     */
    public static function transform_woocommerce(CoreServices $core, string $html, string $template): string
    {
        if (!LoginPage::password_step()) {
            $html = (string) preg_replace_callback('#(<form\b[^>]*\bwoocommerce-form-login\b[^>]*>)(.*?)(</form>)#s', static fn(array $found): string => $found[1] . self::woocommerce_step_one($core, self::form_redirect($found[2])) . $found[3], $html, 1);
        }
        if ('myaccount/form-login.php' === $template) {
            // The registration form stays, also with the own password sign-in off, with the sign-in through
            // Tuurio inside it (variant F, ANF-WP-511, ANF-WP-502 (d)).
            $html = \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::form($core, $html, \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::ACCOUNT_FORM);
        }
        return $html;
    }
    /**
     * Returns the target after signing in that a form of WooCommerce carries in its hidden field
     * `redirect`.
     *
     * @param string $form The inside of the form.
     *
     * @return string The target, or an empty string if the form names none.
     */
    private static function form_redirect(string $form): string
    {
        $tags = new \WP_HTML_Tag_Processor($form);
        while ($tags->next_tag(array('tag_name' => 'input'))) {
            if ('redirect' === $tags->get_attribute('name')) {
                $value = $tags->get_attribute('value');
                return is_string($value) ? $value : '';
            }
        }
        return '';
    }
    /**
     * Returns the inside of WooCommerce's login form for step 1.
     *
     * @param CoreServices $core     The core's services.
     * @param string       $redirect The target after signing in, or an empty string.
     *
     * @return string The markup.
     */
    public static function woocommerce_step_one(CoreServices $core, string $redirect): string
    {
        $contact = LoginPage::contact_line($core, LoginPage::$message);
        return (null === LoginPage::$message ? '' : '<ul class="woocommerce-error" role="alert"><li>' . esc_html(Markup::text(LoginPage::$message, Router::service_name($core))) . '</li>' . (null === $contact ? '' : '<li>' . $contact . '</li>') . '</ul>') . '<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide"><label for="tuurio-id-username">' . esc_html__('E-mail address', 'tuurio-id-passkey-login-sso-2fa') . '&nbsp;<span class="required" aria-hidden="true">*</span></label>' . '<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="tuurio-id-username" autocomplete="username" required="required" aria-required="true" /></p>' . Markup::nonce(LoginPage::NONCE_ACTION) . EntryPointList::field(\TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY) . ('' === $redirect ? '' : Markup::hidden('redirect', $redirect)) . '<p class="form-row"><button type="submit" class="woocommerce-button button woocommerce-form-login__submit wp-element-button" name="' . esc_attr(LoginPage::STEP_FIELD) . '" value="' . esc_attr(LoginPage::STEP_EMAIL) . '">' . esc_html(Markup::text(UserMessage::SignInContinue)) . '</button></p>' . '<p>' . esc_html(Markup::text(UserMessage::SignInOr)) . '</p>' . '<p class="form-row"><button type="submit" class="woocommerce-button button wp-element-button" name="' . esc_attr(LoginPage::STEP_FIELD) . '" value="' . esc_attr(LoginPage::STEP_TUURIO) . '" formnovalidate="formnovalidate">' . esc_html(LoginPage::sign_in_label($core)) . '</button></p>' . LoginPage::help($core, \false);
    }
    /**
     * Switches the registration at WooCommerce's checkout off while the own password sign-in is off and no
     * sign-in through Tuurio is kept for the form; hooked into `woocommerce_checkout_registration_enabled`
     * (ANF-WP-502, ANF-WP-511). Orders as a guest stay.
     *
     * @param mixed $enabled What WooCommerce decided.
     *
     * @return mixed False in that case, otherwise unchanged.
     */
    public static function woocommerce_registration(mixed $enabled): mixed
    {
        $core = CoreServices::instance();
        return LoginPage::active($core) && !$core->paths->passwordSignInIsOn() && null === \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::begun() ? \false : $enabled;
    }
    /**
     * Switches the account creation after the payment off while the own password sign-in is off and no
     * sign-in through Tuurio is kept; hooked into `pre_option_woocommerce_enable_delayed_account_creation`
     * (ANF-WP-502, ANF-WP-511).
     *
     * @param mixed $value The value an earlier filter chose, or false.
     *
     * @return mixed `no` in that case, otherwise unchanged.
     */
    public static function delayed_account_creation(mixed $value): mixed
    {
        $core = CoreServices::instance();
        return LoginPage::active($core) && !$core->paths->passwordSignInIsOn() && null === \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::begun() ? 'no' : $value;
    }
    /**
     * Offers "Register with …" to guests at the checkout and after the payment; hooked into
     * `woocommerce_before_checkout_form` and `woocommerce_thankyou` (ANF-WP-502).
     */
    public static function checkout_register_button(): void
    {
        $core = CoreServices::instance();
        if (is_user_logged_in() || !LoginPage::active($core) || \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::suspended()) {
            return;
        }
        echo wp_kses(self::checkout_register_markup($core), Markup::ALLOWED_HTML);
    }
    /**
     * Returns what stands above the checkout and the order confirmation for guests, once per page:
     * "Register with …", which returns to this page (ANF-WP-502 (c)), or, while a sign-in through Tuurio
     * is kept, the note with which account the person continues (ANF-WP-511).
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The markup, or an empty string once it was given on this page.
     */
    public static function checkout_register_markup(CoreServices $core): string
    {
        if (self::$checkout_shown) {
            return '';
        }
        self::$checkout_shown = \true;
        return \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::begun_note($core) ?? LoginPage::register_button($core, 'woocommerce-form woocommerce-form-register register', \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY, Request::current_uri());
    }
}

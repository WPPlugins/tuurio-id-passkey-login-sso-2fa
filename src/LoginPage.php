<?php

/**
 * The two-step sign-in page of WordPress and the sign-in and registration forms of WooCommerce.
 *
 * Use cases UC-12 step 0 and 1, UC-10 step 1, UC-17 step 1, UC-21 F2 and UC-24 step 2. Requirements
 * ANF-WP-204 (action "login" of `wp-login.php`, also under a renamed address: step 1 asks only for
 * the e-mail address; WordPress's password form only in the case of ANF-KERN-401, prefilled; links
 * through `wp_login_url()`), ANF-WP-208 (the hint for administrators when the page is opened for the
 * backend, otherwise the general help; the same for every account), ANF-WP-501 (the login forms of
 * "My account" and the checkout in two steps, with the sign-in button of ANF-KERN-610), ANF-WP-502
 * (the button "Register with …"; with the own password sign-in off only that button),
 * ANF-WP-402 (`frame-ancestors 'self'` on these pages, nonces on the forms), ANF-WP-202 (step 1 not
 * cached), ANF-KERN-311 (`login_hint` from step 1, `ui_locales` from the page), ANF-KERN-401,
 * ANF-KERN-405 and ANF-KERN-614.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Protection\Api\BackendEntryNotice;
use TuurioId\Core\Session\Api\OtherAccountChoice;
use TuurioId\Core\Session\Api\SignInRoute;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
use TuurioId\WordPress\OtherPlugins\WooCommerceRegistration;
use TuurioId\WordPress\Pages\HandbookPage;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Registrations\KeptSignIn;
use TuurioId\WordPress\Registrations\WordPressRegistration;
/**
 * Makes the sign-in of WordPress and WooCommerce two-step and offers the sign-in through Tuurio.
 *
 * Every form of the plugin posts the field {@see self::STEP_FIELD} with a nonce of WordPress: "email"
 * (step 1), "tuurio" (sign in through Tuurio) or "register" (register through Tuurio). The core
 * decides the step after the address ({@see \TuurioId\Core\Session\Api\SignInPaths::route()}); for
 * the password the plugin steps aside and lets WordPress or WooCommerce show their own form with the
 * address filled in, so their password checks and the plugin's lock on the server apply unchanged.
 * Step 1 on `wp-login.php` is a page of its own in the markup of WordPress's sign-in page, written
 * through `login_header()` and `login_footer()`; on WooCommerce the inside of its login form is
 * replaced, so the theme's template, its opening tag and its classes stay. While the website is not
 * connected to Tuurio the plugin leaves every form as it is.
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
 */
final class LoginPage
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Name of the field that names the step.
     */
    public const STEP_FIELD = 'tuurio-id-step';
    /**
     * Step 1: the e-mail address.
     */
    public const STEP_EMAIL = 'email';
    /**
     * Sign in through Tuurio directly.
     */
    public const STEP_TUURIO = 'tuurio';
    /**
     * Register through Tuurio.
     */
    public const STEP_REGISTER = 'register';
    /**
     * Value of the step that continues with the account signed in at Tuurio, after a sign-in with
     * another account than the address entered (ANF-KERN-315).
     */
    public const STEP_CONTINUE_ACCOUNT = 'continue_account';
    /**
     * Value of the step that signs in with the address entered, after a sign-in with another account
     * (ANF-KERN-315).
     */
    public const STEP_OTHER_ACCOUNT = 'other_account';
    /**
     * Action of the nonce on the plugin's sign-in forms.
     */
    public const NONCE_ACTION = 'tuurio_id_sign_in';
    /**
     * Shortcodes of WooCommerce that write a sign-in form, each with the template of WooCommerce its
     * output is made of for a visitor who is not signed in.
     *
     * @var array<string, string>
     */
    public const WOOCOMMERCE_SHORTCODES = array('woocommerce_my_account' => 'myaccount/form-login.php', 'woocommerce_checkout' => 'global/form-login.php');
    /**
     * The step the core chose on this request: null, `password` or `step1`.
     *
     * @var string|null
     */
    private static ?string $route = null;
    /**
     * A message to show on step 1, or null.
     *
     * @var UserMessage|null
     */
    private static ?UserMessage $message = null;
    /**
     * True once a form of the plugin was refused on this request because its nonce was not valid.
     *
     * @var bool
     */
    private static bool $refused = \false;
    /**
     * True once the page has its "Register with …" above the checkout or the order confirmation; the
     * classic hooks and the blocks may both ask on one page.
     *
     * @var bool
     */
    private static bool $checkout_shown = \false;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        add_action('login_init', array(self::class, 'login_init'), \PHP_INT_MAX, 0);
        add_action('login_form_login', array(self::class, 'login_form'), \PHP_INT_MAX, 0);
        add_action('login_form_register', array(self::class, 'register_form'), \PHP_INT_MAX, 0);
        add_filter('wp_login_errors', array(self::class, 'password_step_errors'), \PHP_INT_MAX, 1);
        add_filter('login_message', array(self::class, 'login_message'), \PHP_INT_MAX, 1);
        add_action('login_form', array(self::class, 'tuurio_button'), 10, 0);
        add_action('wp_loaded', array(self::class, 'frontend_step'), 10, 0);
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
     * Tells whether the plugin takes part in signing in: only once the website is connected to Tuurio.
     *
     * @param CoreServices $core The core's services.
     *
     * @return bool True with a connection.
     */
    public static function active(\TuurioId\WordPress\CoreServices $core): bool
    {
        return null !== $core->settings->connection();
    }
    /**
     * Sends `frame-ancestors 'self'` on every page of `wp-login.php` and acts on the plugin's forms;
     * hooked into `login_init` with the last priority (ANF-WP-402).
     *
     * The answer to step 1 that shows WordPress's password form carries the address entered, so it
     * gets `Cache-Control: no-store` last as well, like step 1 itself and the same answer on
     * WooCommerce's forms (ANF-WP-202, ANF-KERN-313).
     */
    public static function login_init(): void
    {
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'"));
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core)) {
            return;
        }
        $response = self::handle_step($core, \TuurioId\WordPress\Request::from_globals(wp_login_url()), null);
        if (null !== $response) {
            \TuurioId\WordPress\Response::send($response);
        }
        if (self::password_step()) {
            \TuurioId\WordPress\Response::no_cache();
            \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        }
    }
    /**
     * Acts on a form of the plugin.
     *
     * @param CoreServices           $core           The core's services.
     * @param ServerRequestInterface $request        The request.
     * @param string|null            $default_target Where a sign-in returns without another target; null
     *                                               for none, so that the kind of account decides
     *                                               (ANF-KERN-312).
     *
     * @return ResponseInterface|null The redirect to Tuurio (or the core's message), or null if the
     *                                page shows a step: WordPress's or WooCommerce's password form
     *                                ({@see self::password_step()}) or step 1 again with a message.
     */
    public static function handle_step(\TuurioId\WordPress\CoreServices $core, ServerRequestInterface $request, ?string $default_target): ?ResponseInterface
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is checked below.
        $step = isset($_POST[self::STEP_FIELD]) && is_string($_POST[self::STEP_FIELD]) ? sanitize_key(wp_unslash($_POST[self::STEP_FIELD])) : '';
        if ('POST' !== $request->getMethod() || !in_array($step, array(self::STEP_EMAIL, self::STEP_TUURIO, self::STEP_REGISTER, self::STEP_CONTINUE_ACCOUNT, self::STEP_OTHER_ACCOUNT), \true)) {
            return null;
        }
        if (!Markup::nonce_valid(self::NONCE_ACTION)) {
            self::refuse();
            return null;
        }
        $target = self::posted('redirect_to') ?? self::posted('redirect') ?? $default_target;
        // WordPress's own form names the administration as its target when it knows no other; that is
        // no target the person chose, so the kind of account decides (ANF-KERN-312).
        if (null !== $target && untrailingslashit($target) === untrailingslashit(admin_url())) {
            $target = null;
        }
        if (self::STEP_CONTINUE_ACCOUNT === $step || self::STEP_OTHER_ACCOUNT === $step) {
            // The core takes the target and the address from the choice it keeps for this browser,
            // never from the form (ANF-KERN-315).
            return $core->sign_in->resolveOtherAccount($request, self::STEP_OTHER_ACCOUNT === $step);
        }
        // The entry point the form names, only one the website reports now (ANF-KERN-144).
        $entry = \TuurioId\WordPress\EntryPointList::posted();
        if (self::STEP_REGISTER === $step && \TuurioId\WordPress\EntryPointList::WORDPRESS_REGISTRATION === $entry) {
            // Back into WordPress's registration form, whatever target the form carries for after the
            // registration (UC-10 step 3, ANF-WP-511).
            $target = wp_registration_url();
        }
        if (self::STEP_EMAIL !== $step) {
            return $core->sign_in->start($request, $target, null, $entry);
        }
        $route = $core->paths->route($request, self::posted('log') ?? self::posted('username') ?? '');
        if (SignInRoute::TUURIO === $route->step) {
            return $core->sign_in->start($request, $target, $route->loginHint, $entry);
        }
        self::$route = SignInRoute::PASSWORD === $route->step ? 'password' : 'step1';
        self::$message = $route->message();
        return null;
    }
    /**
     * Refuses a form of the plugin whose nonce is not valid: step 1 with the message that the form
     * expired and the button is to be clicked once more, and nothing of the form goes on to a password
     * sign-in (UC-12, ANF-WP-402 (3)).
     *
     * The button "Sign in with …" sits inside WordPress's and WooCommerce's password forms, so a refused
     * form may carry their fields. They are removed from the request, so neither WordPress nor
     * WooCommerce signs in with them, whoever shows the page next: the plugin's step 1, or WordPress's
     * own form if another plugin brought it back or the request is the administration's sign-in dialog
     * (`interim-login`), where {@see self::password_step_errors()} shows the message instead of
     * WordPress's errors about empty fields.
     */
    private static function refuse(): void
    {
        self::$route = 'step1';
        self::$message = UserMessage::SignInFormExpired;
        self::$refused = \true;
        foreach (array('log', 'pwd', 'username', 'password') as $field) {
            unset($_POST[$field], $_REQUEST[$field]);
        }
    }
    /**
     * Tells whether the core chose the password form on this request.
     *
     * @return bool True if WordPress's or WooCommerce's own form is to show.
     */
    public static function password_step(): bool
    {
        return 'password' === self::$route;
    }
    /**
     * Shows step 1 instead of WordPress's form; hooked into `login_form_login` with the last priority.
     *
     * WordPress's own form stays for its own submissions (address and password), for the password
     * step the core chose, and for the sign-in inside the administration's dialog (`interim-login`),
     * where Tuurio cannot be shown. A refused form of the plugin no longer carries WordPress's fields
     * ({@see self::refuse()}), so it gets step 1 with the message that the sign-in expired.
     */
    public static function login_form(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        // phpcs:ignore WordPress.Security.NonceVerification -- Only tells which form WordPress handles.
        if (!self::active($core) || self::password_step() || isset($_REQUEST['interim-login']) || isset($_POST['pwd']) || !function_exists('login_header')) {
            return;
        }
        $choice = UserMessage::SignInOtherAccount === Markup::message_from_address() ? $core->sign_in->otherAccount(\TuurioId\WordPress\Request::from_globals(wp_login_url())) : null;
        if (null !== $choice) {
            self::other_account_page($core, $choice);
        }
        $errors = new \WP_Error();
        foreach (array_filter(array(self::signed_out(), Markup::message_from_address(), self::$message)) as $message) {
            $errors->add('tuurio_id_' . $message->value, esc_html(Markup::text($message, \TuurioId\WordPress\Router::service_name($core))), self::is_information($message) ? 'message' : null);
        }
        self::help_after_message($core, $errors);
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(__('Sign in', 'tuurio-id-passkey-login-sso-2fa'), '', $errors);
        echo wp_kses(self::step_one($core, self::requested_target()), Markup::ALLOWED_HTML);
        login_footer('user_login');
        // The page waited in the buffer only so that the plugin's headers are the last ones set
        // (ANF-WP-402); it goes out as WordPress and the lines above wrote it.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Shows the choice after a sign-in with another account than the address entered, instead of
     * step 1, and ends the request (ANF-KERN-315).
     *
     * Both addresses are named, one below the other with a label each; both ways send the plugin's
     * form with its nonce and start a new sign-in. Signing in with a different account is the main way:
     * the address entered shows what the person wants, while the account still signed in at Tuurio may
     * belong to someone else on a shared device; continuing with it stays one click away.
     *
     * @param CoreServices       $core   The core's services.
     * @param OtherAccountChoice $choice The two addresses.
     */
    private static function other_account_page(\TuurioId\WordPress\CoreServices $core, OtherAccountChoice $choice): void
    {
        $service = \TuurioId\WordPress\Router::service_name($core);
        $tuurio = '' === $choice->tuurioEmail ? '–' : $choice->tuurioEmail;
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(Markup::text(UserMessage::SignInOtherAccount));
        echo wp_kses('<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . '<p><strong>' . esc_html(Markup::text(UserMessage::SignInOtherAccount)) . '</strong></p>' . '<p>' . esc_html(Markup::text(UserMessage::SignInOtherAccountExplain, $service)) . '</p>' . '<dl><dt>' . esc_html(Markup::text(UserMessage::LabelEmailEntered)) . '</dt><dd><strong>' . esc_html($choice->enteredEmail) . '</strong></dd>' . '<dt>' . esc_html(Markup::text(UserMessage::LabelSignedInAs, $service)) . '</dt><dd><strong>' . esc_html($tuurio) . '</strong></dd></dl>' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInOtherAccountHint, $service)) . '</p>' . Markup::nonce(self::NONCE_ACTION) . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_OTHER_ACCOUNT) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInOtherAccountSwitch)) . '</button></p>' . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_CONTINUE_ACCOUNT) . '" class="button button-large">' . esc_html(Markup::text(UserMessage::SignInOtherAccountContinue, $service, $tuurio)) . '</button></p>' . '</form>', Markup::ALLOWED_HTML);
        login_footer();
        // As in login_form(): the buffer only keeps the plugin's headers the last ones set.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Returns step 1 of `wp-login.php`: the address, "Continue" and the sign-in through Tuurio, in the
     * markup of WordPress's sign-in page; the help comes through `login_message` above it
     * ({@see self::login_message()}), as on the pages WordPress writes itself.
     *
     * @param CoreServices $core   The core's services.
     * @param string       $target Where the sign-in returns, or an empty string.
     *
     * @return string The markup.
     */
    public static function step_one(\TuurioId\WordPress\CoreServices $core, string $target): string
    {
        $links = array();
        if ($core->paths->passwordSignInIsOn()) {
            $links[] = Markup::link(wp_lostpassword_url(), __('Lost your password?', 'tuurio-id-passkey-login-sso-2fa'));
        }
        if (get_option('users_can_register')) {
            $links[] = Markup::link(wp_registration_url(), __('Register', 'tuurio-id-passkey-login-sso-2fa'));
        }
        // One way per row: the class `reset-pass-submit` of WordPress's login styles takes the float of the main button
        // away, so that each button stands on a line of its own without a style of the plugin (ANF-KERN-614);
        // a rule and a sentence set the direct way through the sign-in service apart.
        return '<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInEmailHint)) . '</p>' . '<p><label for="user_login">' . esc_html__('Email address', 'tuurio-id-passkey-login-sso-2fa') . '</label>' . '<input type="email" name="log" id="user_login" class="input ltr" value="" size="20" autocapitalize="off" autocomplete="username" required="required" /></p>' . Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field(\TuurioId\WordPress\EntryPointList::WORDPRESS) . ('' === $target ? '' : Markup::hidden('redirect_to', $target)) . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_EMAIL) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInContinue)) . '</button></p>' . '<hr>' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInDirectHint, \TuurioId\WordPress\Router::service_name($core))) . '</p>' . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate" class="button button-large">' . esc_html(self::sign_in_label($core)) . '</button></p>' . '</form>' . (array() === $links ? '' : '<p id="nav">' . implode(' | ', $links) . '</p>');
    }
    /**
     * Returns the help under the sign-in form (ANF-KERN-405, ANF-WP-208).
     *
     * Opened for the backend, the page shows the hint for administrators with the link to the public
     * handbook; otherwise the general help. The choice depends only on the address of the page, never
     * on an entered account, so every account gets the same answer.
     *
     * @param CoreServices $core    The core's services.
     * @param bool         $backend True if the page is opened for the backend.
     *
     * @return string The markup.
     */
    public static function help(\TuurioId\WordPress\CoreServices $core, bool $backend): string
    {
        return '<p class="tuurio-id-help">' . self::help_text($core, $backend) . '</p>';
    }
    /**
     * Returns the content of the help, without its paragraph.
     *
     * @param CoreServices $core    The core's services.
     * @param bool         $backend True if the page is opened for the backend.
     *
     * @return string The markup, escaped.
     */
    private static function help_text(\TuurioId\WordPress\CoreServices $core, bool $backend): string
    {
        if ($backend) {
            return Markup::link(\TuurioId\WordPress\Site::address(HandbookPage::PAGE), Markup::text(BackendEntryNotice::backendHint()));
        }
        return esc_html(Markup::text(BackendEntryNotice::signInPageHelp(), \TuurioId\WordPress\Router::service_name($core)));
    }
    /**
     * Puts the help after the message the core sent back in the address, so that the page shows
     * the result first and the general help below it (UC-11, ANF-KERN-120: the same for every case
     * of the neutral message, because the choice depends only on the address).
     *
     * Without such a message the help stays above the form ({@see self::login_message()}). The contact
     * for people who get stuck follows the message the page shows, from the address or from this
     * request ({@see self::contact_line()}).
     *
     * @param CoreServices $core   The core's services.
     * @param \WP_Error    $errors The errors and messages of the sign-in page.
     */
    private static function help_after_message(\TuurioId\WordPress\CoreServices $core, \WP_Error $errors): void
    {
        if (null !== Markup::message_from_address() && !in_array('tuurio_id_help', $errors->get_error_codes(), \true)) {
            $errors->add('tuurio_id_help', self::help_text($core, self::for_backend()), 'message');
        }
        $line = self::contact_line($core, Markup::message_from_address() ?? self::$message);
        if (null !== $line && !in_array('tuurio_id_contact', $errors->get_error_codes(), \true)) {
            $errors->add('tuurio_id_contact', $line, 'message');
        }
    }
    /**
     * Returns the sentence with the contact for people who get stuck, to follow a message of the
     * sign-in that is not a success (ANF-KERN-501, ANF-KERN-607).
     *
     * One rule for every place that shows such a message: WordPress's sign-in page, the plugin's step 1
     * and WooCommerce's form; the message may come from the address or from this request, for example
     * a pause or an expired form.
     *
     * @param CoreServices     $core  The core's services.
     * @param UserMessage|null $shown The message the page shows, or null for none.
     *
     * @return string|null The escaped sentence, or null after a success, without a message or without a
     *                     contact.
     */
    private static function contact_line(\TuurioId\WordPress\CoreServices $core, ?UserMessage $shown): ?string
    {
        $contact = null === $shown || self::is_success($shown) ? null : self::contact($core);
        return null === $contact ? null : esc_html(Markup::text(UserMessage::SignInContact, null, $contact));
    }
    /**
     * Returns the contact the administrators set for people who get stuck, for the area of the request
     * (ANF-KERN-607, ANF-KERN-501).
     *
     * The value is free text, for example an e-mail address or a page; it is shown as text, never as a
     * link, so that it cannot carry markup.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string|null The contact, or null if none is set or the settings cannot be read.
     */
    private static function contact(\TuurioId\WordPress\CoreServices $core): ?string
    {
        try {
            $value = CoreSettings::valueIn($core->settings->snapshot(), CoreSettings::CONTACT, $core->parts->areas->currentArea());
        } catch (\Throwable $unreadable) {
            unset($unreadable);
            return null;
        }
        return is_string($value) && '' !== trim($value) ? trim($value) : null;
    }
    /**
     * Tells whether a message of the sign-in reports a success, after which nobody needs a contact:
     * a sign-out that took place or an account that was connected.
     *
     * @param UserMessage $message The message.
     *
     * @return bool True for a success.
     */
    private static function is_success(UserMessage $message): bool
    {
        return in_array($message, array(UserMessage::SignOutConfirmed, UserMessage::SignedOutOfWebsite, UserMessage::LinkConfirmed), \true);
    }
    /**
     * Tells whether the sign-in page is opened for the backend (ANF-WP-208): with a target in the
     * administration or as the renewed sign-in after `auth_redirect()`.
     *
     * @return bool True for the way into the backend.
     */
    public static function for_backend(): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses the help text.
        if (!empty($_REQUEST['reauth'])) {
            return \true;
        }
        $target = self::requested_target();
        return '' !== $target && (str_starts_with($target, admin_url()) || str_starts_with($target, network_admin_url()));
    }
    /**
     * Puts the sign-in through Tuurio into WordPress's registration form; hooked into
     * `login_form_register` (ANF-WP-511, ANF-WP-502 (d)).
     *
     * WordPress writes its page and form as always, with the fields of other plugins; the plugin adds its
     * parts at the places WordPress offers ({@see WordPressRegistration::above_form()},
     * {@see WordPressRegistration::marker()}) and captures nothing. The page is not cached: with a
     * kept sign-in it carries the address (ANF-WP-514), and it carries the plugin's nonce (ANF-WP-202).
     */
    public static function register_form(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core) || is_multisite() || !get_option('users_can_register')) {
            return;
        }
        \TuurioId\WordPress\Response::no_cache();
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
    }
    /**
     * Returns the form with the button "Register with …" (ANF-WP-502).
     *
     * @param CoreServices $core    The core's services.
     * @param string       $classes Classes of the form.
     * @param string       $entry   The entry point the form belongs to (ANF-KERN-144), one of the
     *                              constants of {@see EntryPointList}.
     * @param string       $target  The page the sign-in returns to, or an empty string for the core's
     *                              choice; the core checks it (ANF-KERN-312, ANF-WP-502 (c)).
     *
     * @return string The markup.
     */
    public static function register_button(\TuurioId\WordPress\CoreServices $core, string $classes, string $entry = \TuurioId\WordPress\EntryPointList::WORDPRESS, string $target = ''): string
    {
        $service = \TuurioId\WordPress\Router::service_name($core);
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        $label = null === $service ? __('Register', 'tuurio-id-passkey-login-sso-2fa') : sprintf(__('Register with %s', 'tuurio-id-passkey-login-sso-2fa'), $service);
        return '<form method="post" class="' . esc_attr($classes) . '" action="' . esc_url(wp_login_url()) . '">' . Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field($entry) . ('' === $target ? '' : Markup::hidden('redirect_to', $target)) . '<p><button type="submit" class="wp-element-button button button-primary" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_REGISTER) . '">' . esc_html($label) . '</button></p>' . '</form>';
    }
    /**
     * Returns the label of the sign-in button from the tenant's branding (ANF-KERN-610).
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The label, not escaped.
     */
    public static function sign_in_label(\TuurioId\WordPress\CoreServices $core): string
    {
        $connection = $core->settings->connection();
        try {
            $button = $core->provider->signInButton($connection?->issuer);
        } catch (\Throwable) {
            return Markup::text(UserMessage::ButtonNeutral);
        }
        return Markup::text($button->message, $button->displayName);
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
    /**
     * Turns the error of the empty password into the note of the password step, and the errors of a
     * refused form of the plugin into the message that the sign-in expired, and adds the message from
     * the address ({@see self::with_message_from_address()}); hooked into `wp_login_errors`.
     *
     * The code `empty_password` stays, because WordPress fills in the address only for it. A refused
     * form reaches WordPress's own form only where the plugin's step 1 is not shown
     * ({@see self::refuse()}); WordPress then found no address and no password and would report empty
     * fields (UC-12, ANF-WP-402 (3)).
     *
     * @param mixed $errors The errors of the sign-in page.
     *
     * @return mixed The errors.
     */
    public static function password_step_errors(mixed $errors): mixed
    {
        if (self::$refused && null !== self::$message) {
            $refused = new \WP_Error('tuurio_id_' . self::$message->value, esc_html(Markup::text(self::$message, \TuurioId\WordPress\Router::service_name(\TuurioId\WordPress\CoreServices::instance()))));
            self::help_after_message(\TuurioId\WordPress\CoreServices::instance(), $refused);
            return $refused;
        }
        $errors = self::with_message_from_address($errors);
        if (!self::password_step() || !$errors instanceof \WP_Error || !in_array('empty_password', $errors->get_error_codes(), \true)) {
            return $errors;
        }
        return new \WP_Error('empty_password', esc_html__('Please enter the password of your account on this website.', 'tuurio-id-passkey-login-sso-2fa'), 'message');
    }
    /**
     * Adds the message the core sent back in the address to the errors of WordPress's own form.
     *
     * Step 1 shows the message itself ({@see self::login_form()}). Wherever WordPress's own form shows
     * instead — the password step, the administration's sign-in dialog, or another plugin that keeps
     * step 1 from showing — the message would otherwise be lost, and the person would see an empty
     * form after the return from Tuurio, for example while the access is checked (UC-11, ANF-WP-204).
     *
     * @param mixed $errors The errors of the sign-in page.
     *
     * @return mixed The errors with the message, or as they came in without one.
     */
    private static function with_message_from_address(mixed $errors): mixed
    {
        $message = Markup::message_from_address();
        if (null === $message || !$errors instanceof \WP_Error || !self::active(\TuurioId\WordPress\CoreServices::instance())) {
            return $errors;
        }
        $code = 'tuurio_id_' . $message->value;
        if (!in_array($code, $errors->get_error_codes(), \true)) {
            $errors->add($code, esc_html(Markup::text($message, \TuurioId\WordPress\Router::service_name(\TuurioId\WordPress\CoreServices::instance()))), self::is_information($message) ? 'message' : null);
        }
        self::help_after_message(\TuurioId\WordPress\CoreServices::instance(), $errors);
        return $errors;
    }
    /**
     * Adds the help to the sign-in page WordPress writes itself; hooked into `login_message`. On the
     * registration page the sign-in through Tuurio stands inside the form ({@see self::register_form()}).
     *
     * @param mixed $message The message above the form.
     *
     * @return mixed The message.
     */
    public static function login_message(mixed $message): mixed
    {
        global $action;
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!is_string($message) || !self::active($core)) {
            return $message;
        }
        if ('login' === $action) {
            // With a message in the address the help follows it ({@see self::help_after_message()}).
            return null === Markup::message_from_address() ? $message . self::help($core, self::for_backend()) : $message;
        }
        return $message;
    }
    /**
     * Adds "Sign in with …" to WordPress's and WooCommerce's password forms; hooked into `login_form`
     * and `woocommerce_login_form_end`.
     *
     * The button sends the form without the browser's checks and without the fields WordPress and
     * WooCommerce read for a password sign-in, so only the plugin acts on it.
     */
    public static function tuurio_button(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core) || 'woocommerce_login_form_end' === current_action() && WooCommerceRegistration::suspended()) {
            return;
        }
        $service = \TuurioId\WordPress\Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
        /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The label of the button, for example "Sign in with Tuurio". */
        $hint = sprintf(__('If your account is connected to %1$s, use “%2$s”.', 'tuurio-id-passkey-login-sso-2fa'), $service, self::sign_in_label($core));
        echo wp_kses(Markup::nonce(self::NONCE_ACTION), Markup::ALLOWED_HTML) . '<p>' . esc_html(Markup::text(UserMessage::SignInOr)) . '</p>' . '<p><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate" class="wp-element-button button">' . esc_html(self::sign_in_label($core)) . '</button></p>' . '<p class="description tuurio-id-connected-hint">' . esc_html($hint) . '</p>';
    }
    /**
     * Acts on the plugin's forms in the frontend, before WooCommerce reads its own; hooked into
     * `wp_loaded`.
     */
    public static function frontend_step(): void
    {
        global $pagenow;
        if (is_admin() || 'wp-login.php' === $pagenow) {
            return;
        }
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core)) {
            return;
        }
        $response = self::handle_step($core, \TuurioId\WordPress\Request::from_globals(\TuurioId\WordPress\Request::current_uri()), \TuurioId\WordPress\Request::current_uri());
        if (null !== $response) {
            \TuurioId\WordPress\Response::send($response);
        }
    }
    /**
     * Sends the headers of WooCommerce's sign-in forms; hooked into `template_redirect` with the last
     * priority (ANF-WP-202, ANF-WP-402).
     */
    public static function woocommerce_headers(): void
    {
        if (is_user_logged_in() || !function_exists('is_account_page') || !function_exists('is_checkout') || !(is_account_page() || is_checkout()) || !self::active(\TuurioId\WordPress\CoreServices::instance())) {
            return;
        }
        \TuurioId\WordPress\Response::no_cache();
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
    }
    /**
     * Makes the sign-in forms in the output of WooCommerce's shortcodes two-step; hooked into
     * `do_shortcode_tag`, where WordPress hands over what a shortcode wrote (ANF-WP-501, ANF-WP-502).
     *
     * WooCommerce writes "My account" and the classic checkout through these shortcodes, and WordPress
     * prints what this filter returns; the plugin captures and prints nothing itself. A sign-in form
     * WooCommerce writes anywhere else, for example in a theme's own dialog, stays as WooCommerce
     * writes it and carries "Sign in with …" ({@see self::tuurio_button()}); the lock on the server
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
        $core = \TuurioId\WordPress\CoreServices::instance();
        if ('' === $html || is_user_logged_in() || !self::active($core) || WooCommerceRegistration::suspended()) {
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
    public static function transform_woocommerce(\TuurioId\WordPress\CoreServices $core, string $html, string $template): string
    {
        if (!self::password_step()) {
            $html = (string) preg_replace_callback('#(<form\b[^>]*\bwoocommerce-form-login\b[^>]*>)(.*?)(</form>)#s', static fn(array $found): string => $found[1] . self::woocommerce_step_one($core, self::form_redirect($found[2])) . $found[3], $html, 1);
        }
        if ('myaccount/form-login.php' === $template) {
            // The registration form stays, also with the own password sign-in off, with the sign-in through
            // Tuurio inside it (variant F, ANF-WP-511, ANF-WP-502 (d)).
            $html = WooCommerceRegistration::form($core, $html, WooCommerceRegistration::ACCOUNT_FORM);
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
    public static function woocommerce_step_one(\TuurioId\WordPress\CoreServices $core, string $redirect): string
    {
        $contact = self::contact_line($core, self::$message);
        return (null === self::$message ? '' : '<ul class="woocommerce-error" role="alert"><li>' . esc_html(Markup::text(self::$message, \TuurioId\WordPress\Router::service_name($core))) . '</li>' . (null === $contact ? '' : '<li>' . $contact . '</li>') . '</ul>') . '<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide"><label for="tuurio-id-username">' . esc_html__('Email address', 'tuurio-id-passkey-login-sso-2fa') . '&nbsp;<span class="required" aria-hidden="true">*</span></label>' . '<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="tuurio-id-username" autocomplete="username" required="required" aria-required="true" /></p>' . Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field(\TuurioId\WordPress\EntryPointList::WOOCOMMERCE) . ('' === $redirect ? '' : Markup::hidden('redirect', $redirect)) . '<p class="form-row"><button type="submit" class="woocommerce-button button woocommerce-form-login__submit wp-element-button" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_EMAIL) . '">' . esc_html(Markup::text(UserMessage::SignInContinue)) . '</button></p>' . '<p>' . esc_html(Markup::text(UserMessage::SignInOr)) . '</p>' . '<p class="form-row"><button type="submit" class="woocommerce-button button wp-element-button" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate">' . esc_html(self::sign_in_label($core)) . '</button></p>' . self::help($core, \false);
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
        $core = \TuurioId\WordPress\CoreServices::instance();
        return self::active($core) && !$core->paths->passwordSignInIsOn() && null === WooCommerceRegistration::begun() ? \false : $enabled;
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
        $core = \TuurioId\WordPress\CoreServices::instance();
        return self::active($core) && !$core->paths->passwordSignInIsOn() && null === WooCommerceRegistration::begun() ? 'no' : $value;
    }
    /**
     * Offers "Register with …" to guests at the checkout and after the payment; hooked into
     * `woocommerce_before_checkout_form` and `woocommerce_thankyou` (ANF-WP-502).
     */
    public static function checkout_register_button(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (is_user_logged_in() || !self::active($core) || WooCommerceRegistration::suspended()) {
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
    public static function checkout_register_markup(\TuurioId\WordPress\CoreServices $core): string
    {
        if (self::$checkout_shown) {
            return '';
        }
        self::$checkout_shown = \true;
        return WooCommerceRegistration::begun_note($core) ?? self::register_button($core, 'woocommerce-form woocommerce-form-register register', \TuurioId\WordPress\EntryPointList::WOOCOMMERCE, \TuurioId\WordPress\Request::current_uri());
    }
    /**
     * Forgets the state of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$route = null;
        self::$message = null;
        self::$refused = \false;
        self::$checkout_shown = \false;
        KeptSignIn::reset();
        \TuurioId\WordPress\OtherPlugins\Decisions::reset();
    }
    /**
     * Returns the target the sign-in page was opened with (`redirect_to`).
     *
     * @return string The target, or an empty string.
     */
    private static function requested_target(): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The core checks the target before it uses it.
        $target = isset($_REQUEST['redirect_to']) && is_string($_REQUEST['redirect_to']) ? sanitize_url(wp_unslash($_REQUEST['redirect_to'])) : '';
        return $target;
    }
    /**
     * Reads a field of the submitted form.
     *
     * @param string $name The field's name.
     *
     * @return string|null The value, or null if it is missing or empty.
     */
    private static function posted(string $name): ?string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read after the nonce was checked.
        $value = isset($_POST[$name]) && is_string($_POST[$name]) ? trim(sanitize_text_field(wp_unslash($_POST[$name]))) : '';
        return '' === $value ? null : $value;
    }
    /**
     * Tells whether a message of the core is information rather than an error.
     *
     * @param UserMessage $message The message.
     *
     * @return bool True for the confirmations of signing out and of a link, and for the access under
     *              review, which is a state, not an error; it is the same message for every reason
     *              (ANF-KERN-120), so it looks the same in every case too.
     */
    private static function is_information(UserMessage $message): bool
    {
        return in_array($message, array(UserMessage::SignOutConfirmed, UserMessage::SignedOutOfWebsite, UserMessage::LinkConfirmed, UserMessage::LinkDeclined, UserMessage::AccessUnderReview), \true);
    }
    /**
     * Returns the confirmation of a sign-out by WordPress's own way, which leads to the sign-in page
     * with `loggedout=true` (UC-13 step 2).
     *
     * WordPress's own form says so itself; step 1 of the plugin takes its place and says it instead. The
     * address only chooses a fixed message: nothing changes and nobody is named. It is shown only while
     * no website session exists, so an address cannot claim a sign-out that did not happen.
     *
     * @return UserMessage|null {@see UserMessage::SignedOutOfWebsite} after the sign-out, otherwise null.
     */
    private static function signed_out(): ?UserMessage
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses a fixed message; nothing changes.
        return isset($_GET['loggedout']) && 'true' === $_GET['loggedout'] && !is_user_logged_in() ? UserMessage::SignedOutOfWebsite : null;
    }
}

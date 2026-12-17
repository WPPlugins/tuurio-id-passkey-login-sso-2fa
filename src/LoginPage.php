<?php

/**
 * The two-step sign-in page of WordPress, whose steps the forms of other plugins use as well.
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
 * ANF-KERN-405 and ANF-KERN-614. With the own password sign-in off, a plain call goes straight to
 * Tuurio, counted against the limit per device (ANF-KERN-401, ANF-KERN-403, ANF-WP-204; E-06,
 * addition); the administration's sign-in dialog (`interim-login`) shows step 1, and every way to Tuurio
 * from there opens a window of its own (ANF-KERN-401, ANF-WP-204 (4)).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Session\Api\SignInRoute;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Registrations\KeptSignIn;
use TuurioId\WordPress\Registrations\WordPressRegistration;
/**
 * Makes the sign-in of WordPress two-step and offers the sign-in through Tuurio.
 *
 * Every form of the plugin posts the field {@see self::STEP_FIELD} with a nonce of WordPress: "email"
 * (step 1), "tuurio" (sign in through Tuurio) or "register" (register through Tuurio). The core
 * decides the step after the address ({@see \TuurioId\Core\Session\Api\SignInPaths::route()}); for
 * the password the plugin steps aside and lets WordPress or another plugin show their own form with the
 * address filled in, so their password checks and the plugin's lock on the server apply unchanged.
 * Step 1 on `wp-login.php` is a page of its own in the markup of WordPress's sign-in page, written
 * through `login_header()` and `login_footer()`; in the form of another plugin the inside of its
 * login form is replaced, so the theme's template, its opening tag and its classes stay. While the website is not
 * connected to Tuurio the plugin leaves every form as it is.
 *
 * The forms of other plugins are made two-step in the building block of other plugins, with the steps
 * of this class ({@see OtherPlugins\Additions::login_page()}).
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
     * Field and query value that mark the window of its own, opened from the administration's sign-in
     * dialog (ANF-WP-204 (4)).
     */
    public const WINDOW_FIELD = 'tuurio-id-window';
    /**
     * Handle of the script that closes the window of its own at its end, where the browser allows it
     * (ANF-WP-204 (4)).
     */
    public const WINDOW_SCRIPT = 'tuurio-id-window-done';
    /**
     * The address the person entered in the administration's dialog, when the sign-in goes on in a window
     * of its own; null otherwise.
     *
     * @var string|null
     */
    private static ?string $window_hint = null;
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
    public static ?UserMessage $message = null;
    /**
     * True once a form of the plugin was refused on this request because its nonce was not valid.
     *
     * @var bool
     */
    private static bool $refused = \false;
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
        \TuurioId\WordPress\OtherPlugins\Additions::login_page();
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
     * the forms of other plugins (ANF-WP-202, ANF-KERN-313).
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
     *                                page shows a step: WordPress's or another plugin's password form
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
        $target = self::posted('redirect_to', \true) ?? self::posted('redirect', \true) ?? $default_target;
        // WordPress's own form names the administration as its target when it knows no other; that is
        // no target the person chose, so the kind of account decides (ANF-KERN-312).
        if (null !== $target && untrailingslashit($target) === untrailingslashit(admin_url())) {
            $target = null;
        }
        // From the administration's sign-in dialog Tuurio opens in a window of its own, which ends on the
        // page that says the work goes on in the first window (ANF-WP-204 (4)).
        $dialog = null !== self::posted('interim-login');
        if ($dialog) {
            $target = \TuurioId\WordPress\LoginScreens::window_done_url();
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
            if ($dialog && null === self::posted(self::WINDOW_FIELD)) {
                // Tuurio shows its page in no other website, so not inside the dialog either: the
                // dialog offers the window of its own instead (ANF-KERN-401).
                self::$route = 'window';
                self::$window_hint = $route->loginHint;
                return null;
            }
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
     * The button "Sign in with …" sits inside WordPress's password form and those of other plugins, so a
     * refused form may carry their fields. They are removed from the request, so neither WordPress nor
     * another plugin signs in with them, whoever shows the page next: the plugin's step 1, or WordPress's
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
     * @return bool True if WordPress's or another plugin's own form is to show.
     */
    public static function password_step(): bool
    {
        return 'password' === self::$route;
    }
    /**
     * Shows step 1 instead of WordPress's form; hooked into `login_form_login` with the last priority.
     *
     * WordPress's own form stays for its own submissions (address and password) and for the password
     * step the core chose. In the administration's sign-in dialog (`interim-login`) step 1 shows as well,
     * with every way to Tuurio in a window of its own; once the person is signed in, the page of success
     * shows ({@see LoginScreens::signed_in_page()}) (ANF-WP-204 (4)). With the own password sign-in off, a
     * plain call goes straight to Tuurio ({@see self::straight_to_tuurio()}). A refused form of the plugin
     * no longer carries WordPress's fields ({@see self::refuse()}), so it gets step 1 with the message
     * that the sign-in expired.
     */
    public static function login_form(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        // phpcs:ignore WordPress.Security.NonceVerification -- Only tells which form WordPress handles.
        $dialog = isset($_REQUEST['interim-login']);
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only tells which form WordPress handles.
        if (!self::active($core) || self::password_step() || isset($_POST['pwd']) || !function_exists('login_header')) {
            return;
        }
        if ($dialog && is_user_logged_in()) {
            \TuurioId\WordPress\LoginScreens::signed_in_page();
        }
        if ('window' === self::$route) {
            \TuurioId\WordPress\LoginScreens::window_page($core, self::$window_hint);
        }
        if (!$dialog) {
            self::straight_to_tuurio($core);
        }
        $choice = UserMessage::SignInOtherAccount === Markup::message_from_address() ? $core->sign_in->otherAccount(\TuurioId\WordPress\Request::from_globals(wp_login_url())) : null;
        if (null !== $choice) {
            \TuurioId\WordPress\LoginScreens::other_account_page($core, $choice);
        }
        $errors = new \WP_Error();
        foreach (array_filter(array(self::signed_out(), Markup::message_from_address(), self::$message)) as $message) {
            $errors->add('tuurio_id_' . $message->value, esc_html(Markup::text($message, \TuurioId\WordPress\Router::service_name($core))), self::is_information($message) ? 'message' : null);
        }
        \TuurioId\WordPress\LoginHelp::help_after_message($core, $errors);
        \TuurioId\WordPress\Response::no_cache();
        ob_start();
        login_header(__('Log in', 'tuurio-id-passkey-login-sso-2fa'), '', $errors);
        echo wp_kses(self::step_one($core, self::requested_target(), $dialog), Markup::ALLOWED_HTML);
        // In the small dialog the focus on the address field would scroll the direct way, which stands
        // first, out of sight; there the page keeps its top in view.
        login_footer($dialog ? '' : 'user_login');
        // The page waited in the buffer only so that the plugin's headers are the last ones set
        // (ANF-WP-402); it goes out as WordPress and the lines above wrote it.
        \TuurioId\WordPress\Response::headers(array('Content-Security-Policy' => "frame-ancestors 'self'", 'Cache-Control' => 'no-store'));
        ob_end_flush();
        exit;
    }
    /**
     * Returns step 1 of `wp-login.php`: the address, "Continue" and the sign-in through Tuurio, in the
     * markup of WordPress's sign-in page; the help comes through `login_message` above it
     * ({@see self::login_message()}), as on the pages WordPress writes itself.
     *
     * In the administration's sign-in dialog the form keeps the dialog's mark, so that a password step
     * stays in the dialog, and "Sign in with …" opens Tuurio in a window of its own (ANF-KERN-401,
     * ANF-WP-204 (4)). Like WordPress's own dialog it shows no links to the registration or to a lost
     * password: they would lead away from the dialog, the registration even to Tuurio inside it. The
     * dialog is small, so there the direct way stands first, in a form of its own, and stays visible
     * without scrolling (ANF-KERN-401: always directly selectable).
     *
     * @param CoreServices $core   The core's services.
     * @param string       $target Where the sign-in returns, or an empty string.
     * @param bool         $dialog True inside the administration's sign-in dialog.
     *
     * @return string The markup.
     */
    public static function step_one(\TuurioId\WordPress\CoreServices $core, string $target, bool $dialog = \false): string
    {
        $links = array();
        // WordPress's dialog shows no links either (`wp-login.php`: the navigation only without `interim-login`).
        if (!$dialog && $core->paths->passwordSignInIsOn()) {
            $links[] = Markup::link(wp_lostpassword_url(), __('Lost your password?', 'tuurio-id-passkey-login-sso-2fa'));
        }
        if (!$dialog && get_option('users_can_register')) {
            $links[] = Markup::link(wp_registration_url(), __('Register', 'tuurio-id-passkey-login-sso-2fa'));
        }
        // One way per row: the class `reset-pass-submit` of WordPress's login styles takes the float of the main button
        // away, so that each button stands on a line of its own without a style of the plugin (ANF-KERN-614);
        // a rule and a sentence set the direct way through the sign-in service apart.
        $hidden = Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field(\TuurioId\WordPress\EntryPointList::WORDPRESS) . ('' === $target ? '' : Markup::hidden('redirect_to', $target)) . ($dialog ? Markup::hidden('interim-login', '1') : '');
        $direct = '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInDirectHint, \TuurioId\WordPress\Router::service_name($core))) . '</p>' . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate"' . ($dialog ? ' formtarget="_blank"' : '') . ' class="button button-large">' . esc_html(self::sign_in_label($core)) . '</button></p>';
        $address = '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInEmailHint)) . '</p>' . '<p><label for="user_login">' . esc_html__('Email address', 'tuurio-id-passkey-login-sso-2fa') . '</label>' . '<input type="email" name="log" id="user_login" class="input ltr" value="" size="20" autocapitalize="off" autocomplete="username" required="required" /></p>' . $hidden . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_EMAIL) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInContinue)) . '</button></p>';
        if ($dialog) {
            // WordPress's dialog is at most 415 pixels high: below its logo and the help the direct way would
            // stand out of sight. There it stands first, in a form of its own, so that Enter in the address
            // field still means "Continue", the first button of the form of the address.
            return '<form name="tuurio-id-direct" id="tuurio-id-direct" action="' . esc_url(wp_login_url()) . '" method="post">' . $direct . $hidden . '</form>' . '<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . $address . '</form>';
        }
        return '<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . $address . '<hr>' . $direct . '</form>' . (array() === $links ? '' : '<p id="nav">' . implode(' | ', $links) . '</p>');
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
        return '<p class="tuurio-id-help">' . \TuurioId\WordPress\LoginHelp::help_text($core, $backend) . '</p>';
    }
    /**
     * Returns the sentence with the contact for people who get stuck, to follow a message of the
     * sign-in that is not a success (ANF-KERN-501, ANF-KERN-607).
     *
     * One rule for every place that shows such a message: WordPress's sign-in page, the plugin's step 1
     * and the forms of other plugins; the message may come from the address or from this request, for example
     * a pause or an expired form.
     *
     * @param CoreServices     $core  The core's services.
     * @param UserMessage|null $shown The message the page shows, or null for none.
     *
     * @return string|null The escaped sentence, or null after a success, without a message or without a
     *                     contact.
     */
    public static function contact_line(\TuurioId\WordPress\CoreServices $core, ?UserMessage $shown): ?string
    {
        $contact = null === $shown || \TuurioId\WordPress\LoginHelp::is_success($shown) ? null : \TuurioId\WordPress\LoginHelp::contact($core);
        return null === $contact ? null : esc_html(Markup::text(UserMessage::SignInContact, null, $contact));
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
        $label = null === $service ? __('Register', 'tuurio-id-passkey-login-sso-2fa') : sprintf(__('Register with “%s”', 'tuurio-id-passkey-login-sso-2fa'), $service);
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
            \TuurioId\WordPress\LoginHelp::help_after_message(\TuurioId\WordPress\CoreServices::instance(), $refused);
            return $refused;
        }
        $errors = self::with_message_from_address($errors);
        if (!self::password_step() || !$errors instanceof \WP_Error || !in_array('empty_password', $errors->get_error_codes(), \true)) {
            return $errors;
        }
        return new \WP_Error('empty_password', esc_html__('Please enter your password for this website.', 'tuurio-id-passkey-login-sso-2fa'), 'message');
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
        \TuurioId\WordPress\LoginHelp::help_after_message(\TuurioId\WordPress\CoreServices::instance(), $errors);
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
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses whether the help shows.
        if ('login' === $action && isset($_REQUEST['interim-login']) && is_user_logged_in()) {
            // The page of success of the sign-in dialog needs no help ({@see LoginScreens::signed_in_page()}).
            return $message;
        }
        if ('login' === $action) {
            // With a message in the address the help follows it ({@see LoginHelp::help_after_message()}).
            return null === Markup::message_from_address() ? $message . self::help($core, self::for_backend()) : $message;
        }
        return $message;
    }
    /**
     * Adds "Sign in with …" to WordPress's password form; hooked into `login_form`, and into the forms of
     * other plugins through {@see OtherPlugins\Additions::login_page()}.
     *
     * The button sends the form without the browser's checks and without the fields WordPress and
     * other plugins read for a password sign-in, so only the plugin acts on it. In the administration's
     * sign-in dialog it opens a window of its own like every way to Tuurio there (ANF-KERN-401,
     * ANF-WP-204 (4)): Tuurio shows its sign-in page in no other website.
     */
    public static function tuurio_button(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core)) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification -- Only tells which form WordPress shows.
        $dialog = isset($_REQUEST['interim-login']);
        $service = \TuurioId\WordPress\Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
        /* translators: %1$s: The name of the sign-in service, for example Tuurio. */
        $hint = sprintf(__('If your account is linked to “%1$s”, log in with “%1$s” instead.', 'tuurio-id-passkey-login-sso-2fa'), $service);
        echo wp_kses(Markup::nonce(self::NONCE_ACTION), Markup::ALLOWED_HTML) . '<p>' . esc_html(Markup::text(UserMessage::SignInOr)) . '</p>' . '<p><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate"' . ($dialog ? ' formtarget="_blank"' : '') . ' class="wp-element-button button">' . esc_html(self::sign_in_label($core)) . '</button></p>' . '<p class="description tuurio-id-connected-hint">' . esc_html($hint) . '</p>';
    }
    /**
     * Acts on the plugin's forms in the frontend, before another plugin reads its own; hooked into
     * `wp_loaded`.
     */
    public static function frontend_step(): void
    {
        $pagenow = \TuurioId\WordPress\Site::admin_page_global('pagenow');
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
     * Forgets the state of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$route = null;
        self::$message = null;
        self::$refused = \false;
        self::$window_hint = null;
        \TuurioId\WordPress\OtherPlugins\Additions::reset();
        KeptSignIn::reset();
        \TuurioId\WordPress\OtherPlugins\Decisions::reset();
    }
    /**
     * Sends a plain call of the sign-in page straight to Tuurio while the own password sign-in is off,
     * and ends the request (ANF-KERN-401, ANF-WP-204; E-06, addition).
     *
     * Only a plain call: not a form that was sent, not a page that shows a message (after the sign-out,
     * from the address, a pause, an expired form, "Check your e-mail"), and not the administration's
     * dialog, which the caller leaves out; those show step 1. The target goes along, without a hint. Every
     * call counts against the limit per device ({@see \TuurioId\Core\Session\Api\SignInPaths::direct()}),
     * because each one starts a flow; above the limit step 1 shows the pause.
     *
     * @param CoreServices $core The core's services.
     */
    private static function straight_to_tuurio(\TuurioId\WordPress\CoreServices $core): void
    {
        $request = \TuurioId\WordPress\Request::from_globals(wp_login_url());
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells whether WordPress shows a message; nothing changes.
        $notice = isset($_GET['checkemail']) || isset($_GET['registration']);
        if ('GET' !== $request->getMethod() || $core->paths->passwordSignInIsOn() || $notice || null !== self::signed_out() || null !== Markup::message_from_address() || null !== self::$message) {
            return;
        }
        $route = $core->paths->direct($request);
        if (SignInRoute::TUURIO !== $route->step) {
            self::$message = $route->message();
            return;
        }
        $target = self::requested_target();
        // As on step 1: the administration WordPress names without another target is no target the person
        // chose, so the kind of account decides (ANF-KERN-312).
        $target = '' === $target || untrailingslashit($target) === untrailingslashit(admin_url()) ? null : $target;
        // A plain call answered with a redirect and the binding cookie: no page cache may keep it
        // (ANF-WP-202).
        \TuurioId\WordPress\Response::no_cache();
        \TuurioId\WordPress\Response::send($core->sign_in->start($request, $target, null, \TuurioId\WordPress\EntryPointList::WORDPRESS));
    }
    /**
     * Enqueues the script that closes the window of its own; hooked into `login_enqueue_scripts` on its
     * last page only.
     *
     * Browsers let a script close only a window a script opened and that has not navigated on; this
     * window comes from a form and has passed Tuurio, so most browsers keep it open. The script tries
     * once, and the sentence on the page stays as the way for every other browser (ANF-WP-204 (4),
     * "where the browser allows it").
     */
    public static function enqueue_window_script(): void
    {
        if (!wp_script_is(self::WINDOW_SCRIPT, 'registered')) {
            $source = plugins_url('assets/window-done.js', dirname(__DIR__) . '/' . \TuurioId\WordPress\Plugin::TEXT_DOMAIN . '.php');
            if ('' === $source) {
                return;
            }
            wp_register_script(self::WINDOW_SCRIPT, $source, array(), \TuurioId\WordPress\Plugin::VERSION, array('in_footer' => \true));
        }
        wp_enqueue_script(self::WINDOW_SCRIPT);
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
     * An address keeps its encoding, so that umlauts and encoded values of a return address arrive
     * unchanged; the core checks it before it is used (ANF-KERN-312).
     *
     * @param string $name    The field's name.
     * @param bool   $address True for an address, read with `sanitize_url()` instead of
     *                        `sanitize_text_field()`, which strips encoded sequences.
     *
     * @return string|null The value, or null if it is missing or empty.
     */
    private static function posted(string $name, bool $address = \false): ?string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read after the nonce was checked.
        $value = is_string($_POST[$name] ?? null) ? trim($address ? sanitize_url(wp_unslash($_POST[$name])) : sanitize_text_field(wp_unslash($_POST[$name]))) : '';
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

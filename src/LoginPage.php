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
use TuurioId\WordPress\Pages\HandbookPage;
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
        return '<form name="loginform" id="loginform" action="' . esc_url(wp_login_url()) . '" method="post">' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInEmailHint)) . '</p>' . '<p><label for="user_login">' . esc_html__('E-mail address', 'tuurio-id-passkey-login-sso-2fa') . '</label>' . '<input type="email" name="log" id="user_login" class="input ltr" value="" size="20" autocapitalize="off" autocomplete="username" required="required" /></p>' . Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\EntryPointList::field(\TuurioId\WordPress\EntryPointList::WORDPRESS) . ('' === $target ? '' : Markup::hidden('redirect_to', $target)) . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_EMAIL) . '" class="button button-primary button-large">' . esc_html(Markup::text(UserMessage::SignInContinue)) . '</button></p>' . '<hr>' . '<p class="indicator-hint">' . esc_html(Markup::text(UserMessage::SignInDirectHint, \TuurioId\WordPress\Router::service_name($core))) . '</p>' . '<p class="submit reset-pass-submit"><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate" class="button button-large">' . esc_html(self::sign_in_label($core)) . '</button></p>' . '</form>' . (array() === $links ? '' : '<p id="nav">' . implode(' | ', $links) . '</p>');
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
     * Adds "Sign in with …" to WordPress's password form; hooked into `login_form`, and into the forms of
     * other plugins through {@see OtherPlugins\Additions::login_page()}.
     *
     * The button sends the form without the browser's checks and without the fields WordPress and
     * other plugins read for a password sign-in, so only the plugin acts on it.
     */
    public static function tuurio_button(): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (!self::active($core)) {
            return;
        }
        $service = \TuurioId\WordPress\Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
        /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The label of the button, for example "Sign in with Tuurio". */
        $hint = sprintf(__('If your account is connected with %1$s, use "%2$s".', 'tuurio-id-passkey-login-sso-2fa'), $service, self::sign_in_label($core));
        echo wp_kses(Markup::nonce(self::NONCE_ACTION), Markup::ALLOWED_HTML) . '<p>' . esc_html(Markup::text(UserMessage::SignInOr)) . '</p>' . '<p><button type="submit" name="' . esc_attr(self::STEP_FIELD) . '" value="' . esc_attr(self::STEP_TUURIO) . '" formnovalidate="formnovalidate" class="wp-element-button button">' . esc_html(self::sign_in_label($core)) . '</button></p>' . '<p class="description tuurio-id-connected-hint">' . esc_html($hint) . '</p>';
    }
    /**
     * Acts on the plugin's forms in the frontend, before another plugin reads its own; hooked into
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
     * Forgets the state of the current request; for tests that run several requests in one process.
     */
    public static function reset(): void
    {
        self::$route = null;
        self::$message = null;
        self::$refused = \false;
        \TuurioId\WordPress\OtherPlugins\Additions::reset();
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

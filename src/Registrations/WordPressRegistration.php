<?php

/**
 * The sign-in with Tuurio inside WordPress's own registration form (`wp-login.php?action=register`).
 *
 * Use case UC-10 steps 1 and 4 to 8, F8 to F10. Requirements ANF-WP-511 (the button "Continue with …" in
 * the form; after the return the same form with the address of Tuurio fixed; WordPress's mail with the link
 * to set a password stays off; a different address is refused on the server; the fields other plugins add
 * through `register_form` and their checks at `registration_errors` stay), ANF-WP-512 (the account goes to
 * the core from WordPress's event of its registration, in the request in which it was created),
 * ANF-WP-513, ANF-WP-514, ANF-WP-502 (d) and ANF-KERN-144, ANF-KERN-145.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Registrations;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\RegistrationBegun;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\FixedAddress;
use TuurioId\WordPress\LoginPage;
/**
 * Takes over the registration family of WordPress.
 *
 * WordPress creates the account with `register_new_user()`: its role from `default_role`, the fields and
 * checks other plugins hang on `register_form` and `registration_errors`. The plugin puts the sign-in through
 * Tuurio in front of it and links the account afterwards (variant F), the same way as for the families of other plugins:
 *
 * 1. Above the form stands "Continue with …" ({@see self::above_form()}); it starts the sign-in at the
 *    entry point of WordPress's registration, whose accounts WordPress creates ({@see EntryPointList}), and
 *    returns to the registration page.
 * 2. While the core keeps the sign-in for this browser ({@see self::begun()}), a note above the form says
 *    with which account the person continues, the address field shows that address read-only in the
 *    browser ({@see self::marker()}), and WordPress's mail to the person with the link to set a password
 *    stays off; the mail to the administrators stays.
 * 3. A different address is refused at `registration_errors`, before the account exists.
 * 4. At `register_new_user`, which WordPress fires for the account of its form only and before its mails,
 *    the account goes to the core ({@see KeptSignIn::report()}). WordPress signs nobody in after its
 *    registration; another plugin that does is refused by {@see KeptSignIn::auth_cookies()}. Instead of
 *    "check your e-mail" the person goes to the website signed in, or to the sign-in page with the message
 *    that the access is under review.
 *
 * Names of WordPress relied on, checked in WordPress 7.1.3: `register_new_user()` with `registration_errors`
 * (`wp-includes/user.php:3624`) and `register_new_user` (`:3660`), `wp_send_new_user_notification_to_user`
 * (`wp-includes/pluggable.php:2367`), the form `registerform` with the fields `user_login` and `user_email`,
 * the note `reg_passmail` and the button `wp-submit` (`wp-login.php:1161-1187`), and the redirect to
 * `wp-login.php?checkemail=registered` (`wp-login.php:1128`).
 *
 * The properties of the family's registration (R1 to R8, ANF-WP-511 (5)) stand in {@see self::facts()}.
 */
final class WordPressRegistration
{
    /**
     * The name of the address field in WordPress's registration form (`wp-login.php`).
     */
    public const EMAIL_FIELD = 'user_email';
    /**
     * The style that takes the form's own button away while the server refuses that way.
     */
    public const WITHOUT_OWN_BUTTON = '#registerform .submit{display:none}';
    /**
     * Where WordPress sends the person after its registration when no target was given.
     */
    public const CHECK_EMAIL = 'wp-login.php?checkemail=registered';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the properties of the family's registration, R1 to R8, each with its source, and the way to the
     * plugin's own settings (ANF-WP-511 (5), ANF-KERN-607); the settings show them read-only per entry point.
     *
     * @return list<string> The sentences, not escaped.
     */
    public static function facts(): array
    {
        return array(
            __('The “Anyone can register” setting turns registration on or off. In a network, the network\'s registration setting applies instead.', 'tuurio-id-passkey-login-sso-2fa'),
            __('New accounts get the WordPress default role.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WordPress marks the account only by its role.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WordPress requires a username and an email address. Other plugins can add fields to the registration form.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WordPress doesn\'t ask for consent. Other plugins can add consent options to the form and check them.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WordPress doesn\'t review or approve registrations. Other plugins can review them.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WordPress emails new users a link to set a password unless they registered through this login service. Administrators also get an email.', 'tuurio-id-passkey-login-sso-2fa'),
            __('Instead of the “Check your email” page, the plugin shows the page that matches the result. It remembers the page the user wanted to visit.', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: %s: The address of the other plugin's settings. */
            sprintf(__('Settings of the plugin: %s', 'tuurio-id-passkey-login-sso-2fa'), admin_url('options-general.php')),
        );
    }
    /**
     * Returns where the properties of the registration of WordPress stand in the code: file and line, or the name of the
     * option, hook or function, as checked against the version named in the list of plugins
     * (ANF-WP-511 (5)). The settings show them folded under their own heading, apart from the sentences
     * of {@see self::facts()}, so that a sentence names no file (rule 8 of the language rules).
     *
     * @return list<string> The references, not translated, not escaped.
     */
    public static function sources(): array
    {
        return array('WordPress wp-login.php:1096-1111 (users_can_register), wp-signup.php', 'WordPress wp-includes/user.php:2659-2663 (default_role)', 'WordPress wp-login.php:1177 (register_form)', 'WordPress wp-includes/user.php:3624 (registration_errors)', 'WordPress wp-includes/pluggable.php:2367', 'WordPress wp-login.php:1128 (redirect_to)');
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        add_filter('registration_errors', array(self::class, 'address'), \PHP_INT_MAX, 3);
        add_action('register_new_user', array(self::class, 'registered'), 0, 1);
        add_filter('wp_send_new_user_notification_to_user', array(self::class, 'user_mail'), \PHP_INT_MAX, 1);
        add_filter('wp_redirect', array(self::class, 'after_registration'), \PHP_INT_MAX, 1);
        add_filter('login_message', array(self::class, 'above_form'), \PHP_INT_MAX, 1);
        add_action('register_form', array(self::class, 'marker'), \PHP_INT_MAX, 0);
        add_action('login_enqueue_scripts', array(self::class, 'own_button'), \PHP_INT_MAX, 0);
    }
    /**
     * Tells whether the plugin takes part in WordPress's registration form: the website is connected and
     * WordPress's own registration is open (in a network `wp-signup.php` takes its place).
     *
     * @param CoreServices $core The core's services.
     *
     * @return bool True if the form gets the plugin's parts.
     */
    private static function takes_part(CoreServices $core): bool
    {
        return LoginPage::active($core) && !is_multisite() && (bool) get_option('users_can_register');
    }
    /**
     * Returns the sign-in the core keeps for this browser at the entry point of WordPress's registration.
     *
     * @return RegistrationBegun|null The address and entry point, or null while the registration is off
     *                                or nothing is kept.
     */
    public static function begun(): ?RegistrationBegun
    {
        return !is_multisite() && get_option('users_can_register') ? \TuurioId\WordPress\Registrations\KeptSignIn::for_entry(EntryPointList::WORDPRESS_REGISTRATION) : null;
    }
    /**
     * Puts the plugin's part above WordPress's registration form; hooked into `login_message`, the text
     * WordPress shows above the forms of `wp-login.php` (ANF-WP-511 (1)).
     *
     * Without a kept sign-in that is "Continue with …", a form of its own that starts the sign-in at the
     * entry point of WordPress's registration; with one, the note with which account the person
     * continues. WordPress's form below stays as WordPress writes it, with the fields of other plugins.
     *
     * @param mixed $message What stands above the form so far.
     *
     * @return mixed The text with the plugin's part.
     */
    public static function above_form(mixed $message): mixed
    {
        global $action;
        if (!is_string($message) || 'register' !== $action) {
            return $message;
        }
        $core = CoreServices::instance();
        if (!self::takes_part($core)) {
            return $message;
        }
        $begun = self::begun();
        if (null !== $begun) {
            return $message . \TuurioId\WordPress\Registrations\FormMarkup::begun_note($core, $begun, 'message tuurio-id-registration-begun');
        }
        return $message . '<form method="post" class="tuurio-id-register-form" action="' . esc_url(site_url('wp-login.php?action=register', 'login_post')) . '">' . \TuurioId\WordPress\Registrations\FormMarkup::button($core, EntryPointList::WORDPRESS_REGISTRATION, 'button button-large') . '</form>';
    }
    /**
     * Writes the marker with which the address field shows the address of the kept sign-in, read-only,
     * in the browser; hooked into `register_form`, inside WordPress's form (ANF-WP-511 (1),
     * {@see FixedAddress}).
     *
     * WordPress offers no place to change the field on the server. Without JavaScript the person enters
     * the address; another one is refused ({@see self::address()}).
     */
    public static function marker(): void
    {
        $core = CoreServices::instance();
        $begun = self::takes_part($core) ? self::begun() : null;
        if (null === $begun) {
            return;
        }
        echo '<span hidden ' . esc_attr(FixedAddress::FIELD_ATTRIBUTE) . '="' . esc_attr(self::EMAIL_FIELD) . '" ' . esc_attr(FixedAddress::ADDRESS_ATTRIBUTE) . '="' . esc_attr($begun->email) . '"></span>';
        FixedAddress::enqueue();
    }
    /**
     * Takes the form's own button away while the own password sign-in is off and no sign-in is kept,
     * since the server refuses that way; hooked into `login_enqueue_scripts` (ANF-WP-502 (d)).
     *
     * The style is added to WordPress's stylesheet of the sign-in page with `wp_add_inline_style()`.
     */
    public static function own_button(): void
    {
        global $action;
        $core = CoreServices::instance();
        if ('register' !== $action || !self::takes_part($core) || $core->paths->passwordSignInIsOn() || null !== self::begun()) {
            return;
        }
        wp_add_inline_style('login', self::WITHOUT_OWN_BUTTON);
    }
    /**
     * Refuses a different address while a sign-in is kept; hooked into `registration_errors`
     * (ANF-WP-511 (2)).
     *
     * @param mixed $errors The errors so far.
     * @param mixed $login  The user name.
     * @param mixed $email  The address.
     *
     * @return mixed The errors.
     */
    public static function address(mixed $errors, mixed $login = '', mixed $email = ''): mixed
    {
        unset($login);
        $begun = self::begun();
        if (null === $begun || !$errors instanceof \WP_Error || is_string($email) && $begun->isAddress($email)) {
            return $errors;
        }
        $errors->add('tuurio_id_registration_address', \TuurioId\WordPress\Registrations\FormMarkup::address_refusal(CoreServices::instance(), $begun));
        return $errors;
    }
    /**
     * Reports the account WordPress's form created to the core while a sign-in is kept; hooked into
     * `register_new_user` before WordPress's mails (ANF-WP-512, ANF-KERN-145).
     *
     * @param mixed $user_id The account.
     */
    public static function registered(mixed $user_id): void
    {
        if (null !== self::begun() && is_numeric($user_id) && (int) $user_id > 0) {
            \TuurioId\WordPress\Registrations\KeptSignIn::report((int) $user_id);
        }
    }
    /**
     * Keeps WordPress's mail with the link to set a password back while a sign-in is kept; hooked into
     * `wp_send_new_user_notification_to_user` (ANF-WP-511). The mail to the administrators stays.
     *
     * @param mixed $send What WordPress decided.
     *
     * @return mixed False while a sign-in is kept, otherwise unchanged.
     */
    public static function user_mail(mixed $send): mixed
    {
        return null !== self::begun() ? \false : $send;
    }
    /**
     * Sends the person, after a registration reported to the core, to where the outcome leads instead of
     * "check your e-mail"; hooked into `wp_redirect`.
     *
     * Where to is {@see KeptSignIn::destination()}; a target the form or another plugin gave stays (R8).
     *
     * @param mixed $location The redirect's target.
     *
     * @return mixed The target.
     */
    public static function after_registration(mixed $location): mixed
    {
        $destination = is_string($location) && self::is_check_email($location) ? \TuurioId\WordPress\Registrations\KeptSignIn::destination() : null;
        return $destination ?? $location;
    }
    /**
     * Tells whether a redirect's target is WordPress's page "check your e-mail" after a registration, as
     * WordPress gives it or as `wp_safe_redirect()` normalised it (`/wp-login.php?checkemail=registered`, or
     * the whole address).
     *
     * @param string $location The target.
     *
     * @return bool True for that page.
     */
    private static function is_check_email(string $location): bool
    {
        $path = (string) wp_parse_url($location, \PHP_URL_PATH);
        parse_str((string) wp_parse_url($location, \PHP_URL_QUERY), $query);
        return 'wp-login.php' === basename($path) && 'registered' === ($query['checkemail'] ?? null);
    }
}

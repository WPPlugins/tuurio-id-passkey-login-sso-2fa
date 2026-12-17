<?php

/**
 * The sign-in with Tuurio inside the registration form of BuddyPress, in its templates "nouveau" and
 * "legacy".
 *
 * Use case UC-10 steps 1 and 4 to 8, F8 to F11. Requirements ANF-WP-511 (the button "Continue with …"
 * in the form; after the return the same form with the address of Tuurio fixed and without password
 * fields; the password BuddyPress needs is generated; only the confirmation of the address that Tuurio
 * already made is dropped, the activation mail, and only where no membership request holds the
 * registration back; profile fields, consents and the approval of a membership request stay),
 * ANF-WP-512 (the account goes to the core when it is created, at `bp_core_activated_user`; with a
 * membership request at the approval, linked within the period of "registration begun", otherwise "link
 * pending"), ANF-WP-513, ANF-WP-514 and ANF-KERN-144, ANF-KERN-145.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\RegistrationBegun;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Registrations\FormMarkup;
use TuurioId\WordPress\Registrations\KeptSignIn;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\Response;
/**
 * Takes over the registration family of BuddyPress on a single site.
 *
 * BuddyPress keeps a new registration as a "signup" and creates the account only when it is activated:
 * by the person with the key from BuddyPress's activation mail, or by an administrator who approves a
 * membership request. The plugin puts the sign-in through Tuurio in front of the form and links the
 * account when it is created (variant F):
 *
 * 1. The form gets "Continue with …" ({@see self::page_content()}); it starts the sign-in at the entry point
 *    of BuddyPress, whose accounts BuddyPress creates ({@see EntryPointList}).
 * 2. While the core keeps the sign-in for this browser ({@see self::begun()}), the form shows the address
 *    fixed and no password fields; BuddyPress gets a generated password ({@see self::generate_password()}).
 * 3. BuddyPress checks the form as always; a different address is refused ({@see self::address()}).
 * 4. When BuddyPress would send its activation mail, the plugin activates the signup itself instead,
 *    because Tuurio confirmed the address already; BuddyPress creates the account, and at
 *    `bp_core_activated_user` it goes to the core, which links it and begins the session through Tuurio.
 *    If a membership request holds the mail back, the plugin does not activate: the sign-in is redeemed
 *    and kept with the signup ({@see self::META}), and when an administrator approves the request the
 *    account is linked within the period, or "link pending" after it.
 * 5. Instead of BuddyPress's page that asks to check the e-mail, the person goes to where the outcome
 *    leads ({@see KeptSignIn::destination()}).
 *
 * Names of BuddyPress relied on, checked in BuddyPress 14.5.4: the screen `bp-members/screens/register.php`
 * (`bp_signup_pre_validate` at line 54, `bp_signup_validate` at 194, `bp_complete_signup` at 287, the field
 * `signup_submit` at 49, the errors in `buddypress()->signup->errors`), `bp_core_signup_user()` with
 * `bp_core_signup_send_activation_key` (`bp-members/bp-members-functions.php:1917`), `bp_core_activate_signup()`
 * (`:1989-2110`) with `bp_core_activated_user` and the signup's meta in its third argument, the membership
 * requests on the same filter with priority 10 (`bp-members/bp-members-membership-requests.php:77`),
 * `BP_Signup::get()` and `BP_Signup::update()` (`bp-members/classes/class-bp-signup.php:287`, `:742`),
 * `bp_replace_the_content`, through which the content of the registration page goes to WordPress
 * (`bp-core/bp-core-theme-compatibility.php:768`, BuddyPress 14.5.4), the fields of "nouveau" through `bp_nouveau_get_signup_fields`
 * (`bp-templates/bp-nouveau/includes/functions.php:1224-1233`) and the password fields of "legacy"
 * (`bp-templates/bp-legacy/buddypress/members/register.php:96-116`). In a network BuddyPress registers
 * through `wp-signup.php`; the family is then not taken over and the lock applies.
 *
 * The properties of the family's registration (R1 to R8, ANF-WP-511 (5)) stand in {@see self::facts()}.
 */
final class BuddyPressRegistration
{
    /**
     * Key in the signup's meta under which the redeemed sign-in waits for a held registration.
     */
    public const META = 'tuurio_id_form_registration';
    /**
     * Pattern of BuddyPress's registration form in both templates.
     */
    public const FORM = '#<form\b[^>]*\bname="signup_form"[^>]*>.*?</form>#s';
    /**
     * Patterns of the form's own submit button.
     *
     * @var list<string>
     */
    public const OWN_BUTTONS = array('#<input\b[^>]*\bname="signup_submit"[^>]*>#');
    /**
     * Patterns of the password fields the template "legacy" writes itself.
     *
     * @var list<string>
     */
    public const PASSWORD_PARTS = array('#<label for="signup_password(?:_confirm)?">.*?</label>#s', '#<input\b[^>]*\bname="signup_password(?:_confirm)?"[^>]*>#', '#<div id="pass-strength-result"></div>#');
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
            __('The WordPress setting “Anyone can register” or BuddyPress membership requests turn registration on or off.', 'tuurio-id-passkey-login-sso-2fa'),
            __('New accounts get the WordPress default role when they are activated.', 'tuurio-id-passkey-login-sso-2fa'),
            __('Besides the role, an account can have member types. They are not chosen during registration.', 'tuurio-id-passkey-login-sso-2fa'),
            __('BuddyPress requires a username, an email address and all mandatory profile information.', 'tuurio-id-passkey-login-sso-2fa'),
            __('The person who registers agrees to the privacy policy where BuddyPress requires it.', 'tuurio-id-passkey-login-sso-2fa'),
            __('BuddyPress sends an activation email. An administrator approves membership requests.', 'tuurio-id-passkey-login-sso-2fa'),
            __('If you register with this service, you get an activation email only if a membership request is required. Admins get an email on activation.', 'tuurio-id-passkey-login-sso-2fa'),
            __('BuddyPress then shows its "registration complete" page. The plugin replaces it with the page that fits the outcome.', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: %s: The address of the other plugin's settings. */
            sprintf(__('Settings of the plugin: %s', 'tuurio-id-passkey-login-sso-2fa'), admin_url('options-general.php?page=bp-settings')),
        );
    }
    /**
     * Returns where the properties of the family's registration stand in the code: file and line, or the name of the
     * option, hook or function, as checked against the version named in the list of plugins
     * (ANF-WP-511 (5)). The settings show them folded under their own heading, apart from the sentences
     * of {@see self::facts()}, so that a sentence names no file (rule 8 of the language rules).
     *
     * @return list<string> The references, not translated, not escaped.
     */
    public static function sources(): array
    {
        return array('BuddyPress bp_get_signup_allowed(), bp_get_membership_requests_required()', 'BuddyPress bp-members/bp-members-membership-requests.php:28-77');
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        // Before BuddyPress's own `bp_template_redirect` at priority 10, which may load the page and exit.
        add_action('template_redirect', array(self::class, 'page_headers'), \PHP_INT_MIN, 0);
        add_filter('bp_replace_the_content', array(self::class, 'page_content'), \PHP_INT_MAX, 1);
        add_filter('bp_nouveau_get_signup_fields', array(self::class, 'signup_fields'), \PHP_INT_MAX, 1);
        add_action('bp_signup_pre_validate', array(self::class, 'generate_password'), \PHP_INT_MAX, 0);
        add_action('bp_signup_validate', array(self::class, 'address'), \PHP_INT_MAX, 0);
        add_filter('bp_core_signup_send_activation_key', array(self::class, 'activation_key'), \PHP_INT_MAX, 5);
        add_action('bp_core_activated_user', array(self::class, 'activated'), \PHP_INT_MAX, 3);
        add_action('bp_complete_signup', array(self::class, 'completed'), \PHP_INT_MAX, 0);
    }
    /**
     * Tells whether BuddyPress offers its registration on this website: on a single site, with the
     * registration or the membership requests on.
     *
     * @return bool True in that case.
     */
    public static function registers(): bool
    {
        if (is_multisite() || !function_exists('buddypress') || !function_exists('bp_get_signup_allowed')) {
            return \false;
        }
        return bp_get_signup_allowed() || function_exists('bp_get_membership_requests_required') && bp_get_membership_requests_required();
    }
    /**
     * Returns the sign-in the core keeps for this browser at the entry point of BuddyPress.
     *
     * @return RegistrationBegun|null The address and entry point, or null.
     */
    public static function begun(): ?RegistrationBegun
    {
        return self::registers() && !\TuurioId\WordPress\OtherPlugins\Decisions::suspended(\TuurioId\WordPress\OtherPlugins\Families::FOLDERS['buddypress']) ? KeptSignIn::for_entry(\TuurioId\WordPress\OtherPlugins\Families::BUDDYPRESS_ENTRY) : null;
    }
    /**
     * Keeps the registration page of BuddyPress out of every cache; hooked into `template_redirect`, before
     * the theme writes anything, so that the headers still go out (ANF-WP-514, ANF-WP-202).
     */
    public static function page_headers(): void
    {
        if (is_user_logged_in() || !function_exists('bp_is_register_page') || !bp_is_register_page() || !self::registers() || !LoginPage::active(CoreServices::instance())) {
            return;
        }
        Response::no_cache();
        Response::headers(array('Cache-Control' => 'no-store'));
    }
    /**
     * Gives the registration page the form of variant F; hooked into `bp_replace_the_content`, where
     * BuddyPress hands the content of its page to WordPress (ANF-WP-511).
     *
     * BuddyPress writes its registration page into the content of a page of the theme, and WordPress
     * prints what this filter returns; the plugin captures and prints nothing itself. The headers that
     * keep the page out of caches went out before ({@see self::page_headers()}). A theme that brings
     * BuddyPress's templates of its own does not come here: its form stays as the theme writes it, and
     * what the server checks applies all the same.
     *
     * While an administrator suspended the sign-in service in this form, it stays as BuddyPress writes
     * it (ANF-WP-217 (1a)).
     *
     * @param mixed $content The content of BuddyPress's page.
     *
     * @return mixed The content.
     */
    public static function page_content(mixed $content): mixed
    {
        if (!is_string($content) || '' === $content || is_user_logged_in() || !function_exists('bp_is_register_page') || !bp_is_register_page() || !self::registers()) {
            return $content;
        }
        $core = CoreServices::instance();
        if (!LoginPage::active($core) || \TuurioId\WordPress\OtherPlugins\Decisions::suspended(\TuurioId\WordPress\OtherPlugins\Families::FOLDERS['buddypress'])) {
            return $content;
        }
        Response::no_cache();
        return self::page_markup($core, $content);
    }
    /**
     * Turns the registration form in the output of the registration page into the form of variant F
     * ({@see FormMarkup::transform()}).
     *
     * @param CoreServices $core The core's services.
     * @param string       $html The page's output.
     *
     * @return string The output.
     */
    public static function page_markup(CoreServices $core, string $html): string
    {
        $begun = self::begun();
        return (string) preg_replace_callback(self::FORM, static fn(array $found): string => FormMarkup::transform($core, $found[0], $begun, \TuurioId\WordPress\OtherPlugins\Families::BUDDYPRESS_ENTRY, 'signup_email', self::OWN_BUTTONS, 'button', self::PASSWORD_PARTS), $html, 1);
    }
    /**
     * Leaves the password fields out of the template "nouveau" whenever no password is asked for; hooked
     * into `bp_nouveau_get_signup_fields`.
     *
     * @param mixed $fields The fields by section.
     *
     * @return mixed The fields.
     */
    public static function signup_fields(mixed $fields): mixed
    {
        if (!is_array($fields) || !is_array($fields['account_details'] ?? null) || !self::no_password()) {
            return $fields;
        }
        unset($fields['account_details']['signup_password'], $fields['account_details']['signup_password_confirm']);
        return $fields;
    }
    /**
     * Gives BuddyPress a generated password while a sign-in is kept; hooked into `bp_signup_pre_validate`.
     *
     * BuddyPress requires a password and reads it from the form; the person signs in through Tuurio and
     * never sees it (ANF-WP-511, like ANF-WP-103).
     */
    public static function generate_password(): void
    {
        if (null === self::begun()) {
            return;
        }
        $password = wp_generate_password(32, \true, \true);
        $_POST['signup_password'] = $password;
        $_POST['signup_password_confirm'] = $password;
        unset($_POST['_password_strength_score']);
    }
    /**
     * Refuses a different address while a sign-in is kept; hooked into `bp_signup_validate`
     * (ANF-WP-511 (2)). BuddyPress shows the error at the address field and creates nothing.
     */
    public static function address(): void
    {
        $begun = self::begun();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- BuddyPress checked its nonce before this hook.
        $email = isset($_POST['signup_email']) && is_string($_POST['signup_email']) ? sanitize_email(wp_unslash($_POST['signup_email'])) : '';
        if (null === $begun || $begun->isAddress($email)) {
            return;
        }
        buddypress()->signup->errors['signup_email'] = FormMarkup::address_refusal(CoreServices::instance(), $begun);
    }
    /**
     * Activates the signup at once instead of BuddyPress's activation mail while a sign-in is kept, or
     * keeps the sign-in with a signup a membership request holds back; hooked into
     * `bp_core_signup_send_activation_key` with the last priority.
     *
     * Tuurio confirmed the address, so the activation mail is the one check that may go (ANF-WP-511). A
     * membership request, or another plugin that holds the mail back, comes before at a lower priority; then
     * the human approval stays, and the sign-in is redeemed now, in the person's browser, and kept with the
     * signup for the approval (UC-10 F11).
     *
     * @param mixed $send           Whether BuddyPress sends the activation mail.
     * @param mixed $user_id        The account, if BuddyPress created one already.
     * @param mixed $user_email     The address.
     * @param mixed $activation_key The signup's key.
     * @param mixed $usermeta       The signup's meta.
     *
     * @return mixed False once the plugin activated the signup, otherwise unchanged.
     */
    public static function activation_key(mixed $send, mixed $user_id = 0, mixed $user_email = '', mixed $activation_key = '', mixed $usermeta = array()): mixed
    {
        unset($user_id, $user_email, $usermeta);
        if (null === self::begun() || !is_string($activation_key) || '' === $activation_key) {
            return $send;
        }
        if (\true === $send) {
            bp_core_activate_signup($activation_key);
            return \false;
        }
        self::hold($activation_key);
        return $send;
    }
    /**
     * Reports the account BuddyPress created at its activation; hooked into `bp_core_activated_user` with
     * the last priority, after BuddyPress gave it its role (ANF-WP-512, ANF-KERN-145).
     *
     * In the person's request with the kept sign-in, the account is linked and signed in through Tuurio.
     * At the approval of a held registration, in an administrator's request, the sign-in kept with the
     * signup decides: linked within the period, otherwise "link pending"; no session begins there.
     *
     * @param mixed $user_id The account.
     * @param mixed $key     The signup's key.
     * @param mixed $user    BuddyPress's data of the activation, with the signup's meta.
     */
    public static function activated(mixed $user_id, mixed $key = '', mixed $user = array()): void
    {
        unset($key);
        if (!is_numeric($user_id) || (int) $user_id <= 0) {
            return;
        }
        if (null !== self::begun()) {
            KeptSignIn::report((int) $user_id);
            return;
        }
        $held = is_array($user) && is_array($user['meta'] ?? null) ? $user['meta'][self::META] ?? null : null;
        if (!is_string($held)) {
            return;
        }
        KeptSignIn::report_held((int) $user_id, $held);
    }
    /**
     * Sends the person to where the outcome leads instead of BuddyPress's page that asks to check the
     * e-mail; hooked into `bp_complete_signup` (R8).
     */
    public static function completed(): void
    {
        $destination = KeptSignIn::destination();
        if (null === $destination) {
            return;
        }
        wp_safe_redirect($destination);
        exit;
    }
    /**
     * Tells whether the form asks for no password: while a sign-in is kept, or with the own password
     * sign-in off (ANF-WP-502 (d)).
     *
     * @return bool True in these cases.
     */
    private static function no_password(): bool
    {
        if (null !== self::begun()) {
            return \true;
        }
        $core = CoreServices::instance();
        return LoginPage::active($core) && !$core->paths->passwordSignInIsOn();
    }
    /**
     * Redeems the kept sign-in and keeps it with the signup of a held registration.
     *
     * @param string $activation_key The signup's key.
     */
    private static function hold(string $activation_key): void
    {
        $core = CoreServices::instance();
        try {
            $signups = \BP_Signup::get(array('activation_key' => $activation_key));
            $signup = $signups['signups'][0] ?? null;
            if (!$signup instanceof \BP_Signup) {
                return;
            }
            $held = $core->accounts->formRegistrations->hold(Request::from_globals(Request::current_uri()));
            if (null === $held) {
                return;
            }
            \BP_Signup::update(array('signup_id' => $signup->id, 'meta' => array(self::META => $held)));
            // BuddyPress does not say whether its write held: read it back (ANF-KERN-142).
            $stored = \BP_Signup::get(array('include' => array($signup->id)))['signups'][0] ?? null;
            if (!$stored instanceof \BP_Signup || ($stored->meta[self::META] ?? null) !== $held) {
                $core->log->error('tuurio-id.wp-registration.hold-not-stored', array('signup' => (string) $signup->id));
            }
        } catch (\Throwable $failure) {
            KeptSignIn::log_failure($core, $failure);
        }
    }
}

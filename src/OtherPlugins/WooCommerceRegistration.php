<?php

/**
 * The sign-in with Tuurio inside the registration forms of WooCommerce and of the plugins that hand their
 * form to WooCommerce (Dokan).
 *
 * Use case UC-10 steps 1 and 4 to 8, F8 to F11. Requirements ANF-WP-511 (the button "Continue with …" in
 * the form; after the return the same form with the address of Tuurio fixed and without password
 * fields; a password WooCommerce needs is generated, never shown or sent, and no message with access
 * data goes out; a different address is refused on the server before a payment; every other field,
 * consent and check of the other plugin stays), ANF-WP-512 (the account is reported to the core only
 * from `woocommerce_created_customer`, in the request in which it was created), ANF-WP-513 (no session of
 * WooCommerce stays for such an account; the session through Tuurio begins before the answer, and
 * WooCommerce's redirect after the registration stays), ANF-WP-514 (pages with the address are not
 * cached), ANF-WP-502 (a), (b), (c), (d) and ANF-KERN-144, ANF-KERN-145.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\FormRegistrationLink;
use TuurioId\Core\AccountLink\Api\RegistrationBegun;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Registrations\FormMarkup;
use TuurioId\WordPress\Registrations\KeptSignIn;
use TuurioId\WordPress\Response;
use TuurioId\WordPress\Router;
/**
 * Takes over the registration family of WooCommerce: "My account", the classic checkout, the checkout
 * block, the order confirmation and the vendor registration of Dokan.
 *
 * WooCommerce creates the account with its own role, fields, consents and checks; the plugin only puts
 * the sign-in through Tuurio in front of it and links the account afterwards (variant F). The way:
 *
 * 1. The form gets the button "Continue with …" ({@see self::form()}); it starts the sign-in at the entry
 *    point of WooCommerce, whose accounts WooCommerce creates ({@see EntryPointList}).
 * 2. Without an account for the address the core keeps the sign-in for this browser and sends it back to
 *    the page ("registration begun", ANF-KERN-144). While it is kept ({@see self::begun()}) the form shows
 *    the address fixed, and WooCommerce generates the password (option
 *    `woocommerce_registration_generate_password`), so neither the form, nor the checkout block, nor the
 *    order confirmation asks for one; its mail with the access data stays off.
 * 3. WooCommerce checks the form as always; a different address is refused at
 *    `woocommerce_registration_errors`, which every way of WooCommerce passes before it creates the account
 *    and before a payment.
 * 4. At `woocommerce_created_customer` the account goes to the core, which links it or keeps it
 *    "link pending" and begins the session through Tuurio. WooCommerce then signs the person in itself
 *    (`wc_set_customer_auth_cookie()`); for that account the plugin ends the session WooCommerce created
 *    and sends no cookie of it, so WooCommerce's redirect and the wizard of Dokan stay, with the session
 *    through Tuurio only.
 *
 * Names of WooCommerce relied on, checked in WooCommerce 11.3.0: `woocommerce_process_registration_errors`
 * (`includes/class-wc-form-handler.php:1362`), `wc_create_new_customer()` with
 * `woocommerce_registration_errors` (`includes/wc-user-functions.php:134`) and `woocommerce_created_customer`
 * (`:198`), `wc_set_customer_auth_cookie()` (`:312-319`), `woocommerce_email_enabled_customer_new_account`
 * (`includes/emails/class-wc-email.php:869`), `woocommerce_checkout_get_value`
 * (`includes/class-wc-checkout.php:1557`), `woocommerce_create_account_default_checked`
 * (`templates/checkout/form-billing.php:53`), the fields `woocommerce-register-nonce`,
 * `woocommerce-process-checkout-nonce` and `create-account` (`src/Blocks/BlockTypes/OrderConfirmation/CreateAccount.php:122`),
 * and `WooCommerce::is_store_api_request()` (`includes/class-woocommerce.php:674`). Of Dokan Lite 5.3.4: the
 * shortcode `dokan-vendor-registration` with the form `dokan-vendor-register`
 * (`templates/account/vendor-registration.php:12`), processed by WooCommerce's registration
 * (`includes/Registration.php:35-40`).
 *
 * The properties of the family's registration (R1 to R8, ANF-WP-511 (5)) stand in {@see self::facts()}.
 */
final class WooCommerceRegistration
{
    /**
     * Shortcodes of other plugins whose form WooCommerce's registration processes.
     */
    public const SHORTCODES = array('dokan-vendor-registration');
    /**
     * Pattern of the form in the output of {@see self::SHORTCODES}.
     */
    public const DOKAN_FORM = '#<form\b[^>]*\bdokan-vendor-register\b[^>]*>.*?</form>#s';
    /**
     * Pattern of the registration form on "My account".
     */
    public const ACCOUNT_FORM = '#<form\b[^>]*\bwoocommerce-form-register\b[^>]*>.*?</form>#s';
    /**
     * Patterns of the own submit buttons of WooCommerce's and Dokan's registration forms.
     *
     * @var list<string>
     */
    public const OWN_BUTTONS = array('#<button\b[^>]*\bname="register"[^>]*>.*?</button>#s', '#<input\b[^>]*\bname="register"[^>]*>#');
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
            __('Three WooCommerce settings turn registration on or off: on the “My account” page, at checkout and after checkout.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce assigns the “Customer” role. Dokan also offers the “Vendor” role.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce marks the account only by its role. Dokan saves the store details with the account.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce requires an email address. A username is also required unless WooCommerce generates one automatically.', 'tuurio-id-passkey-login-sso-2fa') . ' ' . __('Dokan also requires the vendor’s first and last names, phone number, store name and store address.', 'tuurio-id-passkey-login-sso-2fa'),
            __('At checkout, WooCommerce asks for the privacy notice and terms. Dokan adds terms for vendors.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce has no check or approval. New Dokan vendors can sell immediately, or only after approval if Dokan is set that way.', 'tuurio-id-passkey-login-sso-2fa') . ' ' . __('A Dokan setting controls this. By default, it is set to “automatically”.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce doesn’t send its new account email when you register through this login service.', 'tuurio-id-passkey-login-sso-2fa'),
            __('WooCommerce then redirects you to the page selected in its settings.', 'tuurio-id-passkey-login-sso-2fa') . ' ' . __('Dokan then opens its setup wizard for vendors.', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: %s: The address of the other plugin's settings. */
            sprintf(__('Settings of the plugin: %s', 'tuurio-id-passkey-login-sso-2fa'), admin_url('admin.php?page=wc-settings&tab=account')),
            /* translators: %s: The address of Dokan's settings. */
            sprintf(__('Dokan settings: %s', 'tuurio-id-passkey-login-sso-2fa'), admin_url('admin.php?page=dokan#/settings')),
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
        return array('WooCommerce includes/class-wc-checkout.php:238', 'WooCommerce includes/wc-user-functions.php:147', 'Dokan includes/Registration.php:145-285', 'Dokan templates/account/vendor-registration.php:18-68', 'Dokan templates/account/vendor-registration.php:100-110', 'Dokan includes/functions.php:1495-1516 (new_seller_enable_selling)', 'WooCommerce includes/emails/class-wc-email.php:869 (customer_new_account)', 'WooCommerce includes/class-wc-form-handler.php:1398 (woocommerce_registration_redirect)', 'Dokan includes/Vendor/SetupWizard.php:26');
    }
    /**
     * Registers the hooks.
     */
    public static function register(): void
    {
        add_filter('pre_option_woocommerce_registration_generate_password', array(self::class, 'generate_password'), \PHP_INT_MAX, 1);
        add_filter('woocommerce_email_enabled_customer_new_account', array(self::class, 'new_account_mail'), \PHP_INT_MAX, 1);
        add_filter('woocommerce_process_registration_errors', array(self::class, 'form_address'), \PHP_INT_MAX, 4);
        add_filter('woocommerce_registration_errors', array(self::class, 'customer_address'), \PHP_INT_MAX, 3);
        add_action('woocommerce_created_customer', array(self::class, 'created_customer'), \PHP_INT_MAX, 1);
        add_filter('woocommerce_add_success', array(self::class, 'success_notice'), \PHP_INT_MAX, 1);
        add_filter('woocommerce_checkout_get_value', array(self::class, 'checkout_value'), \PHP_INT_MAX, 2);
        add_filter('woocommerce_checkout_fields', array(self::class, 'checkout_fields'), \PHP_INT_MAX, 1);
        add_filter('woocommerce_create_account_default_checked', array(self::class, 'create_account_checked'), \PHP_INT_MAX, 1);
        add_action('template_redirect', array(self::class, 'page'), \PHP_INT_MAX, 0);
        add_filter('do_shortcode_tag', array(self::class, 'shortcode'), \PHP_INT_MAX, 2);
        add_filter('render_block_woocommerce/checkout', array(self::class, 'checkout_block'), \PHP_INT_MAX, 1);
        add_filter('render_block_woocommerce/order-confirmation-create-account', array(self::class, 'checkout_block'), \PHP_INT_MAX, 1);
    }
    /**
     * Returns the sign-in the core keeps for this browser at the entry point of WooCommerce.
     *
     * One lookup per request for every family ({@see KeptSignIn::for_entry()}); a kept sign-in of another
     * entry point or account pool is none for this family.
     *
     * @return RegistrationBegun|null The address and entry point, or null.
     */
    public static function begun(): ?RegistrationBegun
    {
        return self::woocommerce_active() && !self::suspended() ? KeptSignIn::for_entry(\TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY) : null;
    }
    /**
     * Tells whether the request sends a registration form of WooCommerce, as opposed to an account created
     * through an interface, an import or code (ANF-WP-502 (a)).
     *
     * @return bool True for "My account", Dokan's form, the classic checkout, the order confirmation and the
     *              checkout through the Store API.
     */
    public static function form_sent(): bool
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Only tells which form WooCommerce handles; WooCommerce checks its nonces.
        if (isset($_POST['woocommerce-register-nonce']) || isset($_POST['woocommerce-process-checkout-nonce']) || isset($_POST['create-account'])) {
            return \true;
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        if (!function_exists('WC')) {
            return \false;
        }
        return \true === WC()->is_store_api_request();
    }
    /**
     * Lets WooCommerce generate the password while a sign-in is kept, and in the frontend while the own
     * password sign-in is off; hooked into `pre_option_woocommerce_registration_generate_password`.
     *
     * The forms then ask for no password (ANF-WP-511, ANF-WP-502 (d)); the checkout block follows the same
     * option. The generated password is never shown and, with the mail off, never sent.
     *
     * @param mixed $value The value an earlier filter chose, or false.
     *
     * @return mixed `yes` in these cases, otherwise unchanged.
     */
    public static function generate_password(mixed $value): mixed
    {
        if (null !== self::begun()) {
            return 'yes';
        }
        if (is_admin() || !self::woocommerce_active() || defined('REST_REQUEST') && !self::form_sent()) {
            return $value;
        }
        $core = CoreServices::instance();
        return LoginPage::active($core) && !$core->paths->passwordSignInIsOn() ? 'yes' : $value;
    }
    /**
     * Keeps WooCommerce's mail with the access data back while a sign-in is kept; hooked into
     * `woocommerce_email_enabled_customer_new_account` (ANF-WP-511).
     *
     * @param mixed $enabled What WooCommerce decided.
     *
     * @return mixed False while a sign-in is kept, otherwise unchanged.
     */
    public static function new_account_mail(mixed $enabled): mixed
    {
        return null !== self::begun() ? \false : $enabled;
    }
    /**
     * Refuses a different address in the form of "My account" and of Dokan; hooked into
     * `woocommerce_process_registration_errors`.
     *
     * @param mixed $errors   The errors so far.
     * @param mixed $username The user name.
     * @param mixed $password The password.
     * @param mixed $email    The address sent.
     *
     * @return mixed The errors.
     */
    public static function form_address(mixed $errors, mixed $username = '', mixed $password = '', mixed $email = ''): mixed
    {
        unset($username, $password);
        return self::address($errors, $email);
    }
    /**
     * Refuses a different address on every way WooCommerce creates a customer, before the account and
     * before a payment; hooked into `woocommerce_registration_errors` (ANF-WP-511 (2)).
     *
     * @param mixed $errors   The errors so far.
     * @param mixed $username The user name.
     * @param mixed $email    The address.
     *
     * @return mixed The errors.
     */
    public static function customer_address(mixed $errors, mixed $username = '', mixed $email = ''): mixed
    {
        unset($username);
        return self::address($errors, $email);
    }
    /**
     * Reports the account WooCommerce created to the core while a sign-in is kept; hooked into
     * `woocommerce_created_customer` with the last priority, after the other plugin's own steps (Dokan's
     * role and shop data).
     *
     * The core links the account or keeps it "link pending" and begins the session through Tuurio; the
     * session WooCommerce then begins itself (`wc_set_customer_auth_cookie()`) is refused
     * ({@see KeptSignIn::report()}, ANF-KERN-145, ANF-WP-512, ANF-WP-513).
     *
     * @param mixed $customer_id The account WooCommerce created.
     */
    public static function created_customer(mixed $customer_id): void
    {
        if (null !== self::begun() && is_numeric($customer_id) && (int) $customer_id > 0) {
            KeptSignIn::report((int) $customer_id);
        }
    }
    /**
     * Replaces WooCommerce's note about a password sent by mail with what happened; hooked into
     * `woocommerce_add_success`.
     *
     * @param mixed $message The note.
     *
     * @return mixed The note.
     */
    public static function success_notice(mixed $message): mixed
    {
        $outcome = KeptSignIn::last_outcome();
        if (null === $outcome || !is_string($message)) {
            return $message;
        }
        // WooCommerce's notice is known by the translation WooCommerce itself asked for.
        if (!\TuurioId\WordPress\OtherPlugins\ForeignNotes::is_created_notice($message)) {
            return $message;
        }
        $core = CoreServices::instance();
        if (FormRegistrationLink::LINKED === $outcome) {
            /* translators: %s: The name of the sign-in service, for example Tuurio. */
            return esc_html(sprintf(__('Your account was created and linked to “%s”.', 'tuurio-id-passkey-login-sso-2fa'), FormMarkup::service($core)));
        }
        if (FormRegistrationLink::PENDING === $outcome) {
            return esc_html(Markup::text(UserMessage::AccessUnderReview, Router::service_name($core)));
        }
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        return esc_html(sprintf(__('Your account was created. Log in with “%s”.', 'tuurio-id-passkey-login-sso-2fa'), FormMarkup::service($core)));
    }
    /**
     * Fills in the address of the kept sign-in at the classic checkout; hooked into
     * `woocommerce_checkout_get_value`.
     *
     * @param mixed $value The value an earlier filter chose, or null.
     * @param mixed $input The field.
     *
     * @return mixed The address for `billing_email` while a sign-in is kept, otherwise unchanged.
     */
    public static function checkout_value(mixed $value, mixed $input = ''): mixed
    {
        $begun = 'billing_email' === $input ? self::begun() : null;
        return null === $begun ? $value : $begun->email;
    }
    /**
     * Shows the address of the kept sign-in read-only at the classic checkout; hooked into
     * `woocommerce_checkout_fields`. The check on the server is {@see self::customer_address()}.
     *
     * @param mixed $fields The fields of the checkout.
     *
     * @return mixed The fields.
     */
    public static function checkout_fields(mixed $fields): mixed
    {
        if (null === self::begun() || !is_array($fields) || !is_array($fields['billing'] ?? null) || !is_array($fields['billing']['billing_email'] ?? null)) {
            return $fields;
        }
        $attributes = $fields['billing']['billing_email']['custom_attributes'] ?? array();
        $fields['billing']['billing_email']['custom_attributes'] = array('readonly' => 'readonly') + (is_array($attributes) ? $attributes : array());
        return $fields;
    }
    /**
     * Checks "Create an account?" at the classic checkout while a sign-in is kept; hooked into
     * `woocommerce_create_account_default_checked`. The person may still order as a guest.
     *
     * @param mixed $checked What WooCommerce decided.
     *
     * @return mixed True while a sign-in is kept, otherwise unchanged.
     */
    public static function create_account_checked(mixed $checked): mixed
    {
        return null !== self::begun() ? \true : $checked;
    }
    /**
     * Keeps pages out of every cache while a sign-in is kept for this browser, and fills in its address
     * at the checkout block; hooked into `template_redirect` (ANF-WP-514, ANF-WP-202).
     *
     * The checkout block reads the address from the customer of WooCommerce's session, which belongs to
     * this browser's cookie.
     */
    public static function page(): void
    {
        $begun = self::begun();
        if (null === $begun || is_user_logged_in()) {
            return;
        }
        Response::no_cache();
        Response::headers(array('Cache-Control' => 'no-store'));
        if (!function_exists('is_checkout') || !is_checkout() || !function_exists('WC')) {
            return;
        }
        // WooCommerce sets its customer for every request of the frontend at `init`, before this hook.
        $customer = WC()->customer;
        if (!$begun->isAddress($customer->get_billing_email())) {
            $customer->set_billing_email($begun->email);
            $customer->save();
        }
    }
    /**
     * Puts the sign-in through Tuurio into the vendor registration of Dokan; hooked into
     * `do_shortcode_tag`.
     *
     * @param mixed $output The shortcode's output.
     * @param mixed $tag    The shortcode.
     *
     * @return mixed The output.
     */
    public static function shortcode(mixed $output, mixed $tag = ''): mixed
    {
        if (!is_string($output) || !in_array($tag, self::SHORTCODES, \true) || is_user_logged_in() || self::suspended()) {
            return $output;
        }
        $core = CoreServices::instance();
        return LoginPage::active($core) ? self::form($core, $output, self::DOKAN_FORM) : $output;
    }
    /**
     * Puts "Register with …" or, while a sign-in is kept, the note about it above the checkout block and
     * the account creation of the order confirmation; hooked into their `render_block_…` filters
     * (ANF-WP-502 (b)).
     *
     * @param mixed $content The block's output.
     *
     * @return mixed The output.
     */
    public static function checkout_block(mixed $content): mixed
    {
        if (!is_string($content) || '' === $content || is_user_logged_in() || self::suspended()) {
            return $content;
        }
        $core = CoreServices::instance();
        return LoginPage::active($core) ? \TuurioId\WordPress\OtherPlugins\WooCommerceForms::checkout_register_markup($core) . $content : $content;
    }
    /**
     * Turns the first registration form the pattern finds into the form of variant F (ANF-WP-511,
     * ANF-WP-502 (d)), the same way as every family ({@see FormMarkup::transform()}).
     *
     * With the own password sign-in off the form's own button goes, since the server refuses that way
     * ({@see \TuurioId\WordPress\OtherPlugins\WooCommerceGuard::woocommerce_registration_errors()}).
     *
     * @param CoreServices $core    The core's services.
     * @param string       $html    The output with the form.
     * @param string       $pattern The pattern of the form.
     *
     * @return string The output.
     */
    public static function form(CoreServices $core, string $html, string $pattern): string
    {
        $begun = self::begun();
        return (string) preg_replace_callback($pattern, static fn(array $found): string => FormMarkup::transform($core, $found[0], $begun, \TuurioId\WordPress\OtherPlugins\Families::WOOCOMMERCE_ENTRY, 'email', self::OWN_BUTTONS, 'woocommerce-button button wp-element-button'), $html, 1);
    }
    /**
     * Returns the note about the kept sign-in above the checkout and the order confirmation.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string|null The note while a sign-in is kept, otherwise null.
     */
    public static function begun_note(CoreServices $core): ?string
    {
        $begun = self::begun();
        return null === $begun ? null : FormMarkup::begun_note($core, $begun, 'woocommerce-info tuurio-id-registration-begun');
    }
    /**
     * Adds the refusal of an address that is not the one of the kept sign-in.
     *
     * @param mixed $errors The errors so far.
     * @param mixed $email  The address sent.
     *
     * @return mixed The errors.
     */
    private static function address(mixed $errors, mixed $email): mixed
    {
        $begun = self::begun();
        if (null === $begun || !$errors instanceof \WP_Error || is_string($email) && $begun->isAddress($email)) {
            return $errors;
        }
        $errors->add('tuurio_id_registration_address', FormMarkup::address_refusal(CoreServices::instance(), $begun));
        return $errors;
    }
    /**
     * Tells whether an administrator suspended the sign-in service in the forms of this family
     * (ANF-WP-217 (1a)): they then stay as WooCommerce and Dokan write them, and no sign-in is kept
     * for them.
     *
     * @return bool True while it is suspended ({@see Decisions::suspended()}).
     */
    public static function suspended(): bool
    {
        return \TuurioId\WordPress\OtherPlugins\Decisions::suspended(\TuurioId\WordPress\OtherPlugins\Families::FOLDERS['woocommerce']);
    }
    /**
     * Tells whether WooCommerce is active.
     *
     * @return bool True while WooCommerce is loaded.
     */
    private static function woocommerce_active(): bool
    {
        return class_exists(\WooCommerce::class, \false);
    }
}

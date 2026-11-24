<?php

/**
 * The profile of a linked account: the box of the core and the e-mail address only for reading, in
 * WordPress's profile and on WooCommerce's account pages.
 *
 * Use cases UC-16 (steps 2 and 4, F2) and UC-22 (step 5). Requirements ANF-WP-108 (in the own profile
 * and in an administrator's edit the address of a linked account is read-only, with the sentence that
 * it is managed at the sign-in service and the link to the account page; a submitted change is refused
 * with a notice), ANF-WP-503 (WooCommerce's "Account details": the address read-only, no password
 * fields, a submitted change of address or password refused), ANF-KERN-611 and ANF-WP-508 (the box in
 * WordPress's profile and, with WooCommerce, on "Account details" and the dashboard of "My account"),
 * ANF-WP-413 and ANF-KERN-614 (markup and classes of WordPress and WooCommerce, no stylesheet of its
 * own) and ANF-KERN-433 (every value escaped for its place).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\ProfileBoxView;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
/**
 * Asks the core whether an account is linked and what its box says, and shows it with the host's
 * markup.
 *
 * Whether the address is read-only has one definition, the core's `ProfileBox::emailIsReadOnly()`, read fresh
 * for every page and every submission. WordPress and
 * WooCommerce have no filter for their address field. WooCommerce's "Account details" are changed where
 * WordPress hands over what the shortcode of "My account" wrote ({@see self::account_details()});
 * WordPress's own profile has no such place, so its field is made read-only in the browser by a script
 * ({@see FixedAddress}, {@see self::profile_box()}). If a theme or a later version writes the field
 * differently and the field is not found, WooCommerce writes "Account details" outside its shortcode,
 * or the browser runs no script, the page stays as it is and the refusal of every submitted change
 * still protects the address. A read-only field is still sent, so the forms keep their required
 * address.
 *
 * Names of WooCommerce, checked in WooCommerce 11.2.1: the template `myaccount/form-edit-account.php`
 * (templates/myaccount/form-edit-account.php, template version 11.0.0: field `account_email`, the
 * fieldset with `password_current`, `password_1` and `password_2`, the action
 * `woocommerce_before_edit_account_form` at line 25), the shortcode `woocommerce_my_account`
 * (includes/class-wc-shortcodes.php), whose output WordPress hands to `do_shortcode_tag`
 * (wp-includes/shortcodes.php:447),
 * `woocommerce_account_dashboard` (templates/myaccount/dashboard.php:65) and
 * `woocommerce_save_account_details_errors` with the submitted values `user_email` and `user_pass`
 * (includes/class-wc-form-handler.php:437, :458 and :463). WordPress 7.1.4: the field `email` and the
 * paragraph `email-description` in wp-admin/user-edit.php:570 to :579, between the actions
 * `personal_options` (:433) and `show_user_profile` / `edit_user_profile` (:909, :920).
 */
final class ProfileFields
{
    /**
     * The template of WooCommerce's "Account details".
     */
    public const ACCOUNT_TEMPLATE = 'myaccount/form-edit-account.php';
    /**
     * The shortcode of WooCommerce that writes "My account" with its "Account details".
     */
    public const ACCOUNT_SHORTCODE = 'woocommerce_my_account';
    /**
     * Identifier of the sentence below the read-only field.
     */
    public const NOTE_ID = 'tuurio-id-email-note';
    /**
     * The only element the note on the address holds besides escaped text, for `wp_kses()`: the link
     * to the account page at the sign-in service (ANF-KERN-433).
     *
     * @var array<string, array<string, bool>>
     */
    public const NOTE_HTML = array('a' => array('href' => \true));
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
        add_action('show_user_profile', array(self::class, 'profile_box'));
        add_action('edit_user_profile', array(self::class, 'profile_box'));
        add_action('personal_options_update', array(self::class, 'keep_profile_email'), 1);
        add_action('user_profile_update_errors', array(self::class, 'refuse_profile_email'), \PHP_INT_MAX, 3);
        add_filter('do_shortcode_tag', array(self::class, 'account_details'), \PHP_INT_MAX, 2);
        add_action('woocommerce_before_edit_account_form', array(self::class, 'woocommerce_box'));
        add_action('woocommerce_account_dashboard', array(self::class, 'woocommerce_box'));
        add_action('woocommerce_save_account_details_errors', array(self::class, 'refuse_account_details'), \PHP_INT_MAX, 2);
    }
    /**
     * Shows the box of the core in WordPress's profile of a linked account (ANF-KERN-611), with the
     * markup of WordPress's profile sections, and the marker with which the address field above becomes
     * read-only in the browser (ANF-WP-108, {@see FixedAddress}).
     *
     * The marker is the note about the address, hidden until the script moves it below the field; the
     * box itself shows the same note, so nothing is missing without JavaScript. WordPress's own
     * description of the field, which says a change is confirmed by e-mail, no longer holds and is
     * hidden by the script.
     *
     * @param mixed $user The account of the profile.
     */
    public static function profile_box(mixed $user = null): void
    {
        $box = $user instanceof \WP_User ? self::box($user) : null;
        if (null === $box) {
            return;
        }
        $name = self::service_name($box);
        echo '<h2>' . esc_html(\TuurioId\WordPress\Wording::product()) . '</h2><table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html__('Connection', 'tuurio-id-passkey-login-sso-2fa') . '</th><td>';
        self::print_box_body($box, $name);
        echo '</td></tr></tbody></table>';
        echo '<p class="description" id="' . esc_attr(self::NOTE_ID) . '" hidden ' . esc_attr(\TuurioId\WordPress\FixedAddress::FIELD_ATTRIBUTE) . '="email" ' . esc_attr(\TuurioId\WordPress\FixedAddress::HIDES_ATTRIBUTE) . '="email-description">' . wp_kses(self::note($box), self::NOTE_HTML) . '</p>';
        \TuurioId\WordPress\FixedAddress::enqueue();
    }
    /**
     * Shows the box of the core on WooCommerce's "Account details" and dashboard (ANF-WP-508), with
     * the markup of WooCommerce's notices.
     */
    public static function woocommerce_box(): void
    {
        $user = wp_get_current_user();
        $box = $user->exists() ? self::box($user) : null;
        if (null === $box) {
            return;
        }
        echo '<div class="woocommerce-info" role="status">';
        self::print_box_body($box, self::service_name($box));
        echo '</div>';
    }
    /**
     * Keeps WordPress from sending the confirmation of a new address in the own profile of a linked
     * account (ANF-WP-108).
     *
     * WordPress sends that confirmation before it checks the form, and a confirmed address is taken
     * over without the form; for a linked account the change is refused in
     * {@see self::refuse_profile_email()} instead.
     *
     * @param mixed $user_id The account of the profile.
     */
    public static function keep_profile_email(mixed $user_id = 0): void
    {
        $user = is_numeric($user_id) ? get_userdata((int) $user_id) : \false;
        if ($user instanceof \WP_User && self::is_linked($user)) {
            remove_action('personal_options_update', 'send_confirmation_on_profile_email');
        }
    }
    /**
     * Refuses a change of the address of a linked account sent with WordPress's profile form
     * (ANF-WP-108).
     *
     * @param mixed $errors The errors of the form.
     * @param mixed $update True for a change of an existing account.
     * @param mixed $user   The submitted values.
     */
    public static function refuse_profile_email(mixed $errors = null, mixed $update = \false, mixed $user = null): void
    {
        if (!$errors instanceof \WP_Error || \true !== $update || !is_object($user) || !isset($user->ID, $user->user_email) || !is_numeric($user->ID) || !is_string($user->user_email)) {
            return;
        }
        $stored = get_userdata((int) $user->ID);
        if ($stored instanceof \WP_User && self::is_changed($stored->user_email, $user->user_email) && self::is_linked($stored)) {
            $errors->add('email', self::refused_text(), array('form-field' => 'email'));
        }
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
        if (!$user->exists() || !self::is_linked($user)) {
            return $output;
        }
        $box = self::box($user);
        if (null === $box) {
            return $output;
        }
        $fixed = self::read_only_email($output, 'account_email', self::note($box));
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
        if (!$stored instanceof \WP_User || !self::is_linked($stored)) {
            return;
        }
        if (isset($user->user_email) && is_string($user->user_email) && self::is_changed($stored->user_email, $user->user_email)) {
            $errors->add('tuurio_id_email_refused', self::refused_text());
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the nonce before it fired the action; only whether a field was sent is read.
        if (isset($user->user_pass) || !empty($_POST['password_1']) || !empty($_POST['password_current'])) {
            $errors->add('tuurio_id_password_refused', esc_html__('This account signs in through the sign-in service and has no password on this website.', 'tuurio-id-passkey-login-sso-2fa'));
        }
    }
    /**
     * Makes an address field read-only and adds the note below it.
     *
     * @param string $html        The markup that holds the field.
     * @param string $name        The field's name.
     * @param string $note        The note, escaped HTML.
     *
     * @return string The markup; unchanged if the field is not found.
     */
    public static function read_only_email(string $html, string $name, string $note): string
    {
        $pattern = '/<input\b[^>]*\bname=(["\'])' . preg_quote($name, '/') . '\1[^>]*>/i';
        if (1 !== preg_match($pattern, $html, $match, \PREG_OFFSET_CAPTURE)) {
            return $html;
        }
        $input = (string) preg_replace('/\s(?:readonly|aria-describedby)(?:=(["\'])[^"\']*\1)?/i', '', $match[0][0]);
        $input = (string) preg_replace('/\s*\/?>$/', ' readonly aria-readonly="true" aria-describedby="' . self::NOTE_ID . '" />', $input);
        $after = '<span id="' . self::NOTE_ID . '"><em>' . $note . '</em></span>';
        return substr($html, 0, $match[0][1]) . $input . $after . substr($html, $match[0][1] + strlen($match[0][0]));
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
    /**
     * Writes the body of the box: connection, address only for reading with its note, link to the
     * account page and what deleting means (ANF-KERN-611).
     *
     * Every value is escaped at the point of output (ANF-KERN-433); the note, which the address field
     * shares, passes `wp_kses()` with {@see self::NOTE_HTML}.
     *
     * @param ProfileBoxView $box  The box.
     * @param string         $name The service's name.
     */
    private static function print_box_body(ProfileBoxView $box, string $name): void
    {
        echo '<p>' . esc_html(\TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxConnected, array($name))) . '</p>';
        if (null !== $box->email) {
            echo '<p><strong>' . esc_html($box->email) . '</strong></p>';
        }
        echo '<p>' . wp_kses(self::note($box), self::NOTE_HTML) . '</p>';
        echo '<p>' . esc_html(\TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxDeletion, array($name))) . '</p>';
    }
    /**
     * Builds the note that the address is managed at the sign-in service, with the link to the
     * account page.
     *
     * @param ProfileBoxView $box The box.
     *
     * @return string Escaped HTML.
     */
    private static function note(ProfileBoxView $box): string
    {
        $name = self::service_name($box);
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Property of the core's view.
        return esc_html(\TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxEmailNote, array($name))) . ' <a href="' . esc_url($box->accountPage) . '">' . esc_html(\TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxAccountPage, array($name))) . '</a>';
    }
    /**
     * Returns the service's name of a box.
     *
     * @param ProfileBoxView $box The box.
     *
     * @return string The name, or the neutral name without a branding.
     */
    private static function service_name(ProfileBoxView $box): string
    {
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Property of the core's view.
        return $box->serviceName ?? \TuurioId\WordPress\Texts::text(UserMessage::ServiceNeutral);
    }
    /**
     * Returns the core's box for an account.
     *
     * @param \WP_User $user The account.
     *
     * @return ProfileBoxView|null The box; null for an account without a link or if the core cannot
     *                             answer.
     */
    private static function box(\WP_User $user): ?ProfileBoxView
    {
        try {
            return \TuurioId\WordPress\CoreServices::instance()->profile_box->forAccount(self::account($user));
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * Tells whether the address of an account is read-only.
     *
     * @param \WP_User $user The account.
     *
     * @return bool The core's answer; true if it cannot be had, so a change is refused rather than
     *              taken over.
     */
    private static function is_linked(\WP_User $user): bool
    {
        try {
            return \TuurioId\WordPress\CoreServices::instance()->profile_box->emailIsReadOnly(self::account($user));
        } catch (\Throwable) {
            return \true;
        }
    }
    /**
     * Tells whether a submitted address differs from the stored one, apart from letter case.
     *
     * @param string $stored    The stored address.
     * @param string $submitted The submitted address.
     *
     * @return bool True if it differs.
     */
    private static function is_changed(string $stored, string $submitted): bool
    {
        return strtolower(trim($stored)) !== strtolower(trim($submitted));
    }
    /**
     * Returns the refusal of a changed address.
     *
     * @return string The text, escaped for HTML.
     */
    private static function refused_text(): string
    {
        return esc_html__('The e-mail address of this account is managed at the sign-in service and cannot be changed here.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the core's reference of an account of WordPress.
     *
     * @param \WP_User $user The account.
     *
     * @return AccountRef The reference.
     */
    private static function account(\WP_User $user): AccountRef
    {
        return new AccountRef((string) $user->ID, \TuurioId\WordPress\Plugin::ACCOUNT_POOL);
    }
}

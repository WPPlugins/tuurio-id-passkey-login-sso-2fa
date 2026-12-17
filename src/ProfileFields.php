<?php

/**
 * The profile of a linked account: the box of the core and the e-mail address only for reading, in
 * WordPress's profile and, through the building block of other plugins, on their account pages.
 *
 * Use cases UC-16 (steps 2 and 4, F2) and UC-22 (step 5). Requirements ANF-WP-108 (in the own profile
 * and in an administrator's edit the address of a linked account is read-only, with the sentence that
 * it is managed at the sign-in service and the link to the account page; a submitted change is refused
 * with a notice), ANF-WP-503 (the account pages of other plugins, {@see OtherPlugins\Additions::profile()}),
 * ANF-KERN-611 and ANF-WP-508 (the box in WordPress's profile and on the account pages of other
 * plugins), ANF-WP-413 and ANF-KERN-614 (markup and classes of WordPress and of the other plugin, no
 * stylesheet of its own) and ANF-KERN-433 (every value escaped for its place).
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
use TuurioId\WordPress\Admin\ExternalLink;
/**
 * Asks the core whether an account is linked and what its box says, and shows it with the host's
 * markup.
 *
 * Whether the address is read-only has one definition, the core's `ProfileBox::emailIsReadOnly()`, read fresh
 * for every page and every submission. WordPress has no filter for its address field, so its field
 * is made read-only in the browser by a script ({@see FixedAddress}, {@see self::profile_box()}); the
 * account pages of other plugins are changed in the building block of other plugins. If the field is
 * not found or the browser runs no script, the page stays as it is and the refusal of every
 * submitted change still protects the address. A read-only field is still sent, so the forms keep their required
 * address.
 *
 * WordPress 7.1.4: the field `email` and the
 * paragraph `email-description` in wp-admin/user-edit.php:570 to :579, between the actions
 * `personal_options` (:433) and `show_user_profile` / `edit_user_profile` (:909, :920).
 */
final class ProfileFields
{
    /**
     * Identifier of the sentence below the read-only field.
     */
    public const NOTE_ID = 'tuurio-id-email-note';
    /**
     * What the note on the address holds besides escaped text, for `wp_kses()`: the link to the account
     * page at the sign-in service, which opens a new tab (ANF-KERN-433, ANF-KERN-612).
     *
     * @var array<string, array<string, bool>>
     */
    public const NOTE_HTML = ExternalLink::ALLOWED_HTML;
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
        \TuurioId\WordPress\OtherPlugins\Additions::profile();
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
        // The same section appears on the user's own profile and in the editor (ANF-KERN-610).
        $name = self::service_name($box);
        if (null === self::display_name($box)) {
            $heading = __('Linked account', 'tuurio-id-passkey-login-sso-2fa');
        } else {
            /* translators: %s: Name of the login service as shown to visitors. */
            $heading = sprintf(__('Account at “%s”', 'tuurio-id-passkey-login-sso-2fa'), $name);
        }
        echo '<h2>' . esc_html($heading) . '</h2><table class="form-table" role="presentation"><tbody>';
        echo '<tr><th scope="row">' . esc_html__('Connection', 'tuurio-id-passkey-login-sso-2fa') . '</th><td>';
        self::print_box_body($box, $name);
        echo '</td></tr></tbody></table>';
        echo '<p class="description" id="' . esc_attr(self::NOTE_ID) . '" hidden ' . esc_attr(\TuurioId\WordPress\FixedAddress::FIELD_ATTRIBUTE) . '="email" ' . esc_attr(\TuurioId\WordPress\FixedAddress::HIDES_ATTRIBUTE) . '="email-description">' . wp_kses(self::note($box), self::NOTE_HTML) . '</p>';
        \TuurioId\WordPress\FixedAddress::enqueue();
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
     * Writes the body of the box: connection, address only for reading with its note, link to the
     * account page and what deleting means (ANF-KERN-611).
     *
     * Every value is escaped at the point of output (ANF-KERN-433); the note, which the address field
     * shares, passes `wp_kses()` with {@see self::NOTE_HTML}.
     *
     * @param ProfileBoxView $box  The box.
     * @param string         $name The service's name.
     */
    public static function print_box_body(ProfileBoxView $box, string $name): void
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
     * The link leads out of a form with entries, so it opens a new tab and comes from the one place for
     * such links (ANF-KERN-612). At a website that is not connected the core names no account page, and
     * the note stands without the link (ANF-KERN-748).
     *
     * @param ProfileBoxView $box The box.
     *
     * @return string Escaped HTML.
     */
    public static function note(ProfileBoxView $box): string
    {
        $name = self::service_name($box);
        $note = esc_html(\TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxEmailNote, array($name)));
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Property of the core's view.
        $page = $box->accountPage;
        return null === $page ? $note : $note . ' ' . ExternalLink::markup($page, \TuurioId\WordPress\Texts::format(UserMessage::ProfileBoxAccountPage, array($name)));
    }
    /**
     * Returns the service's name of a box.
     *
     * @param ProfileBoxView $box The box.
     *
     * @return string The name, or the neutral name without a branding.
     */
    public static function service_name(ProfileBoxView $box): string
    {
        return self::display_name($box) ?? \TuurioId\WordPress\Texts::text(UserMessage::ServiceNeutral);
    }
    /**
     * Returns the visitor's service name before the fallback for running text.
     *
     * @param ProfileBoxView $box The box.
     *
     * @return string|null The display name, or null without branding.
     */
    private static function display_name(ProfileBoxView $box): ?string
    {
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Property of the core's view.
        return $box->serviceName;
    }
    /**
     * Returns the core's box for an account.
     *
     * @param \WP_User $user The account.
     *
     * @return ProfileBoxView|null The box; null for an account without a link or if the core cannot
     *                             answer.
     */
    public static function box(\WP_User $user): ?ProfileBoxView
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
    public static function is_linked(\WP_User $user): bool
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
    public static function is_changed(string $stored, string $submitted): bool
    {
        return strtolower(trim($stored)) !== strtolower(trim($submitted));
    }
    /**
     * Returns the refusal of a changed address.
     *
     * @return string The text, escaped for HTML.
     */
    public static function refused_text(): string
    {
        return esc_html__('The email address of this account is managed by the login service and cannot be changed here.', 'tuurio-id-passkey-login-sso-2fa');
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

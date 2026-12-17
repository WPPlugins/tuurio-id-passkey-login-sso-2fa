<?php

/**
 * The one way a registration form of another plugin becomes the form of variant F.
 *
 * Use case UC-10 steps 1 and 4. Requirements ANF-WP-511 (the button "Continue with …" inside the form;
 * after the return the address of Tuurio fixed, no password, every other field kept) and ANF-WP-502 (d)
 * (with the own password sign-in off the form stays, without password and without its own button).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Registrations;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\RegistrationBegun;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\EntryPointList;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Router;
/**
 * Rewrites one form, for every family the same.
 *
 * Without a kept sign-in the form gets "Continue with …" at its start, which sends it to the plugin without
 * the browser's checks; with the own password sign-in off its own button goes, since the server refuses that
 * way. With a kept sign-in the address field shows the address of Tuurio read-only, a note says with which
 * account the person continues, and the form's own button stays. Every other field stays. The other
 * plugin's note that promises a mail with a password link, which then does not go out, gives way where
 * WordPress translates it ({@see \TuurioId\WordPress\OtherPlugins\ForeignNotes}).
 */
final class FormMarkup
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the form of variant F.
     *
     * @param CoreServices           $core          The core's services.
     * @param string                 $form          The form's markup, from its opening tag to its closing one.
     * @param RegistrationBegun|null $begun         The kept sign-in of the family's entry point, or null.
     * @param string                 $entry         The family's entry point, one of {@see EntryPointList}'s.
     * @param string                 $email_field   The name of the form's address field.
     * @param string[]               $own_buttons   Patterns of the form's own submit buttons.
     * @param string                 $button_class  Classes of the button "Continue with …".
     * @param string[]               $password_parts Patterns of password fields the plugin's template writes
     *                                              itself, removed whenever no password is asked for.
     *
     * @return string The form.
     */
    public static function transform(CoreServices $core, string $form, ?RegistrationBegun $begun, string $entry, string $email_field, array $own_buttons, string $button_class, array $password_parts = array()): string
    {
        $password = $core->paths->passwordSignInIsOn();
        if (null !== $begun || !$password) {
            $form = (string) preg_replace($password_parts, '', $form);
        }
        if (null !== $begun) {
            $tags = new \WP_HTML_Tag_Processor($form);
            while ($tags->next_tag(array('tag_name' => 'input'))) {
                if ($email_field === $tags->get_attribute('name')) {
                    $tags->set_attribute('value', $begun->email);
                    $tags->set_attribute('readonly', \true);
                    break;
                }
            }
            $form = $tags->get_updated_html();
            $start = self::begun_note($core, $begun, 'tuurio-id-registration-begun');
        } else {
            $start = self::button($core, $entry, $button_class);
            if (!$password) {
                $form = (string) preg_replace($own_buttons, '', $form);
            }
        }
        return (string) preg_replace_callback('#^(<form\b[^>]*>)#', static fn(array $found): string => $found[1] . $start, $form, 1);
    }
    /**
     * Returns the note with which account of the sign-in service the person continues.
     *
     * @param CoreServices      $core    The core's services.
     * @param RegistrationBegun $begun   The kept sign-in.
     * @param string            $classes Classes of the paragraph.
     *
     * @return string The markup.
     */
    public static function begun_note(CoreServices $core, RegistrationBegun $begun, string $classes): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The e-mail address. */
        return '<p class="' . esc_attr($classes) . '">' . esc_html(sprintf(__('You\'re logged in with “%1$s” as %2$s. Complete the form to create your account.', 'tuurio-id-passkey-login-sso-2fa'), self::service($core), $begun->email)) . '</p>';
    }
    /**
     * Returns the refusal of an address that is not the one of the kept sign-in.
     *
     * @param CoreServices      $core  The core's services.
     * @param RegistrationBegun $begun The kept sign-in.
     *
     * @return string The text, escaped for HTML.
     */
    public static function address_refusal(CoreServices $core, RegistrationBegun $begun): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The e-mail address. */
        return esc_html(sprintf(__('Enter the same email address you used to log in to “%1$s”: %2$s.', 'tuurio-id-passkey-login-sso-2fa'), self::service($core), $begun->email));
    }
    /**
     * Returns the name of the sign-in service, or the neutral word for it.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The name, not escaped.
     */
    public static function service(CoreServices $core): string
    {
        return Router::service_name($core) ?? Markup::text(UserMessage::ServiceNeutral);
    }
    /**
     * Returns the button "Continue with …" inside a registration form, with the plugin's nonce and the
     * family's entry point.
     *
     * @param CoreServices $core    The core's services.
     * @param string       $entry   The entry point.
     * @param string       $classes Classes of the button.
     *
     * @return string The markup.
     */
    public static function button(CoreServices $core, string $entry, string $classes): string
    {
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        $label = sprintf(__('Continue with “%s”', 'tuurio-id-passkey-login-sso-2fa'), self::service($core));
        return '<p class="form-row tuurio-id-register">' . Markup::nonce(LoginPage::NONCE_ACTION) . EntryPointList::field($entry) . '<button type="submit" class="' . esc_attr($classes) . '" name="' . esc_attr(LoginPage::STEP_FIELD) . '" value="' . esc_attr(LoginPage::STEP_REGISTER) . '" formnovalidate="formnovalidate">' . esc_html($label) . '</button></p>';
    }
    /**
     * Returns the note that the person signs in through the sign-in service and needs no password here.
     *
     * @param CoreServices $core The core's services.
     *
     * @return string The note, not escaped.
     */
    public static function tuurio_note(CoreServices $core): string
    {
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('You log in with “%s”. You don\'t need a password for this website.', 'tuurio-id-passkey-login-sso-2fa'), self::service($core));
    }
}

<?php

/**
 * The help and the contact under the sign-in form of `wp-login.php`.
 *
 * Use cases UC-01 and UC-11. Requirements ANF-KERN-405 and ANF-WP-208 (the help under the sign-in
 * form, for the backend with the link to the handbook), ANF-KERN-120 (the same help for every case of
 * the neutral message), ANF-KERN-501 and ANF-KERN-607 (the contact for people who get stuck). Part of
 * the sign-in page of {@see LoginPage}.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\BackendEntryNotice;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Pages\HandbookPage;
use TuurioId\WordPress\Pages\Markup;
/**
 * Chooses the help and the contact only by the address of the page and the message it shows, never
 * by an entered account.
 */
final class LoginHelp
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the content of the help, without its paragraph.
     *
     * @param CoreServices $core    The core's services.
     * @param bool         $backend True if the page is opened for the backend.
     *
     * @return string The markup, escaped.
     */
    public static function help_text(\TuurioId\WordPress\CoreServices $core, bool $backend): string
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
     * Without such a message the help stays above the form ({@see LoginPage::login_message()}). The contact
     * for people who get stuck follows the message the page shows, from the address or from this
     * request ({@see LoginPage::contact_line()}).
     *
     * @param CoreServices $core   The core's services.
     * @param \WP_Error    $errors The errors and messages of the sign-in page.
     */
    public static function help_after_message(\TuurioId\WordPress\CoreServices $core, \WP_Error $errors): void
    {
        if (null !== Markup::message_from_address() && !in_array('tuurio_id_help', $errors->get_error_codes(), \true)) {
            $errors->add('tuurio_id_help', self::help_text($core, \TuurioId\WordPress\LoginPage::for_backend()), 'message');
        }
        $line = \TuurioId\WordPress\LoginPage::contact_line($core, Markup::message_from_address() ?? \TuurioId\WordPress\LoginPage::$message);
        if (null !== $line && !in_array('tuurio_id_contact', $errors->get_error_codes(), \true)) {
            $errors->add('tuurio_id_contact', $line, 'message');
        }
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
    public static function contact(\TuurioId\WordPress\CoreServices $core): ?string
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
    public static function is_success(UserMessage $message): bool
    {
        return in_array($message, array(UserMessage::SignOutConfirmed, UserMessage::SignedOutOfWebsite, UserMessage::LinkConfirmed), \true);
    }
}

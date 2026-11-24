<?php

/**
 * The pages after signing out: the question about Tuurio, the form to Tuurio and the end.
 *
 * Use case UC-13, steps 2 to 5. Requirements ANF-KERN-205 (the question's texts in their order, the
 * note at "Yes" before the form is sent, the sign-out at Tuurio as a form with `POST` that sends
 * itself once, so the ID token never appears in an address), ANF-KERN-432 (the core's page headers),
 * ANF-KERN-610 (the service's name from the branding), ANF-KERN-614 and ANF-WP-410 (2) (the script
 * only through `wp_enqueue_script`).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\Oidc\Api\EndSessionForm;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Session\Api\SignOutQuestion;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Plugin;
use TuurioId\WordPress\Site;
/**
 * Builds the three pages of the sign-out.
 */
final class SignOutPage
{
    /**
     * The plugin's page that asks the question (ANF-WP-201).
     */
    public const PAGE = 'sign-out';
    /**
     * Identifier of the form to Tuurio, which the script sends.
     */
    public const FORM_ID = 'tuurio-id-end-session';
    /**
     * Handle of the script that sends the form to Tuurio once.
     */
    public const SCRIPT = 'tuurio-id-sign-out';
    /**
     * Action of the nonce on the question's form.
     */
    public const NONCE_ACTION = 'tuurio_id_sign_out';
    /**
     * Prevents instances; the class offers static builders only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the script that sends the form to Tuurio; hooked into `wp_enqueue_scripts` and
     * called before a page enqueues it.
     */
    public static function register_script(): void
    {
        if (wp_script_is(self::SCRIPT, 'registered')) {
            return;
        }
        $source = plugins_url('assets/sign-out.js', dirname(__DIR__, 2) . '/' . Plugin::TEXT_DOMAIN . '.php');
        if ('' !== $source) {
            wp_register_script(self::SCRIPT, $source, array(), Plugin::VERSION, array('in_footer' => \true));
        }
    }
    /**
     * Builds the question whether to sign out of Tuurio as well.
     *
     * The texts follow {@see SignOutQuestion::ASK_TEXTS}: the question, the sentence about the
     * consequence, the "Yes" button directly followed by the note that the sign-out is confirmed only
     * on the return, and the "No" button.
     *
     * @param string      $form_token The protection value of the question's form.
     * @param string|null $service    The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function question(string $form_token, ?string $service): \TuurioId\WordPress\Pages\PageView
    {
        $texts = array();
        foreach (SignOutQuestion::ASK_TEXTS as $message) {
            $texts[$message->name] = \TuurioId\WordPress\Pages\Markup::text($message, $service);
        }
        // The page first says what is done, then asks one question; signing out at the service too is
        // the main button, staying signed in the quieter one of block themes, and the note on the
        // confirmation stands right at the main button (ANF-KERN-205, ANF-KERN-614).
        $body = '<h2>' . esc_html($texts[UserMessage::SignOutQuestion->name]) . '</h2>' . \TuurioId\WordPress\Pages\Markup::sentences($texts[UserMessage::SignOutConsequence->name]) . \TuurioId\WordPress\Pages\Markup::form(Site::address(self::PAGE)) . \TuurioId\WordPress\Pages\Markup::form_token($form_token) . \TuurioId\WordPress\Pages\Markup::nonce(self::NONCE_ACTION) . '<div class="wp-block-buttons">' . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(SignOut::CHOICE_FIELD, SignOut::CHOICE_YES, $texts[UserMessage::SignOutYes->name], \true, \true)) . '</div>' . \TuurioId\WordPress\Pages\Markup::paragraph($texts[UserMessage::SignOutConfirmationNote->name]) . '<div class="wp-block-buttons">' . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(SignOut::CHOICE_FIELD, SignOut::CHOICE_NO, $texts[UserMessage::SignOutNo->name], \true, \true), \true) . '</div>' . '</form>';
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutHeading), $body, PageHeaders::forCorePage());
    }
    /**
     * Builds the page with the form to Tuurio, which a script sends once.
     *
     * The form carries the fields of the core as hidden fields and is sent with `POST`; without
     * scripts the person sends it with its button.
     *
     * @param EndSessionForm        $form    The form of the core.
     * @param string|null           $service The name of the sign-in service, or null.
     * @param array<string, string> $headers The headers of the answer.
     * @param string[]              $cookies The `Set-Cookie` values: the binding of the return proof.
     *
     * @return PageView The page.
     */
    public static function to_tuurio(EndSessionForm $form, ?string $service, array $headers, array $cookies = array()): \TuurioId\WordPress\Pages\PageView
    {
        $fields = '';
        foreach ($form->fields as $name => $value) {
            $fields .= \TuurioId\WordPress\Pages\Markup::hidden($name, $value);
        }
        $body = '<form method="' . esc_attr(strtolower(EndSessionForm::METHOD)) . '" action="' . esc_url($form->action) . '" id="' . esc_attr(self::FORM_ID) . '">' . $fields . '<p><button type="submit" class="wp-element-button button">' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutFallbackButton, $service)) . '</button></p>' . '</form>';
        self::register_script();
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutButton), $body, $headers, $cookies, 200, array(self::SCRIPT));
    }
    /**
     * Builds the page that ends the sign-out with a message and the way home.
     *
     * It confirms the sign-out at the service after the checked return, and the choice to stay signed
     * in to the service after "No" (UC-13 steps 4a and 6).
     *
     * @param UserMessage|null $message The message, or null for none.
     * @param string|null      $service The name of the sign-in service, or null.
     * @param string           $tenant  The tenant domain, for a message that names it; empty if none.
     *
     * @return PageView The page.
     */
    public static function signed_out(?UserMessage $message, ?string $service, string $tenant = ''): \TuurioId\WordPress\Pages\PageView
    {
        // A confirmation is a status; a sign-out that is not confirmed or expired is an alert.
        $confirmed = in_array($message, array(UserMessage::SignOutConfirmed, UserMessage::SignOutStayedSignedIn), \true);
        $body = (null === $message ? '' : \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text($message, $service, $tenant), !$confirmed)) . \TuurioId\WordPress\Pages\Markup::button_link(home_url('/'), \TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutHome));
        // The page is titled with its result, not with the action.
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutHeading), $body, PageHeaders::forCorePage());
    }
}

<?php

/**
 * Small pieces of markup the plugin's pages in the frontend share.
 *
 * Use cases UC-11, UC-12, UC-13 and UC-24. Requirements ANF-KERN-614 and ANF-WP-413 (markup and
 * classes of WordPress and its theme, no stylesheet of the plugin), ANF-KERN-433 (every value from
 * outside escaped for its place), ANF-KERN-610 and ANF-KERN-613 (texts of the core with their
 * placeholders filled alike everywhere) and ANF-WP-402 (every form carries a nonce of WordPress).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Response;
use TuurioId\WordPress\Site;
use TuurioId\WordPress\Texts;
/**
 * Builds texts, notices, buttons and form fields as escaped HTML strings.
 *
 * Every method returns markup that is safe to print: texts are escaped with `esc_html()`, attribute
 * values with `esc_attr()` and addresses with `esc_url()`. Buttons carry the classes that block themes
 * (`wp-element-button`) and classic themes (`button`) style; notices are plain paragraphs with a role,
 * so their look comes from the theme.
 */
final class Markup
{
    /**
     * Name of the field with the nonce of WordPress on every form of the plugin in the frontend.
     */
    public const NONCE_FIELD = 'tuurio-id-nonce';
    /**
     * Every element and attribute the plugin's own markup in the frontend uses, for `wp_kses()`.
     *
     * The builders of this class and of the pages escape every value where they put it together; the
     * markup is passed through `wp_kses()` with this list once more where it is printed, so that the
     * point of output itself escapes (ANF-KERN-433, ANF-WP-410 (1)). The list is exact: it holds only
     * what the builders write, no element for scripts or styles (ANF-WP-410 (2)) and no event attribute, so
     * the markup passes unchanged (only `&#038;`, the ampersand esc_url() writes, comes out as the
     * equal `&amp;`) and anything else would be removed. Addresses in `href` and `action`
     * are checked against WordPress's allowed protocols as well.
     *
     * @var array<string, array<string, bool>>
     */
    public const ALLOWED_HTML = array('a' => array('href' => \true, 'target' => \true, 'rel' => \true, 'class' => \true), 'article' => array('class' => \true), 'br' => array(), 'button' => array('type' => \true, 'class' => \true, 'name' => \true, 'value' => \true, 'formnovalidate' => \true, 'formtarget' => \true), 'code' => array(), 'dd' => array(), 'div' => array('class' => \true, 'role' => \true), 'dl' => array(), 'dt' => array(), 'em' => array(), 'form' => array('method' => \true, 'action' => \true, 'id' => \true, 'class' => \true, 'name' => \true, 'target' => \true), 'h1' => array('class' => \true), 'h2' => array(), 'hr' => array(), 'header' => array('class' => \true), 'input' => array('type' => \true, 'name' => \true, 'value' => \true, 'id' => \true, 'class' => \true, 'size' => \true, 'autocapitalize' => \true, 'autocomplete' => \true, 'required' => \true, 'spellcheck' => \true, 'aria-required' => \true), 'label' => array('for' => \true), 'li' => array(), 'main' => array('id' => \true, 'class' => \true), 'ol' => array(), 'p' => array('class' => \true, 'role' => \true, 'id' => \true), 'pre' => array(), 'section' => array('class' => \true), 'span' => array('class' => \true, 'id' => \true, 'aria-hidden' => \true), 'strong' => array(), 'ul' => array('class' => \true, 'role' => \true));
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the core with its placeholders filled, not yet escaped.
     *
     * The fixed names of product and provider come from the core, the name of the sign-in service
     * from the tenant's branding or, without one, the neutral wording (ANF-KERN-610); the address of
     * the website is the stored home address. Other placeholders take the given values in order.
     *
     * @param UserMessage $message The text.
     * @param string|null $service The name of the sign-in service, or null for the neutral wording.
     * @param string      ...$values Values of further placeholders, in their order.
     *
     * @return string The text.
     */
    public static function text(UserMessage $message, ?string $service = null, string ...$values): string
    {
        $placeholders = $message->placeholders();
        if (array() === $placeholders) {
            return Texts::text($message);
        }
        $filled = array();
        foreach ($placeholders as $placeholder) {
            $fixed = $placeholder->fixedValue();
            if (null !== $fixed) {
                $filled[] = $fixed;
            } elseif (MessagePlaceholder::ServiceName === $placeholder) {
                $filled[] = $service ?? Texts::text(UserMessage::ServiceNeutral);
            } elseif (MessagePlaceholder::WebsiteAddress === $placeholder) {
                $filled[] = Site::base_url();
            } else {
                $filled[] = (string) array_shift($values);
            }
        }
        return Texts::format($message, $filled);
    }
    /**
     * Returns a paragraph with an escaped text.
     *
     * @param string $text The text.
     *
     * @return string The markup.
     */
    public static function paragraph(string $text): string
    {
        return '<p>' . esc_html($text) . '</p>';
    }
    /**
     * Returns a notice: a paragraph that assistive technology announces.
     *
     * @param string $text  The text.
     * @param bool   $error True for an error (`role="alert"`), false for information.
     *
     * @return string The markup.
     */
    public static function notice(string $text, bool $error = \false): string
    {
        return '<p class="tuurio-id-notice" role="' . ($error ? 'alert' : 'status') . '">' . esc_html($text) . '</p>';
    }
    /**
     * Returns a hidden field.
     *
     * @param string $name  The field's name.
     * @param string $value The value.
     *
     * @return string The markup.
     */
    public static function hidden(string $name, string $value): string
    {
        return '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" />';
    }
    /**
     * Returns the hidden field with the core's protection value of a form.
     *
     * @param string $value The protection value.
     *
     * @return string The markup.
     */
    public static function form_token(string $value): string
    {
        return self::hidden(FormTokens::FIELD, $value);
    }
    /**
     * Returns the hidden field with a nonce of WordPress for an action.
     *
     * The nonce is made as {@see self::as_visitor()} says, so it does not depend on the login cookie of
     * a session that no longer counts, nor on a login cookie this answer deletes.
     *
     * @param string $action The action the nonce is for.
     *
     * @return string The markup.
     */
    public static function nonce(string $action): string
    {
        return self::hidden(self::NONCE_FIELD, self::as_visitor(static fn(): string => wp_create_nonce($action), \true));
    }
    /**
     * Returns a submit button.
     *
     * @param string $name     The field's name.
     * @param string $value    The value sent with it.
     * @param string $label    The visible label.
     * @param bool   $validate False to send the form without the browser's checks of the fields.
     * @param bool   $block    True for a button inside `wp-block-button`, so that block themes give it
     *                         their button styles, for example the outline of a secondary choice.
     *
     * @return string The markup.
     */
    public static function button(string $name, string $value, string $label, bool $validate = \true, bool $block = \false): string
    {
        return '<button type="submit" class="' . ($block ? 'wp-block-button__link ' : '') . 'wp-element-button button" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . ($validate ? '' : ' formnovalidate="formnovalidate"') . '>' . esc_html($label) . '</button>';
    }
    /**
     * Returns a button inside WordPress's button block, rendered by WordPress as that block.
     *
     * The pages need a main and a secondary choice that look different (UC-13 step 3, UC-11 step 5). A
     * theme styles the secondary style `is-style-outline` of the button block through its own
     * definition of that style, which WordPress writes only for a button block it renders, together with
     * the block's stylesheet; the bare markup of the block gets neither, and both buttons look the same.
     * So the markup goes through `render_block()` as a button block: the theme's styles and classes,
     * no stylesheet of the plugin (ANF-KERN-614, ANF-WP-413). Without the block functions the markup is
     * returned as it is.
     *
     * @param string $button    The button's markup, for example from {@see self::button()} with `$block`.
     * @param bool   $secondary True for the secondary choice, in the style `is-style-outline`.
     *
     * @return string The markup of the block, which `wp_kses()` with {@see self::ALLOWED_HTML} keeps.
     */
    public static function block_button(string $button, bool $secondary = \false): string
    {
        $html = '<div class="wp-block-button' . ($secondary ? ' is-style-outline' : '') . '">' . $button . '</div>';
        if (!function_exists('render_block')) {
            return $html;
        }
        return render_block(array('blockName' => 'core/button', 'attrs' => $secondary ? array('className' => 'is-style-outline') : array(), 'innerBlocks' => array(), 'innerHTML' => $html, 'innerContent' => array($html)));
    }
    /**
     * Returns a link.
     *
     * @param string $url   The address.
     * @param string $label The visible text.
     *
     * @return string The markup.
     */
    public static function link(string $url, string $label): string
    {
        return '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
    }
    /**
     * Returns a link that looks like the main button of a block theme, in the theme's own classes
     * (ANF-KERN-614): the way back after a finished step.
     *
     * @param string $url   The address.
     * @param string $label The visible text.
     *
     * @return string The markup.
     */
    public static function button_link(string $url, string $label): string
    {
        return '<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($url) . '">' . esc_html($label) . '</a></div></div>';
    }
    /**
     * Returns a text of sentences as short paragraphs, one per sentence.
     *
     * Only a full stop followed by a space and a capital letter ends a sentence, so that the
     * abbreviations of the texts stay whole.
     *
     * @param string $text The text.
     *
     * @return string The markup.
     */
    public static function sentences(string $text): string
    {
        $markup = '';
        $sentences = preg_split('/(?<=\.)\s+(?=\p{Lu})/u', $text);
        foreach (\false === $sentences ? array($text) : $sentences as $sentence) {
            $markup .= self::paragraph($sentence);
        }
        return $markup;
    }
    /**
     * Returns the opening tag of a form sent with `POST`.
     *
     * @param string $action The address the form goes to.
     * @param string $id     The form's identifier, or an empty string.
     *
     * @return string The markup.
     */
    public static function form(string $action, string $id = ''): string
    {
        return '<form method="post" action="' . esc_url($action) . '"' . ('' === $id ? '' : ' id="' . esc_attr($id) . '"') . '>';
    }
    /**
     * Tells whether the current request carries a valid nonce of WordPress for an action.
     *
     * @param string $action The action.
     *
     * @return bool True if the field {@see self::NONCE_FIELD} holds a valid nonce.
     */
    public static function nonce_valid(string $action): bool
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- This is the nonce itself; wp_verify_nonce() checks it below, inside self::as_visitor().
        $nonce = isset($_POST[self::NONCE_FIELD]) && is_string($_POST[self::NONCE_FIELD]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])) : '';
        return '' !== $nonce && \false !== self::as_visitor(static fn(): int|false => wp_verify_nonce($nonce, $action));
    }
    /**
     * Runs a nonce function of WordPress for a request without a signed-in account as for a visitor
     * without a login cookie (UC-12, ANF-WP-402).
     *
     * WordPress binds a nonce to the account and to the session token it reads from the login cookie,
     * without checking the cookie (`wp_get_session_token()`). A cookie of a session that ended on the
     * server, for example through Tuurio's logout notification, still sends its token although no
     * account is signed in, and `wp-login.php?reauth=1` deletes that cookie on the very page that shows
     * the form. The nonce of the page was then made with the old token and the sent form was checked
     * without it, so the first click failed. While no account is signed in, the token of such a cookie
     * therefore counts for nothing: the nonce is that of a visitor, as WordPress makes it for a browser
     * without the cookie.
     *
     * A nonce made for the next request follows the cookie the browser will hold then. WordPress also
     * deletes the cookie of a session that still counts on `wp-login.php?reauth=1`, for example when the
     * cookie of the administration is missing after a change from HTTP to HTTPS while the login cookie
     * is valid; the account is still signed in on that page, but the form comes back without the
     * cookie. Once a line that deletes the login cookie stands in this answer's headers
     * ({@see Response::deletes_login_cookie()}), the nonce is made as for a visitor, without the account and
     * the cookie, and the form is checked as such. If another plugin keeps WordPress from deleting it,
     * no such line stands there and nothing changes. A check of a nonce never follows such a line: it
     * holds against the state in which the form was made, and a visitor's nonce never counts for a
     * signed-in account.
     *
     * @template T
     *
     * @param callable(): T $nonce            The call of `wp_create_nonce()` or `wp_verify_nonce()`.
     * @param bool          $for_next_request True if the call makes a nonce for a form the browser
     *                                        sends with its next request.
     *
     * @return T What the call returns.
     */
    public static function as_visitor(callable $nonce, bool $for_next_request = \false): mixed
    {
        if (0 !== get_current_user_id()) {
            return $for_next_request && Response::deletes_login_cookie() ? self::without_account($nonce) : $nonce();
        }
        if (!isset($_COOKIE[LOGGED_IN_COOKIE])) {
            return $nonce();
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Kept unchanged and put back as it was; nothing reads it here.
        $cookie = $_COOKIE[LOGGED_IN_COOKIE];
        unset($_COOKIE[LOGGED_IN_COOKIE]);
        try {
            return $nonce();
        } finally {
            $_COOKIE[LOGGED_IN_COOKIE] = $cookie;
        }
    }
    /**
     * Runs a nonce function of WordPress as for a visitor while an account is signed in, and puts the
     * account and the login cookie back afterwards.
     *
     * The current account is replaced for the call only, without `wp_set_current_user()`, whose hook
     * would let other plugins act on a change that never happens.
     *
     * @template T
     *
     * @param callable(): T $nonce The call of `wp_create_nonce()`.
     *
     * @return T What the call returns.
     */
    private static function without_account(callable $nonce): mixed
    {
        global $current_user;
        $account = $current_user;
        $had = isset($_COOKIE[LOGGED_IN_COOKIE]);
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Kept unchanged and put back as it was; nothing reads it here.
        $cookie = $had ? $_COOKIE[LOGGED_IN_COOKIE] : null;
        unset($_COOKIE[LOGGED_IN_COOKIE]);
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Replaced for this call only and put back below.
        $current_user = new \WP_User(0);
        try {
            return $nonce();
        } finally {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The account as it was.
            $current_user = $account;
            if ($had) {
                $_COOKIE[LOGGED_IN_COOKIE] = $cookie;
            }
        }
    }
    /**
     * The messages that say the website session ended (UC-13), the heading of the sign-out among them:
     * an address may carry them only to a browser without a website session.
     */
    public const SIGNED_OUT_MESSAGES = array(UserMessage::SignOutHeading, UserMessage::SignOutConfirmed, UserMessage::SignOutStayedSignedIn, UserMessage::SignedOutOfWebsite, UserMessage::SignOutNotConfirmed, UserMessage::SignOutReturnNotConfirmed, UserMessage::SignOutExpired);
    /**
     * Reads a known message of the core from the address (`tuurio-id-message`).
     *
     * The address only names a message, so it cannot claim a sign-out that did not happen: a message of
     * {@see self::SIGNED_OUT_MESSAGES} counts only while no website session exists, on every page that
     * reads the address.
     *
     * @return UserMessage|null The message, or null if the address carries none, an unknown key, or a
     *                          message of a sign-out while the person is signed in.
     */
    public static function message_from_address(): ?UserMessage
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a fixed message key is read and shown; nothing changes.
        $key = isset($_GET[CoreResponses::MESSAGE_PARAMETER]) && is_string($_GET[CoreResponses::MESSAGE_PARAMETER]) ? sanitize_key(wp_unslash($_GET[CoreResponses::MESSAGE_PARAMETER])) : '';
        $message = '' === $key ? null : UserMessage::tryFrom($key);
        return null !== $message && in_array($message, self::SIGNED_OUT_MESSAGES, \true) && is_user_logged_in() ? null : $message;
    }
}

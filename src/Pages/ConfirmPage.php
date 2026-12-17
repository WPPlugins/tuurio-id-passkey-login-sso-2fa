<?php

/**
 * The confirmation page of the links that connect an account.
 *
 * Use case UC-11 (confirmation link, step 5). Requirements ANF-KERN-107 and ANF-KERN-108 (showing the
 * page changes nothing; in another browser a renewed sign-in first), ANF-KERN-432 (the core's page
 * headers), ANF-KERN-433 (names and addresses escaped), ANF-KERN-614 and ANF-WP-402 (nonce on every
 * form).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\ConfirmationLinks;
use TuurioId\Core\AccountLink\Api\ConfirmationPage;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\Site;
use TuurioId\WordPress\Texts;
/**
 * Builds the confirmation page from what the core decided.
 *
 * A hidden field names which form a submission belongs to, so the router hands it to the right part of
 * the core.
 */
final class ConfirmPage
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * Name of the hidden field that names the form.
     */
    public const FORM_FIELD = 'tuurio-id-confirm-form';
    /**
     * The form of a link that connects an account.
     */
    public const FORM_LINK = 'link';
    /**
     * The form that starts the renewed sign-in for a link opened in another browser.
     */
    public const FORM_LINK_RENEW = 'link-renew';
    /**
     * Action of the nonce on the page's forms.
     */
    public const NONCE_ACTION = 'tuurio_id_confirm';
    /**
     * Prevents instances; the class offers static builders only.
     */
    private function __construct()
    {
    }
    /**
     * Builds the page of a link that connects an account.
     *
     * @param ConfirmationPage $page    What the core decided.
     * @param string|null      $service The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function link(ConfirmationPage $page, ?string $service): \TuurioId\WordPress\Pages\PageView
    {
        $body = \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text($page->message, $service));
        if (ConfirmationPage::RENEWED_SIGN_IN === $page->state) {
            $body .= self::open(self::FORM_LINK_RENEW) . '<p>' . \TuurioId\WordPress\Pages\Markup::button('tuurio-id-renew', '1', \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkRenewedSignInButton, $service)) . '</p></form>';
        } elseif (ConfirmationPage::CONFIRM === $page->state && null !== $page->formToken) {
            $body .= '<h2>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::AccountAtService, $service)) . '</h2>' . '<dl>' . self::row(UserMessage::LabelEmail, (string) $page->tuurioEmail, \true) . '</dl>' . '<h2>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::AccountOnThisWebsite)) . '</h2>' . '<dl>' . self::row(UserMessage::LabelEmail, (string) $page->accountEmail, \true) . self::row(UserMessage::LabelName, (string) $page->accountName) . self::row(UserMessage::LabelWebsite, (string) get_bloginfo('name', 'display')) . self::row(UserMessage::LabelWebsiteAddress, home_url('/'), \true) . '</dl>' . \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmEffect, $service)) . '<p><strong>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmOnlyIfRequested)) . '</strong></p>' . self::open(self::FORM_LINK) . \TuurioId\WordPress\Pages\Markup::form_token($page->formToken->value) . '<div class="wp-block-buttons">' . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(ConfirmationLinks::CHOICE_FIELD, ConfirmationLinks::CONFIRM, \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmButton, $service), \true, \true)) . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(ConfirmationLinks::CHOICE_FIELD, ConfirmationLinks::DECLINE, \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkDeclineButton, $service), \true, \true), \true) . '</div>' . '</form>';
        }
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmHeading), $body, $page->headers(), $page->setCookies());
    }
    /**
     * Returns one line of an account's details: the label and the value, or a dash for none.
     *
     * The details stand one below the other, so that the page reads in block and classic themes
     * alike and on narrow screens (ANF-KERN-614).
     *
     * A value that a person compares or copies exactly, an e-mail address or the address of the website,
     * stands in `<code>`: WordPress sets the typography of the theme into every text of a page (dashes,
     * the multiplication sign, smileys) but leaves the content of `<code>` as it is, so the value on the
     * screen is the value in the system (ANF-KERN-614). Names and titles stay plain text, where the
     * typography does no harm. The theme styles the element; the plugin adds no rule for it.
     *
     * @param UserMessage $label The label.
     * @param string      $value The value, not escaped.
     * @param bool        $copy  True for a value to compare or copy exactly.
     *
     * @return string The markup.
     */
    private static function row(UserMessage $label, string $value, bool $copy = \false): string
    {
        $shown = esc_html('' === $value ? '–' : $value);
        return '<dt>' . esc_html(\TuurioId\WordPress\Pages\Markup::text($label)) . '</dt><dd>' . ($copy && '' !== $value ? '<code>' . $shown . '</code>' : $shown) . '</dd>';
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
    /**
     * Builds the page that shows only a message of the core.
     *
     * @param UserMessage $message The message.
     * @param string|null $service The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function message(UserMessage $message, ?string $service): \TuurioId\WordPress\Pages\PageView
    {
        $body = \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text($message, $service)) . \TuurioId\WordPress\Pages\Markup::button_link(home_url('/'), \TuurioId\WordPress\Pages\Markup::text(UserMessage::SignOutHome));
        // A connection that succeeded is titled with its result.
        $connected = in_array($message, array(UserMessage::LinkConfirmed, UserMessage::LinkConfirmedSignedIn), \true);
        return new \TuurioId\WordPress\Pages\PageView($connected ? self::connected_title() : self::title(), $body, PageHeaders::forCorePage());
    }
    /**
     * Returns the title of the page after a connection that succeeded.
     *
     * @return string The title, not escaped.
     */
    private static function connected_title(): string
    {
        return __('Your accounts are linked', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the opening of one of the page's forms with its nonce and its name.
     *
     * @param string $form One of the `FORM_` constants.
     *
     * @return string The markup.
     */
    private static function open(string $form): string
    {
        return \TuurioId\WordPress\Pages\Markup::form(Site::address(Site::PAGE_CONFIRM)) . \TuurioId\WordPress\Pages\Markup::nonce(self::NONCE_ACTION) . \TuurioId\WordPress\Pages\Markup::hidden(self::FORM_FIELD, $form);
    }
    /**
     * Returns the page's title.
     *
     * @return string The title, not escaped.
     */
    private static function title(): string
    {
        return __('Confirmation', 'tuurio-id-passkey-login-sso-2fa');
    }
}

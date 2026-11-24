<?php

/**
 * The confirmation page: links that connect an account and links that confirm a critical operation.
 *
 * Use cases UC-11 (confirmation link, step 5), UC-15 and UC-25 (confirmation of a critical operation
 * while only one administrator is connected). Requirements ANF-KERN-107 and ANF-KERN-108 (showing the
 * page changes nothing; in another browser a renewed sign-in first), ANF-KERN-425 (the four-eyes
 * link), ANF-KERN-432 (the core's page headers), ANF-KERN-433 (names and addresses escaped),
 * ANF-KERN-614 and ANF-WP-402 (nonce on every form).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\AccountLink\Api\ConfirmationLinks;
use TuurioId\Core\AccountLink\Api\ConfirmationPage;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesConfirmationPage;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\Site;
use TuurioId\WordPress\Texts;
/**
 * Builds the confirmation page from what the core decided.
 *
 * Both kinds of links share one page; a hidden field names which form a submission belongs to, so the
 * router hands it to the right part of the core.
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
     * The form of a four-eyes confirmation link.
     */
    public const FORM_FOUR_EYES = 'four-eyes';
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
            $body .= '<h2>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::AccountAtService, $service)) . '</h2>' . '<dl>' . self::row(UserMessage::LabelEmail, (string) $page->tuurioEmail) . '</dl>' . '<h2>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::AccountOnThisWebsite)) . '</h2>' . '<dl>' . self::row(UserMessage::LabelEmail, (string) $page->accountEmail) . self::row(UserMessage::LabelName, (string) $page->accountName) . self::row(UserMessage::LabelWebsite, (string) get_bloginfo('name', 'display')) . self::row(UserMessage::LabelWebsiteAddress, home_url('/')) . '</dl>' . \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmEffect, $service)) . '<p><strong>' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmOnlyIfRequested)) . '</strong></p>' . self::open(self::FORM_LINK) . \TuurioId\WordPress\Pages\Markup::form_token($page->formToken->value) . '<div class="wp-block-buttons">' . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(ConfirmationLinks::CHOICE_FIELD, ConfirmationLinks::CONFIRM, \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmButton, $service), \true, \true)) . \TuurioId\WordPress\Pages\Markup::block_button(\TuurioId\WordPress\Pages\Markup::button(ConfirmationLinks::CHOICE_FIELD, ConfirmationLinks::DECLINE, \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkDeclineButton, $service), \true, \true), \true) . '</div>' . '</form>';
        }
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkConfirmHeading), $body, $page->headers(), $page->setCookies());
    }
    /**
     * Returns one line of an account's details: the label and the value, or a dash for none.
     *
     * The details stand one below the other, so that the page reads in block and classic themes
     * alike and on narrow screens (ANF-KERN-614).
     *
     * @param UserMessage $label The label.
     * @param string      $value The value, not escaped.
     *
     * @return string The markup.
     */
    private static function row(UserMessage $label, string $value): string
    {
        return '<dt>' . esc_html(\TuurioId\WordPress\Pages\Markup::text($label)) . '</dt><dd>' . esc_html('' === $value ? '–' : $value) . '</dd>';
    }
    /**
     * Builds the page of a four-eyes confirmation link.
     *
     * @param FourEyesConfirmationPage $page    What the core decided.
     * @param string|null              $service The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function four_eyes(FourEyesConfirmationPage $page, ?string $service): \TuurioId\WordPress\Pages\PageView
    {
        if (null === $page->formToken || null === $page->request) {
            return self::message(UserMessage::FourEyesLinkInvalid, $service);
        }
        $requester = null === $page->requester ? null : Accounts::user($page->requester);
        $body = \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text($page->question(), $service)) . \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text($page->request->summary, $service, ...$page->request->summaryParameters)) . (null === $requester ? '' : \TuurioId\WordPress\Pages\Markup::paragraph(Accounts::name($requester)));
        if (FourEyesConfirmationPage::STATE_SIGN_IN === $page->state) {
            $body .= \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesConfirmSignInFirst, $service));
        }
        $first = FourEyesConfirmationPage::STATE_SIGN_IN === $page->state ? \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_SIGN_IN, \TuurioId\WordPress\Pages\Markup::text(UserMessage::LinkRenewedSignInButton, $service)) : \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_CONFIRM, \TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesConfirmButton, $service));
        $body .= self::open(self::FORM_FOUR_EYES) . \TuurioId\WordPress\Pages\Markup::form_token($page->formToken->value) . '<p>' . $first . ' ' . \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_REJECT, \TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesRejectButton, $service)) . '</p>' . '</form>';
        return new \TuurioId\WordPress\Pages\PageView(self::title(), $body, $page->headers(), $page->setCookies());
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
        return __('Your accounts are connected', 'tuurio-id-passkey-login-sso-2fa');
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

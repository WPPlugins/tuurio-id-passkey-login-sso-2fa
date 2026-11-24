<?php

/**
 * The approval page of the four-eyes approval for a second administrator.
 *
 * Use case UC-25. Requirements ANF-KERN-423 and ANF-KERN-424 (what exactly, which effect, who, when,
 * until when; approve, reject or withdraw), ANF-KERN-432 (the core's page headers), ANF-KERN-433
 * (names escaped), ANF-KERN-614, ANF-WP-201 and ANF-WP-402 (nonce on every form).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesPage;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Accounts;
use TuurioId\WordPress\Site;
/**
 * Lists the open requests the current administrator may decide, each with its own form.
 */
final class ApprovePage
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The plugin's page of the four-eyes approval (ANF-WP-201).
     */
    public const PAGE = 'approve';
    /**
     * Action of the nonce on the forms.
     */
    public const NONCE_ACTION = 'tuurio_id_approve';
    /**
     * Prevents instances; the class offers static builders only.
     */
    private function __construct()
    {
    }
    /**
     * Writes a point in time in the website's formats of date and time.
     *
     * @param int $time Unix time.
     *
     * @return string The date and time.
     */
    private static function date(int $time): string
    {
        $date = get_option('date_format');
        $clock = get_option('time_format');
        $format = (is_string($date) && '' !== $date ? $date : 'Y-m-d') . ' ' . (is_string($clock) && '' !== $clock ? $clock : 'H:i');
        return (string) wp_date($format, $time);
    }
    /**
     * Builds the page.
     *
     * @param FourEyesPage     $page    What the core lists for the current account.
     * @param UserMessage|null $message The outcome of a previous decision, or null.
     * @param string|null      $service The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function build(FourEyesPage $page, ?UserMessage $message, ?string $service): \TuurioId\WordPress\Pages\PageView
    {
        $body = (null === $message ? '' : \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text($message, $service))) . (null === $page->notice ? '' : \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text($page->notice, $service)));
        if (array() === $page->items) {
            $body .= \TuurioId\WordPress\Pages\Markup::paragraph(__('There is no open request for you to decide.', 'tuurio-id-passkey-login-sso-2fa'));
        }
        foreach ($page->items as $item) {
            $requester = Accounts::user($item->requester);
            $buttons = array();
            if ($item->mayApprove) {
                $buttons[] = \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_APPROVE, \TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesApproveButton, $service));
                $buttons[] = \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_REJECT, \TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesRejectButton, $service));
            }
            if ($item->mayWithdraw) {
                $buttons[] = \TuurioId\WordPress\Pages\Markup::button(FourEyesApproval::CHOICE_FIELD, FourEyesApproval::CHOICE_WITHDRAW, \TuurioId\WordPress\Pages\Markup::text(UserMessage::FourEyesWithdrawButton, $service));
            }
            // Each text with a placeholder is its own statement, so that its translators comment stays directly
            // above it in the package (PHP-Scoper reprints the code and keeps only comments above statements).
            /* translators: %s: The name of the administrator who asked for the change: the display name, with the user name in brackets when the two differ. */
            $asked_by = sprintf(__('Asked for by: %s', 'tuurio-id-passkey-login-sso-2fa'), null === $requester ? '' : Accounts::name($requester));
            /* translators: %s: Date and time. */
            $asked_on = sprintf(__('Asked for on: %s', 'tuurio-id-passkey-login-sso-2fa'), self::date($item->createdAt));
            /* translators: %s: Date and time. */
            $open_until = sprintf(__('Open until: %s', 'tuurio-id-passkey-login-sso-2fa'), self::date($item->expiresAt));
            $body .= '<section class="wp-block-group">' . \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text($item->summary, $service, ...$item->summaryParameters)) . '<ul>' . '<li>' . esc_html($asked_by) . '</li>' . '<li>' . esc_html($asked_on) . '</li>' . '<li>' . esc_html($open_until) . '</li>' . '</ul>' . \TuurioId\WordPress\Pages\Markup::form(Site::address(self::PAGE)) . \TuurioId\WordPress\Pages\Markup::form_token($item->formToken->value) . \TuurioId\WordPress\Pages\Markup::nonce(self::NONCE_ACTION) . '<p>' . implode(' ', $buttons) . '</p>' . '</form></section>';
        }
        return new \TuurioId\WordPress\Pages\PageView(__('Four-eyes approval', 'tuurio-id-passkey-login-sso-2fa'), $body, $page->headers(), $page->setCookies());
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
}

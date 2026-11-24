<?php

/**
 * The emergency access page.
 *
 * Use case UC-24, steps 3 to 6. Requirements ANF-KERN-406 and ANF-KERN-407 (the form only while the
 * emergency access is open), ANF-KERN-432 (the core's page headers), ANF-KERN-614, ANF-WP-201 (an own
 * page of the plugin), ANF-WP-209 and ANF-WP-402 (nonce on the form).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\EmergencyAccess;
use TuurioId\Core\Protection\Api\EmergencyAccessPage;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Site;
/**
 * Builds the form of the emergency access with the labels of the core.
 *
 * The code field is a password field that browsers do not fill in; the account field takes a user
 * name or an e-mail address.
 */
final class EmergencyPage
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The plugin's page of the emergency access (ANF-WP-201).
     */
    public const PAGE = 'emergency';
    /**
     * Action of the nonce on the form.
     */
    public const NONCE_ACTION = 'tuurio_id_emergency';
    /**
     * Prevents instances; the class offers static builders only.
     */
    private function __construct()
    {
    }
    /**
     * Builds the open emergency access page.
     *
     * @param EmergencyAccessPage $page    What the core decided; open, with a protection value.
     * @param UserMessage|null    $message A message of a previous attempt, or null.
     *
     * @return PageView The page.
     */
    public static function open(EmergencyAccessPage $page, ?UserMessage $message): \TuurioId\WordPress\Pages\PageView
    {
        $body = (null === $message ? '' : \TuurioId\WordPress\Pages\Markup::notice(\TuurioId\WordPress\Pages\Markup::text($message), \true)) . \TuurioId\WordPress\Pages\Markup::paragraph(\TuurioId\WordPress\Pages\Markup::text($page->intro())) . \TuurioId\WordPress\Pages\Markup::form(Site::address(self::PAGE)) . \TuurioId\WordPress\Pages\Markup::form_token(null === $page->formToken ? '' : $page->formToken->value) . \TuurioId\WordPress\Pages\Markup::nonce(self::NONCE_ACTION) . '<p><label for="tuurio-id-emergency-code">' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::EmergencyAccessCodeLabel)) . '</label><br />' . '<input type="password" class="input-text input" id="tuurio-id-emergency-code" name="' . esc_attr(EmergencyAccess::CODE_FIELD) . '" autocomplete="off" spellcheck="false" required="required" /></p>' . '<p><label for="tuurio-id-emergency-account">' . esc_html(\TuurioId\WordPress\Pages\Markup::text(UserMessage::EmergencyAccessAccountLabel)) . '</label><br />' . '<input type="text" class="input-text input" id="tuurio-id-emergency-account" name="' . esc_attr(EmergencyAccess::ACCOUNT_FIELD) . '" autocomplete="username" autocapitalize="off" required="required" /></p>' . '<p>' . \TuurioId\WordPress\Pages\Markup::button('tuurio-id-emergency', '1', \TuurioId\WordPress\Pages\Markup::text(UserMessage::EmergencyAccessButton)) . '</p>' . '</form>';
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text($page->title()), $body, $page->headers(), $page->setCookies());
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
}

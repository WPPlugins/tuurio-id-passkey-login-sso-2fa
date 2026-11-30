<?php

/**
 * The public handbook page "Locked out as an administrator?".
 *
 * Use case UC-24, steps 1 to 6, and UC-17 step 1. Requirements ANF-KERN-405 (the hint at the entrance
 * to the backend links to a public part of the handbook; it reads the same for every visitor),
 * ANF-WP-208, ANF-WP-209 (3) (the entry in `wp-config.php` with a pattern), ANF-KERN-432 (the core's
 * page headers) and ANF-KERN-614.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Pages;

defined('ABSPATH') || exit;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Writes the three ways back and the steps of the emergency access, as the core's handbook names them.
 *
 * The page shows nothing about the website's accounts, its settings or whether a code is set; it is
 * the same for every visitor.
 */
final class HandbookPage
{
    /**
     * The plugin's page of the handbook (ANF-WP-201).
     */
    public const PAGE = 'help-locked-out';
    /**
     * Name of the constant of the emergency access code in `wp-config.php` (ANF-WP-209).
     */
    public const CONSTANT = 'TUURIO_ID_EMERGENCY_ACCESS_CODE';
    /**
     * Prevents instances; the class offers static builders only.
     */
    private function __construct()
    {
    }
    /**
     * Builds the page.
     *
     * @param string|null $service The name of the sign-in service, or null.
     *
     * @return PageView The page.
     */
    public static function build(?string $service): \TuurioId\WordPress\Pages\PageView
    {
        $name = $service ?? \TuurioId\WordPress\Pages\Markup::text(UserMessage::ServiceNeutral);
        // Each text with a placeholder is its own statement, so that its translators comment stays directly
        // above it in the package (PHP-Scoper reprints the code and keeps only comments above statements).
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        $recover = sprintf(__('Recover your account at %s (forgotten password, recovery code, second e-mail address). Your account on the website stays connected.', 'tuurio-id-passkey-login-sso-2fa'), $name);
        /* translators: %s: The name of the sign-in service, for example Tuurio. */
        $connect_again = sprintf(__('Connect your account with %1$s again on the plugin\'s settings page ("Connect my account with %1$s again"), then go through "Protect your access" again.', 'tuurio-id-passkey-login-sso-2fa'), $name);
        $body = \TuurioId\WordPress\Pages\Markup::paragraph(__('There are three ways back into the administration, in this order:', 'tuurio-id-passkey-login-sso-2fa')) . '<ol>' . '<li>' . esc_html($recover) . '</li>' . '<li>' . esc_html__('Ask a second administrator to remove the connection of your account, then connect it again.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '<li>' . esc_html__('Use the emergency access if neither works. It needs access to the server of the website.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '</ol>' . '<h2>' . esc_html__('Steps of the emergency access', 'tuurio-id-passkey-login-sso-2fa') . '</h2>' . '<ol>' . '<li>' . esc_html__('On the server, create a code with this command:', 'tuurio-id-passkey-login-sso-2fa') . '<pre><code>php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"</code></pre>' . esc_html__('Do not invent a code and do not copy one from anywhere: a short code or one that is obviously not random leaves the emergency access closed.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '<li>' . esc_html__('Enter it in the file wp-config.php of the website, above the line "That\'s all, stop editing!":', 'tuurio-id-passkey-login-sso-2fa') . '<pre><code>' . esc_html("define( '" . self::CONSTANT . "', '<code>' );") . '</code></pre>' . esc_html__('In a network of sites the code applies to the whole installation.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '<li>' . esc_html__('Open the emergency access page of the plugin at the address below. Enter the code and the user name or e-mail address of your account with access to the administration. You are signed in to that account for at most 60 minutes.', 'tuurio-id-passkey-login-sso-2fa') . '<br /><code>' . esc_html(\TuurioId\WordPress\Site::address(\TuurioId\WordPress\Pages\EmergencyPage::PAGE)) . '</code></li>' . '<li>' . esc_html($connect_again) . '</li>' . '<li>' . esc_html__('Remove the code from wp-config.php.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '</ol>' . \TuurioId\WordPress\Pages\Markup::paragraph(__('The code works once, for 60 minutes from the moment the plugin first sees it, and closes after 5 wrong attempts. Every use and every failed attempt is reported to all administrators.', 'tuurio-id-passkey-login-sso-2fa'));
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::BackendLockedOut), $body, PageHeaders::forCorePage());
    }
}

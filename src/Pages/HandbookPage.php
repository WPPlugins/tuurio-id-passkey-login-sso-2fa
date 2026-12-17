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
use TuurioId\WordPress\Wording;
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
        $name = Wording::quoted_service($service) ?? \TuurioId\WordPress\Pages\Markup::text(UserMessage::ServiceNeutral);
        // Each text with a placeholder is its own statement, so that its translators comment stays directly
        // above it in the package (PHP-Scoper reprints the code and keeps only comments above statements).
        /* translators: %s: The visitor's login service name or the neutral wording. */
        $recover = sprintf(__('Use account recovery at %s (password reset, recovery code or second email address, per your settings). Your WordPress account stays linked.', 'tuurio-id-passkey-login-sso-2fa'), $name);
        /* translators: %s: The visitor's login service name or the neutral wording. */
        $approve = sprintf(__('Ask another administrator whose account is linked to unlink yours. Then log in with %s using your WordPress account’s email address, and ask the same administrator to approve your login under “Accounts and approvals” → “Login approvals”.', 'tuurio-id-passkey-login-sso-2fa'), $name);
        // The step quotes a button of the administration, which names Tuurio ID whatever the branding (ANF-KERN-610).
        /* translators: %s: The name of the product, Tuurio ID. */
        $connect_again = sprintf(__('In the plugin settings, open "Security checklist" and select "Link my account to %1$s again". Then review the security checklist again.', 'tuurio-id-passkey-login-sso-2fa'), Wording::product());
        $body = \TuurioId\WordPress\Pages\Markup::paragraph(__('There are three ways back into the admin area. Try them in this order:', 'tuurio-id-passkey-login-sso-2fa')) . '<ol>' . '<li>' . esc_html($recover) . '</li>' . '<li>' . esc_html($approve) . '</li>' . '<li>' . esc_html__('If neither works, use emergency access. It requires access to the website\'s server.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '</ol>' . '<h2>' . esc_html__('How to use emergency access', 'tuurio-id-passkey-login-sso-2fa') . '</h2>' . '<ol>' . '<li>' . esc_html__('On the server, create a code with this command:', 'tuurio-id-passkey-login-sso-2fa') . '<pre><code>php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"</code></pre>' . esc_html__('Don’t invent a code or copy one from another source. If the code is short or clearly not random, emergency access remains unavailable.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '<li>' . esc_html__('Add it to the website\'s wp-config.php file, above the line "That\'s all, stop editing!":', 'tuurio-id-passkey-login-sso-2fa') . '<pre><code>' . esc_html("define( '" . self::CONSTANT . "', '<code>' );") . '</code></pre>' . esc_html__('In a multisite network, the code applies to the whole network.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '<li>' . esc_html__('On the page below, enter the code and username or email address for an account with admin area access. Sessions last up to 60 minutes.', 'tuurio-id-passkey-login-sso-2fa') . '<br /><code>' . esc_html(\TuurioId\WordPress\Site::address(\TuurioId\WordPress\Pages\EmergencyPage::PAGE)) . '</code></li>' . '<li>' . esc_html($connect_again) . '</li>' . '<li>' . esc_html__('Remove the code from the configuration file.', 'tuurio-id-passkey-login-sso-2fa') . '</li>' . '</ol>' . \TuurioId\WordPress\Pages\Markup::paragraph(__('The code works once within an hour of first detection. All admins are notified of every attempt, and 5 failed attempts end emergency access.', 'tuurio-id-passkey-login-sso-2fa'));
        return new \TuurioId\WordPress\Pages\PageView(\TuurioId\WordPress\Pages\Markup::text(UserMessage::BackendLockedOut), $body, PageHeaders::forCorePage());
    }
}

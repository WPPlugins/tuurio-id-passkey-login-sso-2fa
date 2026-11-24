<?php

/**
 * Texts that exist only in WordPress.
 *
 * Use case UC-01 (way by hand). Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
 * translation of WordPress, a note for translators before every text with a placeholder); each
 * text names the requirement it serves.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Holds the texts that name places of WordPress, which the core does not know.
 *
 * Every text is a whole sentence written out in its translation call, so that the tools of
 * WordPress find it; texts every system shares live in the core ({@see Texts}).
 */
final class HostTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the hint that the website's address must begin with `https://` (ANF-KERN-430: the core
     * forms the addresses for Tuurio only from an `https` address).
     *
     * @return string The text, with the name of the provider filled in.
     */
    public static function address_not_https(): string
    {
        return sprintf(
            /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
            __('The address of this website under Settings → General begins with http://. %1$s connects only websites whose address begins with https://. Change the address to https://; ask your host if you are unsure.', 'tuurio-id-passkey-login-sso-2fa'),
            \TuurioId\WordPress\Wording::provider()
        );
    }
    /**
     * Returns the hint that asks for the own constant of the key.
     *
     * @return string The text; the line to add follows it on the page.
     */
    public static function secret_key_hint(): string
    {
        return __('To store the client secret encrypted, add this line to the configuration file of your website, wp-config.php (ask your host if you are unsure):', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the recommendation of a scheduled task of the server (ANF-WP-405 (3)).
     *
     * @return string The text.
     */
    public static function cron_recommendation(): string
    {
        return __('Set up a scheduled task on the server (cron job), so that the regular checks also run when nobody visits the website.', 'tuurio-id-passkey-login-sso-2fa');
    }
}

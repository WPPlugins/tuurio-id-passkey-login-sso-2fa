<?php

/**
 * The script that makes the address field of a form of WordPress read-only in the browser.
 *
 * Use cases UC-10 and UC-16. Requirements ANF-WP-108 (the address field in WordPress's profile of a
 * linked account), ANF-WP-511 (the address of the kept sign-in in WordPress's registration form) and
 * ANF-WP-410 (scripts only through WordPress's functions; no output of WordPress is captured to change
 * it).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Loads `assets/fixed-address.js` on a page that carries a marker for it.
 *
 * WordPress offers no place to change the address field of its profile or of its registration form on
 * the server. The page therefore carries a marker, an element with the attribute
 * {@see self::FIELD_ATTRIBUTE}, and the script makes the named field read-only, enters the address the
 * marker names, hides a description of WordPress that no longer holds and moves a marker with text
 * below the field as its description. Without JavaScript the field stays as WordPress writes it; the
 * server refuses every other address in any case, so the script protects nothing, it only spares the
 * person the attempt.
 */
final class FixedAddress
{
    /**
     * Handle of the script.
     */
    public const SCRIPT = 'tuurio-id-fixed-address';
    /**
     * Attribute of the marker: the name of the address field.
     */
    public const FIELD_ATTRIBUTE = 'data-tuurio-id-fixed-address';
    /**
     * Attribute of the marker: the address the script enters into the field.
     */
    public const ADDRESS_ATTRIBUTE = 'data-tuurio-id-address';
    /**
     * Attribute of the marker: the identifier of an element the script hides.
     */
    public const HIDES_ATTRIBUTE = 'data-tuurio-id-hides';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the script if needed and enqueues it for the footer of the current page.
     */
    public static function enqueue(): void
    {
        if (!wp_script_is(self::SCRIPT, 'registered')) {
            $source = plugins_url('assets/fixed-address.js', dirname(__DIR__) . '/' . \TuurioId\WordPress\Plugin::TEXT_DOMAIN . '.php');
            if ('' === $source) {
                return;
            }
            wp_register_script(self::SCRIPT, $source, array(), \TuurioId\WordPress\Plugin::VERSION, array('in_footer' => \true));
        }
        wp_enqueue_script(self::SCRIPT);
    }
}

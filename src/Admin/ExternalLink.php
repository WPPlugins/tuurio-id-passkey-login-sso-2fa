<?php

/**
 * The one place that writes a link which opens in a new tab.
 *
 * Use cases UC-01 to UC-03, UC-08, UC-16 and UC-24. Requirements ANF-KERN-612 (a link in the
 * administration that leads the administrator away from the page they are working on opens a new tab,
 * and says so with a symbol and, for assistive technology, with a text; the system binding writes such
 * links at one place), ANF-KERN-611 (the link to the account page in the profile) and ANF-KERN-433
 * (every value from outside escaped for its place).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * Writes the link with the attributes of a new tab, the hidden text and the symbol.
 *
 * The pages use it for every link to Tuurio, to an instruction or help page, to the status page, out of
 * a form with entries and out of a step of the setup to another page of the plugin. What is the next
 * step stays in the same tab and is written as an ordinary link: the navigation in the plugin and every
 * button that continues a task. A page writes the link with {@see self::write()}, so that each part is
 * escaped where it is printed. {@see self::markup()} is for the one case in which the link becomes part
 * of a text that is placed into markup of WordPress or another plugin: the note below the address field
 * of a linked account.
 */
final class ExternalLink
{
    /**
     * What `wp_kses()` lets through of a link of this class.
     */
    public const ALLOWED_HTML = array('a' => array('class' => \true, 'href' => \true, 'target' => \true, 'rel' => \true), 'span' => array('class' => \true, 'aria-hidden' => \true));
    /**
     * Writes a link that opens in a new tab.
     *
     * The new tab gets no access to the page it came from (`rel="noopener noreferrer"`). The text for
     * assistive technology follows the label inside the link, so that it is read as part of the link's
     * name; the symbol is decoration and hidden from assistive technology. The symbol comes from the
     * symbols of WordPress, which the administration always loads and a public page only on request,
     * so the request is made here.
     *
     * A context, where given, follows the label for assistive technology only: it tells apart links of
     * the same label in a list, each named after its line.
     *
     * @param string $address The address the link leads to.
     * @param string $label   The label, as text.
     * @param string $classes The classes of the link, for example `button`, or an empty string.
     * @param string $context What the link is about, as text, read after the label only by assistive
     *                        technology; an empty string for none.
     */
    public static function write(string $address, string $label, string $classes = '', string $context = ''): void
    {
        wp_enqueue_style('dashicons');
        echo '<a';
        if ('' !== $classes) {
            echo ' class="' . esc_attr($classes) . '"';
        }
        echo ' href="' . esc_url($address) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label);
        if ('' !== $context) {
            echo '<span class="screen-reader-text"> ' . esc_html($context) . '</span>';
        }
        echo ' <span class="screen-reader-text">' . esc_html__('(opens in a new tab)', 'tuurio-id-passkey-login-sso-2fa') . '</span>';
        echo '<span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
    }
    /**
     * Returns the link of {@see self::write()} as escaped HTML.
     *
     * The markup has one source: the link is written into a buffer that this function opens and closes
     * itself, and that holds nothing but the link.
     *
     * @param string $address The address the link leads to.
     * @param string $label   The label, as text.
     * @param string $classes The classes of the link, or an empty string.
     *
     * @return string Escaped HTML; {@see self::ALLOWED_HTML} names what it holds.
     */
    public static function markup(string $address, string $label, string $classes = ''): string
    {
        ob_start();
        self::write($address, $label, $classes);
        return (string) ob_get_clean();
    }
}

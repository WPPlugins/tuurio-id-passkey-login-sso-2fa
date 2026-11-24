<?php

/**
 * The addresses the administrator enters at Tuurio, as the setup and the settings show them: the
 * return addresses of every address of every site and the one logout notification address of the
 * main site (ANF-KERN-138 (1)).
 *
 * Use case UC-01, way by hand, error F4. Requirements ANF-KERN-604 (the addresses from the configured
 * website address, with a hint when Tuurio cannot reach the logout notification address),
 * ANF-KERN-612 (every button with a visible label that says what it acts on) and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\TuurioAddresses;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Writes the addresses with their labels from the core, each with a button that copies it.
 *
 * The buttons stay hidden until the plugin's script shows them, because without the script they
 * could not copy; the addresses can then still be selected and copied by hand.
 */
final class AddressList
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the addresses, the sentence that explains them and the hint, if there is one.
     *
     * @param TuurioAddresses $addresses The addresses of the website.
     */
    public static function render(TuurioAddresses $addresses): void
    {
        echo '<table class="form-table tuurio-id-addresses" role="presentation"><tbody>';
        foreach ($addresses->lines() as $index => $line) {
            $id = 'tuurio-id-address-' . $index;
            echo '<tr><th scope="row" id="' . esc_attr($id . '-label') . '">' . esc_html(\TuurioId\WordPress\Texts::text($line[0])) . '</th><td>';
            echo '<code id="' . esc_attr($id) . '">' . esc_html($line[1]) . '</code> ';
            self::copy_button($id, $id . '-label');
            echo '</td></tr>';
        }
        echo '</tbody></table>';
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::AddressesExplanation)) . '</p>';
        $hint = $addresses->hint();
        if (null !== $hint) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html(\TuurioId\WordPress\Wording::text($hint)) . '</p></div>';
        }
    }
    /**
     * Writes a button that copies the text of an element.
     *
     * @param string $source       ID of the element whose text is copied.
     * @param string $described_by ID of the element that names what is copied.
     */
    public static function copy_button(string $source, string $described_by): void
    {
        echo '<button type="button" class="button tuurio-id-copy" hidden data-tuurio-id-copy="' . esc_attr($source) . '" data-tuurio-id-done="' . esc_attr(\TuurioId\WordPress\Texts::text(UserMessage::CopyDone)) . '" aria-describedby="' . esc_attr($described_by) . '">' . esc_html(\TuurioId\WordPress\Texts::text(UserMessage::CopyButton)) . '</button>';
    }
}

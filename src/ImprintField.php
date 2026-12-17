<?php

/**
 * The field of the address of the imprint, the same in the setup and in the settings.
 *
 * Use case UC-01 (step "Sender of your e-mails") and the settings of the e-mails. Requirements
 * ANF-KERN-616 (3) (only an address of the own website over HTTPS), ANF-KERN-742 (e) (only an address
 * of the area's website) and ANF-KERN-612 (errors at the field and as text, tied to the field).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Admin\SettingsTexts;
/**
 * Writes the field with an example of the own website and the error the core and the script share.
 *
 * The field is a plain text field, not one of type `url`: the browser would refuse an entry such as
 * `example.com/legal-notice` with a message of its own before the core could read it with `https://`
 * in front ({@see \TuurioId\Core\Settings\Api\CoreSettings::imprintAddress()}). The field shows an
 * example of an address on this website. Its error stands below it with the ID `<field>-error`, always
 * written and hidden while there is no error, so that the script of the pages can show the same
 * sentence as soon as the field is left, and the core checks again when the form is saved.
 */
final class ImprintField
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the field and its error.
     *
     * @param string           $name      The field's name and ID.
     * @param string           $value     The address entered or stored; empty for none.
     * @param UserMessage|null $error     The field's error from the core, if any.
     * @param string           $base      The address of the website every accepted address starts
     *                                    with, ending in a slash ({@see Site::base_url()}).
     * @param string           $described The IDs of the field's help, for `aria-describedby`; not escaped.
     */
    public static function write(string $name, string $value, ?UserMessage $error, string $base, string $described): void
    {
        $refused = \TuurioId\WordPress\Wording::text(UserMessage::ImprintNotOwnSite, $base);
        $ids = trim($name . '-error ' . $described);
        echo '<input type="text" inputmode="url" spellcheck="false" class="regular-text" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '" placeholder="' . esc_attr($base . SettingsTexts::imprint_example_path()) . '" data-tuurio-id-imprint="' . esc_attr($base) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr($ids) . '">';
        // The core reports only this message for the field; another one would still be shown as it is.
        $text = null === $error || UserMessage::ImprintNotOwnSite === $error ? $refused : \TuurioId\WordPress\Wording::text($error);
        echo '<p class="tuurio-id-field-error" id="' . esc_attr($name . '-error') . '" aria-live="polite"' . (null === $error ? ' hidden' : '') . '><strong>' . esc_html($text) . '</strong></p>';
    }
}

<?php

/**
 * Errors of the setup's fields, written at the field and as text.
 *
 * Use case UC-01. Requirement ANF-KERN-612 (errors at the field and as text, tied to the field for
 * assistive technology).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Ties a field to its error and its help in one way on every step of the setup.
 *
 * The error of a field has the ID `<field>-error`, its help `<field>-help`; the field names both in
 * `aria-describedby` and is marked with `aria-invalid` while it has an error.
 */
final class FieldMarkup
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the IDs of the error and the help of a field, for its attribute `aria-describedby`.
     *
     * The caller writes the attribute and escapes the value where it prints it, so that every output
     * of the plugin is escaped at the place where it leaves the plugin (ANF-WP-410).
     *
     * @param string           $name  The field's name and ID.
     * @param UserMessage|null $error The field's error, if any.
     * @param bool             $help  True if the field has a sentence of help.
     *
     * @return string The IDs, separated by a space and not escaped; empty if there is nothing to tie.
     */
    public static function described_ids(string $name, ?UserMessage $error, bool $help): string
    {
        $ids = array();
        if (null !== $error) {
            $ids[] = $name . '-error';
        }
        if ($help) {
            $ids[] = $name . '-help';
        }
        return implode(' ', $ids);
    }
    /**
     * Writes the error of a field below it, as text.
     *
     * @param string           $name  The field's name and ID.
     * @param UserMessage|null $error The field's error, if any.
     */
    public static function error(string $name, ?UserMessage $error): void
    {
        if (null !== $error) {
            echo '<p class="tuurio-id-field-error" id="' . esc_attr($name . '-error') . '"><strong>' . esc_html(\TuurioId\WordPress\Wording::text($error)) . '</strong></p>';
        }
    }
}

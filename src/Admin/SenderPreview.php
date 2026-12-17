<?php

/**
 * The preview of the end of every e-mail: the sender details and the link to the imprint.
 *
 * Use cases UC-01 step 8a and UC-02. Requirements ANF-KERN-742 (a), (d) (the same preview in the step
 * of the setup and at the field of the settings) and ANF-KERN-616 (the footer of the e-mails).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\MailLayout;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Site;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Writes the footer as the e-mails show it, for the values of the form.
 *
 * The text is cut as the e-mails cut it ({@see MailLayout::cut()}); empty, it is the default sentence
 * with the name and address of the website. The script of the pages follows the fields as they are
 * typed into (`data-tuurio-id-sender-preview`, `data-tuurio-id-imprint-preview`); without it the
 * preview shows the values as the page was loaded.
 */
final class SenderPreview
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the preview.
     *
     * @param string $sender_field  The `id` of the field of the sender details.
     * @param string $imprint_field The `id` of the field of the address of the imprint.
     * @param string $sender        The sender details as entered or stored; empty for none.
     * @param string $imprint       The address of the imprint as entered or stored; empty for none.
     * @param string $site          The name of the website the e-mails carry.
     * @param string $address       The address of the website the e-mails come from; empty for the
     *                              current site.
     */
    public static function render(string $sender_field, string $imprint_field, string $sender, string $imprint, string $site, string $address = ''): void
    {
        $default = Wording::text(UserMessage::MailFooterDefault, $site, '' === $address ? Site::base_url() : $address);
        $text = MailLayout::cut($sender);
        echo '<div class="tuurio-id-sender-preview">';
        echo '<h3>' . esc_html(Texts::text(UserMessage::SenderPreview)) . '</h3>';
        echo '<div class="tuurio-id-sender-preview-box">';
        echo '<p class="tuurio-id-sender-preview-text" data-tuurio-id-sender-preview="' . esc_attr($sender_field) . '" data-tuurio-id-sender-default="' . esc_attr($default) . '">' . esc_html('' === $text ? $default : $text) . '</p>';
        $shown = str_starts_with($imprint, 'https://');
        echo '<p class="tuurio-id-sender-preview-imprint" data-tuurio-id-imprint-preview="' . esc_attr($imprint_field) . '"' . ($shown ? '' : ' hidden') . '><span class="tuurio-id-sender-preview-link">' . esc_html(Texts::text(UserMessage::MailImprint)) . '</span></p>';
        echo '</div></div>';
    }
}

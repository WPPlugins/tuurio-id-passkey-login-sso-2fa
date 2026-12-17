<?php

/**
 * The core's texts, translated through WordPress.
 *
 * Use cases UC-01, UC-08, UC-12 and UC-13. Requirements ANF-WP-416 (every text through the
 * translation functions of WordPress with the plugin's text domain), ANF-KERN-613 (English is the
 * source language; every placeholder has a note for translators) and ANF-KERN-610.
 *
 * Written by `tools/scripts/generate-texts.php` from the core's `UserMessage`; a test fails when it
 * differs from what the script writes. Do not edit it by hand.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\TextKind;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\CoreTexts\HelpTexts;
use TuurioId\WordPress\CoreTexts\LabelTexts;
use TuurioId\WordPress\CoreTexts\MailTexts;
use TuurioId\WordPress\CoreTexts\MessageTexts;
use TuurioId\WordPress\CoreTexts\NoticeTexts;
/**
 * Returns the core's texts in the language of WordPress; the translation call of each text stands in
 * the file of its kind below `CoreTexts/`.
 *
 * The tools of WordPress, translate.wordpress.org among them, read the texts to translate from the
 * source code; a text passed in a variable would never reach the translators.
 */
final class Texts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the core in the language WordPress uses for the current output.
     *
     * @param UserMessage $message The text.
     *
     * @return string The translated text, with its numbered placeholders.
     */
    public static function text(UserMessage $message): string
    {
        return match ($message->kind()) {
            TextKind::Label => LabelTexts::text($message),
            TextKind::Help => HelpTexts::text($message),
            TextKind::Message => MessageTexts::text($message),
            TextKind::Notice => NoticeTexts::text($message),
            TextKind::MailSubject, TextKind::MailBody => MailTexts::text($message),
        };
    }
    /**
     * Returns a text of the core with its placeholders filled.
     *
     * A value that is itself a text of the core, the summary of a requested change or changed settings
     * with their labels and new values, is written in the same language first
     * ({@see MessageValues::fill()}, UC-25 step 4).
     *
     * @param UserMessage $message The text.
     * @param string[]    $values  The values for `%1$s`, `%2$s` and so on, in their order.
     *
     * @return string The text with the values in the places the translation chose.
     *
     * @throws \InvalidArgumentException If fewer values are given than the text has placeholders.
     */
    public static function format(UserMessage $message, array $values): string
    {
        $values = array_values(array_map('strval', $values));
        try {
            return vsprintf(self::text($message), MessageValues::fill($message, $values, static fn(UserMessage $text, array $filled): string => vsprintf(self::text($text), $filled)));
        } catch (\ValueError) {
            throw new \InvalidArgumentException('Fewer values than placeholders');
        }
    }
}

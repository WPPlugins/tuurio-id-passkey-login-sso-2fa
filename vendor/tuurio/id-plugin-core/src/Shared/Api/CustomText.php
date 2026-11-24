<?php

/**
 * The rule that decides whether an agency's wording replaces a translated text.
 *
 * Use cases UC-01, UC-12 and UC-16. Requirements ANF-KERN-610 (texts adjusted through a declared
 * interface; the name of the sign-in service stays as the branding sets it) and ANF-KERN-613 (numbered
 * placeholders, so every language can place the values where it needs them).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Accepts an adjusted text only if it has exactly the numbered placeholders of the original, is valid
 * UTF-8 of at most 1,000 bytes and contains no control character and no markup.
 *
 * Why so strict: the binding fills the placeholders with the service's name and addresses; a text that
 * dropped `%1$s` would hide which service a person signs in with (ANF-KERN-610), one with a new
 * placeholder or a `%` sequence of another form could break or misuse the formatting, and markup would
 * bypass the host's escaping. A refused text is not an error: the translated text is shown instead.
 *
 * Example:
 *
 * ```php
 * $text = CustomText::choose(UserMessage::ButtonTenant, $translated, $customisation->customText(UserMessage::ButtonTenant, 'de-DE'));
 * ```
 */
final class CustomText
{
    /**
     * The largest length of an adjusted text in bytes.
     */
    public const MAX_BYTES = 1000;
    /**
     * Prevents instances; the class offers its rule only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether an adjusted text may replace a text.
     *
     * @param UserMessage $message The text.
     * @param string      $custom  The adjusted wording.
     *
     * @return bool True if it keeps the placeholders and has the allowed form.
     */
    public static function accepts(\TuurioId\Core\Shared\Api\UserMessage $message, string $custom): bool
    {
        if (trim($custom) === '' || strlen($custom) > self::MAX_BYTES || preg_match('/^[^\x00-\x1F\x7F<>]*$/Du', $custom) !== 1) {
            return \false;
        }
        $without = (string) preg_replace('/%[1-9]\$s/', '', $custom);
        if (str_contains($without, '%')) {
            return \false;
        }
        return self::placeholders($custom) === self::placeholders($message->english());
    }
    /**
     * Chooses the text to show.
     *
     * @param UserMessage $message    The text.
     * @param string      $translated The text in the page's language, from the host's translation.
     * @param string|null $custom     An agency's wording, if any.
     *
     * @return string The adjusted wording if {@see self::accepts()} takes it, otherwise the translated
     *                text.
     */
    public static function choose(\TuurioId\Core\Shared\Api\UserMessage $message, string $translated, ?string $custom): string
    {
        return $custom !== null && self::accepts($message, $custom) ? $custom : $translated;
    }
    /**
     * Lists the numbered placeholders of a text.
     *
     * @param string $text The text.
     *
     * @return list<string> The distinct placeholders, sorted.
     */
    private static function placeholders(string $text): array
    {
        preg_match_all('/%[1-9]\$s/', $text, $matches);
        $found = array_values(array_unique($matches[0]));
        sort($found);
        return $found;
    }
}

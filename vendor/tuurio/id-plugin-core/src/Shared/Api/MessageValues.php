<?php

/**
 * Values of texts that the system binding writes in its own language: the summary of a requested change
 * and changed settings with their labels and new values.
 *
 * Use case UC-25 steps 3, 4 and 6 (whoever approves or confirms a change sees what exactly happens and
 * whom it concerns, on the page and in the mails), UC-15. Requirements ANF-KERN-423 (a request says what
 * exactly happens), ANF-KERN-613 (every text reaches people only as a key of the message list, in their
 * language), ANF-KERN-616 (the mails say what the flow is about) and ANF-KERN-608 (which settings were
 * weakened); one definition, used by every binding alike.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Writes the reference to a text, or a list of changed settings, as one value of a placeholder, and
 * fills such values in for display.
 *
 * The core translates nothing; a value that is itself a text of the message list therefore travels
 * as its key, and the system binding writes it when it fills in the text that holds it:
 *
 * - {@see MessagePlaceholder::ChangeSummary}: the summary of a critical operation with its own
 *   values, written by {@see self::change()}, filled in as that summary's text without its full stop.
 * - {@see MessagePlaceholder::SettingNames}: changed settings, written by {@see self::settings()},
 *   filled in as "label: new value", separated by semicolons. A value of an older form (plain names of
 *   settings, separated by commas) is kept as it is.
 *
 * Every other value stays as it is. Example, in a binding's translation of a text:
 *
 * ```php
 * $format = fn(UserMessage $text, array $values): string => vsprintf(translate($text), $values);
 * $shown = vsprintf(translate($message), MessageValues::fill($message, $values, $format));
 * ```
 */
final class MessageValues
{
    /**
     * Deepest nesting of texts inside values; a summary does not hold another summary.
     */
    private const MAX_DEPTH = 2;
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the reference to the summary of a change as the value of a {@see MessagePlaceholder::ChangeSummary}.
     *
     * @param UserMessage  $summary    The summary.
     * @param list<string> $parameters The values of the summary's placeholders.
     *
     * @return string Compact JSON naming the summary's key and its values.
     */
    public static function change(\TuurioId\Core\Shared\Api\UserMessage $summary, array $parameters): string
    {
        return \TuurioId\Core\Shared\Api\StrictJson::encode(['m' => $summary->value, 'p' => $parameters]);
    }
    /**
     * Writes the reference to the summary of a change for an e-mail: in its form without e-mail
     * addresses ({@see UserMessage::withoutAddresses()}), with the values of its other placeholders.
     *
     * @param UserMessage  $summary    The summary as the request keeps it.
     * @param list<string> $parameters The values of its placeholders that are not fixed, in their order.
     *
     * @return string Compact JSON as {@see self::change()} writes it.
     */
    public static function changeForMail(\TuurioId\Core\Shared\Api\UserMessage $summary, array $parameters): string
    {
        $kept = [];
        foreach ($summary->placeholders() as $placeholder) {
            if ($placeholder->fixedValue() !== null) {
                continue;
            }
            $value = array_shift($parameters) ?? '';
            if ($placeholder !== \TuurioId\Core\Shared\Api\MessagePlaceholder::EmailAddress) {
                $kept[] = $value;
            }
        }
        return self::change($summary->withoutAddresses(), $kept);
    }
    /**
     * Writes changed settings as the value of a {@see MessagePlaceholder::SettingNames}.
     *
     * @param list<array{0: UserMessage, 1: UserMessage|string|list<array{0: string, 1: UserMessage|string}>}> $changes
     *        Each setting's label and its new value: a text such as {@see UserMessage::SettingValueOff},
     *        the value as written, or, for a setting whose areas get different values, each area with
     *        its value.
     *
     * @return string Compact JSON, an object with the list under `s`.
     */
    public static function settings(array $changes): string
    {
        $list = [];
        foreach ($changes as [$label, $value]) {
            if (is_array($value)) {
                $areas = [];
                foreach ($value as [$area, $areaValue]) {
                    $areas[] = ['k' => $area] + self::encodedValue($areaValue);
                }
                $list[] = ['l' => $label->value, 'a' => $areas];
                continue;
            }
            $list[] = ['l' => $label->value] + self::encodedValue($value);
        }
        return \TuurioId\Core\Shared\Api\StrictJson::encode(['s' => $list]);
    }
    /**
     * Writes one value of a setting.
     *
     * @param UserMessage|string $value A text or the value as written.
     *
     * @return array{m: string}|array{t: string} The key of the text, or the value.
     */
    private static function encodedValue(\TuurioId\Core\Shared\Api\UserMessage|string $value): array
    {
        return $value instanceof \TuurioId\Core\Shared\Api\UserMessage ? ['m' => $value->value] : ['t' => $value];
    }
    /**
     * Reads one value of a setting for display.
     *
     * @param array<array-key, mixed>                     $entry  The entry with `m` or `t`.
     * @param \Closure(UserMessage, list<string>): string $format The binding's translation.
     *
     * @return string The value as shown; empty if unreadable.
     */
    private static function shownValue(array $entry, \Closure $format): string
    {
        $named = is_string($entry['m'] ?? null) ? \TuurioId\Core\Shared\Api\UserMessage::tryFrom($entry['m']) : null;
        if ($named !== null && $named->placeholders() === []) {
            return $format($named, []);
        }
        return is_string($entry['t'] ?? null) ? $entry['t'] : '';
    }
    /**
     * Fills in the values of a text for display.
     *
     * @param UserMessage                                 $message The text whose placeholders get the values.
     * @param list<string>                                $values  The values in the order of the
     *                                                             placeholders, as the text gets them.
     * @param \Closure(UserMessage, list<string>): string $format  The binding's translation of a text with
     *                                                             values that are ready for display.
     *
     * @return list<string> The values ready for display, in the same order.
     */
    public static function fill(\TuurioId\Core\Shared\Api\UserMessage $message, array $values, \Closure $format): array
    {
        return self::filled($message, $values, $format, 0);
    }
    /**
     * Fills in the values of a text, at a depth of nesting.
     *
     * @param UserMessage                                 $message The text.
     * @param list<string>                                $values  The values.
     * @param \Closure(UserMessage, list<string>): string $format  The binding's translation.
     * @param int                                         $depth   How deep the text lies inside values.
     *
     * @return list<string> The values ready for display.
     */
    private static function filled(\TuurioId\Core\Shared\Api\UserMessage $message, array $values, \Closure $format, int $depth): array
    {
        $placeholders = $message->placeholders();
        foreach ($values as $index => $value) {
            $values[$index] = match ($placeholders[$index] ?? null) {
                \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary => self::summary($value, $format, $depth),
                \TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames => self::settingList($value, $format),
                default => $value,
            };
        }
        return $values;
    }
    /**
     * Writes the summary a value refers to.
     *
     * @param string                                      $value  The value of {@see self::change()}.
     * @param \Closure(UserMessage, list<string>): string $format The binding's translation.
     * @param int                                         $depth  How deep the value lies.
     *
     * @return string The summary's text without its full stop; an unreadable value gives an empty text.
     */
    private static function summary(string $value, \Closure $format, int $depth): string
    {
        try {
            $fields = \TuurioId\Core\Shared\Api\StrictJson::decodeObject($value);
            $summary = \TuurioId\Core\Shared\Api\UserMessage::tryFrom(\TuurioId\Core\Shared\Api\StrictJson::requiredString($fields, 'm'));
            $parameters = $fields['p'] ?? null;
        } catch (\TuurioId\Core\Shared\Api\InvalidInput) {
            return '';
        }
        if ($summary === null || $depth >= self::MAX_DEPTH || !is_array($parameters) || !array_is_list($parameters) || array_filter($parameters, 'is_string') !== $parameters) {
            return '';
        }
        // The request keeps the values of the placeholders whose value depends on it; the fixed ones,
        // the names of product and provider, are the same everywhere.
        $all = [];
        foreach ($summary->placeholders() as $placeholder) {
            $next = $placeholder->fixedValue() ?? array_shift($parameters);
            if ($next === null) {
                return '';
            }
            $all[] = $next;
        }
        if ($parameters !== []) {
            return '';
        }
        return rtrim($format($summary, self::filled($summary, $all, $format, $depth + 1)), '.');
    }
    /**
     * Writes the changed settings a value describes.
     *
     * @param string                                      $value  The value of {@see self::settings()}, or
     *                                                            the plain names of an older form.
     * @param \Closure(UserMessage, list<string>): string $format The binding's translation.
     *
     * @return string Each setting as "label: value", separated by semicolons; an older form as it is.
     */
    private static function settingList(string $value, \Closure $format): string
    {
        try {
            $list = \TuurioId\Core\Shared\Api\StrictJson::isObjectAt($value) ? \TuurioId\Core\Shared\Api\StrictJson::decodeObject($value)['s'] ?? null : null;
        } catch (\TuurioId\Core\Shared\Api\InvalidInput) {
            $list = null;
        }
        if (!is_array($list) || !array_is_list($list)) {
            return $value;
        }
        $parts = [];
        foreach ($list as $entry) {
            $label = is_array($entry) && is_string($entry['l'] ?? null) ? \TuurioId\Core\Shared\Api\UserMessage::tryFrom($entry['l']) : null;
            if ($label === null || $label->placeholders() !== []) {
                continue;
            }
            if (is_array($entry['a'] ?? null)) {
                $areas = [];
                foreach ($entry['a'] as $area) {
                    if (is_array($area) && is_string($area['k'] ?? null)) {
                        $areas[] = $area['k'] . ': ' . self::shownValue($area, $format);
                    }
                }
                $parts[] = $format($label, []) . ': ' . implode(', ', $areas);
                continue;
            }
            $parts[] = $format($label, []) . ': ' . self::shownValue($entry, $format);
        }
        return implode('; ', $parts);
    }
}

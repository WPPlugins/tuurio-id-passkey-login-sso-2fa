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
     * Form of the name of a setting a binding registered; the same form the settings module asks for
     * (`Settings\Api\HostSetting::NAME_PATTERN`), repeated here because this module depends on no other.
     */
    private const HOST_SETTING_PATTERN = '/^host_[a-z][a-z0-9_]{0,57}$/D';
    /**
     * Second-level labels under a country's top-level domain that are not a domain of their own, as
     * in `example.co.uk` or `example.gv.at`; the main domain then keeps three labels.
     */
    private const SHARED_SECOND_LEVEL = ['ac', 'co', 'com', 'edu', 'gov', 'gv', 'net', 'or', 'org'];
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
     * Writes a sentence that depends on the case as the value of a {@see MessagePlaceholder::Sentence},
     * so that it is translated with the e-mail into the recipient's language.
     *
     * @param UserMessage|null $sentence   The sentence, or null for a case without one: the value is
     *                                     then empty.
     * @param list<string>     $parameters The values of its placeholders that are not fixed.
     *
     * @return string Compact JSON as {@see self::change()} writes it; empty without a sentence.
     */
    public static function sentence(?\TuurioId\Core\Shared\Api\UserMessage $sentence, array $parameters = []): string
    {
        return $sentence === null ? '' : self::change($sentence, $parameters);
    }
    /**
     * Returns the value of a {@see MessagePlaceholder::ProviderName}: no text spells the name of the
     * provider itself (ANF-KERN-610).
     *
     * @return string The name of the provider, Tuurio.
     */
    public static function provider(): string
    {
        return (string) \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName->fixedValue();
    }
    /**
     * Returns the address of a website as the subject of an e-mail names it: without its scheme and
     * its closing slash, for example `www.example.org` or `example.org/shop`.
     *
     * @param string $address The address of the website.
     *
     * @return string The address as it is shown; the address itself if it has no scheme.
     */
    public static function host(string $address): string
    {
        return rtrim((string) preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $address), '/');
    }
    /**
     * Returns the main domain of a website for the example address under the sender details of the
     * e-mails (ANF-KERN-742 (d)): the host of the address without its subdomains, so that
     * `https://shop.example.org/` gives `example.org`.
     *
     * The main domain is the last two labels of the host, or three where the second-level label under
     * a two-letter country domain is a shared one (`example.co.uk`). This is a short rule, not the
     * public suffix list: the value only completes an example, and a rare ending that it shortens too
     * far shows an odd example, nothing more. A host that is an IP address or has no dot, such as
     * `localhost`, has no domain to show; the reserved `example.com` then stands in (RFC 2606).
     *
     * @param string $address The address of the website, for example `https://www.example.org/shop`.
     *
     * @return string The main domain in lower case, for example `example.org`, or `example.com`.
     */
    public static function domain(string $address): string
    {
        $host = parse_url(preg_match('#^[a-z][a-z0-9+.-]*://#i', $address) === 1 ? $address : 'https://' . $address, \PHP_URL_HOST);
        $host = is_string($host) ? strtolower(rtrim(trim($host, '[]'), '.')) : '';
        if ($host === '' || filter_var($host, \FILTER_VALIDATE_IP) !== \false || !str_contains($host, '.')) {
            return 'example.com';
        }
        $labels = explode('.', $host);
        $count = count($labels);
        $keep = $count >= 3 && strlen($labels[$count - 1]) === 2 && in_array($labels[$count - 2], self::SHARED_SECOND_LEVEL, \true) ? 3 : 2;
        return implode('.', array_slice($labels, -$keep));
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
     * @param list<array{0: UserMessage|string, 1: UserMessage|string|list<array{0: string, 1: UserMessage|string}>}> $changes
     *        Each setting's label and its new value: a text such as {@see UserMessage::SettingValueOff},
     *        the value as written, or, for a setting whose areas get different values, each area with
     *        its value. The label is a text of the core, or, for a setting a binding registered, the
     *        name of the setting, which the binding translates when the text is shown (ANF-KERN-734).
     *
     * @return string Compact JSON, an object with the list under `s`.
     */
    public static function settings(array $changes): string
    {
        $list = [];
        foreach ($changes as [$label, $value]) {
            $name = $label instanceof \TuurioId\Core\Shared\Api\UserMessage ? ['l' => $label->value] : ['n' => $label];
            if (is_array($value)) {
                $areas = [];
                foreach ($value as [$area, $areaValue]) {
                    $areas[] = ['k' => $area] + self::encodedValue($areaValue);
                }
                $list[] = $name + ['a' => $areas];
                continue;
            }
            $list[] = $name + self::encodedValue($value);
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
     * @param (\Closure(string): string)|null         $settingName The binding's translation of the name
     *                                                             of a setting it registered
     *                                                             (ANF-KERN-734); null shows the name.
     *
     * @return list<string> The values ready for display, in the same order.
     */
    public static function fill(\TuurioId\Core\Shared\Api\UserMessage $message, array $values, \Closure $format, ?\Closure $settingName = null): array
    {
        return self::filled($message, $values, $format, 0, $settingName);
    }
    /**
     * Fills in the values of a text, at a depth of nesting.
     *
     * @param UserMessage                                 $message The text.
     * @param list<string>                                $values  The values.
     * @param \Closure(UserMessage, list<string>): string $format  The binding's translation.
     * @param int                                         $depth   How deep the text lies inside values.
     * @param (\Closure(string): string)|null         $settingName The binding's translation of the name of
     *                                                             a setting it registered.
     *
     * @return list<string> The values ready for display.
     */
    private static function filled(\TuurioId\Core\Shared\Api\UserMessage $message, array $values, \Closure $format, int $depth, ?\Closure $settingName): array
    {
        $placeholders = $message->placeholders();
        foreach ($values as $index => $value) {
            // Translate a missing name only once the recipient's language has been selected.
            if ($value === '' && ($placeholders[$index] ?? null) === \TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName && ($message === \TuurioId\Core\Shared\Api\UserMessage::OwnLinkNoticeBody || $message === \TuurioId\Core\Shared\Api\UserMessage::EmailPendingOldBody)) {
                $value = $format(\TuurioId\Core\Shared\Api\UserMessage::ServiceNeutral, []);
            }
            $values[$index] = match ($placeholders[$index] ?? null) {
                \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary => self::summary($value, $format, $depth, $settingName),
                \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence => $value === '' ? '' : self::summary($value, $format, $depth, $settingName, \false),
                // The values of settings are text on one line as well (MailLayout::plain()): sender
                // details with line breaks, or a name packed into the JSON, do not reach the layout.
                \TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames => \TuurioId\Core\Shared\Api\MailLayout::plain(self::settingList($value, $format, $settingName)),
                // Inside a sentence every value is text on one line as well (MailLayout::plain()): a
                // line break packed into the JSON of a sentence does not reach the layout.
                default => $depth > 0 ? \TuurioId\Core\Shared\Api\MailLayout::plain($value, in_array($placeholders[$index] ?? null, \TuurioId\Core\Shared\Api\MailLayout::LIST_KINDS, \true)) : $value,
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
     * @param (\Closure(string): string)|null         $settingName The binding's translation of the name of a
     *                                                            setting it registered.
     * @param bool                                        $withoutStop True for a summary, which stands
     *                                                            inside a sentence; false for a sentence
     *                                                            of its own ({@see MessagePlaceholder::Sentence}).
     *
     * @return string The summary's text without its full stop; an unreadable value gives an empty text.
     */
    private static function summary(string $value, \Closure $format, int $depth, ?\Closure $settingName, bool $withoutStop = \true): string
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
        $text = $format($summary, self::filled($summary, $all, $format, $depth + 1, $settingName));
        return $withoutStop ? rtrim($text, '.') : $text;
    }
    /**
     * Writes the changed settings a value describes.
     *
     * @param string                                      $value  The value of {@see self::settings()}, or
     *                                                            the plain names of an older form.
     * @param \Closure(UserMessage, list<string>): string $format The binding's translation.
     * @param (\Closure(string): string)|null         $settingName The binding's translation of the name of a
     *                                                            setting it registered; null shows the name.
     *
     * @return string Each setting as "label: value", separated by semicolons; an older form as it is.
     */
    private static function settingList(string $value, \Closure $format, ?\Closure $settingName): string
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
            if (!is_array($entry)) {
                continue;
            }
            // A setting a binding registered carries its name, which the binding translates
            // (ANF-KERN-734, ANF-KERN-613); a setting of the core the key of its label.
            if (is_string($entry['n'] ?? null) && !isset($entry['l'])) {
                if (preg_match(self::HOST_SETTING_PATTERN, $entry['n']) !== 1) {
                    continue;
                }
                $shownLabel = $settingName === null ? $entry['n'] : $settingName($entry['n']);
            } else {
                $label = is_string($entry['l'] ?? null) ? \TuurioId\Core\Shared\Api\UserMessage::tryFrom($entry['l']) : null;
                if ($label === null || $label->placeholders() !== []) {
                    continue;
                }
                $shownLabel = $format($label, []);
            }
            if (is_array($entry['a'] ?? null)) {
                $areas = [];
                foreach ($entry['a'] as $area) {
                    if (is_array($area) && is_string($area['k'] ?? null)) {
                        $areas[] = $area['k'] . ': ' . self::shownValue($area, $format);
                    }
                }
                $parts[] = $shownLabel . ': ' . implode(', ', $areas);
                continue;
            }
            $parts[] = $shownLabel . ': ' . self::shownValue($entry, $format);
        }
        return implode('; ', $parts);
    }
}

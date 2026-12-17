<?php

/**
 * The text that names changed settings in a four-eyes request and a mail: each with its label and its
 * new value.
 *
 * Use case UC-25 step 4. Requirements ANF-KERN-608 (a weakening change names the changed settings),
 * ANF-KERN-734 (the settings the binding registered, with the label of their registration) and
 * ANF-KERN-703 (the administration words the texts about settings; the module Protection reaches this
 * class only through {@see SettingsChangeText}).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioId\Core\Protection\Api\SettingsChangeText;
use TuurioId\Core\Settings\Api\HostSettings;
use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Writes changed settings as {@see MessageValues::settings()} does, so that a request stored earlier
 * reads the same.
 *
 * Example:
 *
 * ```php
 * $text = (new SettingsChangeTexts())->describe([CoreSettings::FOUR_EYES => false]);
 * // shown as "Four-eyes approval: off"
 * ```
 */
final class SettingsChangeTexts implements SettingsChangeText
{
    /**
     * Describes changed settings for a text: each with its label and its new value.
     *
     * Used where a request or a mail names weakened settings (UC-25 step 4, ANF-KERN-608), so a person
     * reads "Four-eyes approval: off" in the language of the system, not an internal name. A switch is
     * "on" or "off"; a list is written with commas; an area setting whose areas all get the same value
     * shows that value, otherwise each area with its value. Unknown names are left out.
     *
     * @param array<string, mixed> $changes      The changed settings in their stored form.
     * @param HostSettings|null    $hostSettings The settings the binding registered; their changes follow
     *                                           the core's, each with the label of its registration
     *                                           (ANF-KERN-734).
     *
     * @return string The value of a {@see MessagePlaceholder::SettingNames}, as
     *                {@see MessageValues::settings()} writes it.
     */
    public function describe(array $changes, ?HostSettings $hostSettings = null): string
    {
        $list = [];
        foreach ($changes as $name => $value) {
            $setting = SettingsCatalog::find((string) $name);
            if ($setting !== null) {
                $list[] = [$setting->label, self::valueText($value ?? $setting->default)];
            }
        }
        return MessageValues::settings([...$list, ...$hostSettings?->describe($changes) ?? []]);
    }
    /**
     * Writes one value of a setting for {@see self::describe()}.
     *
     * @param mixed $value The value in its stored form.
     *
     * @return UserMessage|string|list<array{0: string, 1: UserMessage|string}> The text of a switch, the
     *         value as written, or each area with its value.
     */
    private static function valueText(mixed $value): UserMessage|string|array
    {
        if (is_bool($value)) {
            return $value ? UserMessage::SettingValueOn : UserMessage::SettingValueOff;
        }
        if (!is_array($value)) {
            return is_scalar($value) ? (string) $value : '';
        }
        if (array_is_list($value)) {
            return implode(', ', array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $value));
        }
        $first = array_values($value)[0] ?? null;
        if (array_filter($value, static fn(mixed $item): bool => $item !== $first) === []) {
            return self::valueText($first);
        }
        $areas = [];
        foreach ($value as $key => $item) {
            $areas[] = [(string) $key, is_bool($item) ? $item ? UserMessage::SettingValueOn : UserMessage::SettingValueOff : (is_scalar($item) ? (string) $item : '')];
        }
        return $areas;
    }
}

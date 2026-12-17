<?php

/**
 * The settings a system binding adds to the settings of the plugin.
 *
 * Use case UC-02. Requirements ANF-KERN-734 (draft: settings of a binding go through the one write
 * path, are checked against the registered list, logged with old and new value and, where the
 * registration names a weakening direction, wait for the renewed sign-in and the four-eyes approval),
 * ANF-KERN-615, ANF-KERN-433, ANF-KERN-608 and ANF-KERN-140.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The list a binding registers once and hands to {@see SettingsWriter} and to
 * `Protection\Api\SettingsChanges`.
 *
 * Why a list of its own instead of entries in {@see SettingsCatalog}: that catalog is the core's, the
 * same in every system, with texts the core translates. A binding's settings exist in one system only,
 * for example the storage place and the groups of new accounts per area; they are stored with the
 * core's settings, written by the same write path and protected by the same rules, but the core gives
 * them no meaning and shows no field for them. The binding shows the fields on its page and sends the
 * changed values through `SettingsChanges::submit()`, like the core's own.
 *
 * Example:
 *
 * ```php
 * $host = new HostSettings([
 *     new HostSetting('host_account_groups', SettingDefinition::AREA, HostSetting::TEXT_LIST, []),
 * ]);
 * $writer = new SettingsWriter($source, $shortLived, $host);
 * $groups = $host->valueIn($source->read(), 'host_account_groups', $area);
 * ```
 */
final class HostSettings
{
    /**
     * Stands for every area a per-area value does not name ({@see self::weakerAreas()}).
     */
    public const OTHER_AREAS = '*';
    /**
     * The settings by name.
     *
     * @var array<string, HostSetting>
     */
    private readonly array $settings;
    /**
     * Creates the list.
     *
     * @param list<HostSetting> $settings The settings, each name once.
     *
     * @throws \InvalidArgumentException If a name is used twice or is a name of the core's settings.
     */
    public function __construct(array $settings)
    {
        $byName = [];
        foreach ($settings as $setting) {
            if (isset($byName[$setting->name]) || \TuurioId\Core\Settings\Api\SettingsCatalog::find($setting->name) !== null || isset(\TuurioId\Core\Settings\Api\SettingsWriter::FIELDS[$setting->name])) {
                throw new \InvalidArgumentException('A setting of the binding is named twice or like a setting of the core');
            }
            $byName[$setting->name] = $setting;
        }
        $this->settings = $byName;
    }
    /**
     * Returns every setting, in the order given.
     *
     * @return list<HostSetting> The settings.
     */
    public function all(): array
    {
        return array_values($this->settings);
    }
    /**
     * Returns the definition of a setting.
     *
     * @param string $name The setting's name.
     *
     * @return HostSetting|null The definition, or null if the binding registered no such setting.
     */
    public function find(string $name): ?\TuurioId\Core\Settings\Api\HostSetting
    {
        return $this->settings[$name] ?? null;
    }
    /**
     * Tells whether a value may be stored under a name.
     *
     * @param string $name  The setting's name.
     * @param mixed  $value The value in its stored form; null removes the setting.
     *
     * @return bool True for a registered setting and a value of its stored form; false for every
     *              other name.
     */
    public function acceptsStored(string $name, mixed $value): bool
    {
        return $this->find($name)?->acceptsStored($value) ?? \false;
    }
    /**
     * Returns the value of a setting that applies, with its default where none is stored.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting's name.
     * @param string|null          $area   The area for a setting of the area; null for one of the
     *                                     installation.
     *
     * @return mixed The value; null for a name that is not registered.
     */
    public function valueIn(array $stored, string $name, ?string $area = null): mixed
    {
        return $this->find($name)?->valueOf($stored[$name] ?? null, $area);
    }
    /**
     * Tells whether changing a setting weakens the protection.
     *
     * @param string               $name   The setting.
     * @param array<string, mixed> $stored The settings as stored now.
     * @param mixed                $new    The new value in its stored form.
     *
     * @return bool True if the registration names the direction of the change as weakening, for the
     *              installation or for at least one area; false for every other name.
     */
    public function weakens(string $name, array $stored, mixed $new): bool
    {
        return $this->weakerAreas($name, $stored, $new) !== [];
    }
    /**
     * Lists the areas in which a change weakens the protection.
     *
     * The same form of answer as
     * {@see \TuurioId\Core\Protection\Api\SettingsChangeRules::weakerAreas()}: a setting of the
     * installation, and a single value for every area, concern {@see self::OTHER_AREAS}.
     *
     * @param string               $name   The setting.
     * @param array<string, mixed> $stored The settings as stored now.
     * @param mixed                $new    The new value in its stored form.
     *
     * @return list<string> The areas, or {@see self::OTHER_AREAS}; empty if nothing weakens.
     */
    public function weakerAreas(string $name, array $stored, mixed $new): array
    {
        $setting = $this->find($name);
        if ($setting === null) {
            return [];
        }
        $old = $stored[$name] ?? null;
        $oldMap = $setting->isAreaMap($old);
        $newMap = $setting->isAreaMap($new);
        if (!$oldMap && !$newMap) {
            return $setting->weakensSingle($old, $new) ? [self::OTHER_AREAS] : [];
        }
        // A value for every area stands for each area a map does not name.
        $areas = array_unique(array_map(strval(...), [...array_keys($oldMap ? $old : []), ...array_keys($newMap ? $new : [])]));
        $weaker = [];
        foreach ($areas as $area) {
            $before = $oldMap ? $old[$area] ?? null : $old;
            $after = $newMap ? $new[$area] ?? null : $new;
            if ($setting->weakensSingle($before, $after)) {
                $weaker[] = $area;
            }
        }
        // The areas no map names: they change only if one side is a single value.
        if (($oldMap xor $newMap) && $setting->weakensSingle($oldMap ? null : $old, $newMap ? null : $new)) {
            $weaker[] = self::OTHER_AREAS;
        }
        return $weaker;
    }
    /**
     * Describes changed settings of the binding for a text: each with its name, which the binding
     * translates when the text is shown, and its new value.
     *
     * @param array<string, mixed> $changes The changed settings in their stored form; names that are not
     *                                      registered are left out.
     *
     * @return list<array{0: string, 1: UserMessage|string|list<array{0: string, 1: UserMessage|string}>}>
     *         Entries for `MessageValues::settings()`.
     */
    public function describe(array $changes): array
    {
        $list = [];
        foreach ($changes as $name => $value) {
            $setting = $this->find((string) $name);
            if ($setting === null) {
                continue;
            }
            $value ??= $setting->default;
            if ($setting->isAreaMap($value)) {
                $areas = [];
                foreach ($value as $area => $single) {
                    $areas[] = [(string) $area, self::text($single)];
                }
                $list[] = [$setting->name, $areas];
                continue;
            }
            $list[] = [$setting->name, self::text($value)];
        }
        return $list;
    }
    /**
     * Writes one single value.
     *
     * @param mixed $value The value.
     *
     * @return UserMessage|string "on" or "off" for a switch, a list with commas, otherwise the value.
     */
    private static function text(mixed $value): UserMessage|string
    {
        if (is_bool($value)) {
            return $value ? UserMessage::SettingValueOn : UserMessage::SettingValueOff;
        }
        if (is_array($value)) {
            return implode(', ', array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $value));
        }
        return is_scalar($value) ? (string) $value : '';
    }
}

<?php

/**
 * Reading a settings file and turning it into changes.
 *
 * Use case UC-07 step 5. Requirements ANF-KERN-609 (a file without access data or secrets; taking one
 * over is a change like any other), ANF-KERN-615 (only changed entries go to the one write path),
 * ANF-KERN-607 and ANF-KERN-433.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\RoleInfo;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingDefinition;
use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SystemEntryUpdate;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Checks a settings file as a whole and compares its values with the settings as stored.
 *
 * A file that names anything outside the catalog, an unknown area or pool, or a role with backend
 * access is refused as a whole; the editor hands only what differs from the stored state on.
 *
 * Example:
 *
 * ```php
 * $values = SettingsFile::read($choices, $content);
 * ```
 */
final class SettingsFile
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Turns the value of a settings file into a change that the write path merges entry by entry.
     *
     * The file names the map of a setting of the area in full. Merged entry by entry
     * ({@see SettingsCatalog::merged()}), an entry the file leaves out would stay; so it is handed on as
     * removed, and an entry the file names with the stored value is not handed on at all (ANF-KERN-609,
     * ANF-KERN-615). A setting still stored as one value for every area counts as that value in each
     * area here: the write path reads it as such a map ({@see SettingsCatalog::withMaps()}), so the
     * areas the file leaves out are handed on as removed as well. A stored value of an entry point of the system itself stays: a file never names
     * one, and only the takeover after the update removes it ({@see SystemEntryUpdate}, ANF-KERN-607).
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting.
     * @param mixed                $value  The value of the file, in its stored form.
     * @param list<string>         $system The entry points of the system itself.
     * @param array{0: list<string>, 1: list<string>} $keys The areas, and the pools that get new
     *                                                      accounts, the keys of one value for every area.
     *
     * @return mixed The change: for a map of a setting of the area over a stored map or a stored single
     *               value the entries that differ, `null` for an entry to remove; every other value as
     *               it is.
     */
    public static function entriesOf(array $stored, string $name, mixed $value, array $system, array $keys): mixed
    {
        $current = $stored[$name] ?? null;
        $setting = SettingsCatalog::find($name);
        if ($setting !== null && $setting->scope === SettingDefinition::AREA && is_array($value) && $current !== null && !is_array($current)) {
            $current = SettingsCatalog::asMap($current, $setting, $setting->type === SettingDefinition::ROLE ? $keys[1] : $keys[0]);
        }
        $keeps = static fn(int|string $key): bool => in_array(explode('|', (string) $key, 2)[1] ?? '', $system, \true);
        if ($value === null && $setting?->scope === SettingDefinition::AREA && is_array($current) && array_filter(array_keys($current), $keeps) !== []) {
            // A file that empties the whole setting still leaves the values of the entry points of the
            // system itself to the takeover after the update.
            $value = [];
        }
        if ($setting === null || $setting->scope !== SettingDefinition::AREA || !is_array($value) || !is_array($current) || !$setting->acceptsStored($current)) {
            return $value;
        }
        $entries = [];
        foreach ($current as $key => $entry) {
            if (!array_key_exists($key, $value) && !$keeps($key)) {
                $entries[(string) $key] = null;
            }
        }
        foreach ($value as $key => $entry) {
            if (($current[$key] ?? null) !== $entry) {
                $entries[(string) $key] = $entry;
            }
        }
        return $entries;
    }
    /**
     * Tells whether a value of a settings file is what applies already.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting.
     * @param mixed                $value  The value of the file, in its stored form.
     *
     * @return bool True if it is stored so, or, while nothing is stored, if it is the default for every
     *              area or pool it names.
     */
    public static function sameAsStored(array $stored, string $name, mixed $value): bool
    {
        $setting = SettingsCatalog::find($name);
        $current = $stored[$name] ?? null;
        if ($setting === null || $current === $value) {
            return \true;
        }
        if ($setting->scope === SettingDefinition::INSTALLATION) {
            return CoreSettings::valueIn($stored, $name) === ($value ?? $setting->default);
        }
        return $current === null && is_array($value) && array_filter($value, static fn(mixed $entry): bool => $entry !== $setting->default) === [];
    }
    /**
     * Reads a settings file.
     *
     * @param SiteChoices $choices The areas, pools, roles and entry points the file may name.
     * @param string      $content The file's text.
     *
     * @return array<string, mixed>|null The settings by name in their stored form, or null if the file
     *                                   is refused.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public static function read(\TuurioId\Core\Settings\Internal\SiteChoices $choices, string $content): ?array
    {
        try {
            $file = StrictJson::decodeObject($content);
        } catch (InvalidInput) {
            return null;
        }
        $settings = $file['settings'] ?? null;
        if (($file['format'] ?? null) !== SettingsEditor::FILE_FORMAT || !is_array($settings) || array_diff(array_keys($file), ['format', 'settings']) !== []) {
            return null;
        }
        $areas = $choices->areaIds();
        $pools = $choices->newAccountPools();
        $roles = $choices->roles($pools);
        $values = [];
        foreach ($settings as $name => $value) {
            $setting = is_string($name) ? SettingsCatalog::find($name) : null;
            if ($setting !== null && $setting->scope === SettingDefinition::AREA && (is_array($value) || $value instanceof \stdClass)) {
                // The map of the areas `0` and `1` arrives as an object; a list is no map of areas.
                try {
                    $value = StrictJson::optionalObject($settings, $name);
                } catch (InvalidInput) {
                    return null;
                }
            }
            if ($setting === null || !$setting->acceptsStored($value)) {
                return null;
            }
            if ($setting->byEntry && is_array($value)) {
                $known = [];
                foreach ($choices->entries() as $point) {
                    $known[$point->id] = $point;
                }
                $entryRoles = $choices->entryRoles(array_values($known));
                foreach ($value as $key => $entry) {
                    [$area, $id] = explode('|', (string) $key, 2);
                    // Only areas and entry points of this installation, and for the role only one offered there.
                    if (!in_array($area, $areas, \true) || !isset($known[$id]) || $setting->type === SettingDefinition::ROLE && !in_array($entry, array_map(static fn(RoleInfo $role): string => $role->role, $entryRoles[$id] ?? []), \true)) {
                        return null;
                    }
                }
            } elseif ($setting->scope === SettingDefinition::AREA && is_array($value)) {
                foreach ($value as $key => $entry) {
                    [$area, $pool] = str_contains((string) $key, '|') ? explode('|', (string) $key, 2) : [(string) $key, null];
                    if ($setting->type === SettingDefinition::ROLE) {
                        $pool ??= $area;
                        $offered = array_map(static fn(RoleInfo $role): string => $role->role, $roles[$pool] ?? []);
                        if (str_contains((string) $key, '|') && !in_array($area, $areas, \true) || !in_array($entry, $offered, \true)) {
                            return null;
                        }
                    } elseif (!in_array($area, $areas, \true)) {
                        return null;
                    } elseif ($setting->type === SettingDefinition::ADDRESS && is_string($entry) && !$choices->fitsArea($entry, $area)) {
                        // An address of an imprint only for the area whose website it belongs to, as in the
                        // form (ANF-KERN-742 (e), (12)).
                        return null;
                    }
                }
            } elseif ($setting->type === SettingDefinition::ADDRESS && is_string($value)) {
                // One address for every area: it must belong to the website of each of them.
                foreach ($areas as $area) {
                    if (!$choices->fitsArea($value, $area)) {
                        return null;
                    }
                }
            }
            $values[(string) $name] = $value;
        }
        return $values;
    }
}

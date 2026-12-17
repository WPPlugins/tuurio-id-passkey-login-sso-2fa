<?php

/**
 * The points of the plugin's settings, each defined once.
 *
 * Use cases UC-01 step 8, UC-02 and UC-17. Requirements ANF-KERN-607 (exactly these points with their
 * safe defaults: connect accounts without a link automatically (on); create new accounts automatically
 * (on); default role of new accounts (only roles without backend access); four-eyes approval (off); own
 * password sign-in for accounts without a link; session limits (ANF-KERN-206); upstream server
 * (ANF-KERN-430); limit of new waiting-room entries per hour (50, ANF-KERN-115); contact for users who
 * get stuck; installation and area apart), ANF-KERN-138 and ANF-KERN-609 (the settings a file carries).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The one list of settings that the settings page offers and that a settings file carries.
 *
 * Access data, the consent, the state of the setup and the checklist to secure the access are no
 * settings of the operator and are never part of it. A setting of the area holds the values of the
 * areas; a setting of the installation has one value, so an area can never override it (ANF-KERN-607
 * (3)). Other modules read every value through {@see CoreSettings::valueIn()} and
 * {@see CoreSettings::defaultRoleIn()}, which apply the default defined here.
 */
final class SettingsCatalog
{
    /**
     * Form of an area's identifier: the one definition the settings and the critical operations use.
     *
     * Without control characters, without `|`, which separates area and pool in the stored default
     * role, and without `*`, which stands for "every other area" where the protection compares
     * settings ({@see HostSettings::OTHER_AREAS}); an area so
     * named would be taken for that placeholder.
     */
    public const AREA_PATTERN = '/^[^\x00-\x1F\x7F|*]{1,255}$/Du';
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns every setting, in a fixed order; the order of the page is arranged by the module Admin.
     *
     * @return list<SettingDefinition> The settings.
     */
    public static function all(): array
    {
        return [new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::AUTO_LINK, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingAutoLink), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::AUTO_CREATE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingAutoCreate), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_ROLE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::ROLE, null, UserMessage::SettingDefaultRole), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, null, UserMessage::SettingEntryAutoCreate, \true), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::ROLE, null, UserMessage::SettingEntryRole, \true), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::FOUR_EYES, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \false, UserMessage::SettingFourEyes), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingPasswordLogin), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_MAX_WITHOUT_BACKEND, UserMessage::SettingMaxWithoutBackend), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, null, UserMessage::SettingIdleWithoutBackend), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITH_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_MAX_WITH_BACKEND, UserMessage::SettingMaxWithBackend), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITH_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_IDLE_WITH_BACKEND, UserMessage::SettingIdleWithBackend), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::TRUSTED_PROXIES, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::IP_LIST, [], UserMessage::SettingTrustedProxies), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::WAITING_ROOM_LIMIT, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT, 50, UserMessage::SettingWaitingRoomLimit), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::CONTACT, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::TEXT, null, UserMessage::SettingContact), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SITE_NAME, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::TEXT, null, UserMessage::SettingMailSiteName), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_LOGO, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::IMAGE, null, UserMessage::SettingMailLogo), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_COLOR, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::COLOR, null, UserMessage::SettingMailColor), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::SENDER, null, UserMessage::SettingMailFooter), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::ADDRESS, null, UserMessage::SettingMailImprint), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NONE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \false, UserMessage::SettingMailSenderNone)];
    }
    /**
     * Returns the settings of one scope.
     *
     * @param string $scope {@see SettingDefinition::INSTALLATION} or {@see SettingDefinition::AREA}.
     *
     * @return list<SettingDefinition> The settings of that scope, in the order of {@see self::all()}.
     */
    public static function ofScope(string $scope): array
    {
        return array_values(array_filter(self::all(), static fn(\TuurioId\Core\Settings\Api\SettingDefinition $setting): bool => $setting->scope === $scope));
    }
    /**
     * Returns the definition of a setting.
     *
     * @param string $name The setting's name.
     *
     * @return SettingDefinition|null The definition, or null if the catalog has no such setting.
     */
    public static function find(string $name): ?\TuurioId\Core\Settings\Api\SettingDefinition
    {
        foreach (self::all() as $setting) {
            if ($setting->name === $name) {
                return $setting;
            }
        }
        return null;
    }
    /**
     * Applies changes to the settings as stored, entry by entry for the maps of the settings of the area.
     *
     * Use case UC-02 (ANF-KERN-615: read the stored state right before writing, change only the fields
     * of the operation, keep what another operation changed meanwhile). A setting of the area is stored
     * as a map by area, by `area|pool` or by `area|entry`; several forms change entries of the same map.
     * A change of such a setting therefore names only the entries it changes, and `null` as the value of
     * an entry removes it. This function puts those entries into the map as stored now, inside the one
     * write path, so that the entry of another area that someone saved after this change read the
     * settings stays. Every other change replaces the stored value as it is: a setting of the
     * installation, a value for every area, `null` for the whole setting, and a change of a setting
     * whose stored value is no map yet, which the change then names in full.
     *
     * Example:
     *
     * ```php
     * SettingsCatalog::merged(['mail_color' => ['main' => '#111111', 'b' => '#222222']], ['mail_color' => ['main' => '#aaaaaa']]);
     * // ['mail_color' => ['main' => '#aaaaaa', 'b' => '#222222']]
     * ```
     *
     * @param array<string, mixed> $stored       The settings as stored now.
     * @param array<string, mixed> $changes      The changes: for a setting of the area the changed entries
     *                                           of its map.
     * @param HostSettings|null    $hostSettings The settings the binding registered; their settings of the
     *                                           area are merged in the same way (ANF-KERN-734).
     *
     * @return array<string, mixed> The changes in their stored form, the maps complete; a map without
     *                              entries becomes `null`.
     */
    public static function merged(array $stored, array $changes, ?\TuurioId\Core\Settings\Api\HostSettings $hostSettings = null): array
    {
        $merged = [];
        foreach ($changes as $name => $value) {
            $setting = self::find($name);
            $host = $setting === null ? $hostSettings?->find($name) : null;
            $entries = $setting !== null && $setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::AREA && is_array($value) || $host !== null && $host->isAreaMap($value) ? $value : null;
            if ($entries === null) {
                $merged[$name] = $value;
                continue;
            }
            $current = $stored[$name] ?? null;
            if (!is_array($current) || !($setting?->acceptsStored($current) ?? $host?->acceptsStored($current) ?? \false)) {
                // No map stored yet, or none of this setting: the change is the map.
                $merged[$name] = self::withoutRemoved($entries);
                continue;
            }
            $map = [];
            foreach ($current as $key => $entry) {
                $map[(string) $key] = $entry;
            }
            foreach ($entries as $key => $entry) {
                if ($entry === null) {
                    unset($map[(string) $key]);
                } else {
                    $map[(string) $key] = $entry;
                }
            }
            $merged[$name] = $map === [] ? null : $map;
        }
        return $merged;
    }
    /**
     * Reads a setting of the area stored as one value for every area as its map, where a change names
     * entries of it (ANF-KERN-615 (1)).
     *
     * The one write path calls this on the settings as stored at the moment of writing, before
     * {@see self::merged()}: the entries of a change then join a map that holds the value of every other
     * area as it is at that moment, not as an earlier form read it.
     *
     * Example:
     *
     * ```php
     * SettingsCatalog::withMaps(['mail_color' => '#111111'], ['mail_color' => ['b' => '#bbbbbb']], ['main', 'b'], []);
     * // ['mail_color' => ['main' => '#111111', 'b' => '#111111']]
     * ```
     *
     * @param array<string, mixed> $stored  The settings as stored now.
     * @param array<string, mixed> $changes The changes: for a setting of the area the changed entries.
     * @param list<string>         $areas   The areas of the installation.
     * @param list<string>         $pools   The pools that get new accounts, the keys of the default role.
     *
     * @return array<string, mixed> The settings, those single values as maps.
     */
    public static function withMaps(array $stored, array $changes, array $areas, array $pools): array
    {
        foreach ($changes as $name => $value) {
            $setting = self::find((string) $name);
            if ($setting === null || $setting->scope !== \TuurioId\Core\Settings\Api\SettingDefinition::AREA || !is_array($value) || !isset($stored[$name]) || is_array($stored[$name])) {
                continue;
            }
            $stored[$name] = self::asMap($stored[$name], $setting, $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? $pools : $areas);
        }
        return $stored;
    }
    /**
     * Turns a stored value of a setting of the area into its map form.
     *
     * Used by the one write path, on the settings as stored at the moment of writing, when a change
     * names entries of a setting still stored as one value for every area (ANF-KERN-615 (1)).
     *
     * Example:
     *
     * ```php
     * SettingsCatalog::asMap('#111111', SettingsCatalog::find('mail_color'), ['main', 'b']);
     * // ['main' => '#111111', 'b' => '#111111']
     * ```
     *
     * @param mixed             $stored  The value as stored.
     * @param SettingDefinition $setting The setting.
     * @param list<string>      $keys    The keys a single value applies to: the areas, or for the default
     *                                   role the pools.
     *
     * @return array<string, mixed> The map; a single value becomes one entry per key (an area
     *                              added later then starts with the default).
     */
    public static function asMap(mixed $stored, \TuurioId\Core\Settings\Api\SettingDefinition $setting, array $keys): array
    {
        if (is_array($stored) && $setting->acceptsStored($stored)) {
            $map = [];
            foreach ($stored as $key => $value) {
                $map[(string) $key] = $value;
            }
            return $map;
        }
        if ($stored === null || is_array($stored) || !$setting->accepts($stored)) {
            return [];
        }
        return array_fill_keys($keys, $stored);
    }
    /**
     * Drops the entries a change removes from a map that is written as a whole.
     *
     * @param array<array-key, mixed> $map The entries of a change.
     *
     * @return array<string, mixed>|null The entries with a value, or null if none is left.
     */
    private static function withoutRemoved(array $map): ?array
    {
        $kept = [];
        foreach ($map as $key => $entry) {
            if ($entry !== null) {
                $kept[(string) $key] = $entry;
            }
        }
        return $kept === [] ? null : $kept;
    }
}

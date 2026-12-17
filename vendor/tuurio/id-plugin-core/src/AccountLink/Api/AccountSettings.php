<?php

/**
 * Reads the settings that decide how a sign-in without a link is handled.
 *
 * Use cases UC-02, UC-10, UC-11, UC-20. Requirements ANF-KERN-607 (per area: link automatically, on
 * by default; create or admit automatically, on by default; default role; for the installation: the
 * limit of new waiting-room entries per hour, 50 by default), ANF-KERN-104 (a), ANF-KERN-105 (3) (no
 * setting links accounts with backend access automatically), ANF-KERN-115, ANF-KERN-116,
 * ANF-KERN-139.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Binding\Api\SettingsSource;
/**
 * Reads the stored values fresh on every call and falls back to the defaults of ANF-KERN-607.
 *
 * A per-area setting is stored either as one value for every area or as a map from area to value; the
 * default role is a map from `area|pool` or from `pool` to the host's role identifier. Changing these
 * settings is the settings page's work (UC-02, ANF-KERN-608); this class only reads. A stored value of
 * the wrong type counts as missing, so the default applies.
 *
 * Example:
 *
 * ```php
 * if ($settings->autoLink($area)) { ... }
 * ```
 */
final class AccountSettings
{
    /**
     * Link accounts without backend access automatically (ANF-KERN-104 (a)); per area.
     */
    public const AUTO_LINK = 'auto_link_unlinked';
    /**
     * Create new accounts, or admit accounts to an area, automatically (ANF-KERN-116, ANF-KERN-139);
     * per area.
     */
    public const AUTO_CREATE = 'auto_create_accounts';
    /**
     * Default role of new and admitted accounts; per area and pool.
     */
    public const DEFAULT_ROLE = 'default_role';
    /**
     * Limit of new waiting-room entries per hour, for the installation (ANF-KERN-115).
     */
    public const WAITING_LIMIT = 'waiting_room_hourly_limit';
    /**
     * The default of {@see self::WAITING_LIMIT} (table "Fristen").
     */
    public const DEFAULT_WAITING_LIMIT = 50;
    /**
     * Setting of an entry point: admit new accounts from it at once, stored by `area|entry`
     * (ANF-KERN-144, ANF-KERN-607); the same name as in the settings module.
     */
    public const ENTRY_AUTO_CREATE = 'entry_auto_create_accounts';
    /**
     * Setting of an entry point: the role of new accounts from it, stored by `area|entry`.
     */
    public const ENTRY_DEFAULT_ROLE = 'entry_default_role';
    /**
     * Mark that the values an earlier version stored for the entry points of the system itself were taken
     * over into their area (ANF-KERN-607 "Update"); the same name as in the settings module.
     */
    public const SYSTEM_ENTRIES_TAKEN_OVER = 'system_entries_taken_over';
    /**
     * Creates the reader.
     *
     * @param SettingsSource   $source      The stored settings.
     * @param EntryPoints|null $entryPoints The entry points the binding reports, with their presets; null
     *                                      for a binding without them.
     */
    public function __construct(private readonly SettingsSource $source, private readonly ?EntryPoints $entryPoints = null)
    {
    }
    /**
     * Tells whether accounts without backend access are linked automatically in an area.
     *
     * @param string $area The area.
     *
     * @return bool The stored value; true by default.
     *
     * @phpstan-impure
     */
    public function autoLink(string $area): bool
    {
        return $this->flag(self::AUTO_LINK, $area);
    }
    /**
     * Tells whether new accounts are created, and accounts admitted, automatically in an area.
     *
     * Use case UC-10 step 5 (ANF-KERN-144, ANF-KERN-116): for a sign-in that began at an entry point the
     * binding still reports, the value stored for the entry point counts first, then its preset, then the
     * setting of the area. An entry point that is no longer reported follows the area, and so does an
     * entry point of the system itself once the update took its values over (ANF-KERN-144 (7)).
     *
     * @param string      $area  The area.
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return bool The value; true by default.
     *
     * @phpstan-impure
     */
    public function autoCreate(string $area, ?string $entry = null): bool
    {
        $point = $this->withOwnSetting($this->entryPoint($entry));
        if ($point !== null) {
            $stored = $this->entryValue(self::ENTRY_AUTO_CREATE, $area, $point->id);
            if (is_bool($stored)) {
                return $stored;
            }
            if ($point->presetAutoCreate !== null) {
                return $point->presetAutoCreate;
            }
        }
        return $this->flag(self::AUTO_CREATE, $area);
    }
    /**
     * Returns the default role of new and admitted accounts of a pool in an area.
     *
     * @param string      $area  The area.
     * @param string      $pool  The account pool.
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return string|null The host's role identifier, or null if none is set.
     *
     * @phpstan-impure
     */
    public function defaultRole(string $area, string $pool, ?string $entry = null): ?string
    {
        return $this->resolveDefaultRole($area, $pool, $entry)[0];
    }
    /**
     * Names the setting that gives the default role of a pool in an area: the entry point's own setting
     * or preset, or the setting of the area.
     *
     * Two sign-ins whose role comes from the same setting share it; a role from another setting is
     * another case, for example for the e-mail once per case (ANF-KERN-116).
     *
     * @param string      $area  The area.
     * @param string      $pool  The account pool.
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return string `entry|<identifier>` or `area`.
     *
     * @phpstan-impure
     */
    public function defaultRoleSetting(string $area, string $pool, ?string $entry = null): string
    {
        return $this->resolveDefaultRole($area, $pool, $entry)[1];
    }
    /**
     * Resolves the default role and the setting it comes from.
     *
     * @param string      $area  The area.
     * @param string      $pool  The account pool.
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return array{0: string|null, 1: string} The role, or null; and the setting, as in
     *                                          {@see self::defaultRoleSetting()}.
     *
     * @phpstan-impure
     */
    private function resolveDefaultRole(string $area, string $pool, ?string $entry): array
    {
        // The role of the entry point first, then its preset, then that of the area (ANF-KERN-144); the
        // creation checks every role for backend access before it uses it (ANF-KERN-116).
        $point = $this->withOwnSetting($this->entryPoint($entry));
        if ($point !== null && $point->pool === $pool) {
            $stored = $this->entryValue(self::ENTRY_DEFAULT_ROLE, $area, $point->id);
            if (is_string($stored) && $stored !== '') {
                return [$stored, 'entry|' . $point->id];
            }
            if ($point->presetRole !== null && $point->presetRole !== '') {
                return [$point->presetRole, 'entry|' . $point->id];
            }
        }
        $roles = $this->source->read()[self::DEFAULT_ROLE] ?? null;
        if (!is_array($roles)) {
            return [null, 'area'];
        }
        $role = $roles[$area . '|' . $pool] ?? $roles[$pool] ?? null;
        return [is_string($role) && $role !== '' ? $role : null, 'area'];
    }
    /**
     * Returns the limit of new waiting-room entries per hour.
     *
     * @return positive-int The stored value; 50 by default.
     *
     * @phpstan-impure
     */
    public function waitingLimit(): int
    {
        $limit = $this->source->read()[self::WAITING_LIMIT] ?? null;
        return is_int($limit) && $limit > 0 ? $limit : self::DEFAULT_WAITING_LIMIT;
    }
    /**
     * Tells whether the accounts of an entry point are created by another extension (ANF-KERN-144).
     *
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return bool True only for an entry point the binding reports now with
     *              {@see EntryPointInfo::$roleByExtension}.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function createdByExtension(?string $entry): bool
    {
        return $this->entryPoint($entry)->roleByExtension ?? \false;
    }
    /**
     * Tells whether an entry point may open new accounts (ANF-WP-502 (i)).
     *
     * @param string|null $entry The entry point of the sign-in, or null.
     *
     * @return bool False only for an entry point the binding reports now with
     *              {@see EntryPointInfo::$newAccounts} false; true without an entry point or for one
     *              the binding no longer reports.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function newAccountsAllowed(?string $entry): bool
    {
        return $this->entryPoint($entry)->newAccounts ?? \true;
    }
    /**
     * Finds an entry point the binding reports now.
     *
     * @param string|null $entry The identifier, or null.
     *
     * @return EntryPointInfo|null The entry point, or null if none is given, the binding reports none or
     *                             no longer reports this one.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function entryPoint(?string $entry): ?EntryPointInfo
    {
        if ($entry === null || $this->entryPoints === null) {
            return null;
        }
        foreach ($this->entryPoints->entryPoints() as $point) {
            if ($point->id === $entry) {
                return $point;
            }
        }
        return null;
    }
    /**
     * Keeps an entry point only if its own setting and preset count.
     *
     * Until the update took the values over, every reported entry point counts as before (PG-01); after
     * it, one of the system itself follows the area alone, and a value stored for it afterwards has no
     * effect (ANF-KERN-144 (7), ANF-KERN-607). Whether it belongs to the system the binding says in one
     * place ({@see EntryPoints::systemEntryPoints()}).
     *
     * @param EntryPointInfo|null $point The entry point of the sign-in, or null.
     *
     * @return EntryPointInfo|null The entry point, or null if the area alone decides.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    private function withOwnSetting(?EntryPointInfo $point): ?EntryPointInfo
    {
        if ($point === null || $this->entryPoints === null) {
            return $point;
        }
        $mark = $this->source->read()[self::SYSTEM_ENTRIES_TAKEN_OVER] ?? null;
        if (is_int($mark) && $mark > 0 && in_array($point->id, $this->entryPoints->systemEntryPoints(), \true)) {
            return null;
        }
        return $point;
    }
    /**
     * Reads the value of a setting of an entry point stored for one area.
     *
     * @param string $name  {@see self::ENTRY_AUTO_CREATE} or {@see self::ENTRY_DEFAULT_ROLE}.
     * @param string $area  The area.
     * @param string $entry The entry point.
     *
     * @return mixed The stored value, or null.
     *
     * @phpstan-impure
     */
    private function entryValue(string $name, string $area, string $entry): mixed
    {
        $map = $this->source->read()[$name] ?? null;
        return is_array($map) ? $map[$area . '|' . $entry] ?? null : null;
    }
    /**
     * Reads a per-area switch.
     *
     * @param string $name The setting.
     * @param string $area The area.
     *
     * @return bool The value for the area; true if none is stored.
     */
    private function flag(string $name, string $area): bool
    {
        $value = $this->source->read()[$name] ?? null;
        if (is_array($value)) {
            $value = $value[$area] ?? null;
        }
        return is_bool($value) ? $value : \true;
    }
}

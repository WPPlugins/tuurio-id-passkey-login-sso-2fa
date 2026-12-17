<?php

/**
 * The areas, pools, roles and entry points of the website that the settings can name.
 *
 * Use cases UC-02 and UC-07. Requirements ANF-KERN-607 (only roles without backend access as the
 * default role; an entry point of the system itself has no setting of its own), ANF-KERN-144 (the
 * settings of an entry point) and ANF-KERN-742 (e), (12) (an address of an imprint belongs to the
 * website of its area).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\AccountPoolInfo;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Binding\Api\RoleInfo;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Settings\Api\SettingsPart;
/**
 * Reads, fresh on every call, what the settings page and a settings file may choose from.
 *
 * Every list comes from the binding at the moment of the call; nothing is kept between calls.
 *
 * Example:
 *
 * ```php
 * $choices = new SiteChoices($pools, $areas, $entryPoints);
 * $roles = $choices->roles($choices->newAccountPools());
 * ```
 */
final class SiteChoices
{
    /**
     * Creates the reader.
     *
     * @param AccountPools     $pools       Pools and roles of the website.
     * @param SiteAreas        $areas       The areas of the installation.
     * @param EntryPoints|null $entryPoints The entry points the binding reports, or null for a binding
     *                                      without them (ANF-KERN-144).
     */
    public function __construct(private readonly AccountPools $pools, private readonly SiteAreas $areas, private readonly ?EntryPoints $entryPoints = null)
    {
    }
    /**
     * Lists the entry points the binding reports that can have a setting of their own, each identifier
     * once; one of the system itself has none (ANF-KERN-607).
     *
     * @param SettingsPart|null $part The part of the settings a form holds, or null for every entry point.
     *
     * @return list<EntryPointInfo> The entry points of the part, in the order the binding reports them;
     *                              empty for a binding without them.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function entries(?SettingsPart $part = null): array
    {
        if ($this->entryPoints === null) {
            return [];
        }
        $seen = [];
        // An entry point of the system itself has no setting of its own; the area decides (ANF-KERN-607).
        $system = $this->entryPoints->systemEntryPoints();
        foreach ($this->entryPoints->entryPoints() as $entry) {
            if (!in_array($entry->id, $system, \true) && ($part === null || $part->holdsEntry($entry->id))) {
                $seen[$entry->id] ??= $entry;
            }
        }
        return array_values($seen);
    }
    /**
     * Lists the roles that can be chosen for each entry point.
     *
     * @param list<EntryPointInfo> $entries The entry points.
     *
     * @return array<string, list<RoleInfo>> The roles without backend access of the pool of each entry
     *                                       point whose accounts the core creates, by identifier; none for
     *                                       an entry point whose accounts another extension creates.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function entryRoles(array $entries): array
    {
        $roles = [];
        foreach ($entries as $entry) {
            $roles[$entry->id] = $entry->roleByExtension ? [] : array_values(array_filter($this->pools->roles($entry->pool), static fn(RoleInfo $role): bool => !$role->backendAccess));
        }
        return $roles;
    }
    /**
     * Lists the pools that can get new accounts.
     *
     * @return list<AccountPoolInfo> The pools without permanent backend access.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function newAccountPools(): array
    {
        return array_values(array_filter($this->pools->pools(), static fn(AccountPoolInfo $pool): bool => !$pool->alwaysBackendAccess));
    }
    /**
     * Lists the roles that can be the default role, by pool.
     *
     * @param list<AccountPoolInfo> $pools The pools that can get new accounts.
     *
     * @return array<string, list<RoleInfo>> The roles without backend access of each pool
     *                                       (ANF-KERN-607 (2)).
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function roles(array $pools): array
    {
        $roles = [];
        foreach ($pools as $pool) {
            $roles[$pool->pool] = array_values(array_filter($this->pools->roles($pool->pool), static fn(RoleInfo $role): bool => !$role->backendAccess));
        }
        return $roles;
    }
    /**
     * Tells whether an address belongs to the website of an area.
     *
     * @param string      $address The address of an imprint.
     * @param string|null $area    The area of the form, or null for any area of the installation.
     *
     * @return bool True if it belongs to that area ({@see CoreSettings::imprintArea()}).
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function fitsArea(string $address, ?string $area): bool
    {
        $found = self::imprintArea($address, $this->areas);
        return $found !== null && ($area === null || $found === $area);
    }
    /**
     * Uses the configured home addresses even if an area's sign-in page fails (ANF-KERN-742).
     *
     * @param string    $address The imprint address.
     * @param SiteAreas $areas   The installation's areas.
     *
     * @return string|null The matching area, or null if none owns the address.
     */
    public static function imprintArea(string $address, SiteAreas $areas): ?string
    {
        if ($areas instanceof DividedInstallation && $areas instanceof \IteratorAggregate && $areas->dividedIntoAreas()) {
            return CoreSettings::imprintArea($address, iterator_to_array(SiteArea::active($areas)));
        }
        return CoreSettings::imprintArea($address, $areas->areas());
    }
    /**
     * Lists the identifiers of the areas.
     *
     * @return list<string> The areas.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function areaIds(): array
    {
        return self::activeIds($this->areas);
    }
    /**
     * Lists every active area for settings and sender details, even during address repairs.
     *
     * @param SiteAreas $areas The installation's areas (ANF-KERN-609, ANF-KERN-742).
     *
     * @return list<string> The identifiers in installation order.
     *
     * @throws \RuntimeException If the binding fails or supplies an unusable identifier.
     */
    public static function activeIds(SiteAreas $areas): array
    {
        $ids = [];
        if ($areas instanceof DividedInstallation && $areas instanceof \IteratorAggregate && $areas->dividedIntoAreas()) {
            foreach (SiteArea::active($areas) as $id => $bases) {
                if (preg_match(SettingsCatalog::AREA_PATTERN, $id) !== 1) {
                    throw new \RuntimeException('Expected an active area identifier for settings');
                }
                $ids[] = $id;
            }
            return $ids;
        }
        foreach ($areas->areas() as $area) {
            if (preg_match(SettingsCatalog::AREA_PATTERN, $area->area) === 1) {
                $ids[] = $area->area;
            }
        }
        return $ids;
    }
}

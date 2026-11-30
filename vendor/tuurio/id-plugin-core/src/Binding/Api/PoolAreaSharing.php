<?php

/**
 * Whether the accounts of one account pool are valid in several areas.
 *
 * Use cases UC-10 and UC-12. Requirements ANF-KERN-738 (draft: whether accounts are shared across areas
 * can be asked per account pool; without an answer per pool the one answer of the installation holds),
 * ANF-KERN-138 (2), ANF-KERN-139 and ANF-KERN-141.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by the system binding's {@see SiteAreas} where the answer differs by pool.
 *
 * Why. {@see SiteAreas::accountsShared()} answers once for the installation. A host may keep the
 * accounts of one pool per area, for example customers per shop, and those of another pool for all
 * areas, for example staff. One answer is then wrong for one of the two: it would either send an
 * account of its own area into the admission of another area, or admit nobody where admission is due.
 */
interface PoolAreaSharing
{
    /**
     * Tells whether one account of a pool is valid in several areas.
     *
     * @param string $pool The account pool.
     *
     * @return bool True if accounts of the pool are shared across areas; true as well for one area.
     */
    public function accountsSharedIn(string $pool): bool;
}

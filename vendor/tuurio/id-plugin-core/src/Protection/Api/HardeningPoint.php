<?php

/**
 * One point of the checklist to secure the access, with its state.
 *
 * Use case UC-08, step 6, error F5. Requirement ANF-KERN-426 (ticked points are stored; open points
 * stay visible in the settings and in the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Holds the point and when it was ticked.
 */
final class HardeningPoint
{
    /**
     * Creates the point.
     *
     * @param HardeningItem $item     The point.
     * @param int|null      $tickedAt Unix time it was ticked, or null while it is open.
     */
    public function __construct(public readonly \TuurioId\Core\Protection\Api\HardeningItem $item, public readonly ?int $tickedAt)
    {
    }
    /**
     * Tells whether the point is still open.
     *
     * @return bool True if nobody ticked it.
     */
    public function isOpen(): bool
    {
        return $this->tickedAt === null;
    }
}

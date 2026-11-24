<?php

/**
 * The limits of a website session that began through Tuurio.
 *
 * Use case UC-12. Requirements ANF-KERN-206 (maximum duration from the Tuurio sign-in and limit for
 * inactivity, separately for accounts without and with backend access) and ANF-KERN-207 (interval of
 * the check at Tuurio); table "Sitzungsdauer" of the baseline.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Holds the three periods that apply to one session.
 */
final class SessionLimits
{
    /**
     * Creates the limits.
     *
     * @param positive-int      $maxSeconds           Maximum duration from the Tuurio sign-in (`auth_time`).
     * @param positive-int|null $idleSeconds          Inactivity after which the session ends, or null for
     *                                                no limit.
     * @param positive-int      $checkIntervalSeconds Interval of the check at Tuurio with `prompt=none`.
     */
    public function __construct(public readonly int $maxSeconds, public readonly ?int $idleSeconds, public readonly int $checkIntervalSeconds)
    {
    }
}

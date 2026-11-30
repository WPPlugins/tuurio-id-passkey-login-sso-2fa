<?php

/**
 * When the host's scheduler last called the periodic tasks and when each task last started.
 *
 * Use case UC-03 step 5. Requirements ANF-KERN-730 (the core tells when each task last ran and whether
 * the scheduler is overdue by more than two of its intervals; the diagnosis shows the state) and
 * ANF-KERN-623.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * The answer of {@see PeriodicTasks::state()}; the binding shows it in its line of the diagnosis.
 */
final class PeriodicState
{
    /**
     * Creates the state.
     *
     * @param int                     $callIntervalSeconds The interval of the scheduler the binding named.
     * @param int|null                $lastCall            The last call of the scheduler as a Unix time;
     *                                                     where it never called, the first look of a
     *                                                     request; null before both.
     * @param bool                    $overdue             True if more than
     *                                                     {@see PeriodicTasks::OVERDUE_INTERVALS}
     *                                                     intervals passed since `$lastCall`.
     * @param array<string, int|null> $lastStarts          By task name: its last start as a Unix time, or
     *                                                     null if it never started.
     */
    public function __construct(public readonly int $callIntervalSeconds, public readonly ?int $lastCall, public readonly bool $overdue, public readonly array $lastStarts)
    {
    }
}

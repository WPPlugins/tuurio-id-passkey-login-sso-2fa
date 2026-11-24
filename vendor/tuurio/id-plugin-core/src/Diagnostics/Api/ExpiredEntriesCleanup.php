<?php

/**
 * The periodic task that deletes the entries of the binding's lasting store whose deadline is reached.
 *
 * Use cases UC-20 and UC-26. Requirement ANF-KERN-137 (completed operations are deleted, open ones after
 * their deadline; the tables of deadlines of the baseline) and the rule of error class 8 (every list the
 * core reads from a store is read to its end).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\PeriodicTask;
/**
 * Runs once a day through {@see \TuurioId\Core\Binding\Api\PeriodicTasks}.
 *
 * An entry past its deadline is invisible to every operation already ({@see DurableStore::get()}); this
 * task removes it from the store, so the data of a person do not stay longer than their deadline.
 * Why in a loop: one call of {@see DurableStore::removeExpired()} removes at most {@see self::BATCH}
 * entries, so that one call stays short; the task calls again until a call removes fewer, which the
 * store answers only when no expired entry remains. Why once a day: an entry then stays at most one day
 * longer in the store than its deadline, while nobody can read it. A failing store throws; the periodic
 * tasks log the failure and run the task again at its next interval, where it goes on with what is
 * left.
 *
 * Example:
 *
 * ```php
 * $tasks = new PeriodicTasks([new ExpiredEntriesCleanup($durable), ...], $durable, $shortLived, $clock, $logger);
 * ```
 */
final class ExpiredEntriesCleanup implements PeriodicTask
{
    /**
     * The task's name.
     */
    public const NAME = 'expired-entries-cleanup';
    /**
     * The largest number of entries one call of the store removes.
     */
    public const BATCH = 500;
    /**
     * Seconds in a day, the task's interval.
     */
    private const DAY = 86400;
    /**
     * Creates the task.
     *
     * @param DurableStore $store The binding's lasting store.
     */
    public function __construct(private readonly DurableStore $store)
    {
    }
    /**
     * Returns the task's name.
     *
     * @return string {@see self::NAME}.
     */
    public function name(): string
    {
        return self::NAME;
    }
    /**
     * Returns the interval: once a day.
     *
     * @return positive-int The interval in seconds.
     */
    public function intervalSeconds(): int
    {
        return self::DAY;
    }
    /**
     * Removes every expired entry, batch by batch.
     *
     * @throws \RuntimeException If the store fails; the entries removed so far stay removed.
     */
    public function run(): void
    {
        do {
            $removed = $this->store->removeExpired(self::BATCH);
        } while ($removed === self::BATCH);
    }
}

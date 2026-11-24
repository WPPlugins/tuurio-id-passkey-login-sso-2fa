<?php

/**
 * The periodic task that deletes log entries after their period and makes e-mail addresses in them
 * unrecognisable earlier.
 *
 * Use cases UC-26 and UC-40. Requirement ANF-KERN-631 (entries are deleted automatically after the
 * period; e-mail addresses in them are made unrecognisable earlier; table "Fristen Block 6b": the log is
 * kept 90 days, e-mail addresses in it 30 days).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Runs once a day through {@see \TuurioId\Core\Binding\Api\PeriodicTasks}.
 *
 * Why once a day: an entry then stays at most one day longer than its period, and the binding's storage
 * is touched rarely. The task removes the addresses before it deletes, so an entry whose address period
 * has passed never keeps its address because a deletion failed. A failing storage throws; the periodic
 * tasks log the failure and run the task again at the next interval.
 *
 * Example:
 *
 * ```php
 * $tasks = new PeriodicTasks([new AuditRetention($auditLog, $clock), ...], $durable, $shortLived, $clock, $logger);
 * ```
 */
final class AuditRetention implements PeriodicTask
{
    /**
     * How long an entry is kept, in days (table "Fristen Block 6b").
     */
    public const KEEP_DAYS = 90;
    /**
     * How long an e-mail address in an entry is kept, in days (table "Fristen Block 6b").
     */
    public const EMAIL_DAYS = 30;
    /**
     * The task's name.
     */
    public const NAME = 'audit-retention';
    /**
     * Seconds in a day.
     */
    private const DAY = 86400;
    /**
     * Creates the task.
     *
     * @param AuditLog $log   The binding's log storage.
     * @param Clock    $clock The binding's clock.
     */
    public function __construct(private readonly AuditLog $log, private readonly Clock $clock)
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
     * Returns the interval.
     *
     * @return positive-int One day in seconds.
     */
    public function intervalSeconds(): int
    {
        return self::DAY;
    }
    /**
     * Makes old e-mail addresses unrecognisable, then deletes old entries.
     *
     * @throws \RuntimeException If the binding's storage fails.
     */
    public function run(): void
    {
        $now = $this->clock->now();
        $this->log->forgetEmailsBefore($now - self::EMAIL_DAYS * self::DAY);
        $this->log->deleteBefore($now - self::KEEP_DAYS * self::DAY);
    }
}

<?php

/**
 * A task of a core module that runs at regular intervals without a visitor.
 *
 * Use cases UC-03, UC-30 and UC-26. Requirements ANF-KERN-623 (checks D1 to D4, D6, D11 every 60 minutes,
 * D12 every 24 hours), ANF-KERN-505 (reminders of an incident), ANF-KERN-137 (completed and expired
 * operations are deleted), ANF-KERN-631 (log entries and addresses in them are forgotten after their
 * period) and ANF-KERN-634 (3) (cases found during operation are reported), and the service
 * "trigger the regular run of the checks (the system's scheduler)" of the baseline's list of host services
 * (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the core's modules; {@see PeriodicTasks} runs them when they are due.
 */
interface PeriodicTask
{
    /**
     * Returns the task's name, which stays the same across versions.
     *
     * @return string A name that matches {@see PeriodicTasks::NAME_PATTERN}.
     */
    public function name(): string;
    /**
     * Returns how often the task runs.
     *
     * @return positive-int The interval in seconds; the task runs at most once per interval.
     */
    public function intervalSeconds(): int;
    /**
     * Runs the task once.
     *
     * @throws \RuntimeException If the task could not finish; it runs again at its next interval.
     */
    public function run(): void;
}

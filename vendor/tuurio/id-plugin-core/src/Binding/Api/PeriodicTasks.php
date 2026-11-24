<?php

/**
 * The one entry point the system binding's scheduler calls, which runs the core's periodic tasks when
 * they are due.
 *
 * Use cases UC-03, UC-30 and UC-26. Requirements ANF-KERN-623 (checks run regularly without the
 * diagnosis being called), ANF-KERN-505, ANF-KERN-137, ANF-KERN-631 and ANF-KERN-634 (3) (tasks with
 * their own intervals), ANF-KERN-136 (two runs at the same moment do not run a task twice) and the
 * service "trigger the regular run of the checks (the system's scheduler)" of the baseline's list of host
 * services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * Runs every task whose interval has passed since its last start.
 *
 * The binding calls {@see self::run()} from the host's scheduler at least every
 * {@see self::CALL_INTERVAL_SECONDS}; calling it more often is harmless. A task is due when its interval
 * has passed since its last start; its start is noted in the durable store before it runs, so a task
 * that fails waits for its next interval instead of running on every call. A short-lived marker per
 * task lets only one of two overlapping calls run it. A failing task, and a store that fails while a
 * task is prepared, are logged and do not stop the other tasks.
 *
 * Example, in the binding's handler of the host's scheduler:
 *
 * ```php
 * $periodicTasks->run();
 * ```
 */
final class PeriodicTasks
{
    /**
     * The longest time between two calls of {@see self::run()} the binding allows.
     */
    public const CALL_INTERVAL_SECONDS = 900;
    /**
     * Pattern of a task's name.
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_.-]{0,63}$/D';
    /**
     * Collection of the durable store that holds the last start of each task.
     */
    public const COLLECTION = 'periodic-tasks';
    /**
     * Seconds a run marker of a task lasts, so that a run that crashed blocks the task no longer.
     */
    private const MARKER_SECONDS = 600;
    /**
     * The log, guarded so that a failing log changes no run.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the entry point.
     *
     * @param list<PeriodicTask> $tasks   The tasks of the core's modules; each name once.
     * @param DurableStore       $durable Holds the last start of each task.
     * @param ShortLivedStore    $markers Holds the marker of a running task.
     * @param Clock              $clock   The current time.
     * @param LoggerInterface    $logger  The binding's log.
     *
     * @throws \InvalidArgumentException If a name does not match {@see self::NAME_PATTERN} or is used
     *                                   twice.
     */
    public function __construct(private readonly array $tasks, private readonly \TuurioId\Core\Binding\Api\DurableStore $durable, private readonly \TuurioId\Core\Binding\Api\ShortLivedStore $markers, private readonly Clock $clock, LoggerInterface $logger)
    {
        $names = array_map(static fn(\TuurioId\Core\Binding\Api\PeriodicTask $task): string => $task->name(), $tasks);
        foreach ($names as $name) {
            if (preg_match(self::NAME_PATTERN, $name) !== 1) {
                throw new \InvalidArgumentException('A periodic task has a name of another form');
            }
        }
        if (count(array_unique($names)) !== count($names)) {
            throw new \InvalidArgumentException('Two periodic tasks have the same name');
        }
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Runs every task that is due.
     *
     * @return list<string> The names of the tasks that ran, whether they finished or not.
     *
     * @phpstan-impure
     */
    public function run(): array
    {
        $ran = [];
        foreach ($this->tasks as $task) {
            $name = $task->name();
            $marker = 'tuurio-id:periodic:' . $name;
            $marked = \false;
            try {
                $now = $this->clock->now();
                $last = $this->durable->get(self::COLLECTION, $name);
                if ($last !== null && (int) $last->value + $task->intervalSeconds() > $now) {
                    continue;
                }
                $marked = $this->markers->add($marker, (string) $now, self::MARKER_SECONDS);
                if (!$marked || !$this->noteStart($name, $last, $now)) {
                    continue;
                }
                $ran[] = $name;
                $task->run();
            } catch (\Throwable $failure) {
                $this->logger->error('tuurio-id.periodic-task.failed', ['task' => $name, 'failure' => $failure::class]);
            } finally {
                if ($marked) {
                    $this->release($marker);
                }
            }
        }
        return $ran;
    }
    /**
     * Removes the marker of a task; a store that fails leaves it to expire.
     *
     * @param string $marker The marker's key.
     */
    private function release(string $marker): void
    {
        try {
            $this->markers->delete($marker);
        } catch (\Throwable) {
            // The marker expires after MARKER_SECONDS; the next interval runs the task again.
        }
    }
    /**
     * Notes the start of a task, only if no other run noted one since it was read.
     *
     * @param string            $name The task's name.
     * @param DurableEntry|null $last The last start as read before.
     * @param int               $now  The start.
     *
     * @return bool True if this run noted the start and may run the task.
     */
    private function noteStart(string $name, ?\TuurioId\Core\Binding\Api\DurableEntry $last, int $now): bool
    {
        if ($last === null) {
            return $this->durable->add(self::COLLECTION, $name, (string) $now, null);
        }
        return $this->durable->replace(self::COLLECTION, $name, $last->value, (string) $now, null);
    }
}

<?php

/**
 * The one entry point the system binding's scheduler calls, which runs the core's periodic tasks when
 * they are due.
 *
 * Use cases UC-03, UC-30 and UC-26. Requirements ANF-KERN-623 (checks run regularly without the
 * diagnosis being called), ANF-KERN-505, ANF-KERN-137, ANF-KERN-631 and ANF-KERN-634 (3) (tasks with
 * their own intervals), ANF-KERN-136 (two runs at the same moment do not run a task twice), ANF-KERN-730
 * (the binding names the interval of its scheduler; the core tells when each task last ran and whether
 * the scheduler is overdue, and a request of the website catches up) and the service "trigger the
 * regular run of the checks (the system's scheduler)" of the baseline's list of host services
 * (`03_Anforderungen-Plugin-Kern.md`).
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
 * The binding calls {@see self::run()} from the host's scheduler at the interval it names when it
 * creates this object, at most {@see self::MAX_CALL_INTERVAL_SECONDS}; calling it more often is
 * harmless. It also calls {@see self::onRequest()} on every request of the website: that call runs the
 * tasks whose own interval is shorter than the scheduler's, so a period of 15 minutes is kept on a host
 * whose scheduler runs hourly, and it runs every due task once the scheduler is overdue by more than
 * {@see self::OVERDUE_INTERVALS} of its intervals. No period depends on the scheduler alone: every
 * operation checks its own period when it is used (ANF-KERN-136). {@see self::state()} answers for the
 * diagnosis when the scheduler last called and when each task last started.
 *
 * A task is due when its interval has passed since its last start; its start is noted in the durable
 * store before it runs, so a task that fails waits for its next interval instead of running on every
 * call. A short-lived marker per task lets only one of two overlapping calls run it. A failing task,
 * and a store that fails while a task is prepared, are logged and do not stop the other tasks.
 *
 * Example, in the binding's handler of the host's scheduler:
 *
 * ```php
 * $periodicTasks->run();
 * ```
 *
 * And in its handler of every request of the website:
 *
 * ```php
 * $periodicTasks->onRequest();
 * ```
 */
final class PeriodicTasks
{
    /**
     * The interval of the scheduler's calls of {@see self::run()} for a binding that names none.
     */
    public const CALL_INTERVAL_SECONDS = 900;
    /**
     * The shortest interval a binding may name.
     */
    public const MIN_CALL_INTERVAL_SECONDS = 60;
    /**
     * The longest interval a binding may name: the 60 minutes of the regular checks (ANF-KERN-623).
     */
    public const MAX_CALL_INTERVAL_SECONDS = 3600;
    /**
     * After more than this many intervals without a call the scheduler is overdue (ANF-KERN-730).
     */
    public const OVERDUE_INTERVALS = 2;
    /**
     * Pattern of a task's name.
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_.-]{0,63}$/D';
    /**
     * Collection of the durable store that holds the last start of each task.
     */
    public const COLLECTION = 'periodic-tasks';
    /**
     * Collection of the durable store that holds the last call of the scheduler.
     */
    public const CALLS_COLLECTION = 'periodic-calls';
    /**
     * Key of the last call of the scheduler in {@see self::CALLS_COLLECTION}.
     */
    public const SCHEDULER_KEY = 'scheduler';
    /**
     * Seconds between two looks of {@see self::onRequest()} at the tasks, so that the requests of the
     * website read the stores at most once in this time.
     */
    public const REQUEST_LOOK_SECONDS = 60;
    /**
     * Key of the marker that spaces the looks of {@see self::onRequest()}.
     */
    private const REQUEST_MARKER = 'tuurio-id:periodic:request';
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
     * @param int                $callIntervalSeconds The interval at which the host's scheduler calls
     *                                    {@see self::run()}, from {@see self::MIN_CALL_INTERVAL_SECONDS}
     *                                    to {@see self::MAX_CALL_INTERVAL_SECONDS} (ANF-KERN-730).
     *
     * @throws \InvalidArgumentException If a name does not match {@see self::NAME_PATTERN} or is used
     *                                   twice, or the interval is outside its bounds.
     */
    public function __construct(private readonly array $tasks, private readonly \TuurioId\Core\Binding\Api\DurableStore $durable, private readonly \TuurioId\Core\Binding\Api\ShortLivedStore $markers, private readonly Clock $clock, LoggerInterface $logger, private readonly int $callIntervalSeconds = self::CALL_INTERVAL_SECONDS)
    {
        if ($callIntervalSeconds < self::MIN_CALL_INTERVAL_SECONDS || $callIntervalSeconds > self::MAX_CALL_INTERVAL_SECONDS) {
            throw new \InvalidArgumentException('The interval of the scheduler is outside its bounds');
        }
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
     * Runs every task that is due; called by the host's scheduler.
     *
     * The call itself is noted first, so that {@see self::state()} can tell whether the scheduler is
     * overdue; a store that fails there is logged and keeps no task from running.
     *
     * @return list<string> The names of the tasks that ran, whether they finished or not.
     *
     * @phpstan-impure
     */
    public function run(): array
    {
        try {
            $this->durable->put(self::CALLS_COLLECTION, self::SCHEDULER_KEY, (string) $this->clock->now(), null);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.periodic-task.failed', ['task' => self::SCHEDULER_KEY, 'failure' => $failure::class]);
        }
        return $this->runDue(static fn(\TuurioId\Core\Binding\Api\PeriodicTask $task): bool => \true);
    }
    /**
     * Catches up on a request of the website; called by the binding on every request (ANF-KERN-730).
     *
     * At most once per {@see self::REQUEST_LOOK_SECONDS} it looks at the tasks. It runs the due tasks
     * whose own interval is shorter than the scheduler's, and every due task while the scheduler is
     * overdue. An installation whose scheduler never called is not overdue at once: the first look
     * notes the time, and the scheduler is overdue only after {@see self::OVERDUE_INTERVALS} intervals
     * from then. The last call of the scheduler stays as noted, so the diagnosis keeps showing an
     * overdue scheduler until it calls again. It never throws: a failing store is logged and the
     * request goes on.
     *
     * @return list<string> The names of the tasks that ran, whether they finished or not.
     *
     * @phpstan-impure
     */
    public function onRequest(): array
    {
        try {
            if (!$this->markers->add(self::REQUEST_MARKER, '1', self::REQUEST_LOOK_SECONDS)) {
                return [];
            }
            $now = $this->clock->now();
            $last = $this->durable->get(self::CALLS_COLLECTION, self::SCHEDULER_KEY);
            if ($last === null) {
                $this->durable->add(self::CALLS_COLLECTION, self::SCHEDULER_KEY, (string) $now, null);
            }
            $overdue = $last !== null && $this->isOverdue((int) $last->value, $now);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.periodic-task.failed', ['task' => self::SCHEDULER_KEY, 'failure' => $failure::class]);
            return [];
        }
        $interval = $this->callIntervalSeconds;
        return $this->runDue(static fn(\TuurioId\Core\Binding\Api\PeriodicTask $task): bool => $overdue || $task->intervalSeconds() < $interval);
    }
    /**
     * Tells when the scheduler last called and when each task last started, without changing anything.
     *
     * @return PeriodicState The state for the diagnosis.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function state(): \TuurioId\Core\Binding\Api\PeriodicState
    {
        $now = $this->clock->now();
        $last = $this->durable->get(self::CALLS_COLLECTION, self::SCHEDULER_KEY);
        $lastCall = $last === null ? null : (int) $last->value;
        $starts = [];
        foreach ($this->tasks as $task) {
            $entry = $this->durable->get(self::COLLECTION, $task->name());
            $starts[$task->name()] = $entry === null ? null : (int) $entry->value;
        }
        return new \TuurioId\Core\Binding\Api\PeriodicState($this->callIntervalSeconds, $lastCall, $lastCall !== null && $this->isOverdue($lastCall, $now), $starts);
    }
    /**
     * Tells whether the scheduler is overdue: more than {@see self::OVERDUE_INTERVALS} of its intervals
     * passed since its last call. The one definition {@see self::onRequest()} and {@see self::state()}
     * use.
     *
     * @param int $lastCall The last call, or the first look of a request without one.
     * @param int $now      The current time.
     *
     * @return bool True if it is overdue.
     */
    private function isOverdue(int $lastCall, int $now): bool
    {
        return $now - $lastCall > self::OVERDUE_INTERVALS * $this->callIntervalSeconds;
    }
    /**
     * Runs every due task the filter lets through.
     *
     * @param \Closure(PeriodicTask): bool $wanted Tells whether a task belongs to this run.
     *
     * @return list<string> The names of the tasks that ran, whether they finished or not.
     */
    private function runDue(\Closure $wanted): array
    {
        $ran = [];
        foreach ($this->tasks as $task) {
            if (!$wanted($task)) {
                continue;
            }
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

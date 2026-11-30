<?php

/**
 * The check that the regular checks run on time.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-405 (diagnosis part): the regular checks (ANF-KERN-623)
 * run on the scheduler of WordPress every hour; the diagnosis reports when a run is late by more than
 * two intervals, whether `DISABLE_WP_CRON` is set or not, and recommends a scheduled task of the
 * server (acceptance criterion (2): after three intervals without a run the delay is reported).
 * ANF-KERN-730: the core keeps the last call of the scheduler and says whether it is overdue.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\Cron;
/**
 * Measures the delay of the regular checks in three ways and reports the larger one.
 *
 * The core's own record of the scheduler's last call
 * ({@see \TuurioId\Core\Binding\Api\PeriodicTasks::state()}) is the measure every system shares; a
 * run a request caught up with does not count there, so it shows an overdue scheduler until the
 * scheduler itself calls again.
 * The time since the last run, from {@see Cron::state()}, shows a delay whenever the checks did not
 * run, also when the event still stands in the schedule. The next run of the hook in the scheduler
 * of WordPress shows a delay that the last run no longer shows: when a request has just caught up an
 * overdue run ({@see Cron::catch_up()}), the last run is fresh, but the scheduled event stays overdue
 * until the scheduler itself runs. No event in the schedule is an error of its own.
 */
final class PeriodicChecksCheck implements HostDiagnosisCheck
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-405';
    /**
     * Hook of the regular checks.
     */
    public const HOOK = Cron::HOOK;
    /**
     * Interval of the regular checks in seconds (hourly).
     */
    public const INTERVAL = Cron::INTERVAL;
    /**
     * Number of intervals a run may be overdue before the diagnosis reports an error.
     */
    public const TOLERATED_INTERVALS = 2;
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'scheduler of WordPress';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $next = wp_next_scheduled(self::HOOK);
        $disabled = defined('DISABLE_WP_CRON') && \true === constant('DISABLE_WP_CRON');
        if (\false === $next) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'periodic_checks_not_scheduled', array(), array('scheduled' => 0, 'disable_wp_cron' => (int) $disabled));
        }
        $state = Cron::state();
        $overdue = max(0, time() - $next, $state['late_seconds']);
        $details = array('scheduled' => 1, 'overdue_seconds' => $overdue, 'late_seconds' => $state['late_seconds'], 'disable_wp_cron' => (int) $disabled);
        try {
            $core = CoreServices::instance()->periodic_tasks->state();
            if (null !== $core->lastCall) {
                $details['scheduler_called_seconds_ago'] = max(0, time() - $core->lastCall);
                if ($core->overdue) {
                    // More than two of the scheduler's intervals without its call, by the core's rule.
                    $overdue = max($overdue, time() - $core->lastCall - self::INTERVAL);
                    $details['overdue_seconds'] = $overdue;
                }
            }
        } catch (\RuntimeException $failure) {
            // The store of the core is not readable: the two measures of WordPress still decide.
            unset($failure);
        }
        if (null !== $state['last_run']) {
            $details['last_run_seconds_ago'] = max(0, time() - $state['last_run']);
        }
        if ($overdue > self::TOLERATED_INTERVALS * self::INTERVAL) {
            return new HostCheckOutcome(DiagnosisStatus::Error, $disabled ? 'periodic_checks_overdue_cron_disabled' : 'periodic_checks_overdue', array((string) intdiv($overdue, 60)), $details);
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, $disabled ? 'periodic_checks_ok_cron_disabled' : 'periodic_checks_ok', array(), $details);
    }
    // phpcs:enable
}

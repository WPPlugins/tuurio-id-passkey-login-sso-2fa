<?php

/**
 * The check that the regular checks run on time.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-405 (diagnosis part): the regular checks (ANF-KERN-623)
 * run on the scheduler of WordPress every hour; the diagnosis reports when a run is late by more than
 * two intervals, whether `DISABLE_WP_CRON` is set or not, and recommends a scheduled task of the
 * server (acceptance criterion (2): after three intervals without a run the delay is reported).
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
use TuurioId\WordPress\Cron;
/**
 * Measures the delay of the regular checks in two ways and reports the larger one.
 *
 * The time since the last run, from {@see Cron::state()}, shows a delay whenever the checks did not
 * run, also when the event still stands in the schedule. The next run of the hook in the scheduler
 * of WordPress shows a delay that the last run no longer shows: when a request has just caught up an
 * overdue run ({@see Cron::catch_up()}), the last run is fresh, but the scheduled event stays overdue
 * until the scheduler itself runs. No event in the schedule is an error of its own.
 */
final class PeriodicChecksCheck implements HostDiagnosisCheck
{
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
        if (null !== $state['last_run']) {
            $details['last_run_seconds_ago'] = max(0, time() - $state['last_run']);
        }
        if ($overdue > self::TOLERATED_INTERVALS * self::INTERVAL) {
            return new HostCheckOutcome(DiagnosisStatus::Error, $disabled ? 'periodic_checks_overdue_cron_disabled' : 'periodic_checks_overdue', array((string) intdiv($overdue, 60)), $details);
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, $disabled ? 'periodic_checks_ok_cron_disabled' : 'periodic_checks_ok', array(), $details);
    }
}

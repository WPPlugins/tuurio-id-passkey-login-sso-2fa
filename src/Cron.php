<?php

/**
 * The schedule of the core's periodic tasks and of the clean-up in WordPress.
 *
 * Use cases UC-03, UC-30 and UC-26. Requirements ANF-WP-405 (the periodic checks are scheduled with
 * the scheduler of WordPress, hourly; on every request the plugin looks whether a run is overdue by
 * more than two intervals and then runs it at once, whatever `DISABLE_WP_CRON` says; without visitors
 * and without a scheduled task of the server no check runs, residual risk OP-WP-06), ANF-KERN-623 (the
 * checks run without the diagnosis being called), ANF-WP-414 (the clean-up of expired entries,
 * ended sessions and old log entries) and ANF-KERN-634 (3) (a case of the limits the plugin notices
 * while it runs is reported to the core, which mails the administrators once per case).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\PluginPropertyCheck;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Runs the core's {@see \TuurioId\Core\Binding\Api\PeriodicTasks} and the binding's clean-up from one
 * hourly event of WordPress.
 *
 * WordPress runs a scheduled event only when someone visits the website or when a scheduled task of
 * the server calls `wp-cron.php`; with `DISABLE_WP_CRON` only the latter. Therefore every request
 * also looks at the time of the last run: one read of an option that WordPress loads with all others
 * at the start of the request. When more than {@see self::OVERDUE_INTERVALS} intervals have passed
 * since the last run, the run happens in that request. The core's own markers keep two runs at the
 * same moment from running a task twice (ANF-KERN-136), so a run in the request and one of the
 * scheduler do no harm. The time of the last run is one option per site, like the schedule of
 * WordPress itself.
 *
 * The core knows the interval of this scheduler ({@see self::INTERVAL}) and keeps the last call of the
 * scheduler itself (ANF-KERN-730). A run on time is such a call
 * ({@see \TuurioId\Core\Binding\Api\PeriodicTasks::run()}); a run a request caught up with is not
 * ({@see \TuurioId\Core\Binding\Api\PeriodicTasks::onRequest()}), so the core keeps reporting an
 * overdue scheduler until the scheduler itself calls again. The option of the site stays beside it,
 * because the binding's own parts of a run belong to one site of a network and the core's tasks to the
 * installation.
 */
final class Cron
{
    /**
     * The event of the periodic checks (shared name of the binding).
     */
    public const HOOK = 'tuurio_id_periodic';
    /**
     * Seconds between two scheduled runs: WordPress's schedule `hourly` (ANF-WP-405).
     */
    public const INTERVAL = 3600;
    /**
     * Option with the start of the last run as a Unix timestamp.
     */
    public const LAST_RUN_OPTION = 'tuurio_id_periodic_last_run';
    /**
     * Group under which the option {@see self::LAST_RUN_OPTION} is registered (ANF-WP-410 (3)).
     */
    public const OPTION_GROUP = 'tuurio_id_internal';
    /**
     * Number of intervals after which a request runs the checks itself (ANF-WP-405).
     *
     * [Derived:] counted from the last run, so after three intervals without a run, the case of the
     * acceptance criterion (2), the next request runs them.
     */
    public const OVERDUE_INTERVALS = 2;
    /**
     * The limit "the regular checks do not run" (ANF-WP-405, residual risk OP-WP-06).
     */
    public const CASE_NO_SCHEDULER = 'GR-04';
    /**
     * The limit "another plugin offers its own way to sign in" (ANF-WP-207).
     */
    public const CASE_OTHER_SIGN_IN = 'GR-05';
    /**
     * True while the run of this request is one a request caught up with, not one on time.
     *
     * @var bool
     */
    private static bool $late = \false;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the event's handler, the look at every request and the registration of the option.
     */
    public static function register(): void
    {
        add_action(self::HOOK, array(self::class, 'run'));
        add_action('wp_loaded', array(self::class, 'catch_up'));
        add_action('init', array(self::class, 'register_option'));
    }
    /**
     * Registers the option with the time of the last run with its clean-up (ANF-WP-410 (3)).
     */
    public static function register_option(): void
    {
        register_setting(self::OPTION_GROUP, self::LAST_RUN_OPTION, array('type' => 'integer', 'sanitize_callback' => 'absint', 'show_in_rest' => \false));
    }
    /**
     * Schedules the hourly event unless it is scheduled.
     */
    public static function schedule(): void
    {
        if (\false === wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time(), 'hourly', self::HOOK);
        }
    }
    /**
     * Removes the event from the schedule.
     */
    public static function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }
    /**
     * Runs the checks in this request if they are overdue, and hands every request to the core's
     * request hook; hooked into `wp_loaded`.
     *
     * A site without a recorded run records the current time and waits, because its schedule was
     * just set up; from then on the rule of {@see self::OVERDUE_INTERVALS} applies. Independently of
     * that, the core looks at its own tasks on every request (at most once a minute) and runs those
     * whose interval is shorter than the scheduler's as soon as they are due, for example the
     * two-person approval and the emergency access every 15 minutes (ANF-KERN-730).
     */
    public static function catch_up(): void
    {
        $last = get_option(self::LAST_RUN_OPTION);
        $now = time();
        if (!is_numeric($last)) {
            update_option(self::LAST_RUN_OPTION, $now, \true);
            return;
        }
        if ($now - (int) $last > self::OVERDUE_INTERVALS * self::INTERVAL) {
            self::$late = \true;
            try {
                self::run();
            } finally {
                self::$late = \false;
            }
            return;
        }
        self::request_tasks();
    }
    /**
     * Hands the request to the core, which runs its due tasks with a short interval (ANF-KERN-730).
     *
     * The core never throws here; a failure of the plugin's own services is logged with its class
     * only and the request goes on (ANF-KERN-631).
     */
    private static function request_tasks(): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->periodic_tasks->onRequest();
        } catch (\Throwable $failure) {
            self::failed('periodic_tasks', $failure);
        }
    }
    /**
     * Runs the core's due tasks and the clean-up; the handler of {@see self::HOOK}.
     *
     * The start is recorded first, so that a run that crashes is not repeated by every following
     * request. A failing part does not stop the other one and is logged with its class only
     * (ANF-KERN-631).
     */
    public static function run(): void
    {
        update_option(self::LAST_RUN_OPTION, time(), \true);
        try {
            if (self::$late) {
                // Caught up by a request: the core runs what is due without counting it as a call of the
                // scheduler (ANF-KERN-730).
                \TuurioId\WordPress\CoreServices::instance()->periodic_tasks->onRequest();
            } else {
                \TuurioId\WordPress\CoreServices::instance()->periodic_tasks->run();
            }
        } catch (\Throwable $failure) {
            self::failed('periodic_tasks', $failure);
        }
        try {
            \TuurioId\WordPress\Plugin::clean_up();
        } catch (\Throwable $failure) {
            self::failed('clean_up', $failure);
        }
        try {
            self::report_cases(self::$late);
        } catch (\Throwable $failure) {
            self::failed('residual_risks', $failure);
        }
        try {
            // A plugin that became active without WordPress reporting its activation is mailed here (ANF-WP-211).
            \TuurioId\WordPress\OtherPluginNotices::report();
        } catch (\Throwable $failure) {
            self::failed('other_plugins', $failure);
        }
        try {
            // A second step of another plugin that was switched on since the last look is mailed here (ANF-WP-210).
            \TuurioId\WordPress\SecondStepLock::report();
        } catch (\Throwable $failure) {
            self::failed('second_step_lock', $failure);
        }
        try {
            // The installed versions of the other plugins are compared with the stored ones here (ANF-WP-216).
            \TuurioId\WordPress\OtherPlugins\VersionWatch::look();
        } catch (\Throwable $failure) {
            self::failed('plugin_versions', $failure);
        }
    }
    /**
     * Tells the core which cases of the limits the run noticed and which are over (ANF-KERN-634 (3)).
     *
     * Two cases can be noticed here. A run a request had to catch up with means that the regular
     * checks do not run by themselves; a run on time means they do again. An active plugin with its
     * own way to sign in past the sign-in service is the other case, over once no such plugin is
     * active. The core mails the administrators once per case and again only after the case was over
     * in between, so reporting the same case at every run sends nothing new.
     *
     * Nothing is reported before the website is connected, because there is no sign-in to protect
     * yet. In a network only the main site reports: the store of the cases belongs to the
     * installation, and sites with different plugins would otherwise end and report the same case in
     * turns. A plugin that is active on another site only is therefore not reported here; the
     * diagnosis of that site names it.
     *
     * @param bool $late True if a request caught up with an overdue run.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    private static function report_cases(bool $late): void
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state() || is_multisite() && !is_main_site()) {
            return;
        }
        $address = home_url('/');
        if ($late) {
            $core->residual_risks->occurred(self::CASE_NO_SCHEDULER, $address);
        } else {
            $core->residual_risks->ended(self::CASE_NO_SCHEDULER);
        }
        $past = (new PluginPropertyCheck(KnownPlugins::SIGN_IN_WAY_PAST, new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR)))->run();
        if (DiagnosisStatus::Ok === $past->status) {
            $core->residual_risks->ended(self::CASE_OTHER_SIGN_IN);
        } else {
            $core->residual_risks->occurred(self::CASE_OTHER_SIGN_IN, $address);
        }
    }
    /**
     * Tells when the checks ran last and how late they are, for the diagnosis (ANF-WP-405).
     *
     * @return array{last_run: int|null, late_seconds: int} The start of the last run, or null if
     *                                                      none is recorded, and the seconds past
     *                                                      the hourly interval; 0 when on time.
     */
    public static function state(): array
    {
        $last = get_option(self::LAST_RUN_OPTION);
        if (!is_numeric($last)) {
            return array('last_run' => null, 'late_seconds' => 0);
        }
        return array('last_run' => (int) $last, 'late_seconds' => max(0, time() - (int) $last - self::INTERVAL));
    }
    /**
     * Logs a part of the run that failed, without its message, which could hold data of a person.
     *
     * @param string     $part    The part: `periodic_tasks`, `clean_up`, `residual_risks`, `other_plugins`, `second_step_lock` or `plugin_versions`.
     * @param \Throwable $failure The failure.
     */
    private static function failed(string $part, \Throwable $failure): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.periodic.failed', array('part' => $part, 'failure' => $failure::class));
        } catch (\Throwable $unlogged) {
            // Nothing else can be done; the next run tries again.
            unset($unlogged);
        }
    }
}

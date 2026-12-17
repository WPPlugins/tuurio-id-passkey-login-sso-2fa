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
 * while it runs is reported to the core, which mails the administrators once per case; a case is over
 * only after seven days without a notice).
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
     * Removes the event from the schedule, in a network from the schedule of every site.
     */
    public static function unschedule(): void
    {
        if (!is_multisite()) {
            wp_clear_scheduled_hook(self::HOOK);
            return;
        }
        // WordPress keeps the schedule per site, and every site a request reached scheduled the event;
        // the deactivation for the network removes it from each site of this network (network review M-6).
        try {
            $sites = \TuurioId\WordPress\NetworkSites::query(array('network_id' => get_current_network_id()));
            $clear = static fn(): bool => \false !== wp_clear_scheduled_hook(self::HOOK);
            if (!$sites->clean(static fn(): bool => \TuurioId\WordPress\NetworkSites::without_switch($clear))) {
                self::failed('unschedule', new \RuntimeException('Incomplete network unscheduling'));
            }
        } catch (\Throwable $failure) {
            self::failed('unschedule', $failure);
        }
    }
    /**
     * Tells whether this site runs the clean-up of the plugin's tables.
     *
     * The tables are shared by every site of a network; the main site cleans them, so that the hourly
     * event of every site does not scan them once more (network review M-6, ANF-WP-414).
     *
     * @return bool True on a single site and on the main site of a network.
     */
    public static function cleans_shared_tables(): bool
    {
        return !is_multisite() || is_main_site();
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
            if (is_multisite()) {
                // A new site can be the first visitor to an already overdue network.
                self::core_tasks(\false);
            }
            return;
        }
        if ($now - (int) $last > self::OVERDUE_INTERVALS * self::INTERVAL) {
            self::$late = \true;
            try {
                self::run();
            } finally {
                self::$late = \false;
            }
            self::postpone($now);
            return;
        }
        self::core_tasks(\false);
    }
    /**
     * Moves an overdue scheduled run to one interval after the run this request caught up with
     * (ANF-WP-405 criterion (2)).
     *
     * The scheduler of WordPress starts its due events later in the same request (`_wp_cron` on
     * `wp_loaded` with priority 20, after this hook with 10) and would otherwise run the checks a second
     * time. That second run would count as on time and end the case of the overdue scheduler at once.
     * An event that is not due yet stays as it is; a missing one is scheduled again. The new event is
     * scheduled before the old one is removed: if another plugin refuses the new one through the filters
     * of the scheduler, the old one stays, the checks run once more and the e-mail still comes once,
     * because the case ends only after days without a notice.
     *
     * @param int $now The start of the run this request caught up with, as a Unix timestamp.
     */
    private static function postpone(int $now): void
    {
        $next = wp_next_scheduled(self::HOOK);
        if (\false !== $next && $next > $now) {
            return;
        }
        if (\true !== wp_schedule_event($now + self::INTERVAL, 'hourly', self::HOOK)) {
            return;
        }
        if (\false !== $next) {
            wp_unschedule_event($next, self::HOOK);
        }
    }
    /**
     * Runs shared tasks on the main site, including when a visit catches up with the scheduler.
     *
     * WordPress switches site options but keeps the request's language. Mail uses the main site's
     * language unless the recipient chose one (ANF-KERN-737). The binding's own checks, timers and
     * the rest of the request stay on the calling site.
     *
     * @param bool $scheduled Only an actual call of the scheduler updates its last call (ANF-KERN-730).
     */
    private static function core_tasks(bool $scheduled): void
    {
        try {
            $core = \TuurioId\WordPress\CoreServices::instance();
            $run = static function () use ($core, $scheduled): void {
                if ($scheduled) {
                    $core->periodic_tasks->run();
                } else {
                    $core->periodic_tasks->onRequest();
                }
            };
            if (!is_multisite()) {
                $run();
                return;
            }
            self::network_tasks($core, $run);
        } catch (\Throwable $failure) {
            self::failed('periodic_tasks', $failure);
        }
    }
    /**
     * Enters the main site only after a task is due and has its marker (ANF-KERN-136, 730, 737).
     *
     * @param CoreServices $core The services that share the store.
     * @param \Closure     $run  The scheduler or the request hook.
     * @phpstan-param \Closure(): void $run
     */
    private static function network_tasks(\TuurioId\WordPress\CoreServices $core, \Closure $run): void
    {
        $depth = self::switch_depth();
        $caller = \TuurioId\WordPress\MailLanguage::current();
        $started = \false;
        $target = null;
        $prepare = static function () use (&$started, &$target): void {
            if (!$started) {
                $started = \true;
                if (!is_main_site()) {
                    switch_to_blog(get_main_site_id());
                }
                $language = get_option('WPLANG');
                if (\false === $language) {
                    $language = get_site_option('WPLANG');
                }
                $language = is_string($language) && '' !== $language ? $language : 'en_US';
                switch_to_locale($language);
                $target = $language;
            }
            // A refused or interrupted switch must not count as a start, even for later tasks.
            if (!is_main_site() || null === $target || determine_locale() !== $target) {
                throw new \RuntimeException('The main site or its language is unavailable');
            }
        };
        try {
            $store = $core->parts->durable;
            if ($store instanceof \TuurioId\WordPress\DurableTable) {
                $store->during_tasks($prepare, $run);
            } else {
                // A replacement store cannot tell the binding when the first task starts.
                $prepare();
                $run();
            }
        } finally {
            if ($started) {
                self::restore_request($depth, $caller);
            }
        }
    }
    /**
     * Restores both switches even when a hook throws on the way back (ANF-KERN-737).
     *
     * A site hook can switch languages, so restore the language last. A hook on either return
     * can push a site back onto the stack. Allow one further pass for that switch, without
     * looping forever if a plugin keeps replacing every site that WordPress pops.
     *
     * @param int          $depth  Number of site switches before the tasks.
     * @param MailLanguage $caller Language before the tasks.
     */
    private static function restore_request(int $depth, \TuurioId\WordPress\MailLanguage $caller): void
    {
        for ($pass = 0; $pass < 2; ++$pass) {
            while (self::switch_depth() > $depth) {
                $before = self::switch_depth();
                try {
                    restore_current_blog();
                } catch (\Throwable $failure) {
                    self::failed('periodic_tasks', $failure);
                }
                if (self::switch_depth() >= $before) {
                    break;
                }
            }
            try {
                $caller->restore();
            } catch (\Throwable $failure) {
                self::failed('periodic_tasks', $failure);
            }
            if (self::switch_depth() <= $depth) {
                return;
            }
        }
        self::failed('periodic_tasks', new \RuntimeException('The calling site could not be restored'));
    }
    /**
     * Counts the switches that belong to the caller, including a request already on a different site.
     *
     * @return int The current depth of the WordPress site stack.
     */
    private static function switch_depth(): int
    {
        $stack = $GLOBALS['_wp_switched_stack'] ?? null;
        return is_array($stack) ? count($stack) : 0;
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
        self::core_tasks(!self::$late);
        try {
            if (self::cleans_shared_tables()) {
                \TuurioId\WordPress\Plugin::clean_up();
            }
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
     * active. The core mails the administrators once per case; a case is over only after seven days
     * without a notice, so reporting the same case at every run sends nothing new, and neither does a
     * quiet website whose checks run on time and late in turns.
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
            // The e-mail lists the plugins with their own way to sign in (ANF-KERN-634 (3)).
            $core->residual_risks->occurred(self::CASE_OTHER_SIGN_IN, $address, array_values(array_filter($past->values, 'is_string')));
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
     * @param string     $part    The part: `unschedule`, `periodic_tasks`, `clean_up`, `residual_risks`, `other_plugins`, `second_step_lock` or `plugin_versions`.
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

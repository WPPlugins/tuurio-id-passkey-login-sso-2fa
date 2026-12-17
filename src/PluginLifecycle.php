<?php

/**
 * Activation, update, deactivation and removal of the plugin in WordPress.
 *
 * Use cases UC-04 and UC-05. Requirements ANF-WP-112 (1) (in a network the plugin can only be
 * activated for the whole network), ANF-KERN-606 (no activation and no update on too old a PHP
 * version, with the version needed), ANF-WP-406 and ANF-KERN-627 (after every change of the version
 * the core's update runs on the first request, completely or not at all; the new version is recorded
 * only after it succeeded), ANF-WP-407 (2) and ANF-KERN-628 (deactivation on every way of WordPress
 * ends the sign-in through Tuurio without delaying or redirecting it), ANF-WP-407 (3) and ANF-KERN-629
 * (removal through `uninstall.php` deletes every piece of the plugin's data), ANF-KERN-630 (the core
 * hears of every activation, also of switching on again) and ANF-KERN-142 with ANF-KERN-204 (the final
 * check of WordPress's own sessions runs exactly once on every way, also when the core failed).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Binding\Api\SessionsLeftCheck;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reports the plugin's life in WordPress to the core through {@see HostEvents}.
 *
 * WordPress runs no activation step when it updates a plugin, so the update of the stored data runs
 * on the first request that loads the new code ({@see self::upgrade()}) (following ANF-WP-406).
 * The installed version is one network option, like the layout of the tables, because the tables
 * and the settings the update takes over exist once per installation (ANF-WP-113). Deactivation and
 * removal never stop: a failure of the core is logged by the core and the step of WordPress goes on
 * (ANF-WP-407: the plugin must not delay the deactivation).
 */
final class PluginLifecycle
{
    /**
     * Network option with the version whose data are in place; written only after a successful
     * update (ANF-WP-406).
     */
    public const VERSION_OPTION = 'tuurio_id_version';
    /**
     * Network option that remembers that the core found the values of the entry points of WordPress
     * taken over (ANF-KERN-607 "Update"), so that a request does not read the settings for it again. The
     * core decides by its own mark; this option only saves the reading.
     */
    public const SYSTEM_ENTRIES_OPTION = 'tuurio_id_system_entries';
    /**
     * File name of the main file, which WordPress and other plugins know the plugin by.
     */
    public const MAIN_FILE_NAME = 'tuurio-id-passkey-login-sso-2fa.php';
    /**
     * Key of the short-lived entry that lets one request run the update at a time.
     *
     * While the update runs it holds `running`; after a failure it holds `failed` until it expires,
     * so that a failing update is tried again after {@see self::UPDATE_LOCK_SECONDS} instead of on
     * every request and every visitor's request writes the same failure to the log.
     */
    public const UPDATE_LOCK = 'tuurio-id:update';
    /**
     * Lifetime of the entry {@see self::UPDATE_LOCK} in seconds (long enough for one run of
     * the update, short enough for a quick new attempt after the cause was fixed).
     */
    public const UPDATE_LOCK_SECONDS = 300;
    /**
     * Prefix of the entries of the short-lived store that say the page of switching off has just locked
     * as an administrator chose; one entry per administrator, `<prefix>:<account ID>`
     * ({@see self::remember_page_choice()}, {@see self::page_choice_key()}).
     */
    public const PAGE_CHOICE = 'tuurio-id:switch-off-chosen';
    /**
     * Lifetime of the entry {@see self::PAGE_CHOICE} in seconds (long enough for the redirect
     * to WordPress's deactivation, short enough that a later deactivation locks again).
     */
    public const PAGE_CHOICE_SECONDS = 300;
    /**
     * Message name of the log entry that reports sessions through Tuurio left after switching off or
     * removing the plugin ({@see SessionsLeft}).
     */
    public const SESSIONS_LEFT = 'tuurio-id.wp.sessions-left';
    /**
     * The hint of that entry: what ends the sessions left (ANF-WP-407 (4)).
     */
    public const SESSIONS_LEFT_HINT = 'Replace the security keys and salts in wp-config.php; that ends every session of WordPress.';
    /**
     * Whether the update failed in this request, so that the notice of {@see self::update_notice()}
     * appears.
     *
     * @var bool
     */
    private static bool $update_failed = \false;
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the notice of a failed update to the administration and the network administration.
     */
    public static function register(): void
    {
        add_action('admin_notices', array(self::class, 'update_notice'));
        add_action('network_admin_notices', array(self::class, 'update_notice'));
    }
    /**
     * Returns the path of the main file.
     *
     * @return string The main file beside the folder `src`, as in the package.
     */
    public static function main_file(): string
    {
        return dirname(__DIR__) . '/' . self::MAIN_FILE_NAME;
    }
    /**
     * Activates the plugin, or refuses with the reasons when it may not be activated.
     *
     * Refused are the activation for a single site of a network (ANF-WP-112 (1)), an activation while
     * another plugin keeps the sessions of WordPress (ANF-WP-301) and every activation the core objects
     * to, for example on a PHP version below 8.2 (ANF-KERN-606). Then the tables are
     * created (ANF-WP-113), the periodic checks scheduled (ANF-WP-405) and the activation reported to
     * the core (ANF-KERN-630), which refuses it if a step did not finish
     * ({@see self::complete_activation()}). Last, the way to the setup is prepared
     * ({@see SetupRedirect::remember()}, ANF-WP-421 (1)). Before the consent in the setup none of these steps
     * connects to anything outside the website (ANF-WP-408).
     *
     * @param bool $network_wide True if the plugin is activated for the whole network.
     */
    public static function activate(bool $network_wide): void
    {
        $events = \TuurioId\WordPress\CoreServices::instance()->host_events;
        $reasons = self::refusals(is_multisite(), $network_wide, $events);
        if (array() !== $reasons) {
            self::refuse($reasons);
        }
        // Without every table nothing of the plugin can work; the activation is refused before anything
        // is scheduled or recorded, and the next one tries again (ANF-WP-113, ANF-KERN-630).
        if (array() !== \TuurioId\WordPress\Schema::install()) {
            self::refuse(array(self::step_failed()));
        }
        \TuurioId\WordPress\Cron::schedule();
        if (!is_string(get_site_option(self::VERSION_OPTION, \false))) {
            update_site_option(self::VERSION_OPTION, \TuurioId\WordPress\Plugin::VERSION);
        }
        self::complete_activation($events);
        // The plugin runs again with WordPress's own store of sessions: a later replacement is mailed anew (ANF-WP-301).
        \TuurioId\WordPress\CoreServices::instance()->session_store_notices->ended(\TuurioId\WordPress\Checks\SessionStoreCheck::CAUSE);
        // The administrator who activated is led to the setup with the next page (ANF-WP-421 (1)).
        \TuurioId\WordPress\SetupRedirect::remember();
    }
    /**
     * Reports the activation to the core, and refuses it if a step did not finish.
     *
     * The core makes the confirmation links and four-eyes requests from before switching off void and
     * ends a guided setup left open (ANF-KERN-630). An activation that stood after such a step failed
     * would let those old operations take effect once the store works again; so it is refused like any
     * other, the periodic checks are taken back, and the next activation tries every step again. The core
     * logs which module did not finish.
     *
     * @param HostEvents $events The core's entry point for the plugin's life.
     */
    public static function complete_activation(HostEvents $events): void
    {
        try {
            $finished = $events->activated();
        } catch (\Throwable $failure) {
            unset($failure);
            $finished = \false;
        }
        if (!$finished) {
            \TuurioId\WordPress\Cron::unschedule();
            self::refuse(array(self::step_failed()));
        }
    }
    /**
     * Returns the reason of an activation refused because one of its steps failed.
     *
     * @return string The reason, translated; not escaped.
     */
    private static function step_failed(): string
    {
        return __('The plugin wasn\'t activated because one of the steps failed. Try again and email wpsupport@tuurio.com if it fails again.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Lists the reasons against an activation.
     *
     * @param bool       $in_network   True if WordPress runs as a network.
     * @param bool       $network_wide True if the plugin is activated for the whole network.
     * @param HostEvents $events       The core's entry point for the plugin's life.
     *
     * @return list<string> Translated sentences; empty if the plugin may be activated.
     */
    public static function refusals(bool $in_network, bool $network_wide, HostEvents $events): array
    {
        if ($in_network && !$network_wide) {
            return array(sprintf(
                /* translators: 1: The name of the product, Tuurio ID. */
                __('In a multisite network, %1$s can only be activated for the whole network. Go to Network Admin → Plugins and click "Network Activate".', 'tuurio-id-passkey-login-sso-2fa'),
                \TuurioId\WordPress\Wording::product()
            ));
        }
        if (\TuurioId\WordPress\Checks\NetworksCheck::several()) {
            return array(sprintf(
                /* translators: 1: The name of the product, Tuurio ID. */
                __('This installation has more than one network, so %1$s can\'t run. It works with one network only.', 'tuurio-id-passkey-login-sso-2fa'),
                \TuurioId\WordPress\Wording::product()
            ));
        }
        if (!\TuurioId\WordPress\SessionHooks::session_store_is_wordpress()) {
            return array(sprintf(
                /* translators: 1: Names of plugins, or the words "another plugin or the theme". 2: The name of the product, Tuurio ID. */
                __('%2$s can\'t run while %1$s stores login sessions instead of WordPress. Turn off session storage there, then reactivate %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
                \TuurioId\WordPress\Checks\SessionStoreCheck::names(new \TuurioId\WordPress\Checks\CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR)),
                \TuurioId\WordPress\Wording::product()
            ));
        }
        try {
            $objections = $events->objectionsToActivation();
        } catch (\RuntimeException $failure) {
            unset($failure);
            return array(__('The plugin couldn\'t check whether it can run on this server, so it wasn\'t activated. Retry and email wpsupport@tuurio.com if it fails again.', 'tuurio-id-passkey-login-sso-2fa'));
        }
        return array_map(static fn(UserMessage $message): string => \TuurioId\WordPress\Wording::text($message), $objections);
    }
    /**
     * Stops the activation and shows the reasons.
     *
     * `wp_die()` ends the request before WordPress marks the plugin as active; in the plugin list it
     * shows the page of WordPress with the reasons, on the command line WP-CLI prints them as an error.
     *
     * @param string[] $reasons The translated reasons.
     *
     * @phpstan-param list<string> $reasons
     *
     * @return never
     */
    public static function refuse(array $reasons): never
    {
        $paragraphs = '';
        foreach ($reasons as $reason) {
            $paragraphs .= '<p>' . esc_html($reason) . '</p>';
        }
        wp_die(wp_kses_post($paragraphs), esc_html(sprintf(
            /* translators: 1: The name of the product, Tuurio ID. */
            __('%1$s was not activated', 'tuurio-id-passkey-login-sso-2fa'),
            \TuurioId\WordPress\Wording::product()
        )), array('back_link' => \true, 'exit' => \true));
    }
    /**
     * Brings tables, schedule and stored data to the current version; hooked into `plugins_loaded`.
     *
     * On a request without a change of the version it costs the two option reads of the layout of
     * the tables and of the version, which WordPress keeps in its cache, the look at the schedule and
     * the read of {@see self::SYSTEM_ENTRIES_OPTION}. A first installation without a recorded version
     * records the current one, because there is nothing to take over. The takeover of the values of
     * WordPress's own entry points follows the update of the stored data and waits while it failed.
     */
    public static function upgrade(): void
    {
        \TuurioId\WordPress\Schema::upgrade();
        \TuurioId\WordPress\Cron::schedule();
        self::$update_failed = \false;
        $stored = get_site_option(self::VERSION_OPTION, '');
        if (\TuurioId\WordPress\Plugin::VERSION !== $stored && (!is_string($stored) || '' === $stored)) {
            update_site_option(self::VERSION_OPTION, \TuurioId\WordPress\Plugin::VERSION);
        } elseif (\TuurioId\WordPress\Plugin::VERSION !== $stored) {
            $services = \TuurioId\WordPress\CoreServices::instance();
            self::$update_failed = !self::update($services->host_events, $services->parts->short_lived, $stored);
        }
        // The takeover reads the data in the form the update of the core left them: only once the
        // current version is recorded, which the update does last. While the update fails, or runs in
        // another request, it waits for a later request.
        if (\TuurioId\WordPress\Plugin::VERSION === get_site_option(self::VERSION_OPTION, '')) {
            self::take_over_system_entries();
        }
    }
    /**
     * Takes the values an earlier version stored for the sign-in page and the registration form of
     * WordPress over into the settings of their site, once (ANF-KERN-607 "Update", ANF-KERN-144 (7)).
     *
     * The takeover hangs on the core's mark, not on the version: it runs also when the stored version is
     * the current one, and on a new installation, where it only sets the mark. Running it again changes
     * nothing. A failure leaves everything as it was, shows administrators the notice of a failed update
     * ({@see self::update_notice()}) and lets the next request try again (ANF-KERN-627).
     */
    private static function take_over_system_entries(): void
    {
        if ('1' === get_site_option(self::SYSTEM_ENTRIES_OPTION, '')) {
            return;
        }
        try {
            $update = \TuurioId\WordPress\CoreServices::instance()->system_entries;
            if ($update->due()) {
                $update->run();
            }
            update_site_option(self::SYSTEM_ENTRIES_OPTION, '1');
        } catch (\RuntimeException $failure) {
            // The core logged the failure; the next request runs the takeover again (ANF-KERN-627).
            unset($failure);
            self::$update_failed = \true;
        }
    }
    /**
     * Runs the core's update from an earlier version and records the new version on success.
     *
     * The core takes the stored data over completely or not at all (ANF-KERN-627); the version is
     * written only afterwards, so a failed or interrupted update runs again. A PHP version the core
     * objects to refuses the update (ANF-KERN-606). One request runs it at a time; a request that
     * finds it running leaves it to that one.
     *
     * @param HostEvents      $events   The core's entry point for the plugin's life.
     * @param ShortLivedStore $store    Holds the entry {@see self::UPDATE_LOCK}.
     * @param string          $previous The version before the update.
     *
     * @return bool False if the update failed or was refused, so that administrators see
     *              {@see UserMessage::UpdateFailed}; true if it succeeded or another request runs it.
     */
    public static function update(HostEvents $events, ShortLivedStore $store, string $previous): bool
    {
        try {
            if (array() !== \TuurioId\WordPress\Schema::missing_tables() || array() !== $events->objectionsToActivation()) {
                return \false;
            }
            if (!$store->add(self::UPDATE_LOCK, 'running', self::UPDATE_LOCK_SECONDS)) {
                return 'failed' !== $store->get(self::UPDATE_LOCK);
            }
        } catch (\RuntimeException $failure) {
            unset($failure);
            return \false;
        }
        $updated = \false;
        try {
            $updated = self::carry_over() && $events->updated($previous) && self::discard_office();
            if ($updated) {
                update_site_option(self::VERSION_OPTION, \TuurioId\WordPress\Plugin::VERSION);
            }
        } finally {
            try {
                if ($updated) {
                    $store->delete(self::UPDATE_LOCK);
                } else {
                    $store->put(self::UPDATE_LOCK, 'failed', self::UPDATE_LOCK_SECONDS);
                }
            } catch (\RuntimeException $failure) {
                // The entry expires by itself after UPDATE_LOCK_SECONDS.
                unset($failure);
            }
        }
        return $updated;
    }
    /**
     * Discards what version 1.0.0 stored for the chosen second administrator and for the confirmation
     * link of a single administrator, and checks whether the four-eyes approval still works
     * (ANF-KERN-627, ANF-KERN-426 (d), ANF-KERN-425).
     *
     * Nothing is carried over: the point "further administrator" follows the accounts and their
     * connections. The tick of the former point is removed with the update's one write of the settings;
     * this step removes the stored entry and the links. An approval that is switched on while no other
     * account can approve is switched off here with its log entry, e-mails and warning.
     *
     * @return bool False if a store failed, so that the update runs again; calling it again is safe.
     */
    private static function discard_office(): bool
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->administrators_update->run();
            return \true;
        } catch (\RuntimeException $failure) {
            unset($failure);
            return \false;
        }
    }
    /**
     * Carries the decisions about other plugins that an earlier version stored under another identifier
     * to the identifier used now (ANF-KERN-627, ANF-WP-217): a decision of an administrator survives the
     * update. It runs before the plugin reports the active plugins again, which forgets every identifier
     * it does not report ({@see OtherPluginNotices::report()} waits for the recorded version).
     *
     * @return bool False if the store failed, so that the update runs again; calling it again is safe.
     */
    private static function carry_over(): bool
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->extension_notices->carryOver(\TuurioId\WordPress\OtherPlugins\Families::earlier_identifiers());
        } catch (\RuntimeException $failure) {
            unset($failure);
            return \false;
        }
        return \true;
    }
    /**
     * Writes the notice of a failed update; hooked into `admin_notices` and `network_admin_notices`.
     *
     * Only accounts that can manage the installation see it: in a network the super admins, who alone
     * change the settings of the installation (ANF-WP-112).
     */
    public static function update_notice(): void
    {
        if (!self::$update_failed || !current_user_can(is_multisite() ? 'manage_network_options' : \TuurioId\WordPress\Plugin::ADMIN_CAPABILITY)) {
            return;
        }
        echo '<div class="notice notice-error"><p>' . esc_html(\TuurioId\WordPress\Wording::text(UserMessage::UpdateFailed)) . '</p></div>';
    }
    /**
     * Tells whether the update failed in this request.
     *
     * @return bool True after a failed or refused update.
     */
    public static function update_failed(): bool
    {
        return self::$update_failed;
    }
    /**
     * Ends the sign-in through Tuurio when the plugin is deactivated, on every way of WordPress.
     *
     * The plugin list, its bulk action and `wp plugin deactivate` all run the deactivation hook
     * through `deactivate_plugins()` (following WordPress 7.1 `wp-admin/includes/plugin.php` and
     * WP-CLI). First the accounts of the core's lock list are locked, unless the plugin's page has just
     * locked as the administrator chose ({@see self::lock_past_page()}); then the core ends every
     * session through Tuurio and sends the administrators its e-mail (ANF-KERN-628); the data stay.
     * Whatever the core reports, every session the plugin marked in WordPress's own sessions is ended
     * there and the result is checked, exactly once: the core runs that check itself before it logs
     * the end of the sign-in ({@see SessionsLeft}), and if the core failed before it got there, the
     * check runs here afterwards ({@see self::end_sessions_left()}), because after the deactivation no
     * code of the plugin runs that could end a session later. What is left is logged. Nothing here
     * writes output, redirects or stops: any output of a failing part is discarded so that WordPress can
     * still send its redirect, and a failure is logged (ANF-WP-407). A failed lock does not keep the
     * sign-in through Tuurio from ending.
     */
    public static function deactivate(): void
    {
        ob_start();
        try {
            $checked = \TuurioId\WordPress\SessionsLeft::runs();
            try {
                \TuurioId\WordPress\Cron::unschedule();
                $core = \TuurioId\WordPress\CoreServices::instance();
                try {
                    // A plugin that switches itself off because another plugin keeps the sessions locks
                    // nobody: the accounts sign in with a password until Tuurio ID is back (ANF-WP-301).
                    if (!\TuurioId\WordPress\SessionStoreSwitch::switching_off()) {
                        self::lock_past_page($core);
                    }
                } catch (\Throwable $failure) {
                    $core->log->error('tuurio-id.wp.lock-at-deactivation-failed', array('error' => $failure::class));
                }
                $core->host_events->deactivated();
            } catch (\Throwable $failure) {
                // The deactivation must go on whatever fails (ANF-WP-407); the core logged the module.
                unset($failure);
            }
            self::end_sessions_left(SessionsLeftCheck::SWITCHED_OFF, $checked);
        } finally {
            ob_end_clean();
        }
    }
    /**
     * Remembers that the plugin's page locked the accounts as the administrator chose, for the
     * deactivation that follows (ANF-KERN-628 (2)).
     *
     * Each administrator has an entry of their own, so that the form of a second administrator does not
     * replace the first one's choice (ANF-KERN-628 (2)).
     *
     * @param ShortLivedStore $store   Holds the entries {@see self::PAGE_CHOICE}.
     * @param int             $user_id The administrator who sent the page's form.
     */
    public static function remember_page_choice(ShortLivedStore $store, int $user_id): void
    {
        if ($user_id > 0) {
            $store->put(self::page_choice_key($user_id), '1', self::PAGE_CHOICE_SECONDS);
        }
    }
    /**
     * Returns the key of an administrator's entry {@see self::PAGE_CHOICE}.
     *
     * @param int $user_id The administrator.
     *
     * @return string The key.
     */
    public static function page_choice_key(int $user_id): string
    {
        return self::PAGE_CHOICE . ':' . $user_id;
    }
    /**
     * Locks the core's whole lock list when the plugin is switched off past its page (ANF-KERN-628
     * (1), (2), ANF-KERN-630 (1), UC-05 steps 1, 2 and 4).
     *
     * Past the page means: the plugin list, its bulk action, the page's own link "Deactivate now"
     * without the lock form, or `wp plugin deactivate`. The core then locks every account of the
     * list with the default "lock" ({@see \TuurioId\Core\Settings\Api\SwitchOff::lockAllAfterDeactivation()}),
     * never the acting administrator; on the command line without `--user` no account acts, and every
     * account of the list is locked. Only when the same administrator sent the page's lock form shortly
     * before ({@see self::remember_page_choice()}) is nothing locked again, so that the accounts chosen
     * to keep stay unlocked; that administrator's own entry is used up, the entries of others stay.
     *
     * @param CoreServices $core The core's services.
     *
     * @throws \RuntimeException If the store or the list of links cannot be read.
     */
    private static function lock_past_page(\TuurioId\WordPress\CoreServices $core): void
    {
        $user = get_current_user_id();
        if ($user > 0 && null !== $core->parts->short_lived->take(self::page_choice_key($user))) {
            return;
        }
        $core->switch_off->lockAllAfterDeactivation($user > 0 ? new AccountRef((string) $user, \TuurioId\WordPress\Plugin::ACCOUNT_POOL) : null);
    }
    /**
     * Deletes every piece of the plugin's data when WordPress removes the plugin; called by
     * `uninstall.php`.
     *
     * The core first ends every session through Tuurio, runs the final check of WordPress's own sessions
     * ({@see SessionsLeft}) and only then deletes (ANF-KERN-629, ANF-KERN-204, ANF-KERN-142). If the core
     * failed before it reached that check, for example because the plugin's table of sessions cannot be
     * read, the check runs here ({@see self::end_sessions_left()}), so that it ran exactly once whatever
     * the core reported. If the core could not finish, also because the check left a session, the data
     * are deleted after that all the same, because after the removal no code of the plugin runs that
     * could finish later. Errors of the database, for example of the log after its
     * table was dropped, are not printed.
     *
     * Limitation: the entry about sessions left is written to the plugin's own log, and deleting the
     * plugin's data deletes that log as well; after a removal the entry is therefore gone. Tuurio offers a
     * website no way to write to its central log.
     */
    public static function uninstall(): void
    {
        global $wpdb;
        $suppressed = $wpdb->suppress_errors(\true);
        try {
            $checked = \TuurioId\WordPress\SessionsLeft::runs();
            $finished = \false;
            try {
                $finished = \TuurioId\WordPress\CoreServices::instance()->host_events->removed();
            } catch (\Throwable $failure) {
                unset($failure);
            }
            self::end_sessions_left(SessionsLeftCheck::REMOVED, $checked);
            if (!$finished) {
                try {
                    \TuurioId\WordPress\DataRemoval::remove_everything();
                } catch (\Throwable $failure) {
                    // The handbook describes how to delete what is left by hand (ANF-KERN-629).
                    unset($failure);
                }
            }
            \TuurioId\WordPress\Cron::unschedule();
        } finally {
            $wpdb->suppress_errors($suppressed);
        }
    }
    /**
     * Runs the final check of WordPress's own sessions if the core did not reach it (ANF-KERN-628,
     * ANF-KERN-629, ANF-KERN-142, ANF-WP-407 (4)).
     *
     * The core runs {@see SessionsLeft} itself when it ends the sign-in through Tuurio. It does not get
     * there if it fails earlier, for example because the plugin's table of sessions cannot be read or
     * the core's services could not be built; WordPress goes on all the same, so the check runs here.
     * One rule for both ways: the check ran exactly once when the way ends, whatever the core
     * reported. Never throws.
     *
     * @param string $why     {@see SessionsLeftCheck::SWITCHED_OFF} or {@see SessionsLeftCheck::REMOVED}.
     * @param int    $checked The value of {@see SessionsLeft::runs()} before the core was called.
     */
    private static function end_sessions_left(string $why, int $checked): void
    {
        if (\TuurioId\WordPress\SessionsLeft::runs() === $checked) {
            (new \TuurioId\WordPress\SessionsLeft())->endSessionsLeft($why);
        }
    }
}

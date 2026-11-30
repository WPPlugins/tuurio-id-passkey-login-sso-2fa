<?php

/**
 * The look at the installed versions of the other plugins that take hold of the sign-in.
 *
 * Use cases UC-04 and UC-WP-002. Requirement ANF-WP-216 (the installed version of every detected
 * plugin is stored at its first detection and compared at the hourly run and after every update of
 * plugins; a version higher than the approved one in its first or second part needs a decision: all
 * administrators get one e-mail per version and a notice with the day to decide by, 14 days later, and
 * a reminder once a week after that day; an update of this plugin that approves the installed version
 * ends notice and reminder; a new version switches nothing off), with ANF-WP-211 (the groups) and
 * ANF-WP-215 (the approved version stands in the plugin's entry).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\HostDiagnosisTexts;
/**
 * Hands the detected plugins with their installed versions to the core, which stores and compares
 * them and mails what is due ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}).
 *
 * When it looks: at every hourly run ({@see \TuurioId\WordPress\Cron::run()}), when WordPress reports
 * that a plugin was activated or deactivated ({@see \TuurioId\WordPress\OtherPluginNotices::changed()}),
 * and right after WordPress updated plugins, themes or itself (`upgrader_process_complete`). An update
 * of this plugin is such an update too, so a list of approved versions that came with it takes
 * effect in the same request or at the next hourly run.
 *
 * Which version needs a decision is the one definition {@see self::pending()}: a known plugin whose
 * entry names an approved version that does not cover the installed one ({@see Versions::covers()}).
 * A plugin whose entry names no approved version yet has no version to be newer than; what is to be
 * decided about it follows from its group, not from its version (ANF-WP-217).
 *
 * Nothing is looked at before the website is connected, because there is no sign-in to protect yet.
 * In a network only the main site looks, as for the other notices about plugins: the store belongs to
 * the installation.
 *
 * The class reads headers of plugin files and writes the core's store. It contacts no other server,
 * and it switches neither another plugin nor the sign-in off.
 *
 * Example: `VersionWatch::look();`
 */
final class VersionWatch
{
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the look after an update.
     */
    public static function register(): void
    {
        add_action('upgrader_process_complete', array(self::class, 'updated'), \PHP_INT_MAX, 0);
    }
    /**
     * Looks after WordPress updated something; a failure is logged and never stops the update.
     *
     * WordPress keeps the headers of the plugins it read in this request and empties that memory only
     * after it reports the update, so the look empties it first and reads the new versions.
     */
    public static function updated(): void
    {
        try {
            if (!function_exists('wp_clean_plugins_cache')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            wp_clean_plugins_cache(\false);
            self::look();
        } catch (\Throwable $failure) {
            try {
                CoreServices::instance()->log->error('tuurio-id.other-plugins.failed', array('failure' => $failure::class));
            } catch (\Throwable $unlogged) {
                // Nothing else can be done; the next hourly run looks again.
                unset($unlogged);
            }
        }
    }
    /**
     * Stores and compares the versions of the detected plugins and sends what is due.
     *
     * @param array<int|string, array{name: string, version: string, approved: string|null, group: string}>|null $found The
     *        detected plugins as {@see Detection::found()} returns them, or null to detect them now.
     *
     * @return array{first: int, reminded: int} How many plugins were mailed for the first time for
     *                                          their version, and how many were reminded of.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function look(?array $found = null): array
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state() || is_multisite() && !is_main_site()) {
            return array('first' => 0, 'reminded' => 0);
        }
        if (null === $found) {
            $detected = \TuurioId\WordPress\OtherPlugins\Detection::found();
            $found = $detected;
        } else {
            $detected = self::detected($found);
        }
        // The same look takes back the decisions the new versions end (ANF-WP-216, ANF-WP-217); a
        // version that has a decision which holds needs none, so it is neither mailed nor reminded of.
        $held = \TuurioId\WordPress\OtherPlugins\Decisions::held($detected);
        $plugins = array();
        foreach ($found as $id => $plugin) {
            $plugins[$id] = array('version' => $plugin['version'], 'pending' => self::pending($plugin) && !isset($held[(string) $id]), 'name' => $plugin['name'], 'approved' => (string) $plugin['approved']);
        }
        return $core->extension_versions->look($plugins, home_url('/'), AdminPages::url(AdminPages::OTHER_PLUGINS), static fn(int $time): string => self::day($time));
    }
    /**
     * Returns plugins handed in as the detection returns them, so that the decisions are read from them
     * instead of a detection of their own.
     *
     * @param array<int|string, array<string, mixed>> $found The plugins handed in.
     *
     * @return array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null
     *         The plugins; null if one of them lacks a value of the detection, so that the decisions
     *         detect the plugins themselves.
     */
    private static function detected(array $found): ?array
    {
        $detected = array();
        foreach ($found as $id => $plugin) {
            $findings = $plugin['findings'] ?? null;
            $approved = $plugin['approved'] ?? null;
            if (!is_array($findings) || !is_string($plugin['name'] ?? null) || !is_string($plugin['text'] ?? null) || !is_string($plugin['group'] ?? null) || !is_string($plugin['version'] ?? null) || !is_string($plugin['rule'] ?? null) || !(null === $approved || is_string($approved))) {
                return null;
            }
            $detected[$id] = array('name' => $plugin['name'], 'text' => $plugin['text'], 'findings' => array_values(array_filter($findings, 'is_string')), 'group' => $plugin['group'], 'version' => $plugin['version'], 'approved' => $approved, 'rule' => $plugin['rule'], 'third_part' => \true === ($plugin['third_part'] ?? \false));
        }
        return $detected;
    }
    /**
     * Tells whether the installed version of a detected plugin needs a decision because of its version.
     *
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{approved: string|null, group: string, ...} $plugin
     *
     * @return bool True for a known plugin with an approved version that does not cover the installed one.
     */
    public static function pending(array $plugin): bool
    {
        return null !== $plugin['approved'] && \TuurioId\WordPress\OtherPlugins\Detection::GROUP_NOT_APPROVED === $plugin['group'];
    }
    /**
     * Returns the sentence that names a plugin, its installed version and the approved one.
     *
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{name: string, version: string, approved: string|null, ...} $plugin
     *
     * @return string The sentence, not escaped.
     */
    public static function sentence(array $plugin): string
    {
        $approved = (string) $plugin['approved'];
        return '' === $plugin['version'] ? HostDiagnosisTexts::text('version_unreadable', array($plugin['name'], $approved)) : HostDiagnosisTexts::text('version_not_approved', array($plugin['name'], $plugin['version'], $approved));
    }
    /**
     * Returns the notices for the administrators: per plugin whose version needs a decision, the
     * sentence and the day to decide by, which stays after that day (ANF-WP-216).
     *
     * The notice follows the state of now, not the stored one: a plugin whose installed version is
     * covered again, for example after an update of this plugin, has none at once. The day comes from
     * the e-mail the core sent; before the first look after a new version there is no day yet, and the
     * notice names the version alone.
     *
     * It runs on every page of the administration, so without plugins handed in it reads only the
     * active known plugins whose entry names an approved version ({@see self::with_approval()}), not
     * the whole detection.
     *
     * @param array<int|string, array{name: string, version: string, approved: string|null, group: string}>|null $found The
     *        detected plugins as {@see Detection::found()} returns them, or null to read them now.
     *
     * @return array<int|string, string> By identifier of the plugin: the text, not escaped.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function notices(?array $found = null): array
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state()) {
            return array();
        }
        $known = null;
        $held = null;
        $notices = array();
        foreach ($found ?? self::with_approval() as $id => $plugin) {
            if (!self::pending($plugin)) {
                continue;
            }
            // A decision that holds for this version ends the notice as it ends the reminder (ANF-WP-216).
            $held ??= \TuurioId\WordPress\OtherPlugins\Decisions::held(null === $found ? null : self::detected($found));
            if (isset($held[(string) $id])) {
                continue;
            }
            $known ??= $core->extension_versions->known();
            $stored = $known[$id] ?? null;
            $deadline = null !== $stored && $stored['version'] === $plugin['version'] ? $stored['deadline'] : null;
            $text = self::sentence($plugin);
            if (null !== $deadline) {
                $text .= ' ' . HostDiagnosisTexts::text($deadline > time() ? 'version_decide_by' : 'version_decision_overdue', array(self::day($deadline)));
            }
            $notices[$id] = $text . ' ' . HostDiagnosisTexts::text('version_nothing_off');
        }
        return $notices;
    }
    /**
     * Returns the active known plugins whose entry names an approved version, with their group.
     *
     * The same rule as {@see Detection::found()} applies to them: the group follows from
     * {@see Versions::covers()}. While no entry names an approved version, nothing is read at all.
     *
     * @return array<string, array{name: string, version: string, approved: string|null, group: string}> By slug.
     */
    private static function with_approval(): array
    {
        $entries = array_filter(\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries(), static fn(array $entry): bool => null !== $entry['approved']);
        if (array() === $entries) {
            return array();
        }
        $plugins = array();
        $versions = null;
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::active() as $slug => $file) {
            if (!isset($entries[$slug])) {
                continue;
            }
            $versions ??= \TuurioId\WordPress\OtherPlugins\Detection::installed_versions();
            $version = $versions[(string) strtok($file, '/')] ?? '';
            $plugins[$slug] = array('name' => $entries[$slug]['name'], 'version' => $version, 'approved' => $entries[$slug]['approved'], 'group' => \TuurioId\WordPress\OtherPlugins\Versions::covers($entries[$slug]['approved'], $version) ? \TuurioId\WordPress\OtherPlugins\Detection::GROUP_APPROVED : \TuurioId\WordPress\OtherPlugins\Detection::GROUP_NOT_APPROVED);
        }
        return $plugins;
    }
    /**
     * Writes a time as a day in the format and time zone of the website.
     *
     * @param int $time The time as a Unix timestamp.
     *
     * @return string The day.
     */
    private static function day(int $time): string
    {
        $format = get_option('date_format');
        $day = wp_date(is_string($format) && '' !== $format ? $format : 'Y-m-d', $time);
        return \false === $day ? gmdate('Y-m-d', $time) : $day;
    }
}

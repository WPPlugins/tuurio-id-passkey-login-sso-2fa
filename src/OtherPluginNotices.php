<?php

/**
 * The e-mail to the administrators when another plugin that can affect the sign-in becomes active.
 *
 * Use case UC-03. Requirements ANF-WP-211 (a plugin of the list of known plugins, or one that hooks
 * into the sign-in of WordPress, is mailed to all administrators when it becomes active: at once on
 * its activation, at the latest at the next hourly run; once per plugin, again only after it was not
 * active in between; several plugins in one e-mail; nothing is refused or switched off) and
 * ANF-WP-106.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\PluginPropertyCheck;
use TuurioId\WordPress\Checks\RegistrationsCheck;
use TuurioId\WordPress\Checks\UnknownPluginsCheck;
use TuurioId\WordPress\OtherPlugins\Families;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\Pages\Markup;
use TuurioId\WordPress\Registrations\RegistrationsSeen;
/**
 * Tells the core which other plugins that can affect the sign-in are active; the core mails the new
 * ones ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
 *
 * The plugins are those of the diagnosis' list (ANF-WP-211): the active plugins of
 * {@see KnownPlugins::PLUGINS}, each with its sentence and next step, and the plugins outside that
 * list that hook into the sign-in of WordPress, with the general sentence. The look happens when
 * WordPress reports that a plugin was activated or deactivated, and at every hourly run
 * ({@see Cron::run()}) for a plugin that becomes active another way, for example through the command
 * line or a changed setting of the other plugin.
 *
 * Nothing is reported before the website is connected, because there is no sign-in to protect yet;
 * the first look after the connection mails the plugins that are active then, in one e-mail. In a
 * network only the main site reports, as for the cases of the limits ({@see Cron}): the store of the
 * mailed plugins belongs to the installation, and sites with different plugins would otherwise
 * forget and report the same plugin in turns.
 *
 * The sentences are in the language of the request that looks, not of each recipient: the binding's
 * sentences about plugins are translated when they are built.
 */
final class OtherPluginNotices
{
    /**
     * The prefix of the identifier of a plugin outside the list of known plugins, in front of its
     * folder, so that it never equals the slug of a known plugin.
     */
    private const UNKNOWN = 'folder:';
    /**
     * Beginning of the identifier of a plugin whose registration is taken over (ANF-WP-211, ANF-WP-511).
     */
    private const TAKEN_OVER = 'registration:';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Adds the look after a plugin was activated or deactivated.
     *
     * WordPress fires `activated_plugin` after it stored the new list of active plugins, so the look sees
     * a plugin activated in this request as active. It fires `deactivated_plugin` before it stores the
     * list, so a plugin deactivated in this request still counts as active until the next look, at the
     * latest at the hourly run.
     */
    public static function register(): void
    {
        add_action('activated_plugin', array(self::class, 'changed'), \PHP_INT_MAX, 0);
        add_action('deactivated_plugin', array(self::class, 'changed'), \PHP_INT_MAX, 0);
    }
    /**
     * Looks after a change of the active plugins; a failure is logged and never stops the change.
     */
    public static function changed(): void
    {
        try {
            self::report();
            \TuurioId\WordPress\SecondStepLock::report();
            \TuurioId\WordPress\OtherPlugins\VersionWatch::look();
        } catch (\Throwable $failure) {
            try {
                \TuurioId\WordPress\CoreServices::instance()->log->error('tuurio-id.other-plugins.failed', array('failure' => $failure::class));
            } catch (\Throwable $unlogged) {
                // Nothing else can be done; the next hourly run looks again.
                unset($unlogged);
            }
        }
    }
    /**
     * Reports the active plugins that can affect the sign-in to the core.
     *
     * @return int How many plugins were mailed now.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function report(): int
    {
        $core = \TuurioId\WordPress\CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state() || is_multisite() && !is_main_site() || !self::updated()) {
            return 0;
        }
        return $core->extension_notices->report(self::mailed(), home_url('/'), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS));
    }
    /**
     * Tells whether the update to this version is done, so that a report does not forget the entries
     * the update still has to carry over ({@see PluginLifecycle::update()}).
     *
     * @return bool True if the recorded version is the current one.
     */
    private static function updated(): bool
    {
        return \TuurioId\WordPress\Plugin::VERSION === get_site_option(\TuurioId\WordPress\PluginLifecycle::VERSION_OPTION, '');
    }
    /**
     * The mail sentence of each finding of a check, by the identifier of the check: what the plugin
     * means for the sign-in and the next step, in the words of a layperson (ANF-WP-211, R-7 of the
     * texts of the e-mails: no sentence of the diagnosis in an e-mail).
     */
    private const MAIL_FINDINGS = array(RegistrationsCheck::ID => 'registration_own', 'WP-210' => 'second_step', 'WP-210-SECOND' => 'second_step', 'WP-210-NOT-ASKED' => 'second_step', 'WP-207' => 'sign_in_way_past', 'WP-204' => 'own_login_form', 'WP-402' => 'headers');
    /**
     * Returns what the e-mail about a measured conflict says per plugin: its name and version, what it means
     * for the sign-in, what to do and whether it needs a decision (ANF-WP-211).
     *
     * The sentences are the e-mail's own (`mail_` keys of {@see HostDiagnosisTexts}), not those of the
     * diagnosis: per finding of a check what it means and what to do; a plugin without a finding by
     * what kind of plugin it is; then its group in words. Where a decision is needed, the next step
     * says to decide on the page of the plugin, which the core links.
     *
     * Every plugin is handed in without an e-mail; a plugin with a measured conflict is handed in a
     * second time, under the key of its conflict ({@see OtherPlugins\Conflicts::mailed_key()}), with one.
     *
     * @return array<string, array{name: string, version: string, meaning: string, next: string, decision: bool, mail: bool}>
     *         By identifier ({@see self::found()}) or key of a conflict.
     */
    public static function mailed(): array
    {
        $detected = \TuurioId\WordPress\OtherPlugins\Detection::found();
        $found = self::found();
        $integrated = self::integrated($found);
        $mailed = array();
        foreach ($found as $id => $plugin) {
            $id = (string) $id;
            $name = $plugin['name'];
            $group = $detected[$id]['group'] ?? null;
            $decision = isset($detected[$id]) && \TuurioId\WordPress\OtherPlugins\Decisions::needs($id, $detected[$id]);
            $meaning = array();
            $next = $decision ? array(\TuurioId\WordPress\HostDiagnosisTexts::text('mail_next_decide')) : array();
            foreach (self::mail_kinds($id, $plugin['findings'], isset($integrated[$id])) as $kind) {
                $meaning[] = \TuurioId\WordPress\HostDiagnosisTexts::text('mail_effect_' . $kind, array($name));
                $next[] = \TuurioId\WordPress\HostDiagnosisTexts::text('mail_next_' . $kind, array($name));
            }
            if (array() === $meaning) {
                $kinds = KnownPlugins::PLUGINS[$id]['kinds'] ?? array();
                $meaning = array_map(static fn(string $kind): string => \TuurioId\WordPress\HostDiagnosisTexts::text('mail_kind_' . $kind, array($name)), $kinds);
            }
            if (null !== $group) {
                $meaning[] = \TuurioId\WordPress\HostDiagnosisTexts::text('mail_group_' . $group);
            }
            $mailed[$id] = array('name' => $name, 'version' => (string) ($detected[$id]['version'] ?? ''), 'meaning' => implode(' ', array_unique($meaning)), 'next' => array() === $next ? \TuurioId\WordPress\HostDiagnosisTexts::text('mail_next_nothing') : implode(' ', array_unique($next)), 'decision' => $decision, 'mail' => \false);
            // The e-mail goes only for a measured conflict, once per kind of conflict (ANF-WP-211): one
            // entry per kind, so that a kind that holds on is not mailed again when another one comes or
            // goes; the core names entries that read the same once. The plugin's own entry above is kept
            // without an e-mail so that its decision stays.
            if ($decision) {
                foreach (\TuurioId\WordPress\OtherPlugins\Conflicts::of($id, $detected[$id]) as $kind) {
                    $mailed[\TuurioId\WordPress\OtherPlugins\Conflicts::mailed_key($id, array($kind))] = array('mail' => \true) + $mailed[$id];
                }
            }
        }
        return $mailed;
    }
    /**
     * Returns the kinds of the mail sentences of a plugin, by its findings.
     *
     * @param string   $id         The identifier of the plugin.
     * @param string[] $findings   The identifiers of the checks with a finding.
     * @param bool     $integrated True if its registration is taken over.
     *
     * @phpstan-param list<string> $findings
     *
     * @return list<string> The kinds, each once; `unknown` for a plugin outside the list without a
     *                      finding; none for a plugin of the list without a finding.
     */
    private static function mail_kinds(string $id, array $findings, bool $integrated): array
    {
        $kinds = $integrated ? array('registration_integrated') : array();
        foreach ($findings as $finding) {
            if (isset(self::MAIL_FINDINGS[$finding]) && !($integrated && 'registration_own' === self::MAIL_FINDINGS[$finding])) {
                $kinds[] = self::MAIL_FINDINGS[$finding];
            }
        }
        if (array() === $kinds && str_starts_with($id, self::UNKNOWN)) {
            $kinds[] = 'unknown';
        }
        return array_values(array_unique($kinds));
    }
    /**
     * Returns the plugins whose registration is taken over, by the identifier {@see self::found()}
     * gives them ({@see self::with_registrations()}).
     *
     * @param array<string, array{name: string, text: string, findings: list<string>}> $found The plugins.
     *
     * @return array<string, true> By identifier.
     */
    private static function integrated(array $found): array
    {
        $integrated = array();
        foreach (array_keys(Families::FOLDERS) as $folder) {
            if (!Families::offered($folder)) {
                continue;
            }
            $slug = KnownPlugins::slug_of_folder($folder);
            $id = null !== $slug && isset($found[$slug]) ? $slug : self::TAKEN_OVER . $folder;
            $integrated[$id] = \true;
        }
        return $integrated;
    }
    /**
     * Returns the active plugins that can affect the sign-in, each with its sentences, for the e-mail.
     *
     * @return array<string, string> By identifier ({@see self::found()}): the sentence that names the
     *                               plugin and says what it does, followed by the next step.
     */
    public static function active(): array
    {
        return array_map(static fn(array $plugin): string => $plugin['text'], self::found());
    }
    /**
     * Returns the findings of each plugin, for the state the core keeps per plugin.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>}> $found The plugins ({@see self::found()}).
     *
     * @return array<string, list<string>> By identifier: the identifiers of the checks with a finding.
     */
    public static function findings(array $found): array
    {
        return array_map(static fn(array $plugin): array => $plugin['findings'], $found);
    }
    /**
     * Returns the active plugins that can affect the sign-in: the one list behind the e-mail about a
     * new plugin and the tab of the settings.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>}> By identifier,
     *         the slug of a known plugin or the folder of another one behind {@see self::UNKNOWN}:
     *         `name` (the plugin's name), `text` (the sentence that names the plugin and says what
     *         it does, followed by the next step) and `findings` (the identifiers of the checks of
     *         the diagnosis in which the plugin is a finding, in the order of
     *         {@see PluginPropertyCheck::PROPERTIES}; none for a plugin that is only listed).
     */
    public static function found(): array
    {
        $owners = new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        $found = array();
        foreach (KnownPlugins::active() as $slug => $file) {
            $name = $owners->name_of_file($file, KnownPlugins::PLUGINS[$slug]['name']);
            $flags = KnownPlugins::flags($slug);
            $findings = array();
            foreach (PluginPropertyCheck::PROPERTIES as $flag => $check) {
                if (in_array($flag, $flags, \true)) {
                    $findings[] = $check[0];
                }
            }
            $found[$slug] = array('name' => $name, 'text' => \TuurioId\WordPress\HostDiagnosisTexts::text('plugin.' . $slug, array($name)) . ' ' . \TuurioId\WordPress\HostDiagnosisTexts::text('plugin_next.' . $slug, array($name)), 'findings' => $findings);
        }
        $unknown = (new UnknownPluginsCheck($owners))->run();
        if (DiagnosisStatus::Ok !== $unknown->status) {
            $folders = $unknown->details['plugins'] ?? array();
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
            $lines = \TuurioId\WordPress\HostDiagnosisTexts::lines($unknown->messageKey, $unknown->values);
            foreach (is_array($folders) ? $folders : array() as $place => $folder) {
                if (isset($lines[$place])) {
                    $found[self::UNKNOWN . (string) $folder] = array('name' => $owners->name((string) $folder), 'text' => $lines[$place], 'findings' => array());
                }
            }
        }
        return self::with_registrations($found, $owners);
    }
    /**
     * Adds the plugins with a registration of their own: a taken-over one with the state of its entry
     * point, another one as a finding "own registration found, not taken over" (ANF-WP-211, ANF-WP-511).
     *
     * A plugin of a taken-over family with an entry of its own keeps the identifier of its entry and
     * gets the sentence of the taken-over registration instead of its entry's sentence; the family
     * gives it no exception from the groups (ANF-WP-215).
     *
     * @param array<string, array{name: string, text: string, findings: list<string>}> $found  The plugins so far.
     * @param CallbackOwners                                                           $owners Finds the plugins behind callbacks.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>}> The plugins.
     */
    private static function with_registrations(array $found, CallbackOwners $owners): array
    {
        foreach (Families::FOLDERS as $folder => $family) {
            if (!Families::offered($folder)) {
                continue;
            }
            $admits = \TuurioId\WordPress\CoreServices::instance()->accounts->settings->autoCreate((string) get_current_blog_id(), Families::ENTRY_POINTS[$family]);
            $slug = KnownPlugins::slug_of_folder($folder);
            $id = null !== $slug && isset($found[$slug]) ? $slug : self::TAKEN_OVER . $folder;
            $name = $found[$id]['name'] ?? $owners->name($folder);
            $found[$id] = array('name' => $name, 'text' => \TuurioId\WordPress\HostDiagnosisTexts::text('registration_taken_over_family', array($name, Markup::text($admits ? UserMessage::SettingEntryAdmit : UserMessage::SettingEntryWait))), 'findings' => $found[$id]['findings'] ?? array());
        }
        $registrations = (new RegistrationsCheck($owners))->run();
        if (DiagnosisStatus::Ok === $registrations->status) {
            return $found;
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
        $lines = \TuurioId\WordPress\HostDiagnosisTexts::lines($registrations->messageKey, $registrations->values);
        $folders = $registrations->details['plugins'] ?? array();
        $counted = RegistrationsSeen::all();
        foreach (is_array($folders) ? $folders : array() as $place => $folder) {
            $slug = KnownPlugins::slug_of_folder((string) $folder);
            $id = null !== $slug && isset($found[$slug]) ? $slug : self::UNKNOWN . (string) $folder;
            // A callback alone is a mark; an account counted past the own creation is a measured
            // conflict (ANF-WP-211).
            $marks = isset($counted[(string) $folder]) ? array(RegistrationsCheck::ID, RegistrationsCheck::ACCOUNTS_ID) : array(RegistrationsCheck::ID);
            if (isset($found[$id])) {
                array_push($found[$id]['findings'], ...$marks);
                continue;
            }
            $found[$id] = array('name' => $owners->name((string) $folder), 'text' => $lines[$place] ?? '', 'findings' => $marks);
        }
        return $found;
    }
}

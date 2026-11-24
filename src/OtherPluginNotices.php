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
        if (SetupState::Connected !== $core->setup->state() || is_multisite() && !is_main_site()) {
            return 0;
        }
        return $core->extension_notices->report(self::mailed(), home_url('/'), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS));
    }
    /**
     * Returns the sentences of the e-mail per plugin: what it does and the next step, its group and,
     * where a decision is needed, the address of its page (ANF-WP-211).
     *
     * @return array<string, string> By identifier ({@see self::found()}).
     */
    public static function mailed(): array
    {
        $detected = \TuurioId\WordPress\OtherPlugins\Detection::found();
        $mailed = array();
        foreach (self::active() as $id => $text) {
            $group = $detected[$id]['group'] ?? null;
            if (null !== $group) {
                $text = trim($text . ' ' . \TuurioId\WordPress\HostDiagnosisTexts::text('mail_group_' . $group));
                if (\TuurioId\WordPress\OtherPlugins\Detection::GROUP_APPROVED !== $group) {
                    $text .= ' ' . \TuurioId\WordPress\HostDiagnosisTexts::text('mail_decide', array(\TuurioId\WordPress\Admin\OtherPluginsScreen::address($id)));
                }
            }
            $mailed[$id] = $text;
        }
        return $mailed;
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
     * @param array<string, array{name: string, text: string, findings: list<string>}> $found  The plugins so far.
     * @param CallbackOwners                                                           $owners Finds the plugins behind callbacks.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>}> The plugins.
     */
    private static function with_registrations(array $found, CallbackOwners $owners): array
    {
        $active = array_filter((array) get_option('active_plugins', array()), 'is_string');
        foreach (Families::FOLDERS as $folder => $family) {
            $file = null;
            foreach ($active as $candidate) {
                if (str_starts_with($candidate, $folder . '/')) {
                    $file = $candidate;
                    break;
                }
            }
            $entry = 'BuddyPress' === $family ? \TuurioId\WordPress\EntryPointList::BUDDYPRESS : \TuurioId\WordPress\EntryPointList::WOOCOMMERCE;
            if (null === $file || !self::entry_taken_over($entry)) {
                continue;
            }
            $admits = \TuurioId\WordPress\CoreServices::instance()->accounts->settings->autoCreate((string) get_current_blog_id(), $entry);
            $name = $owners->name($folder);
            $found[self::TAKEN_OVER . $folder] = array('name' => $name, 'text' => \TuurioId\WordPress\HostDiagnosisTexts::text('registration_taken_over_family', array($name, Markup::text($admits ? UserMessage::SettingEntryAdmit : UserMessage::SettingEntryWait))), 'findings' => array());
        }
        $registrations = (new RegistrationsCheck($owners))->run();
        if (DiagnosisStatus::Ok === $registrations->status) {
            return $found;
        }
        // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
        $lines = \TuurioId\WordPress\HostDiagnosisTexts::lines($registrations->messageKey, $registrations->values);
        $folders = $registrations->details['plugins'] ?? array();
        foreach (is_array($folders) ? $folders : array() as $place => $folder) {
            $slug = KnownPlugins::slug_of_folder((string) $folder);
            $id = null !== $slug && isset($found[$slug]) ? $slug : self::UNKNOWN . (string) $folder;
            if (isset($found[$id])) {
                $found[$id]['findings'][] = RegistrationsCheck::ID;
                continue;
            }
            $found[$id] = array('name' => $owners->name((string) $folder), 'text' => $lines[$place] ?? '', 'findings' => array(RegistrationsCheck::ID));
        }
        return $found;
    }
    /**
     * Tells whether the website reports an entry point now whose accounts the other plugin creates: the
     * plugin offers its registration form.
     *
     * @param string $entry The entry point.
     *
     * @return bool True if it is one of {@see EntryPointList::entryPoints()} with its registration on.
     */
    private static function entry_taken_over(string $entry): bool
    {
        foreach ((new \TuurioId\WordPress\EntryPointList())->entryPoints() as $point) {
            // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The property of the core's object keeps the core's name.
            if ($point->id === $entry && $point->roleByExtension) {
                return \true;
            }
        }
        return \false;
    }
}

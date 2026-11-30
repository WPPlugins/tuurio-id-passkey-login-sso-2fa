<?php

/**
 * The lock of the sign-in through Tuurio while another plugin has a second step of its own switched on.
 *
 * Use cases UC-03 (step 2), UC-01, UC-09 and UC-12. Requirement ANF-WP-210 (while a known plugin has
 * a second step of its own switched on, the sign-in through Tuurio, the setup and the linking of
 * accounts are refused; the person sees a neutral message, the diagnosis reports an error, every
 * administrator sees a notice that names plugin and switch until it is resolved, and the
 * administrators are mailed once per occasion; running sessions through Tuurio and the emergency
 * access stay), with ANF-WP-215 (the switch is the one the plugin's entry names).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SignInBlock;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Answers the one question "is a second step of a known plugin switched on now", for every rule
 * that depends on it.
 *
 * "Switched on" is read fresh at each call at the switch of the website ({@see KnownPlugins::second_step_on()});
 * a plugin without such a switch counts as switched on while it is active. It holds for a plugin whose
 * step hangs on the signal of a completed sign-in and for one whose step hangs on the password check
 * and would not run for a sign-in through Tuurio: both together make no sense, so the operator
 * chooses one.
 *
 * Where the lock takes effect: the core asks it where every flow to Tuurio starts and completes
 * ({@see \TuurioId\Core\Oidc\Api\AuthorizationFlows}), which closes the sign-in, linking the own
 * account, linking again, the test sign-in and a change of the tenant, and leaves the check of a
 * running session and the renewed sign-in for a critical operation free; {@see LinkTable::createLink()}
 * stores no link; {@see Admin\Forms} starts no setup. The emergency access does not pass any of them.
 *
 * A state that cannot be read counts as not locked: nothing is reported that was not read.
 *
 * Example: `if ( ( new SecondStepLock() )->blocked() ) { return; }`
 */
final class SecondStepLock implements SignInBlock
{
    /**
     * Collection of the durable store with one entry per plugin the administrators were mailed about;
     * the entry goes when the plugin's step is off again, so that the next occasion is mailed anew.
     */
    public const COLLECTION = 'second-step-lock';
    /**
     * {@inheritDoc}
     */
    public function blocked(): bool
    {
        return array() !== self::plugins();
    }
    /**
     * Returns the active known plugins with a second step of their own switched on now.
     *
     * Each plugin is read on its own: a plugin whose switch cannot be read counts as not locked, and
     * its failure never hides the lock of another plugin that was read (ANF-WP-210). A name that
     * cannot be read is the name of the list.
     *
     * @return array<string, string> By slug of {@see KnownPlugins::PLUGINS}: the plugin's name as the
     *                               website shows it. Empty also if the active plugins cannot be read.
     */
    public static function plugins(): array
    {
        try {
            $active = KnownPlugins::active();
        } catch (\Throwable) {
            return array();
        }
        $found = array();
        foreach ($active as $slug => $file) {
            try {
                $on = KnownPlugins::second_step_on($slug);
            } catch (\Throwable) {
                $on = \false;
            }
            if ($on) {
                $found[$slug] = self::name($slug, $file);
            }
        }
        return $found;
    }
    /**
     * Returns the name of a locking plugin as the website shows it, or the name of the list.
     *
     * @param string $slug Slug of {@see KnownPlugins::PLUGINS}.
     * @param string $file The plugin's main file relative to the plugin folder.
     *
     * @return string The name, not escaped.
     */
    private static function name(string $slug, string $file): string
    {
        $listed = KnownPlugins::PLUGINS[$slug]['name'];
        try {
            return (new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR))->name_of_file($file, $listed);
        } catch (\Throwable) {
            return $listed;
        }
    }
    /**
     * Returns what the e-mail about the block names per locking plugin: its name and installed version
     * (ANF-WP-210); the core writes the e-mail's sentences and leads to the page of the plugin.
     *
     * @return array<string, array{name: string, version: string}> By slug; the version is an empty text
     *                                                            if it cannot be read.
     */
    public static function mailed(): array
    {
        $mailed = array();
        try {
            $active = KnownPlugins::active();
            $versions = \TuurioId\WordPress\OtherPlugins\Detection::installed_versions();
        } catch (\Throwable) {
            $active = array();
            $versions = array();
        }
        foreach (self::plugins() as $slug => $name) {
            $mailed[$slug] = array('name' => $name, 'version' => (string) ($versions[(string) strtok($active[$slug] ?? '', '/')] ?? ''));
        }
        return $mailed;
    }
    /**
     * Returns the sentence for the administrators, per locking plugin: what is locked, why, and what
     * to do.
     *
     * @return array<string, string> By slug: the sentence, not escaped.
     */
    public static function sentences(): array
    {
        return array_map(static fn(string $name): string => \TuurioId\WordPress\HostDiagnosisTexts::sentence('second_step_lock', array($name)), self::plugins());
    }
    /**
     * Mails the administrators once per occasion; called when the active plugins change and at every
     * hourly run, for a switch of the other plugin that was changed.
     *
     * Nothing is mailed before the website is connected: the setup itself shows the lock then. In a
     * network only the main site reports, as for the other plugins ({@see OtherPluginNotices}).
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
        return $core->sign_in_block_notices->report(self::mailed(), home_url('/'), \TuurioId\WordPress\AdminPages::url(\TuurioId\WordPress\AdminPages::OTHER_PLUGINS));
    }
}

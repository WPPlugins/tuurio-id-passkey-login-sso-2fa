<?php

/**
 * The detection of the other plugins that take hold of the sign-in, each in one of three groups.
 *
 * Use cases UC-03 (step 2) and UC-WP-002. Requirements ANF-WP-211 (detection is always on; every
 * active plugin that is on the list or shows one of the marks is put into one of three groups, every
 * other plugin is left alone and does not appear), ANF-WP-215 (what is known about a plugin comes
 * from its entry), ANF-WP-216 (the installed version against the approved one) and ANF-WP-214 (a
 * plugin that signed an account in past the sign-in service is a mark of its own).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Checks\PasswordLockCheck;
use TuurioId\WordPress\Checks\PasswordLockOverriddenCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
use TuurioId\WordPress\OtherPluginNotices;
use TuurioId\WordPress\SessionsPast;
/**
 * Puts every detected plugin into its group; the one place the groups are decided.
 *
 * The plugins are those of the one list behind the diagnosis, the e-mail and the settings
 * ({@see OtherPluginNotices::found()}), and in addition a plugin that began a session for an account
 * that must use the sign-in service ({@see SessionsPast}), if it is still installed. The groups:
 *
 * - {@see self::GROUP_APPROVED}: a known plugin whose installed version is covered by the approved one
 *   ({@see Versions::covers()});
 * - {@see self::GROUP_NOT_APPROVED}: a known plugin whose installed version is not covered, which
 *   includes every known plugin while its entry names no approved version;
 * - {@see self::GROUP_UNKNOWN}: a plugin without an entry that was recognised by what it does.
 *
 * A plugin whose registration is taken over ({@see Families}) counts as known. There is no setting,
 * filter or constant that switches the detection off: it only reads, and what follows from a group
 * is decided elsewhere (ANF-WP-210, ANF-WP-214, ANF-WP-217).
 *
 * Example: `foreach ( Detection::found() as $id => $plugin ) { echo esc_html( $plugin['name'] ); }`
 */
final class Detection
{
    /**
     * Group (a): known, the installed version is approved.
     */
    public const GROUP_APPROVED = 'approved';
    /**
     * Group (b): known, the installed version is not approved.
     */
    public const GROUP_NOT_APPROVED = 'not-approved';
    /**
     * Group (c): unknown, recognised by what it does.
     */
    public const GROUP_UNKNOWN = 'unknown';
    /**
     * Beginning of the identifier of a plugin outside the list, in front of its folder; the same as
     * {@see OtherPluginNotices} uses.
     */
    public const UNKNOWN = 'folder:';
    /**
     * Beginning of the identifier of a plugin whose registration is taken over, in front of its folder.
     */
    public const TAKEN_OVER = 'registration:';
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the detected plugins with their group.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>
     *         By identifier (the slug of a known plugin, or a folder behind {@see self::UNKNOWN} or
     *         {@see self::TAKEN_OVER}): the name, the sentence on what it does and the next step, the
     *         identifiers of the checks with a finding, the group, the installed version (an empty
     *         text if it cannot be read), the approved version, the fixed rule (a `RULE_` constant of
     *         {@see KnownPlugins}) and whether the installed version is higher than the approved one
     *         only in its third part.
     */
    public static function found(): array
    {
        $versions = self::installed_versions();
        $active = \TuurioId\WordPress\OtherPlugins\KnownPlugins::active();
        $entries = \TuurioId\WordPress\OtherPlugins\KnownPlugins::entries();
        $found = array();
        foreach (OtherPluginNotices::found() as $id => $plugin) {
            $id = (string) $id;
            if (isset($entries[$id])) {
                $approved = $entries[$id]['approved'];
                $rule = $entries[$id]['rule'];
                $version = $versions[(string) strtok($active[$id] ?? '', '/')] ?? '';
                $group = \TuurioId\WordPress\OtherPlugins\Versions::covers($approved, $version) ? self::GROUP_APPROVED : self::GROUP_NOT_APPROVED;
            } elseif (str_starts_with($id, self::TAKEN_OVER)) {
                $approved = null;
                $rule = \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_REGISTRATION;
                $version = $versions[substr($id, strlen(self::TAKEN_OVER))] ?? '';
                $group = self::GROUP_NOT_APPROVED;
            } else {
                $approved = null;
                $rule = \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE;
                $version = $versions[substr($id, strlen(self::UNKNOWN))] ?? '';
                $group = self::GROUP_UNKNOWN;
            }
            $found[$id] = $plugin + array('group' => $group, 'version' => $version, 'approved' => $approved, 'rule' => $rule, 'third_part' => \TuurioId\WordPress\OtherPlugins\Versions::differs_in_third_part($approved, $version));
        }
        return self::with_overridden(self::with_sessions_past($found, $versions));
    }
    /**
     * Adds the mark "let a refused password sign-in through" (ANF-WP-213) to the plugin the lock
     * recorded, a measured conflict ({@see Conflicts}).
     *
     * The lock records the name of the one plugin that hung on `authenticate` after the refusal
     * ({@see PasswordLockCheck::OVERRIDDEN_OPTION}); a record without a name, or with a name no detected
     * plugin carries, names no plugin and stays a case of the diagnosis alone.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $found The plugins so far.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> The plugins.
     */
    private static function with_overridden(array $found): array
    {
        $overridden = get_site_option(PasswordLockCheck::OVERRIDDEN_OPTION, null);
        $name = is_array($overridden) ? $overridden['plugin'] ?? null : null;
        if (!is_string($name) || '' === $name) {
            return $found;
        }
        foreach ($found as $id => $plugin) {
            if ($plugin['name'] === $name && !in_array(PasswordLockOverriddenCheck::ID, $plugin['findings'], \true)) {
                $found[$id]['findings'][] = PasswordLockOverriddenCheck::ID;
            }
        }
        return $found;
    }
    /**
     * Adds the mark "signed an account in past the sign-in service" (ANF-WP-211 (c), ANF-WP-214).
     *
     * A plugin that is already detected gets the finding; an installed plugin that is not gets an
     * entry of the unknown group. A plugin that is no longer installed is left out: there is nothing
     * to decide about it.
     *
     * @param array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> $found    The plugins so far.
     * @param array<string, string>                                                                                                                                           $versions The installed versions by folder.
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> The plugins.
     */
    private static function with_sessions_past(array $found, array $versions): array
    {
        foreach (SessionsPast::incidents() as $incident) {
            $folder = $incident['plugin'];
            if ('' === $folder || !isset($versions[$folder])) {
                continue;
            }
            $slug = \TuurioId\WordPress\OtherPlugins\KnownPlugins::slug_of_folder($folder);
            $id = null !== $slug && isset($found[$slug]) ? $slug : (isset($found[self::TAKEN_OVER . $folder]) ? self::TAKEN_OVER . $folder : self::UNKNOWN . $folder);
            if (!isset($found[$id])) {
                $found[$id] = array('name' => self::names()[$folder] ?? $folder, 'text' => '', 'findings' => array(), 'group' => self::GROUP_UNKNOWN, 'version' => $versions[$folder], 'approved' => null, 'rule' => \TuurioId\WordPress\OtherPlugins\KnownPlugins::RULE_NONE, 'third_part' => \false);
            }
            if (!in_array(SessionsPastCheck::ID, $found[$id]['findings'], \true)) {
                $found[$id]['findings'][] = SessionsPastCheck::ID;
            }
        }
        return $found;
    }
    /**
     * Returns the installed version of every plugin by its folder.
     *
     * @return array<string, string> By folder (the file name without `.php` for a plugin of one file):
     *                               the version of its header, possibly an empty text.
     */
    public static function installed_versions(): array
    {
        $versions = array();
        foreach (self::plugin_headers() as $file => $data) {
            $key = self::folder((string) $file);
            if (!isset($versions[$key]) || '' === $versions[$key]) {
                $versions[$key] = is_string($data['Version'] ?? null) ? $data['Version'] : '';
            }
        }
        return $versions;
    }
    /**
     * Returns the name of every installed plugin by its folder.
     *
     * @return array<string, string> By folder: the name of its header.
     */
    private static function names(): array
    {
        $names = array();
        foreach (self::plugin_headers() as $file => $data) {
            $key = self::folder((string) $file);
            if (!isset($names[$key]) && is_string($data['Name'] ?? null) && '' !== $data['Name']) {
                $names[$key] = $data['Name'];
            }
        }
        return $names;
    }
    /**
     * Returns the headers of the installed plugins as WordPress reads them.
     *
     * @return array<string, array<string, mixed>> By main file, relative to the plugin folder.
     */
    private static function plugin_headers(): array
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        return get_plugins();
    }
    /**
     * Returns the folder of a main file, or its name without `.php` for a plugin of one file.
     *
     * @param string $file The main file, relative to the plugin folder.
     *
     * @return string The folder.
     */
    private static function folder(string $file): string
    {
        $key = (string) strtok($file, '/');
        return str_ends_with($key, '.php') ? substr($key, 0, -4) : $key;
    }
}

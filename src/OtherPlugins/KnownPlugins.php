<?php

/**
 * The list of plugins known to influence the sign-in through Tuurio.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-211 (per known plugin what it influences, whether the
 * combination is tested, what to do; the list kept and tested with every version), ANF-WP-207 (sign-in
 * ways past `authenticate`), ANF-WP-204 (login forms of their own that cannot be made two-step),
 * ANF-WP-210 (3) (plugins that cannot cope with a sign-in through another service), ANF-WP-202 (a cache
 * that ignores `Cache-Control`) and ANF-WP-402 (2) (a firewall that overwrites security headers).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\HostDiagnosisTexts;
use TuurioId\WordPress\Plugin;
/**
 * Holds the known plugins with their main files, category, properties and test state.
 *
 * How the list is kept: every release checks each entry against the plugin's current version on
 * wordpress.org or its vendor (main file, properties) and sets `tested` to true only for a
 * combination a test of the release proves with the real plugin installed; a plugin found in the
 * field that influences the sign-in gets an entry with its texts in {@see HostDiagnosisTexts}
 * (keys `plugin.<slug>` and `plugin_next.<slug>`). A plugin is detected by its main file in the list
 * of active plugins of the site or the network.
 *
 * Every main file, option and key used here is taken from the plugin's own code. The comment above
 * each entry names its source: a path relative to
 * `https://plugins.svn.wordpress.org/<folder>/tags/<version>/` (the version is the stable tag
 * checked), or the vendor's official repository where the plugin is not on wordpress.org. Files of
 * paid editions are listed only where the vendor's public code names them; a paid edition in another
 * folder is named as an unknown plugin if it hangs on a sign-in hook ({@see \TuurioId\WordPress\Checks\PluginsCheck}).
 */
final class KnownPlugins
{
    /**
     * Category: sign-in and second factor, CAPTCHA and lockouts on the login form.
     */
    public const CATEGORY_SIGN_IN = 'sign-in';
    /**
     * Category: the address of the login page and blocked paths.
     */
    public const CATEGORY_LOGIN_ADDRESS = 'login-address';
    /**
     * Category: ways to sign in past `authenticate` (ANF-WP-207).
     */
    public const CATEGORY_SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Category: sessions and cookies.
     */
    public const CATEGORY_SESSIONS = 'sessions';
    /**
     * Category: security headers.
     */
    public const CATEGORY_SECURITY_HEADERS = 'security-headers';
    /**
     * Category: caches.
     */
    public const CATEGORY_CACHE = 'cache';
    /**
     * Category: language prefixes in the addresses.
     */
    public const CATEGORY_LANGUAGE = 'language';
    /**
     * Category: other sign-in services.
     */
    public const CATEGORY_OTHER_SERVICE = 'other-sign-in-service';
    /**
     * Property: offers a way to sign in that does not go through `authenticate` (ANF-WP-207).
     */
    public const SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Property: has a login form of its own the plugin cannot make two-step (ANF-WP-204).
     */
    public const OWN_LOGIN_FORM = 'own-login-form';
    /**
     * Property: cannot cope with a sign-in through another service (ANF-WP-210 (3)).
     */
    public const FOREIGN_SIGN_IN_CONFLICT = 'foreign-sign-in-conflict';
    /**
     * Property: caches pages past the `Cache-Control` header (ANF-WP-202).
     */
    public const IGNORES_CACHE_CONTROL = 'ignores-cache-control';
    /**
     * Property: overwrites the security headers the plugin sets (ANF-WP-402 (2)).
     */
    public const OVERWRITES_HEADERS = 'overwrites-headers';
    /**
     * Property: has a second step of its own switched on that hangs on the signal of a completed
     * sign-in, so that people who sign in through the sign-in service are asked for it as well
     * (ANF-WP-210).
     *
     * A plugin gets it in one of two ways: in its entry of {@see self::PLUGINS}, if it has no switch
     * for the whole website and its second step is on whenever it is active, or through
     * {@see self::flags()}, if a setting of the plugin switches the step. A further plugin is added the
     * same way, with the place in its source that proves it.
     */
    public const SECOND_STEP = 'second-step';
    /**
     * Property: has a second step of its own switched on that hangs on the password check of
     * WordPress. A sign-in through the sign-in service does not pass that check (ANF-WP-203), so the
     * step is not asked for such a sign-in, although the operator switched it on (ANF-WP-210).
     */
    public const SECOND_STEP_NOT_ASKED = 'second-step-not-asked';
    /**
     * Kind: takes part in the sign-in of WordPress (login form, CAPTCHA, lockouts, another service).
     */
    public const KIND_SIGN_IN = 'sign-in';
    /**
     * Kind: a second step of its own.
     */
    public const KIND_SECOND_STEP = 'second-step';
    /**
     * Kind: passkeys of its own.
     */
    public const KIND_OWN_PASSKEYS = 'own-passkeys';
    /**
     * Kind: a registration of its own.
     */
    public const KIND_OWN_REGISTRATION = 'own-registration';
    /**
     * Kind: a way to sign in past the sign-in of WordPress.
     */
    public const KIND_SIGN_IN_WAY_PAST = 'sign-in-way-past';
    /**
     * Kind: remote maintenance, which works through an account of the website.
     */
    public const KIND_REMOTE_MAINTENANCE = 'remote-maintenance';
    /**
     * Kind: changes the address of the login page or the addresses of the website's pages.
     */
    public const KIND_LOGIN_ADDRESS = 'login-address';
    /**
     * Kind: changes sessions or cookies.
     */
    public const KIND_SESSIONS = 'sessions';
    /**
     * Kind: changes response headers.
     */
    public const KIND_HEADERS = 'headers';
    /**
     * Kind: caches pages.
     */
    public const KIND_CACHE = 'cache';
    /**
     * Kind: deletes or locks accounts.
     */
    public const KIND_LOCKS_ACCOUNTS = 'locks-accounts';
    /**
     * Every kind an entry may name (ANF-WP-215).
     */
    public const KINDS = array(self::KIND_SIGN_IN, self::KIND_SECOND_STEP, self::KIND_OWN_PASSKEYS, self::KIND_OWN_REGISTRATION, self::KIND_SIGN_IN_WAY_PAST, self::KIND_REMOTE_MAINTENANCE, self::KIND_LOGIN_ADDRESS, self::KIND_SESSIONS, self::KIND_HEADERS, self::KIND_CACHE, self::KIND_LOCKS_ACCOUNTS);
    /**
     * Fixed rule: none; the plugin is named, and an administrator decides (ANF-WP-217).
     */
    public const RULE_NONE = 'none';
    /**
     * Fixed rule: a hint in the diagnosis with what to do.
     */
    public const RULE_HINT = 'hint';
    /**
     * Fixed rule: its second step locks the sign-in through the sign-in service (ANF-WP-210).
     */
    public const RULE_LOCK = 'lock';
    /**
     * Fixed rule: its registration is taken over (ANF-WP-511).
     */
    public const RULE_REGISTRATION = 'registration';
    /**
     * Every fixed rule an entry may name (ANF-WP-215).
     */
    public const RULES = array(self::RULE_NONE, self::RULE_HINT, self::RULE_LOCK, self::RULE_REGISTRATION);
    /**
     * The known plugins by slug.
     *
     * Every entry has the same form (ANF-WP-215). `files` are main files as WordPress lists them in the
     * option `active_plugins`, the plugin's identifier; `category` groups it in the diagnosis; `flags`
     * are properties that hold whenever the plugin is active (properties that depend on its settings
     * come from {@see self::flags()}); `tested` is true only where a test of this version proves the
     * combination. `kinds` are the ways it takes hold of the sign-in, one or more of the `KIND_`
     * constants; `switches` name, per kind, the switch of the website that turns it on (an empty text:
     * the plugin has no such switch, so it counts as on while it is active); `approved` is the highest
     * version the combination is tested with in operation, or null while there is none (ANF-WP-216);
     * an optional testing record states the newer version under operational review and the date
     * of that status (as_of, YYYY-MM-DD). Omit it when the review ends. It never grants approval;
     * `rule` is its fixed rule, one of the `RULE_` constants; `read` is the version whose source the
     * entry was read from, the state of its check while `approved` is null; `standard` says whether
     * the standard ways of WordPress are enough for it, false for a plugin that needs a development of
     * its own in this building block; `oldest` is the oldest version the diagnosis supports without a
     * warning, or null where the entry names none (ANF-WP-415); `identifiers` are the beginnings of the
     * plugin's hooks, functions, classes, options and tables, the marks in code the check of the
     * building block's boundary searches for (ANF-WP-215, ANF-KERN-728), empty where none was read.
     *
     * No plugin is left out of the detection, the comparison of versions and the decision of an
     * administrator (ANF-WP-215): a plugin is treated in a special way only through its fixed rule
     * and the development of its own that hangs on its entry.
     *
     * @var array<string, array{name: string, files: list<string>, category: string, flags: list<string>, tested: bool, kinds: list<string>, switches: array<string, string>, approved: string|null, testing?: array{version: string, as_of: string}, rule: string, read: string, standard: bool, oldest: string|null, identifiers: list<string>}>
     */
    public const PLUGINS = \TuurioId\WordPress\OtherPlugins\KnownPluginList::PLUGINS;
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the entries of the known plugins, each in the fixed form (ANF-WP-215).
     *
     * For every reader that handles the entries as data: the building block of the other plugins, the
     * documentation and the checks of the form.
     *
     * @return array<string, array{name: string, files: list<string>, category: string, flags: list<string>, tested: bool, kinds: list<string>, switches: array<string, string>, approved: string|null, testing?: array{version: string, as_of: string}, rule: string, read: string, standard: bool, oldest: string|null, identifiers: list<string>}> The entries by slug.
     */
    public static function entries(): array
    {
        return self::PLUGINS;
    }
    /**
     * Returns the known plugins that are active on this site or the whole network.
     *
     * @return array<string, string> The main file found active, by slug.
     */
    public static function active(): array
    {
        $active = self::active_files();
        $found = array();
        foreach (self::PLUGINS as $slug => $plugin) {
            foreach ($plugin['files'] as $file) {
                if (in_array($file, $active, \true)) {
                    $found[$slug] = $file;
                    continue 2;
                }
            }
        }
        return $found;
    }
    /**
     * Returns the main files of the active plugins of this site and, in a network, of the whole network.
     *
     * The files are not checked on disk: a plugin listed active counts, as WordPress loads it.
     *
     * @return list<string> The main files, relative to the plugin folder.
     */
    public static function active_files(): array
    {
        $files = array();
        $site = get_option('active_plugins', array());
        foreach (is_array($site) ? $site : array() as $file) {
            if (is_string($file)) {
                $files[] = $file;
            }
        }
        if (is_multisite()) {
            $network = get_site_option('active_sitewide_plugins', array());
            foreach (array_keys(is_array($network) ? $network : array()) as $file) {
                if (is_string($file)) {
                    $files[] = $file;
                }
            }
        }
        return array_values(array_unique($files));
    }
    /**
     * Returns the properties of a known plugin with its current settings.
     *
     * Three properties depend on the plugin's settings: Really Simple Security cannot cope with a sign-in
     * through another service only while its two-factor step is on (ANF-WP-210 (3)); the Cloudflare
     * plugin lets Cloudflare cache pages past `Cache-Control` only with its setting for Automatic
     * Platform Optimization on (ANF-WP-202); Security Optimizer has a second step of its own only with
     * its setting for two-factor authentication on, and so has Wordfence, whose step hangs on the
     * password check (ANF-WP-210).
     *
     * @param string $slug The plugin's slug, a key of {@see self::PLUGINS}.
     *
     * @return list<string> The properties.
     */
    public static function flags(string $slug): array
    {
        $flags = self::PLUGINS[$slug]['flags'] ?? array();
        if (\true === \TuurioId\WordPress\OtherPlugins\PluginSwitches::read($slug)) {
            $flags[] = \TuurioId\WordPress\OtherPlugins\PluginSwitches::PROPERTIES[$slug];
        }
        return $flags;
    }
    /**
     * Returns the property a known plugin may have whose switch could not be read now.
     *
     * The property itself does not count then ({@see self::flags()}): the lock of the sign-in holds only
     * for a switch read as on. A check of the property reports that it could not run instead of calling
     * the plugin in order (ANF-WP-210, ANF-KERN-621: a check that could not run never counts as in
     * order).
     *
     * @param string $slug The plugin's slug, a key of {@see self::PLUGINS}.
     *
     * @return string|null The property of {@see PluginSwitches::PROPERTIES}, or null if the plugin has no such
     *                     switch or it was read.
     */
    public static function unreadable_flag(string $slug): ?string
    {
        return isset(\TuurioId\WordPress\OtherPlugins\PluginSwitches::PROPERTIES[$slug]) && null === \TuurioId\WordPress\OtherPlugins\PluginSwitches::read($slug) ? \TuurioId\WordPress\OtherPlugins\PluginSwitches::PROPERTIES[$slug] : null;
    }
    /**
     * Tells whether a known plugin has a second step of its own switched on now (ANF-WP-210).
     *
     * The one definition every rule about "a second step of another plugin" uses: the step hangs on
     * the signal of a completed sign-in ({@see self::SECOND_STEP}) or on the password check
     * ({@see self::SECOND_STEP_NOT_ASKED}), or it is the two-factor step of Really Simple Security,
     * which is on with that plugin's switch and then cannot cope with a sign-in through another
     * service. "Switched on" is read at the switch of the website the plugin's entry names; a plugin
     * without such a switch counts as switched on while it is active.
     *
     * @param string $slug The plugin's slug, a key of {@see self::PLUGINS}.
     *
     * @return bool True if its second step is on.
     */
    public static function second_step_on(string $slug): bool
    {
        $flags = self::flags($slug);
        if (in_array(self::SECOND_STEP, $flags, \true) || in_array(self::SECOND_STEP_NOT_ASKED, $flags, \true)) {
            return \true;
        }
        return 'really-simple-security' === $slug && in_array(self::FOREIGN_SIGN_IN_CONFLICT, $flags, \true);
    }
    /**
     * Tells whether a test of this version proves the combination with a known plugin (ANF-WP-211).
     *
     * @param string $slug The plugin's slug.
     *
     * @return bool True if the combination is tested; false for an untested or unknown plugin.
     */
    public static function is_tested(string $slug): bool
    {
        return self::PLUGINS[$slug]['tested'] ?? \false;
    }
    /**
     * Returns the slug of the known plugin a folder in the plugin folder belongs to.
     *
     * @param string $folder The folder (or the file name without `.php` of a plugin of one file).
     *
     * @return string|null The slug, or null if no known plugin lies in that folder.
     */
    public static function slug_of_folder(string $folder): ?string
    {
        foreach (self::PLUGINS as $slug => $plugin) {
            foreach ($plugin['files'] as $file) {
                if (strtok($file, '/') === $folder) {
                    return $slug;
                }
            }
        }
        return null;
    }
}

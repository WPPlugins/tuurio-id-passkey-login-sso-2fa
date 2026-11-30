<?php

/**
 * The decision of an administrator about another plugin: which plugins need one, which have one.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-217 (for every plugin of the groups (b) and (c)
 * an administrator decides, also if its entry has a fixed rule; a plugin of group (a) needs no
 * decision; three ways, "keep both running" only with the confirmed warning, and a fourth for a
 * taken-over registration: the sign-in service is not offered in its forms; every decision is
 * logged and can be changed; the locks of ANF-WP-210 and ANF-WP-214 hold whatever is decided),
 * ANF-WP-211 (the state falls back after a time without the plugin, with a new finding and with a
 * version that is no longer covered) and ANF-WP-216 (an unknown plugin with a decision falls back
 * with every new version).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\ExtensionDecision;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\WordPress\Checks\RegistrationsCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
use TuurioId\WordPress\CoreServices;
/**
 * The one place that says which detected plugins need a decision, which ways each offers, when a
 * decision still covers the installed version, and which warning belongs to a plugin.
 *
 * The core keeps and logs the decisions ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices});
 * this class hands it the plugins as the detection sees them now ({@see Detection::found()}), at every
 * request. Nothing is cached, and a decision switches nothing on or off: what is locked follows from
 * ANF-WP-210 and ANF-WP-214 alone.
 *
 * In a network the decisions belong to the installation and are taken in the network administration.
 *
 * Example: `$open = Decisions::open(); if ( array() !== $open ) { echo count( $open ); }`
 */
final class Decisions
{
    /**
     * The ways every plugin offers, in the order of the page.
     */
    public const WAYS = array(ExtensionDecision::WAY_EXTENSION_OFF, ExtensionDecision::WAY_SERVICE_OFF, ExtensionDecision::WAY_CONTINUE);
    /**
     * The warning for a plugin with a registration of its own.
     */
    public const WARNING_REGISTRATION = 'registration';
    /**
     * The warning for a plugin with a sign-in of its own.
     */
    public const WARNING_SIGN_IN = 'sign-in';
    /**
     * The kinds of an entry that mean a sign-in of the plugin's own.
     */
    private const SIGN_IN_KINDS = array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_SIGN_IN_WAY_PAST, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_PASSKEYS, \TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_REMOTE_MAINTENANCE);
    /**
     * Whether the forms of a family are suspended, as found in this request; by family.
     *
     * @var array<string, bool>
     */
    private static array $suspended = array();
    /**
     * True while {@see self::suspended()} reads the decisions, so that a form hook the detection
     * reaches on its way does not ask again.
     *
     * @var bool
     */
    private static bool $reading = \false;
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the detected plugins that need a decision: those of the groups (b) and (c), and a plugin
     * of group (a) whose registration is taken over now, until an administrator confirmed its entry
     * points (ANF-WP-502 (g), ANF-WP-217).
     *
     * @param array<int|string, array<string, mixed>>|null $found The detected plugins as
     *        {@see Detection::found()} returns them, or null to detect them now.
     *
     * @phpstan-param array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null $found
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> By identifier.
     */
    public static function needing(?array $found = null): array
    {
        $needing = array();
        foreach ($found ?? \TuurioId\WordPress\OtherPlugins\Detection::found() as $id => $plugin) {
            if (self::needs((string) $id, $plugin['group'])) {
                $needing[(string) $id] = $plugin;
            }
        }
        return $needing;
    }
    /**
     * Tells whether a detected plugin needs a decision: the one definition behind the lists, the page
     * of the plugin, the e-mail and the review of the setup (ANF-WP-217, ANF-WP-502 (g)). A plugin of
     * the groups (b) and (c) needs one; a plugin of group (a) only while its registration is taken over
     * and an administrator has not confirmed its entry points ({@see Families::needs_confirmation()}).
     *
     * @param string $id    The identifier of the plugin.
     * @param string $group Its group, one of the groups of {@see Detection}.
     *
     * @return bool True if it needs a decision, whether or not one is held.
     */
    public static function needs(string $id, string $group): bool
    {
        return \TuurioId\WordPress\OtherPlugins\Detection::GROUP_APPROVED !== $group || \TuurioId\WordPress\OtherPlugins\Families::needs_confirmation($id);
    }
    /**
     * Returns the decisions that hold now, by plugin; a decision that no longer holds is taken back
     * and logged by the core.
     *
     * @param array<int|string, array<string, mixed>>|null $found The detected plugins, or null to
     *        detect them now.
     *
     * @phpstan-param array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null $found
     *
     * @return array<string, ExtensionDecision> By identifier of a plugin that needs a decision and has one.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function held(?array $found = null): array
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state()) {
            return array();
        }
        $needing = self::needing($found);
        return array() === $needing ? array() : $core->extension_notices->decisions(self::extensions($needing), self::covers(...));
    }
    /**
     * Returns the plugins that need a decision and have none: "needs your decision".
     *
     * Before the website is connected there is no sign-in to decide about, and nothing is open.
     *
     * @param array<int|string, array<string, mixed>>|null $found The detected plugins, or null to
     *        detect them now.
     *
     * @phpstan-param array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null $found
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> By identifier.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function open(?array $found = null): array
    {
        if (SetupState::Connected !== CoreServices::instance()->setup->state()) {
            return array();
        }
        $found ??= \TuurioId\WordPress\OtherPlugins\Detection::found();
        return array_diff_key(self::needing($found), self::held($found));
    }
    /**
     * Keeps the decision the form of the page of a plugin names.
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the core kept it; false if it refused it, which it logs.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function choose(ServerRequestInterface $request): bool
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state()) {
            return \false;
        }
        self::reset();
        return $core->extension_notices->choose($request, self::extensions(self::needing()));
    }
    /**
     * Returns the ways a plugin offers now.
     *
     * Every plugin offers the three ways of {@see self::WAYS}. A plugin whose registration is taken
     * over ({@see Families}) also offers {@see ExtensionDecision::WAY_SUSPEND}, but only while the
     * own password sign-in for accounts that are not connected is on (ANF-WP-217 (1a)): with it off,
     * an untouched form would create accounts that can never sign in. Because the core takes a
     * decision back whose way is no longer offered, switching the password sign-in off ends the
     * suspension at once and the plugin needs a decision again.
     *
     * @param string $id The identifier of the plugin.
     *
     * @return list<string> The ways, in the order of the page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function ways(string $id): array
    {
        if (null !== \TuurioId\WordPress\OtherPlugins\Families::family_of($id) && CoreServices::instance()->paths->passwordSignInIsOn()) {
            return array(...self::WAYS, ExtensionDecision::WAY_SUSPEND);
        }
        return self::WAYS;
    }
    /**
     * Tells whether the sign-in service is suspended in the forms of a family now (ANF-WP-217 (1a)).
     *
     * The one definition every form hook of a taken-over family asks: an administrator chose the way
     * {@see ExtensionDecision::WAY_SUSPEND} for a plugin of the family, the decision still holds, and
     * the own password sign-in for accounts that are not connected is on. It is found once per
     * request and not stored: switching the password sign-in off ends it with the next request. A
     * store that cannot be read counts as "not suspended", the stricter answer.
     *
     * @param string $family The name of the family, a value of {@see Families::FOLDERS}.
     *
     * @return bool True while the forms of the family stay as the other plugin writes them.
     */
    public static function suspended(string $family): bool
    {
        if (isset(self::$suspended[$family])) {
            return self::$suspended[$family];
        }
        if (self::$reading) {
            return \false;
        }
        self::$reading = \true;
        $found = \false;
        try {
            $core = CoreServices::instance();
            if (SetupState::Connected === $core->setup->state() && $core->paths->passwordSignInIsOn()) {
                foreach (self::held() as $id => $decision) {
                    if (ExtensionDecision::WAY_SUSPEND === $decision->way && \TuurioId\WordPress\OtherPlugins\Families::family_of((string) $id) === $family) {
                        $found = \true;
                    }
                }
            }
        } catch (\RuntimeException) {
            $found = \false;
        } finally {
            self::$reading = \false;
        }
        self::$suspended[$family] = $found;
        return $found;
    }
    /**
     * Forgets what this request found; after a decision, and for tests that run several requests in
     * one process.
     */
    public static function reset(): void
    {
        self::$suspended = array();
    }
    /**
     * Tells whether a decision taken for one version still covers the installed one.
     *
     * For a known plugin, and for one whose registration is taken over, the rule of the approved
     * version applies to the confirmed one ({@see Versions::covers()}): not higher, or higher only in
     * the third part. For an unknown plugin every other version ends the decision (ANF-WP-216); a
     * version that cannot be read covers only itself.
     *
     * @param string $id   The identifier of the plugin.
     * @param string $then The version the decision was taken for.
     * @param string $now  The installed version.
     *
     * @return bool True if the decision still holds for the installed version.
     */
    public static function covers(string $id, string $then, string $now): bool
    {
        if ($then === $now) {
            return \true;
        }
        return !str_starts_with($id, \TuurioId\WordPress\OtherPlugins\Detection::UNKNOWN) && \TuurioId\WordPress\OtherPlugins\Versions::covers($then, $now);
    }
    /**
     * Returns the warnings that belong to a plugin, for the way "keep both running" (ANF-WP-217 (4)).
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{findings: list<string>, ...} $plugin
     *
     * @return list<string> {@see self::WARNING_REGISTRATION} for a plugin with a registration of its
     *                      own, {@see self::WARNING_SIGN_IN} for one with a sign-in of its own; both,
     *                      one or none.
     */
    public static function warnings(string $id, array $plugin): array
    {
        $kinds = \TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$id]['kinds'] ?? array();
        $unknown = str_starts_with($id, \TuurioId\WordPress\OtherPlugins\Detection::UNKNOWN);
        $registration = null !== \TuurioId\WordPress\OtherPlugins\Families::family_of($id) || in_array(RegistrationsCheck::ID, $plugin['findings'], \true) || in_array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::KIND_OWN_REGISTRATION, $kinds, \true);
        $sign_in = $unknown || in_array(SessionsPastCheck::ID, $plugin['findings'], \true) || array() !== array_intersect(self::SIGN_IN_KINDS, $kinds);
        return array_values(array_filter(array($registration ? self::WARNING_REGISTRATION : null, $sign_in ? self::WARNING_SIGN_IN : null)));
    }
    /**
     * Returns the plugins in the form the core takes: findings, installed version and ways.
     *
     * @param array<string, array<string, mixed>> $needing The plugins that need a decision.
     *
     * @phpstan-param array<string, array{findings: list<string>, version: string, ...}> $needing
     *
     * @return array<string, array{findings: list<string>, version: string, ways: list<string>}> By identifier.
     */
    private static function extensions(array $needing): array
    {
        $extensions = array();
        foreach ($needing as $id => $plugin) {
            $extensions[$id] = array('findings' => $plugin['findings'], 'version' => $plugin['version'], 'ways' => self::ways($id));
        }
        return $extensions;
    }
}

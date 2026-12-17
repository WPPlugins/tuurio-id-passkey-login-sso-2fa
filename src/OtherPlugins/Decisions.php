<?php

/**
 * The decision of an administrator about another plugin: which plugins need one, which have one.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-217 (for every plugin with a measured conflict
 * an administrator decides, in whatever group it stands, also if its entry has a fixed rule; a plugin
 * without one needs no decision; three ways, "keep both running" only with the confirmed warning; the
 * confirmation holds for the confirmed conflict; suspending the sign-in service in the forms of a
 * taken-over registration is a setting of the plugin's tab and needs no conflict; every decision is
 * logged and can be changed; the locks of ANF-WP-210 and ANF-WP-214 hold whatever is decided),
 * ANF-WP-211 (a decision ends when the conflict no longer holds; a new conflict asks again) and
 * ANF-WP-216 (a new version alone asks for nothing).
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
     * Returns the detected plugins that need a decision: those with a measured conflict
     * ({@see Conflicts}, ANF-WP-217).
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
            if (self::needs((string) $id, $plugin)) {
                $needing[(string) $id] = $plugin;
            }
        }
        return $needing;
    }
    /**
     * Tells whether a detected plugin needs a decision: the one definition behind the lists, the page
     * of the plugin, the e-mail and the review of the setup (ANF-WP-217). A plugin needs one exactly
     * while it has a measured conflict ({@see Conflicts::has()}), whatever its group.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{findings: list<string>, ...} $plugin
     *
     * @return bool True if it needs a decision, whether or not one is held.
     */
    public static function needs(string $id, array $plugin): bool
    {
        return \TuurioId\WordPress\OtherPlugins\Conflicts::has($id, $plugin);
    }
    /**
     * Returns the detected plugins that can hold a decision: those that need one, and a plugin whose
     * registration is taken over, whose tab offers to suspend the sign-in service in its forms without
     * a conflict (ANF-WP-217 (1a)).
     *
     * @param array<int|string, array<string, mixed>>|null $found The detected plugins, or null to
     *        detect them now.
     *
     * @phpstan-param array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null $found
     *
     * @return array<string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}> By identifier.
     */
    public static function decidable(?array $found = null): array
    {
        $decidable = array();
        foreach ($found ?? \TuurioId\WordPress\OtherPlugins\Detection::found() as $id => $plugin) {
            if (self::needs((string) $id, $plugin) || null !== \TuurioId\WordPress\OtherPlugins\Families::family_of((string) $id)) {
                $decidable[(string) $id] = $plugin;
            }
        }
        return $decidable;
    }
    /**
     * Returns the decisions that hold now, by plugin; a decision that no longer holds, also one of a
     * plugin whose conflict ended, is taken back and logged by the core.
     *
     * @param array<int|string, array<string, mixed>>|null $found The detected plugins, or null to
     *        detect them now.
     *
     * @phpstan-param array<int|string, array{name: string, text: string, findings: list<string>, group: string, version: string, approved: string|null, rule: string, third_part: bool}>|null $found
     *
     * @return array<string, ExtensionDecision> By identifier of a plugin that can hold a decision and has one.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function held(?array $found = null): array
    {
        $core = CoreServices::instance();
        if (SetupState::Connected !== $core->setup->state()) {
            return array();
        }
        $found ??= \TuurioId\WordPress\OtherPlugins\Detection::found();
        // Every detected plugin goes to the core, not only those that can hold a decision now: one
        // whose conflict ended offers no way, so the core takes its decision back at once and it cannot
        // come back with the next conflict (ANF-WP-211, ANF-WP-217 (11)).
        $held = array() === $found ? array() : $core->extension_notices->decisions(self::extensions($found), self::covers(...));
        // A decision "resume" means no decision ({@see self::ways()}).
        $held = array_filter($held, static fn(ExtensionDecision $decision): bool => ExtensionDecision::WAY_RESUME !== $decision->way);
        return array_intersect_key($held, self::decidable($found));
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
        // A suspension taken without a conflict holds no finding; a new conflict therefore opens it
        // again in the core ("new finding"), and the administrator decides about the conflict.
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
        $kept = $core->extension_notices->choose($request, self::extensions(self::decidable()));
        // What this request found about suspensions was read before the decision.
        self::reset();
        return $kept;
    }
    /**
     * Returns the ways a plugin offers now.
     *
     * A plugin with a measured conflict offers the three ways of {@see self::WAYS}; one without
     * offers none of them, so that the core takes a decision back once its conflict is gone
     * (ANF-WP-211). A plugin whose registration is taken over ({@see Families}) also offers
     * {@see ExtensionDecision::WAY_SUSPEND}, with or without a conflict, but only while the own
     * password sign-in for accounts that are not connected is on (ANF-WP-217 (1a)): with it off, an
     * untouched form would create accounts that can never sign in. Because the core takes a decision
     * back whose way is no longer offered, switching the password sign-in off ends the suspension at
     * once. While the suspension holds, the plugin also offers {@see ExtensionDecision::WAY_RESUME},
     * the way back to the forms with the sign-in service.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{findings: list<string>, ...} $plugin
     *
     * @return list<string> The ways, in the order of the page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function ways(string $id, array $plugin): array
    {
        $ways = self::needs($id, $plugin) ? self::WAYS : array();
        $family = \TuurioId\WordPress\OtherPlugins\Families::family_of($id);
        if (null !== $family && CoreServices::instance()->paths->passwordSignInIsOn()) {
            $ways[] = ExtensionDecision::WAY_SUSPEND;
            // The way back, only while the suspension holds (ANF-WP-217 (3)). While the decisions are
            // read it is not offered, so the core takes a decision "resume" back at once: it means
            // no decision.
            if (self::suspended($family)) {
                $ways[] = ExtensionDecision::WAY_RESUME;
            }
        }
        return $ways;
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
     * Tells whether a decision taken for one version still covers the installed one: always, because
     * a decision holds for the confirmed conflict and a new version alone asks for nothing
     * (ANF-WP-216, ANF-WP-217). A new kind of conflict ends it through its findings instead.
     *
     * @param string $id   The identifier of the plugin.
     * @param string $then The version the decision was taken for.
     * @param string $now  The installed version.
     *
     * @return bool True.
     */
    public static function covers(string $id, string $then, string $now): bool
    {
        unset($id, $then, $now);
        return \true;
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
     * Returns the plugins in the form the core takes: the measured conflicts as findings, so that a
     * new kind of conflict asks again and any other new finding does not, the installed version and
     * the ways.
     *
     * A plugin that cannot hold a decision now offers no way, so that the core takes a decision it
     * still holds back ({@see self::held()}).
     *
     * @param array<int|string, array<string, mixed>> $plugins The detected plugins, or those that can
     *        hold a decision.
     *
     * @phpstan-param array<int|string, array{findings: list<string>, version: string, ...}> $plugins
     *
     * @return array<string, array{findings: list<string>, version: string, ways: list<string>}> By identifier.
     */
    private static function extensions(array $plugins): array
    {
        $extensions = array();
        foreach ($plugins as $id => $plugin) {
            $id = (string) $id;
            $extensions[$id] = array('findings' => \TuurioId\WordPress\OtherPlugins\Conflicts::of($id, $plugin), 'version' => $plugin['version'], 'ways' => self::ways($id, $plugin));
        }
        return $extensions;
    }
}

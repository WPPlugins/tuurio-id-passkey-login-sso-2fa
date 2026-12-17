<?php

/**
 * The one definition of a measured conflict with another plugin.
 *
 * Use cases UC-03 and UC-WP-002. Requirements ANF-WP-211 (a warning, a mail and the section "needs
 * you" only for a measured conflict; a callback on a hook alone, a new version or a missing test is
 * none), ANF-WP-217 (a decision only for a plugin with a measured conflict) and ANF-WP-216 (a new
 * version alone asks for nothing).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Checks\PasswordLockOverriddenCheck;
use TuurioId\WordPress\Checks\RegistrationsCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
use TuurioId\WordPress\SecondStepLock;
/**
 * Says which findings of a detected plugin are a measured conflict, so that the overview, the
 * decisions, the e-mails, the start page and the review of the setup use the same notion.
 *
 * A measured conflict is exactly one of four kinds: the lock of ANF-WP-210 holds for the plugin
 * ({@see SecondStepLock::plugins()}, finding {@see self::LOCK}); a connected account signed in past
 * the sign-in service or was refused (ANF-WP-214, {@see SessionsPastCheck::ID}); a password sign-in the
 * lock had refused was let through (ANF-WP-213, {@see PasswordLockOverriddenCheck::ID}); an account came
 * into being at runtime past the own creation ({@see RegistrationsCheck::ACCOUNTS_ID}). Everything else
 * the detection finds is a mark that the overview shows, never a conflict.
 *
 * Example: `if ( Conflicts::has( $id, $plugin ) ) { echo 'needs you'; }`
 */
final class Conflicts
{
    /**
     * The finding of a plugin for which the lock of ANF-WP-210 holds now.
     */
    public const LOCK = 'WP-210-LOCK';
    /**
     * The findings that are a measured conflict, in the order the page names them.
     */
    public const FINDINGS = array(self::LOCK, SessionsPastCheck::ID, PasswordLockOverriddenCheck::ID, RegistrationsCheck::ACCOUNTS_ID);
    /**
     * Beginning of the key under which a measured conflict is reported to the core for its e-mail:
     * `conflict:<kinds>:<identifier>`, so that each new kind of conflict is mailed once and a conflict
     * that ended and comes back is mailed again (ANF-WP-211).
     */
    public const MAILED = 'conflict:';
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the measured conflicts of a detected plugin.
     *
     * @param string               $id     The identifier of the plugin, as {@see Detection::found()} keys it.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{findings: list<string>, ...} $plugin
     *
     * @return list<string> The findings of {@see self::FINDINGS} that hold now, in that order; empty if
     *                      the plugin has no measured conflict.
     */
    public static function of(string $id, array $plugin): array
    {
        $findings = $plugin['findings'];
        if (in_array(self::LOCK, $findings, \true) || isset(SecondStepLock::plugins()[$id])) {
            $findings[] = self::LOCK;
        }
        return array_values(array_intersect(self::FINDINGS, $findings));
    }
    /**
     * Tells whether a detected plugin has a measured conflict now.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     *
     * @phpstan-param array{findings: list<string>, ...} $plugin
     *
     * @return bool True if at least one of the four kinds holds.
     */
    public static function has(string $id, array $plugin): bool
    {
        return array() !== self::of($id, $plugin);
    }
    /**
     * Returns the key under which a measured conflict is reported for its e-mail.
     *
     * @param string   $id    The identifier of the plugin.
     * @param string[] $kinds Its measured conflicts ({@see self::of()}).
     *
     * @return string The key.
     */
    public static function mailed_key(string $id, array $kinds): string
    {
        return self::MAILED . implode('+', $kinds) . ':' . $id;
    }
    /**
     * Returns the identifier of the plugin behind a key of {@see self::mailed_key()}, or the key itself.
     *
     * @param string $key A key of the core's list of extensions.
     *
     * @return string The identifier of the plugin.
     */
    public static function plugin_of(string $key): string
    {
        if (!str_starts_with($key, self::MAILED)) {
            return $key;
        }
        $rest = substr($key, strlen(self::MAILED));
        $cut = strpos($rest, ':');
        return \false === $cut ? $rest : substr($rest, $cut + 1);
    }
}

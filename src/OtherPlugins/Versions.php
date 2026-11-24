<?php

/**
 * The rule that tells whether an installed version of another plugin is covered by its approval.
 *
 * Use case UC-WP-002. Requirement ANF-WP-216 (the approved version is the highest version the
 * combination is tested with in operation; a higher installed version stays approved if it differs
 * only in the third part of the version number, otherwise the plugin needs a decision).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
/**
 * Compares version numbers by their first three numeric parts; the one definition of "covered".
 *
 * A version is read as up to three numbers separated by dots, as most plugins number their
 * versions; a missing part counts as zero, and whatever follows the third number (a fourth part, a
 * suffix such as `-beta`) is not compared. A version without a leading number cannot be compared and
 * is never covered: a plugin whose version cannot be read needs a decision.
 *
 * Example: `Versions::covers( '4.2.1', '4.2.7' )` is true, `Versions::covers( '4.2.1', '4.3.0' )` false.
 */
final class Versions
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether an installed version is covered by the approved one.
     *
     * @param string|null $approved  The approved version, or null while there is none.
     * @param string      $installed The installed version.
     *
     * @return bool True if the installed version is not higher, or higher only in its third part.
     */
    public static function covers(?string $approved, string $installed): bool
    {
        $limit = null === $approved ? null : self::parts($approved);
        $found = self::parts($installed);
        if (null === $limit || null === $found) {
            return \false;
        }
        if ($found[0] !== $limit[0]) {
            return $found[0] < $limit[0];
        }
        return $found[1] <= $limit[1];
    }
    /**
     * Tells whether an installed version is higher than the approved one although it is covered: it
     * differs only in the third part, which the page of the plugin names (ANF-WP-216).
     *
     * @param string|null $approved  The approved version, or null while there is none.
     * @param string      $installed The installed version.
     *
     * @return bool True if both have the same first and second part and the installed third part is higher.
     */
    public static function differs_in_third_part(?string $approved, string $installed): bool
    {
        $limit = null === $approved ? null : self::parts($approved);
        $found = self::parts($installed);
        return null !== $limit && null !== $found && $found[0] === $limit[0] && $found[1] === $limit[1] && $found[2] > $limit[2];
    }
    /**
     * Reads the first three numeric parts of a version.
     *
     * @param string $version The version.
     *
     * @return array{0: int, 1: int, 2: int}|null The parts, or null if it does not begin with a number.
     */
    private static function parts(string $version): ?array
    {
        if (1 !== preg_match('/^\s*v?(\d{1,9})(?:\.(\d{1,9}))?(?:\.(\d{1,9}))?/i', $version, $found)) {
            return null;
        }
        return array((int) $found[1], (int) ($found[2] ?? 0), (int) ($found[3] ?? 0));
    }
}

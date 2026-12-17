<?php

/**
 * The check of the installed version of a known plugin against the oldest version its entry supports.
 *
 * Use cases UC-03 and UC-04. Requirements ANF-WP-415 (an entry may name an oldest supported version
 * below which the diagnosis warns; for known plugins ANF-WP-216 applies otherwise) and ANF-WP-215 (what
 * is known about a plugin comes from its entry; outside the building block no part of the program names
 * it).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
/**
 * Compares the installed version of one known plugin, by its major branch, with the range from the
 * oldest version of its entry to its approved version; one instance per entry that names an oldest
 * version, each a check of its own.
 *
 * A version above the approved one is no matter of this check: it needs the decision of an
 * administrator (ANF-WP-216, {@see VersionWatch}). A plugin that is not active has no version to check;
 * that is in order. The installed version is the one of the plugin's header, as the detection reads
 * it ({@see Detection::installed_versions()}).
 *
 * Example: `foreach ( EntryVersionsCheck::all() as $check ) { $outcome = $check->run(); }`
 */
final class EntryVersionsCheck implements HostDiagnosisCheck
{
    /**
     * Beginning of the check's identifier in the diagnosis, followed by the entry's slug in capitals.
     */
    public const ID_PREFIX = 'WP-415-';
    /**
     * Creates the check of one entry.
     *
     * @param string $slug The slug of the entry, a key of {@see KnownPlugins::PLUGINS} whose entry names
     *                     an oldest version.
     *
     * @throws \InvalidArgumentException For a slug without such an entry.
     */
    public function __construct(private readonly string $slug)
    {
        if (null === (\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$slug]['oldest'] ?? null)) {
            throw new \InvalidArgumentException('The entry names no oldest supported version');
        }
    }
    /**
     * Returns the checks of every entry that names an oldest supported version.
     *
     * @return list<self> The checks, in the order of the entries.
     */
    public static function all(): array
    {
        $checks = array();
        foreach (\TuurioId\WordPress\OtherPlugins\KnownPlugins::entries() as $slug => $entry) {
            if (null !== $entry['oldest']) {
                $checks[] = new self($slug);
            }
        }
        return $checks;
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID_PREFIX . strtoupper($this->slug);
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'version of ' . \TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$this->slug]['name'];
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $entry = \TuurioId\WordPress\OtherPlugins\KnownPlugins::entries()[$this->slug];
        $file = \TuurioId\WordPress\OtherPlugins\KnownPlugins::active()[$this->slug] ?? null;
        if (null === $file) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'plugin_not_active', array($entry['name']));
        }
        $version = \TuurioId\WordPress\OtherPlugins\Detection::installed_versions()[(string) strtok($file, '/')] ?? '';
        $supported = self::range((string) $entry['oldest'], (string) $entry['approved']);
        $approved = (string) $entry['approved'];
        // Both ends of the range count: a version newer than the approved one is not tested either,
        // and the sentence names the whole range (ANF-WP-415, ANF-WP-216).
        $newer = '' !== $approved && version_compare(self::branch($version), self::branch($approved), '>');
        $in_range = !$newer && version_compare(self::branch($version), self::branch((string) $entry['oldest']), '>=');
        $details = array('product' => $entry['name'], 'version' => $version, 'supported' => (int) $in_range, 'security_updates' => 1);
        $values = array($entry['name'], $version, $supported);
        if ($newer) {
            return new HostCheckOutcome(DiagnosisStatus::Hint, 'version_newer', $values, $details);
        }
        return $in_range ? new HostCheckOutcome(DiagnosisStatus::Ok, 'version_ok', $values, $details) : new HostCheckOutcome(DiagnosisStatus::Hint, 'version_out_of_range', $values, $details);
    }
    /**
     * Returns the supported branches as the diagnosis names them: every branch from the oldest to the
     * approved one where both have the same major version, otherwise the two ends.
     *
     * @param string $oldest   The oldest supported version.
     * @param string $approved The approved version, or an empty text.
     *
     * @return string The branches, for example `11.1, 11.2`.
     */
    private static function range(string $oldest, string $approved): string
    {
        $from = explode('.', self::branch($oldest) . '.0');
        $to = explode('.', self::branch('' === $approved ? $oldest : $approved) . '.0');
        if ($from[0] !== $to[0] || (int) $to[1] < (int) $from[1]) {
            return self::branch($oldest) . ' – ' . self::branch($approved);
        }
        $branches = array();
        for ($minor = (int) $from[1]; $minor <= (int) $to[1]; $minor++) {
            $branches[] = $from[0] . '.' . $minor;
        }
        return implode(', ', $branches);
    }
    /**
     * Returns the major branch of a version, such as `11.2` for `11.2.1`.
     *
     * @param string $version The version.
     *
     * @return string The branch, or the version itself if it has another form.
     */
    private static function branch(string $version): string
    {
        return 1 === preg_match('/^([0-9]+)\.([0-9]+)/', $version, $match) ? $match[1] . '.' . $match[2] : $version;
    }
}

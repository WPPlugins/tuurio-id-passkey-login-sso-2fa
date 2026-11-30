<?php

/**
 * The check of the version of WordPress.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-415: the diagnosis shows the version of WordPress and warns
 * when it lies outside the supported range (E-03: WordPress 7.0 to 7.2) or when the vendor no longer
 * ships security updates for it. The versions of other plugins are checked at their entries
 * ({@see \TuurioId\WordPress\OtherPlugins\EntryVersionsCheck}, ANF-WP-215, ANF-WP-216).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
/**
 * Compares the running version of one product, by its major branch, with the supported branches and
 * the floor of security updates; one instance per product, each a check of its own.
 *
 * How the constants are kept: with every release the supported branches follow the release's tested
 * range (E-03, OP-WP-05; the same as in the binding's README), and the floors follow the vendors'
 * announcements. WordPress supports officially only its latest version and backports security fixes
 * to older branches as a courtesy (wordpress.org/about/security); its security team ended these
 * updates for the branches 3.7 to 4.0 on 1 December 2022 and for 4.1 to 4.6 in July 2025
 * (make.wordpress.org/security/2025/06/18/security-updates-will-cease-for-wordpress-versions-4-1-through-4-6/);
 * the release archive (wordpress.org/download/releases/) shows the last releases 4.6.30 of 17 July
 * 2025 and 4.7.39 of 28 October 2026, so the floor is 4.7. The newest patch of a branch is not checked: that needs a call to the vendor.
 */
final class VersionsCheck implements HostDiagnosisCheck
{
    /**
     * The product WordPress.
     */
    public const WORDPRESS = 'WordPress';
    /**
     * The check's identifier in the diagnosis, by product.
     */
    public const IDS = array(self::WORDPRESS => 'WP-415-WORDPRESS');
    /**
     * Supported branches of WordPress (E-03).
     */
    public const WORDPRESS_SUPPORTED = array('7.0', '7.1', '7.2');
    /**
     * Branches of WordPress below this one receive no security updates from the vendor (4.1 to 4.6
     * ended in July 2025, see the class description).
     */
    public const WORDPRESS_SECURITY_FLOOR = '4.7';
    /**
     * Creates the check of one product.
     *
     * @param string $product The name of the product, `WordPress` (the constant of this class).
     *
     * @throws \InvalidArgumentException For another product.
     */
    public function __construct(private readonly string $product)
    {
        if (!isset(self::IDS[$product])) {
            throw new \InvalidArgumentException('The version is checked for WordPress only');
        }
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::IDS[$this->product];
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'version of ' . $this->product;
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        return self::outcome($this->product, (string) get_bloginfo('version'), self::WORDPRESS_SUPPORTED, self::WORDPRESS_SECURITY_FLOOR);
    }
    /**
     * Returns the outcome for one product.
     *
     * @param string      $product   The product's name.
     * @param string      $version   The running version.
     * @param string[]    $supported The supported branches.
     * @param string|null $floor     The lowest branch with security updates, or null.
     *
     * @phpstan-param list<string> $supported
     *
     * @return HostCheckOutcome The outcome.
     */
    private static function outcome(string $product, string $version, array $supported, ?string $floor): HostCheckOutcome
    {
        $branch = self::branch($version);
        $in_range = in_array($branch, $supported, \true);
        $secured = null === $floor || version_compare($branch, $floor, '>=');
        $details = array('product' => $product, 'version' => $version, 'supported' => (int) $in_range, 'security_updates' => (int) $secured);
        $values = array($product, $version, implode(', ', $supported));
        if (!$secured) {
            return new HostCheckOutcome(DiagnosisStatus::Hint, 'version_without_security_updates', $values, $details);
        }
        if (!$in_range) {
            return new HostCheckOutcome(DiagnosisStatus::Hint, 'version_out_of_range', $values, $details);
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, 'version_ok', $values, $details);
    }
    /**
     * Returns the major branch of a version, such as `7.1` for `7.1.2` or `7.1-RC1`.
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

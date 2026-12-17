<?php

/**
 * The check that the installation holds one network of sites only.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-112 (the plugin works for one network: one tenant, one
 * website at Tuurio and the plugin's tables for all its sites). Several networks in one database share
 * the user table and the plugin's tables, while the lists of sites, the settings and the activation
 * belong to one network; the plugin does not run there (network review M-8).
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
use TuurioId\WordPress\Areas;
/**
 * Counts the networks of the installation; more than one is an error.
 *
 * The activation asks the same question ({@see self::several()}) and is refused, so the error shows
 * a network added after the activation.
 */
final class NetworksCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-112';
    /**
     * Tells whether the installation holds more than one network.
     *
     * @return bool True for two or more networks; false on a single site and in one network.
     */
    public static function several(): bool
    {
        return is_multisite() && (int) get_networks(array('count' => \true)) > 1;
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'get_networks()';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $count = is_multisite() ? (int) get_networks(array('count' => \true)) : 1;
        if ($count > 1) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'networks_several', array((string) $count), array('networks' => $count));
        }
        $invalid = Areas::invalid_sites();
        if ($invalid) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'network_site_address', $invalid, array('networks' => $count, 'invalid_sites' => $invalid));
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, 'networks_one', array(), array('networks' => $count));
    }
}

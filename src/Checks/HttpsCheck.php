<?php

/**
 * The check that the website runs only over HTTPS.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-304 (diagnosis part: an error unless the addresses of
 * the website begin with `https` and the administration is forced over HTTPS, because WordPress sets
 * the `Secure` attribute of its login cookies from that) and ANF-WP-403 (the diagnosis reports
 * whether the website is reachable over HTTPS only).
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
 * Reads the stored addresses and `force_ssl_admin()`, which reflects `FORCE_SSL_ADMIN`.
 *
 * The details name each condition as 1 (met) or 0 (not met).
 */
final class HttpsCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-304';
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
        return 'settings of WordPress';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $home = self::is_https(get_option('home'));
        $siteurl = self::is_https(get_option('siteurl'));
        $admin = force_ssl_admin();
        $details = array('home_https' => (int) $home, 'site_url_https' => (int) $siteurl, 'force_ssl_admin' => (int) $admin);
        if (!$home || !$siteurl) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'https_address_missing', array(), $details);
        }
        if (!$admin) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'https_admin_not_forced', array(), $details);
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, 'https_ok', array(), $details);
    }
    /**
     * Tells whether a stored address begins with `https`.
     *
     * @param mixed $address The stored address.
     *
     * @return bool True for a string whose scheme is `https`.
     */
    private static function is_https(mixed $address): bool
    {
        return is_string($address) && 'https' === wp_parse_url($address, \PHP_URL_SCHEME);
    }
}

<?php

/**
 * The check that calls to Tuurio can go through PHP's cURL with TLS.
 *
 * Use case UC-03, step 2. Requirements ANF-KERN-314 (TLS 1.2 or later for every connection to
 * Tuurio) and ANF-WP-401 (diagnosis part): the minimum TLS version can be set only on the cURL
 * transport of WordPress, so the plugin sends no call without it, and the diagnosis says so.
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
use TuurioId\WordPress\HttpClient;
/**
 * Reports an error on a host where the calls to Tuurio are not sent, because cURL with TLS is
 * missing.
 *
 * The check asks the definition the calls themselves use ({@see HttpClient::curl_usable()}) and sends
 * nothing. Without cURL no sign-in through Tuurio works, hence an error
 * and not a hint. The details name the result as 1 (usable) or 0 (missing).
 */
final class CurlTransportCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-401-CURL';
    /**
     * Creates the check.
     *
     * @param bool $curl False lets the check behave as on a host without cURL, for tests; true does
     *                   not make cURL usable where it is not.
     */
    public function __construct(private readonly bool $curl = \true)
    {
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
        return 'extensions of PHP';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $usable = $this->curl && HttpClient::curl_usable();
        return new HostCheckOutcome($usable ? DiagnosisStatus::Ok : DiagnosisStatus::Error, $usable ? 'curl_usable' : 'curl_missing', array(), array('curl_with_tls' => (int) $usable));
    }
}

<?php

/**
 * The check whether the website sends HSTS.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-403 (the diagnosis reports whether the website sends
 * HSTS).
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
 * Reads `Strict-Transport-Security` from the website's answer to itself ({@see LoopbackProbe}).
 *
 * A header with `max-age` above zero counts; a missing header or `max-age=0` gives a hint. Without
 * the request the check reports "not checked" and says how to check by hand.
 */
final class HstsCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-403-HSTS';
    /**
     * Creates the check.
     *
     * @param LoopbackProbe $probe The website's answer to itself.
     */
    public function __construct(private readonly \TuurioId\WordPress\Checks\LoopbackProbe $probe)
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
        return 'answer of the website to itself';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        if (!$this->probe->allowed()) {
            return new HostCheckOutcome(DiagnosisStatus::NotChecked, 'hsts_not_checked', array(), array('loopback_allowed' => 0));
        }
        $headers = $this->probe->headers();
        if (null === $headers) {
            return new HostCheckOutcome(DiagnosisStatus::NotChecked, 'hsts_probe_failed', array(), array('loopback_allowed' => 1));
        }
        $hsts = $headers['strict-transport-security'] ?? '';
        if (1 === preg_match('/max-age\s*=\s*"?([0-9]+)/i', $hsts, $match) && (int) $match[1] > 0) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'hsts_ok', array(), array('max_age' => (int) $match[1]));
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'hsts_missing', array(), array('header_sent' => (int) ('' !== $hsts)));
    }
}

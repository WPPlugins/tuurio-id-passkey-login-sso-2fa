<?php

/**
 * The result of the inspection of Tuurio's certificate.
 *
 * Use cases UC-03 (D3) and UC-30 (errors F1, F2). Requirements ANF-KERN-621 D3 (remaining validity)
 * and ANF-KERN-507.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Holds the outcome and, for a certificate that verified, when it expires.
 */
final class CertificateReport
{
    /**
     * Creates the report.
     *
     * @param CertificateStatus $status    The outcome.
     * @param int|null          $expiresAt Unix time at which the certificate of the host expires
     *                                     (`notAfter`); null if unknown.
     *
     * @throws \InvalidArgumentException If a valid certificate has no time of expiry.
     */
    public function __construct(public readonly \TuurioId\Core\Binding\Api\CertificateStatus $status, public readonly ?int $expiresAt = null)
    {
        if ($status === \TuurioId\Core\Binding\Api\CertificateStatus::Valid && $expiresAt === null) {
            throw new \InvalidArgumentException('A valid certificate needs its time of expiry');
        }
    }
}

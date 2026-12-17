<?php

/**
 * Check D3 of the diagnosis: Tuurio's certificate and its remaining validity.
 *
 * Use cases UC-03 (D3) and UC-30 (errors F1, F2). Requirements ANF-KERN-621 D3, ANF-KERN-507 (an
 * invalid certificate of Tuurio is told apart from an outdated list of trusted authorities on the
 * server, which names the host) and ANF-KERN-623 (the check also runs without the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\CertificateStatus;
use TuurioId\Core\Binding\Api\TlsCertificates;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Asks the system binding to inspect the certificate of the tenant domain.
 *
 * A certificate that verifies but expires within {@see self::EXPIRY_HINT_DAYS} gives a hint: Tuurio
 * renews its certificates automatically (TUU-070, 071), so one that is this close to its end was not
 * renewed in time.
 */
final class CertificateCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D3';
    /**
     * Remaining days of validity below which the check gives a hint.
     */
    public const EXPIRY_HINT_DAYS = 14;
    /**
     * Creates the check.
     *
     * @param CoreSettings    $settings     The configured tenant domain.
     * @param TlsCertificates $certificates The binding's inspection.
     * @param Clock           $clock        The current time.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly TlsCertificates $certificates, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::CHECK];
    }
    /**
     * {@inheritDoc}
     */
    public function results(): array
    {
        $now = $this->clock->now();
        $connection = $this->settings->connection();
        if ($connection === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisNotConnected, [], $now, 'settings of the website')];
        }
        $host = (string) parse_url($connection->issuer->value, \PHP_URL_HOST);
        $report = $this->certificates->inspect($host);
        $source = 'certificate of ' . $host;
        if ($report->status !== CertificateStatus::Valid || $report->expiresAt === null) {
            [$status, $message] = match ($report->status) {
                CertificateStatus::TuurioInvalid => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisCertificateInvalid],
                CertificateStatus::ServerTrustOutdated => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisServerTrustOutdated],
                default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisCertificateNotChecked],
            };
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, $status, $message, ['outcome' => $report->status->value], $now, $source)];
        }
        $days = intdiv($report->expiresAt - $now, 86400);
        $details = ['outcome' => $report->status->value, 'days_left' => $days, 'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $report->expiresAt)];
        if ($days < self::EXPIRY_HINT_DAYS) {
            // Urgent: once the certificate has run out, every sign-in fails (ANF-KERN-638 (a)).
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisCertificateExpiring, $details, $now, $source, [(string) $days], urgentHint: \true)];
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisCertificateOk, $details, $now, $source, [(string) $days])];
    }
    /**
     * Tells which disruption a failed D3 shows.
     *
     * @param DiagnosisResult $result The result of D3.
     *
     * @return Incident|null The invalid certificate, the outdated list on the server, or null.
     */
    public static function incidentOf(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result): ?\TuurioId\Core\Diagnostics\Api\Incident
    {
        return match ($result->message) {
            UserMessage::DiagnosisCertificateInvalid => \TuurioId\Core\Diagnostics\Api\Incident::CertificateInvalid,
            UserMessage::DiagnosisServerTrustOutdated => \TuurioId\Core\Diagnostics\Api\Incident::ServerTrustOutdated,
            default => null,
        };
    }
}

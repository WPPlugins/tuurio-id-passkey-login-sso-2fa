<?php

/**
 * The report for the support that an administrator downloads from the diagnosis.
 *
 * Use cases UC-03 (step 4) and UC-07 (step 5). Requirements ANF-KERN-624 (no secrets, no client secret,
 * no values of confirmation links, no tokens, no data of a provisioning session, and no details of
 * single persons such as e-mail addresses or Tuurio account IDs, only numbers; it names the way to the
 * audit log in the tenant's administration at Tuurio, as a link only after ANF-KERN-505) and
 * ANF-KERN-431 (2) (the client secret is never in it).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Shared\Api\CoreVersion;
use TuurioId\Core\Shared\Api\DownloadFile;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Builds a JSON file from a run of the diagnosis and the versions.
 *
 * The report holds only what the checks put into their results, whose details never hold a secret or
 * a person's address ({@see DiagnosisResult}), the message keys and the versions. A last scan refuses
 * to hand out a file that still looks like it holds an e-mail address or a token, so a detail added
 * later by mistake cannot leak (the scan is a second line, not the rule).
 */
final class SupportReport
{
    /**
     * Version of the file's form.
     */
    public const FORMAT = 1;
    /**
     * Where the audit log is in the tenant's administration at Tuurio (TUU-084).
     */
    public const AUDIT_LOG_PATH = '/admin/audit';
    /**
     * What looks like an e-mail address or a token (a JSON Web Token); no report holds it, and the
     * diagnosis shows a result of the binding that holds it as not checked.
     */
    public const LEAK_PATTERN = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+|eyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]+/';
    /**
     * Creates the report.
     *
     * @param Diagnosis          $diagnosis    The diagnosis, which also decides who may download.
     * @param SystemInfo         $system       Versions of host and plugin.
     * @param RegistrationRecord $registration The address of the tenant's administration from the
     *                                         guided setup, the only one that may be linked.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\Diagnosis $diagnosis, private readonly SystemInfo $system, private readonly \TuurioId\Core\Diagnostics\Api\RegistrationRecord $registration)
    {
    }
    /**
     * Builds the report for the administrator of the current session.
     *
     * @return DownloadFile|null The file, or null if the person is no administrator of the
     *                           installation.
     *
     * @throws \RuntimeException If the report looks like it holds a person's address or a token; no
     *                           file is handed out then.
     */
    public function build(): ?DownloadFile
    {
        $report = $this->diagnosis->run();
        if ($report === null) {
            return null;
        }
        return self::file('tuurio-id-support-report', $this->content($report), $report->ranAt);
    }
    /**
     * Returns the content of the report for a run of the diagnosis.
     *
     * @param DiagnosisReport $report The run.
     *
     * @return array<string, mixed> The content: form, time, versions, overall state, the checks and
     *                              the way to Tuurio's audit log.
     */
    public function content(\TuurioId\Core\Diagnostics\Api\DiagnosisReport $report): array
    {
        try {
            $tenantAdministration = $this->registration->tenantAdministrationUrl();
        } catch (\RuntimeException) {
            $tenantAdministration = null;
        }
        return ['format' => self::FORMAT, 'generated_at' => gmdate('Y-m-d\TH:i:s\Z', $report->ranAt), 'versions' => $this->versions(), 'overall' => $report->overall()->value, 'checks' => self::checks($report), 'tuurio_audit_log' => ['path' => self::AUDIT_LOG_PATH, 'tenant_administration' => $tenantAdministration !== null && str_starts_with($tenantAdministration, 'https://') ? $tenantAdministration : null]];
    }
    /**
     * Returns the versions of plugin, core, host system and PHP.
     *
     * @return array{plugin: string, core: string, system: string, php: string} The versions.
     */
    public function versions(): array
    {
        return ['plugin' => $this->system->pluginVersion(), 'core' => CoreVersion::VERSION, 'system' => $this->system->systemName() . ' ' . $this->system->systemVersion(), 'php' => \PHP_VERSION];
    }
    /**
     * Returns the results of a run of the diagnosis as plain values.
     *
     * @param DiagnosisReport $report The run.
     *
     * @return list<array{check: string, status: string, message: string, details: array<string, int|string|list<string>>, checked_at: string, source: string}>
     *         One entry per check.
     */
    public static function checks(\TuurioId\Core\Diagnostics\Api\DiagnosisReport $report): array
    {
        return array_map(static fn(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result): array => ['check' => $result->check, 'status' => $result->status->value, 'message' => $result->messageKey(), 'details' => $result->details, 'checked_at' => gmdate('Y-m-d\TH:i:s\Z', $result->checkedAt), 'source' => $result->source], $report->results);
    }
    /**
     * Turns content into a JSON file for download after the last scan.
     *
     * @param string               $name    The beginning of the file name.
     * @param array<string, mixed> $content The content.
     * @param int                  $at      Unix time, for the file name.
     *
     * @return DownloadFile The file.
     *
     * @throws \RuntimeException If the content looks like it holds a person's address or a token.
     */
    public static function file(string $name, array $content, int $at): DownloadFile
    {
        $json = StrictJson::encode($content);
        if (preg_match(self::LEAK_PATTERN, $json) === 1) {
            throw new \RuntimeException('The report would hold an e-mail address or a token');
        }
        return new DownloadFile($name . '-' . gmdate('Ymd-His', $at) . '.json', 'application/json', $json);
    }
}

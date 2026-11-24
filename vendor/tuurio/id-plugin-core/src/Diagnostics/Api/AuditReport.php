<?php

/**
 * The audit report for an expert, as a file or as the content of a read-only view.
 *
 * Use case UC-40 (steps 1 to 5, errors F1 and F2). Requirements ANF-KERN-625 (versions of plugin and
 * environment; all settings with their history of changes; number and kind of linked accounts; state
 * of the hardening (ANF-KERN-426); result of the diagnosis; emergency access open or closed; an
 * excerpt of the log without secrets and with as little reference to persons as possible; references
 * to bill of materials, provenance, changelog and documentation of the version; the assignment of
 * requirements to evidence; the limits (ANF-KERN-427, the protection level Tuurio claims, no ISO 27001
 * certification of Tuurio, the limit when logout notifications do not reach the website); missing
 * principal decisions as open), ANF-KERN-634 (2) (every entry of the limits and residual risks of the
 * binding's system, with its sentence of what to do), ANF-KERN-431 (2) (never the client secret) and
 * ANF-KERN-613 (no free text: every heading and limit is a message key the binding translates).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Protection\Api\HardeningItem;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\DownloadFile;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Collects the sections of the report in their order; each section is a heading (a message key) and
 * its entries.
 *
 * The excerpt of the log holds for each entry only its time and operation, never the person, the
 * account, an address or the details, so it refers to no person. The settings leave out the client
 * secret and every setting whose name the core does not know. The history of changes are the log's
 * entries of operations on settings within the excerpt's period. The files this report refers to are
 * named by the delivery of the version; those that do not exist yet are listed as open.
 *
 * The log of the period is read page by page to its end, never only its first page: the history of
 * changes holds every change of the period however many other entries lie between, and the section of
 * the log counts every entry (`total`). The excerpt itself shows the newest {@see self::LOG_ENTRIES}
 * entries of the period, in the order they were appended; when earlier entries exist, `earlier_until`
 * names the identifier of the oldest entry shown: the binding's page of the log
 * ({@see AuditReader::read()}) lists the earlier ones from the start of the period up to that entry, so
 * a long period shows visibly that it holds more instead of being silently cut.
 */
final class AuditReport
{
    /**
     * Period of the excerpt of the log, in seconds ("Fristen Block 6b": the log keeps 90 days).
     */
    public const LOG_SECONDS = 90 * 86400;
    /**
     * Largest number of entries of the excerpt.
     */
    public const LOG_ENTRIES = 200;
    /**
     * Entries read from the log per page.
     */
    private const LOG_PAGE = 500;
    /**
     * Files of the delivery the report refers to (ANF-KERN-704, 707, 708, 725, 726).
     */
    public const REFERENCES = ['changelog' => 'CHANGELOG.md', 'documentation' => 'README.md', 'requirement_evidence' => 'requirement-evidence.md', 'bill_of_materials' => 'sbom.cdx.json', 'provenance' => 'provenance.intoto.jsonl'];
    /**
     * The files of {@see self::REFERENCES} the delivery does not contain yet.
     */
    public const NOT_YET_DELIVERED = ['bill_of_materials', 'provenance'];
    /**
     * Settings of the core that the report may show, without the client secret.
     */
    private const SHOWN_SETTINGS = [CoreSettings::TENANT_DOMAIN, CoreSettings::CLIENT_ID, CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, CoreSettings::MAX_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITH_BACKEND, CoreSettings::TRUSTED_PROXIES, CoreSettings::CONSENT_AT];
    /**
     * Creates the report.
     *
     * @param Diagnosis          $diagnosis     The diagnosis, which also decides who may create it.
     * @param SupportReport      $support       The versions and the result of the diagnosis.
     * @param SettingsSource     $settings      The stored settings.
     * @param AccountFigures     $people        The numbers of linked accounts.
     * @param HardeningChecklist $hardening     The state of the hardening.
     * @param AuditLog           $log           The log.
     * @param Clock              $clock         The current time.
     * @param ResidualRisks      $risks         The limits and residual risks of the binding's system
     *                                          (ANF-KERN-634 (2)).
     * @param list<string>       $openDecisions Identifiers of principal decisions that are still open
     *                                          for this system, as the delivery names them.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\Diagnosis $diagnosis, private readonly \TuurioId\Core\Diagnostics\Api\SupportReport $support, private readonly SettingsSource $settings, private readonly \TuurioId\Core\Diagnostics\Api\AccountFigures $people, private readonly HardeningChecklist $hardening, private readonly AuditLog $log, private readonly Clock $clock, private readonly \TuurioId\Core\Diagnostics\Api\ResidualRisks $risks, private readonly array $openDecisions = [])
    {
    }
    /**
     * Builds the sections for the administrator of the current session.
     *
     * @return list<array{UserMessage, array<string, mixed>}>|null The sections, or null if the person
     *                                                            is no administrator of the
     *                                                            installation.
     *
     * @throws \RuntimeException If a store of the host fails.
     */
    public function sections(): ?array
    {
        $report = $this->diagnosis->run();
        if ($report === null) {
            return null;
        }
        $now = $this->clock->now();
        $excerpt = [];
        $history = [];
        $ids = [];
        $total = 0;
        $afterId = null;
        do {
            $page = $this->log->find(new AuditQuery($now - self::LOG_SECONDS, $now, null, null, null, $afterId, self::LOG_PAGE));
            foreach ($page as $entry) {
                $afterId = $entry->id;
                $total++;
                $line = ['at' => gmdate('Y-m-d\TH:i:s\Z', $entry->at), 'operation' => $entry->action];
                $excerpt[] = $line;
                $ids[] = $entry->id;
                if (str_starts_with($entry->action, 'settings')) {
                    $history[] = $line;
                }
            }
            $excerpt = array_slice($excerpt, -self::LOG_ENTRIES);
            $ids = array_slice($ids, -self::LOG_ENTRIES);
        } while ($page !== []);
        $earlierUntil = $total > count($excerpt) ? $ids[0] : null;
        $stored = $this->settings->read();
        $shown = [];
        foreach (self::SHOWN_SETTINGS as $name) {
            if (array_key_exists($name, $stored)) {
                $shown[$name] = $stored[$name];
            }
        }
        $emergency = $report->result(\TuurioId\Core\Diagnostics\Api\StateChecks::EMERGENCY_ACCESS);
        $references = [];
        foreach (self::REFERENCES as $kind => $file) {
            $references[$kind] = in_array($kind, self::NOT_YET_DELIVERED, \true) ? ['file' => $file, 'state' => 'open'] : ['file' => $file, 'state' => 'delivered'];
        }
        $limits = [UserMessage::HardeningLimits->value, UserMessage::AuditLimitProtectionLevel->value, UserMessage::AuditLimitNoCertification->value];
        if ($report->result(\TuurioId\Core\Diagnostics\Api\LogoutAddressCheck::CHECK)?->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error) {
            $limits[] = UserMessage::DiagnosisLogoutUnreachable->value;
        }
        return [[UserMessage::AuditReportVersions, $this->support->versions()], [UserMessage::AuditReportSettings, ['settings' => $shown, 'history' => $history, 'client_secret' => array_key_exists(CoreSettings::CLIENT_SECRET, $stored) ? 'stored, not shown' : 'not stored']], [UserMessage::AuditReportLinkedAccounts, ['linked_by_kind' => $this->people->linkedByKind(), 'waiting' => $this->people->waiting(), 'orphaned_links' => $this->people->orphanedLinks()]], [UserMessage::AuditReportHardening, ['open_points' => array_map(static fn(HardeningItem $item): string => $item->value, $this->hardening->openItems())]], [UserMessage::AuditReportDiagnosis, ['overall' => $report->overall()->value, 'checks' => \TuurioId\Core\Diagnostics\Api\SupportReport::checks($report)]], [UserMessage::AuditReportEmergencyAccess, ['open' => $emergency?->details['open'] ?? 'not checked']], [UserMessage::AuditReportLog, ['period_days' => intdiv(self::LOG_SECONDS, 86400), 'total' => $total, 'entries' => $excerpt, 'earlier_until' => $earlierUntil]], [UserMessage::AuditReportReferences, $references], [UserMessage::AuditReportLimits, ['limits' => $limits, 'residual_risks' => array_map(static fn(\TuurioId\Core\Diagnostics\Api\ResidualRisk $entry): array => ['id' => $entry->id, 'risk' => $entry->risk->value ?? (string) $entry->hostRiskKey, 'remedy' => $entry->remedy->value ?? (string) $entry->hostRemedyKey], $this->risks->entries())]], [UserMessage::AuditReportOpenDecisions, ['open' => $this->openDecisions]]];
    }
    /**
     * Builds the report as a JSON file for download.
     *
     * @return DownloadFile|null The file, or null if the person is no administrator of the
     *                           installation.
     *
     * @throws \RuntimeException If a store fails or the report looks like it holds a person's address
     *                           or a token.
     */
    public function file(): ?DownloadFile
    {
        $sections = $this->sections();
        if ($sections === null) {
            return null;
        }
        $content = [];
        foreach ($sections as [$heading, $entries]) {
            $content[$heading->value] = $entries;
        }
        return \TuurioId\Core\Diagnostics\Api\SupportReport::file('tuurio-id-audit-report', $content, $this->clock->now());
    }
}

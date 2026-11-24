<?php

/**
 * The overview for handing a website over to a customer.
 *
 * Use case UC-07 (steps 1, 5 and 7). Requirement ANF-KERN-626 (settings, linked administrators, the
 * instructions for the emergency access, the last diagnosis report, and who owns the tenant at Tuurio
 * and what follows from it: who can change e-mail addresses, lock accounts and appoint
 * administrators; no secrets; the handover is logged) and ANF-KERN-613 (no free text).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\DownloadFile;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Builds the overview as a JSON file from the audit report's settings, the linked administrators by
 * their account on this website, and the support report, and logs the handover with the person who
 * made it.
 *
 * The linked administrators are named by their account's identifier on this website, never by an
 * e-mail address or their Tuurio account. The instructions for the emergency access and the note on
 * the tenant's owner are message keys the binding shows in its language.
 */
final class HandoverOverview
{
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the overview.
     *
     * @param AuditReport      $audit    The settings and the diagnosis.
     * @param AccountLinks     $links    The usable linked administrators.
     * @param HostSessions     $sessions The current session.
     * @param AccountDirectory $accounts The rights of its account.
     * @param AuditLog         $log      The log the handover is written to.
     * @param Clock            $clock    The current time.
     * @param LoggerInterface  $logger   The binding's log.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\AuditReport $audit, private readonly AccountLinks $links, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly AuditLog $log, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Builds the overview for the administrator of the current session and logs the handover.
     *
     * @return DownloadFile|null The file, or null if the person is no administrator of the
     *                           installation.
     *
     * @throws \RuntimeException If a store of the host fails, or the overview looks like it holds a
     *                           person's address or a token; nothing is logged then.
     */
    public function build(): ?DownloadFile
    {
        $actor = \TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts);
        $sections = $this->audit->sections();
        if ($actor === null || $sections === null) {
            return null;
        }
        $byHeading = [];
        foreach ($sections as [$heading, $entries]) {
            $byHeading[$heading->value] = $entries;
        }
        $content = [UserMessage::AuditReportSettings->value => $byHeading[UserMessage::AuditReportSettings->value]['settings'] ?? [], UserMessage::HandoverAdministrators->value => array_map(static fn(AccountRef $account): string => $account->pool . '|' . $account->id, $this->links->usableLinkedBackendAccounts()), UserMessage::HandoverEmergencyAccess->value => UserMessage::HandoverEmergencyAccessText->value, UserMessage::AuditReportDiagnosis->value => $byHeading[UserMessage::AuditReportDiagnosis->value] ?? [], UserMessage::HandoverTenantOwner->value => UserMessage::HandoverTenantOwnerText->value];
        $file = \TuurioId\Core\Diagnostics\Api\SupportReport::file('tuurio-id-handover', $content, $this->clock->now());
        // One entry, in the log store only: the PSR-3 log of the bindings writes to the same store
        // (ANF-KERN-119). A failing store loses the entry, which the PSR-3 log notes; the file is
        // still handed out.
        try {
            $this->log->append(new AuditEntry($this->clock->now(), 'diagnostics.handover', $actor));
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.handover.audit-failed', ['error' => $failure::class]);
        }
        return $file;
    }
}

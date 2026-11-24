<?php

/**
 * The daily check D12 of the website's access data at Tuurio, without the diagnosis.
 *
 * Use cases UC-03 (step 5, D12) and UC-30 (step 4). Requirements ANF-KERN-623 (D12 once a day, "Fristen
 * Block 6b"; rejected access data and an unreadable secret are reported after ANF-KERN-505; any other
 * answer is not checked and checked again at the next interval) and ANF-KERN-505 (3) (access data made
 * invalid at Tuurio reach the administrators within one interval of D12).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\PeriodicTask;
/**
 * Probes the access data with {@see CredentialsCheck::probeNow()}, which stores the outcome for the
 * diagnosis, and reports or ends the disruptions it shows.
 */
final class CredentialWatch implements PeriodicTask
{
    /**
     * Interval of the check ("Fristen Block 6b": 24 hours).
     */
    public const INTERVAL_SECONDS = 86400;
    /**
     * Creates the task.
     *
     * @param CredentialsCheck $credentials D12.
     * @param IncidentNotices  $incidents   The notices of disruptions.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\CredentialsCheck $credentials, private readonly \TuurioId\Core\Diagnostics\Api\IncidentNotices $incidents)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'diagnostics.credentials';
    }
    /**
     * {@inheritDoc}
     */
    public function intervalSeconds(): int
    {
        return self::INTERVAL_SECONDS;
    }
    /**
     * {@inheritDoc}
     */
    public function run(): void
    {
        $result = $this->credentials->probeNow();
        if ($result === null || $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked) {
            return;
        }
        $found = \TuurioId\Core\Diagnostics\Api\CredentialsCheck::incidentOf($result);
        if ($found !== null) {
            $this->incidents->report($found);
        }
        foreach ([\TuurioId\Core\Diagnostics\Api\Incident::CredentialsRejected, \TuurioId\Core\Diagnostics\Api\Incident::SecretUnreadable] as $incident) {
            if ($incident !== $found) {
                $this->incidents->resolve($incident);
            }
        }
    }
}

<?php

/**
 * The periodic run of checks D1 to D4, D6 and D11 and of the server's clock, without the diagnosis.
 *
 * Use cases UC-03 (step 5) and UC-30 (step 4, errors F1 to F3). Requirements ANF-KERN-623 (D1 to D4,
 * D6 and D11 run regularly, every 60 minutes after "Fristen Block 6b", and their errors are reported
 * after ANF-KERN-505), ANF-KERN-505 (once per disruption, an all-clear once it ended), ANF-KERN-506
 * (the user limit ends after a day without a refusal), ANF-KERN-507 and ANF-KERN-508; a check that fails
 * stops no other.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Runs the checks with the same classes the diagnosis runs and turns their results into reports and
 * all-clears of disruptions ({@see IncidentNotices}).
 *
 * A result "not checked", and a website that is not connected yet, change no disruption: a missing
 * answer is no proof that a disruption began or ended.
 *
 * Example, where the binding wires the periodic tasks:
 *
 * ```php
 * $tasks = new PeriodicTasks([$connectionWatch, $credentialWatch], $durableStore, $shortLivedStore, $clock, $logger);
 * ```
 */
final class ConnectionWatch implements PeriodicTask
{
    /**
     * Interval of the checks ("Fristen Block 6b": 60 minutes).
     */
    public const INTERVAL_SECONDS = 3600;
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the task.
     *
     * @param ConnectionChecks         $connection   D1 and D2.
     * @param CertificateCheck         $certificate  D3.
     * @param LogoutAddressCheck       $logout       D4.
     * @param StateChecks              $state        D6.
     * @param RegisteredAddressesCheck $registration D11.
     * @param ClockCheck               $clock        The server's clock.
     * @param IncidentNotices          $incidents    The notices of disruptions.
     * @param LoggerInterface          $logger       The binding's log.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\ConnectionChecks $connection, private readonly \TuurioId\Core\Diagnostics\Api\CertificateCheck $certificate, private readonly \TuurioId\Core\Diagnostics\Api\LogoutAddressCheck $logout, private readonly \TuurioId\Core\Diagnostics\Api\StateChecks $state, private readonly \TuurioId\Core\Diagnostics\Api\RegisteredAddressesCheck $registration, private readonly \TuurioId\Core\Diagnostics\Api\ClockCheck $clock, private readonly \TuurioId\Core\Diagnostics\Api\IncidentNotices $incidents, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'diagnostics.connection';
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
        $this->guarded('D1 and D2', function (): void {
            [$discovery, $keys] = $this->connection->results();
            if ($discovery->message !== UserMessage::DiagnosisNotConnected) {
                $found = \TuurioId\Core\Diagnostics\Api\ConnectionChecks::incidentOf($discovery);
                $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::TuurioUnreachable, \TuurioId\Core\Diagnostics\Api\Incident::DiscoveryUnusable], $found, $discovery->status);
                $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::KeySetUnusable], $keys->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error ? \TuurioId\Core\Diagnostics\Api\Incident::KeySetUnusable : null, $keys->status);
            }
        });
        $this->guarded('D3', function (): void {
            [$result] = $this->certificate->results();
            $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::CertificateInvalid, \TuurioId\Core\Diagnostics\Api\Incident::ServerTrustOutdated], \TuurioId\Core\Diagnostics\Api\CertificateCheck::incidentOf($result), $result->status);
        });
        $this->guarded('D4', function (): void {
            [$result] = $this->logout->results();
            $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::LogoutUnreachable], $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error ? \TuurioId\Core\Diagnostics\Api\Incident::LogoutUnreachable : null, $result->status);
        });
        $this->guarded('D6', function (): void {
            $result = $this->state->emergencyAccess();
            $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::EmergencyAccessOpen], $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error ? \TuurioId\Core\Diagnostics\Api\Incident::EmergencyAccessOpen : null, $result->status);
        });
        $this->guarded('D11', function (): void {
            [$result] = $this->registration->results();
            $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::AddressesChanged], $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error ? \TuurioId\Core\Diagnostics\Api\Incident::AddressesChanged : null, $result->status);
        });
        $this->guarded('clock', function (): void {
            [$result] = $this->clock->results();
            if ($result->message !== UserMessage::DiagnosisNotConnected) {
                $this->decide([\TuurioId\Core\Diagnostics\Api\Incident::ClockSkew], $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error ? \TuurioId\Core\Diagnostics\Api\Incident::ClockSkew : null, $result->status);
            }
        });
        $this->guarded('user limit', function (): void {
            $this->incidents->resolveUnseen(\TuurioId\Core\Diagnostics\Api\Incident::UserLimit);
        });
    }
    /**
     * Reports the disruption a check found, or ends those it rules out.
     *
     * @param list<Incident>  $possible The disruptions the check can show.
     * @param Incident|null   $found    The one it shows now, or null.
     * @param DiagnosisStatus $status   The check's state; "not checked" changes nothing.
     */
    private function decide(array $possible, ?\TuurioId\Core\Diagnostics\Api\Incident $found, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status): void
    {
        if ($status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked) {
            return;
        }
        if ($found !== null) {
            $this->incidents->report($found);
        }
        foreach ($possible as $incident) {
            if ($incident !== $found) {
                $this->incidents->resolve($incident);
            }
        }
    }
    /**
     * Runs one part and logs its failure, so the other parts run.
     *
     * @param string   $part The part, for the log.
     * @param \Closure $run  The part.
     */
    private function guarded(string $part, \Closure $run): void
    {
        try {
            $run();
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.connection-watch.failed', ['part' => $part, 'failure' => $failure::class]);
        }
    }
}

<?php

/**
 * Checks D6, D7, D8 and D9 of the diagnosis: emergency access, accumulated refusals, waiting people
 * and orphaned links, and the versions.
 *
 * Use cases UC-03 (D6 to D9), UC-24, UC-20, UC-26 (error F2) and UC-04. Requirements ANF-KERN-621 D6
 * to D9, ANF-KERN-510 (an accumulation of refusals shows in the diagnosis) and ANF-KERN-623 (D6 also
 * runs without the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads what other modules and the system binding report; none of these checks calls Tuurio.
 *
 * D9 names a security update as an error and any other update as a hint. Only numbers leave D7 and
 * D8, never who refused or waits.
 */
final class StateChecks implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check of the emergency access.
     */
    public const EMERGENCY_ACCESS = 'D6';
    /**
     * Identifier of the check of accumulated refusals.
     */
    public const REFUSALS = 'D7';
    /**
     * Identifier of the check of waiting people and orphaned links.
     */
    public const PENDING = 'D8';
    /**
     * Identifier of the check of the versions.
     */
    public const VERSIONS = 'D9';
    /**
     * Creates the checks.
     *
     * @param EmergencyAccessCheck $emergencyAccess Whether the emergency access is open.
     * @param RefusalCounts        $refusals        The counted refusals.
     * @param AccountFigures       $pending         The waiting people and orphaned links.
     * @param SystemInfo           $system          Versions and the available update.
     * @param Clock                $clock           The current time.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\EmergencyAccessCheck $emergencyAccess, private readonly \TuurioId\Core\Diagnostics\Api\RefusalCounts $refusals, private readonly \TuurioId\Core\Diagnostics\Api\AccountFigures $pending, private readonly SystemInfo $system, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::EMERGENCY_ACCESS, self::REFUSALS, self::PENDING, self::VERSIONS];
    }
    /**
     * {@inheritDoc}
     *
     * @return array{DiagnosisResult, DiagnosisResult, DiagnosisResult, DiagnosisResult} D6 to D9.
     */
    public function results(): array
    {
        return [$this->emergencyAccess(), $this->refusals(), $this->pending(), $this->versions()];
    }
    /**
     * Runs D6 alone, for the periodic checks.
     *
     * @return DiagnosisResult The result of D6.
     *
     * @throws \RuntimeException If the configuration cannot be read.
     */
    public function emergencyAccess(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $open = $this->emergencyAccess->isOpen();
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::EMERGENCY_ACCESS, $open ? \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error : \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, $open ? UserMessage::DiagnosisEmergencyOpen : UserMessage::DiagnosisEmergencyClosed, ['open' => $open ? 'yes' : 'no'], $this->clock->now(), 'configuration of the server');
    }
    /**
     * Runs D7.
     *
     * @return DiagnosisResult The result.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function refusals(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $counts = $this->refusals->counts();
        $accumulated = $this->refusals->accumulations();
        $details = ['window_seconds' => \TuurioId\Core\Diagnostics\Api\RefusalCounts::WINDOW_SECONDS, 'accumulated_reasons' => array_keys($accumulated)];
        foreach ($counts as $reason => $count) {
            $details['refused_' . $reason] = $count;
        }
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(
            self::REFUSALS,
            $accumulated === [] ? \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok : \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint,
            $accumulated === [] ? UserMessage::DiagnosisRefusalsNormal : UserMessage::DiagnosisRefusalsAccumulated,
            $details,
            $this->clock->now(),
            // Not urgent: the counters include reasons every visitor causes alone, such as a sign-in
            // that was cancelled or ran out, so a visitor could otherwise switch the state of the
            // start page. What locks everybody out is reported as a disruption (ANF-KERN-638 (a)).
            'counters of refused sign-ins'
        );
    }
    /**
     * Runs D8.
     *
     * @return DiagnosisResult The result.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function pending(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $waiting = $this->pending->waiting();
        $orphaned = $this->pending->orphanedLinks();
        $details = ['waiting' => $waiting, 'orphaned_links' => $orphaned];
        [$status, $message, $values] = match (\true) {
            $waiting === 1 => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisOnePersonWaiting, []],
            $waiting > 1 => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisPeopleWaiting, [(string) $waiting]],
            $orphaned > 0 => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisOrphanedLinks, [(string) $orphaned]],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisNothingPending, []],
        };
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::PENDING, $status, $message, $details, $this->clock->now(), 'links and waiting room', $values);
    }
    /**
     * Runs D9.
     *
     * @return DiagnosisResult The result.
     */
    private function versions(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $update = $this->system->availableUpdate();
        $details = ['plugin_version' => $this->system->pluginVersion(), 'system' => $this->system->systemName() . ' ' . $this->system->systemVersion(), 'php_version' => \PHP_VERSION, 'available_update' => $update ?? ''];
        [$status, $message, $values] = match (\true) {
            $update !== null && $this->system->updateIsSecurityFix() === \true => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisSecurityUpdate, [$update]],
            $update !== null => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisUpdateAvailable, [$update]],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisUpToDate, [$this->system->pluginVersion()]],
        };
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::VERSIONS, $status, $message, $details, $this->clock->now(), 'system and plugin', $values);
    }
}

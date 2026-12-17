<?php

/**
 * The diagnosis's view of the open disruptions and whether the administrators heard of them.
 *
 * Use cases UC-03 (step 3) and UC-30 (step 4). Requirement ANF-KERN-505 (2) (if the website cannot
 * send e-mails, the disruption stands in the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the open disruptions of {@see IncidentNotices}: none is in order; open ones whose e-mail went
 * out are a hint; one whose e-mail reached nobody is an error, because then nobody else knows of it.
 */
final class IncidentsCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'incidents';
    /**
     * Creates the check.
     *
     * @param IncidentNotices $incidents The notices of disruptions.
     * @param Clock           $clock     The current time.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\IncidentNotices $incidents, private readonly Clock $clock)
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
        $open = $this->incidents->open();
        $notSent = array_values(array_filter($open, static fn(\TuurioId\Core\Diagnostics\Api\IncidentState $state): bool => $state->mailedAt === null));
        $details = ['open' => array_map(static fn(\TuurioId\Core\Diagnostics\Api\IncidentState $state): string => $state->incident->value, $open), 'not_sent' => array_map(static fn(\TuurioId\Core\Diagnostics\Api\IncidentState $state): string => $state->incident->value, $notSent)];
        $scope = array_filter($open, static fn(\TuurioId\Core\Diagnostics\Api\IncidentState $state): bool => $state->incident === \TuurioId\Core\Diagnostics\Api\Incident::ScopeRefused) !== [];
        [$status, $message] = match (\true) {
            $open === [] => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisIncidentsNone],
            $scope => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisScopeRefused],
            $notSent !== [] => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisIncidentsNotSent],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisIncidentsOpen],
        };
        // An open disruption of the sign-in is urgent also once its e-mail is out (ANF-KERN-638 (a)).
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, $status, $message, $details, $this->clock->now(), 'notices of disruptions', urgentHint: $status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint)];
    }
}

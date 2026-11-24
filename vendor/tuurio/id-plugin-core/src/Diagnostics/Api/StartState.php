<?php

/**
 * The state of the sign-in the start page shows in one sentence.
 *
 * Use case UC-03. Requirement ANF-KERN-638 (a): "runs", "runs with limits" or "does not run", derived
 * from the diagnosis (ANF-KERN-621). "Does not run" only where the sign-in through Tuurio itself cannot
 * work; every other finding is "runs with limits".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The three states of the start page, read from the results of the diagnosis.
 *
 * The diagnosis decides, so the two pages never contradict each other: everything in order is "runs";
 * an error that stops every sign-in through Tuurio ({@see self::STOPPING}, or a sentence the system
 * binding names) is "does not run"; any other finding, also another error such as an unreachable
 * address for logout notices, is "runs with limits".
 */
enum StartState : string
{
    /**
     * Every check of the diagnosis is in order.
     */
    case Runs = 'runs';
    /**
     * The diagnosis has a finding that does not stop the sign-in, or a check could not run.
     */
    case Limited = 'limited';
    /**
     * The diagnosis has an error that stops every sign-in through Tuurio.
     */
    case Stopped = 'stopped';
    /**
     * The sentences of the core's checks whose error stops every sign-in through Tuurio: no
     * connection, discovery or keys of the tenant, an invalid certificate, refused or unreadable
     * access data, a blocked return address, changed registered addresses, a clock too far off, and
     * scopes Tuurio refuses. A failed test sign-in of one administrator is not among them: it can
     * have a cause of that one account.
     */
    public const STOPPING = [UserMessage::DiagnosisNotConnected, UserMessage::DiagnosisDiscoveryFailed, UserMessage::DiagnosisKeysFailed, UserMessage::DiagnosisCertificateInvalid, UserMessage::DiagnosisServerTrustOutdated, UserMessage::DiagnosisCredentialsRejected, UserMessage::DiagnosisSecretUnreadable, UserMessage::DiagnosisReturnBlocked, UserMessage::DiagnosisAddressesChanged, UserMessage::DiagnosisClockSkew, UserMessage::DiagnosisScopeRefused];
    /**
     * Returns the state for the results of a diagnosis.
     *
     * @param list<DiagnosisResult> $results      The results.
     * @param list<string>          $hostStopping The keys of the binding's sentences whose error stops
     *                                            every sign-in through Tuurio, for example a second
     *                                            step of another extension that locks the sign-in.
     *
     * @return self The state of the start page.
     */
    public static function of(array $results, array $hostStopping = []): self
    {
        $state = self::Runs;
        foreach ($results as $result) {
            if (self::stops($result, $hostStopping)) {
                return self::Stopped;
            }
            if ($result->status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok) {
                $state = self::Limited;
            }
        }
        return $state;
    }
    /**
     * Tells whether a result stops every sign-in through Tuurio.
     *
     * @param DiagnosisResult $result       The result.
     * @param list<string>    $hostStopping The keys of the binding's sentences that stop it.
     *
     * @return bool True for an error with a sentence of {@see self::STOPPING} or of $hostStopping.
     */
    public static function stops(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result, array $hostStopping = []): bool
    {
        return $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error && (in_array($result->message, self::STOPPING, \true) || $result->hostMessageKey !== null && in_array($result->hostMessageKey, $hostStopping, \true));
    }
}

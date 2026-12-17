<?php

/**
 * The state of the sign-in the start page shows.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (a): three values. "Does not run" if the
 * diagnosis (ANF-KERN-621) or the system binding reports a reason why nobody can sign in through
 * Tuurio; "runs, needs you" if the sign-in runs and at least one urgent point is open; otherwise
 * "runs". Everything else that is open does not change the state.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The three states of the start page, read from the results of the diagnosis and from what is open.
 *
 * One function decides ({@see self::of()}), so the start page, its two blocks and the notice at the
 * top of the other pages never contradict each other. An error that stops every sign-in through
 * Tuurio ({@see self::STOPPING}, or a sentence the system binding names) is "does not run". An urgent
 * point is "runs, needs you": a result of the diagnosis that says so itself
 * ({@see DiagnosisResult::urgent()}) or an open thing its source marks as urgent
 * ({@see OpenItem::$urgent}). Any other finding, such as an open point of the checklist or a check
 * outside the connection that could not run, leaves the state at "runs" and stands in the second
 * block of the page.
 */
enum StartState : string
{
    /**
     * The sign-in runs and no urgent point is open.
     */
    case Runs = 'runs';
    /**
     * The sign-in runs and at least one urgent point is open.
     */
    case NeedsYou = 'needs_you';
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
     * Returns the state for the results of a diagnosis and for what else is open.
     *
     * @param list<DiagnosisResult> $results      The results.
     * @param list<string>          $hostStopping The keys of the binding's sentences whose error stops
     *                                            every sign-in through Tuurio, for example a second
     *                                            step of another extension that locks the sign-in.
     * @param list<OpenItem>        $items        What else is open; only an urgent item changes the
     *                                            state.
     *
     * @return self The state of the start page.
     */
    public static function of(array $results, array $hostStopping = [], array $items = []): self
    {
        $urgent = \false;
        foreach ($results as $result) {
            if (self::stops($result, $hostStopping)) {
                return self::Stopped;
            }
            $urgent = $urgent || $result->urgent();
        }
        foreach ($items as $item) {
            $urgent = $urgent || $item->urgent;
        }
        return $urgent ? self::NeedsYou : self::Runs;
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

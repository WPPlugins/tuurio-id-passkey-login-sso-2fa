<?php

/**
 * What the start page reads: the state of the sign-in, what is open, the figures and the last events.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638: (a) the state of the sign-in with its cause,
 * (a1) three figures, (b) what is open, and (c) the last important events. With ANF-KERN-746 (f): a
 * check that could not run is never in order.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditEntry;
/**
 * Holds the answer of {@see StartPage::overview()}; it only describes.
 *
 * These are the facts of the diagnostics, independent of any page: which state the sign-in is in and
 * why, which results of the diagnosis are not in order, what else is open and whether each of them is
 * urgent, the figures and the last important events. How a page arranges them, in which block a line
 * stands and which hint a page already shows in another form, is decided by the administration
 * (`TuurioId\Core\Admin\Api\StartOverview`), which reads these facts and changes nothing.
 *
 * Example: `if ($facts->items === [] && $facts->findings === []) { echo 'Nothing is open.'; }`
 */
final class StartFacts
{
    /**
     * Creates the facts.
     *
     * @param StartState            $state      The state of the sign-in.
     * @param DiagnosisResult|null  $reason     The result of the diagnosis whose sentence names cause
     *                                          and next step of the state; null for "runs", and for
     *                                          "runs, needs you" while only an open thing is urgent.
     * @param list<DiagnosisResult> $findings   Every result of the diagnosis that is not in order, in
     *                                          the order of the diagnosis.
     * @param list<OpenItem>        $items      What else is open, each identifier once, in the order
     *                                          to show: what the page counts itself first, then what
     *                                          the further sources report ({@see OpenItemSource}).
     * @param StartFigures          $figures    The three figures.
     * @param list<AuditEntry>      $events     The newest important entries of the log
     *                                          ({@see StartPage::IMPORTANT}), the newest first; at
     *                                          most {@see StartPage::EVENTS}.
     * @param string|null           $senderArea The first area without sender details, the main area
     *                                          first, which the link of {@see OpenItem::SENDER} leads
     *                                          to; null while nothing is missing (ANF-KERN-742 (e)).
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\StartState $state, public readonly ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult $reason, public readonly array $findings, public readonly array $items, public readonly \TuurioId\Core\Diagnostics\Api\StartFigures $figures, public readonly array $events, public readonly ?string $senderArea = null)
    {
    }
}

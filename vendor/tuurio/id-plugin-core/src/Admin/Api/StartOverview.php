<?php

/**
 * What the start page of the plugin shows, arranged in its two blocks.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638: (a) the state of the sign-in with its cause,
 * (a1) three figures, (b) only what is open, in two blocks, and (c) the last important events. With
 * ANF-KERN-746 (f): "nothing is open" only if every check ran and is in order. ANF-KERN-703: the
 * arrangement of a page belongs to the administration, not to the diagnostics that find the facts.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Diagnostics\Api\DiagnosisResult;
use TuurioId\Core\Diagnostics\Api\OpenItem;
use TuurioId\Core\Diagnostics\Api\StartFacts;
use TuurioId\Core\Diagnostics\Api\StartFigures;
use TuurioId\Core\Diagnostics\Api\StartPage;
use TuurioId\Core\Diagnostics\Api\StartState;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Arranges the facts of {@see StartPage::overview()} for the page; it only describes.
 *
 * The facts ({@see StartFacts}) say what is so; this class says where it stands on the page. It
 * carries the facts unchanged in the same properties and adds the decisions of the page: which line
 * stands in which block, and which hint the page leaves out because it shows it in another form.
 *
 * The two blocks of the page are read from here and nowhere else. The first block holds the urgent
 * points: {@see self::urgentFindings()} and {@see self::urgentItems()}. The second block holds
 * everything else that is open: {@see self::otherFindings()} and {@see self::otherItems()}. A line is
 * a result of the diagnosis, whose sentence the result carries, or an open thing with its number,
 * whose sentence and link the binding chooses by the identifier.
 *
 * Example: `if (StartOverview::of($facts)->nothingOpen()) { echo 'Nothing is open.'; }`
 */
final class StartOverview
{
    /**
     * Hints of the diagnosis the page already shows in another form: the people in the waiting room
     * are a figure ({@see StartFigures::$waiting}) and no line of a block (ANF-KERN-638 (b)), and
     * the open points of the checklist are the line {@see OpenItem::HARDENING} with their number.
     * Showing the hint as well would show one open thing twice.
     */
    public const SHOWN_ELSEWHERE = [UserMessage::DiagnosisOnePersonWaiting, UserMessage::DiagnosisPeopleWaiting, UserMessage::DiagnosisHardeningOpen];
    /**
     * Creates the overview; {@see self::of()} creates it from the facts of the diagnostics.
     *
     * @param StartState            $state      The state of the sign-in.
     * @param DiagnosisResult|null  $reason     The result of the diagnosis whose sentence names cause
     *                                          and next step of the state; null for "runs", and for
     *                                          "runs, needs you" while only an open thing is urgent
     *                                          ({@see self::urgentItems()}).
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
    public function __construct(public readonly StartState $state, public readonly ?DiagnosisResult $reason, public readonly array $findings, public readonly array $items, public readonly StartFigures $figures, public readonly array $events, public readonly ?string $senderArea = null)
    {
    }
    /**
     * Arranges the facts the diagnostics read for the start page.
     *
     * @param StartFacts $facts The facts of {@see StartPage::overview()}.
     *
     * @return self The overview with the same state, cause, results, items, figures, events and area.
     */
    public static function of(StartFacts $facts): self
    {
        return new self($facts->state, $facts->reason, $facts->findings, $facts->items, $facts->figures, $facts->events, $facts->senderArea);
    }
    /**
     * Returns the results of the diagnosis that are urgent points, for the first block.
     *
     * @return list<DiagnosisResult> The results, in the order of the diagnosis.
     */
    public function urgentFindings(): array
    {
        return array_values(array_filter($this->findings, static fn(DiagnosisResult $result): bool => $result->urgent()));
    }
    /**
     * Returns the open things that are urgent points, for the first block.
     *
     * @return list<OpenItem> The items, in the order to show.
     */
    public function urgentItems(): array
    {
        return array_values(array_filter($this->items, static fn(OpenItem $item): bool => $item->urgent));
    }
    /**
     * Returns the other results of the diagnosis that are not in order, for the second block.
     *
     * @return list<DiagnosisResult> The results that are not urgent, without those of
     *                               {@see self::SHOWN_ELSEWHERE}, in the order of the diagnosis.
     */
    public function otherFindings(): array
    {
        return array_values(array_filter($this->findings, static fn(DiagnosisResult $result): bool => !$result->urgent() && !in_array($result->message, self::SHOWN_ELSEWHERE, \true)));
    }
    /**
     * Returns the other open things, for the second block.
     *
     * @return list<OpenItem> The items that are not urgent, in the order to show.
     */
    public function otherItems(): array
    {
        return array_values(array_filter($this->items, static fn(OpenItem $item): bool => !$item->urgent));
    }
    /**
     * Returns the number of urgent points, which is the number of lines of the first block.
     *
     * @return int The number; 0 if the first block is left out.
     */
    public function urgentCount(): int
    {
        return count($this->urgentFindings()) + count($this->urgentItems());
    }
    /**
     * Tells whether nothing is open, so that the page says so expressly.
     *
     * @return bool True if neither block has a line. A check that could not run is a line, so the
     *              page never says "nothing is open" without knowing it.
     */
    public function nothingOpen(): bool
    {
        return $this->items === [] && $this->urgentFindings() === [] && $this->otherFindings() === [];
    }
}

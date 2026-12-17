<?php

/**
 * The start page of the plugin: whether the sign-in runs, and whether the administrator has to act.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638: only administrators reach it and it changes
 * nothing; (a) the state of the sign-in in one sentence with cause and next step, with three values
 * ({@see StartState}); (a1) three figures ({@see StartFigures}); (b) only what is open, in two
 * blocks: the urgent points, and everything else, which is the results of the diagnosis that are not
 * in order (ANF-KERN-621), four-eyes requests and a four-eyes approval that switched itself off
 * (ANF-KERN-423, ANF-KERN-425), decisions about extensions, open points of the checklist
 * (ANF-KERN-426), areas without sender details of the e-mails (ANF-KERN-742 (b), (e)), unconfirmed
 * entries of the limits (ANF-KERN-634), and whatever further sources report
 * ({@see OpenItemSource}), such as the note after an update (ANF-KERN-607) and the task about the
 * previous client (ANF-KERN-749 (f)); (c) the last ten entries of
 * the log that matter to an administrator ({@see self::IMPORTANT}), without secrets (ANF-KERN-631);
 * technical entries stay in the log. The links of (d) and every text are the binding's; how the page
 * arranges the facts in its two blocks is the administration's (`TuurioId\Core\Admin\Api\StartOverview`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Settings\Api\CoreSettings;
/**
 * Reads what the start page shows, fresh on every call, and keeps nothing.
 *
 * Who may read: an administrator of the installation, by the one definition the diagnosis uses
 * ({@see Diagnosis::administrator()}). The diagnosis is run afresh and without an entry of its own in
 * the log; a check that fetches something from Tuurio logs that fetch as it always does, and the last
 * events are read before the run, so that the list never starts with the entries of the visit itself.
 * The numbers come from the modules that own the lists; the number of open decisions about extensions
 * is the binding's, because the core knows no extension of a host system (ANF-KERN-703). The entries
 * of the log hold no secret by the rule of the log itself ({@see AuditTrail::FORBIDDEN_KEYS}).
 *
 * What is open: the page turns every number it counts itself into an {@see OpenItem} with a fixed
 * identifier and says for each whether it is an urgent point (ANF-KERN-638 (a)): four-eyes requests
 * and an approval that switched itself off are, the others are not. A further part that has
 * something open implements {@see OpenItemSource} and the binding hands all of them over as one
 * {@see OpenItems}; the page asks them on every call, only for an administrator and after the
 * diagnosis, and joins their items with its own by the rule of {@see OpenItems::joined()}. Sentence
 * and link of an item are the binding's, chosen by the identifier.
 *
 * The state ({@see StartState::of()}) follows the diagnosis and the urgent items together. Its
 * cause ({@see StartFacts::$reason}) is the first result that stops the sign-in; for "runs,
 * needs you" a check of the connection that could not run comes first, because the sentence then
 * says that the connection could not be checked, then the worst urgent result.
 *
 * Example, on the binding's start page:
 *
 * ```php
 * $facts = $startPage->overview($openDecisions);
 * if ($facts === null) {
 *     // not an administrator: answer as for any page the person may not open
 * }
 * ```
 */
final class StartPage
{
    /**
     * The number of entries of the log the page shows.
     */
    public const EVENTS = 10;
    /**
     * The number of the newest entries of the log the page looks through for {@see self::EVENTS}
     * important ones; with fewer among them it shows fewer.
     */
    public const LOOK_BACK = 1000;
    /**
     * The operations of the log that matter to an administrator (ANF-KERN-638 (c)): sign-ins and
     * refused or failed ones, linking and unlinking, new, locked and deleted accounts, the emergency
     * access, changed settings, decisions and news about extensions, a further administrator who joined, left or did not sign in
     * for long, the four-eyes approval that switched itself off, lapsed
     * four-eyes requests, disruptions and blocks of the sign-in, e-mails to administrators that were
     * not sent, the steps of the setup, switching the plugin on and updating it. Every other entry is
     * technical and stays in the log.
     */
    public const IMPORTANT = ['sign_in.completed', 'sign_in.refused', 'sign_in.failed', 'sign_in.not_linked', 'link.created', 'link.removed', 'link.refused', 'account.created', 'account.locked', 'account.deleted', 'emergency_access.used', 'emergency_access.failed', 'settings.changed', 'extension_notices.reported', 'extension_notices.decided', 'extension_version.changed', 'further_administrators.joined', 'further_administrators.left', 'further_administrators.long_unseen', 'further_administrators.alone_confirmed', 'four_eyes.switched_off', 'four_eyes.lapsed', 'incident.found', 'incident.resolved', 'sign_in_block.reported', 'sign_in_block.ended', 'administrator_mail.failed', 'setup.consent_given', 'setup.access_data_stored', 'setup.check_passed', 'setup.sender_saved', 'setup.sender_later', 'setup.sender_not_needed', 'lifecycle.activated', 'lifecycle.updated'];
    /**
     * The number of entries read from the log at a time.
     */
    private const PORTION = 500;
    /**
     * Creates the start page.
     *
     * @param Diagnosis          $diagnosis The diagnosis, which decides the state.
     * @param AuditReader        $log       The reader of the log.
     * @param AccountFigures     $figures   The numbers of the linked accounts and of the waiting room.
     * @param OpenApprovals      $approvals The open four-eyes requests, and whether the approval
     *                                      switched itself off.
     * @param HardeningChecklist $hardening The checklist that protects the access.
     * @param HostSessions       $sessions  The current session.
     * @param AccountDirectory   $accounts  The rights of its account.
     * @param CoreSettings       $settings  The stored settings, for the sender details.
     * @param SiteAreas          $areas     The areas of the installation.
     * @param ResidualRisks      $limits    The entries of the limits, for those nobody has confirmed.
     * @param OpenItemSource     $further   Every further part that can have something open, gathered
     *                                      by the binding ({@see OpenItems}); without any, nothing
     *                                      further is open.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\Diagnosis $diagnosis, private readonly \TuurioId\Core\Diagnostics\Api\AuditReader $log, private readonly \TuurioId\Core\Diagnostics\Api\AccountFigures $figures, private readonly \TuurioId\Core\Diagnostics\Api\OpenApprovals $approvals, private readonly HardeningChecklist $hardening, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly CoreSettings $settings, private readonly SiteAreas $areas, private readonly \TuurioId\Core\Diagnostics\Api\ResidualRisks $limits, private readonly \TuurioId\Core\Diagnostics\Api\OpenItemSource $further = new \TuurioId\Core\Diagnostics\Api\OpenItems())
    {
    }
    /**
     * Reads the overview for the person of the current session.
     *
     * @param int          $extensions   The number of other extensions of the system that wait for a
     *                                   decision of an administrator which locks nothing, as the
     *                                   binding counts them; 0 for a binding without.
     * @param list<string> $hostStopping The keys of the binding's sentences whose error stops every
     *                                   sign-in through Tuurio ({@see StartState::of()}).
     *
     * @return StartFacts|null The facts, or null if the person is no administrator of the
     *                         installation.
     *
     * @throws \RuntimeException If a store fails, or if a further source cannot read its state: the
     *                           page then shows the failure instead of an overview that lacks what
     *                           the source would have reported.
     *
     * @phpstan-impure
     */
    public function overview(int $extensions = 0, array $hostStopping = []): ?\TuurioId\Core\Diagnostics\Api\StartFacts
    {
        if (\TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts) === null) {
            return null;
        }
        // Read before the diagnosis runs, so that the list never starts with what this visit logs.
        $events = $this->events();
        $report = $this->diagnosis->runChecks(\false);
        $findings = array_values(array_filter($report->results, static fn(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result): bool => $result->open()));
        $missing = CoreSettings::senderMissingIn($this->settings->snapshot(), $this->activeAreaIds());
        $items = \TuurioId\Core\Diagnostics\Api\OpenItems::joined($this->counted(max(0, $extensions), count($missing)), $this->further->openItems());
        $state = \TuurioId\Core\Diagnostics\Api\StartState::of($report->results, $hostStopping, $items);
        $accounts = $this->figures->linkedAccounts();
        return new \TuurioId\Core\Diagnostics\Api\StartFacts($state, self::reason($state, $findings, $hostStopping), $findings, $items, \TuurioId\Core\Diagnostics\Api\StartFigures::of($report->results, $accounts['linked'], $accounts['administrators'], $this->figures->waiting()), $events, $missing[0] ?? null);
    }
    /**
     * Includes sender details of every active area during address repairs (ANF-KERN-742).
     *
     * @return list<string> The stable identifiers, main area first.
     *
     * @throws \RuntimeException If the binding fails or supplies an unusable identifier.
     */
    private function activeAreaIds(): array
    {
        if ($this->areas instanceof DividedInstallation && $this->areas instanceof \IteratorAggregate && $this->areas->dividedIntoAreas()) {
            $ids = [];
            foreach (SiteArea::active($this->areas) as $id => $bases) {
                $ids[] = $id;
            }
            return $ids;
        }
        return array_map(static fn($area): string => $area->area, $this->areas->areas());
    }
    /**
     * Turns what the page counts itself into items, only what is open, in the order to show.
     *
     * Whether a kind is urgent is fixed here, by the list of ANF-KERN-638 (a): an open four-eyes
     * request and an approval that switched itself off are urgent points; decisions that lock
     * nothing, the checklist, the sender details and the limits are not.
     *
     * @param int $extensions The number of open decisions about extensions.
     * @param int $senders    The number of areas without sender details.
     *
     * @return list<OpenItem> The items.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function counted(int $extensions, int $senders): array
    {
        $items = [];
        $kinds = [[\TuurioId\Core\Diagnostics\Api\OpenItem::APPROVALS, $this->approvals->openCount(), \true], [\TuurioId\Core\Diagnostics\Api\OpenItem::FOUR_EYES_OFF, $this->approvals->switchedOffItself() ? 1 : 0, \true], [\TuurioId\Core\Diagnostics\Api\OpenItem::EXTENSIONS, $extensions, \false], [\TuurioId\Core\Diagnostics\Api\OpenItem::HARDENING, count($this->hardening->openItems()), \false], [\TuurioId\Core\Diagnostics\Api\OpenItem::SENDER, $senders, \false], [\TuurioId\Core\Diagnostics\Api\OpenItem::LIMITS, count($this->limits->pending()), \false]];
        foreach ($kinds as [$id, $number, $urgent]) {
            if ($number > 0) {
                $items[] = new \TuurioId\Core\Diagnostics\Api\OpenItem($id, $number, $urgent);
            }
        }
        return $items;
    }
    /**
     * Chooses the result whose sentence names cause and next step of the state.
     *
     * @param StartState            $state        The state.
     * @param list<DiagnosisResult> $findings     The results that are not in order.
     * @param list<string>          $hostStopping The keys of the binding's sentences that stop the
     *                                            sign-in.
     *
     * @return DiagnosisResult|null For "does not run" the first result that stops the sign-in; for
     *                              "runs, needs you" the first check of the connection that could
     *                              not run, otherwise the first of the worst urgent results, or null
     *                              if only an open thing is urgent; null for "runs".
     */
    private static function reason(\TuurioId\Core\Diagnostics\Api\StartState $state, array $findings, array $hostStopping): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        if ($state === \TuurioId\Core\Diagnostics\Api\StartState::Runs) {
            return null;
        }
        $reason = null;
        foreach ($findings as $result) {
            if ($state === \TuurioId\Core\Diagnostics\Api\StartState::Stopped) {
                if (\TuurioId\Core\Diagnostics\Api\StartState::stops($result, $hostStopping)) {
                    return $result;
                }
                continue;
            }
            if (!$result->urgent()) {
                continue;
            }
            if ($result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked) {
                // Urgent and not checked is a check of the connection: nobody knows whether it works.
                return $result;
            }
            if ($reason === null || $result->status->weight() > $reason->status->weight()) {
                $reason = $result;
            }
        }
        return $reason;
    }
    /**
     * Reads the newest important entries of the log.
     *
     * @return list<\TuurioId\Core\Binding\Api\AuditEntry> At most {@see self::EVENTS} entries whose
     *                                                        operation is in {@see self::IMPORTANT},
     *                                                        the newest first, from the newest
     *                                                        {@see self::LOOK_BACK} entries.
     *
     * @throws \RuntimeException If the log cannot be read.
     */
    private function events(): array
    {
        $found = [];
        $after = null;
        for ($read = 0; $read < self::LOOK_BACK && count($found) < self::EVENTS; $read += self::PORTION) {
            $portion = $this->log->read(new AuditQuery(afterId: $after, limit: min(self::PORTION, self::LOOK_BACK - $read), newestFirst: \true)) ?? [];
            foreach ($portion as $entry) {
                if (count($found) < self::EVENTS && in_array($entry->action, self::IMPORTANT, \true)) {
                    $found[] = $entry;
                }
                $after = $entry->id;
            }
            if (count($portion) < self::PORTION) {
                break;
            }
        }
        return $found;
    }
}

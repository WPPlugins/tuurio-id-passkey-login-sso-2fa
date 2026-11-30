<?php

/**
 * The start page of the plugin: whether the sign-in runs, and whether the administrator has to act.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638: only administrators reach it and it changes
 * nothing; (a) the state of the sign-in in one sentence with cause and next step, derived from the
 * diagnosis (ANF-KERN-621); (b) only what is open, with number: waiting room, four-eyes requests,
 * decisions about extensions, open points of the checklist (ANF-KERN-426); (c) the last ten entries of
 * the log that matter to an administrator ({@see self::IMPORTANT}), without secrets (ANF-KERN-631);
 * technical entries stay in the log. The links of (d) and every text are the binding's.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Protection\Api\HardeningChecklist;
/**
 * Reads what the start page shows, fresh on every call, and keeps nothing.
 *
 * Who may read: an administrator of the installation, by the one definition the diagnosis uses
 * ({@see Diagnosis::administrator()}). The state is the overall state of the diagnosis, run afresh and
 * without an entry of its own in the log; a check that fetches something from Tuurio logs that fetch
 * as it always does, and the last events are read before the run, so that the list never starts with
 * the entries of the visit itself. The numbers come from the modules that own the lists; the number of open
 * decisions about extensions is the binding's, because the core knows no extension of a host system
 * (ANF-KERN-703). The entries of the log hold no secret by the rule of the log itself
 * ({@see AuditTrail::FORBIDDEN_KEYS}).
 *
 * Example, on the binding's start page:
 *
 * ```php
 * $overview = $startPage->overview($openDecisions);
 * if ($overview === null) {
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
    public const IMPORTANT = ['sign_in.completed', 'sign_in.refused', 'sign_in.failed', 'sign_in.not_linked', 'link.created', 'link.removed', 'link.refused', 'account.created', 'account.locked', 'account.deleted', 'emergency_access.used', 'emergency_access.failed', 'settings.changed', 'extension_notices.reported', 'extension_notices.decided', 'extension_version.changed', 'further_administrators.joined', 'further_administrators.left', 'further_administrators.long_unseen', 'further_administrators.alone_confirmed', 'four_eyes.switched_off', 'four_eyes.lapsed', 'incident.found', 'incident.resolved', 'sign_in_block.reported', 'sign_in_block.ended', 'administrator_mail.failed', 'setup.consent_given', 'setup.access_data_stored', 'setup.check_passed', 'lifecycle.activated', 'lifecycle.updated'];
    /**
     * The number of entries read from the log at a time.
     */
    private const PORTION = 500;
    /**
     * Creates the start page.
     *
     * @param Diagnosis          $diagnosis The diagnosis, which decides the state.
     * @param AuditReader        $log       The reader of the log.
     * @param AccountFigures     $figures   The number of people in the waiting room.
     * @param OpenApprovals      $approvals The number of open four-eyes requests.
     * @param HardeningChecklist $hardening The checklist that protects the access.
     * @param HostSessions       $sessions  The current session.
     * @param AccountDirectory   $accounts  The rights of its account.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\Diagnosis $diagnosis, private readonly \TuurioId\Core\Diagnostics\Api\AuditReader $log, private readonly \TuurioId\Core\Diagnostics\Api\AccountFigures $figures, private readonly \TuurioId\Core\Diagnostics\Api\OpenApprovals $approvals, private readonly HardeningChecklist $hardening, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts)
    {
    }
    /**
     * Reads the overview for the person of the current session.
     *
     * @param int          $extensions   The number of other extensions of the system that wait for a
     *                                   decision of an administrator, as the binding counts them; 0
     *                                   for a binding without.
     * @param list<string> $hostStopping The keys of the binding's sentences whose error stops every
     *                                   sign-in through Tuurio ({@see StartState::of()}).
     *
     * @return StartOverview|null The overview, or null if the person is no administrator of the
     *                            installation.
     *
     * @throws \RuntimeException If a store fails.
     *
     * @phpstan-impure
     */
    public function overview(int $extensions = 0, array $hostStopping = []): ?\TuurioId\Core\Diagnostics\Api\StartOverview
    {
        if (\TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts) === null) {
            return null;
        }
        // Read before the diagnosis runs, so that the list never starts with what this visit logs.
        $events = $this->events();
        $report = $this->diagnosis->runChecks(\false);
        $state = \TuurioId\Core\Diagnostics\Api\StartState::of($report->results, $hostStopping);
        // The reason is the first result that stops the sign-in; otherwise the first of the worst.
        $reason = null;
        $findings = 0;
        foreach ($report->results as $result) {
            if ($result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok) {
                continue;
            }
            $findings++;
            $better = $state === \TuurioId\Core\Diagnostics\Api\StartState::Stopped ? $reason === null && \TuurioId\Core\Diagnostics\Api\StartState::stops($result, $hostStopping) : $reason === null || $result->status->weight() > $reason->status->weight();
            if ($better) {
                $reason = $result;
            }
        }
        $open = array_filter([\TuurioId\Core\Diagnostics\Api\StartOverview::WAITING => $this->figures->waiting(), \TuurioId\Core\Diagnostics\Api\StartOverview::APPROVALS => $this->approvals->openCount(), \TuurioId\Core\Diagnostics\Api\StartOverview::EXTENSIONS => max(0, $extensions), \TuurioId\Core\Diagnostics\Api\StartOverview::HARDENING => count($this->hardening->openItems())], static fn(int $number): bool => $number > 0);
        return new \TuurioId\Core\Diagnostics\Api\StartOverview($state, $reason, $findings, $open, $events);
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

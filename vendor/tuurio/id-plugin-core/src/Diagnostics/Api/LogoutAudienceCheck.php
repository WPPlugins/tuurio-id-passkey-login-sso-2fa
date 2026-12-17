<?php

/**
 * The diagnosis's view of sign-out messages that were meant for another website connection (D15).
 *
 * Use cases UC-03 (D15) and UC-14 (F5). Requirements ANF-KERN-635 (a hint from the log that is still
 * kept, with count, last time and client IDs; no claim about the cause; the diagnosis changes no
 * connection), ANF-KERN-621 (D15 tells nothing about the delivery when the log holds no such entry)
 * and ANF-KERN-631.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Counts the refused sign-out messages for another client ID in the log.
 *
 * The entries are those the sign-out of messages from Tuurio writes with the reason
 * {@see OidcFailure::OTHER_CLIENT}; the log keeps them for
 * {@see AuditRetention::KEEP_DAYS} days, so the check reads that span. A found entry is a hint, not an
 * error: the website's own sign-out messages may arrive all the same, and the cause stays open (for
 * example another entry of this website at the sign-in service that sends to the same address).
 * Without such an entry the check says only that none was found.
 *
 * The check reads the log as it stands when it starts: it notes the newest entry of the span first
 * and stops when the reading in the order of appending reaches it. Reading until a page is empty
 * would never end on a log that grows while it is read, for example while a website receives a flood
 * of refused sign-out messages; a request then runs out of its time. Entries appended meanwhile count
 * at the next run. The identifiers are compared for equality only, so the check needs no form of
 * them beyond what {@see AuditLog::find()} promises; it does not use `until`, so that entries the
 * log holds with a later time count as well.
 */
final class LogoutAudienceCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'logout_audience';
    /**
     * The largest number of client IDs the details name.
     */
    private const MAX_CLIENT_IDS = 10;
    /**
     * Entries read per call of the log.
     */
    private const PAGE = 500;
    /**
     * Seconds of a day.
     */
    private const DAY = 86400;
    /**
     * Creates the check.
     *
     * @param AuditLog $log   The log.
     * @param Clock    $clock The clock.
     */
    public function __construct(private readonly AuditLog $log, private readonly Clock $clock)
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
     *
     * @return non-empty-list<DiagnosisResult> The one result: in order, or a hint with count, last time
     *                                         and client IDs.
     *
     * @throws \RuntimeException If the log cannot be read.
     */
    public function results(): array
    {
        $now = $this->clock->now();
        $since = $now - \TuurioId\Core\Diagnostics\Api\AuditRetention::KEEP_DAYS * self::DAY;
        $count = 0;
        $last = 0;
        $clientIds = [];
        // The log as it stands now: entries appended while the check reads count at the next run.
        $newest = $this->log->find(new AuditQuery(since: $since, limit: 1, newestFirst: \true));
        $end = $newest[0]->id ?? null;
        $after = null;
        while ($end !== null) {
            $entries = $this->log->find(new AuditQuery(since: $since, afterId: $after, limit: self::PAGE));
            foreach ($entries as $entry) {
                $after = $entry->id;
                $this->tally($entry, $count, $last, $clientIds);
                if ($entry->id === $end) {
                    break 2;
                }
            }
            if ($entries === [] || $after === null) {
                break;
            }
        }
        if ($count === 0) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisLogoutOtherClientNone, [], $now, 'log of sign-out messages')];
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisLogoutOtherClient, ['count' => (string) $count, 'last' => gmdate('Y-m-d\TH:i:s\Z', $last), 'client_ids' => implode(', ', $clientIds)], $now, 'log of sign-out messages')];
    }
    /**
     * Counts an entry if it is a refused sign-out message for another client ID.
     *
     * @param AuditEntry   $entry     The entry.
     * @param int          $count     The number of such entries so far; raised by one for this one.
     * @param int          $last      The latest time of such an entry so far.
     * @param list<string> $clientIds The client IDs named so far, at most {@see self::MAX_CLIENT_IDS}.
     */
    private function tally(AuditEntry $entry, int &$count, int &$last, array &$clientIds): void
    {
        if ($entry->action !== 'logout.rejected' || ($entry->details['reason'] ?? null) !== OidcFailure::OTHER_CLIENT) {
            return;
        }
        $count++;
        $last = max($last, $entry->at);
        $clientId = $entry->details['client_id'] ?? null;
        if (is_string($clientId) && !in_array($clientId, $clientIds, \true) && count($clientIds) < self::MAX_CLIENT_IDS) {
            $clientIds[] = $clientId;
        }
    }
}

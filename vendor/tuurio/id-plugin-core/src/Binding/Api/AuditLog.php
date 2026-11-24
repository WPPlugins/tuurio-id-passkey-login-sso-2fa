<?php

/**
 * The storage of the core's log, which administrators read and which forgets entries after its period.
 *
 * Use cases UC-26, UC-33 and UC-34. Requirements ANF-KERN-631 (the log can be read only by
 * administrators and not changed through the interface; entries are stored so that injected characters
 * create no false entries; entries are deleted after the period, e-mail addresses in them made
 * unrecognisable earlier), ANF-KERN-625 (an extract for the audit report), ANF-KERN-629 (removing the
 * plugin deletes the log) and ANF-KERN-633 (all entries about a person can be found).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, for example as a database table with one column per field.
 *
 * The binding stores every field of {@see AuditEntry} separately and returns it unchanged; it never
 * joins fields into one line of text. It offers no way to change an entry, only the deletions below.
 * Who may read the log is checked by the core before it calls {@see self::find()}. The contract test
 * `AuditLogContract` holds these guarantees; every binding runs it against its own storage.
 */
interface AuditLog
{
    /**
     * Appends an entry.
     *
     * @param AuditEntry $entry The entry; its identifier is ignored.
     *
     * @return string The identifier the store gave the entry; later entries get identifiers that
     *                {@see AuditQuery::$afterId} orders after it.
     *
     * @throws \RuntimeException If the store fails; then the entry is lost and the operation that wrote
     *                           it goes on (ANF-KERN-631).
     */
    public function append(\TuurioId\Core\Binding\Api\AuditEntry $entry): string;
    /**
     * Finds entries in the order they were appended, or in the reverse order for a query that asks for
     * the newest first ({@see AuditQuery::$newestFirst}).
     *
     * The binding promises at most the query's limit per call, not a full page: a storage may answer
     * with fewer entries although more follow, for example when it stops at a size of its own. Only an
     * empty answer means that no matching entry follows {@see AuditQuery::$afterId} in the order of the
     * query: after it for the order of appending, before it for the newest first. A caller that needs
     * every entry therefore asks again after the last entry it received until the answer is empty.
     * The filters apply before the limit is counted, and {@see AuditQuery::$afterId} is a position in
     * the order, not an entry that must still exist: an entry deleted after its period between two
     * calls neither ends the list nor starts it again. The contract test `AuditLogContract` also
     * asks a binding for full pages while entries follow; the core still reads to the empty answer.
     *
     * @param AuditQuery $query The filters.
     *
     * @return list<AuditEntry> The next matching entries after {@see AuditQuery::$afterId} in the order
     *                          of the query, each with its identifier, at most the query's limit;
     *                          empty after the last.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function find(\TuurioId\Core\Binding\Api\AuditQuery $query): array;
    /**
     * Deletes every entry from before a time.
     *
     * @param int $before The time in seconds since 1970 (UTC); entries at this time stay.
     *
     * @return int The number of entries deleted.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function deleteBefore(int $before): int;
    /**
     * Removes the e-mail address from every entry from before a time; the rest of the entry stays.
     *
     * @param int $before The time in seconds since 1970 (UTC); entries at this time keep theirs.
     *
     * @return int The number of entries changed.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function forgetEmailsBefore(int $before): int;
}

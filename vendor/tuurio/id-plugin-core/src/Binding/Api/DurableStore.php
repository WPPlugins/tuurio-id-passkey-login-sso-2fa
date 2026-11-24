<?php

/**
 * Entries on the server that live for days or until they are deleted, in named collections that can be
 * listed: waiting room, refusals with their blocking period, states of accounts, four-eyes requests,
 * the state of the emergency access, reported incidents.
 *
 * Use cases UC-10, UC-11, UC-15, UC-21, UC-22, UC-24, UC-25, UC-26, UC-30 and UC-05. Requirements
 * ANF-KERN-112 (one waiting-room entry per identifier and pool, listed for the administrator),
 * ANF-KERN-115 (a refusal is remembered for the blocking period), ANF-KERN-122 and ANF-KERN-127 (the
 * states "address unchecked" and "address match open"), ANF-KERN-136 (one indivisible step decides),
 * ANF-KERN-137 (completed operations are deleted; a block against reuse of the emergency access stays),
 * ANF-KERN-406, ANF-KERN-423 to ANF-KERN-425, ANF-KERN-505 (one e-mail per incident), ANF-KERN-628 and
 * ANF-KERN-630 (the accounts locked at switching off), ANF-KERN-629 and ANF-KERN-633 (everything can be
 * listed and deleted).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, for example as a database table with the columns collection, key,
 * value and deadline and a unique index on collection and key.
 *
 * {@see ShortLivedStore} holds what lives minutes; this store holds what lives longer and must be
 * listed. Collections match {@see self::COLLECTION_PATTERN}; keys are 1 to 128 printable ASCII
 * characters; values at most 64 KiB of text. Deadlines are seconds since 1970 (UTC) and are compared
 * with the binding's current time: an entry whose deadline is reached no longer exists for any
 * operation, even before the binding removes it. Every operation is indivisible, as in
 * {@see ShortLivedStore}. The contract test `DurableStoreContract` holds these guarantees; every
 * binding runs it against its own store.
 */
interface DurableStore
{
    /**
     * Pattern of a collection name.
     */
    public const COLLECTION_PATTERN = '/^[a-z][a-z0-9_.-]{0,63}$/D';
    /**
     * Stores a value only if the key holds none.
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $value      The value.
     * @param int|null $expiresAt  The deadline, or null for none.
     *
     * @return bool True if stored; false if the key holds a value; of two concurrent calls exactly one
     *              stores.
     *
     * @throws \RuntimeException If the store fails; then nothing was stored.
     */
    public function add(string $collection, string $key, string $value, ?int $expiresAt): bool;
    /**
     * Stores a value, replacing any value under the key.
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $value      The value.
     * @param int|null $expiresAt  The deadline, or null for none.
     *
     * @throws \RuntimeException If the store fails; then the previous value stays.
     */
    public function put(string $collection, string $key, string $value, ?int $expiresAt): void;
    /**
     * Reads a value.
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     *
     * @return DurableEntry|null The entry, or null if there is none.
     *
     * @phpstan-impure
     */
    public function get(string $collection, string $key): ?\TuurioId\Core\Binding\Api\DurableEntry;
    /**
     * Replaces a value only if the key still holds exactly the expected value, in one indivisible step.
     *
     * As {@see ShortLivedStore::replace()}: a caller that read a value and writes after another caller
     * changed it fails instead of overwriting the newer value (ANF-KERN-136).
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $expected   The value the key must still hold, compared byte for byte.
     * @param string   $value      The new value.
     * @param int|null $expiresAt  The new deadline, or null for none.
     *
     * @return bool True if replaced; false if the key holds another value or none.
     *
     * @throws \RuntimeException If the store fails; then the value is unchanged.
     */
    public function replace(string $collection, string $key, string $expected, string $value, ?int $expiresAt): bool;
    /**
     * Removes a value; removing a missing value is not an error.
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function delete(string $collection, string $key): void;
    /**
     * Lists the entries of a collection in the byte order of their keys, one page at a time.
     *
     * The core reads every list to its end and takes a page shorter than `$limit` as the last one. So a
     * page holds exactly `$limit` entries while that many follow: entries past their deadline are left
     * out before the page is counted, not after. `$afterKey` is a position in the order, not an entry
     * that must still exist: deleting it between two pages neither ends the list nor starts it again.
     * The contract test `DurableStoreContract` checks this.
     *
     * @param string       $collection The collection.
     * @param string|null  $afterKey   The key of the last entry of the previous page, or null for the
     *                                 first page.
     * @param positive-int $limit      The largest number of entries to return.
     *
     * @return list<DurableEntry> The next entries whose deadline is not reached, exactly `$limit` while
     *                            that many follow; empty after the last.
     *
     * @phpstan-impure
     */
    public function entries(string $collection, ?string $afterKey, int $limit): array;
    /**
     * Removes entries whose deadline is reached, in every collection.
     *
     * The core calls it from a periodic task (ANF-KERN-137); expired entries are invisible before.
     * A call removes exactly `$limit` entries while that many are expired, so a caller that calls again
     * until it gets fewer than `$limit` removes every expired entry.
     *
     * @param positive-int $limit The largest number of entries to remove in this call.
     *
     * @return int The number of entries removed, `$limit` while more remain.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function removeExpired(int $limit): int;
    /**
     * Removes every entry of a collection.
     *
     * @param string $collection The collection.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function clear(string $collection): void;
}

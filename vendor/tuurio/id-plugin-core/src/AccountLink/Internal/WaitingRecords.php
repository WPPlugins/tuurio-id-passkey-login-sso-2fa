<?php

/**
 * Reading the stored entries and refusals of the waiting room.
 *
 * Use cases UC-10 step 5b, UC-11 step 3, UC-20 step 1. Requirements ANF-KERN-112 (one entry per
 * Tuurio account and pool), ANF-KERN-114, ANF-KERN-130 and ANF-KERN-137, whose lists and counts
 * depend on reading every record; edge-case rule 8 (incomplete enumeration).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Turns the records of a waiting-room collection into entries, skipping unreadable ones.
 *
 * A record that cannot be read is treated as absent: it neither appears in a list nor stops one.
 *
 * Example:
 *
 * ```php
 * $entry = WaitingRecords::one($store, AccountKeys::WAITING, $key);
 * ```
 */
final class WaitingRecords
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Lists the readable records of a collection.
     *
     * The collection is read to its end ({@see Pages}): a cap would hide later entries from their
     * administrators and from every count (rule 8, ANF-KERN-112, ANF-KERN-114).
     *
     * @param DurableStore $store      The binding's durable store.
     * @param string       $collection The collection.
     *
     * @return list<WaitingEntry> Every readable record.
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function all(DurableStore $store, string $collection): array
    {
        $found = [];
        foreach (\TuurioId\Core\AccountLink\Internal\Pages::entries($store, $collection) as $stored) {
            try {
                $found[] = \TuurioId\Core\AccountLink\Internal\WaitingEntry::decode($stored->value);
            } catch (InvalidInput) {
                continue;
            }
        }
        return $found;
    }
    /**
     * Reads one record.
     *
     * @param DurableStore $store      The binding's durable store.
     * @param string       $collection The collection.
     * @param string       $key        The key.
     *
     * @return WaitingEntry|null The record, or null if there is none or it is unreadable.
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function one(DurableStore $store, string $collection, string $key): ?\TuurioId\Core\AccountLink\Internal\WaitingEntry
    {
        $stored = $store->get($collection, $key);
        if ($stored === null) {
            return null;
        }
        try {
            return \TuurioId\Core\AccountLink\Internal\WaitingEntry::decode($stored->value);
        } catch (InvalidInput) {
            return null;
        }
    }
}

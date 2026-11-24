<?php

/**
 * Reading a store of the binding to its end, page by page.
 *
 * Edge-case rule 8 (incomplete enumeration): every list the core reads from a store is read to its
 * end, with no silent cap. {@see LinkStore::listLinks()} and {@see DurableStore::entries()} promise only
 * that a page holds at most the number asked for and that the page after the last entry is empty; a
 * page with fewer entries does not end the list, for example because the store leaves out entries
 * whose deadline passed. Requirements ANF-KERN-112, ANF-KERN-114, ANF-KERN-130, ANF-KERN-628 and
 * ANF-KERN-633, whose lists depend on it.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Binding\Api\DurableEntry;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
/**
 * The one way the account module walks through the links and the durable records.
 *
 * Each page continues after the last entry of the one before and only an empty page ends the walk. The
 * entries come one at a time, so a caller may delete the entry it holds; the next page still begins
 * after it.
 *
 * Example:
 *
 * ```php
 * foreach (Pages::entries($store, AccountKeys::WAITING) as $entry) { ... }
 * ```
 */
final class Pages
{
    /**
     * The number of entries asked for per page.
     */
    public const SIZE = 100;
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Walks through every link.
     *
     * @param LinkStore $store The binding's link store.
     *
     * @return \Generator<int, LinkRecord> The links, in the store's order.
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function links(LinkStore $store): \Generator
    {
        $after = null;
        while (($batch = $store->listLinks($after, self::SIZE)) !== []) {
            foreach ($batch as $link) {
                $after = $link->account;
                yield $link;
            }
        }
    }
    /**
     * Walks through every record of a collection whose deadline has not passed.
     *
     * @param DurableStore $store      The durable store.
     * @param string       $collection The collection.
     *
     * @return \Generator<int, DurableEntry> The records, in the byte order of their keys.
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function entries(DurableStore $store, string $collection): \Generator
    {
        $after = null;
        while (($batch = $store->entries($collection, $after, self::SIZE)) !== []) {
            foreach ($batch as $entry) {
                $after = $entry->key;
                yield $entry;
            }
        }
    }
}

<?php

/**
 * Everything that waits for an administrator, gathered from all sources, in the two blocks of the
 * start page.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (b): the first block holds the urgent points
 * and is missing if there is none; the second holds everything else that is open. Criterion (7): what
 * is open appears in the right block with the right number.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Asks every source in the given order and joins what they report.
 *
 * It is the one place that decides to which block an item belongs, so that the state of the start
 * page, its two blocks and the notice at the top of the other pages cannot disagree: all of them read
 * {@see self::urgent()} and {@see self::other()} of the same object.
 *
 * Two sources that name the same identifier describe the same thing from two sides; their numbers are
 * added, the item stays where the first source put it, and it is urgent as soon as one of them says
 * so. Dropping the second report instead would hide open things.
 *
 * Example:
 *
 * ```php
 * $open = new OpenItems($updateNote, $hardening);
 * foreach ($open->urgent() as $item) {
 *     echo $item->id . ': ' . $item->count;
 * }
 * ```
 */
final class OpenItems implements \TuurioId\Core\Diagnostics\Api\OpenItemSource
{
    /**
     * The sources, in the order to ask and to show.
     *
     * @var list<OpenItemSource>
     */
    private readonly array $sources;
    /**
     * Creates the gathering.
     *
     * @param OpenItemSource ...$sources The sources, in the order to show.
     */
    public function __construct(\TuurioId\Core\Diagnostics\Api\OpenItemSource ...$sources)
    {
        $this->sources = array_values($sources);
    }
    /**
     * Returns everything that is open, each identifier once.
     *
     * Every call asks every source again; nothing is kept between two calls, so that a page never
     * shows what was open a moment ago.
     *
     * @return list<OpenItem> The items in the order of the sources.
     *
     * @throws \RuntimeException If a source cannot read its stored state; the items of the other
     *                           sources are not returned then, because a list that silently lacks a
     *                           source would read as "nothing more is open".
     */
    public function openItems(): array
    {
        $lists = [];
        foreach ($this->sources as $source) {
            $lists[] = $source->openItems();
        }
        return self::joined(...$lists);
    }
    /**
     * Joins lists of items by the one rule of this class: each identifier once, the numbers added,
     * the place of the first report, urgent as soon as one report says so.
     *
     * @param list<OpenItem> ...$lists The lists, in the order to show.
     *
     * @return list<OpenItem> The joined items.
     */
    public static function joined(array ...$lists): array
    {
        $items = [];
        foreach ($lists as $list) {
            foreach ($list as $item) {
                $known = $items[$item->id] ?? null;
                $items[$item->id] = $known === null ? $item : new \TuurioId\Core\Diagnostics\Api\OpenItem($item->id, $known->count + $item->count, $known->urgent || $item->urgent);
            }
        }
        return array_values($items);
    }
    /**
     * Returns the urgent points, the first block of the start page.
     *
     * @return list<OpenItem> The urgent items in the order of the sources; empty if there is none.
     *
     * @throws \RuntimeException If a source cannot read its stored state.
     */
    public function urgent(): array
    {
        return array_values(array_filter($this->openItems(), static fn(\TuurioId\Core\Diagnostics\Api\OpenItem $item): bool => $item->urgent));
    }
    /**
     * Returns everything else that is open, the second block of the start page.
     *
     * @return list<OpenItem> The items that are not urgent, in the order of the sources.
     *
     * @throws \RuntimeException If a source cannot read its stored state.
     */
    public function other(): array
    {
        return array_values(array_filter($this->openItems(), static fn(\TuurioId\Core\Diagnostics\Api\OpenItem $item): bool => !$item->urgent));
    }
}

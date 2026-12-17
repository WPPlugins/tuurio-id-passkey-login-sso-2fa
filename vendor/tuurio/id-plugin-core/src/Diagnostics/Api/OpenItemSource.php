<?php

/**
 * A place that knows things that wait for an administrator, as the start page reads it.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (b): only what is open, each line with its
 * number, urgent points apart from everything else.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by every part that has something open; the start page only reads the items.
 *
 * One interface for all of them keeps the start page free of knowledge about the single parts: a new
 * open thing is a new source, not a new parameter of the page.
 *
 * What an implementation must deliver:
 *
 * - {@see self::openItems()} reads the stored state afresh, for the whole installation, and changes
 *   nothing (ANF-KERN-638, criterion (5)).
 * - It returns an item only for what is open now; what is done has no item (criterion (2)).
 * - It names each identifier at most once and keeps the meaning of an identifier for good.
 * - It decides itself whether its thing is urgent after ANF-KERN-638 (a); nobody else overrides that.
 * - A store that cannot be read throws `\RuntimeException`; it never answers with an empty list
 *   instead, because a thing that could not be read must not count as "nothing is open".
 */
interface OpenItemSource
{
    /**
     * Returns what is open at this source.
     *
     * @return list<OpenItem> The items in the order to show; empty if nothing is open.
     *
     * @throws \RuntimeException If the stored state cannot be read.
     */
    public function openItems(): array;
}

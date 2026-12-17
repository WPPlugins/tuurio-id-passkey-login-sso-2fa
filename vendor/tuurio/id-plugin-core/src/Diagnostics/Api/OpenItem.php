<?php

/**
 * One thing that waits for an administrator, as the start page lists it.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (b): the start page shows only what is open, in
 * two blocks, each line with its number; the first block holds the urgent points after (a), the
 * second everything else. With ANF-KERN-607 (the note after an update) and ANF-KERN-749 (f) (the task
 * about the previous client), which stand in the second block.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Names what is open, how often, and whether it is urgent; it only describes.
 *
 * The identifier is the one thing the binding relies on: by it the binding chooses the sentence and
 * the page the line leads to, so an identifier never changes its meaning. The number is at least 1,
 * because a thing that is not open has no item at all: an empty line cannot arise, and "nothing is
 * open" stays a state the page can tell by an empty list.
 *
 * Example: `new OpenItem(OpenItem::UPDATE_NOTE, 1, false)`
 */
final class OpenItem
{
    /**
     * Identifier: four-eyes requests wait for a second person (ANF-KERN-423); an urgent point.
     */
    public const APPROVALS = 'approvals';
    /**
     * Identifier: the four-eyes approval switched itself off (ANF-KERN-425); an urgent point.
     */
    public const FOUR_EYES_OFF = 'four_eyes_off';
    /**
     * Identifier: other extensions of the system wait for a decision that locks nothing, as the
     * binding counts them.
     */
    public const EXTENSIONS = 'extensions';
    /**
     * Identifier: points of the checklist that protects the access are open (ANF-KERN-426).
     */
    public const HARDENING = 'hardening';
    /**
     * Identifier: areas whose e-mails lack sender details (ANF-KERN-742 (b), (e)).
     */
    public const SENDER = 'sender';
    /**
     * Identifier: entries of the limits no administrator has confirmed yet (ANF-KERN-634).
     */
    public const LIMITS = 'limits';
    /**
     * Identifier: the note after an update waits to be confirmed (ANF-KERN-607).
     */
    public const UPDATE_NOTE = 'update_note';
    /**
     * The form of an identifier: lower-case letters, digits and underscores, beginning with a letter.
     */
    private const IDENTIFIER = '/\A[a-z][a-z0-9_]{0,39}\z/';
    /**
     * Creates the item.
     *
     * @param string $id     The identifier of the thing, for example {@see self::UPDATE_NOTE}; at most
     *                       40 characters.
     * @param int    $count  How many of it are open; at least 1.
     * @param bool   $urgent Whether it is an urgent point after ANF-KERN-638 (a), which belongs to the
     *                       first block and makes the state "runs, needs you".
     *
     * @throws \InvalidArgumentException If the identifier has another form or the number is below 1.
     */
    public function __construct(public readonly string $id, public readonly int $count, public readonly bool $urgent)
    {
        if (preg_match(self::IDENTIFIER, $id) !== 1) {
            throw new \InvalidArgumentException('The identifier of an open item must consist of lower-case letters, digits and underscores and begin with a letter.');
        }
        if ($count < 1) {
            throw new \InvalidArgumentException('An open item counts at least one thing; what is not open has no item.');
        }
    }
}

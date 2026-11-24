<?php

/**
 * What the start page shows: the state of the sign-in, what is open, and the last events.
 *
 * Use cases UC-03 and UC-20. Requirement ANF-KERN-638 (a) to (c).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditEntry;
/**
 * Holds the answer of {@see StartPage::overview()}; it only describes.
 *
 * Example: `if ($overview->nothingOpen()) { echo 'Nothing is open.'; }`
 */
final class StartOverview
{
    /**
     * What is open: people in the waiting room.
     */
    public const WAITING = 'waiting';
    /**
     * What is open: four-eyes requests.
     */
    public const APPROVALS = 'approvals';
    /**
     * What is open: decisions about other extensions of the system.
     */
    public const EXTENSIONS = 'extensions';
    /**
     * What is open: points of the checklist that protects the access (ANF-KERN-426).
     */
    public const HARDENING = 'hardening';
    /**
     * Creates the overview.
     *
     * @param StartState           $state    The state of the sign-in.
     * @param DiagnosisResult|null $reason   The result of the diagnosis that decides the state: the
     *                                       first of the worst ones, whose sentence names cause and
     *                                       next step; null while everything is in order.
     * @param int                  $findings The number of results of the diagnosis that are not in
     *                                       order.
     * @param array<string, int>   $open     What is open, by the constants of this class, each with
     *                                       its number; only what is open, in the order to show.
     * @param list<AuditEntry>     $events   The newest important entries of the log
     *                                       ({@see StartPage::IMPORTANT}), the newest first; at most
     *                                       {@see StartPage::EVENTS}.
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\StartState $state, public readonly ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult $reason, public readonly int $findings, public readonly array $open, public readonly array $events)
    {
    }
    /**
     * Tells whether nothing waits for the administrator.
     *
     * @return bool True if no list has an open entry.
     */
    public function nothingOpen(): bool
    {
        return $this->open === [];
    }
}

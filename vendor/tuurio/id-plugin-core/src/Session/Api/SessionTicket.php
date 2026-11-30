<?php

/**
 * What the core hands to a host that begins its session in its own sign-in chain.
 *
 * Use cases UC-12 steps 5 to 7 and UC-24 step 5. Requirements ANF-KERN-732 (instead of a session the
 * core issues a handover that is redeemed once), ANF-KERN-202 (the core's data stay on the server with
 * the session) and ANF-KERN-203 (the session is found again under its lookup keys).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * The account to sign in, with the record and the lookup keys the binding stores with the session it
 * begins, exactly as {@see \TuurioId\Core\Binding\Api\HostSessions::start()} would have received them.
 */
final class SessionTicket
{
    /**
     * Creates the ticket.
     *
     * @param AccountRef   $account    The account to sign in.
     * @param string       $record     The core's record for the session.
     * @param list<string> $lookupKeys The keys under which the session is found again.
     */
    public function __construct(public readonly AccountRef $account, public readonly string $record, public readonly array $lookupKeys)
    {
    }
}

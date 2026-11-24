<?php

/**
 * One entry as the waiting room shows it to an administrator.
 *
 * Use case UC-20 steps 1 to 3. Requirements ANF-KERN-112 (address at Tuurio, time, the reason in one
 * sentence and the matching accounts), ANF-KERN-113 (the warning for an account linked to another
 * Tuurio account, and that a confirmation link to its address proves nothing), ANF-KERN-114 (the three
 * decisions; a decision already handed to a second administrator or to a confirmation link is shown
 * as waiting, UC-25), ANF-KERN-116 (no "create" while an account with the address exists) and
 * ANF-KERN-141 (3) (no "create" in a pool whose accounts always have backend access).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the entry with its key, which the forms of the waiting room send back.
 */
final class WaitingItem
{
    /**
     * Creates the item.
     *
     * @param string                 $key           The entry's key, for the forms.
     * @param TuurioAccountId        $tuurioAccount The waiting Tuurio account.
     * @param string|null            $email         The address at Tuurio, or null.
     * @param int                    $at            The time of the sign-in (UTC seconds); for a
     *                                              rejected sign-in, the time of the rejection.
     * @param WaitingReason          $reason        The reason.
     * @param string                 $pool          The account pool.
     * @param string                 $area          The area.
     * @param list<WaitingCandidate> $candidates    The accounts of the pool with this address.
     * @param bool                   $canCreate     True if "create a new account" may be offered; false
     *                                              while a decision about the entry waits.
     * @param list<UserMessage>      $warnings      Warnings to show prominently, for example
     *                                              {@see UserMessage::WaitingWarningOtherPerson}.
     * @param int|null               $pendingUntil  Until when a decision about this entry waits for
     *                                              a second administrator or a confirmation link
     *                                              (UTC seconds), or null if none waits.
     */
    public function __construct(public readonly string $key, public readonly TuurioAccountId $tuurioAccount, public readonly ?string $email, public readonly int $at, public readonly \TuurioId\Core\AccountLink\Api\WaitingReason $reason, public readonly string $pool, public readonly string $area, public readonly array $candidates, public readonly bool $canCreate, public readonly array $warnings, public readonly ?int $pendingUntil = null)
    {
    }
}

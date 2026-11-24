<?php

/**
 * The effects that leave the system, held back until a transaction of the host has ended.
 *
 * Use cases UC-10 steps 5a and 6, F4; UC-20 step 3 (b). Requirements ANF-KERN-111 (the notification
 * follows the link), ANF-KERN-119 (the log names what happened) and ANF-T3-104 (the account in the same
 * transaction as its link).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

/**
 * Collects the e-mails and log entries of a step that runs inside
 * {@see \TuurioId\Core\Binding\Api\TransactionScope::run()} and runs them only once the caller knows
 * what the transaction kept.
 *
 * A rollback cannot take back an e-mail or a line in a log file, so an effect sent inside the
 * transaction would announce a link that a failed commit removed, and a later successful attempt would
 * announce it a second time. The caller releases the effects after the commit, or after a rollback whose
 * effects describe what was decided (a refused link); it drops them by not releasing them when the
 * transaction failed.
 */
final class AfterTransaction
{
    /**
     * The held-back effects in their order.
     *
     * @var list<\Closure(): void>
     */
    private array $effects = [];
    /**
     * Holds back one effect.
     *
     * @param \Closure(): void $effect The effect; it catches its own failures.
     */
    public function defer(\Closure $effect): void
    {
        $this->effects[] = $effect;
    }
    /**
     * Runs the held-back effects in their order, each once.
     */
    public function release(): void
    {
        $effects = $this->effects;
        $this->effects = [];
        foreach ($effects as $effect) {
            $effect();
        }
    }
}

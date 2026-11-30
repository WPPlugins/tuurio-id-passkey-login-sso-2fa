<?php

/**
 * A link store that ends every session of an account whenever its link changes.
 *
 * Use cases UC-08 step 4, UC-11 step 6, UC-20 step 4, UC-24 step 5 and UC-06 step 7.
 * Requirements ANF-KERN-729 (linking, linking anew and the change of the tenant domain end every
 * session of the account, also the ones that did not begin through Tuurio; the session in which the
 * owner acts stays), ANF-KERN-103 (every way of linking stores through the one store, so every way
 * is covered), ANF-KERN-142 (if the sessions cannot end, only the own change is taken back) and
 * ANF-KERN-204.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Wraps the binding's link store; the binding hands the wrapped store to every service of the core.
 *
 * Why at the store: every way of linking and unlinking writes through {@see LinkStore}, the ways of
 * today and the ones added later. One rule at the one place all of them pass settles them all, instead
 * of one call per way that a new way could forget.
 *
 * What it does. After a link was stored, every session of the account ends; only the session of the
 * current request stays, and only if it belongs to the same account, because then the owner acts. If
 * the sessions cannot end, the link just stored is removed again and the call fails as a failing store
 * does: no link without the end of the earlier sessions. After the links moved to another issuer, every
 * session of every moved account ends; if that fails, the links move back and the call fails, so
 * nothing changed. The removal of a link passes through unchanged: unlinking ends the sessions itself
 * ({@see AccountSessionEnd::endEvery()}), where a failure restores the link with its details and the
 * state of the account.
 *
 * Sessions end before a transaction of the host around the call is committed; a rollback does not
 * bring them back, which errs on the safe side.
 *
 * Example, where the binding builds the core's services:
 *
 * ```php
 * $store = new SessionEndingLinks($linkTable, $hostSessions, $hostAccountSessions);
 * ```
 */
final class SessionEndingLinks implements LinkStore
{
    /**
     * Links read per page when the sessions of every moved account end.
     */
    private const PAGE = 200;
    /**
     * Creates the store.
     *
     * @param LinkStore           $inner    The binding's own link store.
     * @param HostSessions        $sessions The host's sessions, for the session of the current request.
     * @param HostAccountSessions $all      Ends every session of an account.
     */
    public function __construct(private readonly LinkStore $inner, private readonly HostSessions $sessions, private readonly HostAccountSessions $all)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function findByTuurioAccount(TuurioAccountId $tuurioAccount, string $pool): ?AccountRef
    {
        return $this->inner->findByTuurioAccount($tuurioAccount, $pool);
    }
    /**
     * {@inheritDoc}
     */
    public function findByAccount(AccountRef $account): ?TuurioAccountId
    {
        return $this->inner->findByAccount($account);
    }
    /**
     * {@inheritDoc}
     *
     * Every other session of the account ends once the link is stored (ANF-KERN-729).
     *
     * @throws \RuntimeException If the store fails or the sessions cannot end; then no link is stored,
     *                           unless the store failed again while taking the link back, which the
     *                           message names.
     */
    public function createLink(AccountRef $account, TuurioAccountId $tuurioAccount): bool
    {
        if (!$this->inner->createLink($account, $tuurioAccount)) {
            return \false;
        }
        try {
            $current = $this->sessions->current();
            $keep = $current !== null && $current->account->equals($account) ? $current->id : null;
            $this->all->endAllOf($account, $keep);
        } catch (\Throwable $failure) {
            try {
                $this->inner->removeLink($account, $tuurioAccount);
            } catch (\Throwable) {
                throw new \RuntimeException('The other sessions of the account could not be ended, and the link could not be taken back', 0, $failure);
            }
            throw new \RuntimeException('The other sessions of the account could not be ended; the link was not stored', 0, $failure);
        }
        return \true;
    }
    /**
     * {@inheritDoc}
     *
     * Passes through: the removal of a link ends the sessions where it is carried out
     * ({@see AccountSessionEnd::endEvery()}), because only there the link can be restored with its
     * consequences when the sessions do not end.
     */
    public function removeLink(AccountRef $account, TuurioAccountId $tuurioAccount): bool
    {
        return $this->inner->removeLink($account, $tuurioAccount);
    }
    /**
     * {@inheritDoc}
     */
    public function listLinks(?AccountRef $after, int $limit): array
    {
        return $this->inner->listLinks($after, $limit);
    }
    /**
     * {@inheritDoc}
     */
    public function findLink(AccountRef $account): ?LinkRecord
    {
        return $this->inner->findLink($account);
    }
    /**
     * {@inheritDoc}
     */
    public function updateDetails(AccountRef $account, TuurioAccountId $tuurioAccount, string $details): bool
    {
        return $this->inner->updateDetails($account, $tuurioAccount, $details);
    }
    /**
     * {@inheritDoc}
     *
     * Every session of every moved account ends once the links moved (ANF-KERN-729, ANF-KERN-134).
     * If the sessions cannot end, only the own change is taken back (ANF-KERN-142): the links that
     * named `$to` before the move keep it.
     *
     * @throws \RuntimeException If a link would collide, the store fails or the sessions cannot end;
     *                           then no link changed, unless the store failed again while moving the
     *                           links back, which the message names.
     */
    public function moveIssuer(Issuer $from, Issuer $to): int
    {
        $before = $this->accountsOf($to);
        $moved = $this->inner->moveIssuer($from, $to);
        if ($moved === 0) {
            return 0;
        }
        try {
            $after = null;
            do {
                $page = $this->inner->listLinks($after, self::PAGE);
                foreach ($page as $link) {
                    $after = $link->account;
                    if ($link->tuurioAccount->issuer->equals($to->value)) {
                        $this->all->endAllOf($link->account, null);
                    }
                }
            } while (count($page) === self::PAGE);
        } catch (\Throwable $failure) {
            try {
                $this->moveBack($from, $to, $before);
            } catch (\Throwable) {
                throw new \RuntimeException('The sessions of the moved accounts could not be ended, and the links could not move back', 0, $failure);
            }
            throw new \RuntimeException('The sessions of the moved accounts could not be ended; no link moved', 0, $failure);
        }
        return $moved;
    }
    /**
     * Returns the accounts whose link names an issuer.
     *
     * @param Issuer $issuer The issuer.
     *
     * @return array<string, true> By pool and identifier.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function accountsOf(Issuer $issuer): array
    {
        $found = [];
        $after = null;
        do {
            $page = $this->inner->listLinks($after, self::PAGE);
            foreach ($page as $link) {
                $after = $link->account;
                if ($link->tuurioAccount->issuer->equals($issuer->value)) {
                    $found[$link->account->pool . '|' . $link->account->id] = \true;
                }
            }
        } while (count($page) === self::PAGE);
        return $found;
    }
    /**
     * Moves the links a move gave the issuer `$to` back to `$from`, and only those.
     *
     * Without links that named `$to` before, the inverse move of the store does it in one indivisible
     * step. Otherwise each moved link is taken back on its own, with its details; the time it was first
     * linked is then the time of taking it back, a rare case of a failure part-way [derived].
     *
     * @param Issuer              $from   The issuer the links named before the move.
     * @param Issuer              $to     The issuer they name now.
     * @param array<string, true> $before The accounts whose link named `$to` before the move.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function moveBack(Issuer $from, Issuer $to, array $before): void
    {
        if ($before === []) {
            $this->inner->moveIssuer($to, $from);
            return;
        }
        $back = [];
        $after = null;
        do {
            $page = $this->inner->listLinks($after, self::PAGE);
            foreach ($page as $link) {
                $after = $link->account;
                if ($link->tuurioAccount->issuer->equals($to->value) && !isset($before[$link->account->pool . '|' . $link->account->id])) {
                    $back[] = $link;
                }
            }
        } while (count($page) === self::PAGE);
        foreach ($back as $link) {
            $original = new TuurioAccountId($from, $link->tuurioAccount->subject);
            $this->inner->removeLink($link->account, $link->tuurioAccount);
            $this->inner->createLink($link->account, $original);
            if ($link->details !== null) {
                $this->inner->updateDetails($link->account, $original, $link->details);
            }
        }
    }
    /**
     * {@inheritDoc}
     */
    public function hasLinks(): bool
    {
        return $this->inner->hasLinks();
    }
}

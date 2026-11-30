<?php

/**
 * The one place where the ways of UC-10, UC-11 and UC-20 store a link.
 *
 * Use cases UC-10 step 5a, UC-11 steps 6 to 8, UC-20 steps 4 to 6. Requirements ANF-KERN-102 (the store
 * keeps both directions unique), ANF-KERN-103 (every link names its way), ANF-KERN-105 (no account with
 * backend access is linked automatically), ANF-KERN-109 and ANF-KERN-136 (immediately before storing:
 * account unlinked, Tuurio account free in the pool, backend access unchanged), ANF-KERN-111 (one
 * notification to the linked account's address), ANF-KERN-119, ANF-KERN-141 (5) (checks within the
 * pool) and ANF-KERN-142 (after storing, the result is read back; on a deviation only the own link is
 * removed and a safety stop logged).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AddressStates;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Checks, stores, reads back, notifies and records one link.
 *
 * Backend access counts as given if the account has it now or its pool always has it (ANF-KERN-141
 * (3)); this is the one definition the ways use.
 */
final class LinkWriter
{
    /**
     * Way of a link confirmed through the e-mail link (UC-11).
     */
    public const WAY_CONFIRMATION_LINK = 'confirmation_link';
    /**
     * Way of a link decided in the waiting room (UC-20).
     */
    public const WAY_WAITING_ROOM = 'waiting_room';
    /**
     * Way of a link to a newly created account (UC-10).
     */
    public const WAY_NEW_ACCOUNT = 'new_account';
    /**
     * Way of a link: an account another extension created from its registration form after a sign-in
     * with Tuurio (ANF-KERN-145).
     */
    public const WAY_FORM_REGISTRATION = 'form_registration';
    /**
     * The PSR-3 log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the writer.
     *
     * @param LinkStore        $store    The binding's link store.
     * @param AccountLinks     $links    The lookup of links.
     * @param AccountDirectory $accounts The website's accounts.
     * @param AccountPools     $pools    The account pools.
     * @param Mailer           $mailer   The binding's mailer.
     * @param SiteContext      $site     The website.
     * @param AuditTrail       $audit    The log of events.
     * @param LoggerInterface  $logger   The binding's PSR-3 log.
     * @param AddressStates|null $states The state "link pending", which a link by the form registration
     *                                   itself, by the administrators or with a new account ends
     *                                   (ANF-KERN-145: a linked account is not pending); never the
     *                                   confirmation of the mailbox, which an account "link pending"
     *                                   does not take; null where no account can be pending.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountLinks $links, private readonly AccountDirectory $accounts, private readonly AccountPools $pools, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly \TuurioId\Core\AccountLink\Internal\AuditTrail $audit, LoggerInterface $logger, private readonly ?AddressStates $states = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether an account has backend access now, its pool included.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if the account has backend access or every account of its pool has it.
     *
     * @phpstan-impure
     */
    public function hasBackendAccess(AccountRef $account): bool
    {
        if ($this->accounts->status($account)->backendAccess) {
            return \true;
        }
        foreach ($this->pools->pools() as $pool) {
            if ($pool->pool === $account->pool) {
                return $pool->alwaysBackendAccess;
            }
        }
        return \false;
    }
    /**
     * Links an account to a Tuurio account after the checks immediately before storing.
     *
     * @param AccountRef      $account         The website account.
     * @param TuurioAccountId $tuurioAccount   The Tuurio account.
     * @param string          $way             One of the `WAY_` constants.
     * @param AccountRef|null $actor           The deciding administrator, or null for the person.
     * @param bool            $expectedBackend The backend access the decision was taken on; an account
     *                                         with backend access is linked only if this is true, which
     *                                         only an administrator's decision after a renewed sign-in
     *                                         sets (ANF-KERN-105, ANF-KERN-114).
     * @param AfterTransaction|null $after     Where the caller runs this inside a transaction of the
     *                                         host: the log entries and the notification are held back
     *                                         there until the transaction has ended, because a rollback
     *                                         cannot take them back (ANF-KERN-111); null sends them now.
     * @param (\Closure(): ?string)|null $alsoAfter A check of the caller's own conditions, run after the
     *                                         link was stored together with the checks of this writer;
     *                                         a reason it returns removes the own link again like any
     *                                         deviation (ANF-KERN-142).
     *
     * @return string|null Null if linked; otherwise why not, for the log.
     *
     * @throws \RuntimeException If the store or the host fails; an own link stored before is removed.
     */
    public function link(AccountRef $account, TuurioAccountId $tuurioAccount, string $way, ?AccountRef $actor, bool $expectedBackend, ?\TuurioId\Core\AccountLink\Internal\AfterTransaction $after = null, ?\Closure $alsoAfter = null): ?string
    {
        $details = ['way' => $way];
        $refusal = $this->stateFailure($account, $tuurioAccount, $expectedBackend);
        if ($refusal !== null) {
            $this->outside($after, fn() => $this->audit->record('tuurio-id.link.refused', $actor, $account, $tuurioAccount, $details + ['reason' => $refusal]));
            return $refusal;
        }
        if (!$this->store->createLink($account, $tuurioAccount)) {
            $this->outside($after, fn() => $this->audit->record('tuurio-id.link.refused', $actor, $account, $tuurioAccount, $details + ['reason' => 'account or Tuurio account taken meanwhile']));
            return 'account or Tuurio account taken meanwhile';
        }
        try {
            $deviation = $this->links->isLinked($account, $tuurioAccount) ? $this->stateAfter($account, $expectedBackend) : 'link is not as written';
            if ($deviation === null && $alsoAfter !== null) {
                $deviation = $alsoAfter();
            }
        } catch (\Throwable $failure) {
            $this->store->removeLink($account, $tuurioAccount);
            throw $failure;
        }
        if ($deviation !== null) {
            $this->store->removeLink($account, $tuurioAccount);
            $this->outside($after, fn() => $this->audit->record('tuurio-id.link.safety-stop', $actor, $account, $tuurioAccount, $details + ['reason' => $deviation]));
            return $deviation;
        }
        try {
            if ($way !== self::WAY_CONFIRMATION_LINK) {
                $this->states?->clearLinkPending($account);
            }
        } catch (\Throwable $failure) {
            // The account stays refused for every own sign-in, the safe side; the link stands.
            $this->logger->error('tuurio-id.link.pending-not-cleared', ['error' => $failure::class, 'pool' => $account->pool, 'account' => $account->id]);
        }
        $this->outside($after, function () use ($actor, $account, $tuurioAccount, $details): void {
            $this->audit->record('tuurio-id.link.created', $actor, $account, $tuurioAccount, $details);
            $this->notify($account, $tuurioAccount);
        });
        return null;
    }
    /**
     * Runs an effect that leaves the system now, or holds it back until the caller's transaction ends.
     *
     * @param AfterTransaction|null $after  The caller's held-back effects, or null outside a transaction.
     * @param \Closure(): void      $effect The log entry or notification.
     */
    private function outside(?\TuurioId\Core\AccountLink\Internal\AfterTransaction $after, \Closure $effect): void
    {
        if ($after === null) {
            $effect();
            return;
        }
        $after->defer($effect);
    }
    /**
     * Checks the state immediately before storing.
     *
     * @param AccountRef      $account         The website account.
     * @param TuurioAccountId $tuurioAccount   The Tuurio account.
     * @param bool            $expectedBackend The backend access the decision was taken on.
     *
     * @return string|null Null if the link may be stored; otherwise why not.
     */
    private function stateFailure(AccountRef $account, TuurioAccountId $tuurioAccount, bool $expectedBackend): ?string
    {
        if (!$this->accounts->status($account)->isUsable()) {
            return 'website account missing or locked';
        }
        if ($this->store->findByAccount($account) !== null) {
            return 'website account is linked already';
        }
        if ($this->links->accountFor($tuurioAccount, $account->pool) !== null) {
            return 'Tuurio account is linked to another account of the pool';
        }
        if ($this->hasBackendAccess($account) !== $expectedBackend) {
            return 'backend access differs from the decision';
        }
        return null;
    }
    /**
     * Checks the state after storing.
     *
     * @param AccountRef $account         The website account.
     * @param bool       $expectedBackend The backend access the decision was taken on.
     *
     * @return string|null Null if the result matches; otherwise the deviation.
     */
    private function stateAfter(AccountRef $account, bool $expectedBackend): ?string
    {
        if (!$this->accounts->status($account)->isUsable()) {
            return 'website account missing or locked after linking';
        }
        if ($this->hasBackendAccess($account) !== $expectedBackend) {
            return 'backend access changed while linking';
        }
        return null;
    }
    /**
     * Sends the one notification to the linked account's stored address.
     *
     * @param AccountRef      $account       The account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     */
    private function notify(AccountRef $account, TuurioAccountId $tuurioAccount): void
    {
        try {
            $home = $this->site->currentSite()->homeUrl;
            $sent = $this->mailer->sendToAccount($account, UserMessage::OwnLinkNoticeSubject, UserMessage::OwnLinkNoticeBody, [MessageValues::host($home), $tuurioAccount->issuer->value, $home]);
        } catch (\Throwable) {
            $sent = \false;
        }
        if (!$sent) {
            $this->logger->warning('tuurio-id.link.notice-failed', ['account' => $account->id, 'pool' => $account->pool]);
        }
    }
}

<?php

/**
 * What follows once a link was removed by an administrator.
 *
 * Use case UC-21 steps 3 to 6. Requirements ANF-KERN-121 (the sessions of the link end, the account's
 * address is told, the operation is logged), ANF-KERN-122 (the account is "address unchecked", with the
 * time its address was last taken over), ANF-KERN-142 (a failure part-way undoes only the own change and
 * is logged as a safety stop) and ANF-KERN-204; removals of the same account run one
 * after the other and rule 7 (one definition, used by the direct way and by the critical operation for
 * accounts with backend access).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\AddressStates;
use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Session\Api\AccountSessionEnd;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Removes the link of exactly this Tuurio account and carries out every consequence.
 */
final class UnlinkEffects
{
    /**
     * Prefix of the lock that lets removals of one account run one after the other.
     */
    public const LOCK_PREFIX = 'tuurio-id:unlink:lock:';
    /**
     * Lifetime of that lock, long enough for one removal.
     */
    public const LOCK_SECONDS = 30;
    /**
     * Lock of the one decision several removals share: whether an access path to the backend remains
     * (ANF-KERN-123). Removals that depend on it run one after the other, each
     * deciding on the state the one before left.
     */
    public const ACCESS_PATH_LOCK = 'tuurio-id:unlink:lock:access-path';
    /**
     * Creates the service.
     *
     * @param LinkStore     $store    The binding's link store.
     * @param HostSessions  $sessions The host's sessions.
     * @param AddressStates $states   The address states.
     * @param Mailer        $mailer   The binding's mailer.
     * @param SiteContext   $site     The website.
     * @param AuditTrail    $audit    The log of events.
     * @param ShortLivedStore $shortLived Holds the lock per account.
     * @param HostAccountSessions|null $accountSessions Ends every session of an account, also the ones
     *                                    of the website's own sign-in (ANF-KERN-729); null for a
     *                                    binding that does not offer it yet.
     */
    public function __construct(private readonly LinkStore $store, private readonly HostSessions $sessions, private readonly AddressStates $states, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly \TuurioId\Core\AccountLink\Internal\AuditTrail $audit, private readonly ShortLivedStore $shortLived, private readonly ?HostAccountSessions $accountSessions = null, private readonly ?\TuurioId\Core\AccountLink\Internal\SoleAdministratorNotice $sole = null)
    {
    }
    /**
     * Removes the link and carries out its consequences.
     *
     * The account is "address unchecked" before its link goes, so that no failure later leaves its
     * password sign-in open (ANF-KERN-122). If the sessions cannot end, the link is restored with its
     * details and the state withdrawn, and the safety stop is logged; if the restore fails too, the
     * account stays unlinked and "address unchecked", which keeps it closed.
     *
     * Removals of the same account run one after the other under a lock; a removal that finds the lock
     * taken changes nothing and answers false. "Address unchecked" is withdrawn only when this removal
     * set it and the account still has a link: if the link is gone, another operation removed it and the
     * state belongs to that operation (ANF-KERN-142, only the own change is undone).
     *
     * With a guard, the removal also holds the lock of the access path ({@see self::ACCESS_PATH_LOCK})
     * and asks the guard again right before the link goes, so that two removals that each leave the
     * other account as the last access path cannot both pass a check made earlier (ANF-KERN-123).
     *
     * @param AccountRef              $actor         The administrator who removes it.
     * @param AccountRef              $account       The website account.
     * @param TuurioAccountId         $tuurioAccount The Tuurio account the link must name.
     * @param array<string, string>   $details       Further values for the log, for example the approver.
     * @param (\Closure(): bool)|null $guard         Tells, under the locks, whether the removal may still
     *                                               go ahead; null for a removal that needs no shared
     *                                               decision.
     *
     * @return bool True if the link was removed; false if the account had no link or another one, a
     *              lock was taken or the guard refused.
     *
     * @throws \RuntimeException If the store or the host fails; then the account is either unchanged or
     *                           unlinked and "address unchecked".
     */
    public function unlink(AccountRef $actor, AccountRef $account, TuurioAccountId $tuurioAccount, array $details = [], ?\Closure $guard = null): bool
    {
        if ($guard === null) {
            return $this->locked(self::LOCK_PREFIX . \TuurioId\Core\AccountLink\Internal\AccountKeys::account($account), fn(): bool => $this->unlockedUnlink($actor, $account, $tuurioAccount, $details));
        }
        return $this->locked(self::ACCESS_PATH_LOCK, fn(): bool => $this->locked(self::LOCK_PREFIX . \TuurioId\Core\AccountLink\Internal\AccountKeys::account($account), fn(): bool => $guard() && $this->unlockedUnlink($actor, $account, $tuurioAccount, $details)));
    }
    /**
     * Runs a step while holding a lock; a lock that is taken lets the step not run.
     *
     * @param string               $lock The lock's key in the short-lived store.
     * @param \Closure(): bool     $step The step.
     *
     * @return bool The step's answer; false if the lock was taken.
     *
     * @throws \RuntimeException If the store or the step fails.
     */
    private function locked(string $lock, \Closure $step): bool
    {
        if (!$this->shortLived->add($lock, '1', self::LOCK_SECONDS)) {
            return \false;
        }
        try {
            return $step();
        } finally {
            try {
                $this->shortLived->delete($lock);
            } catch (\RuntimeException) {
                // The lock ends with its lifetime.
            }
        }
    }
    /**
     * Removes the link and carries out its consequences, while the lock of the account is held.
     *
     * @param AccountRef            $actor         The administrator who removes it.
     * @param AccountRef            $account       The website account.
     * @param TuurioAccountId       $tuurioAccount The Tuurio account the link must name.
     * @param array<string, string> $details       Further values for the log.
     *
     * @return bool True if the link was removed.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    private function unlockedUnlink(AccountRef $actor, AccountRef $account, TuurioAccountId $tuurioAccount, array $details): bool
    {
        $link = $this->store->findLink($account);
        $takenOver = $link === null ? null : \TuurioId\Core\AccountLink\Internal\LinkDetails::decode($link->details)->takenOver;
        // Asked while the link still exists: afterwards nothing tells that the account counted
        // (ANF-KERN-123).
        $remaining = $this->sole?->remainingWithout($account);
        $wasUnverified = $this->states->isUnverified($account);
        $this->states->markUnverified($account, $takenOver);
        if (!$this->store->removeLink($account, $tuurioAccount)) {
            $this->withdraw($account, $wasUnverified);
            return \false;
        }
        try {
            AccountSessionEnd::endEvery($this->sessions, $this->accountSessions, $account);
        } catch (\RuntimeException $failure) {
            $restored = $this->restore($account, $tuurioAccount, $link);
            if ($restored) {
                $this->withdraw($account, $wasUnverified);
            }
            $this->audit->record('tuurio-id.link.safety-stop', $actor, $account, $tuurioAccount, ['reason' => 'the sessions could not end', 'restored' => $restored ? 'yes' : 'no']);
            throw $failure;
        }
        $this->audit->record('tuurio-id.link.removed', $actor, $account, $tuurioAccount, $details);
        try {
            $home = $this->site->currentSite()->homeUrl;
            $sent = NamedMail::toAccount($this->mailer, $account, UserMessage::UnlinkNoticeSubject, UserMessage::UnlinkNoticeBody, MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $tuurioAccount->issuer->value));
        } catch (\Throwable) {
            $sent = \false;
        }
        if (!$sent) {
            $this->audit->record('tuurio-id.link.unlink-notice-failed', $actor, $account, $tuurioAccount);
        }
        if ($remaining !== null) {
            $this->sole->tell($account, $remaining, $actor, \TuurioId\Core\AccountLink\Internal\SoleAdministratorNotice::CAUSE_UNLINKED);
        }
        return \true;
    }
    /**
     * Stores the removed link again, with its details.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param LinkRecord|null $link          The link as it was before.
     *
     * @return bool True if the link and its details are back.
     */
    private function restore(AccountRef $account, TuurioAccountId $tuurioAccount, ?LinkRecord $link): bool
    {
        try {
            return $this->store->createLink($account, $tuurioAccount) && ($link?->details === null || $this->store->updateDetails($account, $tuurioAccount, $link->details));
        } catch (\RuntimeException) {
            return \false;
        }
    }
    /**
     * Withdraws "address unchecked" if the removal set it and the account still has a link.
     *
     * @param AccountRef $account       The website account.
     * @param bool       $wasUnverified True if the state was set before; then it stays.
     */
    private function withdraw(AccountRef $account, bool $wasUnverified): void
    {
        try {
            if ($wasUnverified || $this->store->findByAccount($account) === null) {
                // Without a link the account must stay closed, whoever removed the link.
                return;
            }
        } catch (\RuntimeException) {
            return;
        }
        try {
            $this->states->withdrawUnverified($account);
        } catch (\RuntimeException) {
            // The state stays; it keeps the password sign-in closed until an administrator confirms.
        }
    }
}

<?php

/**
 * Linking the own account anew after the emergency access.
 *
 * Use case UC-24, steps 5 and 7; UC-08, step 6. Requirements ANF-KERN-408 (after the emergency access
 * the administrator links the own account anew as in ANF-KERN-118, also while other administrators are
 * linked; an earlier link of this account is removed; every account with backend access is notified;
 * the checklist appears again), ANF-KERN-421 (5) (always a renewed sign-in; the Tuurio account must be
 * linked to no other account), ANF-KERN-141 (5) (within the account's pool), ANF-KERN-142 (result
 * checked after the write; on a deviation only the own change is undone) and ANF-KERN-136; UC-25 F8 (no
 * four-eyes approval).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Offers the new link in a session of the emergency access and writes it once its owner confirmed it.
 *
 * The system binding shows the button {@see UserMessage::EmergencyRelinkButton} on the settings page
 * while {@see self::isOffered()} is true, and sends its form, after checking its protection value, to
 * {@see \TuurioId\Core\AccountLink\Api\OwnAdminLink::startRelink()}: the new link goes the way of the
 * first link, as ANF-KERN-408 says ("as in ANF-KERN-118"): a renewed sign-in always, then the page shows
 * both accounts with the warning and asks for the confirmation; returning from Tuurio changes nothing.
 * After the confirmation {@see self::relinkConfirmed()} replaces the account's link: the earlier link is
 * removed, the new one written and read back; if the result is not as written, the new link is removed
 * and the earlier one restored, and a safety stop is logged. No four-eyes approval applies (UC-25 F8).
 *
 * Module description: see {@see ProtectionModule}.
 */
final class EmergencyRelink
{
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the new link.
     *
     * @param LinkStore          $store             The binding's link store.
     * @param AccountLinks       $links             Lookup of account links.
     * @param AccountProfile     $profiles          The user name for the mail.
     * @param HostSessions       $sessions          The host's sessions.
     * @param AdministratorMail  $administratorMail The one definition of the recipients of mails to
     *                                              administrators.
     * @param HardeningChecklist $hardening         The checklist, reopened afterwards.
     * @param AuditLog           $audit             The log store.
     * @param SiteContext        $site              The website and the current request.
     * @param Clock              $clock             The clock.
     * @param LoggerInterface    $logger            The log.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountLinks $links, private readonly AccountProfile $profiles, private readonly HostSessions $sessions, private readonly AdministratorMail $administratorMail, private readonly \TuurioId\Core\Protection\Api\HardeningChecklist $hardening, private readonly AuditLog $audit, private readonly SiteContext $site, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether the settings page offers the new link.
     *
     * @return bool True in a running session the emergency access opened (ANF-KERN-407).
     */
    public function isOffered(): bool
    {
        return \TuurioId\Core\Protection\Api\EmergencySession::tryDecode($this->sessions->current()?->record)?->isRunning($this->clock->now()) === \true;
    }
    /**
     * Replaces the link of an account with the Tuurio account its owner signed in with again and
     * confirmed, after the emergency access (ANF-KERN-408, ANF-KERN-142).
     *
     * Called by the own administrator's link once the owner confirmed the two accounts on the page; that
     * way checked the session of the emergency access, the renewed sign-in and the state right before.
     * The Tuurio account must be linked to no other account of the pool (ANF-KERN-141 (5)); the earlier
     * link is replaced and the result read back, then the caller's check after writing runs: a logout
     * from Tuurio, a changed connection or lost rights while writing undo the own change, the earlier
     * link is back and a safety stop is logged (ANF-KERN-136, ANF-KERN-142). Then the log records the
     * link with the way of the own administrator's link after the emergency access (ANF-KERN-119), every
     * account with backend access is told, and the checklist is open again.
     *
     * @param AccountRef      $account   The account.
     * @param TuurioAccountId $new       The Tuurio account that signed in and was confirmed.
     * @param (\Closure(): ?string)|null $deviation The check after writing of the confirmed state: why
     *                                    the result no longer fits it, or null; null checks the link only.
     *
     * @return bool True if the account is linked with that Tuurio account now; false if another account
     *              of the pool holds it, the store refused or the check after writing found a deviation,
     *              then the earlier link is back.
     *
     * @throws \RuntimeException If the binding fails; the earlier link is restored first where possible.
     */
    public function relinkConfirmed(AccountRef $account, TuurioAccountId $new, ?\Closure $deviation = null): bool
    {
        $logContext = ['account' => $account->id, 'pool' => $account->pool];
        $holder = $this->links->accountFor($new, $account->pool);
        if ($holder !== null && !$holder->equals($account)) {
            return \false;
        }
        $old = $this->links->tuurioAccountFor($account);
        $replaced = $old === null || !$old->equals($new);
        if ($replaced && !$this->replace($account, $old, $new, $logContext)) {
            return \false;
        }
        try {
            $reason = $deviation === null ? null : $deviation();
        } catch (\Throwable $failure) {
            if ($replaced) {
                $this->restore($account, $old, $new);
            }
            throw $failure;
        }
        if ($reason !== null) {
            if ($replaced) {
                $this->restore($account, $old, $new);
            }
            $this->logger->warning('tuurio-id.emergency-relink.safety-stop', ['reason' => $reason] + $logContext);
            return \false;
        }
        // The way of ANF-KERN-103 is the own administrator's link (UC-08); the log adds that it
        // followed the emergency access (ANF-KERN-119, ANF-KERN-408). One entry, in the log store
        // only: the PSR-3 log of the bindings writes to the same store.
        try {
            $this->audit->append(new AuditEntry($this->clock->now(), 'link.created', $account, $account, $new, null, null, ['way' => AccountLinks::WAY_OWN_ADMIN_ACCOUNT, 'after' => 'emergency_access', 'previous' => $old === null ? '' : $old->issuer->value . '|' . $old->subject]));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-relink.audit-failed', ['error' => $failure::class]);
        }
        try {
            $name = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
            $home = $this->site->currentSite()->homeUrl;
            $this->administratorMail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::EmergencyRelinkedSubject, UserMessage::EmergencyRelinkedBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Link, $this->administratorMail->entryAddress(AdminPage::LinkedAccounts, EntryAnchor::account($account)) ?: $home));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-relink.mail-failed', ['error' => $failure::class]);
        }
        try {
            $this->hardening->reopen();
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.emergency-relink.reopen-failed', ['error' => $failure::class]);
        }
        return \true;
    }
    /**
     * Replaces the account's link and checks the result.
     *
     * @param AccountRef           $account    The account.
     * @param TuurioAccountId|null $old        Its earlier Tuurio account, if any.
     * @param TuurioAccountId      $new        The Tuurio account that signed in.
     * @param array<string, mixed> $logContext Account and pool for the log.
     *
     * @return bool True if the account is linked with the new Tuurio account now; false if the store
     *              refused, then the earlier link is back.
     *
     * @throws \RuntimeException If the binding fails; the earlier link is restored first where possible.
     */
    private function replace(AccountRef $account, ?TuurioAccountId $old, TuurioAccountId $new, array $logContext): bool
    {
        if ($old !== null) {
            $this->store->removeLink($account, $old);
        }
        try {
            $created = $this->store->createLink($account, $new);
            $fits = $created && $this->links->isLinked($account, $new);
        } catch (\Throwable $failure) {
            $this->restore($account, $old, $new);
            throw $failure;
        }
        if ($fits) {
            return \true;
        }
        $this->restore($account, $old, $created ? $new : null);
        $this->logger->warning('tuurio-id.emergency-relink.safety-stop', ['reason' => $created ? 'link is not as written' : 'link store refused'] + $logContext);
        return \false;
    }
    /**
     * Undoes the own change: removes the new link, if written, and writes the earlier one again.
     *
     * @param AccountRef           $account The account.
     * @param TuurioAccountId|null $old     The earlier Tuurio account, if any.
     * @param TuurioAccountId|null $new     The new Tuurio account, if its link was written.
     */
    private function restore(AccountRef $account, ?TuurioAccountId $old, ?TuurioAccountId $new): void
    {
        try {
            if ($new !== null) {
                $this->store->removeLink($account, $new);
            }
            if ($old !== null) {
                $this->store->createLink($account, $old);
            }
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-relink.restore-failed', ['error' => $failure::class, 'account' => $account->id, 'pool' => $account->pool]);
        }
    }
}

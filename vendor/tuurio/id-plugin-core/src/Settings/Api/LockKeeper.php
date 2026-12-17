<?php

/**
 * Keeps the accounts locked at switching off locked until an administrator lifts the lock on the
 * plugin's page.
 *
 * Use cases UC-05 F2 and UC-26 F3. Requirements ANF-KERN-630 (the accounts locked at switching off stay
 * locked until an administrator unlocks them after checking the e-mail address), ANF-KERN-735 (draft: a
 * lock of such an account lifted past the plugin is set again, when the host reports it and when the
 * plugin is switched on again; the administrators are told by e-mail, at most once per account in 24
 * hours), ANF-KERN-628 (a host without a lock that lasts locks nothing) and
 * ANF-KERN-132 (a lock ends the sessions).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AccountStateListener;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Session\Api\AccountSessionEnd;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Listens to the host's reports through `Binding\Api\HostEvents` and is asked by {@see Lifecycle} when
 * the plugin is switched on again.
 *
 * Why. The address of an account locked at switching off is unchecked; whoever holds its mailbox could
 * take the account over through the website's own "forgot password". The lock is the only thing that
 * keeps it closed while the plugin is off, so it must not end by the way: another program of the host,
 * for example a synchronisation of accounts, may lift it without anybody having checked the address.
 * The record of {@see Lifecycle::LOCKED_COLLECTION} says which accounts are meant; it goes when an
 * administrator unlocks on the plugin's page ({@see SwitchOff::unlock()}), and only then the lock may
 * end.
 *
 * Example:
 *
 * ```php
 * $keeper = new LockKeeper($locks, $accounts, $durable, $sessions, $logger, $administratorMail, $profiles, $site, $clock);
 * $events = new HostEvents($accountListeners, [$lifecycle], $logger, [$services->events, $keeper]);
 * ```
 */
final class LockKeeper implements AccountStateListener
{
    /**
     * Collection of the durable store that notes when the administrators were last told about an
     * account locked again.
     */
    public const NOTICE_COLLECTION = 'relock-notices';
    /**
     * Seconds in which the administrators are told at most once about one account: 24 hours.
     */
    public const NOTICE_SECONDS = 86400;
    /**
     * Records read per page.
     */
    private const PAGE = 200;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the keeper.
     *
     * @param AccountLocks     $locks    The host's own account lock.
     * @param AccountDirectory $accounts The website's accounts.
     * @param DurableStore     $durable  Holds the records of the accounts locked at switching off.
     * @param HostSessions     $sessions The host's sessions.
     * @param LoggerInterface  $logger   The log.
     * @param AdministratorMail|null $administratorMail The one definition of the recipients of mails to
     *                                                  administrators; without it, the profile, the
     *                                                  website or the clock nobody is mailed and the log
     *                                                  alone says what happened.
     * @param AccountProfile|null    $profiles          The names of the accounts, for the e-mail.
     * @param SiteContext|null       $site              The website, for its address in the e-mail.
     * @param Clock|null             $clock             The clock, for the 24 hours between two e-mails.
     */
    public function __construct(private readonly AccountLocks $locks, private readonly AccountDirectory $accounts, private readonly DurableStore $durable, private readonly HostSessions $sessions, LoggerInterface $logger, private readonly ?AdministratorMail $administratorMail = null, private readonly ?AccountProfile $profiles = null, private readonly ?SiteContext $site = null, private readonly ?Clock $clock = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * {@inheritDoc}
     *
     * The record of an account locked at switching off follows the account to its new name, so the
     * account stays listed and its lock stays kept.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function accountPoolChanged(AccountRef $before, AccountRef $after): void
    {
        $key = \TuurioId\Core\Settings\Api\SwitchOff::lockKey($before);
        if ($this->durable->get(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $key) === null) {
            return;
        }
        $this->durable->put(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, \TuurioId\Core\Settings\Api\SwitchOff::lockKey($after), \TuurioId\Core\Settings\Api\SwitchOff::lockRecord($after), null);
        $this->durable->delete(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $key);
        $this->relock($after, 'reported');
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException If the store or the host fails; the account may then be unlocked.
     */
    public function accountReactivated(AccountRef $account): void
    {
        $this->relock($account, 'reported');
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException If the store or the host fails; the account may then be unlocked.
     */
    public function accountUnlocked(AccountRef $account): void
    {
        $this->relock($account, 'reported');
    }
    /**
     * {@inheritDoc}
     *
     * Lost rights lift no lock: nothing to do.
     */
    public function administratorRightsLost(AccountRef $account): void
    {
    }
    /**
     * Tells whether accounts locked at switching off are on record.
     *
     * The e-mail at the end of the sign-in through Tuurio asks to check an account before lifting its
     * lock only while there is such an account (ANF-KERN-628 (5), ANF-KERN-630).
     *
     * @return bool True if the host locks accounts and at least one record of a locked account exists.
     *
     * @throws \RuntimeException If the records cannot be read.
     */
    public function anyLocked(): bool
    {
        return $this->locks->hostHasLock() && $this->durable->entries(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, null, 1) !== [];
    }
    /**
     * Locks again every account locked at switching off that is unlocked now; called when the plugin
     * is switched on again (ANF-KERN-630, ANF-KERN-735).
     *
     * An account that fails stops no other; the failure is logged. An account that no longer exists is
     * left as it is: its record goes with the account ({@see LockedAccountsPersonalData}).
     *
     * @return int The number of accounts locked again.
     *
     * @throws \RuntimeException If the records cannot be read.
     */
    public function relockAll(): int
    {
        if (!$this->locks->hostHasLock()) {
            return 0;
        }
        $relocked = 0;
        $told = [];
        $after = null;
        do {
            $page = $this->durable->entries(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                $account = \TuurioId\Core\Settings\Api\SwitchOff::lockedAccount($entry->value);
                if ($account === null) {
                    continue;
                }
                try {
                    if ($this->relock($account, 'switched on', \false)) {
                        $relocked++;
                        $told[] = $account;
                    }
                } catch (\Throwable $failure) {
                    $this->logger->error('tuurio-id.lifecycle.relock-failed', ['account' => $account->id, 'pool' => $account->pool, 'error' => $failure::class]);
                }
            }
            // A page may hold fewer entries than asked for before the last one; only an empty page ends the list.
        } while ($page !== []);
        // One e-mail for all accounts of this pass (ANF-KERN-735), not one per account.
        $this->tellAdministratorsAbout($told);
        return $relocked;
    }
    /**
     * Locks an account again if it was locked at switching off, exists and is unlocked now.
     *
     * @param AccountRef $account  The account.
     * @param string     $occasion `reported` or `switched on`, for the log.
     * @param bool       $tell     False when the caller tells the administrators about several accounts
     *                             in one e-mail.
     *
     * @return bool True if the account was locked again.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    private function relock(AccountRef $account, string $occasion, bool $tell = \true): bool
    {
        if (!$this->locks->hostHasLock() || $this->durable->get(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, \TuurioId\Core\Settings\Api\SwitchOff::lockKey($account)) === null) {
            return \false;
        }
        $status = $this->accounts->status($account);
        if (!$status->exists || $status->locked) {
            return \false;
        }
        $this->locks->lock($account);
        $ended = AccountSessionEnd::endAll($this->sessions, $account);
        $this->logger->warning('tuurio-id.lifecycle.relocked', ['account' => $account->id, 'pool' => $account->pool, 'occasion' => $occasion, 'sessions_ended' => $ended]);
        if ($tell) {
            $this->tellAdministratorsAbout([$account]);
        }
        return \true;
    }
    /**
     * Tells the linked administrators that accounts were locked again, at most once per account in
     * {@see self::NOTICE_SECONDS} (ANF-KERN-735).
     *
     * A program of the host that lifts the lock again and again would otherwise fill the mailboxes. The
     * note per account is written before the e-mail goes, in one step of the store, so two reports at
     * the same moment send it once; an account with a note of the last 24 hours is left out. One account
     * gets the e-mail that names it; several, locked again when the plugin was switched on, get one
     * e-mail for all of them. The notes name each account only by a check value of its name and expire
     * by themselves. A failure here changes nothing about the locks, which are already set, and is
     * logged.
     *
     * @param list<AccountRef> $accounts The accounts locked again.
     */
    private function tellAdministratorsAbout(array $accounts): void
    {
        if ($accounts === [] || $this->administratorMail === null || $this->profiles === null || $this->site === null || $this->clock === null) {
            return;
        }
        try {
            $now = $this->clock->now();
            $names = [];
            $first = null;
            foreach ($accounts as $account) {
                if ($this->durable->add(self::NOTICE_COLLECTION, \TuurioId\Core\Settings\Api\SwitchOff::lockKey($account), (string) $now, $now + self::NOTICE_SECONDS)) {
                    $names[] = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
                    $first ??= $account;
                }
            }
            if ($first === null) {
                return;
            }
            // The e-mail names the accounts and leads to the page where they are unlocked.
            $home = $this->site->currentSite()->homeUrl;
            $page = $this->administratorMail->pageAddress(AdminPage::SwitchOff) ?: $home;
            $result = count($names) === 1 ? $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::AccountRelockedSubject, UserMessage::AccountRelockedBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $names[0])->with(MessagePlaceholder::Link, $page)) : $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::AccountsRelockedSubject, UserMessage::AccountsRelockedBody, MailValues::website($home)->with(MessagePlaceholder::AccountList, implode(', ', $names))->with(MessagePlaceholder::Link, $page));
            if ($result['failed'] > 0) {
                $this->logger->error('tuurio-id.lifecycle.relock-notice-failed', ['account' => $first->id, 'pool' => $first->pool, 'sent' => $result['sent'], 'failed' => $result['failed']]);
            }
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.lifecycle.relock-notice-failed', ['account' => $accounts[0]->id, 'pool' => $accounts[0]->pool, 'error' => $failure::class]);
        }
    }
}

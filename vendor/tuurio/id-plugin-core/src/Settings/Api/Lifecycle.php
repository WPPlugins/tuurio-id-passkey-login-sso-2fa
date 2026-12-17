<?php

/**
 * What the Settings module does at the steps of the plugin's life: activation, update, switching off,
 * removal and switching on again.
 *
 * Use cases UC-01 F7, UC-04 (steps 1, 3, F1, F2) and UC-05 (steps 4 to 6, F1, F2). Requirements
 * ANF-KERN-606 (no activation and no update on too old a PHP version, with the version needed),
 * ANF-KERN-627 (an update takes the stored settings over completely or not at all, never weakens them in
 * silence; new settings keep their safe default), ANF-KERN-628 (before switching off: what applies
 * afterwards, and the notice where the host has no lock; when the sign-in through Tuurio ends, on every
 * way: every session through Tuurio ends and the administrators get an e-mail with the affected accounts,
 * never their e-mail addresses; the data stay), ANF-KERN-629 (a removal without asking the plugin first:
 * sessions end before the data are deleted), ANF-KERN-630 (switched on again: the accounts locked at
 * switching off stay locked and are shown), ANF-KERN-204 (ending a session makes it invalid on the server
 * at once, also for switching off and removal), ANF-KERN-142 (the end of the sign-in is reported as done
 * only after the result was checked) and ANF-KERN-136 (the switch-off ends the guided setup).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\AccountLink\Api\ConfirmationLinks;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\LifecycleListener;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\PluginDataRemoval;
use TuurioId\Core\Binding\Api\SessionsLeftCheck;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Internal\GuidedRunCloser;
use TuurioId\Core\Settings\Internal\ProvisioningApi;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailLayout;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The Settings module's {@see LifecycleListener}, called by the binding through
 * {@see \TuurioId\Core\Binding\Api\HostEvents}.
 *
 * The end of the sign-in through Tuurio has one definition, {@see self::endSignIn()}, used by switching
 * off, by a removal the host did not ask about and by the removal through the plugin's page
 * ({@see SwitchOff::remove()}): first the guided setup ends, then every website session that began
 * through Tuurio ends on the server ({@see HostSessions::coreSessions()}), each on its own, so that one
 * failure stops no other; a session that could not be ended makes the step fail after all others were
 * tried (ANF-KERN-204). Where the binding has a final check of the host's own
 * sessions ({@see SessionsLeftCheck}), it runs right after that, on each of the three ways, and its
 * result decides what is logged and whether the step succeeded: "sign-in ended" is written only when no
 * session is left, and a removal deletes no data before (ANF-KERN-142, ANF-KERN-629 (2)).
 *
 * The PHP floor is checked here for the binding's activation and update; the binding checks it before it
 * loads the core at all, because the core's code needs PHP 8.2 to be read.
 */
final class Lifecycle implements LifecycleListener
{
    /**
     * The lowest PHP version of every plugin, as `PHP_VERSION_ID` (ANF-KERN-606; PHP 8.2).
     */
    public const MIN_PHP_VERSION_ID = 80200;
    /**
     * The collection of the durable store with the accounts locked at switching off (ANF-KERN-630).
     */
    public const LOCKED_COLLECTION = 'tuurio_id.locked_at_off';
    /**
     * Most lines of the list of accounts in the e-mail: up to this many accounts are named; with more,
     * one line fewer is named and the last line counts the rest, so a website with a thousand accounts
     * gets a readable e-mail too (ANF-KERN-628 (5)).
     */
    public const MAX_NAMED_ACCOUNTS = 3;
    /**
     * Links read per page when the affected accounts are listed.
     */
    private const PAGE = 200;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Ends the guided setup.
     */
    private readonly GuidedRunCloser $guided;
    /**
     * Creates the listener.
     *
     * @param CoreSettings            $settings      The settings.
     * @param SettingsWriter          $writer        The one write path of the settings.
     * @param HostSessions            $sessions      The host's sessions.
     * @param LinkStore               $links         The account links.
     * @param AccountProfile          $profiles      Names of the accounts.
     * @param AccountLocks            $locks         The host's own account lock.
     * @param AdministratorMail       $mail          The e-mail to the administrators.
     * @param PluginDataRemoval       $removal       Deletes every piece of the plugin's data.
     * @param ShortLivedStore         $store         Holds the run of the guided setup.
     * @param SiteContext             $site          The website.
     * @param HttpServices            $http          The binding's HTTP client, to end the guided setup.
     * @param Clock                   $clock         The clock.
     * @param LoggerInterface         $logger        The log.
     * @param list<SettingsMigration> $migrations    The changes of the settings' form, in order.
     * @param int                     $phpVersionId  The running PHP version, as `PHP_VERSION_ID`.
     * @param ConfirmationLinks|null  $confirmationLinks The open confirmation links, made void when the
     *                                               plugin is switched on again (ANF-KERN-630).
     * @param (\Closure(): int)|null  $voidFourEyes  Makes every open four-eyes request void and returns
     *                                               their number, when the plugin is switched on again
     *                                               (ANF-KERN-630); the binding passes
     *                                               `FourEyesApproval::voidAll(...)` of the protection
     *                                               module.
     * @param SessionsLeftCheck|null  $sessionsLeft  The binding's final check of the host's own sessions,
     *                                               on a host that keeps sessions beside the core's
     *                                               list; without one the core's list alone decides.
     * @param LockKeeper|null         $lockKeeper    Locks again the accounts locked at switching off
     *                                               that were unlocked past the plugin's page, when the
     *                                               plugin is switched on again (ANF-KERN-735,
     *                                               ANF-KERN-630); null for a binding that does not
     *                                               offer it yet.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly HostSessions $sessions, private readonly LinkStore $links, private readonly AccountProfile $profiles, private readonly AccountLocks $locks, private readonly AdministratorMail $mail, private readonly PluginDataRemoval $removal, ShortLivedStore $store, private readonly SiteContext $site, HttpServices $http, Clock $clock, LoggerInterface $logger, private readonly array $migrations = [], private readonly int $phpVersionId = \PHP_VERSION_ID, private readonly ?ConfirmationLinks $confirmationLinks = null, private readonly ?\Closure $voidFourEyes = null, private readonly ?SessionsLeftCheck $sessionsLeft = null, private readonly ?\TuurioId\Core\Settings\Api\LockKeeper $lockKeeper = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->guided = new GuidedRunCloser($store, new ProvisioningApi($http), $clock, $this->logger);
    }
    /**
     * {@inheritDoc}
     *
     * @return list<UserMessage> {@see UserMessage::PhpVersionTooOld} below PHP 8.2 (ANF-KERN-606).
     */
    public function objectionsToActivation(): array
    {
        return $this->phpVersionId < self::MIN_PHP_VERSION_ID ? [UserMessage::PhpVersionTooOld] : [];
    }
    /**
     * {@inheritDoc}
     *
     * Existing links apply again without a step; a guided setup left from before switching off ends; the
     * open confirmation links of the stored tenant domain and every open four-eyes request from before
     * switching off become void, so nothing old takes effect unnoticed; the accounts locked at
     * switching off stay locked and are listed by {@see SwitchOff::lockedAccounts()} (ANF-KERN-630);
     * with a {@see LockKeeper}, one of them that was unlocked past the plugin's page is locked again
     * (ANF-KERN-735).
     *
     * Every step is tried, also after another one failed: ending the guided setup
     * cannot keep the old confirmation links and four-eyes requests valid.
     *
     * @throws \RuntimeException If a store fails; the other steps were tried first.
     */
    public function activated(): void
    {
        $failed = !$this->endGuidedSetup('switched on');
        $links = 0;
        $requests = 0;
        try {
            $connection = $this->settings->connection();
            if ($connection !== null && $this->confirmationLinks !== null) {
                $links = $this->confirmationLinks->voidIssuer($connection->issuer->value);
            }
        } catch (\RuntimeException) {
            $failed = \true;
        }
        try {
            $requests = $this->voidFourEyes === null ? 0 : ($this->voidFourEyes)();
        } catch (\RuntimeException) {
            $failed = \true;
        }
        $relocked = 0;
        try {
            $relocked = $this->lockKeeper?->relockAll() ?? 0;
        } catch (\RuntimeException) {
            $failed = \true;
        }
        $context = ['confirmation_links_void' => $links, 'four_eyes_requests_void' => $requests];
        if ($this->lockKeeper !== null) {
            $context['accounts_relocked'] = $relocked;
        }
        $this->logger->info('tuurio-id.lifecycle.activated', $context);
        if ($failed) {
            throw new \RuntimeException('Not every open operation from before switching off could be made void');
        }
    }
    /**
     * {@inheritDoc}
     *
     * Every migration that applies runs on one reading of the settings; their result is written in one
     * write of the one write path, which the binding stores completely or not at all, and read back. A
     * migration that fails, a field the write path does not take, or a read-back that differs leaves the
     * stored settings as they were and fails the update (ANF-KERN-627 (1)). Settings the earlier version
     * did not have stay absent, so their safe default applies (ANF-KERN-627 (2)).
     *
     * @throws \RuntimeException If the settings could not be taken over.
     */
    public function updated(string $previousVersion): void
    {
        $pending = array_values(array_filter($this->migrations, static fn(\TuurioId\Core\Settings\Api\SettingsMigration $migration): bool => $migration->appliesTo($previousVersion)));
        if ($pending === []) {
            $this->logger->info('tuurio-id.lifecycle.updated', ['from' => self::version($previousVersion), 'migrations' => 0]);
            return;
        }
        try {
            $written = $this->writer->change(static function (array $stored) use ($pending): array {
                $fields = [];
                foreach ($pending as $migration) {
                    $changed = $migration->migrate($fields + $stored);
                    $fields = $changed + $fields;
                }
                return $fields;
            });
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.lifecycle.update-failed', ['from' => self::version($previousVersion), 'error' => $failure::class]);
            throw new \RuntimeException('The stored settings could not be taken over', 0, $failure);
        }
        if (!$this->settings->holds($written)) {
            $this->logger->error('tuurio-id.lifecycle.update-failed', ['from' => self::version($previousVersion), 'error' => 'read-back differs']);
            throw new \RuntimeException('The stored settings differ after the update');
        }
        $this->logger->info('tuurio-id.lifecycle.updated', ['from' => self::version($previousVersion), 'migrations' => count($pending)]);
    }
    /**
     * {@inheritDoc}
     *
     * @return list<UserMessage> What applies afterwards; on a host without a lock that lasts without the
     *                           plugin, the notice while linked accounts exist (ANF-KERN-628 (4)).
     */
    public function beforeDeactivation(): array
    {
        $notices = [UserMessage::SwitchOffWhatApplies];
        if ($this->links->hasLinks()) {
            $notices[] = $this->locks->hostHasLock() ? UserMessage::SwitchOffLockOffer : UserMessage::SwitchOffNoLockNotice;
        }
        return $notices;
    }
    /**
     * {@inheritDoc}
     *
     * Ends the sign-in through Tuurio and tells the administrators; the data stay (ANF-KERN-628 (5)).
     *
     * @throws \RuntimeException If a session could not be ended or the binding's final check found
     *                           sessions left.
     */
    public function deactivated(): void
    {
        $this->endSignIn(SessionsLeftCheck::SWITCHED_OFF);
    }
    /**
     * {@inheritDoc}
     *
     * Ends every session through Tuurio first, then deletes every piece of the plugin's data
     * (ANF-KERN-629 (2), UC-05 F1).
     *
     * @throws \RuntimeException If a session could not be ended, the binding's final check found sessions
     *                           left, or the data could not be deleted.
     */
    public function removed(): void
    {
        $this->endSignIn(SessionsLeftCheck::REMOVED);
        $this->removal->removeAllData();
        $this->logger->info('tuurio-id.lifecycle.data-removed', []);
    }
    /**
     * Ends the sign-in through Tuurio on every way that still runs the plugin's code.
     *
     * Use case UC-05, steps 4 to 6 (ANF-KERN-628 (3), (5), ANF-KERN-629 (2), (3), ANF-KERN-204): the
     * guided setup ends, every website session that began through Tuurio ends on the server, and every
     * usable account with backend access gets one e-mail naming the affected accounts by identifier and
     * name; it says that the website stays registered at Tuurio, with the link to the clients in the
     * tenant's administration ({@see TuurioTarget::Clients}, ANF-KERN-748), read before anything is
     * deleted; a website that is not connected gets the text without a link (ANF-KERN-505).
     *
     * A website that was never set up has no sign-in through Tuurio that could end: without access
     * data, account links or a session through Tuurio nobody is mailed. A store that cannot be read
     * counts as set up, so the e-mail is sent rather than lost.
     *
     * The result is checked before it is reported (ANF-KERN-142): after the sessions of the core's list,
     * the binding's final check of the host's own sessions runs, where the binding has one
     * ({@see SessionsLeftCheck}). Only if it leaves no session is `tuurio-id.lifecycle.sign-in-ended`
     * logged. If it leaves one, or cannot tell, the log gets the error
     * `tuurio-id.lifecycle.sign-in-not-ended` with the same counts and the number left or `unknown`
     * instead, and the step fails, so that no caller deletes data or reports the end as done. A log read
     * for the first of two entries would otherwise show a success the second one takes back.
     *
     * The e-mail says that every sign-in through Tuurio has ended, so it is sent only when the result
     * confirms that: the final check leaves none, and every session of the core's list either ended or,
     * where ending one reported a failure, the core's list read again afterwards names none any more. An
     * end that reports a failure may still have taken effect, for example when the host stored the end
     * and only clearing a cache failed; the result read afterwards decides, not the report on the way
     * (ANF-KERN-142). If the result cannot be confirmed, nobody is mailed, since a false all-clear would
     * tell the administrators that a session still usable on the website is gone. The log entry follows
     * the final check alone: where the final check left none but the core's list could not be confirmed,
     * the log shows `tuurio-id.lifecycle.sign-in-ended` with the number of failed ends and no e-mail
     * sent. A failure reported on the way still makes the step fail.
     *
     * Every step is tried, also after another one failed: ending the guided setup cannot keep a session
     * alive.
     *
     * @param string $why Why, for the log: {@see SessionsLeftCheck::SWITCHED_OFF} or
     *                    {@see SessionsLeftCheck::REMOVED}.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the guided setup or a session could not be ended, or the binding's
     *                           final check found sessions left or could not confirm that none is;
     *                           every other step was tried first.
     */
    public function endSignIn(string $why): int
    {
        try {
            $stored = $this->settings->snapshot();
            $setUp = \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($stored) !== null || $this->links->hasLinks();
            $adminUrl = \TuurioId\Core\Settings\Api\TuurioLinks::in($stored, \TuurioId\Core\Settings\Api\TuurioTarget::Clients);
        } catch (\RuntimeException) {
            $setUp = \true;
            $adminUrl = null;
        }
        $guidedEnded = $this->endGuidedSetup($why);
        $ended = 0;
        $failed = 0;
        foreach ($this->sessions->coreSessions() as $sessionId) {
            try {
                $this->sessions->end($sessionId);
                $ended++;
            } catch (\Throwable) {
                $failed++;
            }
        }
        $left = $this->sessionsLeftOnHost($why);
        $result = ['sent' => 0, 'failed' => 0];
        $confirmed = $left === 0 && ($failed === 0 || $this->noCoreSessionListed());
        if ($confirmed && ($setUp || $ended > 0)) {
            $base = $this->site->currentSite()->baseUrl;
            $locked = $this->lockKeeper?->anyLocked() === \true;
            $body = $adminUrl !== null ? UserMessage::SwitchedOffBodyLink : UserMessage::SwitchedOffBody;
            // Each recipient reads only the accounts that concern them: with several areas the
            // administrator of one area reads those of their own area (ANF-KERN-140).
            $audience = $this->mail->audience();
            $result = $this->mail->sendEach(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::SwitchedOffSubject, $body, function (AccountRef $recipient) use ($base, $locked, $adminUrl, $audience): MailValues {
                return $this->switchedOffValues($base, $locked, $adminUrl, $audience($recipient));
            });
        }
        $counts = ['why' => $why, 'set_up' => $setUp, 'sessions_ended' => $ended, 'sessions_failed' => $failed];
        if ($left === 0) {
            $this->logger->info('tuurio-id.lifecycle.sign-in-ended', $counts + $result);
        } else {
            $this->logger->error('tuurio-id.lifecycle.sign-in-not-ended', $counts + ['sessions_left' => $left ?? 'unknown'] + $result);
        }
        if ($failed > 0) {
            throw new \RuntimeException('Not every session through Tuurio could be ended');
        }
        if ($left !== 0) {
            throw new \RuntimeException('Sessions through Tuurio are left on the host');
        }
        if (!$guidedEnded) {
            throw new \RuntimeException('The guided setup could not be ended');
        }
        return $ended;
    }
    /**
     * Runs the binding's final check of the host's own sessions, as one step that cannot fail.
     *
     * @param string $why Why, for the binding's log.
     *
     * @return int|null The number of sessions through Tuurio still left on the host; 0 without such a
     *                  check or if none is left; null if the binding cannot tell, also when the check
     *                  fails or answers a number that cannot be one.
     */
    private function sessionsLeftOnHost(string $why): ?int
    {
        if ($this->sessionsLeft === null) {
            return 0;
        }
        try {
            $left = $this->sessionsLeft->endSessionsLeft($why);
        } catch (\Throwable) {
            return null;
        }
        return $left === null || $left < 0 ? null : $left;
    }
    /**
     * Reads the core's list of sessions through Tuurio again, as one step that cannot fail.
     *
     * Used after ending a session reported a failure, to learn from the result whether it ended all
     * the same (ANF-KERN-142).
     *
     * @return bool True if the list names no session; false if it names one or cannot be read.
     */
    private function noCoreSessionListed(): bool
    {
        try {
            return $this->sessions->coreSessions() === [];
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Ends a guided setup left open, as one step that may fail without stopping the others.
     *
     * @param string $why Why, for the log.
     *
     * @return bool True if it ended or none was open; false if the store failed, which is logged.
     */
    private function endGuidedSetup(string $why): bool
    {
        try {
            $this->guided->endStored($why);
            return \true;
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.lifecycle.guided-end-failed', ['why' => $why, 'error' => $failure::class]);
            return \false;
        }
    }
    /**
     * Makes the values of the e-mail after switching off for one recipient (ANF-KERN-628).
     *
     * @param string                   $base     The address of the website.
     * @param bool                     $locked   True if accounts were locked.
     * @param string|null              $adminUrl The link to the management of the client, if known.
     * @param \Closure(AccountRef): bool $concerns Whether an account concerns the recipient.
     *
     * @return MailValues The values of subject and text.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function switchedOffValues(string $base, bool $locked, ?string $adminUrl, \Closure $concerns): MailValues
    {
        [$list, $count, $more] = $this->affectedAccounts($concerns);
        $values = MailValues::website($base)->with(MessagePlaceholder::AccountList, $list)->with(MessagePlaceholder::Sentence, $count === 0 ? MessageValues::sentence(UserMessage::SwitchedOffNoAccounts) : MessageValues::sentence(UserMessage::SwitchedOffAccounts, [(string) $count]))->with(MessagePlaceholder::Sentence, $more === 0 ? '' : MessageValues::sentence(UserMessage::SwitchedOffMoreAccounts, [(string) $more]))->with(MessagePlaceholder::Sentence, $locked ? MessageValues::sentence(UserMessage::SwitchedOffLocked) : '');
        return $adminUrl !== null ? $values->with(MessagePlaceholder::Link, $adminUrl) : $values;
    }
    /**
     * Lists the linked accounts for the e-mail, in at most {@see self::MAX_NAMED_ACCOUNTS} lines.
     *
     * Up to that many accounts are named; with more, one fewer is named and the last line of the
     * e-mail counts the rest. The number of all of them stands before the list (ANF-KERN-628 (5)).
     *
     * @param \Closure(AccountRef): bool $concerns Whether an account concerns the recipient.
     *
     * @return array{0: string, 1: int, 2: int} The named accounts, identifier and name of each,
     *                                          separated by {@see MailLayout::ITEM_SEPARATOR}; the
     *                                          number of all linked accounts; the number not named.
     *
     * @throws \RuntimeException If the binding cannot list the links.
     */
    private function affectedAccounts(\Closure $concerns): array
    {
        $first = [];
        $count = 0;
        $after = null;
        do {
            $page = $this->links->listLinks($after, self::PAGE);
            foreach ($page as $record) {
                $after = $record->account;
                if (!$concerns($record->account)) {
                    continue;
                }
                $count++;
                if (count($first) < self::MAX_NAMED_ACCOUNTS) {
                    $first[] = $record->account;
                }
            }
            // A page may hold fewer entries than asked for before the last one; only an empty page ends the list.
        } while ($page !== []);
        $shown = $count > self::MAX_NAMED_ACCOUNTS ? array_slice($first, 0, self::MAX_NAMED_ACCOUNTS - 1) : $first;
        $named = array_map(fn(AccountRef $account): string => self::named($account, $this->profiles->profile($account)?->displayName), $shown);
        // Each name is text on one line, so a name can never add a line to the list (MailLayout::listOf()).
        return [MailLayout::listOf($named), $count, $count - count($shown)];
    }
    /**
     * Names an account for the e-mail, never with an e-mail address: a display name that holds one is
     * left out (ANF-KERN-628, STD-501 Art. 5 (1) (c)).
     *
     * @param AccountRef  $account The account.
     * @param string|null $name    Its display name, if the website has the account.
     *
     * @return string For example `customers/42 (Jane Doe)`.
     */
    private static function named(AccountRef $account, ?string $name): string
    {
        $clean = $name === null || str_contains($name, '@') ? '' : trim((string) preg_replace('/[\x00-\x1F\x7F,]+/u', ' ', $name));
        return $account->pool . '/' . $account->id . ($clean === '' ? '' : ' (' . $clean . ')');
    }
    /**
     * Returns a version for the log.
     *
     * @param string $version The version as the binding named it.
     *
     * @return string The version if it has the form of Semantic Versioning; otherwise `unknown`.
     */
    private static function version(string $version): string
    {
        return preg_match('/^\d{1,4}\.\d{1,4}\.\d{1,6}(-[0-9A-Za-z.-]{1,40})?$/D', $version) === 1 ? $version : 'unknown';
    }
}

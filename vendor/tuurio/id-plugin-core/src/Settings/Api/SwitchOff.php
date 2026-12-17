<?php

/**
 * Switching off and removing the plugin from its own page, with the lock of the linked accounts, and
 * lifting those locks after switching on again.
 *
 * Use case UC-05, steps 1 to 6, F2, F3. Requirements ANF-KERN-628 (1) to (4) (warning; lock list with
 * "lock" as default through the host's own lock, never the acting administrator; the locks last without
 * the plugin; without such a lock no offer but the notice; a warning if the acting administrator may not
 * get back in), ANF-KERN-629 (1) to (3) (lock query first, then every session through Tuurio ends, then
 * every piece of data is deleted, website accounts stay; at the end the notice that the website stays at
 * Tuurio with the link to the clients in the tenant's administration), ANF-KERN-630 (1) (the locked
 * accounts are shown and stay locked until an administrator lifts the lock), ANF-KERN-204, ANF-KERN-429
 * and ANF-KERN-631.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\PluginDataRemoval;
use TuurioId\Core\Binding\Api\RemovalDelay;
use TuurioId\Core\Binding\Api\SessionsLeftCheck;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Offers the lock list, locks before switching off, and removes everything in the order of ANF-KERN-629.
 *
 * The lock list holds every linked account except the acting one, in the order of the links, and every
 * account in the state "address unchecked" or "address reconciliation open", which the accounts module
 * names: after switching off, "forgot password" would open such an account at an address nobody
 * checked (ANF-KERN-628 (1), GR-01). The page
 * shows it with its fingerprint, and a form is taken only for the same list, so an account linked after
 * the page was shown is never left unlocked unasked. Every account of the list is
 * locked unless its field says "keep"; the acting administrator is never locked, because the list never
 * holds the acting account and a form can only keep accounts of the list. Each account locked is
 * recorded in the durable store ({@see Lifecycle::LOCKED_COLLECTION}), so that after switching on again
 * it is listed until an administrator lifts its lock. Locking goes through
 * the host's own lock ({@see AccountLocks}); a failure for one account stops no other and is reported.
 * Where the host switches the plugin off past its page, the same list is locked whole, without a form
 * ({@see self::lockAllAfterDeactivation()}).
 *
 * Who acts is an administrator of the installation, read fresh at every step. Removing is a critical
 * operation (ANF-KERN-422): the binding calls {@see self::remove()} only after the core's check of the
 * critical operation {@see \TuurioId\Core\Protection\Api\CriticalOperation::RemovePlugin} passed.
 *
 * Module description: see {@see SettingsModule}.
 */
final class SwitchOff
{
    /**
     * Purpose of the protection value of the form that switches off.
     */
    public const PURPOSE_SWITCH_OFF = 'switch_off';
    /**
     * Purpose of the protection value of the form that removes.
     */
    public const PURPOSE_REMOVE = 'remove_plugin';
    /**
     * Purpose of the protection value of the forms that lift a lock.
     */
    public const PURPOSE_UNLOCK = 'unlock_account';
    /**
     * Name of the hidden field with the fingerprint of the offered list.
     */
    public const LIST_FIELD = 'tuurio-id-lock-list';
    /**
     * Name of the field that names the account whose lock is lifted, by its key
     * ({@see self::lockKey()}).
     */
    public const ACCOUNT_FIELD = 'tuurio-id-account';
    /**
     * Value of a field that keeps an account unlocked.
     */
    public const KEEP_YES = 'yes';
    /**
     * Validity of a form's protection value: 30 minutes.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Links read per page.
     */
    private const PAGE = 200;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the page's actions.
     *
     * @param Lifecycle         $lifecycle  Ends the sign-in through Tuurio.
     * @param CoreSettings      $settings   The settings, for the address of the tenant's administration.
     * @param AccountDirectory  $accounts   The website's accounts.
     * @param AccountProfile    $profiles   Names and e-mail addresses of the accounts.
     * @param AccountLocks      $locks      The host's own account lock.
     * @param LinkStore         $links      The account links.
     * @param DurableStore      $durable    Records the accounts locked at switching off.
     * @param PluginDataRemoval $removal    Deletes every piece of the plugin's data.
     * @param HostSessions      $sessions   The host's sessions.
     * @param FormTokens        $formTokens Protection values of the core's forms.
     * @param SiteContext       $site       The website.
     * @param CoreResponses     $responses  Builder of redirects.
     * @param Clock             $clock      The clock.
     * @param LoggerInterface   $logger     The log.
     * @param \Closure(): list<AccountRef> $addressAccounts The accounts in the state "address unchecked"
     *                                                    or "address reconciliation open"; the binding
     *                                                    passes `AddressStates::accounts(...)` of the
     *                                                    accounts module (ANF-KERN-628 (1)). Required,
     *                                                    so that no binding forgets these accounts.
     * @param RemovalDelay|null $removalDelay The host's word on whether the data may be deleted yet, on
     *                                        a host that cannot forget an ended session at once
     *                                        (ANF-KERN-739); null where ended sessions are gone at once.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\Lifecycle $lifecycle, private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly AccountProfile $profiles, private readonly AccountLocks $locks, private readonly LinkStore $links, private readonly DurableStore $durable, private readonly PluginDataRemoval $removal, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, private readonly \Closure $addressAccounts, private readonly ?RemovalDelay $removalDelay = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Returns the name of the field that keeps the account at a place of the list unlocked.
     *
     * @param int $index The place in {@see SwitchOffPage::$lockable}, from 0.
     *
     * @return string The field's name.
     */
    public static function keepField(int $index): string
    {
        return 'tuurio-id-keep-' . $index;
    }
    /**
     * Tells the page what to show.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return SwitchOffPage The page; nothing for an account that is no administrator of the
     *                       installation.
     *
     * @throws \RuntimeException If the binding or a store fails.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\Settings\Api\SwitchOffPage
    {
        $current = $this->administrator();
        if ($current === null) {
            return new \TuurioId\Core\Settings\Api\SwitchOffPage(\false);
        }
        $notices = $this->lifecycle->beforeDeactivation();
        $email = $this->profiles->profile($current->account)?->email;
        if ($email === null || $email === '') {
            $notices[] = UserMessage::SwitchOffOwnAccessMissing;
        }
        $lockable = $this->lockable($current->account);
        $names = [];
        foreach ($lockable as $account) {
            $name = $this->profiles->profile($account)->displayName ?? '';
            $names[self::key($account)] = str_contains($name, '@') ? '' : $name;
        }
        $first = $this->formTokens->issue($request, self::PURPOSE_SWITCH_OFF, $current->id, self::FORM_SECONDS);
        // The page's forms are bound to the same browser: the further ones see the first one's cookie.
        [$cookie, $value] = explode('=', explode(';', $first->bindingCookie, 2)[0], 2) + ['', ''];
        $sameBrowser = $request->withCookieParams([$cookie => $value] + $request->getCookieParams());
        return new \TuurioId\Core\Settings\Api\SwitchOffPage(\true, $notices, $lockable, $names, self::fingerprint($lockable), $this->lockedAccounts(), $first, $this->formTokens->issue($sameBrowser, self::PURPOSE_REMOVE, $current->id, self::FORM_SECONDS), $this->formTokens->issue($sameBrowser, self::PURPOSE_UNLOCK, $current->id, self::FORM_SECONDS));
    }
    /**
     * Locks the chosen accounts before the host switches the plugin off.
     *
     * Use case UC-05, steps 1, 2 and 4 (ANF-KERN-628 (1), (2)). The binding switches the plugin off
     * afterwards, which ends the sign-in through Tuurio ({@see Lifecycle::deactivated()}).
     *
     * @param ServerRequestInterface $request  The submission of the form that switches off.
     * @param string                 $page     The plugin's page; a refusal leads there.
     * @param string                 $continue The binding's address that switches the plugin off.
     *
     * @return ResponseInterface The redirect to `$continue` once the locks are set, or to the page with a
     *                           message.
     */
    public function switchOff(ServerRequestInterface $request, string $page, string $continue): ResponseInterface
    {
        $target = $this->target($page);
        try {
            $current = $this->formOf($request, self::PURPOSE_SWITCH_OFF, $fields, $lockable);
            if ($current === null) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            if ($lockable === null) {
                return $this->responses->withMessage($target, UserMessage::SwitchOffListChanged);
            }
            $failed = $this->lockChosen($lockable, $fields, $current->account, 'page');
            if ($failed > 0) {
                return $this->responses->withMessage($target, UserMessage::SwitchOffLockFailed);
            }
            return $this->responses->redirect($this->target($continue));
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.lifecycle.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
    }
    /**
     * Removes the plugin's data: lock query, end of every session through Tuurio, deletion.
     *
     * Use case UC-05, steps 3, 5 and 6 (ANF-KERN-629). Called only after the check of the critical
     * operation passed. Nothing is deleted while a session through Tuurio is left: the end of the
     * sign-in includes the binding's final check of the host's own sessions
     * ({@see Lifecycle::endSignIn()}), and if that leaves a session or cannot tell, the removal is
     * refused with {@see UserMessage::RemovalFailed} and the data stay (ANF-KERN-629 (2), ANF-KERN-142).
     *
     * @param ServerRequestInterface $request The submission of the form that removes.
     * @param string                 $page    The plugin's page; a refusal leads there.
     *
     * @return RemovalOutcome What the binding shows afterwards, or why nothing was removed.
     */
    public function remove(ServerRequestInterface $request, string $page): \TuurioId\Core\Settings\Api\RemovalOutcome
    {
        $target = $this->target($page);
        try {
            $current = $this->formOf($request, self::PURPOSE_REMOVE, $fields, $lockable);
            if ($current === null) {
                return \TuurioId\Core\Settings\Api\RemovalOutcome::refused($this->responses->withMessage($target, UserMessage::SetupExpired));
            }
            if ($lockable === null) {
                return \TuurioId\Core\Settings\Api\RemovalOutcome::refused($this->responses->withMessage($target, UserMessage::SwitchOffListChanged));
            }
            if ($this->lockChosen($lockable, $fields, $current->account, 'page') > 0) {
                return \TuurioId\Core\Settings\Api\RemovalOutcome::refused($this->responses->withMessage($target, UserMessage::SwitchOffLockFailed));
            }
            // Read before the deletion: the link to the clients in the tenant's administration (ANF-KERN-748).
            $adminUrl = \TuurioId\Core\Settings\Api\TuurioLinks::in($this->settings->snapshot(), \TuurioId\Core\Settings\Api\TuurioTarget::Clients);
            $this->lifecycle->endSignIn(SessionsLeftCheck::REMOVED);
            $wait = $this->waitBeforeDeletion($current->account);
            if ($wait > 0) {
                return \TuurioId\Core\Settings\Api\RemovalOutcome::postponed($this->responses->withMessage($target, UserMessage::RemovalFailed), $wait);
            }
            $this->removal->removeAllData();
            $this->logger->info('tuurio-id.lifecycle.data-removed', ['account' => $current->account->id, 'pool' => $current->account->pool]);
            return \TuurioId\Core\Settings\Api\RemovalOutcome::removed($adminUrl);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.lifecycle.unexpected-error', ['error' => $unexpected::class]);
            return \TuurioId\Core\Settings\Api\RemovalOutcome::refused($this->responses->withMessage($target, UserMessage::RemovalFailed));
        }
    }
    /**
     * Reads the form "remove all data of the plugin" for the critical operation, without removing
     * anything.
     *
     * Use case UC-05 step 3 (ANF-KERN-422, ANF-KERN-629). {@see PluginRemoval::ask()} calls it and hands
     * the choice to the critical operations; the removal itself runs only in
     * {@see self::removeChosen()}, after their checks.
     *
     * @param ServerRequestInterface $request The submission of the form that removes.
     *
     * @return RemovalChoice|UserMessage The requester and their choice; or why the form is refused:
     *                                   {@see UserMessage::SetupExpired} for a form that is not of this
     *                                   session or not of an administrator of the installation,
     *                                   {@see UserMessage::SwitchOffListChanged} if the lock list is no
     *                                   longer the one shown.
     *
     * @throws \RuntimeException If the binding or a store fails.
     */
    public function removalChoice(ServerRequestInterface $request): \TuurioId\Core\Settings\Api\RemovalChoice|UserMessage
    {
        $current = $this->formOf($request, self::PURPOSE_REMOVE, $fields, $lockable);
        if ($current === null) {
            return UserMessage::SetupExpired;
        }
        if ($lockable === null) {
            return UserMessage::SwitchOffListChanged;
        }
        $kept = [];
        foreach (array_keys($lockable) as $index) {
            if (($fields[self::keepField($index)] ?? '') === self::KEEP_YES) {
                $kept[] = $index;
            }
        }
        return new \TuurioId\Core\Settings\Api\RemovalChoice($current->account, self::fingerprint($lockable), $kept);
    }
    /**
     * Describes the state a removal relies on, whoever runs it later.
     *
     * The lock list as the requester sees it (an account linked meanwhile must not stay unlocked
     * unasked), the address of the tenant's administration the final notice names, and the connection,
     * which is gone once the data are deleted, so a second run finds another state (ANF-KERN-423 (2)).
     *
     * @param AccountRef $requester The administrator who asked for the removal.
     *
     * @return string SHA-256 of these values.
     *
     * @throws \RuntimeException If the links or the settings cannot be read.
     */
    public function removalState(AccountRef $requester): string
    {
        $stored = $this->settings->snapshot();
        return hash('sha256', implode("\n", [self::fingerprint($this->lockable($requester)), (string) \TuurioId\Core\Settings\Api\TuurioLinks::in($stored, \TuurioId\Core\Settings\Api\TuurioTarget::Clients), (string) \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($stored)?->issuer->value]));
    }
    /**
     * Removes the plugin's data for a checked critical operation: locks, end of every session through
     * Tuurio, deletion, in this order.
     *
     * Use case UC-05, steps 3, 5 and 6 (ANF-KERN-629, ANF-KERN-422). Unlike {@see self::remove()} it
     * takes no form: the critical operations carried the choice through the renewed sign-in and, where
     * switched on, the approval, and the session that runs it may be another one than the session that
     * asked. The places the requester kept unlocked are positions in the list the requester saw; they
     * are read only against that very list, checked by its fingerprint immediately before the effect
     * (ANF-KERN-136). The list that is locked is the acting administrator's: neither the acting
     * administrator nor the requester is ever locked (ANF-KERN-628).
     *
     * @param AccountRef $requester       The administrator who asked.
     * @param AccountRef $acting          The administrator in whose request it runs: the approver after
     *                                    an approval, otherwise the requester.
     * @param string     $listFingerprint The fingerprint of the list the requester saw
     *                                    ({@see RemovalChoice::$listFingerprint}).
     * @param list<int>  $kept            The places of that list that stay unlocked.
     *
     * @return RemovalOutcome|null The final notice with its link; an outcome with
     *                             {@see RemovalOutcome::$waitSeconds} if the host asks to wait, after
     *                             the accounts were locked and the sessions ended, with the data kept
     *                             (ANF-KERN-739); null if the list is no longer the one the requester
     *                             saw and nothing changed.
     *
     * @throws \RuntimeException If the acting account is no administrator of the installation, an
     *                           account could not be locked, a session through Tuurio is left or the
     *                           data could not be removed; the data stay unless the removal itself
     *                           failed part-way.
     */
    public function removeChosen(AccountRef $requester, AccountRef $acting, string $listFingerprint, array $kept): ?\TuurioId\Core\Settings\Api\RemovalOutcome
    {
        if (!$this->accounts->status($acting)->administersInstallation()) {
            throw new \RuntimeException('Removing the plugin data needs an administrator of the installation');
        }
        $shown = $this->lockable($requester);
        if (!hash_equals(self::fingerprint($shown), $listFingerprint)) {
            return null;
        }
        $stay = [self::key($requester) => \true];
        foreach ($kept as $index) {
            if (isset($shown[$index])) {
                $stay[self::key($shown[$index])] = \true;
            }
        }
        $list = $this->lockable($acting);
        $fields = [];
        foreach ($list as $index => $account) {
            if (isset($stay[self::key($account)])) {
                $fields[self::keepField($index)] = self::KEEP_YES;
            }
        }
        if ($this->lockChosen($list, $fields, $acting, 'page') > 0) {
            throw new \RuntimeException('An account could not be locked; the plugin data stay');
        }
        // Read before the deletion: the link to the clients in the tenant's administration (ANF-KERN-748).
        $adminUrl = \TuurioId\Core\Settings\Api\TuurioLinks::in($this->settings->snapshot(), \TuurioId\Core\Settings\Api\TuurioTarget::Clients);
        $this->lifecycle->endSignIn(SessionsLeftCheck::REMOVED);
        $wait = $this->waitBeforeDeletion($acting);
        if ($wait > 0) {
            return \TuurioId\Core\Settings\Api\RemovalOutcome::postponed($this->responses->withMessage($this->site->currentSite()->homeUrl, UserMessage::RemovalFailed), $wait);
        }
        $this->removal->removeAllData();
        $this->logger->info('tuurio-id.lifecycle.data-removed', ['account' => $acting->id, 'pool' => $acting->pool]);
        return \TuurioId\Core\Settings\Api\RemovalOutcome::removed($adminUrl);
    }
    /**
     * Asks the host how long the data must still stay, after every session through Tuurio was ended.
     *
     * @param AccountRef $acting The acting administrator, for the log.
     *
     * @return int Seconds to wait; 0 without such a host or if the data may go now. A host that cannot
     *             tell makes the removal fail instead.
     *
     * @throws \RuntimeException If the host cannot tell; then nothing is deleted.
     */
    private function waitBeforeDeletion(AccountRef $acting): int
    {
        $wait = $this->removalDelay?->secondsUntilDataMayGo() ?? 0;
        if ($wait > 0) {
            $this->logger->notice('tuurio-id.lifecycle.removal-postponed', ['account' => $acting->id, 'pool' => $acting->pool, 'wait_seconds' => $wait]);
        }
        return max(0, $wait);
    }
    /**
     * Builds the answer of a refusal: the redirect to a page of this website with a message.
     *
     * @param string      $page    A page the binding named; another website's address leads to the
     *                             start page (ANF-KERN-312).
     * @param UserMessage $message The message.
     *
     * @return ResponseInterface The redirect.
     */
    public function refusal(string $page, UserMessage $message): ResponseInterface
    {
        return $this->responses->withMessage($this->target($page), $message);
    }
    /**
     * Locks every account of the lock list after the host switched the plugin off past its page.
     *
     * Use case UC-05, steps 1, 2 and 4 (ANF-KERN-628 (1), (2), (5), ANF-KERN-630 (1)). Where the host
     * switches the plugin off without its page, for example from the command line, no form could ask;
     * the binding calls this from the host's report of the switch-off, before
     * {@see Lifecycle::deactivated()}. It locks as the default "lock" of the page would: every account
     * of the same list ({@see self::lockable()}), each recorded in {@see Lifecycle::LOCKED_COLLECTION},
     * so that after switching on again it is listed until an administrator lifts its lock. The acting
     * administrator is never locked; a host that names no acting account, as on the command line, gets
     * every account of the list locked, and the way back is the host's own way to create an
     * administrator. On a host without a lock that lasts nothing is locked (ANF-KERN-628 (4)).
     *
     * @param AccountRef|null $actingAdmin The account the host assigns the switch-off to, or null if it
     *                                     names none.
     *
     * @return int The number of accounts that could not be locked; one that fails stops no other, and
     *             the log names the counts.
     *
     * @throws \RuntimeException If the binding cannot list the links.
     */
    public function lockAllAfterDeactivation(?AccountRef $actingAdmin): int
    {
        return $this->lockChosen($this->lockable($actingAdmin), [], $actingAdmin, 'host');
    }
    /**
     * Lifts the lock of an account locked at switching off, after the administrator checked its address.
     *
     * Use case UC-05 F2, UC-24 (ANF-KERN-630 (1)).
     *
     * @param ServerRequestInterface $request The submission of the form that unlocks.
     * @param string                 $page    The plugin's page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the page with a message.
     */
    public function unlock(ServerRequestInterface $request, string $page): ResponseInterface
    {
        $target = $this->target($page);
        try {
            $current = $this->formOf($request, self::PURPOSE_UNLOCK, $fields, $lockable, [self::ACCOUNT_FIELD]);
            $name = $fields[self::ACCOUNT_FIELD] ?? '';
            $entry = $current === null || preg_match('/^[0-9a-f]{64}$/D', $name) !== 1 ? null : $this->durable->get(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $name);
            $account = $entry === null ? null : self::lockedAccount($entry->value);
            if ($current === null || $account === null) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            // The record goes first: while it exists, a lock lifted past this page is set again
            // ({@see LockKeeper}), and the host may report its own unlocking while it runs. If the host
            // cannot unlock, the record is put back, so the account stays listed (ANF-KERN-142).
            $this->durable->delete(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $name);
            try {
                $this->locks->unlock($account);
            } catch (\Throwable $failure) {
                $this->durable->put(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $name, $entry->value, null);
                throw $failure;
            }
            $this->logger->info('tuurio-id.lifecycle.unlocked', ['account' => $account->id, 'pool' => $account->pool, 'actor' => $current->account->id, 'actor_pool' => $current->account->pool, 'at' => gmdate('Y-m-d\TH:i:s\Z', $this->clock->now())]);
            return $this->responses->withMessage($target, UserMessage::AccountUnlocked);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.lifecycle.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
    }
    /**
     * Lists the accounts locked at switching off that are still locked.
     *
     * @return list<AccountRef> The accounts, in the order of their keys (ANF-KERN-630).
     *
     * @throws \RuntimeException If the store or the binding fail.
     */
    public function lockedAccounts(): array
    {
        $locked = [];
        $after = null;
        do {
            $page = $this->durable->entries(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                $account = self::lockedAccount($entry->value);
                if ($account !== null && $this->accounts->status($account)->locked) {
                    $locked[] = $account;
                }
            }
            // A page may hold fewer entries than asked for before the last one; only an empty page ends the list.
        } while ($page !== []);
        return $locked;
    }
    /**
     * Locks every account of the list that the form does not keep.
     *
     * The list never holds the acting administrator ({@see self::lockable()}), the one definition of who
     * is offered; a form can only keep accounts of the list unlocked, never add one.
     *
     * @param list<AccountRef>      $lockable The list as shown.
     * @param array<string, string> $fields   The form's fields; none locks the whole list.
     * @param AccountRef|null       $actor    The acting administrator, for the log; null if the host
     *                                        named none.
     * @param string                $way      For the log: `page` for the plugin's page, `host` for a
     *                                        switch-off past it.
     *
     * @return int The number of accounts that could not be locked.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function lockChosen(array $lockable, array $fields, ?AccountRef $actor, string $way): int
    {
        if (!$this->locks->hostHasLock()) {
            return 0;
        }
        $locked = 0;
        $failed = 0;
        foreach ($lockable as $index => $account) {
            if (($fields[self::keepField($index)] ?? '') === self::KEEP_YES) {
                continue;
            }
            try {
                $this->locks->lock($account);
                $this->durable->put(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, self::lockKey($account), self::lockRecord($account), null);
                $locked++;
            } catch (\Throwable) {
                $failed++;
            }
        }
        $this->logger->info('tuurio-id.lifecycle.accounts-locked', ['way' => $way, 'locked' => $locked, 'kept' => count($lockable) - $locked - $failed, 'failed' => $failed, 'account' => $actor?->id, 'pool' => $actor?->pool]);
        return $failed;
    }
    /**
     * Reads a form of the page and the list it was shown with.
     *
     * @param ServerRequestInterface     $request  The form submission.
     * @param string                     $purpose  The purpose the form must have.
     * @param array<string, string>|null $fields   Receives the fields read.
     * @param list<AccountRef>|null      $lockable Receives the lock list if the form's fingerprint names
     *                                             the list as it is now; null otherwise.
     * @param list<string>               $extra    Further fields of the form.
     *
     * @param-out array<string, string> $fields
     * @param-out list<AccountRef>|null $lockable
     *
     * @return HostSession|null The session of an administrator of the installation, or null if the form
     *                          is refused.
     *
     * @throws \RuntimeException If the binding or a store fails.
     */
    private function formOf(ServerRequestInterface $request, string $purpose, ?array &$fields, ?array &$lockable, array $extra = []): ?HostSession
    {
        $fields = [];
        $lockable = null;
        $current = $this->sessions->current();
        if ($current === null) {
            return null;
        }
        $list = $this->lockable($current->account);
        $names = [FormTokens::FIELD, self::LIST_FIELD, ...$extra];
        foreach (array_keys($list) as $index) {
            $names[] = self::keepField($index);
        }
        try {
            $fields = FormFields::fromPost($request, $names, 8192 + 32 * count($list));
        } catch (InvalidInput) {
            // Not a form post, or not of the form's shape: refused and logged like a wrong value (ANF-KERN-433).
            $this->logger->notice('tuurio-id.lifecycle.refused', ['reason' => 'not a valid form submission', 'account' => $current->account->id, 'pool' => $current->account->pool]);
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        if ($issuedFor === null || !hash_equals($issuedFor, $current->id) || !$this->accounts->status($current->account)->administersInstallation()) {
            $this->logger->notice('tuurio-id.lifecycle.refused', ['reason' => 'form refused or no administrator', 'account' => $current->account->id, 'pool' => $current->account->pool]);
            return null;
        }
        $lockable = $purpose === self::PURPOSE_UNLOCK || hash_equals(self::fingerprint($list), $fields[self::LIST_FIELD] ?? '') ? $list : null;
        return $current;
    }
    /**
     * Returns the session of an administrator of the installation, read fresh.
     *
     * @return HostSession|null The session, or null.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function administrator(): ?HostSession
    {
        $current = $this->sessions->current();
        return $current !== null && $this->accounts->status($current->account)->administersInstallation() ? $current : null;
    }
    /**
     * Lists the accounts to offer for the lock.
     *
     * @param AccountRef|null $actor The acting administrator, never in the list; null if the host named
     *                               none.
     *
     * @return list<AccountRef> Every linked account except the actor, in the order of the links, then
     *                          every account in the state "address unchecked" or "address
     *                          reconciliation open" that is not linked, each once; empty on a host
     *                          without a lock that lasts (ANF-KERN-628 (1), (4)).
     *
     * @throws \RuntimeException If the binding cannot list the links.
     */
    private function lockable(?AccountRef $actor): array
    {
        if (!$this->locks->hostHasLock()) {
            return [];
        }
        $found = [];
        $after = null;
        do {
            $page = $this->links->listLinks($after, self::PAGE);
            foreach ($page as $record) {
                $after = $record->account;
                if ($actor === null || !$record->account->equals($actor)) {
                    $found[] = $record->account;
                }
            }
            // A page may hold fewer entries than asked for before the last one; only an empty page ends the list.
        } while ($page !== []);
        $keys = array_fill_keys(array_map(self::key(...), $found), \true);
        foreach (($this->addressAccounts)() as $account) {
            if (($actor === null || !$account->equals($actor)) && !isset($keys[self::key($account)])) {
                $keys[self::key($account)] = \true;
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Returns the fingerprint of a lock list.
     *
     * @param list<AccountRef> $list The list.
     *
     * @return string SHA-256 of the accounts in order.
     */
    private static function fingerprint(array $list): string
    {
        return hash('sha256', implode("\n", array_map(self::key(...), $list)));
    }
    /**
     * Returns the key of an account.
     *
     * @param AccountRef $account The account.
     *
     * @return string `pool|id`.
     */
    private static function key(AccountRef $account): string
    {
        return $account->pool . '|' . $account->id;
    }
    /**
     * Returns the key under which an account locked at switching off is recorded.
     *
     * @param AccountRef $account The account.
     *
     * @return string 64 hexadecimal digits: SHA-256 of pool and identifier, fit for the durable store's
     *                keys whatever characters the host uses.
     */
    public static function lockKey(AccountRef $account): string
    {
        return hash('sha256', self::key($account));
    }
    /**
     * Encodes the record of a locked account; the one definition of its form, also for
     * {@see LockKeeper}.
     *
     * @param AccountRef $account The account.
     *
     * @return string The JSON text with pool and identifier.
     */
    public static function lockRecord(AccountRef $account): string
    {
        return (string) json_encode(['pool' => $account->pool, 'id' => $account->id], \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }
    /**
     * Reads the record of a locked account; the one definition of its form, also for
     * {@see LockKeeper}.
     *
     * @param string $record The stored record.
     *
     * @return AccountRef|null The account, or null if the record is damaged.
     */
    public static function lockedAccount(string $record): ?AccountRef
    {
        $decoded = json_decode($record, \true);
        if (!is_array($decoded) || !is_string($decoded['id'] ?? null) || !is_string($decoded['pool'] ?? null)) {
            return null;
        }
        try {
            return new AccountRef($decoded['id'], $decoded['pool']);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns the page an answer leads to.
     *
     * @param string $page A page the binding named.
     *
     * @return string The page if it belongs to this website; otherwise the start page (ANF-KERN-312).
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
}

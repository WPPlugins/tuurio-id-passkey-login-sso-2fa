<?php

/**
 * The checks of linking the own administrator account: the acting account, the preconditions and the
 * result after writing.
 *
 * Use case UC-08, steps 3 to 5, errors F1 to F6. Requirements ANF-KERN-118 (only while no other usable
 * administrator account is linked), ANF-KERN-136 (state checked again immediately before the link),
 * ANF-KERN-140, ANF-KERN-142 (result checked after the write), ANF-KERN-203 (a logout from Tuurio makes
 * the operation ineffective), ANF-KERN-407 and ANF-KERN-408 (a new link after the emergency access).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Protection\Api\Reauthentication;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads every state the own administrator link relies on fresh, at the moment of the check.
 *
 * Only reads; it never writes a link. A refusal comes as the message to show and the reason for the
 * log, a deviation after writing as its reason.
 *
 * Example:
 *
 * ```php
 * $refusal = $checks->stateFailure($actor); // null: linking may continue
 * ```
 */
final class OwnAdminLinkChecks
{
    /**
     * Creates the checks.
     *
     * @param CoreSettings     $settings    The settings, for the connection.
     * @param AccountLinks     $links       Lookup of links and the shared definitions about them.
     * @param AccountDirectory $accounts    The website's accounts.
     * @param LinkStore        $store       The binding's link store.
     * @param HostSessions     $sessions    The host's sessions.
     * @param LogoutMarks      $logoutMarks The logout marks of Tuurio's logout tokens.
     * @param Clock            $clock       The clock.
     * @param bool             $relinkWired True if a new link after the emergency access is offered.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AccountLinks $links, private readonly AccountDirectory $accounts, private readonly LinkStore $store, private readonly HostSessions $sessions, private readonly LogoutMarks $logoutMarks, private readonly Clock $clock, private readonly bool $relinkWired)
    {
    }
    /**
     * Reads the result after the link was stored (ANF-KERN-142).
     *
     * @param OwnAdminLinkFlow $pending The confirmation that was linked.
     *
     * @return string|null Why the result differs from the purpose, or null if it fits.
     *
     * @phpstan-impure
     */
    public function deviationAfterLinking(\TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow $pending): ?string
    {
        $actor = $pending->account;
        $tuurioAccount = $pending->tuurioAccount;
        if (!$this->links->isLinked($actor, $tuurioAccount)) {
            return 'link is not as written';
        }
        if (!$this->isAdministrator($actor)) {
            return 'account missing, locked, or no administrator of the installation after linking';
        }
        if ($this->otherAdministratorLinked($actor)) {
            return 'another usable linked account with backend access exists after linking';
        }
        $connection = $this->settings->connection();
        if ($connection === null || !$connection->issuer->equals($tuurioAccount->issuer->value) || $connection->clientId !== $pending->clientId) {
            return 'connection changed while linking';
        }
        if ($this->logoutMarks->covers($tuurioAccount, $pending->sid, $pending->tokenIssuedAt)) {
            return 'logout from Tuurio while linking';
        }
        if ($this->logoutMarks->tooOldToBegin($pending->tokenIssuedAt, $this->clock->now())) {
            return 'linking took longer than a logout mark is sure to last';
        }
        return null;
    }
    /**
     * Reads the state after the new link after the emergency access was written (ANF-KERN-142,
     * ANF-KERN-136): the checks of {@see self::deviationAfterLinking()} that hold for it — rights,
     * connection, logout from Tuurio, age of the sign-in — and the session of the emergency access.
     * Other linked administrators are no obstacle here (ANF-KERN-408).
     *
     * @param OwnAdminLinkFlow $pending The confirmation that was linked.
     *
     * @return string|null Why the result differs from the purpose, or null if it fits.
     *
     * @phpstan-impure
     */
    public function deviationAfterRelinking(\TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow $pending): ?string
    {
        $tuurioAccount = $pending->tuurioAccount;
        $refusal = $this->relinkStateFailure($pending->account);
        if ($refusal !== null) {
            return $refusal[1] . ' after linking';
        }
        $connection = $this->settings->connection();
        if ($connection === null || !$connection->issuer->equals($tuurioAccount->issuer->value) || $connection->clientId !== $pending->clientId) {
            return 'connection changed while linking';
        }
        if ($this->logoutMarks->covers($tuurioAccount, $pending->sid, $pending->tokenIssuedAt)) {
            return 'logout from Tuurio while linking';
        }
        if ($this->logoutMarks->tooOldToBegin($pending->tokenIssuedAt, $this->clock->now())) {
            return 'linking took longer than a logout mark is sure to last';
        }
        return null;
    }
    /**
     * Checks the acting account and the preconditions as they are now.
     *
     * @param AccountRef $actor The acting account.
     *
     * @return array{UserMessage, string}|null The message and the reason for the log, or null if
     *                                         linking may continue.
     */
    public function stateFailure(AccountRef $actor): ?array
    {
        if (!$this->isAdministrator($actor)) {
            return [UserMessage::OwnLinkStateChanged, 'account missing, locked, or no administrator of the installation any more'];
        }
        return $this->preconditionFailure($actor);
    }
    /**
     * Checks the state a new link after the emergency access relies on: an administrator of the
     * installation, still in the session the emergency access opened and before its end
     * (ANF-KERN-407, ANF-KERN-408). Other linked
     * administrators and the account's own link are no obstacle.
     *
     * @param AccountRef $actor The acting account.
     *
     * @return array{UserMessage, string}|null The message and the reason for the log, or null.
     *
     * @phpstan-impure
     */
    public function relinkStateFailure(AccountRef $actor): ?array
    {
        if (!$this->isAdministrator($actor)) {
            return [UserMessage::OwnLinkStateChanged, 'account missing, locked, or no administrator of the installation any more'];
        }
        if (!$this->relinkWired || EmergencySession::tryDecode($this->sessions->current()?->record)?->isRunning($this->clock->now()) !== \true) {
            return [UserMessage::OwnLinkStateChanged, 'no running session of the emergency access any more'];
        }
        return null;
    }
    /**
     * Returns the account of the pool that holds a Tuurio account, leaving out the actor's own link for
     * a new link after the emergency access: signing in again with the same Tuurio account keeps it.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account that signed in.
     * @param AccountRef      $actor         The acting account.
     * @param bool            $relink        True for the new link after the emergency access.
     *
     * @return AccountRef|null The other account that holds it, or null.
     *
     * @phpstan-impure
     */
    public function holder(TuurioAccountId $tuurioAccount, AccountRef $actor, bool $relink): ?AccountRef
    {
        $holder = $this->links->accountFor($tuurioAccount, $actor->pool);
        return $relink && $holder !== null && $holder->equals($actor) ? null : $holder;
    }
    /**
     * Checks that the account is unlinked and no other administrator account is linked.
     *
     * @param AccountRef $actor The acting account.
     *
     * @return array{UserMessage, string}|null The message and the reason for the log, or null.
     */
    public function preconditionFailure(AccountRef $actor): ?array
    {
        if ($this->store->findByAccount($actor) !== null) {
            return [UserMessage::OwnLinkAlreadyLinked, 'account is linked already'];
        }
        if ($this->otherAdministratorLinked($actor)) {
            return [UserMessage::OwnLinkNotAvailable, 'another usable linked account with backend access exists'];
        }
        return null;
    }
    /**
     * Tells whether an account may link itself as administrator, read now
     * ({@see \TuurioId\Core\Binding\Api\AccountStatus::administersInstallation()}).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if it is an administrator of the installation who may act now.
     */
    public function isAdministrator(AccountRef $account): bool
    {
        return $this->accounts->status($account)->administersInstallation();
    }
    /**
     * Tells whether a usable linked account with backend access other than the actor exists.
     *
     * @param AccountRef $actor The acting account.
     *
     * @return bool True if one exists (ANF-KERN-118 (1)).
     */
    public function otherAdministratorLinked(AccountRef $actor): bool
    {
        foreach ($this->links->usableLinkedBackendAccounts() as $account) {
            if (!$account->equals($actor)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Returns the lifetime of an entry that must last while the Tuurio sign-in is fresh.
     *
     * @param int $authTime `auth_time` of the sign-in.
     *
     * @return positive-int The seconds up to and including the last fresh second, at least one.
     */
    public function remaining(int $authTime): int
    {
        return max(1, $authTime + Reauthentication::MAX_AGE_SECONDS + 1 - $this->clock->now());
    }
}

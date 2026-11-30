<?php

/**
 * The one place where the system binding reports changes of accounts and steps of the plugin's life to
 * the core.
 *
 * Use cases UC-04, UC-05, UC-12 (F10), UC-21 and UC-26. Requirements ANF-KERN-123, ANF-KERN-124,
 * ANF-KERN-130 and ANF-KERN-132 (reports of account changes), ANF-KERN-735 (reports that an account
 * changed its pool, was activated again or was unlocked), ANF-KERN-606 and ANF-KERN-627 to
 * ANF-KERN-630 (reports of activation, update, switch-off, switching on again and removal), ANF-KERN-631
 * (a failure is logged) and ANF-KERN-703 (modules work together only through declared interfaces).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Hands every report to every listening module of the core, in the order they were given.
 *
 * The system binding calls these methods from the host's own notifications, for example when the host
 * deletes or locks an account, raises its rights, or activates, updates, switches off or removes the
 * plugin. A module that fails does not keep the others from running: the failure is logged with the
 * report and the module, and the method says that not every module finished, so the binding can tell
 * the administrator. The answers of the questions are joined, each text once.
 *
 * Example, in the binding's handler of the host's "account deleted" notification:
 *
 * ```php
 * $events->accountDeleted(new AccountRef($userId, 'visitors'));
 * ```
 */
final class HostEvents
{
    /**
     * The host is about to withdraw the account's backend access.
     */
    public const CHANGE_WITHDRAW_BACKEND_ACCESS = 'withdraw_backend_access';
    /**
     * The host is about to delete the account.
     */
    public const CHANGE_DELETE = 'delete';
    /**
     * Before the host takes the rights of an administrator of the whole installation from an account
     * that keeps its other rights (ANF-KERN-123).
     */
    public const CHANGE_WITHDRAW_ADMINISTRATION = 'withdraw_administration';
    /**
     * The log, guarded so that a failing log changes no report.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the entry point.
     *
     * @param list<AccountEventListener> $accountListeners   The modules that handle account changes.
     * @param list<LifecycleListener>    $lifecycleListeners The modules that handle the plugin's life.
     * @param LoggerInterface            $logger             The binding's log.
     * @param list<AccountStateListener> $stateListeners     The modules that handle a change of pool, a
     *                                                       new activation and a lifted lock
     *                                                       (ANF-KERN-735); empty for a host that
     *                                                       reports none of them.
     */
    public function __construct(private readonly array $accountListeners, private readonly array $lifecycleListeners, LoggerInterface $logger, private readonly array $stateListeners = [])
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reports an account the host deleted or is deleting (ANF-KERN-130).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function accountDeleted(AccountRef $account): bool
    {
        return $this->toAccountListeners('account_deleted', $account, static fn(\TuurioId\Core\Binding\Api\AccountEventListener $listener) => $listener->accountDeleted($account));
    }
    /**
     * Reports an account the host locked (ANF-KERN-132).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function accountLocked(AccountRef $account): bool
    {
        return $this->toAccountListeners('account_locked', $account, static fn(\TuurioId\Core\Binding\Api\AccountEventListener $listener) => $listener->accountLocked($account));
    }
    /**
     * Reports an account whose rights the host raised (ANF-KERN-124).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function rightsRaised(AccountRef $account): bool
    {
        return $this->toAccountListeners('rights_raised', $account, static fn(\TuurioId\Core\Binding\Api\AccountEventListener $listener) => $listener->rightsRaised($account));
    }
    /**
     * Reports an account the host moved to another account pool (ANF-KERN-735 (a)).
     *
     * @param AccountRef $before The account as it was named before, with its earlier pool.
     * @param AccountRef $after  The same account as it is named now, with its new pool.
     *
     * @return bool True if every module finished.
     *
     * @throws \InvalidArgumentException If both name the same pool: that is no change of the pool.
     */
    public function accountPoolChanged(AccountRef $before, AccountRef $after): bool
    {
        if ($before->pool === $after->pool) {
            throw new \InvalidArgumentException('A change of the account pool names two pools');
        }
        return $this->toStateListeners('account_pool_changed', $after, static fn(\TuurioId\Core\Binding\Api\AccountStateListener $listener) => $listener->accountPoolChanged($before, $after));
    }
    /**
     * Reports an account the host activated again (ANF-KERN-735 (b)).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function accountReactivated(AccountRef $account): bool
    {
        return $this->toStateListeners('account_reactivated', $account, static fn(\TuurioId\Core\Binding\Api\AccountStateListener $listener) => $listener->accountReactivated($account));
    }
    /**
     * Reports an account whose lock the host lifted (ANF-KERN-735 (c)).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function accountUnlocked(AccountRef $account): bool
    {
        return $this->toStateListeners('account_unlocked', $account, static fn(\TuurioId\Core\Binding\Api\AccountStateListener $listener) => $listener->accountUnlocked($account));
    }
    /**
     * Reports an account from which the host took the rights of an administrator of the whole
     * installation (ANF-KERN-123). The binding reports it only when the account had these rights before
     * and has lost them; the modules read everything else fresh.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if every module finished.
     */
    public function administratorRightsLost(AccountRef $account): bool
    {
        return $this->toStateListeners('administrator_rights_lost', $account, static fn(\TuurioId\Core\Binding\Api\AccountStateListener $listener) => $listener->administratorRightsLost($account));
    }
    /**
     * Asks before the host withdraws an account's backend access or deletes it (ANF-KERN-123).
     *
     * A module that fails adds no warning; its failure is logged.
     *
     * @param AccountRef $account The account.
     * @param string     $change  {@see self::CHANGE_WITHDRAW_BACKEND_ACCESS},
     *                            {@see self::CHANGE_WITHDRAW_ADMINISTRATION} or {@see self::CHANGE_DELETE}.
     *
     * @return list<UserMessage> The warnings of every module, each once.
     *
     * @throws \InvalidArgumentException If the change is none of the three.
     */
    public function beforeAccountChange(AccountRef $account, string $change): array
    {
        if (!in_array($change, [self::CHANGE_WITHDRAW_BACKEND_ACCESS, self::CHANGE_WITHDRAW_ADMINISTRATION, self::CHANGE_DELETE], \true)) {
            throw new \InvalidArgumentException('Unknown change of an account');
        }
        $warnings = [];
        foreach ($this->accountListeners as $listener) {
            try {
                $warnings = [...$warnings, ...$listener->beforeAccountChange($account, $change)];
            } catch (\Throwable $failure) {
                $this->failed('before_account_change', $listener, $failure, $account);
            }
        }
        return self::once($warnings);
    }
    /**
     * Asks whether the plugin may be activated or updated on this server (ANF-KERN-606).
     *
     * A module that fails stops the activation, so that nothing is activated on a doubt.
     *
     * @return list<UserMessage> The reasons against it, each once; empty if the plugin may be
     *                           activated.
     *
     * @throws \RuntimeException If a module could not answer; the binding then refuses the activation.
     */
    public function objectionsToActivation(): array
    {
        $objections = [];
        $answered = \true;
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $objections = [...$objections, ...$listener->objectionsToActivation()];
            } catch (\Throwable $failure) {
                $this->failed('objections_to_activation', $listener, $failure, null);
                $answered = \false;
            }
        }
        if (!$answered) {
            throw new \RuntimeException('A module of the core could not check the activation');
        }
        return self::once($objections);
    }
    /**
     * Reports the activation of the plugin, also when it is switched on again (ANF-KERN-630).
     *
     * @return bool True if every module finished.
     */
    public function activated(): bool
    {
        return $this->toLifecycleListeners('activated', static fn(\TuurioId\Core\Binding\Api\LifecycleListener $listener) => $listener->activated());
    }
    /**
     * Reports an update of the plugin (ANF-KERN-627).
     *
     * @param string $previousVersion The version before the update.
     *
     * @return bool True if every module finished; false means the binding shows the way back.
     */
    public function updated(string $previousVersion): bool
    {
        return $this->toLifecycleListeners('updated', static fn(\TuurioId\Core\Binding\Api\LifecycleListener $listener) => $listener->updated($previousVersion));
    }
    /**
     * Asks what to show before the plugin is switched off (ANF-KERN-628).
     *
     * @return list<UserMessage> The notices of every module, each once.
     */
    public function beforeDeactivation(): array
    {
        $notices = [];
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $notices = [...$notices, ...$listener->beforeDeactivation()];
            } catch (\Throwable $failure) {
                $this->failed('before_deactivation', $listener, $failure, null);
            }
        }
        return self::once($notices);
    }
    /**
     * Reports that the plugin is switched off (ANF-KERN-628).
     *
     * @return bool True if every module finished.
     */
    public function deactivated(): bool
    {
        return $this->toLifecycleListeners('deactivated', static fn(\TuurioId\Core\Binding\Api\LifecycleListener $listener) => $listener->deactivated());
    }
    /**
     * Reports that the host removed the plugin without asking it first (ANF-KERN-629).
     *
     * @return bool True if every module finished.
     */
    public function removed(): bool
    {
        return $this->toLifecycleListeners('removed', static fn(\TuurioId\Core\Binding\Api\LifecycleListener $listener) => $listener->removed());
    }
    /**
     * Hands a report about an account to every account listener.
     *
     * @param string                                $report  The report's name for the log.
     * @param AccountRef                            $account The account.
     * @param \Closure(AccountEventListener): mixed $call    The call of one listener.
     *
     * @return bool True if every listener finished.
     */
    private function toAccountListeners(string $report, AccountRef $account, \Closure $call): bool
    {
        $finished = \true;
        foreach ($this->accountListeners as $listener) {
            try {
                $call($listener);
            } catch (\Throwable $failure) {
                $this->failed($report, $listener, $failure, $account);
                $finished = \false;
            }
        }
        return $finished;
    }
    /**
     * Hands a report about an account's pool, activation or lock to every listener of these reports.
     *
     * @param string                                $report  The report's name for the log.
     * @param AccountRef                            $account The account.
     * @param \Closure(AccountStateListener): mixed $call    The call of one listener.
     *
     * @return bool True if every listener finished.
     */
    private function toStateListeners(string $report, AccountRef $account, \Closure $call): bool
    {
        $finished = \true;
        foreach ($this->stateListeners as $listener) {
            try {
                $call($listener);
            } catch (\Throwable $failure) {
                $this->failed($report, $listener, $failure, $account);
                $finished = \false;
            }
        }
        return $finished;
    }
    /**
     * Hands a report about the plugin's life to every lifecycle listener.
     *
     * @param string                             $report The report's name for the log.
     * @param \Closure(LifecycleListener): mixed $call   The call of one listener.
     *
     * @return bool True if every listener finished.
     */
    private function toLifecycleListeners(string $report, \Closure $call): bool
    {
        $finished = \true;
        foreach ($this->lifecycleListeners as $listener) {
            try {
                $call($listener);
            } catch (\Throwable $failure) {
                $this->failed($report, $listener, $failure, null);
                $finished = \false;
            }
        }
        return $finished;
    }
    /**
     * Logs a module that did not finish a report, without the failure's message.
     *
     * The message of a failure could carry data of a person or a secret; the log names only its class
     * (ANF-KERN-631).
     *
     * @param string          $report   The report.
     * @param object          $listener The module.
     * @param \Throwable      $failure  The failure.
     * @param AccountRef|null $account  The account of the report, if any.
     */
    private function failed(string $report, object $listener, \Throwable $failure, ?AccountRef $account): void
    {
        $this->logger->error('tuurio-id.host-event.failed', ['report' => $report, 'module' => $listener::class, 'failure' => $failure::class, 'account' => $account === null ? null : $account->pool . '|' . $account->id]);
    }
    /**
     * Keeps each text once, in the order of first appearance.
     *
     * @param list<UserMessage> $messages The texts.
     *
     * @return list<UserMessage> The texts without repetitions.
     */
    private static function once(array $messages): array
    {
        $unique = [];
        foreach ($messages as $message) {
            if (!in_array($message, $unique, \true)) {
                $unique[] = $message;
            }
        }
        return $unique;
    }
}

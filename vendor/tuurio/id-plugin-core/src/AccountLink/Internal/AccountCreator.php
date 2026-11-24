<?php

/**
 * Creates a new website account and links it, together or not at all.
 *
 * Use cases UC-10 step 5a, F4, F6; UC-20 step 3 (b). Requirements ANF-KERN-105 (2) and ANF-KERN-116
 * (exactly the default role without backend access; account and link together or neither; a default
 * role that gives backend access means no account and a notification to the administrators; never a
 * second account with the same address), ANF-KERN-139 (3) (the role of the area), ANF-KERN-141 (3)
 * (never in a pool whose accounts always have backend access) and ANF-KERN-142 (2) (an account that
 * cannot be withdrawn is made unusable and the administrators are told), ANF-T3-104 (where the binding
 * offers one database transaction, the account is created in the same transaction as its link).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\AccountSettings;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\AccountLink\Api\WaitingReason;
use TuurioId\Core\Binding\Api\AccountCreation;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\NewAccount;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\TransactionScope;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Runs the creation, the link and, on failure, the rollback, the withdrawal or the disabling.
 *
 * With the binding's {@see TransactionScope} the creation and the link run in one transaction of the
 * host, and a failure or a refusal of the link rolls back both; entries the log wrote inside roll back
 * with them, so the outcome is logged after the transaction. Without it the creation is undone by the
 * core: withdrawn, or disabled if that fails (ANF-KERN-142 (2)).
 *
 * The display name of a new account is the name Tuurio named through UserInfo for the sign-in, or
 * {@see self::DISPLAY_NAME} without one (ANF-KERN-143, UC-10 step 5a); an account created from the
 * waiting room by an administrator has no such name and gets the default. The binding may change it in
 * the host's way.
 */
final class AccountCreator
{
    /**
     * The display name of a new account.
     */
    public const DISPLAY_NAME = 'New member';
    /**
     * Not created, because an account of the pool holds the address now (UC-10 F6: UC-11 applies).
     */
    public const ADDRESS_TAKEN = 'address_taken';
    /**
     * Created and linked.
     */
    public const CREATED = 'created';
    /**
     * Creates the service.
     *
     * @param AccountProvisioning $provisioning The binding's account creation.
     * @param AccountPools        $pools        The account pools.
     * @param SiteAreas           $areas        The areas.
     * @param AccountSettings     $settings     The account settings.
     * @param LinkWriter          $writer       The one place that stores links.
     * @param AdministratorMail   $administrators E-mails to the administrators.
     * @param SiteContext         $site         The website.
     * @param AuditTrail          $audit        The log of events.
     * @param TransactionScope|null $transactions The binding's database transaction, where it offers
     *                                            one; null to undo a failed creation by the core.
     */
    public function __construct(private readonly AccountProvisioning $provisioning, private readonly AccountPools $pools, private readonly SiteAreas $areas, private readonly AccountSettings $settings, private readonly \TuurioId\Core\AccountLink\Internal\LinkWriter $writer, private readonly AdministratorMail $administrators, private readonly SiteContext $site, private readonly \TuurioId\Core\AccountLink\Internal\AuditTrail $audit, private readonly ?TransactionScope $transactions = null)
    {
    }
    /**
     * Creates and links an account.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string          $email         The address Tuurio reported as verified.
     * @param string          $pool          The account pool.
     * @param string          $area          The area.
     * @param AccountRef|null $actor         The deciding administrator, or null for the person.
     * @param string          $way           The way, {@see LinkWriter::WAY_NEW_ACCOUNT} or
     *                                       {@see LinkWriter::WAY_WAITING_ROOM}.
     * @param string|null     $name          The person's name from Tuurio, checked, or null for the
     *                                       default name.
     * @param string|null     $entry         The entry point the sign-in began at, or null; its role
     *                                       setting comes first (ANF-KERN-144, ANF-KERN-116).
     *
     * @return AccountRef|WaitingReason|string The linked new account; a reason to wait; or
     *                                         {@see self::ADDRESS_TAKEN}, or a failure for the log.
     */
    public function create(TuurioAccountId $tuurioAccount, string $email, string $pool, string $area, ?AccountRef $actor, string $way, ?string $name = null, ?string $entry = null): AccountRef|WaitingReason|string
    {
        if ($this->poolAlwaysBackend($pool)) {
            return WaitingReason::PoolAlwaysBackend;
        }
        $role = $this->settings->defaultRole($area, $pool, $entry);
        $roleInfo = null;
        foreach ($role === null ? [] : $this->pools->roles($pool) as $known) {
            if ($known->role === $role) {
                $roleInfo = $known;
            }
        }
        if ($role === null || $roleInfo === null) {
            return WaitingReason::NoDefaultRole;
        }
        if ($roleInfo->backendAccess) {
            return $this->roleGivesBackendAccess($area, $actor, $tuurioAccount);
        }
        $request = new NewAccount($pool, $email, $name ?? self::DISPLAY_NAME, $role, count($this->areas->areas()) > 1 ? $area : null);
        if ($this->transactions !== null) {
            return $this->createInTransaction($this->transactions, $request, $tuurioAccount, $area, $actor, $way);
        }
        try {
            $creation = $this->provisioning->createAccount($request);
        } catch (\Throwable $failure) {
            $this->audit->record('tuurio-id.account.create-failed', $actor, null, $tuurioAccount, ['failure' => $failure::class]);
            return 'host could not create the account';
        }
        if ($creation->outcome !== AccountCreation::CREATED || $creation->account === null) {
            return $this->notCreated($creation, $area, $actor, $tuurioAccount);
        }
        $account = $creation->account;
        $this->audit->record('tuurio-id.account.created', $actor, $account, $tuurioAccount, ['role' => $role]);
        try {
            $refusal = $this->writer->link($account, $tuurioAccount, $way, $actor, \false);
        } catch (\Throwable $failure) {
            $refusal = 'link failed: ' . $failure::class;
        }
        if ($refusal === null) {
            return $account;
        }
        $this->undo($account, $actor, $tuurioAccount);
        return $refusal;
    }
    /**
     * Creates and links an account in one transaction of the host; a failure rolls back both.
     *
     * A refusal of the link throws inside the transaction, so the host rolls back the account too; the
     * core neither withdraws nor disables anything. What the host's check after the creation finds
     * ("exactly one account with this address", ANF-T3-104) comes back as
     * {@see AccountCreation::ADDRESS_TAKEN} and leads to UC-11 as without a transaction.
     *
     * Nothing that leaves the system happens inside the transaction: the link's log entries and its
     * notification wait in {@see AfterTransaction} and follow the commit, after the entry of the creation
     * (ANF-KERN-111). A refused link releases its log entries after the rollback; a failure, a failed
     * commit included, drops them, so the person gets no notification of a link that does not exist and
     * exactly one when a later attempt succeeds.
     *
     * @param TransactionScope $transactions  The binding's database transaction.
     * @param NewAccount       $request       What to create.
     * @param TuurioAccountId  $tuurioAccount The Tuurio account.
     * @param string           $area          The area.
     * @param AccountRef|null  $actor         The deciding administrator, or null for the person.
     * @param string           $way           The way of the link.
     *
     * @return AccountRef|WaitingReason|string The linked new account; a reason to wait; or
     *                                         {@see self::ADDRESS_TAKEN}, or a failure for the log.
     */
    private function createInTransaction(TransactionScope $transactions, NewAccount $request, TuurioAccountId $tuurioAccount, string $area, ?AccountRef $actor, string $way): AccountRef|WaitingReason|string
    {
        $after = new \TuurioId\Core\AccountLink\Internal\AfterTransaction();
        try {
            $result = $transactions->run(function () use ($request, $tuurioAccount, $actor, $way, $after): AccountCreation|AccountRef {
                $creation = $this->provisioning->createAccount($request);
                if ($creation->outcome !== AccountCreation::CREATED || $creation->account === null) {
                    return $creation;
                }
                $refusal = $this->writer->link($creation->account, $tuurioAccount, $way, $actor, \false, $after);
                if ($refusal !== null) {
                    throw new \TuurioId\Core\AccountLink\Internal\CreationRefused($refusal);
                }
                return $creation->account;
            });
        } catch (\TuurioId\Core\AccountLink\Internal\CreationRefused $refused) {
            $after->release();
            $this->audit->record('tuurio-id.account.rolled-back', $actor, null, $tuurioAccount, ['reason' => $refused->getMessage()]);
            return $refused->getMessage();
        } catch (\Throwable $failure) {
            $this->audit->record('tuurio-id.account.rolled-back', $actor, null, $tuurioAccount, ['reason' => 'failure', 'failure' => $failure::class]);
            return 'host could not create and link the account';
        }
        if ($result instanceof AccountCreation) {
            return $this->notCreated($result, $area, $actor, $tuurioAccount);
        }
        $this->audit->record('tuurio-id.account.created', $actor, $result, $tuurioAccount, ['role' => $request->role]);
        $after->release();
        return $result;
    }
    /**
     * Answers a creation the host refused.
     *
     * @param AccountCreation $creation      The host's answer, not {@see AccountCreation::CREATED}.
     * @param string          $area          The area.
     * @param AccountRef|null $actor         The deciding administrator, or null.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return WaitingReason|string {@see self::ADDRESS_TAKEN}, or the reason to wait because the role
     *                              gives backend access.
     */
    private function notCreated(AccountCreation $creation, string $area, ?AccountRef $actor, TuurioAccountId $tuurioAccount): WaitingReason|string
    {
        if ($creation->outcome === AccountCreation::ADDRESS_TAKEN) {
            return self::ADDRESS_TAKEN;
        }
        return $this->roleGivesBackendAccess($area, $actor, $tuurioAccount);
    }
    /**
     * Withdraws a created account, or makes it unusable if that fails (ANF-KERN-142 (2)).
     *
     * @param AccountRef      $account       The account created in this operation.
     * @param AccountRef|null $actor         The deciding administrator, or null.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     */
    private function undo(AccountRef $account, ?AccountRef $actor, TuurioAccountId $tuurioAccount): void
    {
        try {
            $this->provisioning->withdrawAccount($account);
            $this->audit->record('tuurio-id.account.withdrawn', $actor, $account, $tuurioAccount);
            return;
        } catch (\Throwable) {
            // Withdrawing failed: the account is disabled instead of left usable.
        }
        try {
            $this->provisioning->disableAccount($account);
            $this->audit->record('tuurio-id.account.disabled', $actor, $account, $tuurioAccount, ['reason' => 'creation could not be undone']);
        } catch (\Throwable $failure) {
            $this->audit->record('tuurio-id.account.disable-failed', $actor, $account, $tuurioAccount, ['failure' => $failure::class]);
        }
        $this->administrators->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::AccountDisabledSubject, UserMessage::AccountDisabledBody, [$this->site->currentSite()->homeUrl]);
    }
    /**
     * Refuses the creation because the role gives backend access, and tells the administrators.
     *
     * @param string          $area          The area.
     * @param AccountRef|null $actor         The deciding administrator, or null.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return WaitingReason {@see WaitingReason::DefaultRoleBackend}.
     */
    private function roleGivesBackendAccess(string $area, ?AccountRef $actor, TuurioAccountId $tuurioAccount): WaitingReason
    {
        $this->audit->record('tuurio-id.account.create-refused', $actor, null, $tuurioAccount, ['reason' => 'default role gives backend access']);
        $this->administrators->send(AdministratorMail::LINKED_ADMINISTRATORS, $area, null, UserMessage::DefaultRoleBackendSubject, UserMessage::DefaultRoleBackendBody, [$this->site->currentSite()->homeUrl]);
        return WaitingReason::DefaultRoleBackend;
    }
    /**
     * Tells whether every account of a pool has backend access.
     *
     * @param string $pool The pool.
     *
     * @return bool True if the binding says so.
     */
    private function poolAlwaysBackend(string $pool): bool
    {
        foreach ($this->pools->pools() as $info) {
            if ($info->pool === $pool) {
                return $info->alwaysBackendAccess;
            }
        }
        return \false;
    }
}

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
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\NewAccount;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\TransactionScope;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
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
     * The sign-in behind the automatic creation ended at Tuurio.
     */
    public const SIGNED_OUT = 'signed_out';
    /**
     * The sign-in is too old for automatic creation.
     */
    public const EXPIRED = 'expired';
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
     * @param LogoutMarks         $marks        The logout checks for automatic creation.
     * @param Clock               $clock        The clock for the sign-in deadline.
     * @param TransactionScope|null $transactions The binding's database transaction, where it offers
     *                                            one; null to undo a failed creation by the core.
     * @param AccountProfile|null   $profiles     The names of the accounts, for the e-mail about an
     *                                            account made unusable; null names it by its identifier.
     */
    public function __construct(private readonly AccountProvisioning $provisioning, private readonly AccountPools $pools, private readonly SiteAreas $areas, private readonly AccountSettings $settings, private readonly \TuurioId\Core\AccountLink\Internal\LinkWriter $writer, private readonly AdministratorMail $administrators, private readonly SiteContext $site, private readonly \TuurioId\Core\AccountLink\Internal\AuditTrail $audit, private readonly LogoutMarks $marks, private readonly Clock $clock, private readonly ?TransactionScope $transactions = null, private readonly ?AccountProfile $profiles = null)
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
     * @param IdentityClaims|null $identity  The automatic sign-in, or null for a waiting-room decision.
     *
     * @return AccountRef|WaitingReason|string The linked new account; a reason to wait; or
     *                                         {@see self::ADDRESS_TAKEN}, or a failure for the log.
     */
    public function create(TuurioAccountId $tuurioAccount, string $email, string $pool, string $area, ?AccountRef $actor, string $way, ?string $name = null, ?string $entry = null, ?IdentityClaims $identity = null): AccountRef|WaitingReason|string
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
        $case = self::defaultRoleCase($area, $pool, $this->settings->defaultRoleSetting($area, $pool, $entry));
        if ($roleInfo->backendAccess) {
            return $this->roleGivesBackendAccess($case, $area, $actor, $tuurioAccount, $role, $pool);
        }
        // The default role of this setting gives no backend access (any more): its case ends.
        $this->administrators->endCase($case);
        $request = new NewAccount($pool, $email, $name ?? self::DISPLAY_NAME, $role, AdministratorMail::severalAreas($this->areas) ? $area : null);
        $check = $identity === null ? null : fn(): ?string => $this->refusal($identity);
        $reason = $check === null ? null : $check();
        if ($reason !== null) {
            return $reason;
        }
        if ($this->transactions !== null) {
            return $this->createInTransaction($this->transactions, $request, $tuurioAccount, $area, $actor, $way, $case, $check);
        }
        try {
            $creation = $this->provisioning->createAccount($request);
        } catch (\Throwable $failure) {
            $this->audit->record('tuurio-id.account.create-failed', $actor, null, $tuurioAccount, ['failure' => $failure::class]);
            return 'host could not create the account';
        }
        if ($creation->outcome !== AccountCreation::CREATED || $creation->account === null) {
            return $this->notCreated($creation, $case, $area, $actor, $tuurioAccount);
        }
        $account = $creation->account;
        $this->audit->record('tuurio-id.account.created', $actor, $account, $tuurioAccount, ['role' => $role]);
        try {
            $refusal = ($check === null ? null : $check()) ?? $this->writer->link($account, $tuurioAccount, $way, $actor, \false, null, $check);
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
     * Rechecks the automatic sign-in around the host's creation and link callbacks.
     *
     * @param IdentityClaims $identity The identity of this sign-in.
     *
     * @return string|null Why creation must stop, or null to proceed.
     *
     * @phpstan-impure
     */
    private function refusal(IdentityClaims $identity): ?string
    {
        if ($this->marks->covers($identity->tuurioAccount, $identity->sessionId, $identity->issuedAt)) {
            return self::SIGNED_OUT;
        }
        return $this->marks->tooOldToBegin($identity->issuedAt, $this->clock->now()) ? self::EXPIRED : null;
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
     * @param (\Closure(): ?string)|null $check The automatic sign-in check, if applicable.
     *
     * @return AccountRef|WaitingReason|string The linked new account; a reason to wait; or
     *                                         {@see self::ADDRESS_TAKEN}, or a failure for the log.
     */
    private function createInTransaction(TransactionScope $transactions, NewAccount $request, TuurioAccountId $tuurioAccount, string $area, ?AccountRef $actor, string $way, string $case, ?\Closure $check): AccountRef|WaitingReason|string
    {
        $after = new \TuurioId\Core\AccountLink\Internal\AfterTransaction();
        try {
            $result = $transactions->run(function () use ($request, $tuurioAccount, $actor, $way, $after, $check): AccountCreation|AccountRef {
                $creation = $this->provisioning->createAccount($request);
                if ($creation->outcome !== AccountCreation::CREATED || $creation->account === null) {
                    return $creation;
                }
                $refusal = ($check === null ? null : $check()) ?? $this->writer->link($creation->account, $tuurioAccount, $way, $actor, \false, $after, $check);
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
            return $this->notCreated($result, $case, $area, $actor, $tuurioAccount);
        }
        $this->audit->record('tuurio-id.account.created', $actor, $result, $tuurioAccount, ['role' => $request->role]);
        $after->release();
        return $result;
    }
    /**
     * Answers a creation the host refused.
     *
     * @param AccountCreation $creation      The host's answer, not {@see AccountCreation::CREATED}.
     * @param string          $case          The case of the e-mail, {@see self::defaultRoleCase()}.
     * @param string          $area          The area.
     * @param AccountRef|null $actor         The deciding administrator, or null.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return WaitingReason|string {@see self::ADDRESS_TAKEN}, or the reason to wait because the role
     *                              gives backend access.
     */
    private function notCreated(AccountCreation $creation, string $case, string $area, ?AccountRef $actor, TuurioAccountId $tuurioAccount): WaitingReason|string
    {
        if ($creation->outcome === AccountCreation::ADDRESS_TAKEN) {
            return self::ADDRESS_TAKEN;
        }
        return $this->roleGivesBackendAccess($case, $area, $actor, $tuurioAccount);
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
        // The e-mail names the account and leads to it in the user administration (ANF-KERN-142 (2)).
        $home = $this->site->currentSite()->homeUrl;
        $name = $this->profiles?->profile($account)?->label($account->id) ?? $account->id;
        $this->administrators->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::AccountDisabledSubject, UserMessage::AccountDisabledBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Link, $this->administrators->accountAddress($account) ?: $home));
    }
    /**
     * Refuses the creation because the role gives backend access, and tells the administrators.
     *
     * One e-mail goes out per case, the default role of the area, not one per refused attempt
     * (ANF-KERN-116); the case ends when an account is created or admitted with a role without
     * backend access.
     *
     * @param string          $area          The area.
     * @param AccountRef|null $actor         The deciding administrator, or null.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string          $role          The default role, or '' if the host refused without naming it.
     * @param string          $pool          The account pool of the role, or '' if it is not named.
     *
     * @return WaitingReason {@see WaitingReason::DefaultRoleBackend}.
     */
    private function roleGivesBackendAccess(string $case, string $area, ?AccountRef $actor, TuurioAccountId $tuurioAccount, string $role = '', string $pool = ''): WaitingReason
    {
        $this->audit->record('tuurio-id.account.create-refused', $actor, null, $tuurioAccount, ['reason' => 'default role gives backend access']);
        $this->mailDefaultRole($case, $area, $pool, $role, $this->site->currentSite()->homeUrl);
        return WaitingReason::DefaultRoleBackend;
    }
    /**
     * Tells the linked administrators that the default role of an area gives backend access: once per
     * case, the role of one setting, not once per refused attempt (ANF-KERN-116).
     *
     * The one definition of this e-mail, for a refused new account and for a refused admission to an
     * area. It names the role by the name the system shows and leads to the settings of signing in on
     * the website, where the default role is chosen.
     *
     * @param string $case The case, {@see self::defaultRoleCase()}.
     * @param string $area The area.
     * @param string $pool The account pool of the role; '' if it is not known.
     * @param string $role The default role; '' if the host refused without naming it.
     * @param string $home The address of the website.
     */
    public function mailDefaultRole(string $case, string $area, string $pool, string $role, string $home): void
    {
        $shown = $role;
        foreach ($role === '' || $pool === '' ? [] : $this->pools->roles($pool) as $known) {
            if ($known->role === $role && $known->name !== '') {
                $shown = $known->name;
            }
        }
        $sentence = $shown === '' ? MessageValues::sentence(UserMessage::DefaultRoleUnnamed) : MessageValues::sentence(UserMessage::DefaultRoleNamed, [$shown]);
        $this->administrators->sendOnce($case, $role, AdministratorMail::LINKED_ADMINISTRATORS, $area, null, UserMessage::DefaultRoleBackendSubject, UserMessage::DefaultRoleBackendBody, MailValues::website($home)->with(MessagePlaceholder::Sentence, $sentence)->with(MessagePlaceholder::Link, $this->administrators->pageAddress(AdminPage::SettingsSignIn) ?: $home));
    }
    /**
     * Names the case "the default role of a setting gives backend access" for the e-mail once per case.
     *
     * The case is the setting that gave the role: the same area and pool, and the entry point's own
     * setting or that of the area. A safe role of another setting does not end it (ANF-KERN-116,
     * ANF-KERN-144).
     *
     * @param string $area    The area.
     * @param string $pool    The account pool.
     * @param string $setting The setting, {@see AccountSettings::defaultRoleSetting()}.
     *
     * @return string The name of the case.
     */
    public static function defaultRoleCase(string $area, string $pool, string $setting): string
    {
        return 'default-role-backend|' . $area . '|' . $pool . '|' . $setting;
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

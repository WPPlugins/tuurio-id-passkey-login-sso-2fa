<?php

/**
 * Lookup of account links.
 *
 * Use case UC-12, step 6, and UC-08, preconditions and step 8. Requirements ANF-KERN-101 (links only
 * through `iss` + `sub`, never through the e-mail address), ANF-KERN-103 and ANF-KERN-105 (links arise
 * only on the five ways; this class only reads),
 * ANF-KERN-117 (the initial setup lasts while no account is linked; later, whether a usable linked
 * account with backend access remains) and ANF-KERN-118; one definition of a usable
 * linked account with backend access.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Answers which website account a Tuurio account is linked to, and the reverse.
 *
 * Every lookup goes to the system binding's link store and account directory each time, so a link
 * removed or a right withdrawn a moment ago is not used. A Tuurio account without
 * a link is answered with null; what follows from that is the caller's decision.
 *
 * Two notions that several rules rely on are defined here once. A usable linked
 * account with backend access is linked in both directions, still exists, is not locked and has
 * backend access, all read fresh. The initial setup lasts while no account of any pool is linked:
 * during it every other sign-in through Tuurio is refused (ANF-KERN-117 (1),
 * {@see SignInAccounts::forUnlinked()}), so the first link is always the one an administrator makes
 * for the own account (UC-08).
 */
final class AccountLinks
{
    /**
     * Name, in the log, of the way of linking in which an administrator links the own account
     * (ANF-KERN-103, ANF-KERN-119).
     */
    public const WAY_OWN_ADMIN_ACCOUNT = 'own_admin_account';
    /**
     * Creates the lookup.
     *
     * @param LinkStore        $store    The binding's link store.
     * @param AccountDirectory $accounts The website's accounts.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountDirectory $accounts)
    {
    }
    /**
     * Finds the website account linked to a Tuurio account.
     *
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     * @param string          $pool          The account pool fixed when the flow began (ANF-KERN-141).
     *
     * @return AccountRef|null The linked account, or null if there is none.
     */
    public function accountFor(TuurioAccountId $tuurioAccount, string $pool): ?AccountRef
    {
        $account = $this->store->findByTuurioAccount($tuurioAccount, $pool);
        return $account !== null && $account->pool === $pool ? $account : null;
    }
    /**
     * Tells when an account was linked and when it last signed in through Tuurio.
     *
     * Use case UC-08 step 6 (ANF-KERN-426 (d)): the list of the administrators who are linked shows
     * both, and an administrator who did not sign in for long is marked.
     *
     * @param AccountRef $account The website account.
     *
     * @return array{linkedAt: int|null, lastSignIn: int|null}|null The time the link was stored, where
     *         the binding keeps it, and the time of the last sign-in the core noted with the link; null
     *         if the account is not linked.
     *
     * @phpstan-impure
     */
    public function linkTimes(AccountRef $account): ?array
    {
        $link = $this->store->findLink($account);
        return $link === null ? null : ['linkedAt' => $link->linkedAt, 'lastSignIn' => LinkDetails::decode($link->details)->lastSignIn];
    }
    /**
     * Finds the Tuurio account linked to a website account.
     *
     * @param AccountRef $account The website account.
     *
     * @return TuurioAccountId|null The linked Tuurio account, or null if the account is not linked.
     */
    public function tuurioAccountFor(AccountRef $account): ?TuurioAccountId
    {
        return $this->store->findByAccount($account);
    }
    /**
     * Tells whether a website account is still linked to exactly this Tuurio account.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return bool True if the link exists in both directions.
     */
    public function isLinked(AccountRef $account, TuurioAccountId $tuurioAccount): bool
    {
        $linkedAccount = $this->accountFor($tuurioAccount, $account->pool);
        $linkedTuurio = $this->store->findByAccount($account);
        return $linkedAccount !== null && $linkedAccount->equals($account) && $linkedTuurio !== null && $linkedTuurio->equals($tuurioAccount);
    }
    /**
     * Tells whether an account is a usable linked account with backend access.
     *
     * @param AccountRef $account The website account.
     *
     * @return bool True if it is linked in both directions, exists, is not locked and has backend
     *              access, each read now.
     */
    public function isUsableLinkedBackendAccount(AccountRef $account): bool
    {
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount === null || !$this->isLinked($account, $tuurioAccount)) {
            return \false;
        }
        $status = $this->accounts->status($account);
        return $status->isUsable() && $status->backendAccess;
    }
    /**
     * Lists the usable linked accounts with backend access.
     *
     * @return list<AccountRef> Every account with backend access that is a usable linked account now
     *                          (ANF-KERN-117, ANF-KERN-118, ANF-KERN-621 D5).
     */
    public function usableLinkedBackendAccounts(): array
    {
        $found = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            if ($this->isUsableLinkedBackendAccount($account)) {
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Lists the usable linked accounts that administer the whole installation.
     *
     * The one definition of "a linked administrator of the installation" (ANF-KERN-426 (d)): point (d)
     * of the checklist, the list of the linked accounts and the four-eyes approval read it here.
     *
     * @return list<AccountRef> The accounts, in the order of the host's list; an administrator of one
     *                          area is not among them (ANF-KERN-140).
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function usableLinkedInstallationAdministrators(): array
    {
        $found = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            if ($this->accounts->status($account)->administersInstallation() && $this->isUsableLinkedBackendAccount($account)) {
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Tells which account would be the only linked administrator of the installation once an account
     * no longer counts: the one definition behind the warning and the e-mails of ANF-KERN-123.
     *
     * @param AccountRef $without The account about to lose its link, its rights or its existence.
     *
     * @return AccountRef|null The one account that stays; null if `$without` is no usable linked
     *                         administrator of the installation now, or none or more than one stay.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function soleAdministratorWithout(AccountRef $without): ?AccountRef
    {
        return $this->soleAdministratorWithoutAll([$without]);
    }
    /**
     * Tells which account would be the only linked administrator of the installation once several
     * accounts no longer count at the same time, for example when the host deletes them in one step
     * (ANF-KERN-123): the same definition as {@see self::soleAdministratorWithout()}, for a set.
     *
     * @param list<AccountRef> $without The accounts about to lose their link, their rights or their
     *                                  existence.
     *
     * @return AccountRef|null The one account that stays; null if none of `$without` is a usable linked
     *                         administrator of the installation now, or none or more than one stay.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function soleAdministratorWithoutAll(array $without): ?AccountRef
    {
        $others = [];
        $counts = \false;
        foreach ($this->usableLinkedInstallationAdministrators() as $account) {
            $leaving = \false;
            foreach ($without as $gone) {
                $leaving = $leaving || $account->equals($gone);
            }
            if ($leaving) {
                $counts = \true;
            } else {
                $others[] = $account;
            }
        }
        return $counts && count($others) === 1 ? $others[0] : null;
    }
    /**
     * Tells whether an operation of the installation asked for by one linked administrator can be
     * approved by another one: the one definition of "another account can approve" (ANF-KERN-425).
     *
     * Two accounts linked to the same Tuurio account are one person for the approval (ANF-KERN-424), so
     * the Tuurio accounts are counted, not the website accounts. The four-eyes approval switches itself
     * off by this answer, and the settings page suggests switching it on by the same one
     * (ANF-KERN-607).
     *
     * @return bool True if the usable linked administrators of the installation have at least two
     *              different Tuurio accounts.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function anotherAdministratorCanApprove(): bool
    {
        $persons = [];
        foreach ($this->usableLinkedInstallationAdministrators() as $account) {
            $tuurioAccount = $this->store->findByAccount($account);
            if ($tuurioAccount !== null) {
                $persons[$tuurioAccount->issuer->value . '|' . $tuurioAccount->subject] = \true;
            }
        }
        return count($persons) >= 2;
    }
    /**
     * Tells whether the website is still in its initial setup.
     *
     * @return bool True while no account of any pool is linked (ANF-KERN-117; UC-08 precondition).
     */
    public function isInitialSetup(): bool
    {
        return !$this->store->hasLinks();
    }
}

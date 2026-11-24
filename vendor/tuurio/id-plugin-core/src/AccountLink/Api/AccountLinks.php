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
     * Tells whether the website is still in its initial setup.
     *
     * @return bool True while no account of any pool is linked (ANF-KERN-117; UC-08 precondition).
     */
    public function isInitialSetup(): bool
    {
        return !$this->store->hasLinks();
    }
}

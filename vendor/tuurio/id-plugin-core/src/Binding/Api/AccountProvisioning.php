<?php

/**
 * Creating, withdrawing and disabling website accounts on behalf of the core.
 *
 * Use cases UC-10 (step 5a, F4, F6), UC-20 (step 3 (b)) and UC-11. Requirements ANF-KERN-116 (an account
 * with the default role is created together with its link or not at all, and never twice for one
 * address), ANF-KERN-105 (never with backend access), ANF-KERN-139 (admission with the area's role),
 * ANF-KERN-141 (only in the pool of the sign-in) and ANF-KERN-142 (an account created in an operation
 * that cannot be undone safely is made unusable instead of deleted), and the service "create an account
 * with a chosen role" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding on top of the host's user management.
 *
 * The core creates an account, then links it ({@see LinkStore::createLink()}); if the link fails, it
 * withdraws the account; if that fails too, it disables it. So account and link exist together or the
 * new account is gone or unusable (ANF-KERN-116, ANF-KERN-142). The contract test
 * `AccountProvisioningContract` holds these guarantees; every binding runs it against its own host.
 */
interface AccountProvisioning
{
    /**
     * Creates an account with exactly the requested role, in one indivisible step.
     *
     * The binding creates nothing if an account of the same pool holds the address, compared the way
     * {@see AccountDirectory::findByEmail()} compares; of two concurrent calls with the same address
     * and pool at most one creates (ANF-KERN-116 (3)). It creates nothing either if the role gives
     * backend access at that moment, read fresh from the host. The account gets
     * no other role, no password that anyone knows, and the stored address and name of the request.
     *
     * @param NewAccount $account What to create.
     *
     * @return AccountCreation The created account, or why nothing was created.
     *
     * @throws \RuntimeException If the host fails; then no account exists.
     */
    public function createAccount(\TuurioId\Core\Binding\Api\NewAccount $account): \TuurioId\Core\Binding\Api\AccountCreation;
    /**
     * Deletes an account the core created in the same operation, to undo the creation.
     *
     * The binding deletes it with everything the host created with it. It is used only for an account
     * {@see self::createAccount()} returned in the same operation.
     *
     * @param AccountRef $account The account to delete.
     *
     * @return bool True if it was deleted; false if it no longer exists.
     *
     * @throws \RuntimeException If the host cannot delete it; then the core disables it.
     */
    public function withdrawAccount(AccountRef $account): bool;
    /**
     * Makes an account unusable without deleting it.
     *
     * The account keeps no role and no backend access, the website's own sign-in paths refuse it, and
     * it stays so after the plugin is switched off (ANF-KERN-142 (2)). {@see AccountDirectory::status()}
     * reports it as locked and without backend access from then on, so the core signs it in nowhere.
     * Disabling an account that no longer exists is not an error.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the host cannot disable it.
     */
    public function disableAccount(AccountRef $account): void;
}

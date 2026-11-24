<?php

/**
 * The outcome of creating a website account through the system binding.
 *
 * Use cases UC-10 (step 5a, F4, F6) and UC-20 (step 3 (b)). Requirements ANF-KERN-116 (no second account
 * with the same address; no account when the default role meanwhile gives backend access) and
 * ANF-KERN-105 (never create an account with backend access).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Says whether the account was created, and which one, or why not.
 *
 * Only {@see self::created()} carries an account; the two refusals leave the website unchanged.
 */
final class AccountCreation
{
    /**
     * Account created with exactly the requested role.
     */
    public const CREATED = 'created';
    /**
     * Not created, because an account of the same pool holds the address (ANF-KERN-116, UC-11).
     */
    public const ADDRESS_TAKEN = 'address_taken';
    /**
     * Not created, because the requested role gives backend access at the moment of creation
     * (ANF-KERN-105, ANF-KERN-116).
     */
    public const ROLE_GIVES_BACKEND_ACCESS = 'role_gives_backend_access';
    /**
     * Creates the outcome; use the named constructors.
     *
     * @param string          $outcome One of the constants of this class.
     * @param AccountRef|null $account The created account, only for {@see self::CREATED}.
     */
    private function __construct(public readonly string $outcome, public readonly ?AccountRef $account)
    {
    }
    /**
     * Returns the outcome of a created account.
     *
     * @param AccountRef $account The new account.
     *
     * @return self The outcome {@see self::CREATED}.
     */
    public static function created(AccountRef $account): self
    {
        return new self(self::CREATED, $account);
    }
    /**
     * Returns the outcome of an address already held by an account of the pool.
     *
     * @return self The outcome {@see self::ADDRESS_TAKEN}, without account.
     */
    public static function addressTaken(): self
    {
        return new self(self::ADDRESS_TAKEN, null);
    }
    /**
     * Returns the outcome of a role that gives backend access.
     *
     * @return self The outcome {@see self::ROLE_GIVES_BACKEND_ACCESS}, without account.
     */
    public static function roleGivesBackendAccess(): self
    {
        return new self(self::ROLE_GIVES_BACKEND_ACCESS, null);
    }
}

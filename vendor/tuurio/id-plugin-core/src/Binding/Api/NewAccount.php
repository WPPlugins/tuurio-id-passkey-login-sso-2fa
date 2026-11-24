<?php

/**
 * What the core asks the system binding to create when it creates a website account.
 *
 * Use cases UC-10 (step 5a) and UC-20 (step 3 (b)). Requirements ANF-KERN-116 (new accounts get exactly
 * the default role, which gives no backend access), ANF-KERN-139 (admission to an area with the area's
 * default role) and ANF-KERN-141 (an account is created only in the pool of the sign-in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Names pool, address, name, role and area of an account to create.
 *
 * The values are checked only for their form; whether the role gives backend access is checked by the
 * binding at the moment of creation ({@see AccountProvisioning::createAccount()}).
 */
final class NewAccount
{
    /**
     * Creates the request after checking its form.
     *
     * @param string      $pool        The account pool of the sign-in (ANF-KERN-141).
     * @param string      $email       The e-mail address Tuurio reported as verified; at most 254
     *                                 characters with one `@`.
     * @param string      $displayName The name the account shows; valid UTF-8, 1 to 200 characters.
     * @param string      $role        The host's identifier of the role ({@see AccountPools::roles()}).
     * @param string|null $area        The area the account is created for, or null for an installation
     *                                 with one area (ANF-KERN-138, ANF-KERN-139).
     *
     * @throws InvalidInput If a value is empty, too long, not valid UTF-8, or the address has no single
     *                      `@`.
     */
    public function __construct(public readonly string $pool, public readonly string $email, public readonly string $displayName, public readonly string $role, public readonly ?string $area = null)
    {
        if ($pool === '' || $role === '' || $area === '') {
            throw new InvalidInput('Pool, role and area of a new account must not be empty');
        }
        if (strlen($email) > 254 || substr_count($email, '@') !== 1 || str_starts_with($email, '@') || str_ends_with($email, '@')) {
            throw new InvalidInput('The address of a new account is not an e-mail address');
        }
        if (preg_match('/^.{1,200}$/Dsu', $displayName) !== 1) {
            throw new InvalidInput('The name of a new account must be valid UTF-8 with 1 to 200 characters');
        }
    }
}

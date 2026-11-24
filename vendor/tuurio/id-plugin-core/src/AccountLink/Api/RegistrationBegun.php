<?php

/**
 * A sign-in with Tuurio kept for the registration form of another extension.
 *
 * Use case UC-10 steps 3 and 4. Requirements ANF-KERN-144 and ANF-WP-511: the binding shows the form with
 * this address fixed and refuses another one on the server.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

/**
 * What the binding needs to show and check the form: the address and where the sign-in began.
 */
final class RegistrationBegun
{
    /**
     * Creates the value.
     *
     * @param string $email The address Tuurio confirmed; the form takes no other.
     * @param string $entry The entry point the sign-in began at.
     * @param string $pool  The pool the new account belongs to.
     * @param string $area  The area of the sign-in.
     */
    public function __construct(public readonly string $email, public readonly string $entry, public readonly string $pool, public readonly string $area)
    {
    }
    /**
     * Tells whether an address is the one Tuurio confirmed, without regard to case.
     *
     * @param string $email The address the form carries.
     *
     * @return bool True if it is the same address.
     */
    public function isAddress(string $email): bool
    {
        return strtolower(trim($email)) === strtolower(trim($this->email));
    }
}

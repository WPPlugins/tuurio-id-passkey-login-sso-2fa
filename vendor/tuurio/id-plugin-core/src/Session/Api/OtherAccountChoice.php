<?php

/**
 * What the sign-in page shows when Tuurio signed in another account than the address entered.
 *
 * Use case UC-12 (steps 0 to 3). Requirement ANF-KERN-315 (after a sign-in with `login_hint` the core
 * compares the address of the Tuurio account with the one entered; if they differ there is no session,
 * no account and no link, but a page with two ways, each a new sign-in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

/**
 * Holds the two addresses of the choice; the binding shows them escaped and offers the two ways.
 *
 * The way "continue" goes to {@see SignIn::resolveOtherAccount()} with `false`, the way "another
 * account" with `true`; both start a new sign-in, the first without `login_hint`, the second with the
 * address entered and `prompt=login`.
 */
final class OtherAccountChoice
{
    /**
     * Creates the choice.
     *
     * @param string $enteredEmail The address entered in step 1, as entered.
     * @param string $tuurioEmail  The address of the Tuurio account that signed in, or an empty
     *                             string if Tuurio named none.
     */
    public function __construct(public readonly string $enteredEmail, public readonly string $tuurioEmail)
    {
    }
}

<?php

/**
 * Outcome of the check after a renewed Tuurio sign-in.
 *
 * Use case UC-08, steps 2 and 3, error F3. Requirement ANF-KERN-421 (`auth_time` younger than the
 * deadline; the Tuurio account is the one linked to the acting account, or, for an account without a
 * link, linked to no other account).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Says whether the operation may continue, and if not, why.
 */
enum ReauthenticationResult : string
{
    /**
     * The sign-in is fresh and the Tuurio account fits; the operation continues.
     */
    case Accepted = 'accepted';
    /**
     * The Tuurio sign-in is older than {@see Reauthentication::MAX_AGE_SECONDS}.
     */
    case NotFresh = 'not_fresh';
    /**
     * The acting account is linked, and another Tuurio account signed in (ANF-KERN-421 (2)).
     */
    case OtherPerson = 'other_person';
    /**
     * The acting account has no link, and the Tuurio account that signed in is linked to another
     * account of the same pool (ANF-KERN-421 (4); UC-08 F3).
     */
    case TuurioAccountTaken = 'tuurio_account_taken';
}

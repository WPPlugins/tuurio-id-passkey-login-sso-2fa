<?php

/**
 * What a renewed Tuurio sign-in before an account decision proved.
 *
 * Use cases UC-11 F5, UC-20 step 3, UC-21 step 2, UC-22 step 2. Requirements ANF-KERN-108 (the same
 * Tuurio account in another browser), ANF-KERN-114 (2), ANF-KERN-121, ANF-KERN-126 (2) and ANF-KERN-421
 * (the time of the sign-in decides whether it is fresh).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Names the Tuurio account and the time of its sign-in, and the session it was bound to.
 */
final class RenewedProof
{
    /**
     * Creates the proof.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account that signed in.
     * @param int             $authTime      The time of the sign-in at Tuurio (`auth_time`).
     * @param string|null     $sessionId     The website session the sign-in continued, or null if it
     *                                       began without one.
     */
    public function __construct(public readonly TuurioAccountId $tuurioAccount, public readonly int $authTime, public readonly ?string $sessionId)
    {
    }
}

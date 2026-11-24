<?php

/**
 * The rules of the renewed Tuurio sign-in before a critical operation.
 *
 * Use case UC-08, steps 2 and 3. Requirements ANF-KERN-421 (renewed sign-in with `prompt=login` and
 * `max_age`; afterwards `auth_time` younger than the deadline and the right Tuurio account; an account
 * without a link signs in again always, also with a fresh `auth_time`, and may only link itself) and
 * ANF-KERN-427 (every Tuurio sign-in counts as the weakest possible one); "Fristen Block 4b"; one definition
 * of "freshly signed in".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Decides when a renewed sign-in is needed and whether one that returned is good enough.
 *
 * "Freshly signed in" means a Tuurio sign-in (`auth_time`) at most {@see self::MAX_AGE_SECONDS} ago;
 * every check that relies on it uses {@see self::isFresh()}. The core cannot tell how strongly the
 * person signed in at Tuurio (Tuurio reports neither `acr` nor `amr`), so it promises no more than
 * "signed in again" (ANF-KERN-427). The flow to Tuurio and the operation itself belong to the module
 * that runs the operation; this class holds only the rules, so every critical operation applies the
 * same ones.
 */
final class Reauthentication
{
    /**
     * Greatest age of the Tuurio sign-in for a critical operation: 5 minutes ("Fristen Block 4b").
     */
    public const MAX_AGE_SECONDS = 300;
    /**
     * Prevents instances; the class offers static rules only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether a Tuurio sign-in is fresh.
     *
     * @param int $authTime Unix time of the Tuurio sign-in (`auth_time`).
     * @param int $now      The current time.
     *
     * @return bool True if it happened at most {@see self::MAX_AGE_SECONDS} ago.
     */
    public static function isFresh(int $authTime, int $now): bool
    {
        return $now - $authTime <= self::MAX_AGE_SECONDS;
    }
    /**
     * Tells whether an acting account may begin a critical operation at all.
     *
     * @param CriticalOperation $operation   The operation.
     * @param bool              $actorLinked True if the acting website account is linked.
     *
     * @return bool False for an account without a link and any operation other than linking itself
     *              (ANF-KERN-421 (6)); true otherwise.
     */
    public static function mayBegin(\TuurioId\Core\Protection\Api\CriticalOperation $operation, bool $actorLinked): bool
    {
        return $actorLinked || $operation === \TuurioId\Core\Protection\Api\CriticalOperation::LinkOwnAccount;
    }
    /**
     * Tells whether the operation needs a renewed sign-in now.
     *
     * @param bool     $actorLinked  True if the acting website account is linked.
     * @param int|null $lastAuthTime Unix time of the last Tuurio sign-in of the acting session, or null
     *                               if the session did not begin through Tuurio.
     * @param int      $now          The current time.
     *
     * @return bool True for an account without a link, always (ANF-KERN-421 (4)); for a linked account
     *              if its last Tuurio sign-in is unknown or not fresh (ANF-KERN-421 (1)).
     */
    public static function isRequired(bool $actorLinked, ?int $lastAuthTime, int $now): bool
    {
        return !$actorLinked || $lastAuthTime === null || !self::isFresh($lastAuthTime, $now);
    }
    /**
     * Checks a renewed sign-in that returned from Tuurio.
     *
     * @param AccountRef           $actor              The acting website account.
     * @param TuurioAccountId|null $actorLink          The Tuurio account linked to it, or null.
     * @param TuurioAccountId      $signedIn           The Tuurio account that signed in.
     * @param AccountRef|null      $linkedToSignedIn   The account of the actor's pool linked to the
     *                                                 Tuurio account that signed in, or null
     *                                                 (ANF-KERN-141 (5)).
     * @param int                  $authTime           `auth_time` of the checked ID token.
     * @param int                  $now                The current time.
     *
     * @return ReauthenticationResult {@see ReauthenticationResult::Accepted} only if the sign-in is
     *                                fresh and, for a linked actor, the same Tuurio account signed
     *                                in, or, for an actor without a link, that Tuurio account is
     *                                linked to no account of the pool.
     */
    public static function check(AccountRef $actor, ?TuurioAccountId $actorLink, TuurioAccountId $signedIn, ?AccountRef $linkedToSignedIn, int $authTime, int $now): \TuurioId\Core\Protection\Api\ReauthenticationResult
    {
        if (!self::isFresh($authTime, $now)) {
            return \TuurioId\Core\Protection\Api\ReauthenticationResult::NotFresh;
        }
        if ($actorLink !== null) {
            return $actorLink->equals($signedIn) && $linkedToSignedIn !== null && $linkedToSignedIn->equals($actor) ? \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted : \TuurioId\Core\Protection\Api\ReauthenticationResult::OtherPerson;
        }
        // An actor without a link may link only a Tuurio account no account of the pool holds, not
        // even the actor in one direction: that would be a state no requirement describes.
        return $linkedToSignedIn === null ? \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted : \TuurioId\Core\Protection\Api\ReauthenticationResult::TuurioAccountTaken;
    }
}

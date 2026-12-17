<?php

/**
 * The logout marks of Tuurio's logout tokens, for operations outside the Session module.
 *
 * Use cases UC-14 and UC-08. Requirement ANF-KERN-136 (a logout from Tuurio makes every running
 * operation of the account ineffective, also one that rests on a renewed sign-in and has no website
 * session of its own); one definition of the mark, used by every operation.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Session\Internal\LogoutMarkers;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Tells whether a logout from Tuurio covers a Tuurio sign-in, without writing anything.
 *
 * The logout address writes the marks of a Tuurio session or account, and so does the end of a
 * person's sessions after a refused check at Tuurio; sign-in and session check read them inside this
 * module. An operation of another module that rests on a Tuurio sign-in, such as linking the own
 * administrator account, asks here before and after its effect; a refused check thus also stops it
 * while its mark covers the sign-in, the safer direction.
 *
 * Module description: see {@see SessionModule}.
 */
final class LogoutMarks
{
    /**
     * The marks.
     */
    private readonly LogoutMarkers $markers;
    /**
     * Creates the reader.
     *
     * @param ShortLivedStore $store Holds the marks.
     */
    public function __construct(ShortLivedStore $store)
    {
        $this->markers = new LogoutMarkers($store);
    }
    /**
     * Tells whether a logout from Tuurio covers a sign-in, including a registration held by
     * another extension until the end of the form's own lifetime (ANF-KERN-145).
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account of the sign-in.
     * @param string|null     $sessionId     Its Tuurio session (`sid`), if named.
     * @param int             $tokenIssuedAt Unix time Tuurio issued its ID token (`iat`).
     *
     * @return bool True if a mark of the Tuurio session or of the Tuurio account covers the ID token.
     *
     * @phpstan-impure
     */
    public function covers(TuurioAccountId $tuurioAccount, ?string $sessionId, int $tokenIssuedAt): bool
    {
        return $this->markers->covers($tuurioAccount, $sessionId, $tokenIssuedAt) || $this->markers->coversForm($tuurioAccount, $sessionId, $tokenIssuedAt);
    }
    /**
     * Tells whether an ID token is too old for a session to begin or an operation to take effect with it.
     *
     * Beyond {@see LogoutMarkers::MAX_TOKEN_AGE_SECONDS} a mark that covers the token may have expired,
     * so {@see self::covers()} returning false no longer rules out a logout from Tuurio. An operation
     * asks this together with covers() when it checks its result after the effect (ANF-KERN-136,
     * ANF-KERN-142); the sign-in and the check at Tuurio use the same definition.
     *
     * @param int $tokenIssuedAt Unix time Tuurio issued the ID token (`iat`).
     * @param int $now           The current time, read after the effect.
     *
     * @return bool True if the token is at least {@see LogoutMarkers::MAX_TOKEN_AGE_SECONDS} old.
     */
    public function tooOldToBegin(int $tokenIssuedAt, int $now): bool
    {
        return LogoutMarkers::tooOldToBegin($tokenIssuedAt, $now);
    }
}

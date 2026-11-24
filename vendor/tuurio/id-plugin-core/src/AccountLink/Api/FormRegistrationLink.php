<?php

/**
 * What became of an account another extension created from its registration form.
 *
 * Use case UC-10 steps 7 and 8, F9 to F11. Requirement ANF-KERN-145.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Settings\Api\Connection;
/**
 * Linked, with the kept sign-in for the session through Tuurio; "link pending"; or nothing to do.
 */
final class FormRegistrationLink
{
    /**
     * The account is linked; a session through Tuurio may begin.
     */
    public const LINKED = 'linked';
    /**
     * The account is "link pending" and waits in the waiting room.
     */
    public const PENDING = 'pending';
    /**
     * No sign-in was kept for this browser: the form was sent without Tuurio.
     */
    public const NONE = 'none';
    /**
     * Creates the value; use the named constructors.
     *
     * @param string              $outcome    One of the constants.
     * @param IdentityClaims|null $identity   The kept sign-in, for a linked account.
     * @param Connection|null     $connection The connection it was verified with, for a linked account.
     */
    private function __construct(public readonly string $outcome, public readonly ?IdentityClaims $identity, public readonly ?Connection $connection)
    {
    }
    /**
     * Returns the outcome "linked".
     *
     * @param IdentityClaims $identity   The kept sign-in.
     * @param Connection     $connection The connection it was verified with.
     *
     * @return self The outcome.
     */
    public static function linked(IdentityClaims $identity, Connection $connection): self
    {
        return new self(self::LINKED, $identity, $connection);
    }
    /**
     * The account is linked in a later request than the sign-in, after the other extension held it back
     * (UC-10 F11); no session begins, the person signs in through Tuurio next time.
     *
     * @return self The outcome.
     */
    public static function linkedWithoutSession(): self
    {
        return new self(self::LINKED, null, null);
    }
    /**
     * Returns the outcome "link pending".
     *
     * @return self The outcome.
     */
    public static function pending(): self
    {
        return new self(self::PENDING, null, null);
    }
    /**
     * Returns the outcome "nothing to do".
     *
     * @return self The outcome.
     */
    public static function none(): self
    {
        return new self(self::NONE, null, null);
    }
}

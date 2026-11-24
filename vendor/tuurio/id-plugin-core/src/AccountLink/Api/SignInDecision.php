<?php

/**
 * What follows from a sign-in whose Tuurio account has no link yet.
 *
 * Use cases UC-10, UC-11, UC-20. Requirements ANF-KERN-116 (a new account begins a session at once) and
 * ANF-KERN-120 (every other case gives the same message and the same technical answer).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Either the account a session begins for, or the message for the sign-in page.
 */
final class SignInDecision
{
    /**
     * Creates the decision; use the named constructors.
     *
     * @param AccountRef|null  $account The account a session begins for.
     * @param UserMessage|null $message The message for the sign-in page.
     * @param bool             $continueInForm True if the sign-in was kept for the registration form of
     *                                         another extension and the person goes back into it
     *                                         (ANF-KERN-144).
     */
    private function __construct(public readonly ?AccountRef $account, public readonly ?UserMessage $message, public readonly bool $continueInForm = \false)
    {
    }
    /**
     * Returns the decision to begin a session for a newly created and linked account.
     *
     * @param AccountRef $account The account.
     *
     * @return self The decision.
     */
    public static function session(AccountRef $account): self
    {
        return new self($account, null);
    }
    /**
     * Returns the decision to show a message instead of a session.
     *
     * @param UserMessage $message The message.
     *
     * @return self The decision.
     */
    public static function message(UserMessage $message): self
    {
        return new self(null, $message);
    }
    /**
     * Returns the decision to go back into the registration form of the entry point, without a session
     * (UC-10 step 3, ANF-KERN-144).
     *
     * @return self The decision.
     */
    public static function continueInForm(): self
    {
        return new self(null, null, \true);
    }
}

<?php

/**
 * The state of point (d) of the checklist to secure the access: is a further administrator linked?
 *
 * Use case UC-08, step 6. Requirement ANF-KERN-426 (d): the point is fulfilled while at least two
 * accounts administer the installation, are usable and linked; it is read fresh at every call and is
 * not ticked; a linked administrator who did not sign in for long puts it on "attention"; without a
 * further account an administrator may decide to administer alone.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * One of four values; {@see FurtherAdministrators::state()} reads it from the accounts and their links.
 */
enum FurtherAdministratorsState : string
{
    /**
     * At least two accounts administer the installation, are usable and linked, and each signed in
     * within the period.
     */
    case Fulfilled = 'fulfilled';
    /**
     * Fewer than two such accounts, and nobody decided to administer alone.
     */
    case Open = 'open';
    /**
     * At least two such accounts, but one of them did not sign in for longer than the period. Nothing
     * is locked; the point is fulfilled with a warning.
     */
    case Attention = 'attention';
    /**
     * Fewer than two such accounts, and an administrator confirmed to administer alone and to know the
     * emergency access: decided, not fulfilled.
     */
    case Decided = 'decided';
    /**
     * Tells whether the point still asks the administrator to do something.
     *
     * @return bool True only for {@see self::Open}: a decided point and a point on "attention" are
     *              shown with their own mark, not as open.
     */
    public function isOpen(): bool
    {
        return $this === self::Open;
    }
    /**
     * Returns the sentence that says the state.
     *
     * @return UserMessage The fixed message; where it has a placeholder, it is the name of the sign-in
     *                     service.
     */
    public function message(): UserMessage
    {
        return match ($this) {
            self::Fulfilled => UserMessage::FurtherAdminFulfilled,
            self::Open => UserMessage::FurtherAdminOpen,
            self::Attention => UserMessage::FurtherAdminAttention,
            self::Decided => UserMessage::FurtherAdminDecided,
        };
    }
}

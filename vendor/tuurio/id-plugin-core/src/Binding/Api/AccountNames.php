<?php

/**
 * Changes the display name of a website account, only while it still has the default name.
 *
 * Use cases UC-10 (step 5a) and UC-12. Requirement ANF-KERN-143 (an account that still carries the
 * plugin's default name gets the name from Tuurio at the next sign-in; a name someone changed is never
 * overwritten); the check and the change in one step of the host.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by a system binding that can name accounts; optional.
 *
 * A binding that has it hands it to {@see \TuurioId\Core\AccountLink\Api\AccountServices}; without it
 * an account keeps the name it was created with.
 *
 * Example:
 *
 * ```php
 * $names->replaceDefaultName($account, 'New member', 'Alex Example');
 * ```
 */
interface AccountNames
{
    /**
     * Gives an account a new display name if it still has the default one.
     *
     * The binding compares and changes in one step, so that a name the person sets at the same moment
     * is not overwritten.
     *
     * @param AccountRef $account The account.
     * @param string     $default The plugin's default name the account must still carry.
     * @param string     $name    The new name: valid UTF-8, 1 to 200 characters, without control
     *                            characters.
     *
     * @return bool True if the name was changed; false if the account has another name, does not exist,
     *              or the host refused the change.
     */
    public function replaceDefaultName(AccountRef $account, string $default, string $name): bool;
}

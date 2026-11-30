<?php

/**
 * Ends every website session that began through Tuurio for one website account.
 *
 * Use cases UC-21 step 3, UC-26 steps 3 and F3. Requirements ANF-KERN-121 (unlinking ends the sessions
 * that began through the link), ANF-KERN-130 (deleting an account ends them), ANF-KERN-132 (locking an
 * account ends them as soon as the core learns of it), ANF-KERN-204 (ended on the server at once) and
 * ANF-KERN-729 (unlinking ends every session of the account, also the ones of the website's own sign-in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Session\Internal\AccountSessions;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Offers the session module's way of finding an account's sessions to other modules.
 *
 * It finds the sessions by the lookup key of the website account that every session record of the
 * core carries, so sessions the host began by its own sign-in stay.
 */
final class AccountSessionEnd
{
    /**
     * Prevents instances; the class offers one static operation.
     */
    private function __construct()
    {
    }
    /**
     * Ends the account's sessions.
     *
     * @param HostSessions $sessions The host's sessions.
     * @param AccountRef   $account  The website account.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the host fails.
     */
    public static function endAll(HostSessions $sessions, AccountRef $account): int
    {
        return AccountSessions::endAll($sessions, $account);
    }
    /**
     * Ends every session of the account: the ones the core wrote and, where the binding offers it, every
     * other one the host holds for the account (ANF-KERN-729).
     *
     * The sessions of the core end first and by their identifiers, so what the binding stores with
     * them goes in the same step as before; the host's own look at the account follows and catches a
     * session without a record of the core.
     *
     * @param HostSessions             $sessions The host's sessions.
     * @param HostAccountSessions|null $all      Ends every session of an account; null for a binding
     *                                           that does not offer it yet, where only the sessions
     *                                           the core wrote end.
     * @param AccountRef               $account  The website account.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the host fails.
     */
    public static function endEvery(HostSessions $sessions, ?HostAccountSessions $all, AccountRef $account): int
    {
        $ended = AccountSessions::endAll($sessions, $account);
        return $all === null ? $ended : $ended + $all->endAllOf($account, null);
    }
}

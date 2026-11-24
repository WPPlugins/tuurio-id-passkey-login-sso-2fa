<?php

/**
 * Ends every session the core created for one website account.
 *
 * Use cases UC-12 (error F10) and UC-26 (error F3). Requirement ANF-KERN-132 (when a website account
 * is locked, the core ends its sessions that began through Tuurio as soon as it learns of the lock).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Finds the sessions of a website account by its lookup key and ends them, on every device.
 *
 * Every session the core writes carries the lookup key of its website account
 * ({@see SessionRecord::websiteAccountKey()}), so a lock seen on one device also ends the sessions on
 * the others; they do not return when the account is unlocked.
 *
 * The sessions end by their identifiers. A check on another device that renews its session between
 * the look-up and the end gives it a new identifier; that check reads the account after writing and
 * ends the renewed session itself while the lock lasts. Only if the account is unlocked again before
 * that read does the renewed session continue: the same outcome as a lock during which no request of
 * the person came, since the core ends sessions only once it learns of a lock (ANF-KERN-132). This
 * residual case is accepted.
 */
final class AccountSessions
{
    /**
     * Prevents instances; the class offers a static helper only.
     */
    private function __construct()
    {
    }
    /**
     * Ends every session of a website account that the core wrote.
     *
     * @param HostSessions $sessions The host's sessions.
     * @param AccountRef   $account  The website account.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the host cannot end a session.
     */
    public static function endAll(HostSessions $sessions, AccountRef $account): int
    {
        $sessionIds = $sessions->findByLookupKey(\TuurioId\Core\Session\Internal\SessionRecord::websiteAccountKey($account));
        foreach ($sessionIds as $sessionId) {
            $sessions->end($sessionId);
        }
        return count($sessionIds);
    }
}

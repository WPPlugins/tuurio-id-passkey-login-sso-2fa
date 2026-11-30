<?php

/**
 * Every session of one website account, whether it began through Tuurio or with the website's own
 * sign-in, as far as the core ends them.
 *
 * Use cases UC-08 step 4, UC-11 step 6, UC-20 step 4, UC-21 step 3, UC-24 step 5 and UC-06 step 7.
 * Requirements ANF-KERN-729 (when an account is linked, linked anew, unlinked or the tenant domain
 * changes, every session of the account ends, also the ones that did not begin through Tuurio) and
 * ANF-KERN-204 (a session ended is invalid on the server at once).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding on top of the host's session handling.
 *
 * Why beside {@see HostSessions}: that interface finds only the sessions that carry a record of the
 * core. A session from a password sign-in before the link carries none; it would go on after the link
 * although the password is refused from then on. Only the host knows all sessions of an account.
 *
 * Binding contract: the call ends every session of the account in every area and on every device,
 * together with what the binding stores for the core with a session ({@see HostSessions::start()}); the
 * one session named stays untouched. It reads the host's store past every cache, ends every session
 * and never only a page of a query, and a session that begins while it runs is ended as well or makes
 * it throw. Sessions of other accounts stay. The contract test `HostAccountSessionsContract` holds what
 * can be checked through the interface.
 */
interface HostAccountSessions
{
    /**
     * Ends every session of an account, except the one named.
     *
     * @param AccountRef  $account       The website account.
     * @param string|null $keepSessionId The identifier of the one session that stays, as
     *                                   {@see HostSession::$id} names it, or null to end all. A session
     *                                   of another account named here is not kept and not ended.
     *
     * @return int The number of sessions ended.
     *
     * @throws \RuntimeException If the host cannot end every one of them; sessions ended before the
     *                           failure stay ended.
     */
    public function endAllOf(AccountRef $account, ?string $keepSessionId): int;
}

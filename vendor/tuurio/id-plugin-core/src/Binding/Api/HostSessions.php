<?php

/**
 * The host's website sessions, as far as the core creates, checks and ends them.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08. Requirements ANF-KERN-201 (a new session with a new
 * identifier after every sign-in, and a new identifier for the same session after a renewed sign-in;
 * the old identifier becomes invalid), ANF-KERN-202 (the core's data stays on the
 * server with the session), ANF-KERN-203 (sessions found by their Tuurio session) and ANF-KERN-204
 * (ending a session makes it invalid on the server at once). Use case UC-05 with ANF-KERN-628 and
 * ANF-KERN-629 (switching off or removing the plugin ends every session that began through Tuurio) and
 * ANF-KERN-204 (also for that cause).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Implemented by the system binding on top of the host's session handling.
 *
 * The core stores a record of its own with every session it begins (an opaque text, at most 8 KiB)
 * and lookup keys under which it later finds the session again, for example when Tuurio reports that
 * a Tuurio session ended. The binding keeps record and keys on the server, never in the browser
 * (ANF-KERN-208), and removes them when the session ends for any reason.
 */
interface HostSessions
{
    /**
     * Signs an account in with a new session.
     *
     * Any session of the same account pool that this browser already had ends (ANF-KERN-201).
     *
     * @param AccountRef   $account    The account to sign in.
     * @param string       $record     The core's record for this session.
     * @param list<string> $lookupKeys Keys under which {@see self::findByLookupKey()} finds it.
     *
     * @return string The new session's identifier.
     *
     * @throws \RuntimeException If the host cannot create the session; then no session exists.
     */
    public function start(AccountRef $account, string $record, array $lookupKeys): string;
    /**
     * Returns the session of the current request, if any.
     *
     * @return HostSession|null The session, or null if the request belongs to no signed-in session.
     *
     * @phpstan-impure
     */
    public function current(): ?\TuurioId\Core\Binding\Api\HostSession;
    /**
     * Gives an existing session a new identifier and a new record; the old identifier becomes invalid.
     *
     * Used after a renewed sign-in or a check at Tuurio, where the session continues (ANF-KERN-201).
     *
     * Binding contract: the renewal takes effect only while the session still exists, and in one
     * indivisible step. It fails if the session has ended, and there is no moment in which the old
     * session could be ended while the new one is not yet stored. The sign-out relies on it: it ends
     * the session it read before it looks up the sessions renewed from it, so no renewal can begin
     * after that end (ANF-KERN-204). A contract test that every binding runs against
     * its own session handling checks what can be checked one call after the other.
     *
     * @param string       $sessionId  The session's current identifier.
     * @param string       $record     The core's new record.
     * @param list<string> $lookupKeys The keys that replace the session's previous lookup keys.
     *
     * @return string The new identifier.
     *
     * @throws \RuntimeException If the session no longer exists or cannot be renewed.
     */
    public function renew(string $sessionId, string $record, array $lookupKeys): string;
    /**
     * Gives an existing session a new identifier and keeps everything else; the old identifier
     * becomes invalid.
     *
     * Used after a renewed sign-in before a critical operation, where the same session continues
     * whether or not it began through Tuurio (ANF-KERN-201, ANF-KERN-421). Record and lookup keys of
     * the core stay as they are; a session without a record stays without one.
     *
     * Binding contract, as for {@see self::renew()}: the change takes effect only while the session
     * still exists, and in one indivisible step, so no rotation can begin after a sign-out ended the
     * session (ANF-KERN-204). The contract test checks it as for the renewal.
     *
     * @param string $sessionId The session's current identifier.
     *
     * @return string The new identifier.
     *
     * @throws \RuntimeException If the session no longer exists or cannot be renewed.
     */
    public function rotate(string $sessionId): string;
    /**
     * Replaces the core's record of a session, for example to note the last activity.
     *
     * @param string $sessionId The session's identifier.
     * @param string $record    The core's new record.
     */
    public function updateRecord(string $sessionId, string $record): void;
    /**
     * Ends a session on the server; its cookie has no effect afterwards (ANF-KERN-204).
     *
     * Ending a session that no longer exists is not an error.
     *
     * @param string $sessionId The session's identifier.
     *
     * @throws \RuntimeException If the host cannot end the session.
     */
    public function end(string $sessionId): void;
    /**
     * Lists every session that began through Tuurio, on every device and in every pool.
     *
     * These are exactly the sessions that carry a record of the core ({@see HostSession::$record}); a
     * session that began with the website's own sign-in is not listed. Switching off and removing the
     * plugin end them all (ANF-KERN-628, ANF-KERN-629).
     *
     * @return list<string> The identifiers of these sessions that still exist, every one of them, never
     *                      a page of the host's query (the contract test `HostSessionsContract` checks
     *                      more than 100).
     *
     * @throws \RuntimeException If the host cannot read its sessions.
     *
     * @phpstan-impure
     */
    public function coreSessions(): array;
    /**
     * Finds the sessions stored under a lookup key.
     *
     * @param string $lookupKey A key given to {@see self::start()}.
     *
     * @return list<string> The identifiers of the sessions that still exist, every one of them, never a
     *                      page of the host's query.
     *
     * @phpstan-impure
     */
    public function findByLookupKey(string $lookupKey): array;
}

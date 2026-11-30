<?php

/**
 * A look at one session of the host by its identifier, without a request of its browser.
 *
 * Use cases UC-12 and UC-23 F1. Requirements ANF-KERN-731 (draft: sessions through Tuurio whose longest
 * duration or limit of inactivity has passed end at the regular run, also without a request with that
 * session), ANF-KERN-204 and ANF-KERN-206.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by the system binding beside {@see HostSessions}.
 *
 * Why beside it: {@see HostSessions::current()} reads only the session of the request, and
 * {@see HostSessions::coreSessions()} lists identifiers only. The regular run has no request; it needs
 * the account and the core's record of a listed session to tell whether its time is up.
 */
interface HostSessionReader
{
    /**
     * Reads a session by its identifier, past every cache.
     *
     * @param string $sessionId An identifier as {@see HostSessions::coreSessions()} lists it.
     *
     * @return HostSession|null The session with its account and the core's record, or null if it no
     *                          longer exists.
     *
     * @throws \RuntimeException If the host cannot read its sessions.
     *
     * @phpstan-impure
     */
    public function read(string $sessionId): ?\TuurioId\Core\Binding\Api\HostSession;
}

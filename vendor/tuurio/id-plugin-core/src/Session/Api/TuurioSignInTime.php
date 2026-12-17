<?php

/**
 * Reads the time of a Tuurio sign-in for deadlines on the website clock.
 *
 * Use case UC-15, step 2. Requirement ANF-KERN-421 (a critical operation needs a renewed sign-in when
 * the last Tuurio sign-in, `auth_time`, is older than the deadline).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Offers the one way of reading the time of the Tuurio sign-in from a session record.
 *
 * The record is written by this module; the protection asks for the time before a critical operation
 * and a binding asks for it where it limits a session. Both read it here, so that an entry of the
 * emergency access and an unreadable entry are told apart in one place. The class only reads and
 * depends on the stored sessions alone, so that the protection can use it without the flows of
 * signing in and out.
 *
 * Module description: see {@see SessionModule}.
 */
final class TuurioSignInTime
{
    /**
     * Prevents instances; the class offers one static operation.
     */
    private function __construct()
    {
    }
    /**
     * Reads the latest possible local time of the Tuurio sign-in.
     *
     * Use case UC-15, step 2; ANF-KERN-421 (a critical operation needs a renewed sign-in when the last
     * Tuurio sign-in, `auth_time`, is older than the deadline). A check with `prompt=none` keeps the
     * `auth_time` of the sign-in it renews, so this is the time the person last entered anything at
     * Tuurio. The sign-in necessarily preceded the start of the website session. When the clocks
     * disagree, a later provider time must not extend a local deadline or move the sign-in past a
     * refused check (ANF-KERN-136, ANF-KERN-207). Neither stored time changes during this read.
     *
     * @param string|null $record The record of a host session.
     *
     * @return int|null The earlier of the provider time and the local start, or null for a session that did not
     *                  begin through Tuurio, a session of the emergency access or an unreadable record.
     */
    public static function ofRecord(?string $record): ?int
    {
        if ($record === null || EmergencySession::tryDecode($record) !== null) {
            return null;
        }
        try {
            $session = SessionRecord::decode($record);
            return min($session->authTime, $session->startedAt);
        } catch (InvalidInput) {
            return null;
        }
    }
}

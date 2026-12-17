<?php

/**
 * The stored attempts and pending confirmations of linking the own administrator account.
 *
 * Use case UC-08 steps 1, 2 and 4, errors F7 and F8. Requirement ANF-KERN-421: the attempt is shown
 * from its start with its time, a restart makes the previous one and its open confirmation
 * ineffective, and a confirmation that took too long says so.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Reads a session's attempt and pending confirmation from the short-lived store, keyed by a digest
 * of the session's identifier.
 *
 * An entry that cannot be read counts as no entry.
 *
 * Example:
 *
 * ```php
 * $pending = $attempts->pending($sessionId, true);
 * ```
 */
final class OwnAdminLinkAttempts
{
    /**
     * Creates the reader.
     *
     * @param ShortLivedStore $shortLived Holds attempts, pending confirmations and their marks.
     */
    public function __construct(private readonly ShortLivedStore $shortLived)
    {
    }
    /**
     * Reads the attempt of a session.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return array{id: string, started: int, until: int, target: string}|null The attempt, or null if
     *                                                                         there is none or it is
     *                                                                         unreadable.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function attempt(string $sessionId): ?array
    {
        $stored = $this->shortLived->get(self::key($sessionId));
        return $stored === null ? null : self::decode($stored);
    }
    /**
     * Reads a stored attempt.
     *
     * @param string $stored The attempt as stored.
     *
     * @return array{id: string, started: int, until: int, target: string}|null The attempt, or null if
     *                                                                         it is unreadable.
     */
    public static function decode(string $stored): ?array
    {
        try {
            $entry = StrictJson::decodeObject($stored);
            return ['id' => StrictJson::requiredString($entry, 'id'), 'started' => StrictJson::requiredInt($entry, 'started'), 'until' => StrictJson::requiredInt($entry, 'until'), 'target' => StrictJson::requiredString($entry, 'target')];
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Forgets the mark until when a session's confirmation holds.
     *
     * The mark only lets the page say that a confirmation took too long; a store that fails to delete
     * it changes no outcome, and the mark ends with its entry.
     *
     * @param string $sessionId The session's identifier.
     */
    public function forgetConfirmMark(string $sessionId): void
    {
        try {
            $this->shortLived->delete(OwnAdminLink::CONFIRM_UNTIL_PREFIX . hash('sha256', $sessionId));
        } catch (\RuntimeException) {
            // The mark expires on its own.
        }
    }
    /**
     * Returns the key of a session's attempt.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return string The key; it holds only a digest of the identifier.
     */
    public static function key(string $sessionId): string
    {
        return OwnAdminLink::ATTEMPT_PREFIX . hash('sha256', $sessionId);
    }
    /**
     * Reads the pending confirmation of a session.
     *
     * @param string $sessionId The session's identifier.
     * @param bool   $take      True to take it in one indivisible step, false to read it only.
     *
     * @return OwnAdminLinkFlow|null The pending confirmation, or null if there is none or it is
     *                               unreadable.
     */
    public function pending(string $sessionId, bool $take): ?\TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow
    {
        $key = \TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow::key($sessionId);
        $stored = $take ? $this->shortLived->take($key) : $this->shortLived->get($key);
        if ($stored === null) {
            return null;
        }
        try {
            return \TuurioId\Core\AccountLink\Internal\OwnAdminLinkFlow::decode($stored);
        } catch (InvalidInput) {
            return null;
        }
    }
}

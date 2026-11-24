<?php

/**
 * The record of a website session opened through the emergency access.
 *
 * Use case UC-24, steps 5 and 6. Requirements ANF-KERN-407 (a website session through the emergency
 * access ends at the latest when the emergency period ends) and ANF-KERN-408 and ANF-KERN-421 (after
 * the emergency access the account links itself again, always after a renewed sign-in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Marks a host session as opened through the emergency access and carries its end.
 *
 * The record is what the core hands to {@see \TuurioId\Core\Binding\Api\HostSessions::start()}. The
 * session check of the Session module recognises it ({@see self::tryDecode()}) and ends the session on
 * the first request at or after {@see self::$endsAt}, or as soon as the account is locked, missing or
 * without backend access; the session is never renewed and never checked at Tuurio, because it did not
 * begin there.
 */
final class EmergencySession
{
    /**
     * Name of the field that tells the record apart from a record of a Tuurio sign-in.
     */
    private const MARK = 'emergencyAccess';
    /**
     * Creates the record.
     *
     * @param int $endsAt Unix time at which the session ends: the end of the emergency period.
     * @param int $openedAt Unix time at which the emergency access opened the session.
     */
    public function __construct(public readonly int $endsAt, public readonly int $openedAt)
    {
    }
    /**
     * Encodes the record for the host.
     *
     * @return string Compact JSON.
     */
    public function encode(): string
    {
        return StrictJson::encode([self::MARK => 1, 'endsAt' => $this->endsAt, 'openedAt' => $this->openedAt]);
    }
    /**
     * Reads a record if it is one of the emergency access.
     *
     * @param string|null $record The record of a host session, or null for a session the host began
     *                            itself.
     *
     * @return self|null The record, or null if it is none of the emergency access or unreadable.
     */
    public static function tryDecode(?string $record): ?self
    {
        if ($record === null || !str_contains($record, '"' . self::MARK . '"')) {
            return null;
        }
        try {
            $fields = StrictJson::decodeObject($record);
            if (StrictJson::requiredInt($fields, self::MARK) !== 1) {
                return null;
            }
            return new self(StrictJson::requiredInt($fields, 'endsAt'), StrictJson::requiredInt($fields, 'openedAt'));
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Tells whether the session may continue at a moment.
     *
     * @param int $now The current time.
     *
     * @return bool True strictly before {@see self::$endsAt}.
     */
    public function isRunning(int $now): bool
    {
        return $now < $this->endsAt;
    }
}

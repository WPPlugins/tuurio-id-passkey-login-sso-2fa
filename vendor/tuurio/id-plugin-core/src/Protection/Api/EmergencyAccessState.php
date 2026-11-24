<?php

/**
 * State of the emergency access.
 *
 * Use case UC-24, steps 5 and 6, errors F3 and F6. Requirements ANF-KERN-406 (open only while a value
 * is set, acceptable and within its period; used once; closed after too many failed attempts),
 * ANF-KERN-407 (a warning while a value is set) and ANF-KERN-137 (a used, expired or closed code stays
 * closed until the value changes).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Says whether the emergency access page exists, and if not, why.
 */
enum EmergencyAccessState : string
{
    /**
     * No value in the server's configuration; there is no page and no warning.
     */
    case NotSet = 'not_set';
    /**
     * A value is set but too short or recognisably not random; there is no page, and the backend shows
     * a hint (ANF-KERN-406 (2)).
     */
    case Unacceptable = 'unacceptable';
    /**
     * A value is set, acceptable and within its period; the page exists.
     */
    case Open = 'open';
    /**
     * The code was used once; it opens nothing until the value changes.
     */
    case Used = 'used';
    /**
     * The period since the value was first recognised has passed.
     */
    case Expired = 'expired';
    /**
     * Too many failed attempts; it opens nothing until the value changes.
     */
    case Locked = 'locked';
    /**
     * Tells whether a value is set in the server's configuration.
     *
     * @return bool True for every state except {@see self::NotSet}; the backend and the diagnosis then
     *              show the warning (ANF-KERN-407).
     */
    public function isSet(): bool
    {
        return $this !== self::NotSet;
    }
}

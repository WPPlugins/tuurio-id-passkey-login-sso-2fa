<?php

/**
 * Whether the emergency access is open.
 *
 * Use cases UC-03 (D6) and UC-24. Requirements ANF-KERN-621 D6 (the diagnosis shows an open emergency
 * access) and ANF-KERN-623 (the check also runs without the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by the module of the emergency access; the diagnosis only reads it.
 *
 * What an implementation must deliver: {@see self::isOpen()} is true exactly while a value of the
 * emergency access is set in the server's configuration (ANF-KERN-406), whether it is long enough,
 * already used, expired or blocked after failed attempts, because every set value is a door that the
 * operator should close (ANF-KERN-407: the warning stays until the value is removed). It reads the
 * configuration afresh on every call, never the value itself into a log or a result, and changes
 * nothing; a configuration that cannot be read throws `\RuntimeException`, which the diagnosis shows
 * as "not checked".
 */
interface EmergencyAccessCheck
{
    /**
     * Tells whether a code of the emergency access is set in the server's configuration.
     *
     * @return bool True while the emergency access is open, whether the code is usable or not.
     *
     * @throws \RuntimeException If the configuration cannot be read.
     */
    public function isOpen(): bool;
}

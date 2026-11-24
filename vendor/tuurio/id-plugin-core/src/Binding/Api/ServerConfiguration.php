<?php

/**
 * Values the operator sets in the website's configuration on the server.
 *
 * Use cases UC-24 and UC-25. Requirements ANF-KERN-406 (the emergency access opens only with access to
 * the server: the operator enters a code in the website's configuration), ANF-KERN-407 (a warning while
 * the value is set) and ANF-KERN-137 (a used code stays closed until the value changes), and the
 * service "read a value from the website's configuration" of the baseline's list of host services
 * (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding on top of the host's configuration file or environment.
 *
 * Only someone with access to the server can set such a value: never a setting in the database, and
 * nothing an administrator can change in the backend or through another plugin's interface. The
 * binding returns the value as it is written and keeps it no longer than the current request. The
 * contract test `SystemInfoContract` holds the guarantees; every binding runs it against its own host.
 */
interface ServerConfiguration
{
    /**
     * Pattern every name the core asks for matches.
     */
    public const NAME_PATTERN = '/^TUURIO_ID_[A-Z0-9_]{1,64}$/D';
    /**
     * Name of the emergency access code (ANF-KERN-406).
     */
    public const EMERGENCY_ACCESS_CODE = 'TUURIO_ID_EMERGENCY_ACCESS_CODE';
    /**
     * Reads a value of the server's configuration.
     *
     * @param string $name A name that matches {@see self::NAME_PATTERN}.
     *
     * @return string|null The value as written, or null if it is not set.
     *
     * @throws \InvalidArgumentException If the name does not match {@see self::NAME_PATTERN}.
     *
     * @phpstan-impure
     */
    public function value(string $name): ?string;
}

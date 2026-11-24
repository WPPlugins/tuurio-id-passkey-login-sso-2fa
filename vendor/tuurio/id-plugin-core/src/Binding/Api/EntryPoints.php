<?php

/**
 * The entry points of the installation.
 *
 * Use cases UC-02 and UC-10. Requirements ANF-KERN-144 and ANF-KERN-607: a sign-in with Tuurio can begin
 * at several places, and new accounts get the settings of the place where the sign-in began.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by a system binding that reports entry points; a binding without them does not implement it,
 * and then every sign-in follows the settings of its area.
 *
 * The answer is read fresh, because another extension may be switched on or off at any time; an entry
 * point that is no longer reported falls back to the settings of the area (ANF-KERN-144).
 */
interface EntryPoints
{
    /**
     * Lists the entry points of the installation, each identifier once.
     *
     * @return list<EntryPointInfo> The entry points, in the order the settings show them.
     *
     * @throws \RuntimeException If the host cannot be read.
     */
    public function entryPoints(): array;
}

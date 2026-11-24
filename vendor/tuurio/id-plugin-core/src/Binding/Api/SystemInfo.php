<?php

/**
 * Name and version of the host system and of the plugin, the website's name and the available update.
 *
 * Use cases UC-01, UC-03, UC-33 and UC-34. Requirements ANF-KERN-602 (j) (the name of the website goes
 * to Tuurio when the client is created), ANF-KERN-621 D9 (version of the plugin and available security
 * updates), ANF-KERN-625 (version of the plugin and of the environment in the audit report) and
 * ANF-KERN-626 (the hand-over overview), and the service "tell about available updates and
 * security updates" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding.
 *
 * The PHP version is PHP's own and not asked here. The contract test `SystemInfoContract` holds the
 * guarantees; every binding runs it against its own host.
 */
interface SystemInfo
{
    /**
     * Returns the name of the host system as its maker writes it.
     *
     * @return string The name; never empty.
     */
    public function systemName(): string;
    /**
     * Returns the version of the host system.
     *
     * @return string The version as the host reports it; never empty.
     */
    public function systemVersion(): string;
    /**
     * Returns the version of the plugin, which contains the core.
     *
     * @return string A version number after Semantic Versioning 2.0.0 (ANF-KERN-707).
     */
    public function pluginVersion(): string;
    /**
     * Returns the name of the website as its operator set it in the host.
     *
     * @return string The name; at most 120 characters, the limit Tuurio sets for `projectName`; empty
     *                if the host has none.
     */
    public function websiteName(): string;
    /**
     * Returns the time zone the operator set for the website.
     *
     * The guided setup dates the name of the client it asks Tuurio to create with it (ANF-KERN-602
     * (j)), so that the date is the one the operator sees on the website.
     *
     * @return string An identifier PHP's `DateTimeZone` takes, for example `Europe/Berlin` or
     *                `+01:00`; `UTC` if the host has none.
     */
    public function timeZone(): string;
    /**
     * Tells which newer version of the plugin the host offers, if it knows.
     *
     * @return string|null The newer version, or null if there is none or the host cannot tell.
     */
    public function availableUpdate(): ?string;
    /**
     * Tells whether the newer version of the plugin fixes a security issue, if the host knows.
     *
     * @return bool|null True or false if the host can tell; null if it cannot or no update exists.
     */
    public function updateIsSecurityFix(): ?bool;
}

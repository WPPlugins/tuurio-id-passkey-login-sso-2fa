<?php

/**
 * The stored settings of the plugin, as raw values.
 *
 * Use cases UC-12 and UC-08. Requirements ANF-KERN-206 (session limits set by the website's admin),
 * ANF-KERN-401 and ANF-KERN-404 (own password sign-in for accounts without a link), ANF-KERN-430
 * (trusted upstream servers) and ANF-KERN-615 (one write path that reads the stored state fresh).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding on top of the host's option storage.
 *
 * The binding returns what is stored, without defaults and without checks; the core's Settings
 * module validates every value and applies the defaults. A setting that is not stored is absent from
 * the result. The core writes only through its one write path, which hands over the fields of one
 * operation (ANF-KERN-615). The contract test `SettingsSourceContract` holds these guarantees, among
 * them that null removes a setting; every binding runs it against its own option storage.
 */
interface SettingsSource
{
    /**
     * Reads all stored settings of the plugin, bypassing any cache of the host.
     *
     * @return array<string, mixed> Raw values by setting name.
     *
     * @phpstan-impure
     */
    public function read(): array;
    /**
     * Stores the given settings and leaves every other stored setting as it is.
     *
     * A setting another request stored since the core last read the settings stays unchanged, so the
     * binding must not write back a whole set of settings it read earlier (ANF-KERN-615).
     *
     * @param array<string, mixed> $fields New values by setting name: integers, booleans, strings,
     *                                     lists of strings, or maps from text to one of these single
     *                                     values (settings of the areas); null removes the setting, so
     *                                     the next {@see self::read()} holds no value for it
     *                                     (ANF-KERN-142: undo only the own change; ANF-KERN-602: delete
     *                                     the data of the previous setup).
     *
     * @throws \RuntimeException If the settings cannot be stored; then none of them changed.
     */
    public function write(array $fields): void;
}

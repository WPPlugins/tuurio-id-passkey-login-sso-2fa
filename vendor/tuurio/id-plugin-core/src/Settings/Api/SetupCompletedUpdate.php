<?php

/**
 * The update that keeps a setup complete that an earlier version finished.
 *
 * Use cases UC-04 step 1 and UC-01 step 9. Requirements ANF-KERN-637 (c) (the setup ends with the
 * completion) and ANF-KERN-627 (one write of the update, completely or not at all).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\Clock;
/**
 * Stores the time of the update in {@see CoreSettings::SETUP_COMPLETED} for a website that is
 * connected.
 *
 * Versions before {@see self::FIRST_VERSION} had no completion: their setup ended with the
 * connection. A website connected before the update has therefore finished its setup, and the update
 * keeps it so, instead of leading its administrators back to the last step. A website that was not
 * connected gets no mark and follows the new steps. The mark is no setting of the catalog and weakens
 * nothing; once stored it stays.
 *
 * ```php
 * $lifecycle = new Lifecycle(..., migrations: [new SetupCompletedUpdate($clock)]);
 * ```
 */
final class SetupCompletedUpdate implements \TuurioId\Core\Settings\Api\SettingsMigration
{
    /**
     * The first version with the completion; an update from an earlier one gets the mark.
     *
     * An update between two releases of this version or later never sets the mark: a website whose
     * setup is connected but not complete stays at the last step until an administrator completes it.
     */
    public const FIRST_VERSION = '1.3.0';
    /**
     * Creates the update.
     *
     * @param Clock $clock The time of the update.
     */
    public function __construct(private readonly Clock $clock)
    {
    }
    /**
     * Applies to an update from a version before {@see self::FIRST_VERSION}.
     *
     * @param string $previousVersion The version before the update.
     *
     * @return bool True if that version had no completion of the setup.
     */
    public function appliesTo(string $previousVersion): bool
    {
        return version_compare($previousVersion, self::FIRST_VERSION, '<');
    }
    /**
     * Returns the mark with the time of the update for a connected website, unless one is stored.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return array<string, mixed> The mark, or nothing.
     */
    public function migrate(array $stored): array
    {
        if (\TuurioId\Core\Settings\Api\CoreSettings::setupCompletedIn($stored) || \TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($stored) !== \TuurioId\Core\Settings\Api\SetupState::Connected) {
            return [];
        }
        return [\TuurioId\Core\Settings\Api\CoreSettings::SETUP_COMPLETED => $this->clock->now()];
    }
}

<?php

/**
 * One change of the stored settings from an earlier version of the plugin to the current form.
 *
 * Use case UC-04, steps 1 and 3, error F1. Requirement ANF-KERN-627 (an update takes the stored data
 * over completely or not at all; an update never weakens stored settings in silence; new settings come
 * with their safe default).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Implemented once per change of the form of the settings; {@see Lifecycle::updated()} runs every one
 * that applies, in their order, and writes their result in one write or not at all.
 *
 * A migration only converts values stored under an earlier rule into the current form. It never writes
 * a setting the earlier version did not have: a new setting stays absent, so its safe default applies
 * ({@see CoreSettings}). A mark of the update itself, which is no setting of the catalog and weakens
 * nothing, may be written ({@see SenderNoticeUpdate}).
 */
interface SettingsMigration
{
    /**
     * Tells whether the migration applies to an update from a version.
     *
     * @param string $previousVersion The version before the update, in the form of Semantic Versioning.
     *
     * @return bool True if settings stored by that version need this change.
     */
    public function appliesTo(string $previousVersion): bool;
    /**
     * Returns the changed fields for given stored settings.
     *
     * @param array<string, mixed> $stored The settings as stored, after the earlier migrations.
     *
     * @return array<string, mixed> The fields to write; null removes a setting.
     *
     * @throws \RuntimeException If the stored settings cannot be converted; then nothing is written.
     */
    public function migrate(array $stored): array;
}

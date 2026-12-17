<?php

/**
 * The update that marks an installation from a version without sender details for the notice after
 * the update.
 *
 * Use cases UC-04, step 1, and UC-03. Requirements ANF-KERN-742 (c) (after an update the plugin shows
 * the administrators a notice with a link to the field while the open item exists; a new installation
 * does not show it) and ANF-KERN-627 (one write of the update, completely or not at all).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\Clock;
/**
 * Stores the time of the update in {@see CoreSettings::MAIL_SENDER_NOTICE}.
 *
 * The mark is no setting of the catalog and weakens nothing: it only tells that the installation came
 * from a version before the sender details. Whether the notice shows is decided at each view
 * ({@see CoreSettings::senderNoticeDueIn()}): only while an area lacks sender details; a footer stored
 * before the update counts as filled in. A new installation runs no update and so never gets the
 * mark. Once stored, the mark stays; a second update leaves it as it is.
 *
 * ```php
 * $lifecycle = new Lifecycle(..., migrations: [new SenderNoticeUpdate($clock)]);
 * ```
 */
final class SenderNoticeUpdate implements \TuurioId\Core\Settings\Api\SettingsMigration
{
    /**
     * The first version with sender details; an update from an earlier one gets the mark.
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
     * @return bool True if that version had no sender details.
     */
    public function appliesTo(string $previousVersion): bool
    {
        return version_compare($previousVersion, self::FIRST_VERSION, '<');
    }
    /**
     * Returns the mark with the time of the update, unless one is stored.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return array<string, mixed> The mark, or nothing if it is already stored.
     */
    public function migrate(array $stored): array
    {
        return is_int($stored[\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NOTICE] ?? null) ? [] : [\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NOTICE => $this->clock->now()];
    }
}

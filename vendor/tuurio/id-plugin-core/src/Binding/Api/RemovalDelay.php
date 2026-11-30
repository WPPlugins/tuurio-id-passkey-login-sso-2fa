<?php

/**
 * The host's word on whether the plugin's data may be deleted yet.
 *
 * Use case UC-05, steps 5 and 6, F1. Requirements ANF-KERN-739 (draft: if the binding reports that
 * sessions through Tuurio are safely invalid only after a period, the core postpones the deletion of
 * the data, names the time left and deletes nothing until the binding confirms), ANF-KERN-629 (2) (the
 * sessions end before the data are deleted) and ANF-KERN-204.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by a system binding whose host cannot forget a session at once.
 *
 * Why. In some session stores of a host a session ended by the plugin is invalid only because the
 * plugin's own note says so; the host itself drops it when its period of inactivity has passed. If the
 * plugin's data were deleted before that, the note would go and the session would count again. Only the
 * binding knows the store and the period.
 *
 * The core asks after it ended every session through Tuurio and before it deletes anything. The answer
 * never throws to delete: a binding that cannot tell answers a time above zero.
 */
interface RemovalDelay
{
    /**
     * Tells how long the plugin's data must still stay.
     *
     * @return int Seconds until every session through Tuurio that was ended is invalid without the
     *             plugin's data; 0 if the data may be deleted now.
     *
     * @throws \RuntimeException If the host cannot tell; then nothing is deleted.
     *
     * @phpstan-impure
     */
    public function secondsUntilDataMayGo(): int;
}

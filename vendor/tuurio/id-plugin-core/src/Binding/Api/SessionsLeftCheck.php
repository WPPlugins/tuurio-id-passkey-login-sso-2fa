<?php

/**
 * The host's own final check of the sessions through Tuurio when the sign-in through Tuurio ends.
 *
 * Use case UC-05, steps 4 and 5, F1. Requirements ANF-KERN-204 (ending a session makes it invalid on the
 * server at once, also for switching off and removal), ANF-KERN-628 (5) and ANF-KERN-629 (2) (every
 * session through Tuurio ends on every way; on a removal before the data are deleted) and ANF-KERN-142
 * (the result is checked after writing and a deviation is reported and logged).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Optional; implemented by a system binding whose host keeps sessions in a store of its own beside the
 * list the core reads through {@see HostSessions::coreSessions()}.
 *
 * Why: the core ends the sessions of its list, but a session through Tuurio that the host still holds
 * without an entry of that list, for example after an earlier write failed part-way, is invisible to
 * it. The binding looks at the host's own store and tells the core, so that the core reports the end of
 * the sign-in as done only after that look, and deletes the plugin's data only then.
 *
 * Binding contract: the check ends every session through Tuurio still left in the host's own store,
 * keeps every other session, reads the store again afterwards and returns what that reading shows. It
 * logs what is left itself, with what an administrator can do about it. It never throws and may be
 * called more than once; without a session through Tuurio it changes nothing and returns 0. The contract
 * test `SessionsLeftCheckContract` holds what can be checked through the interfaces.
 */
interface SessionsLeftCheck
{
    /**
     * The reason when the plugin is switched off and its data stay.
     */
    public const SWITCHED_OFF = 'switched off';
    /**
     * The reason when the plugin's data are removed.
     */
    public const REMOVED = 'removed';
    /**
     * Ends the sessions through Tuurio left in the host's own store and tells how many are still there.
     *
     * The core calls it once per end of the sign-in, after it tried to end every session of its own
     * list and before it reports the result or deletes any data.
     *
     * @param string $why {@see self::SWITCHED_OFF} or {@see self::REMOVED}, for the binding's log.
     *
     * @return int|null The number of sessions through Tuurio still left, 0 if none is left and that is
     *                  confirmed; null if the store could not be read or the result could not be
     *                  confirmed.
     *
     * @phpstan-impure
     */
    public function endSessionsLeft(string $why): ?int;
}

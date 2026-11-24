<?php

/**
 * How a guarded write of the setup ended.
 *
 * Use case UC-01, steps 4 to 7. Requirements ANF-KERN-142 (check the result after writing; on a
 * deviation undo only the own change and report a safety stop), ANF-KERN-602 and ANF-KERN-615.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

/**
 * The outcome of {@see SetupWrites::apply()}.
 */
enum SetupWriteResult
{
    /**
     * The fields were written and read back as written.
     */
    case Written;
    /**
     * The decision on the settings as stored now wrote nothing.
     */
    case Unchanged;
    /**
     * Another step of the setup was writing at the same time; nothing was written.
     */
    case Busy;
    /**
     * The fields read back differently than written; the fields that still held the own values were
     * set back to their earlier values (safety stop, ANF-KERN-142).
     */
    case Undone;
}

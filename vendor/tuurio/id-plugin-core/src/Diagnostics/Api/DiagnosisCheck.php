<?php

/**
 * One check, or a group of checks, of the diagnosis.
 *
 * Use case UC-03, steps 2 and 3, checks D1 to D14. Requirement ANF-KERN-621 (the checks; per check
 * a state and one sentence; the diagnosis changes nothing).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by every check {@see Diagnosis} runs.
 *
 * A check only reads. If it cannot finish, it throws; the diagnosis then shows every check it names
 * as not checked instead of stopping (UC-03, error F1).
 */
interface DiagnosisCheck
{
    /**
     * Names the checks this object makes.
     *
     * If {@see self::results()} throws, the diagnosis shows each of these checks as not checked under
     * its own identifier. A rule that hangs on an identifier, such as the one for the checks of the
     * connection (ANF-KERN-638 (a)), then sees that the check did not run.
     *
     * @return non-empty-list<non-empty-string> The identifiers of the results, in their order, for
     *                                          example D1 and D2.
     */
    public function identifiers(): array;
    /**
     * Runs the check.
     *
     * @return non-empty-list<DiagnosisResult> One result per check it makes, for example D1 and D2.
     *
     * @throws \RuntimeException If the check cannot finish.
     */
    public function results(): array;
}

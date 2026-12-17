<?php

/**
 * The result of a run of the diagnosis.
 *
 * Use case UC-03, step 3. Requirement ANF-KERN-621 (an overall state, in order, hint or error, and per
 * check one sentence on cause and next step, with details that can be opened).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Holds the results of all checks and derives the overall state from them.
 */
final class DiagnosisReport
{
    /**
     * Creates the report.
     *
     * @param list<DiagnosisResult> $results The results, in the order of the checks.
     * @param int                   $ranAt   Unix time of the run.
     */
    public function __construct(public readonly array $results, public readonly int $ranAt)
    {
    }
    /**
     * Returns the overall state: the worst state of any open check ({@see DiagnosisResult::open()}).
     *
     * A check that runs only when the operator switches it on, and is not switched on, does not
     * count (ANF-KERN-746 (f)).
     *
     * @return DiagnosisStatus In order, hint or error; a check that could not run counts as a hint.
     */
    public function overall(): \TuurioId\Core\Diagnostics\Api\DiagnosisStatus
    {
        $worst = \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok;
        foreach ($this->results as $result) {
            if ($result->open() && $result->status->weight() > $worst->weight()) {
                $worst = $result->status === \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked ? \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint : $result->status;
            }
        }
        return $worst;
    }
    /**
     * Returns the result of one check.
     *
     * @param string $check The check's identifier, for example `D3`.
     *
     * @return DiagnosisResult|null The result, or null if the check did not run.
     */
    public function result(string $check): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        foreach ($this->results as $result) {
            if ($result->check === $check) {
                return $result;
            }
        }
        return null;
    }
}

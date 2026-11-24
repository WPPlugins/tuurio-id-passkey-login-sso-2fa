<?php

/**
 * The state of one check of the diagnosis.
 *
 * Use case UC-03, step 2. Requirements ANF-KERN-621 (an overall state: in order, hint, error) and
 * ANF-KERN-623 (D12 "not checked").
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * The three states the diagnosis shows.
 */
enum DiagnosisStatus : string
{
    /**
     * In order.
     */
    case Ok = 'ok';
    /**
     * Works, but something should be done.
     */
    case Hint = 'hint';
    /**
     * Does not work as it should.
     */
    case Error = 'error';
    /**
     * Could not be checked, for example because the check would need an answer that did not come; the
     * overall state counts it as a hint (ANF-KERN-623: D12 "not checked").
     */
    case NotChecked = 'not_checked';
    /**
     * Returns the weight of the state in the overall state.
     *
     * @return int 0 in order, 1 hint or not checked, 2 error.
     */
    public function weight(): int
    {
        return match ($this) {
            self::Ok => 0,
            self::Hint, self::NotChecked => 1,
            self::Error => 2,
        };
    }
}

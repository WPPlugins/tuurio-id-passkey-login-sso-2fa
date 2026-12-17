<?php

/**
 * What one check of the system binding found.
 *
 * Use case UC-03, step 3. Requirements ANF-KERN-621 (per check a state and one sentence on cause and
 * next step; details with measured values can be opened) and ANF-KERN-703 (the sentence about the host
 * system is the binding's).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Holds the state, the key of the binding's sentence, the values of its placeholders and the details;
 * {@see Diagnosis} turns it into a {@see DiagnosisResult} with the check's identifier and the time.
 */
final class HostCheckOutcome
{
    /**
     * Creates the outcome after checking its form.
     *
     * @param DiagnosisStatus                       $status     The state.
     * @param string                                $messageKey The key of the binding's own translated
     *                                                          sentence on cause and next step, of the
     *                                                          form of {@see ResidualRisk::HOST_KEY_PATTERN}.
     * @param list<string>                          $values     The values of the sentence's placeholders,
     *                                                          in their order.
     * @param array<string,int|string|list<string>> $details    Measured values by name, for example the
     *                                                          active plugins as `name version`; never a
     *                                                          secret or a person's data.
     * @param bool                                  $urgent     For a hint: whether the check marks it
     *                                                          as urgent ({@see DiagnosisResult::urgent()},
     *                                                          ANF-KERN-638 (a)). False for every other
     *                                                          state, which decides by itself.
     * @param bool                                  $notSwitchedOn For a check that could not run:
     *                                                          whether it runs only when the operator
     *                                                          switches it on and is not switched on
     *                                                          ({@see DiagnosisResult::open()},
     *                                                          ANF-KERN-638 (b), ANF-KERN-746 (f)).
     *
     * @throws InvalidInput If the key has another form, or an outcome that is no hint is marked as
     *                      an urgent hint, or an outcome of a check that ran is marked as not
     *                      switched on.
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status, public readonly string $messageKey, public readonly array $values = [], public readonly array $details = [], public readonly bool $urgent = \false, public readonly bool $notSwitchedOn = \false)
    {
        if (preg_match(\TuurioId\Core\Diagnostics\Api\ResidualRisk::HOST_KEY_PATTERN, $messageKey) !== 1) {
            throw new InvalidInput('A check of the binding names a key of another form');
        }
        if ($urgent && $status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint) {
            throw new InvalidInput('Only a hint can be marked as an urgent hint; the state decides for every other outcome');
        }
        if ($notSwitchedOn && $status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked) {
            throw new InvalidInput('Only a check that could not run can be marked as not switched on');
        }
    }
}

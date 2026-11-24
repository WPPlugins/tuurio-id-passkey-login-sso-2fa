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
     *
     * @throws InvalidInput If the key has another form.
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status, public readonly string $messageKey, public readonly array $values = [], public readonly array $details = [])
    {
        if (preg_match(\TuurioId\Core\Diagnostics\Api\ResidualRisk::HOST_KEY_PATTERN, $messageKey) !== 1) {
            throw new InvalidInput('A check of the binding names a key of another form');
        }
    }
}

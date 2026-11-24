<?php

/**
 * The result of the test sign-in, step by step.
 *
 * Use case UC-03 (D10). Requirement ANF-KERN-622 (the result of every step: forwarding, return,
 * redemption of the code, check of the ID token; the step that failed is named).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the state of each step: passed, failed, or not reached because an earlier step failed.
 */
final class TestSignInResult
{
    /**
     * The steps in their order.
     */
    public const STEPS = ['redirect', 'return', 'redeem', 'token'];
    /**
     * Creates the result.
     *
     * @param string|null $failedStep The step that failed, one of {@see self::STEPS}; null if all
     *                                passed.
     * @param string      $reason     The reason of the failure as the log names it; empty if all
     *                                passed. It never holds a token, a code or a text of Tuurio.
     * @param int         $at         Unix time of the result.
     *
     * @throws InvalidInput If the step is none of {@see self::STEPS}.
     */
    public function __construct(public readonly ?string $failedStep, public readonly string $reason, public readonly int $at)
    {
        if ($failedStep !== null && !in_array($failedStep, self::STEPS, \true)) {
            throw new InvalidInput('The step of the test sign-in is unknown');
        }
    }
    /**
     * Tells whether every step passed.
     *
     * @return bool True if no step failed.
     */
    public function passed(): bool
    {
        return $this->failedStep === null;
    }
    /**
     * Returns each step with its state.
     *
     * @return list<array{UserMessage, DiagnosisStatus}> The label of each step and its state: in order,
     *                                                   error, or not checked if it was not reached.
     */
    public function steps(): array
    {
        $labels = ['redirect' => UserMessage::TestSignInStepRedirect, 'return' => UserMessage::TestSignInStepReturn, 'redeem' => UserMessage::TestSignInStepRedeem, 'token' => UserMessage::TestSignInStepToken];
        $reached = \true;
        $steps = [];
        foreach (self::STEPS as $step) {
            if (!$reached) {
                $steps[] = [$labels[$step], \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked];
                continue;
            }
            if ($step === $this->failedStep) {
                $steps[] = [$labels[$step], \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error];
                $reached = \false;
                continue;
            }
            $steps[] = [$labels[$step], \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok];
        }
        return $steps;
    }
    /**
     * Returns the result as check D10 of the diagnosis.
     *
     * @return DiagnosisResult The result with the failed step and its reason as details.
     */
    public function asDiagnosis(): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(\TuurioId\Core\Diagnostics\Api\TestSignIn::CHECK, $this->passed() ? \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok : \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, $this->passed() ? UserMessage::TestSignInPassed : UserMessage::TestSignInFailed, ['failed_step' => (string) $this->failedStep, 'reason' => $this->reason], $this->at, 'test sign-in of the administrator');
    }
    /**
     * Returns the value to store.
     *
     * @return string The result as a JSON object.
     */
    public function encode(): string
    {
        return StrictJson::encode(['step' => (string) $this->failedStep, 'reason' => $this->reason, 'at' => $this->at]);
    }
    /**
     * Reads a stored result.
     *
     * @param string $stored The stored value.
     *
     * @return self The result.
     *
     * @throws InvalidInput If the value is no result of this form.
     */
    public static function decode(string $stored): self
    {
        $value = StrictJson::decodeObject($stored);
        $step = StrictJson::requiredString($value, 'step');
        return new self($step === '' ? null : $step, StrictJson::requiredString($value, 'reason'), StrictJson::requiredInt($value, 'at'));
    }
}

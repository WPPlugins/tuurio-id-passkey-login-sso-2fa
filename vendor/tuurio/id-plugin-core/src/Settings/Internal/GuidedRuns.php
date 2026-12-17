<?php

/**
 * The stored run of the guided setup and the lock of its steps.
 *
 * Use case UC-01, step 3, errors F5 and F6. Requirements ANF-KERN-602 (1) (polls one at a time, one
 * fixed key per attempt, the run ended once it is completed, cancelled or replaced) and ANF-KERN-136
 * (the forms of a run act only on that run).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads and takes the run in the short-lived store and runs one step at a time.
 *
 * Example:
 *
 * ```php
 * $run = $runs->stored();
 * $purpose = GuidedRuns::bound(GuidedSetup::PURPOSE_CONTINUE, $run);
 * ```
 */
final class GuidedRuns
{
    /**
     * Beginning of the value that stands for a run in the moment it is taken out of the store; no
     * reader takes it for a run.
     */
    private const TAKEN_PREFIX = 'taken:';
    /**
     * Creates the store of the run.
     *
     * @param ShortLivedStore $store     Holds the run and the lock of the steps.
     * @param CoreResponses   $responses Builder of redirects.
     * @param RandomSource    $random    Source of the owner of the lock and of the taken mark.
     */
    public function __construct(private readonly ShortLivedStore $store, private readonly CoreResponses $responses, private readonly RandomSource $random)
    {
    }
    /**
     * Reads the open run, if there is one.
     *
     * @return GuidedRun|null The run, or null if none is stored.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function stored(): ?\TuurioId\Core\Settings\Internal\GuidedRun
    {
        $stored = $this->store->get(\TuurioId\Core\Settings\Internal\GuidedRun::KEY);
        return $stored === null ? null : \TuurioId\Core\Settings\Internal\GuidedRun::decode($stored);
    }
    /**
     * Takes the run out of the store only if it is still stored exactly so, in one indivisible step.
     *
     * The run is replaced by a value no reader takes for a run, which is then removed; a run cancelled,
     * replaced or ended meanwhile stays as it is.
     *
     * @param string $encoded The run as this step read or wrote it last.
     *
     * @return bool True if the run was still stored so and is now taken out.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function takeIfCurrent(string $encoded): bool
    {
        $taken = self::TAKEN_PREFIX . bin2hex($this->random->bytes(16));
        if (!$this->store->replace(\TuurioId\Core\Settings\Internal\GuidedRun::KEY, $encoded, $taken, GuidedSetup::STEP_SECONDS)) {
            return \false;
        }
        if ($this->store->get(\TuurioId\Core\Settings\Internal\GuidedRun::KEY) === $taken) {
            $this->store->delete(\TuurioId\Core\Settings\Internal\GuidedRun::KEY);
        }
        return \true;
    }
    /**
     * Runs one step of the guided way under the lock of the steps.
     *
     * The lock is held from the step's first request to Tuurio to its last write and released only if it
     * is still the own one; a store that fails on releasing leaves it to expire after
     * {@see GuidedSetup::STEP_SECONDS}.
     *
     * @param string                       $target The setup page.
     * @param UserMessage                  $busy   The message if another step holds the lock.
     * @param \Closure(): ResponseInterface $step   The step.
     *
     * @return ResponseInterface The step's answer, or the redirect with the message if another step runs.
     *
     * @throws \RuntimeException If the store fails or the step throws.
     */
    public function oneStep(string $target, UserMessage $busy, \Closure $step): ResponseInterface
    {
        $owner = bin2hex($this->random->bytes(16));
        if (!$this->store->add(GuidedSetup::STEP_KEY, $owner, GuidedSetup::STEP_SECONDS)) {
            return $this->responses->withMessage($target, $busy);
        }
        try {
            return $step();
        } finally {
            try {
                if ($this->store->get(GuidedSetup::STEP_KEY) === $owner) {
                    $this->store->delete(GuidedSetup::STEP_KEY);
                }
            } catch (\RuntimeException) {
                // The lock expires on its own.
            }
        }
    }
    /**
     * Binds the purpose of a form of an open run to that run.
     *
     * "Continue" and "cancel" of a tab that still shows an older run then fail on the newer run
     * instead of acting on it (ANF-KERN-136): the purpose names the run by a digest of Tuurio's
     * identifier, which is not secret but is not shown either.
     *
     * @param string         $purpose The purpose of the form.
     * @param GuidedRun|null $run     The run the form belongs to.
     *
     * @return string The purpose for this run.
     */
    public static function bound(string $purpose, ?\TuurioId\Core\Settings\Internal\GuidedRun $run): string
    {
        return $run === null ? $purpose : $purpose . ':' . substr(hash('sha256', $run->handoffId), 0, 16);
    }
}

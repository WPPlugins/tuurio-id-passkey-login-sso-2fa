<?php

/**
 * What the module of a critical operation supplies so that the core can protect and run it.
 *
 * Use cases UC-02, UC-05, UC-06, UC-09, UC-15, UC-20, UC-21 and UC-25. Requirements ANF-KERN-421 and
 * ANF-KERN-422 (every critical operation, also one of the host system or of an extension, runs only
 * after the core's checks), ANF-KERN-423 (executed exactly as requested, after checking that subject,
 * rights and settings did not change) and ANF-KERN-136 (the state checked in one indivisible step
 * immediately before the effect).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Implemented by the module that offers a critical operation, by the system binding for an operation of
 * the host (for example removing the plugin or changing an administrator's role) and by an extension
 * for an operation it marks as critical.
 *
 * The handler never runs the operation on its own: it hands the request to
 * {@see CriticalOperations::begin()}, and the core calls {@see self::execute()} only after the renewed
 * sign-in and, where switched on, the approval of a second administrator.
 */
interface CriticalOperationHandler
{
    /**
     * Describes the state the operation relies on, read now.
     *
     * The core calls it when the operation is asked for and again before it runs; a different answer
     * means the subject, the rights or the settings changed, and the operation does not run
     * (ANF-KERN-423 (2)). The answer must not contain secrets; a hash of the relevant values is enough.
     *
     * @param OperationRequest $request The request.
     *
     * @return string A fingerprint of the state, for example a hash of the values the operation changes.
     *
     * @throws \RuntimeException If the state cannot be read; the operation then does not run.
     *
     * @phpstan-impure
     */
    public function state(\TuurioId\Core\Protection\Api\OperationRequest $request): string;
    /**
     * Runs the operation exactly as requested.
     *
     * The handler compares the state with the expected one again inside its own write, in one
     * indivisible step where its store allows that (ANF-KERN-136), and changes nothing if it differs.
     * If it fails part-way, it undoes only its own change (ANF-KERN-142).
     *
     * @param OperationRequest $request       The request, unchanged since it was asked for.
     * @param OperationActors  $actors        The requester and, after a four-eyes approval, the approver.
     * @param string           $expectedState The state from {@see self::state()} when it was asked for.
     *
     * @return bool True if the operation ran; false if the state differed and nothing changed.
     *
     * @throws \RuntimeException If the operation failed.
     */
    public function execute(\TuurioId\Core\Protection\Api\OperationRequest $request, \TuurioId\Core\Protection\Api\OperationActors $actors, string $expectedState): bool;
}

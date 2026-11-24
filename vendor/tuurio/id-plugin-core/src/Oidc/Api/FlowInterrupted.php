<?php

/**
 * A failure of the host while the return of a known flow is checked.
 *
 * Use case UC-12, error F10. Requirement ANF-KERN-138 (1): every answer to a return goes to the area of
 * the website on which the flow began, an unexpected failure included.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Carries the flow's context together with the host's failure, so the answer goes to the flow's area.
 *
 * {@see AuthorizationFlows::complete()} throws it when the host fails after the flow record was read,
 * for example the store while the metadata or the keys are read again. Before that point the flow is
 * unknown, and a failure of the host passes unchanged.
 */
final class FlowInterrupted extends \RuntimeException
{
    /**
     * Wraps the host's failure.
     *
     * @param FlowContext       $context The context recorded when the flow began.
     * @param \RuntimeException $failure The host's failure, kept as the previous exception.
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FlowContext $context, \RuntimeException $failure)
    {
        parent::__construct('The host failed while the return of a known flow was checked', 0, $failure);
    }
}

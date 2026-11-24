<?php

/**
 * A flow that begins once more without `profile`, because Tuurio refused its scopes.
 *
 * Use case UC-12, step 4, and UC-08, step 2. Requirements ANF-KERN-301 (one restart without
 * `profile`, with the same purpose, target, `login_hint` and values) and ANF-KERN-143 (the website
 * learns that `profile` is missing).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Carries the refused flow's context and the start of the new flow to the caller.
 *
 * Not a failure: the caller sends the browser to the new authorization request. It is no
 * `\RuntimeException`, so no handler of host failures takes it for one.
 */
final class FlowRestart extends \Exception
{
    /**
     * Creates the restart.
     *
     * @param FlowContext $context The context of the refused flow.
     * @param FlowStart   $start   The address of the new authorization request and the binding cookie.
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FlowContext $context, public readonly \TuurioId\Core\Oidc\Api\FlowStart $start)
    {
        parent::__construct('Tuurio refused the scopes; the flow begins once more without profile');
    }
}

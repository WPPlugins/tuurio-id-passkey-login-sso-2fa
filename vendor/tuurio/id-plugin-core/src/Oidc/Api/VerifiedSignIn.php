<?php

/**
 * A completed flow: its context and the checked claims of the person.
 *
 * Use case UC-12, steps 3 to 5. Requirements ANF-KERN-305 and ANF-KERN-136 (the caller compares the
 * connection of the flow with the connection at the moment of its effect).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Settings\Api\Connection;
/**
 * Hands the result of {@see AuthorizationFlows::complete()} to the module that acts on it.
 */
final class VerifiedSignIn
{
    /**
     * Creates the result.
     *
     * @param FlowContext    $context    What the flow recorded at its start.
     * @param IdentityClaims $identity   The checked claims.
     * @param Connection     $connection The connection the flow began with and was completed under;
     *                                   the caller checks immediately before and after its effect
     *                                   that it is still the website's connection (ANF-KERN-136).
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FlowContext $context, public readonly \TuurioId\Core\Oidc\Api\IdentityClaims $identity, public readonly Connection $connection)
    {
    }
}

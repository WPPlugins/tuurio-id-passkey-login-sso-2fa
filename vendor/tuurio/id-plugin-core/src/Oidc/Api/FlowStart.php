<?php

/**
 * The redirect to Tuurio that begins a flow.
 *
 * Use case UC-12, steps 1 and 2. Requirements ANF-KERN-301 and ANF-KERN-302.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Holds the authorization address and the cookie that binds the flow to the browser.
 */
final class FlowStart
{
    /**
     * Creates the start.
     *
     * @param string $authorizationUrl The address of the tenant's authorization endpoint with all
     *                                 parameters of the request.
     * @param string $bindingCookie    `Set-Cookie` header value of the browser binding.
     */
    public function __construct(public readonly string $authorizationUrl, public readonly string $bindingCookie)
    {
    }
}

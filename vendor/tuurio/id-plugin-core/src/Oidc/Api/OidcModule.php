<?php

/**
 * Module description of Oidc, sign-in with Tuurio and validation of tokens.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Oidc: sign-in with Tuurio and validation of tokens.
 *
 * Purpose: Starts the sign-in at the tenant's Tuurio domain and validates every ID token and logout token completely, signature included.
 *
 * Requirements: ANF-KERN-301 to ANF-KERN-314.
 *
 * Interfaces: {@see AuthorizationFlows} (start a flow to Tuurio and complete it once: request, return, code, ID token), {@see LogoutTokens} (complete check of a logout token from Tuurio, memory of processed tokens), {@see EndSessionRequests} (the form that signs a person out of Tuurio, {@see EndSessionForm}), {@see ProviderDirectory} (checked and cached discovery, {@see SignInButton}, and the check of the connection for the setup, {@see ConnectionCheck}, ANF-KERN-603), {@see TokenRules} (accepted algorithms, clock tolerance, age of logout tokens); values {@see FlowRequest}, {@see FlowStart}, {@see FlowContext}, {@see VerifiedSignIn}, {@see IdentityClaims}, {@see VerifiedLogout}, {@see ProviderMetadata}, {@see Branding}; failures {@see OidcFailure} with {@see FailureKind}, and {@see FlowInterrupted} for a failure of the host during the return of a known flow.
 *
 * Dependencies: Shared, Binding, Settings and Protection (`Api` only); never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). HTTP only through PSR-18 with PSR-7 and PSR-17, logging only through PSR-3 (ANF-KERN-706). Signatures are checked by `firebase/php-jwt` in the module's internal part only (ANF-KERN-724; architecture rule).
 *
 * Errors: every failure is an {@see OidcFailure} with its kind and a reason for the log; it never contains a token, a code, a secret or free text from Tuurio (ANF-KERN-501). A failure of the host once a returned flow is known comes as {@see FlowInterrupted} with the flow's context, so the answer goes to the flow's area (ANF-KERN-138 (1)).
 *
 * Side effects: calls to the tenant's discovery, key set and token endpoint through the binding's PSR-18 client; flow records, cached discovery and key set, and the identifiers of processed logout tokens in the short-lived store; log entries.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Oidc\Api\OidcModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class OidcModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of Oidc.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Oidc', 'Starts the sign-in at the tenant\'s Tuurio domain and validates every ID token and logout token completely, signature included.', 'ANF-KERN-301 to ANF-KERN-314');
    }
}

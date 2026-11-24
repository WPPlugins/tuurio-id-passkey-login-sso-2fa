<?php

/**
 * The details of a sign-out at Tuurio.
 *
 * Use case UC-13, steps 4b and 5, errors F1 and F2. Requirements ANF-KERN-205 (`id_token_hint`, the
 * registered `post_logout_redirect_uri`, the website's `client_id` and a `state` of its own, as a form
 * with `POST`), ANF-KERN-308 (the logout
 * endpoint only from the checked discovery of the configured tenant domain), ANF-KERN-314 (only
 * `https://`) and ANF-KERN-613 (`ui_locales`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Oidc\Internal\LanguageTags;
use TuurioId\Core\Settings\Api\Connection;
/**
 * Builds the form for the tenant's logout endpoint.
 *
 * `client_id` names the website beside the ID token, so that Tuurio can tell the client and its true
 * reason also when the hint no longer fits; the standard has Tuurio check that both belong together
 * (STD-103 section 2). The client secret is never part of it. `state` is the value of the return
 * proof that only a checked return to this browser confirms ({@see \TuurioId\Core\Session\Api\SignOut::returned()}).
 *
 * Module description: see {@see OidcModule}.
 */
final class EndSessionRequests
{
    /**
     * Creates the builder.
     *
     * @param ProviderDirectory $provider The tenant's checked discovery.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Api\ProviderDirectory $provider)
    {
    }
    /**
     * Builds the sign-out form.
     *
     * @param Connection  $connection    The website's connection.
     * @param string      $idToken       The ID token of the website session that ended.
     * @param string      $postLogoutUrl The return page registered at Tuurio.
     * @param string|null $language      The language of the page, sent as `ui_locales`.
     * @param string|null $state         The value of the return proof, sent as `state`; null for none.
     *
     * @return EndSessionForm The address and the fields.
     *
     * @throws OidcFailure Of kind {@see FailureKind::Unreachable} or {@see FailureKind::Misconfigured}
     *                     if the discovery is not available, or of kind
     *                     {@see FailureKind::Misconfigured} if it names no `https://` logout endpoint.
     */
    public function formFor(
        Connection $connection,
        #[\SensitiveParameter]
        string $idToken,
        string $postLogoutUrl,
        ?string $language,
        #[\SensitiveParameter]
        ?string $state = null
    ): \TuurioId\Core\Oidc\Api\EndSessionForm
    {
        $endpoint = $this->provider->metadata($connection->issuer)->endSessionEndpoint ?? throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Misconfigured, 'Discovery names no logout endpoint');
        $fields = ['id_token_hint' => $idToken, 'post_logout_redirect_uri' => $postLogoutUrl, 'client_id' => $connection->clientId];
        if ($state !== null) {
            $fields['state'] = $state;
        }
        $uiLocales = LanguageTags::forUiLocales($language);
        if ($uiLocales !== null) {
            $fields['ui_locales'] = $uiLocales;
        }
        return new \TuurioId\Core\Oidc\Api\EndSessionForm($endpoint, $fields);
    }
}

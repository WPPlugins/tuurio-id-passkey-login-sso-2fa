<?php

/**
 * Redeems an authorization code at the tenant's token endpoint.
 *
 * Use case UC-12, step 4. Requirements ANF-KERN-304 (redeem at once and only at the token endpoint of
 * the checked discovery, with the PKCE verifier, the exact redirect address and the website's
 * credentials), ANF-KERN-208 (the access token is discarded), ANF-KERN-501 (of an error answer only
 * error code, status, content type and length go to the log) and ANF-KERN-506 (`access_denied`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Sends the code once and returns the ID token, with the access token for the one request to UserInfo
 * ({@see self::redeemTokens()}); the code is never sent a second time.
 *
 * The website authenticates with HTTP Basic. Client ID and secret are form-encoded before Base64, as
 * RFC 6749 section 2.3.1 requires, so a secret with special characters works.
 */
final class TokenExchange
{
    /**
     * The error codes of RFC 6749 sections 4.1.2.1 and 5.2 the log keeps as they are.
     *
     * @var list<string>
     */
    private const ERROR_CODES = ['invalid_request', 'invalid_client', 'invalid_grant', 'unauthorized_client', 'unsupported_grant_type', 'invalid_scope', 'access_denied', 'server_error', 'temporarily_unavailable'];
    /**
     * Creates the exchange.
     *
     * @param HttpFetcher        $fetcher The HTTP access.
     * @param ClientSecretSource $secrets The website's client secret.
     * @param LoggerInterface    $logger  The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Internal\HttpFetcher $fetcher, private readonly ClientSecretSource $secrets, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Redeems a code.
     *
     * @param ProviderMetadata $metadata    The tenant's checked metadata.
     * @param string           $clientId    The website's client ID.
     * @param string           $code        The code from the return.
     * @param string           $redirectUri The exact redirect address of the request.
     * @param string           $verifier    The PKCE verifier of the flow.
     *
     * @return string The ID token, not yet checked.
     *
     * @throws OidcFailure With the kind that matches Tuurio's answer: `invalid_grant` means the code
     *                     expired or was used, `access_denied` a refusal, `invalid_client` rejected
     *                     credentials; network and server errors mean unreachable.
     */
    public function redeem(
        ProviderMetadata $metadata,
        string $clientId,
        #[\SensitiveParameter]
        string $code,
        string $redirectUri,
        #[\SensitiveParameter]
        string $verifier
    ): string
    {
        return $this->redeemTokens($metadata, $clientId, $code, $redirectUri, $verifier)->idToken;
    }
    /**
     * Redeems a code and returns the ID token with the access token.
     *
     * The access token serves only the request to UserInfo for the person's name in the same call
     * (ANF-KERN-143); the caller discards it right after, and nothing stores it (ANF-KERN-208).
     *
     * @param ProviderMetadata $metadata    The tenant's checked metadata.
     * @param string           $clientId    The website's client ID.
     * @param string           $code        The code from the return.
     * @param string           $redirectUri The exact redirect address of the request.
     * @param string           $verifier    The PKCE verifier of the flow.
     *
     * @return TokenAnswer The ID token, not yet checked, and the access token, or null for none.
     *
     * @throws OidcFailure As {@see self::redeem()}.
     */
    public function redeemTokens(
        ProviderMetadata $metadata,
        string $clientId,
        #[\SensitiveParameter]
        string $code,
        string $redirectUri,
        #[\SensitiveParameter]
        string $verifier
    ): \TuurioId\Core\Oidc\Internal\TokenAnswer
    {
        try {
            $secret = $this->secrets->clientSecret();
        } catch (\RuntimeException) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Client secret is not readable');
        }
        if ($secret === '') {
            throw new OidcFailure(FailureKind::NotConfigured, 'No client secret is stored');
        }
        $result = $this->fetcher->postForm($metadata->tokenEndpoint, ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirectUri, 'code_verifier' => $verifier], 'Basic ' . base64_encode(urlencode($clientId) . ':' . urlencode($secret)));
        if ($result->status === 200 && $result->contentType === 'application/json') {
            // The ID token and the access token leave this method, the access token only for the one
            // request to UserInfo; any refresh token is discarded here and nothing is stored
            // (ANF-KERN-207, ANF-KERN-208).
            try {
                $answer = $result->json();
                $idToken = StrictJson::requiredString($answer, 'id_token');
            } catch (InvalidInput) {
                throw new OidcFailure(FailureKind::Rejected, 'Token answer has no valid ID token');
            }
            try {
                $accessToken = StrictJson::optionalString($answer, 'access_token');
            } catch (InvalidInput) {
                $accessToken = null;
            }
            return new \TuurioId\Core\Oidc\Internal\TokenAnswer($idToken, $accessToken === '' ? null : $accessToken);
        }
        $error = null;
        if ($result->contentType === 'application/json') {
            try {
                $error = StrictJson::optionalString($result->json(), 'error');
            } catch (InvalidInput) {
                $error = null;
            }
        }
        // Only an error code of RFC 6749 sections 4.1.2.1 and 5.2 is kept; any other text could carry
        // what the request sent, and is noted as `other` (ANF-KERN-501, ANF-KERN-631).
        if ($error !== null && !in_array($error, self::ERROR_CODES, \true)) {
            $error = 'other';
        }
        $this->logger->notice('tuurio-id.token-endpoint.error', ['error' => $error] + $result->logDetails());
        throw match ($error) {
            'invalid_grant' => new OidcFailure(FailureKind::Expired, 'Tuurio no longer accepts the code', null, $error),
            'access_denied' => new OidcFailure(FailureKind::AccessDenied, 'Tuurio refused the code', null, $error),
            'invalid_client' => new OidcFailure(FailureKind::Misconfigured, 'Tuurio rejected the client credentials', null, $error),
            default => new OidcFailure(FailureKind::Rejected, 'Token endpoint answered with an error', null, $error),
        };
    }
}

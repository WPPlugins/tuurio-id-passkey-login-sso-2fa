<?php

/**
 * Calls to Tuurio through the system binding's PSR-18 client.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-706 (PSR-18 with PSR-7 and PSR-17 only),
 * ANF-KERN-314 (only `https://`; a redirect in an answer is an error and is not followed) and
 * ANF-KERN-433 (answers are read within fixed limits).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Psr\Http\Client\ClientExceptionInterface;
use TuurioIdVendor\Psr\Http\Message\RequestInterface;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\OidcFailure;
/**
 * Sends one request and reads its answer, without retries.
 *
 * Retries are the caller's decision: discovery and key set may be fetched once more, the code is never
 * redeemed twice. Network errors and server errors count as "Tuurio unreachable".
 */
final class HttpFetcher
{
    /**
     * Largest body the core reads; Tuurio's documents and token answers are far smaller.
     */
    public const MAX_BODY_BYTES = 1048576;
    /**
     * Creates the fetcher.
     *
     * @param HttpServices $http The binding's client and factories.
     */
    public function __construct(private readonly HttpServices $http)
    {
    }
    /**
     * Sends a GET request.
     *
     * @param string      $url           An `https://` address from the configuration or the checked
     *                                   discovery.
     * @param string      $accept        The `Accept` header.
     * @param string|null $authorization The `Authorization` header, for UserInfo; null for none.
     *
     * @return FetchResult The answer.
     *
     * @throws OidcFailure If the address is not `https://`, Tuurio is unreachable, the answer is a
     *                     redirect or the body is too large.
     */
    public function get(
        string $url,
        string $accept,
        #[\SensitiveParameter]
        ?string $authorization = null
    ): \TuurioId\Core\Oidc\Internal\FetchResult
    {
        self::requireHttps($url);
        $request = $this->http->requests->createRequest('GET', $url)->withHeader('Accept', $accept);
        return $this->send($authorization === null ? $request : $request->withHeader('Authorization', $authorization));
    }
    /**
     * Sends a form as POST request.
     *
     * @param string                $url           An `https://` address from the checked discovery.
     * @param array<string, string> $fields        The form fields.
     * @param string                $authorization The `Authorization` header.
     *
     * @return FetchResult The answer.
     *
     * @throws OidcFailure As for {@see self::get()}.
     */
    public function postForm(
        string $url,
        #[\SensitiveParameter]
        array $fields,
        #[\SensitiveParameter]
        string $authorization
    ): \TuurioId\Core\Oidc\Internal\FetchResult
    {
        self::requireHttps($url);
        $request = $this->http->requests->createRequest('POST', $url)->withHeader('Accept', 'application/json')->withHeader('Content-Type', 'application/x-www-form-urlencoded')->withHeader('Authorization', $authorization)->withBody($this->http->streams->createStream(http_build_query($fields, '', '&', \PHP_QUERY_RFC1738)));
        return $this->send($request);
    }
    /**
     * Sends the request and reads the answer.
     *
     * The request may carry the client secret in its `Authorization` header; it is a sensitive
     * parameter, so that no trace of an exception thrown here holds it (ANF-KERN-431, ANF-KERN-501).
     *
     * @param RequestInterface $request The request.
     *
     * @return FetchResult The answer.
     *
     * @throws OidcFailure If Tuurio is unreachable, the answer is a redirect or the body too large.
     */
    private function send(
        #[\SensitiveParameter]
        RequestInterface $request
    ): \TuurioId\Core\Oidc\Internal\FetchResult
    {
        try {
            $response = $this->http->client->sendRequest($request);
            $status = $response->getStatusCode();
            if ($status >= 300 && $status < 400) {
                throw new OidcFailure(FailureKind::Misconfigured, 'Tuurio answered with a redirect, which is not followed');
            }
            if ($status >= 500) {
                throw new OidcFailure(FailureKind::Unreachable, 'Tuurio answered with a server error');
            }
            $stream = $response->getBody();
            $body = '';
            while (!$stream->eof()) {
                $chunk = $stream->read(65536);
                if ($chunk === '') {
                    break;
                }
                $body .= $chunk;
                if (strlen($body) > self::MAX_BODY_BYTES) {
                    throw new OidcFailure(FailureKind::Rejected, 'Answer from Tuurio is too large');
                }
            }
        } catch (ClientExceptionInterface|\RuntimeException $exception) {
            if ($exception instanceof OidcFailure) {
                throw $exception;
            }
            throw new OidcFailure(FailureKind::Unreachable, 'Tuurio could not be reached');
        }
        $contentType = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'))[0]));
        return new \TuurioId\Core\Oidc\Internal\FetchResult($status, $contentType, $body);
    }
    /**
     * Refuses every address that is not `https://`.
     *
     * @param string $url The address.
     *
     * @throws OidcFailure If the address does not start with `https://`.
     */
    private static function requireHttps(string $url): void
    {
        if (!str_starts_with($url, 'https://')) {
            throw new OidcFailure(FailureKind::Misconfigured, 'Address of Tuurio is not https');
        }
    }
}

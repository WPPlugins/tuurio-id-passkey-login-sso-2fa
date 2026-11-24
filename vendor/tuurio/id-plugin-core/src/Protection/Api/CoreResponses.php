<?php

/**
 * The redirects and plain answers the core answers with.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08. Requirements ANF-KERN-310 (every answer of the logout address
 * carries `Cache-Control: no-store`), ANF-KERN-312 (redirect only to pages of the own website or
 * to the tenant's endpoints), ANF-KERN-313 (the return page forwards to an address without `code` and
 * `state`), ANF-KERN-432 and ANF-KERN-501 (people see only the fixed messages).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseFactoryInterface;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Builds PSR-7 redirects with the core's page headers, and answers without a page.
 *
 * A message reaches the sign-in page or another page of the own website only as the key of a
 * {@see UserMessage} in the parameter {@see self::MESSAGE_PARAMETER}; the system binding shows the
 * translated text of a known key and ignores everything else, so no free text from an address appears
 * on a page. {@see self::withMessage()} is the one place that adds the parameter, through
 * {@see AddressQuery}, in front of a fragment of the page's address.
 */
final class CoreResponses
{
    /**
     * Query parameter that carries a message key to the sign-in page.
     */
    public const MESSAGE_PARAMETER = 'tuurio-id-message';
    /**
     * Creates the builder.
     *
     * @param ResponseFactoryInterface $responses PSR-17 factory of the system binding.
     */
    public function __construct(private readonly ResponseFactoryInterface $responses)
    {
    }
    /**
     * Builds a redirect.
     *
     * @param string       $location   An address the caller has validated: a page of the own website
     *                                 or an endpoint from the tenant's checked discovery.
     * @param list<string> $setCookies `Set-Cookie` header values to send along.
     *
     * @return ResponseInterface Status 302 with `Location`, the page headers and the cookies.
     */
    public function redirect(string $location, array $setCookies = []): ResponseInterface
    {
        $response = $this->responses->createResponse(302)->withHeader('Location', $location);
        foreach (\TuurioId\Core\Protection\Api\PageHeaders::forCorePage() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        foreach ($setCookies as $cookie) {
            $response = $response->withAddedHeader('Set-Cookie', $cookie);
        }
        return $response;
    }
    /**
     * Builds an answer without a page, for calls from server to server.
     *
     * @param int $status The HTTP status, for example 200 or 400.
     *
     * @return ResponseInterface The answer with `Cache-Control: no-store` and an empty body.
     */
    public function status(int $status): ResponseInterface
    {
        return $this->responses->createResponse($status)->withHeader('Cache-Control', 'no-store');
    }
    /**
     * Builds a redirect to the sign-in page that shows a fixed message.
     *
     * @param SiteAddress $site    The website address the request belongs to.
     * @param UserMessage $message The message.
     *
     * @return ResponseInterface The redirect.
     */
    public function toSignInPage(SiteAddress $site, UserMessage $message): ResponseInterface
    {
        return $this->withMessage($site->signInPageUrl, $message);
    }
    /**
     * Builds a redirect to a page of the own website that shows a fixed message.
     *
     * @param string      $location A page of the own website the caller has validated, for example
     *                              the plugin's settings page.
     * @param UserMessage $message  The message.
     *
     * @return ResponseInterface The redirect, with the message key in {@see self::MESSAGE_PARAMETER}.
     */
    public function withMessage(string $location, UserMessage $message): ResponseInterface
    {
        return $this->redirect(AddressQuery::append($location, [self::MESSAGE_PARAMETER => $message->value]));
    }
}

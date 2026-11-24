<?php

/**
 * The answer of the website's return address to the call of check D14.
 *
 * Use case UC-03 (D14). Requirement ANF-KERN-621 D14 and (5) (the website calls its own return address
 * from inside without a sign-in flow arising; an answer of a blocking rule in front of it is told
 * apart from the core's own answer).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseFactoryInterface;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
/**
 * Recognises the call by its one query parameter and answers it with an empty page that repeats the
 * value of the call in a header.
 *
 * The binding asks {@see self::answer()} first in the handler of the return address and passes every
 * request it does not answer to the sign-in. The answer reads nothing and writes nothing; it repeats a
 * value only of the form the check sends, so it cannot carry anything else into a page. Only the core
 * at this website knows the value of a call, so a firewall or a cache that answers instead cannot
 * produce the header.
 *
 * Example, in the binding's handler of the return address:
 *
 * ```php
 * return ReturnProbe::answer($request, $responses) ?? $signIn->complete($request);
 * ```
 */
final class ReturnProbe
{
    /**
     * The query parameter of the call.
     */
    public const PARAMETER = 'tuurio_id_probe';
    /**
     * The header of the answer that repeats the value.
     */
    public const HEADER = 'X-Tuurio-Id-Probe';
    /**
     * Form of the value: 32 random bytes in Base64url.
     */
    public const VALUE_PATTERN = '/^[A-Za-z0-9_-]{43}$/D';
    /**
     * Prevents instances; the class offers its static answer only.
     */
    private function __construct()
    {
    }
    /**
     * Answers the call of check D14.
     *
     * @param ServerRequestInterface   $request   The request to the return address.
     * @param ResponseFactoryInterface $responses Builds the answer.
     *
     * @return ResponseInterface|null The answer `204` with the header, or null if the request is no
     *                                such call and goes to the sign-in.
     */
    public static function answer(ServerRequestInterface $request, ResponseFactoryInterface $responses): ?ResponseInterface
    {
        $query = $request->getUri()->getQuery();
        if ($request->getMethod() !== 'GET' || preg_match('/^' . self::PARAMETER . '=([A-Za-z0-9_-]{43})$/D', $query, $match) !== 1) {
            return null;
        }
        return $responses->createResponse(204)->withHeader(self::HEADER, $match[1])->withHeader('Cache-Control', 'no-store')->withHeader('X-Content-Type-Options', 'nosniff');
    }
}

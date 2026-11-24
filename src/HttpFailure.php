<?php

/**
 * A call to Tuurio that did not produce an answer.
 *
 * Use cases UC-01, UC-12 and UC-14. Requirements ANF-KERN-706 (PSR-18: a call without an answer is a
 * network error), ANF-WP-401 (a call whose certificate check could not be enforced is an error) and
 * ANF-KERN-314 (a call that cannot go through cURL with the minimum TLS version is an error).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Client\NetworkExceptionInterface;
use TuurioIdVendor\Psr\Http\Message\RequestInterface;
/**
 * Carries the request; the message names only what failed, never the text of WordPress or of the
 * server, so nothing of the answer reaches the log (ANF-KERN-501).
 */
final class HttpFailure extends \RuntimeException implements NetworkExceptionInterface
{
    /**
     * Creates the failure.
     *
     * @param RequestInterface $request The request that failed.
     * @param string           $message What failed, in one fixed sentence.
     */
    public function __construct(private readonly RequestInterface $request, string $message)
    {
        parent::__construct($message);
    }
    /**
     * {@inheritDoc}
     */
    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}

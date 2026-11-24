<?php

/**
 * Result of checking the current website session on a request.
 *
 * Use case UC-12. Requirements ANF-KERN-204, ANF-KERN-206 and ANF-KERN-207.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Shared\Api\AccountRef;
/**
 * Tells the system binding how to continue the request.
 *
 * {@see self::STATE_ENDED}: the session has ended on the server; the binding treats the rest of the
 * request as signed out. {@see self::STATE_REDIRECT}: the binding sends {@see self::$response}, a
 * redirect to Tuurio for the check with `prompt=none`, instead of the page.
 */
final class SessionCheck
{
    /**
     * The request belongs to no session.
     */
    public const STATE_NONE = 'none';
    /**
     * The session did not begin through Tuurio; the core does not manage it.
     */
    public const STATE_NOT_THROUGH_TUURIO = 'not_through_tuurio';
    /**
     * The session is valid; the request continues.
     */
    public const STATE_VALID = 'valid';
    /**
     * The session has ended.
     */
    public const STATE_ENDED = 'ended';
    /**
     * The session is checked at Tuurio; the binding sends the redirect.
     */
    public const STATE_REDIRECT = 'redirect';
    /**
     * Creates the result.
     *
     * @param string                 $state    One of the `STATE_` constants.
     * @param AccountRef|null        $account  The signed-in account for {@see self::STATE_VALID}.
     * @param ResponseInterface|null $response The redirect for {@see self::STATE_REDIRECT}.
     */
    private function __construct(public readonly string $state, public readonly ?AccountRef $account = null, public readonly ?ResponseInterface $response = null)
    {
    }
    /**
     * The request belongs to no session.
     *
     * @return self The result.
     */
    public static function none(): self
    {
        return new self(self::STATE_NONE);
    }
    /**
     * The session did not begin through Tuurio.
     *
     * @return self The result.
     */
    public static function notThroughTuurio(): self
    {
        return new self(self::STATE_NOT_THROUGH_TUURIO);
    }
    /**
     * The session is valid.
     *
     * @param AccountRef $account The signed-in account.
     *
     * @return self The result.
     */
    public static function valid(AccountRef $account): self
    {
        return new self(self::STATE_VALID, $account);
    }
    /**
     * The session has ended.
     *
     * @return self The result.
     */
    public static function ended(): self
    {
        return new self(self::STATE_ENDED);
    }
    /**
     * The session is checked at Tuurio.
     *
     * @param ResponseInterface $response The redirect to Tuurio.
     *
     * @return self The result.
     */
    public static function redirect(ResponseInterface $response): self
    {
        return new self(self::STATE_REDIRECT, null, $response);
    }
}

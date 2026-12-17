<?php

/**
 * A sign-in through access data that are held back and not stored yet.
 *
 * Use case UC-01 error F8. Requirement ANF-KERN-749 (e): before the takeover of a new client, the
 * acting administrator signs in once through it (probe sign-in). Its access data are not stored yet,
 * so its return cannot be completed with the stored connection.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
/**
 * Implemented by the change to a new client; {@see SignIn::complete()} asks it first.
 *
 * Why an interface: the change sits on a higher floor of the core than the sign-in and holds the
 * access data the return needs; the sign-in only hands such a return on and decides nothing about it.
 */
interface HeldClientReturn
{
    /**
     * Tells whether a return on the return address is the probe sign-in of the open change.
     *
     * @param ServerRequestInterface $request The return request.
     *
     * @return bool True only if its `state` is the one the open change began its probe sign-in with.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function owns(ServerRequestInterface $request): bool;
    /**
     * Completes the probe sign-in, successful or not.
     *
     * @param ServerRequestInterface $request The return request.
     *
     * @return ResponseInterface The redirect to the page the change goes on at.
     */
    public function complete(ServerRequestInterface $request): ResponseInterface;
}

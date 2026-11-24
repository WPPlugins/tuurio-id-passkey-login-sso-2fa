<?php

/**
 * The visitor's address as the host system determines it.
 *
 * Use case UC-12, step 0. Requirement ANF-KERN-430 (the address comes from the details of a trusted
 * upstream server only, otherwise from the direct connection) and the duty of the binding to deliver
 * the address of the direct connection (the baseline's list of host services in
 * `03_Anforderungen-Plugin-Kern.md`); for systems that
 * decide themselves whom they believe, for example ANF-T3-403.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
/**
 * Implemented by a system binding whose host already resolves the visitor's address behind its own list
 * of trusted upstream servers.
 *
 * A binding that offers it gives it to the core, and the core then takes the address from here alone:
 * its own setting `trusted_proxies` is not applied in addition, so that `X-Forwarded-For` is never read
 * by two rules that could disagree. A binding without it leaves the core to resolve the address from
 * `REMOTE_ADDR` and that setting, as before.
 *
 * What the binding guarantees: the address is the direct connection's, unless that connection comes
 * from an upstream server entered in the host's own list; then it is the last address that server
 * added, never one a visitor sent along. The contract test `ClientAddressSourceContract` checks this.
 */
interface ClientAddressSource
{
    /**
     * Returns the visitor's address for one request.
     *
     * @param ServerRequestInterface $request The request the core is handling.
     *
     * @return string|null An IPv4 or IPv6 address in any spelling, or null if the host has none for this
     *                     request. The core brings it into one spelling and treats a value that is no
     *                     address as no address.
     *
     * @throws \Throwable If the host cannot tell. The core then refuses the request as it refuses on any
     *                    error (the sign-in page pauses, the emergency access stays closed), logs only the
     *                    error's class (ANF-KERN-502) and never reads the request's headers instead.
     */
    public function clientAddress(ServerRequestInterface $request): ?string;
}

<?php

/**
 * What the setup recorded about the website's registration at Tuurio.
 *
 * Use cases UC-03 (D11) and UC-30 (step 4). Requirements ANF-KERN-621 D11 (the registered addresses
 * are measured at Tuurio's proof of the registration from the guided setup, or, after the setup by
 * hand, at the addresses the plugin named to the administrator) and ANF-KERN-505 (a link to the
 * tenant's administration only with the address Tuurio named in the guided setup; none if it is
 * missing or the tenant domain changed since).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by the module that runs the setup; the diagnosis and the notifications only read it.
 *
 * What an implementation must deliver:
 *
 * - Both methods answer only from what the setup stored; they never ask Tuurio, never derive an
 *   address, and change nothing.
 * - {@see self::registeredAddresses()}: after the guided setup, every return address after the
 *   sign-in, every return address after the sign-out and the address of logout notifications exactly
 *   as Tuurio's proof of the registration names them (ANF-KERN-602 (e)), with `fromTuurio` true;
 *   after the setup by hand, the addresses of every area the plugin showed the administrator when the
 *   access data were saved, with `fromTuurio` false. A new setup replaces the record of the previous one in
 *   the same step (ANF-KERN-602, supplement N2). Before any setup: null.
 * - {@see self::tenantAdministrationUrl()}: only the address of the tenant's administration Tuurio
 *   named in the guided setup (`tenantAdminClientsUrl`), and only while the tenant domain is still
 *   the one of that setup; null after a setup by hand, if Tuurio named none, or once the tenant domain
 *   changed. The core uses only an `https://` address.
 * - A store that cannot be read throws `\RuntimeException`; the callers then treat the record as
 *   missing.
 */
interface RegistrationRecord
{
    /**
     * Returns the addresses registered at Tuurio, as the setup recorded them.
     *
     * @return RegisteredAddresses|null The addresses, or null if no setup recorded any.
     *
     * @throws \RuntimeException If the stored record cannot be read.
     */
    public function registeredAddresses(): ?\TuurioId\Core\Diagnostics\Api\RegisteredAddresses;
    /**
     * Returns the address of the tenant's administration that Tuurio named in the guided setup.
     *
     * @return string|null An `https://` address, or null after a setup by hand, if Tuurio named none,
     *                     or if the tenant domain changed since.
     *
     * @throws \RuntimeException If the stored record cannot be read.
     */
    public function tenantAdministrationUrl(): ?string;
}

<?php

/**
 * What the setup recorded about the website's registration at Tuurio.
 *
 * Use cases UC-03 (D11) and UC-30 (step 4). Requirements ANF-KERN-621 D11 (the registered addresses
 * are measured at Tuurio's proof of the registration from the guided setup, or, after the setup by
 * hand, at the addresses the plugin named to the administrator), ANF-KERN-505 and ANF-KERN-748 (a link
 * to the tenant's administration is formed at one place from the stored tenant domain and a fixed path;
 * a website that is not connected gets none).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Settings\Api\TuurioTarget;
/**
 * Implemented by the module that runs the setup; the diagnosis and the notifications only read it.
 *
 * What an implementation must deliver:
 *
 * - Both methods answer only from what the setup stored; they never ask Tuurio and change nothing.
 * - {@see self::registeredAddresses()}: after the guided setup, every return address after the
 *   sign-in, every return address after the sign-out and the address of logout notifications exactly
 *   as Tuurio's proof of the registration names them (ANF-KERN-602 (e)), with `fromTuurio` true;
 *   after the setup by hand, the addresses of every area the plugin showed the administrator when the
 *   access data were saved, with `fromTuurio` false. A new setup replaces the record of the previous one in
 *   the same step (ANF-KERN-602, supplement N2). Before any setup: null.
 * - {@see self::tuurioLink()}: the address of a target at Tuurio as the one place for these links
 *   forms it ({@see \TuurioId\Core\Settings\Api\TuurioLinks}): the stored tenant domain and the
 *   target's fixed path, the same after a setup by hand and after the guided setup; null while the
 *   website is not connected. An address Tuurio named earlier plays no part.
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
     * Returns the address of a target at Tuurio for a link in an e-mail or a report.
     *
     * @param TuurioTarget $target The target.
     *
     * @return string|null An `https://` address below the stored tenant domain, or null while the
     *                     website is not connected (ANF-KERN-748).
     *
     * @throws \RuntimeException If the stored record cannot be read.
     */
    public function tuurioLink(TuurioTarget $target): ?string;
}

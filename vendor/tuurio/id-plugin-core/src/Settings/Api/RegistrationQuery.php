<?php

/**
 * The query of the registered addresses and of the links to Tuurio for e-mails and reports.
 *
 * Use cases UC-01 and UC-03. Requirements ANF-KERN-602 (e) (Tuurio's proof of the registration, kept
 * from the guided setup), ANF-KERN-621 D11 (the website's addresses of every area compared with those
 * registered, ANF-KERN-138 (1)), ANF-KERN-505 and ANF-KERN-748 (a link to the tenant's administration
 * comes from the one place that forms the links to Tuurio).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Diagnostics\Api\RegisteredAddresses;
use TuurioId\Core\Diagnostics\Api\RegistrationRecord;
/**
 * Answers, for the diagnosis and the notices, what the website registered at Tuurio.
 *
 * It is the setup's implementation of {@see RegistrationRecord}: the registered addresses come only from
 * the stored record of the current setup, which every new setup replaces in the same step (ANF-KERN-602,
 * N2), and a link to Tuurio from {@see TuurioLinks}, so it always lies below the stored tenant domain.
 *
 * Example:
 *
 * ```php
 * $registration = (new RegistrationQuery($settings))->current();
 * $compare = $registration?->redirectUris ?? [];
 * ```
 */
final class RegistrationQuery implements RegistrationRecord
{
    /**
     * Creates the query.
     *
     * @param CoreSettings $settings The settings.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings)
    {
    }
    /**
     * Returns the registration of the stored access data.
     *
     * @return Registration|null After the guided setup Tuurio's proof with the address of the
     *                           administration; after the setup by hand the addresses the plugin showed;
     *                           null while no access data are stored or no addresses are known.
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @phpstan-impure
     */
    public function current(): ?\TuurioId\Core\Settings\Api\Registration
    {
        $stored = $this->settings->snapshot();
        return \TuurioId\Core\Settings\Api\CoreSettings::setupIdIn($stored) === null ? null : \TuurioId\Core\Settings\Api\CoreSettings::registrationIn($stored);
    }
    /**
     * Returns the registered addresses for check D11.
     *
     * Every return address of the record counts, so that D11 measures each area, not only the first
     * address (ANF-KERN-138 (1)). A missing logout notification address is given as an empty string,
     * so the comparison with the website's address fails, as it should.
     *
     * @return RegisteredAddresses|null The addresses, or null before any setup.
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @phpstan-impure
     */
    public function registeredAddresses(): ?RegisteredAddresses
    {
        $registration = $this->current();
        if ($registration === null) {
            return null;
        }
        return new RegisteredAddresses($registration->redirectUris, $registration->postLogoutUris, $registration->backChannelLogoutUri ?? '', $registration->fromTuurio());
    }
    /**
     * {@inheritDoc}
     *
     * @phpstan-impure
     */
    public function tuurioLink(\TuurioId\Core\Settings\Api\TuurioTarget $target): ?string
    {
        return \TuurioId\Core\Settings\Api\TuurioLinks::in($this->settings->snapshot(), $target);
    }
    /**
     * Returns the address of the list of clients in the tenant's administration.
     *
     * @return string|null The address, or null while the website is not connected.
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @deprecated Use {@see self::tuurioLink()} or {@see TuurioLinks::url()} with the target; kept
     *             until the pages of the bindings name their target.
     *
     * @phpstan-impure
     */
    public function tenantAdministrationUrl(): ?string
    {
        return $this->tuurioLink(\TuurioId\Core\Settings\Api\TuurioTarget::Clients);
    }
}

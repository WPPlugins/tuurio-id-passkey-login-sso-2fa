<?php

/**
 * The query of the registered addresses and the address of the tenant's administration.
 *
 * Use cases UC-01 and UC-03. Requirements ANF-KERN-602 (e) (Tuurio's proof of the registration and the
 * address of the administration, kept from the guided setup), ANF-KERN-621 D11 (the website's addresses
 * of every area compared with those registered, ANF-KERN-138 (1)) and ANF-KERN-505 (the link to the administration only from the guided
 * setup, never derived).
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
 * It is the setup's implementation of {@see RegistrationRecord}: both answers come only from the stored
 * record of the current setup, which every new setup replaces in the same step (ANF-KERN-602, N2), so the
 * address of the tenant's administration always belongs to the tenant domain of that setup.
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
     * Returns the address of the tenant's administration Tuurio named in the guided setup.
     *
     * @return string|null The `https://` address, or null after a setup by hand, without such an address,
     *                     once the tenant domain changed or before any setup
     *                     ({@see CoreSettings::tenantAdministrationIn()}).
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @phpstan-impure
     */
    public function tenantAdministrationUrl(): ?string
    {
        return \TuurioId\Core\Settings\Api\CoreSettings::tenantAdministrationIn($this->settings->snapshot());
    }
}

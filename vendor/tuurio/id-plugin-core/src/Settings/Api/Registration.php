<?php

/**
 * The addresses registered for the website at Tuurio and the address of the tenant's administration.
 *
 * Use case UC-01, steps 3 and 4. Requirements ANF-KERN-602 (e) (only Tuurio's answer is taken over as
 * the proof and kept for D11, as is the address of the tenant's administration), (7) and (7b) (the
 * registered addresses come from Tuurio's answer), ANF-KERN-621 (D11 compares the website's addresses
 * with them) and ANF-KERN-505 (the link to the administration only from the guided setup).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * After the guided setup: Tuurio's proof with its client ID and the address of the administration Tuurio
 * named. After the setup by hand: the addresses the plugin showed the administrator to enter, without a
 * client ID of Tuurio's and without the address of the administration, which the core never derives.
 * Read through {@see CoreSettings::registrationIn()} or {@see RegistrationQuery::current()}.
 */
final class Registration
{
    /**
     * Creates the proof.
     *
     * @param string|null  $clientId             The client ID Tuurio named, or null after the setup by
     *                                           hand.
     * @param list<string> $redirectUris         The login return addresses.
     * @param list<string> $postLogoutUris       The logout return addresses.
     * @param string|null  $backChannelLogoutUri The logout notification address, if any.
     * @param string|null  $adminUrl             The address of the tenant's administration Tuurio named,
     *                                           if any.
     */
    public function __construct(public readonly ?string $clientId, public readonly array $redirectUris, public readonly array $postLogoutUris, public readonly ?string $backChannelLogoutUri, public readonly ?string $adminUrl = null)
    {
    }
    /**
     * Tells whether the addresses come from Tuurio's answer.
     *
     * @return bool True after the guided setup; false for the addresses shown in the setup by hand.
     */
    public function fromTuurio(): bool
    {
        return $this->clientId !== null;
    }
}

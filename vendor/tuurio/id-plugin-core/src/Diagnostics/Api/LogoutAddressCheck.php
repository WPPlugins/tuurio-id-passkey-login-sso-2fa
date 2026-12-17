<?php

/**
 * Check D4 of the diagnosis: the address of logout notifications is an `https://` address on the
 * internet.
 *
 * Use cases UC-03 (D4) and UC-33 (step 1). Requirements ANF-KERN-621 D4, ANF-KERN-632 (if D4 fails,
 * the sender address, its date and the consequence) and ANF-KERN-623 (the check also runs without the
 * diagnosis); the one definition of a public address,
 * {@see TuurioAddresses::isPublic()}.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Api\TuurioAddresses;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Judges the address by its form, as the setup does; whether a firewall lets Tuurio's notifications
 * through cannot be seen from the website, so the result always names the sender address
 * ({@see LogoutDelivery}).
 */
final class LogoutAddressCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D4';
    /**
     * Creates the check.
     *
     * @param SiteContext $site  The website's addresses.
     * @param Clock       $clock The current time.
     */
    public function __construct(private readonly SiteContext $site, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::CHECK];
    }
    /**
     * {@inheritDoc}
     */
    public function results(): array
    {
        $address = $this->site->currentSite()->backChannelLogoutUrl;
        $details = ['address' => $address, 'sender_address' => \TuurioId\Core\Diagnostics\Api\LogoutDelivery::SENDER_ADDRESS, 'sender_address_stated_on' => \TuurioId\Core\Diagnostics\Api\LogoutDelivery::STATED_ON];
        if (TuurioAddresses::isPublic($address)) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisLogoutOk, $details, $this->clock->now(), 'address of the website', \TuurioId\Core\Diagnostics\Api\LogoutDelivery::values())];
        }
        [$message, $values] = \TuurioId\Core\Diagnostics\Api\LogoutDelivery::hint();
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, $message, $details, $this->clock->now(), 'address of the website', $values)];
    }
}

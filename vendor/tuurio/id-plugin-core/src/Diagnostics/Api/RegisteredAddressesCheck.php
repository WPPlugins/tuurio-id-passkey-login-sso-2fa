<?php

/**
 * Check D11 of the diagnosis: the addresses registered at Tuurio fit the website's domain today.
 *
 * Use cases UC-03 (D11) and UC-30 (step 4). Requirements ANF-KERN-621 D11 (measured at Tuurio's proof
 * of the registration from the guided setup, after the setup by hand at the addresses the plugin
 * named), ANF-KERN-138 (1) (measured for every address of every area) and ANF-KERN-623 (the check
 * also runs without the diagnosis).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Compares the recorded addresses with those of the website now; Tuurio offers no way to ask which
 * addresses it holds without a sign-in, so a later change at Tuurio shows only in the test sign-in
 * (D10). Every address of every area must have its two return addresses registered, and the logout
 * notification address must be the one of the main address ({@see RegisteredAddresses::mainAddress()});
 * the details name the areas that do not fit.
 */
final class RegisteredAddressesCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D11';
    /**
     * Creates the check.
     *
     * @param RegistrationRecord $registration What the setup recorded.
     * @param SiteAreas          $areas        The areas of the installation with their addresses now.
     * @param Clock              $clock        The current time.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\RegistrationRecord $registration, private readonly SiteAreas $areas, private readonly Clock $clock)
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
        $now = $this->clock->now();
        $recorded = $this->registration->registeredAddresses();
        if ($recorded === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisAddressesUnknown, [], $now, 'record of the setup')];
        }
        try {
            $areas = $this->areas->areas();
        } catch (InvalidInput) {
            // There is no main address to compare. Never use another area's notification URL.
            $details = ['source' => $recorded->fromTuurio ? 'guided setup' : 'setup by hand', 'logout_notification_fits' => 'no'];
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisAddressesChanged, $details, $now, 'record of the setup')];
        }
        $notFitting = $recorded->areasNotFitting($areas);
        $details = ['source' => $recorded->fromTuurio ? 'guided setup' : 'setup by hand', 'areas' => count($areas), 'return_addresses_fit' => $notFitting === [] ? 'yes' : 'no', 'areas_not_fitting' => $notFitting, 'logout_notification_fits' => $recorded->notificationFits($areas) ? 'yes' : 'no'];
        if ($recorded->fit($areas)) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisAddressesFit, $details, $now, 'record of the setup')];
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisAddressesChanged, $details, $now, 'record of the setup')];
    }
}

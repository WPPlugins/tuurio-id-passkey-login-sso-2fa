<?php

/**
 * The short titles of the core's checks, for the diagnosis page.
 *
 * Use cases UC-03 and UC-07. Requirements ANF-KERN-621 (per check a state and a sentence people
 * understand) and ANF-KERN-624 (the identifiers and the measured values stay complete in the report for
 * the support): the page shows a title, never the internal identifier of a check.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Maps the identifier of a check of the core to its title; one place, used by every binding.
 *
 * Example:
 *
 * ```php
 * $title = CheckTitles::of($result->check) ?? $bindingTitle;
 * ```
 */
final class CheckTitles
{
    /**
     * Prevents instances; the class offers a static lookup only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the title of a check of the core.
     *
     * @param string $check The identifier of the check, {@see DiagnosisResult::$check}.
     *
     * @return UserMessage|null The title, with the name of the sign-in service as `%1$s` where it names
     *                          it; null for a check of the binding, whose title the binding gives.
     */
    public static function of(string $check): ?UserMessage
    {
        if (preg_match('/^check-[0-9]+$/D', $check) === 1) {
            return UserMessage::CheckTitleFailed;
        }
        return match ($check) {
            \TuurioId\Core\Diagnostics\Api\ConnectionChecks::DISCOVERY => UserMessage::CheckTitleDiscovery,
            \TuurioId\Core\Diagnostics\Api\ConnectionChecks::KEY_SET => UserMessage::CheckTitleKeySet,
            \TuurioId\Core\Diagnostics\Api\CertificateCheck::CHECK => UserMessage::CheckTitleCertificate,
            \TuurioId\Core\Diagnostics\Api\LogoutAddressCheck::CHECK => UserMessage::CheckTitleLogoutAddress,
            \TuurioId\Core\Diagnostics\Api\AdminConnectionCheck::CHECK => UserMessage::CheckTitleAdminConnected,
            \TuurioId\Core\Diagnostics\Api\StateChecks::EMERGENCY_ACCESS => UserMessage::CheckTitleEmergencyAccess,
            \TuurioId\Core\Diagnostics\Api\StateChecks::REFUSALS => UserMessage::CheckTitleRefusals,
            \TuurioId\Core\Diagnostics\Api\StateChecks::PENDING => UserMessage::CheckTitlePending,
            \TuurioId\Core\Diagnostics\Api\StateChecks::VERSIONS => UserMessage::CheckTitleVersions,
            \TuurioId\Core\Diagnostics\Api\TestSignIn::CHECK => UserMessage::CheckTitleTestSignIn,
            \TuurioId\Core\Diagnostics\Api\RegisteredAddressesCheck::CHECK => UserMessage::CheckTitleRegisteredAddresses,
            \TuurioId\Core\Diagnostics\Api\CredentialsCheck::CHECK => UserMessage::CheckTitleCredentials,
            \TuurioId\Core\Diagnostics\Api\TestMail::CHECK => UserMessage::CheckTitleTestMail,
            \TuurioId\Core\Diagnostics\Api\ReturnAddressCheck::CHECK => UserMessage::CheckTitleReturnAddress,
            \TuurioId\Core\Diagnostics\Api\ClockCheck::CHECK => UserMessage::CheckTitleClock,
            \TuurioId\Core\Diagnostics\Api\IncidentsCheck::CHECK => UserMessage::CheckTitleIncidents,
            \TuurioId\Core\Diagnostics\Api\ProfileCheck::CHECK => UserMessage::CheckTitleProfile,
            \TuurioId\Core\Diagnostics\Api\LogoutAudienceCheck::CHECK => UserMessage::CheckTitleLogoutAudience,
            default => null,
        };
    }
}

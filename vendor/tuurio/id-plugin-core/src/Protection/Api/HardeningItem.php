<?php

/**
 * The points of the checklist to secure the access.
 *
 * Use case UC-08, step 6, error F5. Requirement ANF-KERN-426: (a) strengthen the sign-in at Tuurio,
 * (b) set up recovery at Tuurio, (c) know the emergency access, (d) set up a second administrator,
 * each with a link; TUU-057 to TUU-060, TUU-064, TUU-097.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names each point with its text, its links and the setting that keeps when it was ticked.
 */
enum HardeningItem : string
{
    /**
     * (a) Strengthen the sign-in at Tuurio: a passkey; the passkey requirement or "passkey only" for
     * the tenant, or two-factor authentication for the own role.
     */
    case SignIn = 'sign_in';
    /**
     * (b) Set up recovery at Tuurio: recovery code and second e-mail address, or "forgot password".
     */
    case Recovery = 'recovery';
    /**
     * (c) Know the emergency access through the server (UC-24).
     */
    case EmergencyAccess = 'emergency_access';
    /**
     * (d) Set up a second administrator (UC-09).
     */
    case SecondAdmin = 'second_admin';
    /**
     * Returns the setting that keeps when the point was ticked.
     *
     * @return string One of the `HARDENING_` settings of {@see CoreSettings}.
     */
    public function setting(): string
    {
        return match ($this) {
            self::SignIn => CoreSettings::HARDENING_SIGN_IN,
            self::Recovery => CoreSettings::HARDENING_RECOVERY,
            self::EmergencyAccess => CoreSettings::HARDENING_EMERGENCY_ACCESS,
            self::SecondAdmin => CoreSettings::HARDENING_SECOND_ADMIN,
        };
    }
    /**
     * Returns the text of the point.
     *
     * @return UserMessage The fixed message; `%1$s` is the name of the sign-in service.
     */
    public function message(): UserMessage
    {
        return match ($this) {
            self::SignIn => UserMessage::HardeningSignIn,
            self::Recovery => UserMessage::HardeningRecovery,
            self::EmergencyAccess => UserMessage::HardeningEmergencyAccess,
            self::SecondAdmin => UserMessage::HardeningSecondAdmin,
        };
    }
    /**
     * Returns where the point leads.
     *
     * @return list<HardeningLink> The targets, in the order the binding shows them.
     */
    public function links(): array
    {
        return match ($this) {
            self::SignIn => [\TuurioId\Core\Protection\Api\HardeningLink::TuurioAccount, \TuurioId\Core\Protection\Api\HardeningLink::TuurioAdministration],
            self::Recovery => [\TuurioId\Core\Protection\Api\HardeningLink::TuurioAccount],
            self::EmergencyAccess => [\TuurioId\Core\Protection\Api\HardeningLink::Handbook],
            self::SecondAdmin => [\TuurioId\Core\Protection\Api\HardeningLink::SecondAdmin],
        };
    }
}

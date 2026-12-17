<?php

/**
 * The points of the checklist to secure the access.
 *
 * Use case UC-08, step 6, error F5. Requirement ANF-KERN-426: (a) strengthen the sign-in at Tuurio,
 * (b) set up recovery at Tuurio, (c) know the emergency access, (d) see to it that a further
 * administrator is linked, each with a link; ANF-KERN-748 (each link leads to the target at Tuurio at
 * which exactly this setting can be changed); TUU-057 to TUU-060, TUU-064, TUU-097.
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
     * (d) See to it that a further administrator is linked (UC-09 (a)). The point is not ticked: its
     * state is read from the accounts and their links (ANF-KERN-426 (d)).
     */
    case FurtherAdmin = 'further_admin';
    /**
     * Returns the setting that keeps when the point was ticked.
     *
     * @return string|null One of the `HARDENING_` settings of {@see CoreSettings}; null for the point
     *                     that is not ticked ({@see self::FurtherAdmin}).
     */
    public function setting(): ?string
    {
        return match ($this) {
            self::SignIn => CoreSettings::HARDENING_SIGN_IN,
            self::Recovery => CoreSettings::HARDENING_RECOVERY,
            self::EmergencyAccess => CoreSettings::HARDENING_EMERGENCY_ACCESS,
            self::FurtherAdmin => null,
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
            self::FurtherAdmin => UserMessage::HardeningFurtherAdmin,
        };
    }
    /**
     * Tells whether the point is done at the sign-in service rather than on the website.
     *
     * The checklist shows its points in two groups: (a) and (b) at the sign-in service, (c) and (d) on
     * the website (ANF-KERN-426, criterion (13)).
     *
     * @return bool True for (a) and (b).
     */
    public function atProvider(): bool
    {
        return match ($this) {
            self::SignIn, self::Recovery => \true,
            self::EmergencyAccess, self::FurtherAdmin => \false,
        };
    }
    /**
     * Returns where the point leads.
     *
     * The own passkey and the recovery lead to the security of the own account, the passkey
     * requirement and "passkey only" to the settings of the tenant, two-factor authentication of the
     * role to the roles and the second manager of the tenant to its users (ANF-KERN-748).
     *
     * @return list<HardeningLink> The targets, in the order the binding shows them: the first is the
     *                             one the person follows first.
     */
    public function links(): array
    {
        return match ($this) {
            self::SignIn => [\TuurioId\Core\Protection\Api\HardeningLink::AccountSecurity, \TuurioId\Core\Protection\Api\HardeningLink::TenantSettings, \TuurioId\Core\Protection\Api\HardeningLink::Roles],
            self::Recovery => [\TuurioId\Core\Protection\Api\HardeningLink::AccountSecurity],
            self::EmergencyAccess => [\TuurioId\Core\Protection\Api\HardeningLink::Handbook],
            self::FurtherAdmin => [\TuurioId\Core\Protection\Api\HardeningLink::LinkedAccounts, \TuurioId\Core\Protection\Api\HardeningLink::Users],
        };
    }
}

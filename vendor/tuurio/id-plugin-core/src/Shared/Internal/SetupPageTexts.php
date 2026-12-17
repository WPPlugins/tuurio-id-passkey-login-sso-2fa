<?php

/**
 * The texts of the core about the pages of the setup, the fields of the forms and the connection check.
 *
 * Use cases UC-01, UC-02. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-603, ANF-KERN-615, ANF-KERN-616.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Internal;

use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TextAudience;
use TuurioId\Core\Shared\Api\TextKind;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the kind, the readers and the placeholders of each text of its part
 * of {@see UserMessage}.
 *
 * {@see UserMessage} reads these values; nothing else does. A text of another part is not held here.
 *
 * Example:
 *
 * ```php
 * $kind = SetupPageTexts::kind(UserMessage::SetupManualHeading);
 * ```
 */
final class SetupPageTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the kind of a text of this part.
     *
     * @param UserMessage $message The text.
     *
     * @return TextKind|null The kind, or null if the text belongs to another part.
     */
    public static function kind(UserMessage $message): ?TextKind
    {
        return match ($message) {
            UserMessage::SetupManualHeading, UserMessage::AddressLoginReturn, UserMessage::AddressLogoutReturn, UserMessage::AddressLogoutNotification, UserMessage::AddressesAtService, UserMessage::CopyButton, UserMessage::CopyDone, UserMessage::FieldTenantDomain, UserMessage::FieldTenantDomainExample, UserMessage::FieldClientId, UserMessage::FieldClientSecret, UserMessage::SaveAndCheck, UserMessage::CheckHeading, UserMessage::CheckReachable, UserMessage::CheckTenant, UserMessage::CheckAgain, UserMessage::StatusOk, UserMessage::StatusNotice, UserMessage::StatusError, UserMessage::StatusNotChecked, UserMessage::SettingsTitle, UserMessage::SettingsMenu, UserMessage::SettingsTabConnection, UserMessage::SettingsTabMyAccount, UserMessage::LabelClientId, UserMessage::SecretSaved, UserMessage::EnterNewAccessData, UserMessage::OpenTenantAdmin, UserMessage::AccountOnThisWebsite, UserMessage::AccountAtService, UserMessage::LabelName, UserMessage::LabelDisplayName, UserMessage::LabelWebsite, UserMessage::LabelWebsiteAddress, UserMessage::LabelEmail, UserMessage::LabelEmailAtService, UserMessage::LabelTenant, UserMessage::OwnLinkOtherAccount, UserMessage::HardeningHeading, UserMessage::HardeningMarkDone, UserMessage::HardeningMarkOpen => TextKind::Label,
            UserMessage::SetupManualOpenClients, UserMessage::SetupManualEnterAddresses, UserMessage::SetupManualCopyAccessData, UserMessage::AddressesExplanation, UserMessage::FieldTenantDomainHelp, UserMessage::FieldClientSecretHelp, UserMessage::CheckSigningKey, UserMessage::SetupTenantFixed, UserMessage::SettingsConnectedTenant, UserMessage::SettingsTenantDomainNote, UserMessage::SettingsClientIdNote, UserMessage::SettingsClientSecretNote, UserMessage::OwnAccountIntro => TextKind::Help,
            UserMessage::LogoutAddressNotPublic, UserMessage::CheckRegistrationHint => TextKind::Notice,
            UserMessage::FieldRequired, UserMessage::FieldInvalid, UserMessage::CheckMainDomain, UserMessage::CheckIssuerMismatch, UserMessage::CheckNoKey, UserMessage::CheckOtherTenant, UserMessage::CheckTenantFormat, UserMessage::CheckNoTenant => TextKind::Message,
            default => null,
        };
    }
    /**
     * Returns the readers of a text of this part.
     *
     * @param UserMessage $message The text.
     *
     * @return TextAudience|null The readers, or null if the text belongs to another part.
     */
    public static function audience(UserMessage $message): ?TextAudience
    {
        return match ($message) {
            UserMessage::SetupManualHeading, UserMessage::SetupManualOpenClients, UserMessage::SetupManualEnterAddresses, UserMessage::SetupManualCopyAccessData, UserMessage::AddressLoginReturn, UserMessage::AddressLogoutReturn, UserMessage::AddressLogoutNotification, UserMessage::AddressesExplanation, UserMessage::AddressesAtService, UserMessage::CopyButton, UserMessage::CopyDone, UserMessage::LogoutAddressNotPublic, UserMessage::FieldTenantDomain, UserMessage::FieldTenantDomainHelp, UserMessage::FieldTenantDomainExample, UserMessage::FieldClientId, UserMessage::FieldClientSecret, UserMessage::FieldClientSecretHelp, UserMessage::SaveAndCheck, UserMessage::FieldRequired, UserMessage::FieldInvalid, UserMessage::CheckHeading, UserMessage::CheckReachable, UserMessage::CheckTenant, UserMessage::CheckSigningKey, UserMessage::CheckMainDomain, UserMessage::CheckIssuerMismatch, UserMessage::CheckNoKey, UserMessage::CheckOtherTenant, UserMessage::SetupTenantFixed, UserMessage::CheckTenantFormat, UserMessage::CheckNoTenant, UserMessage::CheckAgain, UserMessage::CheckRegistrationHint, UserMessage::StatusOk, UserMessage::StatusNotice, UserMessage::StatusError, UserMessage::StatusNotChecked, UserMessage::SettingsTitle, UserMessage::SettingsMenu, UserMessage::SettingsTabConnection, UserMessage::SettingsTabMyAccount, UserMessage::SettingsConnectedTenant, UserMessage::SettingsTenantDomainNote, UserMessage::LabelClientId, UserMessage::SettingsClientIdNote, UserMessage::SettingsClientSecretNote, UserMessage::SecretSaved, UserMessage::EnterNewAccessData, UserMessage::OpenTenantAdmin, UserMessage::OwnAccountIntro, UserMessage::LabelDisplayName, UserMessage::LabelEmailAtService, UserMessage::LabelTenant, UserMessage::OwnLinkOtherAccount, UserMessage::HardeningHeading, UserMessage::HardeningMarkDone, UserMessage::HardeningMarkOpen => TextAudience::Administration,
            UserMessage::AccountOnThisWebsite, UserMessage::AccountAtService, UserMessage::LabelName, UserMessage::LabelWebsite, UserMessage::LabelWebsiteAddress, UserMessage::LabelEmail => TextAudience::Visitors,
            default => null,
        };
    }
    /**
     * Returns what each placeholder of a text of this part holds, in the order of their numbers.
     *
     * @param UserMessage $message The text.
     *
     * @return list<MessagePlaceholder> One entry per numbered placeholder; empty for a text without
     *                                  placeholders or of another part.
     */
    public static function placeholders(UserMessage $message): array
    {
        return match ($message) {
            UserMessage::SettingsTitle => [MessagePlaceholder::ProductName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::SetupManualOpenClients, UserMessage::AddressesExplanation, UserMessage::LogoutAddressNotPublic, UserMessage::FieldTenantDomainHelp, UserMessage::FieldClientId, UserMessage::FieldClientSecretHelp, UserMessage::FieldInvalid, UserMessage::CheckReachable, UserMessage::CheckSigningKey, UserMessage::CheckMainDomain, UserMessage::CheckIssuerMismatch, UserMessage::CheckNoKey, UserMessage::CheckNoTenant, UserMessage::CheckRegistrationHint => [MessagePlaceholder::ProviderName],
            UserMessage::AddressesAtService, UserMessage::SettingsTenantDomainNote, UserMessage::SettingsClientIdNote, UserMessage::OpenTenantAdmin, UserMessage::OwnAccountIntro, UserMessage::AccountAtService, UserMessage::LabelEmailAtService, UserMessage::OwnLinkOtherAccount => [MessagePlaceholder::ServiceName],
            UserMessage::SettingsConnectedTenant => [MessagePlaceholder::TenantDomain],
            default => [],
        };
    }
}

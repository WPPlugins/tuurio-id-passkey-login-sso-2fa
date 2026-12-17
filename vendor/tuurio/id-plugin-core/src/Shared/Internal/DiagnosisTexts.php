<?php

/**
 * The texts of the core about test sign-ins, the log, the handover, personal data and the tenant.
 *
 * Use cases UC-06, UC-12, UC-26. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-622, ANF-KERN-631, ANF-KERN-633, ANF-KERN-747.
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
 * $kind = DiagnosisTexts::kind(UserMessage::TestMailSubject);
 * ```
 */
final class DiagnosisTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::TestSignInStepRedirect, UserMessage::TestSignInStepReturn, UserMessage::TestSignInStepRedeem, UserMessage::AuditReportVersions, UserMessage::AuditReportSettings, UserMessage::AuditReportLinkedAccounts, UserMessage::AuditReportHardening, UserMessage::AuditReportDiagnosis, UserMessage::AuditReportEmergencyAccess, UserMessage::AuditReportLog, UserMessage::AuditReportReferences, UserMessage::AuditReportLimits, UserMessage::AuditReportOpenDecisions, UserMessage::HandoverAdministrators, UserMessage::HandoverEmergencyAccess, UserMessage::HandoverTenantOwner, UserMessage::GuidedReplaceRunConfirm, UserMessage::TenantChangeWarningConfirm, UserMessage::TenantChangeStartButton => TextKind::Label,
            UserMessage::TestSignInStepToken, UserMessage::AuditLimitProtectionLevel, UserMessage::AuditLimitNoCertification, UserMessage::HandoverEmergencyAccessText, UserMessage::PersonalDataKeptLock, UserMessage::TenantChangeExplanation, UserMessage::TenantChangeSummary, UserMessage::SettingsTenantChangeOffer, UserMessage::PersonalDataKeptAddressBlock, UserMessage::SettingRenewOn, UserMessage::SettingRenewOff, UserMessage::SettingRenewLonger, UserMessage::SettingRenewNewAddress, UserMessage::SettingRenewHigher, UserMessage::CriticalOperationPending => TextKind::Help,
            UserMessage::HandoverTenantOwnerText, UserMessage::DiagnosisIncidentsOpen, UserMessage::TenantChangePasskeyWarning => TextKind::Notice,
            UserMessage::DiagnosisReturnReachable, UserMessage::DiagnosisReturnBlocked, UserMessage::DiagnosisReturnNotTestable, UserMessage::DiagnosisClockOk, UserMessage::DiagnosisClockSkew, UserMessage::DiagnosisClockNotChecked, UserMessage::TestSignInPassed, UserMessage::TestSignInFailed, UserMessage::DiagnosisIncidentsNone, UserMessage::DiagnosisScopeRefused, UserMessage::DiagnosisIncidentsNotSent, UserMessage::DiagnosisProfileMissing, UserMessage::DiagnosisProfileOk, UserMessage::GuidedRunOpen, UserMessage::TenantChangeWarningRequired, UserMessage::TenantChangeInvalid, UserMessage::TenantChangeNotActive, UserMessage::TenantChangeOtherTenant, UserMessage::TenantChangeExpired, UserMessage::GuidedBusy => TextKind::Message,
            UserMessage::TestMailSubject, UserMessage::ProfileMissingSubject, UserMessage::ProfileMissingReminderSubject, UserMessage::LinkLimitSubject, UserMessage::TenantChangedAdminsSubject, UserMessage::TenantChangedNoticeSubject => TextKind::MailSubject,
            UserMessage::TestMailBody, UserMessage::ProfileMissingBody, UserMessage::ProfileMissingBodyLink, UserMessage::ProfileMissingSince, UserMessage::LinkLimitBody, UserMessage::TenantChangedAdminsBody, UserMessage::TenantChangedNoticeBody => TextKind::MailBody,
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
            UserMessage::TestMailSubject, UserMessage::TestMailBody, UserMessage::DiagnosisReturnReachable, UserMessage::DiagnosisReturnBlocked, UserMessage::DiagnosisReturnNotTestable, UserMessage::DiagnosisClockOk, UserMessage::DiagnosisClockSkew, UserMessage::DiagnosisClockNotChecked, UserMessage::TestSignInStepRedirect, UserMessage::TestSignInStepReturn, UserMessage::TestSignInStepRedeem, UserMessage::TestSignInStepToken, UserMessage::TestSignInPassed, UserMessage::TestSignInFailed, UserMessage::AuditReportVersions, UserMessage::AuditReportSettings, UserMessage::AuditReportLinkedAccounts, UserMessage::AuditReportHardening, UserMessage::AuditReportDiagnosis, UserMessage::AuditReportEmergencyAccess, UserMessage::AuditReportLog, UserMessage::AuditReportReferences, UserMessage::AuditReportLimits, UserMessage::AuditReportOpenDecisions, UserMessage::AuditLimitProtectionLevel, UserMessage::AuditLimitNoCertification, UserMessage::HandoverAdministrators, UserMessage::HandoverEmergencyAccess, UserMessage::HandoverEmergencyAccessText, UserMessage::HandoverTenantOwner, UserMessage::HandoverTenantOwnerText, UserMessage::DiagnosisIncidentsNone, UserMessage::DiagnosisIncidentsOpen, UserMessage::DiagnosisScopeRefused, UserMessage::DiagnosisIncidentsNotSent, UserMessage::DiagnosisProfileMissing, UserMessage::DiagnosisProfileOk, UserMessage::ProfileMissingSubject, UserMessage::ProfileMissingReminderSubject, UserMessage::ProfileMissingBody, UserMessage::ProfileMissingBodyLink, UserMessage::ProfileMissingSince, UserMessage::GuidedRunOpen, UserMessage::GuidedReplaceRunConfirm, UserMessage::PersonalDataKeptLock, UserMessage::LinkLimitSubject, UserMessage::LinkLimitBody, UserMessage::TenantChangePasskeyWarning, UserMessage::TenantChangeExplanation, UserMessage::TenantChangeWarningConfirm, UserMessage::TenantChangeStartButton, UserMessage::TenantChangeWarningRequired, UserMessage::TenantChangeInvalid, UserMessage::TenantChangeNotActive, UserMessage::TenantChangeOtherTenant, UserMessage::TenantChangeExpired, UserMessage::TenantChangeSummary, UserMessage::TenantChangedAdminsSubject, UserMessage::TenantChangedAdminsBody, UserMessage::SettingsTenantChangeOffer, UserMessage::GuidedBusy, UserMessage::SettingRenewOn, UserMessage::SettingRenewOff, UserMessage::SettingRenewLonger, UserMessage::SettingRenewNewAddress, UserMessage::SettingRenewHigher, UserMessage::CriticalOperationPending => TextAudience::Administration,
            UserMessage::TenantChangedNoticeSubject, UserMessage::TenantChangedNoticeBody, UserMessage::PersonalDataKeptAddressBlock => TextAudience::Visitors,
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
            UserMessage::DiagnosisProfileMissing, UserMessage::DiagnosisProfileOk => [MessagePlaceholder::ProviderName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::DiagnosisScopeRefused, UserMessage::SettingRenewOn, UserMessage::SettingRenewOff, UserMessage::SettingRenewLonger, UserMessage::SettingRenewNewAddress, UserMessage::SettingRenewHigher, UserMessage::CriticalOperationPending => [MessagePlaceholder::ProviderName],
            UserMessage::DiagnosisReturnBlocked, UserMessage::DiagnosisClockOk, UserMessage::DiagnosisClockNotChecked, UserMessage::TestSignInStepRedirect, UserMessage::TestSignInStepReturn => [MessagePlaceholder::ProviderName],
            UserMessage::DiagnosisClockSkew => [MessagePlaceholder::ProviderName, MessagePlaceholder::Number],
            UserMessage::AuditLimitProtectionLevel, UserMessage::AuditLimitNoCertification, UserMessage::HandoverAdministrators, UserMessage::HandoverEmergencyAccessText, UserMessage::HandoverTenantOwner, UserMessage::HandoverTenantOwnerText => [MessagePlaceholder::ProviderName],
            UserMessage::TenantChangeSummary => [MessagePlaceholder::TenantDomain],
            UserMessage::LinkLimitSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::LinkLimitBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::Number, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::TenantChangedNoticeSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::TenantChangedNoticeBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::TenantDomain],
            UserMessage::TenantChangedAdminsSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::TenantDomain],
            UserMessage::TenantChangedAdminsBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::TenantDomain, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountName, MessagePlaceholder::TenantDomain, MessagePlaceholder::Link],
            UserMessage::ProfileMissingSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::ProfileMissingReminderSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::ProfileMissingBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::ProfileMissingBodyLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::ProfileMissingSince => [MessagePlaceholder::Date],
            UserMessage::TestMailSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::TestMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            default => [],
        };
    }
}

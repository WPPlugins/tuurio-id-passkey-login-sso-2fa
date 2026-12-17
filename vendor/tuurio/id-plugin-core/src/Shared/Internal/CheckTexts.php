<?php

/**
 * The texts of the core about the checks of the setup, the sender details of the e-mails and the notices.
 *
 * Use cases UC-01, UC-03. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-622, ANF-KERN-742.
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
 * $kind = CheckTexts::kind(UserMessage::SignInOr);
 * ```
 */
final class CheckTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::SignInOr, UserMessage::SignInContinue, UserMessage::SignInNewWindowButton, UserMessage::SignOutButton, UserMessage::SignOutFallbackButton, UserMessage::SignOutHome, UserMessage::NoticeContinueSetup, UserMessage::DiagnosisTitle, UserMessage::CheckTitleDiscovery, UserMessage::CheckTitleKeySet, UserMessage::CheckTitleCertificate, UserMessage::CheckTitleLogoutAddress, UserMessage::CheckTitleAdminConnected, UserMessage::CheckTitleEmergencyAccess, UserMessage::CheckTitleRefusals, UserMessage::CheckTitlePending, UserMessage::CheckTitleVersions, UserMessage::CheckTitleTestSignIn, UserMessage::CheckTitleRegisteredAddresses, UserMessage::CheckTitleCredentials, UserMessage::CheckTitleTestMail, UserMessage::CheckTitleReturnAddress, UserMessage::CheckTitleClock, UserMessage::CheckTitleIncidents, UserMessage::CheckTitleProfile, UserMessage::SettingMailSiteName, UserMessage::SettingMailLogo, UserMessage::SettingMailColor, UserMessage::SettingMailFooter, UserMessage::SettingMailImprint, UserMessage::SettingMailSenderNone, UserMessage::SenderStepTitle, UserMessage::SenderPreview, UserMessage::SenderSave, UserMessage::SenderLater, UserMessage::SenderOpenTitle, UserMessage::SenderOpenButton, UserMessage::MailButton, UserMessage::MailImprint, UserMessage::WasThisNotYou, UserMessage::WhatYouCanDo, UserMessage::WhatThisMeans, UserMessage::CheckTitleLogoutAudience, UserMessage::CheckTitleFailed, UserMessage::DiagnosisMenu => TextKind::Label,
            UserMessage::SignInEmailHint, UserMessage::SignInDirectHint, UserMessage::SignInNewWindow, UserMessage::SignInLostAccess, UserMessage::SettingMailSiteNameEffect, UserMessage::SettingMailLogoEffect, UserMessage::SettingMailColorEffect, UserMessage::SettingMailFooterEffect, UserMessage::SettingMailImprintEffect, UserMessage::SettingMailSenderNoneEffect, UserMessage::SenderStepIntro, UserMessage::SenderStepExample, UserMessage::SenderOpenText => TextKind::Help,
            UserMessage::NoticeSetupUnfinished, UserMessage::SenderStepHint, UserMessage::SenderNotice, UserMessage::BackendLockedOut => TextKind::Notice,
            UserMessage::SignInWindowDone, UserMessage::DiagnosisLogoutOtherClient, UserMessage::DiagnosisLogoutOtherClientNone, UserMessage::ImprintNotOwnSite => TextKind::Message,
            UserMessage::MailCopyLink, UserMessage::MailFooterDefault => TextKind::MailBody,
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
            UserMessage::SignInLostAccess, UserMessage::NoticeSetupUnfinished, UserMessage::NoticeContinueSetup, UserMessage::DiagnosisTitle, UserMessage::CheckTitleDiscovery, UserMessage::CheckTitleKeySet, UserMessage::CheckTitleCertificate, UserMessage::CheckTitleLogoutAddress, UserMessage::CheckTitleAdminConnected, UserMessage::CheckTitleEmergencyAccess, UserMessage::CheckTitleRefusals, UserMessage::CheckTitlePending, UserMessage::CheckTitleVersions, UserMessage::CheckTitleTestSignIn, UserMessage::CheckTitleRegisteredAddresses, UserMessage::CheckTitleCredentials, UserMessage::CheckTitleTestMail, UserMessage::CheckTitleReturnAddress, UserMessage::CheckTitleClock, UserMessage::CheckTitleIncidents, UserMessage::CheckTitleProfile, UserMessage::SettingMailSiteName, UserMessage::SettingMailSiteNameEffect, UserMessage::SettingMailLogo, UserMessage::SettingMailLogoEffect, UserMessage::SettingMailColor, UserMessage::SettingMailColorEffect, UserMessage::SettingMailFooter, UserMessage::SettingMailFooterEffect, UserMessage::SettingMailImprint, UserMessage::SettingMailImprintEffect, UserMessage::ImprintNotOwnSite, UserMessage::SettingMailSenderNone, UserMessage::SettingMailSenderNoneEffect, UserMessage::SenderStepTitle, UserMessage::SenderStepIntro, UserMessage::SenderStepHint, UserMessage::SenderStepExample, UserMessage::SenderPreview, UserMessage::SenderSave, UserMessage::SenderLater, UserMessage::SenderOpenTitle, UserMessage::SenderOpenText, UserMessage::SenderOpenButton, UserMessage::SenderNotice, UserMessage::CheckTitleLogoutAudience, UserMessage::DiagnosisLogoutOtherClient, UserMessage::DiagnosisLogoutOtherClientNone, UserMessage::CheckTitleFailed, UserMessage::DiagnosisMenu, UserMessage::BackendLockedOut => TextAudience::Administration,
            UserMessage::SignInOr, UserMessage::SignInContinue, UserMessage::SignInEmailHint, UserMessage::SignInDirectHint, UserMessage::SignInNewWindow, UserMessage::SignInNewWindowButton, UserMessage::SignInWindowDone, UserMessage::SignOutButton, UserMessage::SignOutFallbackButton, UserMessage::SignOutHome, UserMessage::MailButton, UserMessage::MailCopyLink, UserMessage::MailImprint, UserMessage::MailFooterDefault, UserMessage::WasThisNotYou, UserMessage::WhatYouCanDo, UserMessage::WhatThisMeans => TextAudience::Visitors,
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
            UserMessage::SignInDirectHint => [MessagePlaceholder::ServiceName],
            UserMessage::SignInNewWindow => [MessagePlaceholder::ServiceName],
            UserMessage::MailFooterDefault => [MessagePlaceholder::WebsiteName, MessagePlaceholder::WebsiteAddress],
            UserMessage::NoticeSetupUnfinished, UserMessage::DiagnosisTitle => [MessagePlaceholder::ProductName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::CheckTitleDiscovery, UserMessage::CheckTitleKeySet, UserMessage::CheckTitleCertificate, UserMessage::CheckTitleLogoutAddress, UserMessage::CheckTitleRegisteredAddresses, UserMessage::CheckTitleCredentials => [MessagePlaceholder::ProviderName],
            UserMessage::SignInLostAccess, UserMessage::SignOutFallbackButton => [MessagePlaceholder::ServiceName],
            UserMessage::SettingMailFooterEffect, UserMessage::SenderStepExample => [MessagePlaceholder::WebsiteDomain],
            UserMessage::ImprintNotOwnSite => [MessagePlaceholder::WebsiteAddress],
            default => [],
        };
    }
}

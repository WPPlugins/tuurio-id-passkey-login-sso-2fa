<?php

/**
 * The texts of the core about the start of the setup, the residual risks and other extensions.
 *
 * Use cases UC-01, UC-12. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-728, ANF-KERN-746.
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
 * $kind = RiskTexts::kind(UserMessage::PersonalDataKeptLog);
 * ```
 */
final class RiskTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::SetupTitle, UserMessage::SetupMenu, UserMessage::SetupProgress, UserMessage::SetupStepConsent, UserMessage::SetupStepWay, UserMessage::SetupStepConnection, UserMessage::SetupStepCheck, UserMessage::SetupStepOwnAccount, UserMessage::SetupStepLimits, UserMessage::RisksHeading, UserMessage::RisksConfirm, UserMessage::RiskSwitchOffOpensPasswordsTitle, UserMessage::RiskCodeRemovedPastThePluginTitle, UserMessage::RiskNoSchedulerTitle, UserMessage::RiskOtherSignInPathsTitle, UserMessage::RiskNewAccountShowsAddressTitle, UserMessage::RiskOpenTabAfterSignOutTitle, UserMessage::RiskTenantChangeTitle, UserMessage::RiskTenantAdministratorTitle, UserMessage::RiskApproverRightsTakenTitle, UserMessage::RiskPreviousClientTitle, UserMessage::RiskProbeSignInTitle => TextKind::Label,
            UserMessage::PersonalDataKeptLog => TextKind::Help,
            UserMessage::RiskSwitchOffOpensPasswords, UserMessage::RiskSwitchOffOpensPasswordsRemedy, UserMessage::RiskCodeRemovedPastThePlugin, UserMessage::RiskCodeRemovedPastThePluginRemedy, UserMessage::RiskNoScheduler, UserMessage::RiskNoSchedulerRemedy, UserMessage::RiskOtherSignInPaths, UserMessage::RiskOtherSignInPathsRemedy, UserMessage::RiskNewAccountShowsAddress, UserMessage::RiskNewAccountShowsAddressRemedy, UserMessage::RiskOpenTabAfterSignOut, UserMessage::RiskTenantChange, UserMessage::RiskTenantChangeRemedy, UserMessage::RiskTenantAdministrator, UserMessage::RiskTenantAdministratorRemedy, UserMessage::RiskApproverRightsTaken, UserMessage::RiskApproverRightsTakenRemedy, UserMessage::RiskPreviousClient, UserMessage::RiskPreviousClientRemedy, UserMessage::RiskProbeSignIn, UserMessage::RiskProbeSignInRemedy => TextKind::Notice,
            UserMessage::RiskMailSubject, UserMessage::ExtensionMailSubject, UserMessage::ExtensionMailInfoSubject, UserMessage::ExtensionMailSeveralSubject, UserMessage::SignInBlockMailSubject, UserMessage::PageLayoutMailSubject, UserMessage::SessionStoreMailSubject, UserMessage::ExtensionVersionMailSubject, UserMessage::ExtensionVersionReminderSubject => TextKind::MailSubject,
            UserMessage::RiskMailBody, UserMessage::RiskMailUnnamed, UserMessage::RiskMailReadMore, UserMessage::ExtensionMailBody, UserMessage::ExtensionMailSeveralBody, UserMessage::SignInBlockMailBody, UserMessage::PageLayoutMailBody, UserMessage::SessionStoreMailBody, UserMessage::ExtensionVersionMailBody, UserMessage::ExtensionVersionInstalled, UserMessage::ExtensionVersionUnreadable, UserMessage::ExtensionVersionReminderBody => TextKind::MailBody,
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
            UserMessage::PersonalDataKeptLog, UserMessage::SetupTitle, UserMessage::SetupMenu, UserMessage::SetupProgress, UserMessage::SetupStepConsent, UserMessage::SetupStepWay, UserMessage::SetupStepConnection, UserMessage::SetupStepCheck, UserMessage::SetupStepOwnAccount, UserMessage::SetupStepLimits, UserMessage::RisksHeading, UserMessage::RisksConfirm, UserMessage::RiskSwitchOffOpensPasswords, UserMessage::RiskSwitchOffOpensPasswordsRemedy, UserMessage::RiskSwitchOffOpensPasswordsTitle, UserMessage::RiskCodeRemovedPastThePlugin, UserMessage::RiskCodeRemovedPastThePluginRemedy, UserMessage::RiskCodeRemovedPastThePluginTitle, UserMessage::RiskNoScheduler, UserMessage::RiskNoSchedulerRemedy, UserMessage::RiskNoSchedulerTitle, UserMessage::RiskOtherSignInPaths, UserMessage::RiskOtherSignInPathsRemedy, UserMessage::RiskOtherSignInPathsTitle, UserMessage::RiskNewAccountShowsAddress, UserMessage::RiskNewAccountShowsAddressRemedy, UserMessage::RiskNewAccountShowsAddressTitle, UserMessage::RiskOpenTabAfterSignOut, UserMessage::RiskOpenTabAfterSignOutTitle, UserMessage::RiskTenantChange, UserMessage::RiskTenantChangeRemedy, UserMessage::RiskTenantChangeTitle, UserMessage::RiskTenantAdministrator, UserMessage::RiskTenantAdministratorRemedy, UserMessage::RiskTenantAdministratorTitle, UserMessage::RiskApproverRightsTaken, UserMessage::RiskApproverRightsTakenRemedy, UserMessage::RiskApproverRightsTakenTitle, UserMessage::RiskPreviousClient, UserMessage::RiskPreviousClientRemedy, UserMessage::RiskPreviousClientTitle, UserMessage::RiskProbeSignIn, UserMessage::RiskProbeSignInRemedy, UserMessage::RiskProbeSignInTitle, UserMessage::RiskMailSubject, UserMessage::RiskMailBody, UserMessage::RiskMailUnnamed, UserMessage::RiskMailReadMore, UserMessage::ExtensionMailSubject, UserMessage::ExtensionMailInfoSubject, UserMessage::ExtensionMailBody, UserMessage::ExtensionMailSeveralSubject, UserMessage::ExtensionMailSeveralBody, UserMessage::SignInBlockMailSubject, UserMessage::SignInBlockMailBody, UserMessage::PageLayoutMailSubject, UserMessage::PageLayoutMailBody, UserMessage::SessionStoreMailSubject, UserMessage::SessionStoreMailBody, UserMessage::ExtensionVersionMailSubject, UserMessage::ExtensionVersionMailBody, UserMessage::ExtensionVersionInstalled, UserMessage::ExtensionVersionUnreadable, UserMessage::ExtensionVersionReminderSubject, UserMessage::ExtensionVersionReminderBody => TextAudience::Administration,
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
            UserMessage::RiskCodeRemovedPastThePlugin, UserMessage::RiskOtherSignInPaths, UserMessage::RiskTenantAdministrator, UserMessage::RiskTenantAdministratorRemedy => [MessagePlaceholder::ServiceName],
            UserMessage::SetupTitle => [MessagePlaceholder::ProductName],
            UserMessage::SetupProgress => [MessagePlaceholder::Number, MessagePlaceholder::Number],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::RiskPreviousClient, UserMessage::RiskPreviousClientRemedy, UserMessage::RiskProbeSignIn, UserMessage::RiskProbeSignInRemedy => [MessagePlaceholder::ProviderName],
            UserMessage::RiskMailSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::Sentence],
            UserMessage::RiskMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::Sentence, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Sentence, MessagePlaceholder::Sentence, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::ExtensionName],
            UserMessage::ExtensionMailSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName],
            UserMessage::ExtensionMailInfoSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName],
            UserMessage::ExtensionMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ExtensionList, MessagePlaceholder::ExtensionList, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::ExtensionMailSeveralSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::Number],
            UserMessage::ExtensionMailSeveralBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::Number, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ExtensionList, MessagePlaceholder::Link],
            UserMessage::ExtensionVersionMailSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName],
            UserMessage::ExtensionVersionMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Sentence, MessagePlaceholder::Date, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::ExtensionVersionInstalled => [MessagePlaceholder::ExtensionName, MessagePlaceholder::Version, MessagePlaceholder::Version],
            UserMessage::ExtensionVersionUnreadable => [MessagePlaceholder::ExtensionName, MessagePlaceholder::Version],
            UserMessage::ExtensionVersionReminderSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName],
            UserMessage::ExtensionVersionReminderBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Date, MessagePlaceholder::Sentence, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::SignInBlockMailSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName],
            UserMessage::SignInBlockMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ExtensionName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ExtensionName, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::PageLayoutMailSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::PageLayoutMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::SessionStoreMailSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::SessionStoreMailBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ExtensionName, MessagePlaceholder::Link],
            default => [],
        };
    }
}

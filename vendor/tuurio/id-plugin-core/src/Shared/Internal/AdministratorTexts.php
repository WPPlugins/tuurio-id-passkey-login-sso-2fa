<?php

/**
 * The texts of the core about further administrators, the facts of the four-eyes approval, linking the own administrator account and check D5 of the diagnosis.
 *
 * Use cases UC-08, UC-25. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-111, ANF-KERN-117, ANF-KERN-118, ANF-KERN-425, ANF-KERN-621.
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
 * $kind = AdministratorTexts::kind(UserMessage::FurtherAdminFulfilled);
 * ```
 */
final class AdministratorTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::FurtherAdminAlone, UserMessage::FurtherAdminLabelAdministers, UserMessage::FurtherAdminLabelYou, UserMessage::FurtherAdminLabelUnseen, UserMessage::OwnLinkStartButton, UserMessage::OwnLinkConfirmQuestion, UserMessage::OwnLinkConfirmButton, UserMessage::OwnLinkCancelButton => TextKind::Label,
            UserMessage::FurtherAdminFulfilled, UserMessage::FurtherAdminOpen, UserMessage::FurtherAdminAttention, UserMessage::FurtherAdminDecided, UserMessage::FurtherAdminFullRights, UserMessage::FurtherAdminStepRights, UserMessage::FurtherAdminStepSignIn, UserMessage::FurtherAdminStepApprove, UserMessage::FurtherAdminNoRights, UserMessage::FurtherAdminSystemMeans, UserMessage::FurtherAdminTenant, UserMessage::FurtherAdminNotLinked, UserMessage::FourEyesFactOperations, UserMessage::FourEyesFactApprovers, UserMessage::FourEyesFactNoApprover, UserMessage::FourEyesFactFirstDecision, UserMessage::FourEyesFactSwitchesOff, UserMessage::FourEyesFactTwoAccounts, UserMessage::HardeningLimits => TextKind::Help,
            UserMessage::FourEyesSwitchedOff, UserMessage::FourEyesLapsedHint, UserMessage::OwnLinkWarning => TextKind::Notice,
            UserMessage::OwnLinkCompleted, UserMessage::OwnLinkCancelled, UserMessage::OwnLinkExpired, UserMessage::OwnLinkReplaced, UserMessage::OwnLinkNotAssigned, UserMessage::OwnLinkConfirmationExpired, UserMessage::OwnLinkFailed, UserMessage::OwnLinkStateChanged, UserMessage::OwnLinkTuurioAccountTaken, UserMessage::OwnLinkNotAvailable, UserMessage::OwnLinkNotAllowed, UserMessage::OwnLinkAlreadyLinked, UserMessage::DiagnosisSetupIncomplete, UserMessage::DiagnosisNoAdminConnected, UserMessage::DiagnosisHardeningOpen, UserMessage::DiagnosisAdminConnected, UserMessage::DiagnosisAdminLongUnseen => TextKind::Message,
            UserMessage::AccountRelockedSubject, UserMessage::AccountsRelockedSubject, UserMessage::FurtherAdminUnseenSubject, UserMessage::FourEyesSwitchedOffSubject, UserMessage::OwnLinkNoticeSubject => TextKind::MailSubject,
            UserMessage::AccountRelockedBody, UserMessage::AccountsRelockedBody, UserMessage::FurtherAdminUnseenBody, UserMessage::FourEyesSwitchedOffBody, UserMessage::FourEyesGoneAccount, UserMessage::OwnLinkNoticeBody => TextKind::MailBody,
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
            UserMessage::FurtherAdminFulfilled, UserMessage::FurtherAdminOpen, UserMessage::FurtherAdminAttention, UserMessage::FurtherAdminDecided, UserMessage::FurtherAdminFullRights, UserMessage::FurtherAdminStepRights, UserMessage::FurtherAdminStepSignIn, UserMessage::FurtherAdminStepApprove, UserMessage::FurtherAdminNoRights, UserMessage::FurtherAdminSystemMeans, UserMessage::FurtherAdminTenant, UserMessage::FurtherAdminAlone, UserMessage::FurtherAdminNotLinked, UserMessage::FurtherAdminLabelAdministers, UserMessage::FurtherAdminLabelYou, UserMessage::FurtherAdminLabelUnseen, UserMessage::AccountRelockedSubject, UserMessage::AccountRelockedBody, UserMessage::AccountsRelockedSubject, UserMessage::AccountsRelockedBody, UserMessage::FurtherAdminUnseenSubject, UserMessage::FurtherAdminUnseenBody, UserMessage::FourEyesSwitchedOff, UserMessage::FourEyesSwitchedOffSubject, UserMessage::FourEyesSwitchedOffBody, UserMessage::FourEyesGoneAccount, UserMessage::FourEyesLapsedHint, UserMessage::FourEyesFactOperations, UserMessage::FourEyesFactApprovers, UserMessage::FourEyesFactNoApprover, UserMessage::FourEyesFactFirstDecision, UserMessage::FourEyesFactSwitchesOff, UserMessage::FourEyesFactTwoAccounts, UserMessage::HardeningLimits, UserMessage::OwnLinkStartButton, UserMessage::OwnLinkConfirmQuestion, UserMessage::OwnLinkWarning, UserMessage::OwnLinkConfirmButton, UserMessage::OwnLinkCancelButton, UserMessage::OwnLinkCompleted, UserMessage::OwnLinkCancelled, UserMessage::OwnLinkExpired, UserMessage::OwnLinkReplaced, UserMessage::OwnLinkNotAssigned, UserMessage::OwnLinkConfirmationExpired, UserMessage::OwnLinkFailed, UserMessage::OwnLinkStateChanged, UserMessage::OwnLinkTuurioAccountTaken, UserMessage::OwnLinkNotAvailable, UserMessage::OwnLinkNotAllowed, UserMessage::OwnLinkAlreadyLinked, UserMessage::DiagnosisSetupIncomplete, UserMessage::DiagnosisNoAdminConnected, UserMessage::DiagnosisHardeningOpen, UserMessage::DiagnosisAdminConnected, UserMessage::DiagnosisAdminLongUnseen => TextAudience::Administration,
            UserMessage::OwnLinkNoticeSubject, UserMessage::OwnLinkNoticeBody => TextAudience::Visitors,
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
            UserMessage::OwnLinkStartButton, UserMessage::OwnLinkConfirmQuestion, UserMessage::OwnLinkWarning, UserMessage::OwnLinkCompleted, UserMessage::OwnLinkTuurioAccountTaken, UserMessage::OwnLinkNotAssigned, UserMessage::OwnLinkConfirmationExpired, UserMessage::OwnLinkNotAvailable, UserMessage::OwnLinkAlreadyLinked => [MessagePlaceholder::ServiceName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::HardeningLimits, UserMessage::DiagnosisSetupIncomplete, UserMessage::DiagnosisNoAdminConnected => [MessagePlaceholder::ProviderName],
            UserMessage::FurtherAdminFulfilled => [MessagePlaceholder::ServiceName],
            UserMessage::FurtherAdminOpen => [MessagePlaceholder::ServiceName],
            UserMessage::FurtherAdminAttention => [MessagePlaceholder::ServiceName],
            UserMessage::FurtherAdminStepSignIn => [MessagePlaceholder::ServiceName],
            UserMessage::FurtherAdminTenant => [MessagePlaceholder::ProviderName],
            UserMessage::FurtherAdminNotLinked => [MessagePlaceholder::ServiceName],
            UserMessage::FourEyesSwitchedOff => [MessagePlaceholder::ServiceName],
            UserMessage::FourEyesLapsedHint => [MessagePlaceholder::ChangeSummary],
            UserMessage::FourEyesFactApprovers => [MessagePlaceholder::Number, MessagePlaceholder::AccountList],
            UserMessage::DiagnosisHardeningOpen, UserMessage::DiagnosisAdminConnected, UserMessage::DiagnosisAdminLongUnseen => [MessagePlaceholder::ProviderName, MessagePlaceholder::Number],
            UserMessage::OwnLinkNoticeSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::TenantDomain],
            UserMessage::OwnLinkNoticeBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::TenantDomain, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ServiceName],
            UserMessage::FourEyesSwitchedOffSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::FourEyesSwitchedOffBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence, MessagePlaceholder::Link],
            UserMessage::FourEyesGoneAccount => [MessagePlaceholder::AccountName],
            UserMessage::FurtherAdminUnseenSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::FurtherAdminUnseenBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Date, MessagePlaceholder::Link],
            UserMessage::AccountRelockedSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::AccountsRelockedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::AccountsRelockedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountList, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::AccountRelockedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            default => [],
        };
    }
}

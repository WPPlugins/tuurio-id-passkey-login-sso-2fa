<?php

/**
 * The texts of the core about the emergency access, critical operations and the four-eyes approval.
 *
 * Use cases UC-09, UC-24, UC-25. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-405, ANF-KERN-407, ANF-KERN-422, ANF-KERN-423, ANF-KERN-424.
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
 * $kind = ApprovalTexts::kind(UserMessage::EmergencyAccessTitle);
 * ```
 */
final class ApprovalTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::EmergencyAccessTitle, UserMessage::EmergencyAccessCodeLabel, UserMessage::EmergencyAccessAccountLabel, UserMessage::EmergencyAccessButton, UserMessage::FourEyesApproveButton, UserMessage::FourEyesRejectButton, UserMessage::FourEyesWithdrawButton, UserMessage::EmergencyRelinkButton => TextKind::Label,
            UserMessage::EmergencyAccessIntro, UserMessage::CriticalOperationSignInAgain, UserMessage::FourEyesLapsedWithdrawn, UserMessage::FourEyesLapsedSwitchedOff, UserMessage::FourEyesLapsedAccess, UserMessage::SettingsWeakenSummary, UserMessage::EmergencyRelinkSummary => TextKind::Help,
            UserMessage::EmergencyAccessWarning => TextKind::Notice,
            UserMessage::EmergencyAccessRefused, UserMessage::EmergencyAccessClosed, UserMessage::EmergencyAccessFailed, UserMessage::EmergencyAccessSignedIn, UserMessage::EmergencyAccessUnacceptable, UserMessage::CriticalOperationDone, UserMessage::CriticalOperationNotAllowed, UserMessage::CriticalOperationNeedsLink, UserMessage::CriticalOperationExpired, UserMessage::CriticalOperationOtherPerson, UserMessage::CriticalOperationCancelled, UserMessage::CriticalOperationStateChanged, UserMessage::CriticalOperationFailed, UserMessage::FourEyesWaiting, UserMessage::FourEyesRequestOpen, UserMessage::FourEyesLapsedExpired, UserMessage::FourEyesRejected, UserMessage::FourEyesWithdrawn, UserMessage::FourEyesExpired, UserMessage::FourEyesNotAllowed, UserMessage::SettingsOwnAccountNotLinked, UserMessage::AccessUnderReview => TextKind::Message,
            UserMessage::EmergencyAccessUsedSubject, UserMessage::EmergencyAccessFailedSubject, UserMessage::FourEyesRequestSubject, UserMessage::FourEyesDoneSubject, UserMessage::FourEyesNotDoneSubject, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesLapsedSubject, UserMessage::SettingsWeakenedSubject, UserMessage::EmergencyRelinkedSubject => TextKind::MailSubject,
            UserMessage::EmergencyAccessUsedBody, UserMessage::EmergencyAccessFailedBody, UserMessage::EmergencyAccessAttempts, UserMessage::FourEyesRequestBody, UserMessage::FourEyesDoneBody, UserMessage::FourEyesNotDoneBody, UserMessage::FourEyesRejectedBody, UserMessage::FourEyesLapsedBody, UserMessage::SettingsWeakenedBody, UserMessage::EmergencyRelinkedBody => TextKind::MailBody,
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
            UserMessage::EmergencyAccessTitle, UserMessage::EmergencyAccessIntro, UserMessage::EmergencyAccessCodeLabel, UserMessage::EmergencyAccessAccountLabel, UserMessage::EmergencyAccessButton, UserMessage::EmergencyAccessClosed, UserMessage::EmergencyAccessFailed, UserMessage::EmergencyAccessSignedIn, UserMessage::EmergencyAccessWarning, UserMessage::EmergencyAccessUnacceptable, UserMessage::EmergencyAccessUsedSubject, UserMessage::EmergencyAccessUsedBody, UserMessage::EmergencyAccessFailedSubject, UserMessage::EmergencyAccessFailedBody, UserMessage::EmergencyAccessAttempts, UserMessage::CriticalOperationSignInAgain, UserMessage::CriticalOperationDone, UserMessage::CriticalOperationNotAllowed, UserMessage::CriticalOperationNeedsLink, UserMessage::CriticalOperationExpired, UserMessage::CriticalOperationOtherPerson, UserMessage::CriticalOperationCancelled, UserMessage::CriticalOperationStateChanged, UserMessage::CriticalOperationFailed, UserMessage::FourEyesWaiting, UserMessage::FourEyesRequestOpen, UserMessage::FourEyesRequestSubject, UserMessage::FourEyesRequestBody, UserMessage::FourEyesDoneBody, UserMessage::FourEyesDoneSubject, UserMessage::FourEyesNotDoneBody, UserMessage::FourEyesNotDoneSubject, UserMessage::FourEyesRejectedBody, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesLapsedBody, UserMessage::FourEyesLapsedSubject, UserMessage::FourEyesLapsedExpired, UserMessage::FourEyesLapsedWithdrawn, UserMessage::FourEyesLapsedSwitchedOff, UserMessage::FourEyesLapsedAccess, UserMessage::FourEyesRejected, UserMessage::FourEyesWithdrawn, UserMessage::FourEyesNotAllowed, UserMessage::FourEyesApproveButton, UserMessage::FourEyesRejectButton, UserMessage::FourEyesWithdrawButton, UserMessage::SettingsOwnAccountNotLinked, UserMessage::SettingsWeakenSummary, UserMessage::SettingsWeakenedSubject, UserMessage::SettingsWeakenedBody, UserMessage::EmergencyRelinkButton, UserMessage::EmergencyRelinkSummary, UserMessage::EmergencyRelinkedSubject, UserMessage::EmergencyRelinkedBody => TextAudience::Administration,
            UserMessage::EmergencyAccessRefused, UserMessage::FourEyesExpired, UserMessage::AccessUnderReview => TextAudience::Visitors,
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
            UserMessage::EmergencyAccessTitle => [MessagePlaceholder::ProductName],
            UserMessage::EmergencyAccessSignedIn => [MessagePlaceholder::ServiceName],
            UserMessage::CriticalOperationSignInAgain => [MessagePlaceholder::ServiceName],
            UserMessage::CriticalOperationNeedsLink => [MessagePlaceholder::ServiceName],
            UserMessage::CriticalOperationOtherPerson => [MessagePlaceholder::ServiceName],
            UserMessage::FourEyesNotAllowed => [MessagePlaceholder::ServiceName],
            UserMessage::SettingsOwnAccountNotLinked => [MessagePlaceholder::ServiceName],
            UserMessage::SettingsWeakenSummary => [MessagePlaceholder::SettingNames],
            UserMessage::EmergencyRelinkButton => [MessagePlaceholder::ServiceName],
            UserMessage::FourEyesRequestSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::FourEyesRequestBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ChangeSummary, MessagePlaceholder::Link],
            UserMessage::FourEyesDoneSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::FourEyesDoneBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ChangeSummary, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountName, MessagePlaceholder::Link],
            UserMessage::FourEyesNotDoneSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::FourEyesNotDoneBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ChangeSummary, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountName, MessagePlaceholder::Link],
            UserMessage::FourEyesRejectedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::FourEyesRejectedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ChangeSummary, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountName, MessagePlaceholder::Link],
            UserMessage::FourEyesLapsedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::FourEyesLapsedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::ChangeSummary, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Sentence, MessagePlaceholder::Link],
            UserMessage::SettingsWeakenedSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::SettingsWeakenedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::SettingNames, MessagePlaceholder::Link],
            UserMessage::EmergencyAccessUsedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::EmergencyAccessUsedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::EmergencyAccessFailedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::EmergencyAccessFailedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Number, MessagePlaceholder::Sentence, MessagePlaceholder::Link],
            UserMessage::EmergencyAccessAttempts => [MessagePlaceholder::Number, MessagePlaceholder::Number],
            UserMessage::EmergencyRelinkedSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::EmergencyRelinkedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            default => [],
        };
    }
}

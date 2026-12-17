<?php

/**
 * The texts of the core about the setup and the guided setup.
 *
 * Use cases UC-01. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-601, ANF-KERN-602, ANF-KERN-604.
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
 * $kind = SetupTexts::kind(UserMessage::SetupBack);
 * ```
 */
final class SetupTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::SetupBack, UserMessage::SetupContinue, UserMessage::SetupLater, UserMessage::SetupConsentHeading, UserMessage::SetupNextHeading, UserMessage::SetupConsentCheckbox, UserMessage::SetupWayHeading, UserMessage::GuidedAddressesHeading, UserMessage::GuidedApproveAddresses, UserMessage::GuidedOpenApproval, UserMessage::GuidedOpenConfirmation, UserMessage::GuidedCheckNow, UserMessage::GuidedCancel => TextKind::Label,
            UserMessage::SetupLaterNote, UserMessage::SetupConsentMeaning, UserMessage::SetupNextConsent, UserMessage::SetupNextWay, UserMessage::SetupNextRegister, UserMessage::SetupNextCheck, UserMessage::SetupNextOwnAccount, UserMessage::SetupNextLimits, UserMessage::SetupNoContactBeforeConsent, UserMessage::SetupWayManual, UserMessage::SetupWayGuided, UserMessage::GuidedWaitingApproval, UserMessage::GuidedWaitingConfirmation => TextKind::Help,
            UserMessage::GuidedManualCheck, UserMessage::GuidedApprovalHint => TextKind::Notice,
            UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::SetupCompleted, UserMessage::SetupPrerequisitesMissing, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedWait, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::GuidedFailed, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced => TextKind::Message,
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
            UserMessage::SetupBack, UserMessage::SetupContinue, UserMessage::SetupLater, UserMessage::SetupLaterNote, UserMessage::SetupConsentHeading, UserMessage::SetupConsentMeaning, UserMessage::SetupNextHeading, UserMessage::SetupNextConsent, UserMessage::SetupNextWay, UserMessage::SetupNextRegister, UserMessage::SetupNextCheck, UserMessage::SetupNextOwnAccount, UserMessage::SetupNextLimits, UserMessage::SetupConsentCheckbox, UserMessage::SetupNoContactBeforeConsent, UserMessage::SetupExpired, UserMessage::SetupSaveFailed, UserMessage::SetupCompleted, UserMessage::SetupPrerequisitesMissing, UserMessage::SetupWayHeading, UserMessage::SetupWayManual, UserMessage::SetupWayGuided, UserMessage::GuidedAddressesHeading, UserMessage::GuidedApproveAddresses, UserMessage::GuidedWaitingApproval, UserMessage::GuidedOpenApproval, UserMessage::GuidedWaitingConfirmation, UserMessage::GuidedOpenConfirmation, UserMessage::GuidedCheckNow, UserMessage::GuidedManualCheck, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedWait, UserMessage::GuidedCancel, UserMessage::GuidedCancelled, UserMessage::GuidedExpired, UserMessage::GuidedFailed, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedApprovalHint, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced => TextAudience::Administration,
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
            UserMessage::SetupConsentHeading, UserMessage::SetupConsentCheckbox => [MessagePlaceholder::ProductName],
            UserMessage::SetupLaterNote => [MessagePlaceholder::SetupLocation],
            UserMessage::SetupConsentMeaning => [MessagePlaceholder::ProductName, MessagePlaceholder::ProviderName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::SetupNextRegister, UserMessage::SetupWayManual, UserMessage::SetupWayGuided, UserMessage::GuidedAddressesHeading, UserMessage::GuidedApproveAddresses, UserMessage::GuidedWaitingApproval, UserMessage::GuidedOpenApproval, UserMessage::GuidedWaitingConfirmation, UserMessage::GuidedOpenConfirmation, UserMessage::GuidedManualCheck, UserMessage::GuidedStillWaiting, UserMessage::GuidedTryAgain, UserMessage::GuidedNoContract, UserMessage::GuidedNoPermission, UserMessage::GuidedApprovalHint, UserMessage::GuidedConnected, UserMessage::GuidedConnectedReplaced => [MessagePlaceholder::ProviderName],
            default => [],
        };
    }
}

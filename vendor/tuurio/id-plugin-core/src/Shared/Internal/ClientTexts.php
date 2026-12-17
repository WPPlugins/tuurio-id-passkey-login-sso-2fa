<?php

/**
 * The texts of the core about the change to a new client and updates of the plugin.
 *
 * Use cases UC-01, UC-06. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-602, ANF-KERN-627, ANF-KERN-749.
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
 * $kind = ClientTexts::kind(UserMessage::ClientRenewalOffer);
 * ```
 */
final class ClientTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::ClientRenewalStoredValue, UserMessage::ClientRenewalReportedValue, UserMessage::ClientRenewalNewClientId, UserMessage::ClientRenewalPreviousClientId, UserMessage::ClientRenewalTitle, UserMessage::ClientRenewalStart, UserMessage::ClientRenewalProbeButton, UserMessage::ClientRenewalProbeTitle, UserMessage::ClientRenewalKeepCurrent, UserMessage::UpdateNoteEntriesTitle, UserMessage::UpdateNoteEntriesDone, UserMessage::SetupHintPlanName => TextKind::Label,
            UserMessage::ClientRenewalOffer, UserMessage::ClientRenewalProbe, UserMessage::ClientRenewalProbeOtherwise => TextKind::Help,
            UserMessage::UpdateNoteEntriesWaiting, UserMessage::UpdateNoteEntriesStricter, UserMessage::UpdateNoteEntriesRole, UserMessage::SetupHintPlanLimits, UserMessage::SetupHintAvailability => TextKind::Notice,
            UserMessage::ClientRenewalNoTenantId, UserMessage::ClientRenewalNotLinked, UserMessage::ClientRenewalNoProtection, UserMessage::ClientRenewalOtherDomain, UserMessage::ClientRenewalOtherTenant, UserMessage::ClientRenewalCreatedOtherTenant, UserMessage::ClientRenewalRejected, UserMessage::ClientRenewalProbeFailed, UserMessage::ClientRenewalProbeMissing, UserMessage::ClientRenewalChanged, UserMessage::ClientRenewalNotTaken, UserMessage::ClientRenewalUnclear, UserMessage::ClientRenewalDone, UserMessage::ClientRenewalCancelled, UserMessage::GuidedUnsupported, UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::GuidedAddressesChanged => TextKind::Message,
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
            UserMessage::ClientRenewalOffer, UserMessage::ClientRenewalNoTenantId, UserMessage::ClientRenewalNotLinked, UserMessage::ClientRenewalNoProtection, UserMessage::ClientRenewalOtherDomain, UserMessage::ClientRenewalOtherTenant, UserMessage::ClientRenewalCreatedOtherTenant, UserMessage::ClientRenewalRejected, UserMessage::ClientRenewalProbe, UserMessage::ClientRenewalProbeOtherwise, UserMessage::ClientRenewalProbeFailed, UserMessage::ClientRenewalProbeMissing, UserMessage::ClientRenewalChanged, UserMessage::ClientRenewalNotTaken, UserMessage::ClientRenewalUnclear, UserMessage::ClientRenewalDone, UserMessage::ClientRenewalCancelled, UserMessage::ClientRenewalStoredValue, UserMessage::ClientRenewalReportedValue, UserMessage::ClientRenewalNewClientId, UserMessage::ClientRenewalPreviousClientId, UserMessage::ClientRenewalTitle, UserMessage::ClientRenewalStart, UserMessage::ClientRenewalProbeButton, UserMessage::ClientRenewalProbeTitle, UserMessage::ClientRenewalKeepCurrent, UserMessage::UpdateNoteEntriesTitle, UserMessage::UpdateNoteEntriesWaiting, UserMessage::UpdateNoteEntriesStricter, UserMessage::UpdateNoteEntriesRole, UserMessage::UpdateNoteEntriesDone, UserMessage::GuidedUnsupported, UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::GuidedAddressesChanged, UserMessage::SetupHintPlanLimits, UserMessage::SetupHintAvailability, UserMessage::SetupHintPlanName => TextAudience::Administration,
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
            // The connection tab names the service in the administration (ANF-KERN-610, UC-01 F8).
            UserMessage::ClientRenewalOffer, UserMessage::ClientRenewalNoTenantId, UserMessage::ClientRenewalNotLinked, UserMessage::ClientRenewalNoProtection, UserMessage::ClientRenewalOtherDomain, UserMessage::ClientRenewalOtherTenant, UserMessage::ClientRenewalCreatedOtherTenant, UserMessage::ClientRenewalRejected, UserMessage::ClientRenewalProbe, UserMessage::ClientRenewalProbeFailed, UserMessage::ClientRenewalProbeMissing, UserMessage::ClientRenewalChanged, UserMessage::ClientRenewalNotTaken, UserMessage::ClientRenewalUnclear, UserMessage::ClientRenewalDone, UserMessage::ClientRenewalCancelled, UserMessage::ClientRenewalReportedValue => [MessagePlaceholder::ProductName],
            UserMessage::GuidedTooManyAddresses, UserMessage::GuidedSharedHost, UserMessage::SetupHintPlanLimits, UserMessage::SetupHintAvailability => [MessagePlaceholder::ProviderName],
            default => [],
        };
    }
}

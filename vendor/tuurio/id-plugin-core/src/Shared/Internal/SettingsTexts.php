<?php

/**
 * The texts of the core about switching off, removal and the settings.
 *
 * Use cases UC-02, UC-07, UC-16, UC-17. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-607, ANF-KERN-608, ANF-KERN-630.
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
 * $kind = SettingsTexts::kind(UserMessage::PhpVersionTooOld);
 * ```
 */
final class SettingsTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::LockedAtSwitchOff, UserMessage::UnlockAfterCheck, UserMessage::SettingAutoCreate, UserMessage::SettingDefaultRole, UserMessage::SettingsEntriesHeading, UserMessage::SettingEntryAutoCreate, UserMessage::SettingEntryRole, UserMessage::SettingEntryFollowArea, UserMessage::SettingEntryPresetAdmit, UserMessage::SettingEntryPresetWait, UserMessage::SettingEntryPresetRole, UserMessage::SettingEntryAdmit, UserMessage::SettingEntryWait, UserMessage::SettingFourEyes, UserMessage::SettingValueOn, UserMessage::SettingValueOff, UserMessage::SettingWaitingRoomLimit, UserMessage::SettingContact => TextKind::Label,
            UserMessage::SwitchOffWhatApplies, UserMessage::SettingAutoLink, UserMessage::SettingAutoLinkEffect, UserMessage::SettingAutoCreateEffect, UserMessage::SettingDefaultRoleEffect, UserMessage::SettingEntryAutoCreateEffect, UserMessage::SettingEntryRoleEffect, UserMessage::SettingEntryRoleByExtension, UserMessage::SettingEntryNoProtection, UserMessage::SettingFourEyesEffect, UserMessage::SettingFourEyesSuggested, UserMessage::SettingPasswordLogin, UserMessage::SettingPasswordLoginEffect, UserMessage::SettingMaxWithoutBackend, UserMessage::SettingIdleWithoutBackend, UserMessage::SettingMaxWithBackend, UserMessage::SettingIdleWithBackend, UserMessage::SettingSessionEffect, UserMessage::SettingTrustedProxies, UserMessage::SettingTrustedProxiesEffect, UserMessage::SettingWaitingRoomLimitEffect, UserMessage::SettingContactEffect, UserMessage::SettingsInvalid, UserMessage::SettingsImportInvalid => TextKind::Help,
            UserMessage::SwitchOffLockOffer, UserMessage::SwitchOffNoLockNotice => TextKind::Notice,
            UserMessage::PhpVersionTooOld, UserMessage::UpdateFailed, UserMessage::SwitchOffOwnAccessMissing, UserMessage::SwitchOffListChanged, UserMessage::SwitchOffLockFailed, UserMessage::RemovedStillAtTuurio, UserMessage::RemovalFailed, UserMessage::AccountUnlocked, UserMessage::SettingsSaved => TextKind::Message,
            UserMessage::SwitchedOffSubject => TextKind::MailSubject,
            UserMessage::SwitchedOffBody, UserMessage::SwitchedOffBodyLink, UserMessage::SwitchedOffAccounts, UserMessage::SwitchedOffNoAccounts, UserMessage::SwitchedOffMoreAccounts, UserMessage::SwitchedOffLocked => TextKind::MailBody,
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
            UserMessage::PhpVersionTooOld, UserMessage::UpdateFailed, UserMessage::SwitchOffWhatApplies, UserMessage::SwitchOffLockOffer, UserMessage::SwitchOffNoLockNotice, UserMessage::SwitchOffOwnAccessMissing, UserMessage::SwitchOffListChanged, UserMessage::SwitchOffLockFailed, UserMessage::SwitchedOffSubject, UserMessage::SwitchedOffBody, UserMessage::SwitchedOffBodyLink, UserMessage::SwitchedOffAccounts, UserMessage::SwitchedOffNoAccounts, UserMessage::SwitchedOffMoreAccounts, UserMessage::SwitchedOffLocked, UserMessage::RemovedStillAtTuurio, UserMessage::RemovalFailed, UserMessage::LockedAtSwitchOff, UserMessage::UnlockAfterCheck, UserMessage::AccountUnlocked, UserMessage::SettingAutoLink, UserMessage::SettingAutoLinkEffect, UserMessage::SettingAutoCreate, UserMessage::SettingAutoCreateEffect, UserMessage::SettingDefaultRole, UserMessage::SettingDefaultRoleEffect, UserMessage::SettingsEntriesHeading, UserMessage::SettingEntryAutoCreate, UserMessage::SettingEntryAutoCreateEffect, UserMessage::SettingEntryRole, UserMessage::SettingEntryRoleEffect, UserMessage::SettingEntryRoleByExtension, UserMessage::SettingEntryNoProtection, UserMessage::SettingEntryFollowArea, UserMessage::SettingEntryPresetAdmit, UserMessage::SettingEntryPresetWait, UserMessage::SettingEntryPresetRole, UserMessage::SettingEntryAdmit, UserMessage::SettingEntryWait, UserMessage::SettingFourEyes, UserMessage::SettingValueOn, UserMessage::SettingValueOff, UserMessage::SettingFourEyesEffect, UserMessage::SettingFourEyesSuggested, UserMessage::SettingPasswordLogin, UserMessage::SettingPasswordLoginEffect, UserMessage::SettingMaxWithoutBackend, UserMessage::SettingIdleWithoutBackend, UserMessage::SettingMaxWithBackend, UserMessage::SettingIdleWithBackend, UserMessage::SettingSessionEffect, UserMessage::SettingTrustedProxies, UserMessage::SettingTrustedProxiesEffect, UserMessage::SettingWaitingRoomLimit, UserMessage::SettingWaitingRoomLimitEffect, UserMessage::SettingContact, UserMessage::SettingContactEffect, UserMessage::SettingsSaved, UserMessage::SettingsInvalid, UserMessage::SettingsImportInvalid => TextAudience::Administration,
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
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::SettingAutoLinkEffect, UserMessage::SettingAutoCreateEffect, UserMessage::SettingPasswordLoginEffect, UserMessage::SwitchOffWhatApplies, UserMessage::RemovedStillAtTuurio => [MessagePlaceholder::ProviderName],
            UserMessage::SwitchedOffSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::SwitchedOffBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountList, MessagePlaceholder::Sentence, MessagePlaceholder::Sentence, MessagePlaceholder::Sentence],
            UserMessage::SwitchedOffBodyLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::AccountList, MessagePlaceholder::Sentence, MessagePlaceholder::Sentence, MessagePlaceholder::Sentence, MessagePlaceholder::Link],
            UserMessage::SwitchedOffAccounts => [MessagePlaceholder::Number],
            UserMessage::SwitchedOffMoreAccounts => [MessagePlaceholder::Number],
            default => [],
        };
    }
}

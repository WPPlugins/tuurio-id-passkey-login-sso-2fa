<?php

/**
 * The texts of the core about the waiting room.
 *
 * Use cases UC-10, UC-11, UC-20. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-112, ANF-KERN-114, ANF-KERN-119.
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
 * $kind = WaitingRoomTexts::kind(UserMessage::WaitingReasonAutoLinkOff);
 * ```
 */
final class WaitingRoomTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::WaitingReasonAutoLinkOff, UserMessage::WaitingReasonAlreadyLinked, UserMessage::WaitingReasonBackendAccess, UserMessage::WaitingReasonAddressUnverified, UserMessage::WaitingReasonSeveralAccounts, UserMessage::WaitingReasonAutoCreateOff, UserMessage::WaitingReasonNoDefaultRole, UserMessage::WaitingReasonDefaultRoleBackend, UserMessage::WaitingReasonPoolAlwaysBackend, UserMessage::WaitingReasonNotMember, UserMessage::WaitingReasonFormRegistration => TextKind::Help,
            UserMessage::WaitingWarningOtherPerson => TextKind::Notice,
            UserMessage::WaitingReasonNoAddress, UserMessage::WaitingExpired, UserMessage::WaitingAlreadyDecided, UserMessage::WaitingNotAllowed, UserMessage::WaitingRejected, UserMessage::WaitingRefusalRevoked, UserMessage::WaitingStateChanged, UserMessage::WaitingLinked, UserMessage::WaitingCreated => TextKind::Message,
            UserMessage::WaitingLimitSubject, UserMessage::WaitingBackendSubject, UserMessage::DefaultRoleBackendSubject, UserMessage::AccountDisabledSubject => TextKind::MailSubject,
            UserMessage::WaitingLimitBody, UserMessage::WaitingBackendBody, UserMessage::DefaultRoleBackendBody, UserMessage::DefaultRoleNamed, UserMessage::DefaultRoleUnnamed, UserMessage::AccountDisabledBody => TextKind::MailBody,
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
            UserMessage::WaitingReasonAutoLinkOff, UserMessage::WaitingReasonAlreadyLinked, UserMessage::WaitingReasonBackendAccess, UserMessage::WaitingReasonAddressUnverified, UserMessage::WaitingReasonSeveralAccounts, UserMessage::WaitingReasonNoAddress, UserMessage::WaitingReasonAutoCreateOff, UserMessage::WaitingReasonNoDefaultRole, UserMessage::WaitingReasonDefaultRoleBackend, UserMessage::WaitingReasonPoolAlwaysBackend, UserMessage::WaitingReasonNotMember, UserMessage::WaitingReasonFormRegistration, UserMessage::WaitingWarningOtherPerson, UserMessage::WaitingLimitSubject, UserMessage::WaitingLimitBody, UserMessage::WaitingBackendSubject, UserMessage::WaitingBackendBody, UserMessage::DefaultRoleBackendSubject, UserMessage::DefaultRoleBackendBody, UserMessage::DefaultRoleNamed, UserMessage::DefaultRoleUnnamed, UserMessage::AccountDisabledSubject, UserMessage::AccountDisabledBody, UserMessage::WaitingExpired, UserMessage::WaitingAlreadyDecided, UserMessage::WaitingNotAllowed, UserMessage::WaitingRejected, UserMessage::WaitingRefusalRevoked, UserMessage::WaitingStateChanged, UserMessage::WaitingLinked, UserMessage::WaitingCreated => TextAudience::Administration,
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
            UserMessage::WaitingBackendSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::WaitingBackendBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::WaitingLimitSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::WaitingLimitBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::Number, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::DefaultRoleBackendSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::DefaultRoleBackendBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Sentence, MessagePlaceholder::Link],
            UserMessage::DefaultRoleNamed => [MessagePlaceholder::RoleName],
            UserMessage::AccountDisabledSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::AccountDisabledBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            default => [],
        };
    }
}

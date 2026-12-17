<?php

/**
 * The texts of the core about incidents and the diagnosis.
 *
 * Use cases UC-12. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-621, ANF-KERN-637.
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
 * $kind = IncidentTexts::kind(UserMessage::IncidentSubject);
 * ```
 */
final class IncidentTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::DiagnosisLogoutUnreachable => TextKind::Notice,
            UserMessage::DiagnosisCheckFailed, UserMessage::DiagnosisNotConnected, UserMessage::DiagnosisDiscoveryOk, UserMessage::DiagnosisDiscoveryFailed, UserMessage::DiagnosisKeysOk, UserMessage::DiagnosisKeysFailed, UserMessage::DiagnosisKeysNotChecked, UserMessage::DiagnosisCertificateOk, UserMessage::DiagnosisCertificateExpiring, UserMessage::DiagnosisCertificateInvalid, UserMessage::DiagnosisServerTrustOutdated, UserMessage::DiagnosisCertificateNotChecked, UserMessage::DiagnosisLogoutOk, UserMessage::DiagnosisEmergencyClosed, UserMessage::DiagnosisEmergencyOpen, UserMessage::DiagnosisRefusalsNormal, UserMessage::DiagnosisRefusalsAccumulated, UserMessage::DiagnosisNothingPending, UserMessage::DiagnosisPeopleWaiting, UserMessage::DiagnosisOnePersonWaiting, UserMessage::DiagnosisOrphanedLinks, UserMessage::DiagnosisUpToDate, UserMessage::DiagnosisUpdateAvailable, UserMessage::DiagnosisSecurityUpdate, UserMessage::DiagnosisAddressesFit, UserMessage::DiagnosisAddressesChanged, UserMessage::DiagnosisAddressesUnknown, UserMessage::DiagnosisCredentialsAccepted, UserMessage::DiagnosisCredentialsRejected, UserMessage::DiagnosisCredentialsNotChecked, UserMessage::DiagnosisSecretUnreadable, UserMessage::DiagnosisTestMailSent, UserMessage::DiagnosisTestMailFailed => TextKind::Message,
            UserMessage::IncidentSubject, UserMessage::IncidentReminderSubject, UserMessage::IncidentResolvedSubject => TextKind::MailSubject,
            UserMessage::IncidentResolvedBody, UserMessage::IncidentReminderSince, UserMessage::IncidentUnreachable, UserMessage::IncidentCertificateInvalid, UserMessage::IncidentServerTrustOutdated, UserMessage::IncidentDiscoveryUnusable, UserMessage::IncidentKeySetUnusable, UserMessage::IncidentKeyMismatch, UserMessage::IncidentAddressesChanged, UserMessage::IncidentAddressesChangedLink, UserMessage::IncidentCredentialsRejected, UserMessage::IncidentCredentialsRejectedLink, UserMessage::IncidentUserLimit, UserMessage::IncidentUserLimitLink, UserMessage::IncidentScopeRefused, UserMessage::IncidentScopeRefusedLink, UserMessage::IncidentClockSkew, UserMessage::IncidentSecretUnreadable, UserMessage::IncidentLogoutUnreachable, UserMessage::IncidentEmergencyAccessOpen => TextKind::MailBody,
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
            UserMessage::IncidentSubject, UserMessage::IncidentReminderSubject, UserMessage::IncidentResolvedSubject, UserMessage::IncidentResolvedBody, UserMessage::IncidentReminderSince, UserMessage::IncidentUnreachable, UserMessage::IncidentCertificateInvalid, UserMessage::IncidentServerTrustOutdated, UserMessage::IncidentDiscoveryUnusable, UserMessage::IncidentKeySetUnusable, UserMessage::IncidentKeyMismatch, UserMessage::IncidentAddressesChanged, UserMessage::IncidentAddressesChangedLink, UserMessage::IncidentCredentialsRejected, UserMessage::IncidentCredentialsRejectedLink, UserMessage::IncidentUserLimit, UserMessage::IncidentUserLimitLink, UserMessage::IncidentScopeRefused, UserMessage::IncidentScopeRefusedLink, UserMessage::IncidentClockSkew, UserMessage::IncidentSecretUnreadable, UserMessage::IncidentLogoutUnreachable, UserMessage::IncidentEmergencyAccessOpen, UserMessage::DiagnosisCheckFailed, UserMessage::DiagnosisNotConnected, UserMessage::DiagnosisDiscoveryOk, UserMessage::DiagnosisDiscoveryFailed, UserMessage::DiagnosisKeysOk, UserMessage::DiagnosisKeysFailed, UserMessage::DiagnosisKeysNotChecked, UserMessage::DiagnosisCertificateOk, UserMessage::DiagnosisCertificateExpiring, UserMessage::DiagnosisCertificateInvalid, UserMessage::DiagnosisServerTrustOutdated, UserMessage::DiagnosisCertificateNotChecked, UserMessage::DiagnosisLogoutOk, UserMessage::DiagnosisLogoutUnreachable, UserMessage::DiagnosisEmergencyClosed, UserMessage::DiagnosisEmergencyOpen, UserMessage::DiagnosisRefusalsNormal, UserMessage::DiagnosisRefusalsAccumulated, UserMessage::DiagnosisNothingPending, UserMessage::DiagnosisPeopleWaiting, UserMessage::DiagnosisOnePersonWaiting, UserMessage::DiagnosisOrphanedLinks, UserMessage::DiagnosisUpToDate, UserMessage::DiagnosisUpdateAvailable, UserMessage::DiagnosisSecurityUpdate, UserMessage::DiagnosisAddressesFit, UserMessage::DiagnosisAddressesChanged, UserMessage::DiagnosisAddressesUnknown, UserMessage::DiagnosisCredentialsAccepted, UserMessage::DiagnosisCredentialsRejected, UserMessage::DiagnosisCredentialsNotChecked, UserMessage::DiagnosisSecretUnreadable, UserMessage::DiagnosisTestMailSent, UserMessage::DiagnosisTestMailFailed => TextAudience::Administration,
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
            UserMessage::DiagnosisNotConnected, UserMessage::DiagnosisDiscoveryOk, UserMessage::DiagnosisDiscoveryFailed, UserMessage::DiagnosisKeysOk, UserMessage::DiagnosisKeysFailed, UserMessage::DiagnosisKeysNotChecked, UserMessage::DiagnosisCertificateInvalid, UserMessage::DiagnosisServerTrustOutdated, UserMessage::DiagnosisCertificateNotChecked, UserMessage::DiagnosisRefusalsAccumulated, UserMessage::DiagnosisAddressesFit, UserMessage::DiagnosisAddressesChanged, UserMessage::DiagnosisAddressesUnknown, UserMessage::DiagnosisCredentialsAccepted, UserMessage::DiagnosisCredentialsRejected, UserMessage::DiagnosisCredentialsNotChecked => [MessagePlaceholder::ProviderName],
            UserMessage::DiagnosisCertificateOk, UserMessage::DiagnosisCertificateExpiring, UserMessage::DiagnosisOrphanedLinks => [MessagePlaceholder::ProviderName, MessagePlaceholder::Number],
            UserMessage::DiagnosisLogoutOk, UserMessage::DiagnosisLogoutUnreachable => [MessagePlaceholder::ProviderName, MessagePlaceholder::NetworkAddress, MessagePlaceholder::Date],
            UserMessage::DiagnosisPeopleWaiting => [MessagePlaceholder::Number],
            UserMessage::DiagnosisUpToDate, UserMessage::DiagnosisUpdateAvailable, UserMessage::DiagnosisSecurityUpdate => [MessagePlaceholder::Version],
            UserMessage::IncidentSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::IncidentReminderSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::IncidentResolvedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::IncidentResolvedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::IncidentReminderSince => [MessagePlaceholder::Date],
            UserMessage::IncidentUnreachable => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentCertificateInvalid => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentServerTrustOutdated => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentDiscoveryUnusable => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentKeySetUnusable => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentKeyMismatch => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentAddressesChanged => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentAddressesChangedLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentCredentialsRejected => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentCredentialsRejectedLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentUserLimit => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentUserLimitLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentScopeRefused => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentScopeRefusedLink => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentClockSkew => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentSecretUnreadable => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentLogoutUnreachable => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            UserMessage::IncidentEmergencyAccessOpen => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Sentence],
            default => [],
        };
    }
}

<?php

/**
 * The texts of the core about account links, e-mail addresses, unlinking and the sole administrator.
 *
 * Use cases UC-19, UC-21, UC-22. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-120, ANF-KERN-130, ANF-KERN-131.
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
 * $kind = AccountTexts::kind(UserMessage::LinkRequestSubject);
 * ```
 */
final class AccountTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::LinkConfirmQuestion, UserMessage::LinkConfirmHeading, UserMessage::LinkConfirmButton, UserMessage::LinkDeclineButton, UserMessage::LinkRenewedSignInButton, UserMessage::EmailConfirmButton, UserMessage::EmailRejectButton, UserMessage::CriticalConfirmEmailSummary, UserMessage::LabelLastSignIn, UserMessage::LabelAddressTakenOver, UserMessage::LabelAddressUnverified, UserMessage::LabelAddressConflict => TextKind::Label,
            UserMessage::LinkConfirmEffect, UserMessage::EmailConfirmQuestion, UserMessage::UnlinkConsequence, UserMessage::CriticalLinkBackendSummary, UserMessage::CriticalLinkBackendMailSummary, UserMessage::CriticalUnlinkBackendSummary => TextKind::Help,
            UserMessage::LinkConfirmOnlyIfRequested, UserMessage::UnlinkBackendWarning, UserMessage::UnlinkLastPathWarning, UserMessage::UnlinkSoleAdminWarning, UserMessage::DeleteSoleAdminWarning, UserMessage::RightsSoleAdminWarning, UserMessage::LastAccessPathWarning => TextKind::Notice,
            UserMessage::LinkRenewedSignInNeeded, UserMessage::LinkRequestInvalid, UserMessage::LinkConfirmed, UserMessage::LinkConfirmedSignedIn, UserMessage::LinkDeclined, UserMessage::LinkStateChanged, UserMessage::EmailConfirmExpired, UserMessage::EmailConfirmed, UserMessage::EmailRejected, UserMessage::EmailConflict, UserMessage::UnlinkRefusedLastPath, UserMessage::UnlinkExpired, UserMessage::UnlinkStateChanged, UserMessage::Unlinked, UserMessage::AddressConfirmed, UserMessage::AccountDeletedTuurioStays => TextKind::Message,
            UserMessage::LinkRequestSubject, UserMessage::EmailTakenOverNewSubject, UserMessage::EmailTakenOverOldSubject, UserMessage::EmailPendingOldSubject, UserMessage::EmailPendingAdminsSubject, UserMessage::EmailRejectedAdminsSubject, UserMessage::EmailConflictAdminsSubject, UserMessage::RightsRaisedSubject, UserMessage::SoleAdminLeftSubject, UserMessage::UnlinkNoticeSubject, UserMessage::ForgotPasswordLinkedSubject => TextKind::MailSubject,
            UserMessage::LinkRequestBody, UserMessage::EmailTakenOverNewBody, UserMessage::EmailTakenOverOldBody, UserMessage::EmailPendingOldBody, UserMessage::EmailPendingAdminsBody, UserMessage::EmailRejectedAdminsBody, UserMessage::EmailConflictAdminsBody, UserMessage::RightsRaisedBody, UserMessage::SoleAdminLeftUnlinkedBody, UserMessage::SoleAdminLeftDeletedBody, UserMessage::SoleAdminLeftRightsBody, UserMessage::SoleAdminLeftBody, UserMessage::UnlinkNoticeBody, UserMessage::ForgotPasswordLinkedBody => TextKind::MailBody,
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
            UserMessage::EmailConfirmQuestion, UserMessage::EmailConfirmButton, UserMessage::EmailRejectButton, UserMessage::EmailConfirmExpired, UserMessage::EmailConfirmed, UserMessage::EmailRejected, UserMessage::EmailConflict, UserMessage::EmailPendingAdminsSubject, UserMessage::EmailPendingAdminsBody, UserMessage::EmailRejectedAdminsSubject, UserMessage::EmailRejectedAdminsBody, UserMessage::EmailConflictAdminsSubject, UserMessage::EmailConflictAdminsBody, UserMessage::RightsRaisedSubject, UserMessage::RightsRaisedBody, UserMessage::UnlinkConsequence, UserMessage::UnlinkBackendWarning, UserMessage::UnlinkLastPathWarning, UserMessage::UnlinkSoleAdminWarning, UserMessage::DeleteSoleAdminWarning, UserMessage::RightsSoleAdminWarning, UserMessage::SoleAdminLeftSubject, UserMessage::SoleAdminLeftUnlinkedBody, UserMessage::SoleAdminLeftDeletedBody, UserMessage::SoleAdminLeftRightsBody, UserMessage::SoleAdminLeftBody, UserMessage::UnlinkRefusedLastPath, UserMessage::UnlinkExpired, UserMessage::UnlinkStateChanged, UserMessage::Unlinked, UserMessage::AddressConfirmed, UserMessage::LastAccessPathWarning, UserMessage::AccountDeletedTuurioStays, UserMessage::CriticalLinkBackendSummary, UserMessage::CriticalLinkBackendMailSummary, UserMessage::CriticalUnlinkBackendSummary, UserMessage::CriticalConfirmEmailSummary, UserMessage::LabelLastSignIn, UserMessage::LabelAddressTakenOver, UserMessage::LabelAddressUnverified, UserMessage::LabelAddressConflict => TextAudience::Administration,
            UserMessage::LinkRequestSubject, UserMessage::LinkRequestBody, UserMessage::LinkConfirmQuestion, UserMessage::LinkConfirmHeading, UserMessage::LinkConfirmEffect, UserMessage::LinkConfirmOnlyIfRequested, UserMessage::LinkConfirmButton, UserMessage::LinkDeclineButton, UserMessage::LinkRenewedSignInNeeded, UserMessage::LinkRenewedSignInButton, UserMessage::LinkRequestInvalid, UserMessage::LinkConfirmed, UserMessage::LinkConfirmedSignedIn, UserMessage::LinkDeclined, UserMessage::LinkStateChanged, UserMessage::EmailTakenOverNewSubject, UserMessage::EmailTakenOverNewBody, UserMessage::EmailTakenOverOldSubject, UserMessage::EmailTakenOverOldBody, UserMessage::EmailPendingOldSubject, UserMessage::EmailPendingOldBody, UserMessage::UnlinkNoticeSubject, UserMessage::UnlinkNoticeBody, UserMessage::ForgotPasswordLinkedSubject, UserMessage::ForgotPasswordLinkedBody => TextAudience::Visitors,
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
            // The visitor sees the effect beside the account heading (UC-11, ANF-KERN-610).
            UserMessage::LinkConfirmEffect => [MessagePlaceholder::ServiceName],
            UserMessage::CriticalLinkBackendSummary => [MessagePlaceholder::AccountName, MessagePlaceholder::EmailAddress],
            UserMessage::CriticalLinkBackendMailSummary => [MessagePlaceholder::AccountName],
            UserMessage::CriticalUnlinkBackendSummary => [MessagePlaceholder::AccountName],
            UserMessage::AccountDeletedTuurioStays => [MessagePlaceholder::TenantDomain],
            UserMessage::UnlinkSoleAdminWarning, UserMessage::DeleteSoleAdminWarning, UserMessage::RightsSoleAdminWarning => [MessagePlaceholder::ProviderName],
            UserMessage::RightsRaisedSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::RightsRaisedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::EmailPendingAdminsSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::EmailPendingAdminsBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::EmailPendingOldSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::EmailPendingOldBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::ServiceName],
            UserMessage::EmailRejectedAdminsSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::EmailRejectedAdminsBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::EmailConflictAdminsSubject => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName],
            UserMessage::EmailConflictAdminsBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link],
            UserMessage::LinkRequestSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::LinkRequestBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::ConfirmationAddress],
            UserMessage::UnlinkNoticeSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::UnlinkNoticeBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::TenantDomain],
            UserMessage::ForgotPasswordLinkedSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::ForgotPasswordLinkedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::TenantDomain],
            UserMessage::EmailTakenOverNewSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::EmailTakenOverNewBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress],
            UserMessage::EmailTakenOverOldSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::EmailTakenOverOldBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::WebsiteAddress],
            UserMessage::SoleAdminLeftSubject => [MessagePlaceholder::WebsiteHost],
            UserMessage::SoleAdminLeftBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link],
            UserMessage::SoleAdminLeftUnlinkedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::AccountName],
            UserMessage::SoleAdminLeftDeletedBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::AccountName],
            UserMessage::SoleAdminLeftRightsBody => [MessagePlaceholder::WebsiteHost, MessagePlaceholder::AccountName, MessagePlaceholder::WebsiteAddress, MessagePlaceholder::Link, MessagePlaceholder::Link, MessagePlaceholder::AccountName],
            default => [],
        };
    }
}

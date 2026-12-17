<?php

/**
 * The texts of the core about signing in and out, the sign-in button and page, the profile box and the checklist to secure the access.
 *
 * Use cases UC-01, UC-13, UC-14. Requirements ANF-KERN-613 (English is the source language; every text goes through
 * the host's translation), ANF-KERN-744 (every text states its kind and its readers), ANF-KERN-205, ANF-KERN-315, ANF-KERN-426, ANF-KERN-501, ANF-KERN-610.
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
 * $kind = SignInTexts::kind(UserMessage::SignInCancelled);
 * ```
 */
final class SignInTexts implements \TuurioId\Core\Shared\Internal\MessageCatalog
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
            UserMessage::LabelEmailEntered, UserMessage::LabelSignedInAs, UserMessage::SignInOtherAccountContinue, UserMessage::SignInOtherAccountSwitch, UserMessage::ButtonTenant, UserMessage::ButtonNeutral, UserMessage::SignOutQuestion, UserMessage::SignOutHeading, UserMessage::SignOutYes, UserMessage::SignOutNo, UserMessage::ServiceNeutral, UserMessage::ServiceSignInPage, UserMessage::ProfileBoxAccountPage => TextKind::Label,
            UserMessage::SignInContact, UserMessage::SignInOtherAccountExplain, UserMessage::SignOutConsequence, UserMessage::ProfileBoxConnected, UserMessage::ProfileBoxEmailNote, UserMessage::ProfileBoxDeletion, UserMessage::HardeningSignIn, UserMessage::HardeningRecovery, UserMessage::HardeningEmergencyAccess, UserMessage::HardeningFurtherAdmin => TextKind::Help,
            UserMessage::SignInOtherAccountHint, UserMessage::SignOutConfirmationNote => TextKind::Notice,
            UserMessage::SignInCancelled, UserMessage::SignInJustSignedOut, UserMessage::SignInExpired, UserMessage::SignInFormExpired, UserMessage::SignInFailed, UserMessage::SignInNotSetUp, UserMessage::SignInOtherAccount, UserMessage::TuurioUnreachable, UserMessage::SignInNotPossible, UserMessage::NoNewAccountsHere, UserMessage::UserLimitReached, UserMessage::SignInPaused, UserMessage::SignInUnavailable, UserMessage::SignOutConfirmed, UserMessage::SignOutStayedSignedIn, UserMessage::SignedOutOfWebsite, UserMessage::SignOutNotConfirmed, UserMessage::SignOutReturnNotConfirmed, UserMessage::SignOutExpired => TextKind::Message,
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
            UserMessage::HardeningSignIn, UserMessage::HardeningRecovery, UserMessage::HardeningEmergencyAccess, UserMessage::HardeningFurtherAdmin => TextAudience::Administration,
            UserMessage::SignInCancelled, UserMessage::SignInJustSignedOut, UserMessage::SignInExpired, UserMessage::SignInFormExpired, UserMessage::SignInFailed, UserMessage::SignInContact, UserMessage::SignInNotSetUp, UserMessage::SignInOtherAccount, UserMessage::SignInOtherAccountExplain, UserMessage::LabelEmailEntered, UserMessage::LabelSignedInAs, UserMessage::SignInOtherAccountHint, UserMessage::SignInOtherAccountContinue, UserMessage::SignInOtherAccountSwitch, UserMessage::TuurioUnreachable, UserMessage::SignInNotPossible, UserMessage::NoNewAccountsHere, UserMessage::UserLimitReached, UserMessage::SignInPaused, UserMessage::SignInUnavailable, UserMessage::ButtonTenant, UserMessage::ButtonNeutral, UserMessage::SignOutQuestion, UserMessage::SignOutHeading, UserMessage::SignOutConsequence, UserMessage::SignOutConfirmationNote, UserMessage::SignOutYes, UserMessage::SignOutNo, UserMessage::SignOutConfirmed, UserMessage::SignOutStayedSignedIn, UserMessage::SignedOutOfWebsite, UserMessage::SignOutNotConfirmed, UserMessage::SignOutReturnNotConfirmed, UserMessage::SignOutExpired, UserMessage::ServiceNeutral, UserMessage::ServiceSignInPage, UserMessage::ProfileBoxConnected, UserMessage::ProfileBoxEmailNote, UserMessage::ProfileBoxAccountPage, UserMessage::ProfileBoxDeletion => TextAudience::Visitors,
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
            UserMessage::ServiceSignInPage => [MessagePlaceholder::SignInPageName],
            UserMessage::SignInOtherAccountHint => [MessagePlaceholder::ServiceName],
            UserMessage::LabelSignedInAs => [MessagePlaceholder::ServiceName],
            UserMessage::SignInOtherAccountContinue => [MessagePlaceholder::Link],
            UserMessage::SignInContact => [MessagePlaceholder::Link],
            UserMessage::SignInOtherAccountExplain => [MessagePlaceholder::ServiceName],
            UserMessage::ButtonTenant, UserMessage::SignOutQuestion, UserMessage::SignOutConsequence, UserMessage::SignOutConfirmationNote, UserMessage::SignOutYes, UserMessage::SignOutConfirmed, UserMessage::SignOutStayedSignedIn, UserMessage::SignInNotPossible, UserMessage::SignOutNo, UserMessage::SignOutNotConfirmed, UserMessage::SignOutExpired, UserMessage::SignInFormExpired, UserMessage::SignInNotSetUp, UserMessage::ProfileBoxConnected, UserMessage::ProfileBoxEmailNote, UserMessage::ProfileBoxAccountPage, UserMessage::ProfileBoxDeletion => [MessagePlaceholder::ServiceName],
            UserMessage::SignOutReturnNotConfirmed => [MessagePlaceholder::ServiceName, MessagePlaceholder::TenantDomain],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            UserMessage::HardeningSignIn, UserMessage::HardeningRecovery, UserMessage::HardeningEmergencyAccess => [MessagePlaceholder::ProviderName],
            default => [],
        };
    }
}

<?php

/**
 * The core's texts, translated through WordPress.
 *
 * Use cases UC-01, UC-08, UC-12 and UC-13. Requirements ANF-WP-416 (every text through the
 * translation functions of WordPress with the plugin's text domain), ANF-KERN-613 (English is the
 * source language; every placeholder has a note for translators) and ANF-KERN-610.
 *
 * Written by `tools/scripts/generate-texts.php` from the core's `UserMessage`; a test fails when it
 * differs from what the script writes. Do not edit it by hand.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds one translation call per text of the core, with the English text written out.
 *
 * The tools of WordPress, translate.wordpress.org among them, read the texts to translate from the
 * source code; a text passed in a variable would never reach the translators.
 */
final class Texts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the core in the language WordPress uses for the current output.
     *
     * @param UserMessage $message The text.
     *
     * @return string The translated text, with its numbered placeholders.
     */
    public static function text(UserMessage $message): string
    {
        return match ($message) {
            UserMessage::SignInCancelled => __('The sign-in was not completed. You can try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInExpired => __('This sign-in is no longer valid. Please sign in again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInFormExpired => __('This sign-in form has expired. Please click the button to sign in with %1$s once more.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInFailed => __('The sign-in could not be confirmed. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SignInContact => __('If you need help, please contact: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SignInNotSetUp => __('Signing in with %1$s is not fully set up on this website yet. Please tell the operator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOtherAccount => __('Which account do you want to use?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInOtherAccountExplain => __('You are signed in to %1$s with a different e-mail address from the one you entered.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelEmailEntered => __('E-mail address you entered', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::LabelSignedInAs => __('Signed in to %1$s as', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInOtherAccountHint => __('If this is not your account, sign in with a different account. %1$s will ask you to sign in again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SignInOtherAccountContinue => __('Continue with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOtherAccountSwitch => __('Sign in with a different account', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TuurioUnreachable => __('The sign-in service cannot be reached at the moment. Please try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInNotPossible => __('You cannot sign in to this website with this account at %1$s. Please contact the operator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UserLimitReached => __('Signing in is not possible at the moment. The operator has been informed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInPaused => __('Too many attempts. Please wait a few minutes and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInUnavailable => __('Signing in is not set up on this website yet. Please try again later or contact the operator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ButtonTuurio => __('Sign in with Tuurio', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ButtonTenant => __('Sign in with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ButtonNeutral => __('Sign in', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutQuestion => __('Sign out of %1$s too?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutHeading => __('Signed out of this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConsequence => __('If you stay signed in to %1$s, you or the next person on this device can sign in here and on other websites without entering anything. Signing out ends your %1$s session for other websites too.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConfirmationNote => __('This website can confirm your sign-out at %1$s only after you return. If you do not come back here, open your account page at %1$s and sign out there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutYes => __('Sign out of %1$s too', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutNo => __('Stay signed in to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConfirmed => __('You are also signed out of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutStayedSignedIn => __('You are signed out of this website. You are still signed in to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignedOutOfWebsite => __('You are signed out.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutNotConfirmed => __('You are signed out of this website. Your sign-out at %1$s could not be confirmed. To be sure, open your account page at %1$s and sign out there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service". 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::SignOutReturnNotConfirmed => __('You are signed out of this website. Your sign-out at %1$s is not confirmed. To be sure, open %2$s and sign out there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutExpired => __('You are signed out of this website. The question about signing out of %1$s has expired. To sign out there as well, open your account page at %1$s and sign out there.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ServiceNeutral => __('the sign-in service', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxConnected => __('Your account on this website is connected with your account at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxEmailNote => __('Your e-mail address is managed at %1$s. Change it there; this website takes over the new address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxAccountPage => __('Open your account page at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxDeletion => __('You delete your account on this website here, and your account at %1$s at %1$s. If you delete only your account at %1$s, you can no longer get into your account on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningSignIn => __('Strengthen your sign-in at %1$s: add a passkey. In addition, switch on the passkey requirement or "passkey only" for your tenant, or the multi-factor requirement for your role.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningRecovery => __('Set up recovery at %1$s, so that you can get back into your account if you lose access: a recovery code and a second e-mail address. If your tenant does not use "passkey only", "forgot password" at %1$s also helps.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningEmergencyAccess => __('Read in the handbook how the emergency access works, in case you can no longer sign in with %1$s. It needs access to the server of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningSecondAdmin => __('Set up a second administrator, so that the website does not depend on a single account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningLimits => __('This website cannot check how you sign in to %1$s, for example whether with a passkey, nor whether you have set up recovery there; it does not receive this information from %1$s. That is why it treats every sign-in like the least secure one possible.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkStartButton => __('Connect my account with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkConfirmQuestion => __('Connect your account on this website with this account at %1$s?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkWarning => __('After connecting, the password of this website no longer works for this account. If you can no longer sign in with %1$s, only the emergency access helps; it needs access to the server of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkConfirmButton => __('Connect', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkCancelButton => __('Cancel', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkCompleted => __('Your account on this website is now connected with your account at %1$s. From now on, you sign in to this website with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkCancelled => __('Your account on this website was not connected. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkExpired => __('The confirmation is no longer valid. Please start connecting again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkReplaced => __('This sign-in belongs to an attempt you have started again since. Nothing was connected. Continue with the newer attempt or start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkNotAssigned => __('The sign-in at %1$s could not be matched to your attempt to connect. Nothing was connected. Please start connecting again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkConfirmationExpired => __('The confirmation took longer than five minutes after the sign-in at %1$s. Nothing was connected. Please start connecting again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkFailed => __('Connecting was not possible: the sign-in could not be confirmed. Please sign in with an account at the tenant shown here.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkStateChanged => __('Your account on this website or its rights changed in the meantime. Nothing was connected. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkTuurioAccountTaken => __('This account at %1$s is already connected with another account on this website. An administrator can first remove that connection.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkNotAvailable => __('Another administrator account on this website is already connected with %1$s. That administrator can connect further administrators.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkNotAllowed => __('Only administrators of this website can connect their own account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkAlreadyLinked => __('Your account on this website is already connected with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::OwnLinkNoticeSubject => __('Your account on %1$s was connected with an account at %2$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::OwnLinkNoticeBody => __('Your account on %1$s was connected with an account at %2$s. From now on, you sign in to %1$s with your account at %2$s; the password of the website no longer works for this account. If you did not connect these accounts yourself, contact the operator of the website at once and ask them to remove the connection.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SecondAdminChosenSubject => __('You were chosen as the second administrator of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith). 3: The name of the provider of the sign-in service, Tuurio. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 5: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SecondAdminChosenBody => __("%2\$s chose you as the second administrator of %1\$s. If %2\$s is unavailable, you keep the website reachable: you decide about waiting sign-ins and approvals, and you get the same warnings by e-mail.\n\nOne step is left: accept the role on the page of your account. Sign in on the sign-in page of the website with your account at %3\$s:\n%4\$s\nThen open the page of your account:\n%5\$s\n\nThis e-mail contains no link that changes anything by itself. If you do not want the role, give it back on the page of your account.", 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SecondAdminDoneSubject => __('The second administrator of %1$s is set up', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::SecondAdminDoneBody => __('%2$s is now the second administrator of %1$s: the account is connected and %2$s accepted the role. From now on, %2$s gets the same warnings as you.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SecondAdminEndedSubject => __('You are no longer the second administrator of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::SecondAdminEndedBody => __('%2$s ended your role as the second administrator of %1$s. Your account and its rights on the website stay as they are; you are just no longer named as the second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SecondAdminReturnedSubject => __('The second administrator of %1$s gave back the role', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::SecondAdminReturnedBody => __('%2$s gave back the role of second administrator of %1$s. The account and its rights on the website stay as they are. Choose another person on the page of the second administrator in the settings, so that the website does not depend on a single account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisSetupIncomplete => __('Setup not completed: connect your administrator account on this website with your account at %1$s. Until then, nobody else can sign in to this website with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisNoAdminConnected => __('No administrator account on this website is connected with %1$s. Please connect an administrator account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisHardeningOpen => __('An administrator account is connected with %1$s. Some points under "Protect your access" are still open.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAdminConnected => __('An administrator account is connected with %1$s, and all points under "Protect your access" are confirmed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptLog => __('Log entries about this person stay until their period ends: they are deleted after 90 days, the e-mail addresses in them after 30 days. They show what happened to the account and are needed to follow up security incidents.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupTitle => __('%1$s – Setup', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupMenu => __('Setup', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number, written as is usual in the language. 2: A number, written as is usual in the language.
            UserMessage::SetupProgress => __('Step %1$s of %2$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepConsent => __('Consent', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepWay => __('Way', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepConnection => __('Connection', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepCheck => __('Check', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepOwnAccount => __('Own account', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepLimits => __('Hints', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RisksHeading => __('Hints: where the plugin needs you', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RisksConfirm => __('I have read this', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswords => __('Website passwords and "forgot password" work again for accounts that are not locked. If an account still uses an old e-mail address, the person who now owns that address could gain access.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswordsRemedy => __('Read the warning before switching off. Afterwards, check the e-mail addresses of the accounts and remove accounts that are no longer needed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswordsTitle => __('Switching off the plugin', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskCodeRemovedPastThePlugin => __('Removing the plugin\'s files or data outside its removal process can leave sessions begun through %1$s active and make "forgot password" of this website available again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskCodeRemovedPastThePluginRemedy => __('Follow the steps for this case in the handbook: replace the security keys of the website or end its sessions.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskCodeRemovedPastThePluginTitle => __('Removing files or data directly', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoScheduler => __('Without visits to the website or a scheduled task on the server, the regular checks do not run. Problems may only be noticed at the next visit.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoSchedulerRemedy => __('Ask your hosting provider to set up a regular task on the server, also called cron.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoSchedulerTitle => __('Checks need regular activity', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskOtherSignInPaths => __('Another extension may let people sign in without %1$s if this plugin cannot block that way of signing in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOtherSignInPathsRemedy => __('Review the sign-in extensions the diagnosis lists. Switch an extension off, or keep it after deciding to accept this limit.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOtherSignInPathsTitle => __('Other ways of signing in', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddress => __('When a new account is created at once, this reveals that its e-mail address was not registered on this website before.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddressRemedy => __('Switch off the automatic creation of accounts if your website needs to keep this information private.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddressTitle => __('New accounts reveal addresses', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOpenTabAfterSignOut => __('A browser tab that was open before signing out keeps showing its content until it is reloaded; nothing can be done in it any more.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOpenTabAfterSignOutTitle => __('Open tabs after signing out', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChange => __('Changing to another tenant means that every account on this website has to be connected again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChangeRemedy => __('Plan the change and inform the people who sign in to this website beforehand.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChangeTitle => __('Changing the tenant', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskTenantAdministrator => __('An administrator of your tenant at %1$s can gain access to a connected account through its e-mail address and password recovery, unless the account is protected by several factors or "passkey only".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskTenantAdministratorRemedy => __('Protect administrator accounts at %1$s with several factors or "passkey only".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantAdministratorTitle => __('Administrators of the tenant', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::RiskMailSubject => __('Something you should know about the sign-in on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::RiskMailBody => __('The sign-in plugin on %1$s noticed a case that limits how well it can protect the sign-in. Open the plugin\'s diagnosis to read what it means and what you can do.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::ExtensionMailSubject => __('An extension that can affect the sign-in is now active on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: One or more complete sentences about other extensions, each naming the extension, what it does to the sign-in and what to do; inserted as given, so put a space before and after it. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::ExtensionMailBody => __('On %1$s the following is now active and can affect the sign-in: %2$s Please check now whether this is intended. No other extension was switched off. The list of the other extensions shows every finding: %3$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SignInBlockMailSubject => __('The sign-in through the sign-in service is locked on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: One or more complete sentences about other extensions, each naming the extension, what it does to the sign-in and what to do; inserted as given, so put a space before and after it. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SignInBlockMailBody => __('On %1$s nobody can sign in through the sign-in service at the moment, and no account can be connected: %2$s People who are signed in stay signed in, and the emergency access still works. The page of the other extensions shows the details: %3$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::ExtensionVersionMailSubject => __('An extension on %1$s has a version that is not approved for the sign-in', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: One or more complete sentences about other extensions, each naming the extension, what it does to the sign-in and what to do; inserted as given, so put a space before and after it. 3: A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::ExtensionVersionMailBody => __('On %1$s the following has a newer version than the one tested with the sign-in service: %2$s Please decide by %3$s how to go on. Nothing was switched off: the other extensions and the sign-in through the sign-in service keep running. The page of the other extensions shows the details: %4$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::ExtensionVersionReminderSubject => __('Reminder: a decision about an extension is open on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: One or more complete sentences about other extensions, each naming the extension, what it does to the sign-in and what to do; inserted as given, so put a space before and after it. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::ExtensionVersionReminderBody => __('On %1$s a decision is still open: %2$s The time to decide has passed. Nothing was switched off. This reminder comes once a week until it is decided. The page of the other extensions shows the details: %3$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupBack => __('Back', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupContinue => __('Continue', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupLater => __('Set up later', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Where the setup can be found in the administration, for example Tuurio ID → Setup.
            UserMessage::SetupLaterNote => __('Nothing is lost. You can continue under %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupConsentHeading => __('Connect your website with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupConsentMeaning => __('With this connection, visitors sign in to your website through %1$s. %2$s processes the sign-in data on your behalf, in the EU.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextHeading => __('What happens next?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextConsent => __('You agree to the connection.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextWay => __('You choose how to connect.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupNextRegister => __('You register this website at %1$s, guided or by hand.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextCheck => __('The plugin checks the connection.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextOwnAccount => __('You connect your own account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextLimits => __('You read what you should know.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupConsentCheckbox => __('I agree that this website connects to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNoContactBeforeConsent => __('Until you agree, the plugin does not connect to anything outside this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupExpired => __('This page was open too long or was changed in the meantime. Nothing was saved. Please enter the data again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupSaveFailed => __('Your entries could not be saved. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupWayHeading => __('How do you want to connect this website?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupWayManual => __('Use a client that already exists (connect manually): you enter the tenant domain, the client ID and the client secret of a client you created at %1$s yourself. Use a client for one website only: if its secret ever becomes known, only that website is affected.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupWayGuided => __('Create a new client automatically (guided setup): you sign in to %1$s or register there. Your tenant follows from that sign-in, and %1$s creates the client of this website in it (a client is %1$s\'s name for the entry of a website).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedAddressesHeading => __('These addresses of this website will be registered at %1$s. Please check them.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedApproveAddresses => __('Addresses are correct, continue at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedWaitingApproval => __('Approve the connection on the %1$s page, then return here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedOpenApproval => __('Open approval at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedWaitingConfirmation => __('An administrator who can manage clients at %1$s must approve this website before setup can continue. Open the approval page below. This approval allows %1$s to register this website and its sign-in and sign-out addresses.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedOpenConfirmation => __('Open approval at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCheckNow => __('Check approval now', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedManualCheck => __('After approving at %1$s, return here and choose "Check approval now".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedStillWaiting => __('Approval has not been received yet. Complete the approval at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedTryAgain => __('%1$s could not be reached. Nothing is lost. Try checking again in a moment.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedWait => __('Please wait a few seconds before checking again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCancel => __('Cancel guided setup', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCancelled => __('The guided setup was cancelled. Nothing was taken over. You can start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedExpired => __('The time for the confirmation has run out. Nothing was taken over. Start the guided setup again with one click. If you could not get as far as the approval, check in the administration of your tenant whether its contract is active, or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedFailed => __('The guided setup could not be completed. Nothing was taken over. Please start again or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedNoContract => __('%1$s refused the setup: your tenant has no active contract, or the limit of your plan for websites is reached. Check your plan in the administration of your tenant at %1$s. Nothing was taken over.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedNoPermission => __('%1$s refused the setup: your %1$s account lacks the right to add websites, or your plan does not include the guided setup. Ask an administrator of your tenant or connect manually. Nothing was taken over.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedApprovalHint => __('Can you not get as far as the approval at %1$s, for example because its sign-in page keeps coming back? Check in the administration of your tenant whether its contract is active, or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedConnected => __('%1$s created the entry of this website, and the website is now connected.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedConnectedReplaced => __('%1$s created a new entry of this website, and the website is now connected with it. The previous entry still exists at %1$s: delete it under "Clients" in the administration of %1$s, so that it no longer sends sign-out messages to this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedUnsupported => __('The guided setup is not available for this website at the moment. Please connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedTooManyAddresses => __('This installation has more website addresses than the guided setup can register at %1$s. Please connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedSharedHost => __('Several sites of this installation share one domain with different paths. The guided setup registers only one address per domain at %1$s. Please connect manually and enter all addresses shown there at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedAddressesChanged => __('The addresses of this website changed in the meantime. Please check them and confirm them again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupHintPlanLimits => __('Your plan at %1$s limits how many websites and active users your tenant may have. When a limit is reached, no further website can be added and new people cannot sign in until you change the plan.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupHintAvailability => __('%1$s promises a fixed availability only in the plans Business and Enterprise.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupHintPlanName => __('Your plan', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PhpVersionTooOld => __('The plugin needs PHP 8.2 or newer. Please ask your host to update PHP; until then the plugin cannot be switched on or updated.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateFailed => __('The update could not take over the stored data. Nothing was changed. Please go back to the previous version of the plugin; the emergency access still works.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SwitchOffWhatApplies => __('After switching off, the sign-in with %1$s ends. Whoever can sign in to this website only with %1$s no longer gets in, and the website\'s own password sign-in applies to every account again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffLockOffer => __('The address of a connected account may be outdated and now belong to someone else, who could then open the account with "forgot password" — for example the address of a former employee that was given to a new colleague. Therefore the connected accounts below are locked with the website\'s own lock; you can leave out single accounts. An administrator lifts a lock after checking the address.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffNoLockNotice => __('This website has no account lock that keeps working without the plugin. After switching off, connected accounts can be opened with "forgot password" at their last address, even if that address now belongs to someone else.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffOwnAccessMissing => __('Your account has no e-mail address on this website. After switching off you may not get back in with "forgot password". Set a password or an e-mail address for your account first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffListChanged => __('The list of accounts changed in the meantime. Nothing was changed. Please check the list again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffLockFailed => __('Not every account could be locked. The plugin was not switched off. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: The address of this website, for example https://www.example.org.
            UserMessage::SwitchedOffSubject => __('The sign-in with %1$s on %2$s has ended', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: The address of this website, for example https://www.example.org. 3: A list of accounts of this website, each as area/identifier with the name in brackets, separated by commas, for example customers/42 (Jane Doe).
            UserMessage::SwitchedOffBody => __('The sign-in with %1$s on %2$s has ended because the plugin was switched off or removed. Every sign-in that began through %1$s has ended. Connected accounts: %3$s. From now on, the website\'s own sign-in applies to every account. Check the locked accounts and lift a lock only after checking the address; to use %1$s again, switch the plugin on again. This website stays registered at %1$s. If you no longer want to use %1$s on it, you can delete its entry in the administration of your tenant.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: The address of this website, for example https://www.example.org. 3: A list of accounts of this website, each as area/identifier with the name in brackets, separated by commas, for example customers/42 (Jane Doe). 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SwitchedOffBodyLink => __('The sign-in with %1$s on %2$s has ended because the plugin was switched off or removed. Every sign-in that began through %1$s has ended. Connected accounts: %3$s. From now on, the website\'s own sign-in applies to every account. Check the locked accounts and lift a lock only after checking the address; to use %1$s again, switch the plugin on again. This website stays registered at %1$s. If you no longer want to use %1$s on it, you can delete its entry in the administration of your tenant at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RemovedStillAtTuurio => __('The plugin and all its data were removed. This website is still registered at %1$s; you can delete its entry in the administration of your tenant.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RemovalFailed => __('The plugin\'s data could not be removed completely. Please try again; the handbook describes how to delete the data by hand.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LockedAtSwitchOff => __('Accounts locked when the plugin was switched off', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlockAfterCheck => __('Lift the lock after checking the address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccountUnlocked => __('The lock of the account was lifted.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingAutoLink => __('Connect accounts without backend access automatically', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingAutoLinkEffect => __('A person whose account here has no backend access and the same confirmed e-mail address as at %1$s is connected at the first sign-in without asking an administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingAutoCreate => __('Create new accounts automatically', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingAutoCreateEffect => __('A person who signs in with %1$s and has no account here gets a new account with the default role.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingDefaultRole => __('Role of new accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingDefaultRoleEffect => __('New accounts get this role. Only roles without backend access can be chosen.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsEntriesHeading => __('Settings per entry point', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAutoCreate => __('New accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAutoCreateEffect => __('Decides whether a person who signs in here for the first time gets an account at once or waits for an administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRole => __('Role of new accounts from here', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRoleEffect => __('Accounts created from here get this role. Only roles without backend access can be chosen.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRoleByExtension => __('The plugin of this form creates the account and sets its role itself.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryNoProtection => __('Entry points are no protection: a person who wants to avoid the waiting room can sign in at an entry point that admits at once. To review every new person, set every entry point to “Waiting room”.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryFollowArea => __('Like the rest of this website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetAdmit => __('Default of this entry point: admit at once', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetWait => __('Default of this entry point: waiting room', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetRole => __('Default of this entry point', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAdmit => __('Admit at once', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryWait => __('Waiting room', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyes => __('Four-eyes approval', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingValueOn => __('on', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingValueOff => __('off', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyesEffect => __('Critical changes, such as weakening these settings or removing the plugin, need the approval of a second connected administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyesSuggested => __('A second administrator is connected now. We suggest switching on the four-eyes approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingPasswordLogin => __('Own password sign-in for accounts without a connection', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingPasswordLoginEffect => __('Accounts that are not connected with %1$s can still sign in with the password of this website. Connected accounts always sign in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMaxWithoutBackend => __('Longest sign-in of accounts without backend access (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingIdleWithoutBackend => __('Sign-out after inactivity, accounts without backend access (seconds, empty for none)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMaxWithBackend => __('Longest sign-in of accounts with backend access (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingIdleWithBackend => __('Sign-out after inactivity, accounts with backend access (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingSessionEffect => __('A sign-in on this website ends at the latest after this time. The values can be shortened, not extended beyond the defaults.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingTrustedProxies => __('Upstream servers (IP addresses)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingTrustedProxiesEffect => __('Only if a request comes from one of these servers does the plugin believe the visitor\'s address it passes on. Leave it empty unless your host runs a proxy in front of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingWaitingRoomLimit => __('New waiting-room entries per hour at most', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingWaitingRoomLimitEffect => __('Beyond this number, further people who wait for an administrator are turned away for the hour, so the waiting room cannot be flooded.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingContact => __('Contact for people who get stuck', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingContactEffect => __('Shown to people who cannot sign in or connect their account, for example an e-mail address or a page.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsSaved => __('The settings were saved.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsInvalid => __('Some entries are not valid. Nothing was saved. Please check the marked fields.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsImportInvalid => __('This file is not a settings file of this plugin, or it holds entries that are not settings. Nothing was taken over.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualHeading => __('Connect manually', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupManualOpenClients => __('In the administration of your tenant at %1$s, open "OAuth2 client applications" and choose "Create new client".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualEnterAddresses => __('Enter every address below there exactly as shown.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualCopyAccessData => __('Copy the client ID and the client secret of the new client into the fields below.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLoginReturn => __('Login return address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLogoutReturn => __('Logout return address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLogoutNotification => __('Logout notification address', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AddressesExplanation => __('%1$s sends visitors back to a return address after they sign in or out, and sends sign-out messages to the logout notification address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::AddressesAtService => __('Addresses at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CopyButton => __('Copy', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CopyDone => __('Copied', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::LogoutAddressNotPublic => __('%1$s cannot reach the logout notification address. If someone signs out at %1$s, this website is not told, and their sign-in here only ends when its time runs out. Ask your host to make the address reachable from the internet, or shorten the session length in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldTenantDomain => __('Tenant domain', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldTenantDomainHelp => __('The address at which you sign in to %1$s, for example yourname.id.tuurio.com or login.example.com. You find it in the address bar of your browser while you are signed in there. It is not the name of the client.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldTenantDomainExample => __('yourname.id.tuurio.com', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldClientId => __('Client ID (as at %1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldClientSecret => __('Client secret', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldClientSecretHelp => __('At %1$s under "Show client secret". After saving here, it is never shown again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SaveAndCheck => __('Save and check', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldRequired => __('Please fill in this field.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldInvalid => __('This entry contains characters that are not allowed. Please copy it again from %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckHeading => __('Checking the connection', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckReachable => __('%1$s reachable at this address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTenant => __('Address belongs to this tenant', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckSigningKey => __('Signing key available (the website uses it to check sign-ins from %1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckMainDomain => __('This is the general %1$s address. Please enter the address of your tenant.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckIssuerMismatch => __('This address does not belong to your tenant. Enter exactly the address at which you sign in to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckNoKey => __('%1$s offers no suitable signing key at this address, so the website cannot check sign-ins. Please try again later; if the error remains, contact the support of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckOtherTenant => __('These access data belong to a different tenant. To switch tenants, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupTenantFixed => __('This website is already connected, so its tenant domain can no longer be changed here and the guided setup is no longer offered. You can enter a new client ID and a new client secret of the same tenant by hand: every account link and every setting stays. To move to another address of the same tenant, for example your own domain, change the address of the tenant in the settings. Another tenant has other accounts: for it, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTenantFormat => __('This is not a tenant domain. Enter it without "https://", for example yourname.id.tuurio.com. Letters, digits, dots and hyphens are allowed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckNoTenant => __('No tenant of %1$s answers at this address. Check the tenant domain; if it is correct, try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckAgain => __('Check again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckRegistrationHint => __('By default, people cannot create an account in your tenant at %1$s themselves.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusOk => __('OK', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusNotice => __('Notice', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusError => __('Error', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusNotChecked => __('Not checked', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SettingsTitle => __('%1$s – Settings', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsMenu => __('Settings', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTabConnection => __('Connection', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTabMyAccount => __('Your access', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::SettingsConnectedTenant => __('This website is connected with the tenant %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsTenantDomainNote => __('The address at which you sign in to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelClientId => __('Client ID', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsClientIdNote => __('The identifier of this website at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsClientSecretNote => __('The secret access value of this website. It is never shown again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SecretSaved => __('saved', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EnterNewAccessData => __('Enter new access data', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OpenTenantAdmin => __('Open the administration of your tenant at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnAccountIntro => __('First connect your administrator account on this website with your account at %1$s. Until then, nobody else can sign in to this website with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccountOnThisWebsite => __('Account on this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::AccountAtService => __('Account at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelName => __('Name', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelDisplayName => __('Display name', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelWebsite => __('Website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelWebsiteAddress => __('Website address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelEmail => __('E-mail address', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::LabelEmailAtService => __('E-mail address at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelTenant => __('Tenant', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkOtherAccount => __('Sign in with a different account at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningHeading => __('Protect your access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningMarkDone => __('Mark as done', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningMarkOpen => __('Mark as open', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOr => __('or', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInContinue => __('Continue', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInEmailHint => __('Enter your e-mail address to continue to the next sign-in step.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInDirectHint => __('Already use %1$s? You can skip the e-mail step here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInLostAccess => __('Need help signing in? Recover access with %1$s or contact the operator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutButton => __('Sign out', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutFallbackButton => __('Sign out of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutHome => __('Back to the home page', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::NoticeSetupUnfinished => __('The setup of %1$s is not finished yet.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::NoticeContinueSetup => __('Continue the setup', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::DiagnosisTitle => __('%1$s – Diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleDiscovery => __('Connection to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleKeySet => __('Signing keys of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleCertificate => __('Certificate of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleLogoutAddress => __('Logout notices from %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleAdminConnected => __('Connected administrator', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleRefusals => __('Refused sign-ins', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitlePending => __('Waiting room and connections', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleVersions => __('Version of the plugin', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleTestSignIn => __('Test sign-in', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleRegisteredAddresses => __('Addresses registered at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleCredentials => __('Access data at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleTestMail => __('Test e-mail', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleReturnAddress => __('Return address of this website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleClock => __('Time of the server', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleIncidents => __('Disruptions', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleProfile => __('Names of new accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSiteName => __('Name of the website in e-mails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSiteNameEffect => __('Shown at the top of every e-mail of the plugin. Empty: the name of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailLogo => __('Logo in e-mails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailLogoEffect => __('An image of this website, PNG or JPEG up to 100 KB, sent within the e-mail, never loaded from elsewhere. Empty: no logo.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailColor => __('Accent colour of e-mails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailColorEffect => __('Colour of the line on top and of the button. A colour with too little contrast for white text is replaced by the neutral one. Empty: neutral.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailFooter => __('Footer of e-mails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailFooterEffect => __('Plain text up to 300 characters at the end of every e-mail. Empty: "This message comes from" with the name and address of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::MailButton => __('Open the link', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::MailCopyLink => __('If the button does not work, copy this address into your browser:', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of this website, for example My shop. 2: The address of this website, for example https://www.example.org.
            UserMessage::MailFooterDefault => __('This message comes from %1$s (%2$s).', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleLogoutAudience => __('Sign-out messages for other connections', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisLogoutOtherClient => __('A sign-out message was meant for another website connection; check the connections of this website at the sign-in service.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisLogoutOtherClientNone => __('The log holds no sign-out message for another website connection. This does not show that sign-out messages arrive.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleFailed => __('Check that could not run', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisMenu => __('Diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::BackendLockedOut => __('Locked out as an administrator? This is how you get back in.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::EmergencyAccessTitle => __('%1$s – Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessIntro => __('Enter the emergency access code from the configuration of this website and the user name or e-mail address of an account with access to the administration. The code works once.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessCodeLabel => __('Emergency access code', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessAccountLabel => __('User name or e-mail address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessButton => __('Sign in with the emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessRefused => __('The emergency access code or the account was not accepted. Every attempt is reported to the administrators of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessClosed => __('The emergency access is not open. Someone with access to the server must set a new code in the configuration of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessFailed => __('The emergency access could not sign you in. The code is used up; someone with access to the server must set a new code.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::EmergencyAccessSignedIn => __('You are signed in through the emergency access for at most 60 minutes. Connect your account with %1$s again now, check "Protect your access" and remove the code from the configuration of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessWarning => __('An emergency access code is set in the configuration of this website. Remove it as soon as you no longer need it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessUnacceptable => __('The emergency access code in the configuration of this website is too short or not random enough, so the emergency access stays closed. Create a code with the command from the handbook.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmergencyAccessUsedSubject => __('The emergency access of %1$s was used', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::EmergencyAccessUsedBody => __('Someone signed in to %1$s through the emergency access as the account %2$s. This needs the code from the configuration of the website on the server. If nobody of you planned this, remove the code from the configuration at once and check the administrator accounts.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmergencyAccessFailedSubject => __('Failed attempt at the emergency access of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: A number, written as is usual in the language.
            UserMessage::EmergencyAccessFailedBody => __('Someone tried to sign in to %1$s through the emergency access and entered a wrong code or an account that was not accepted. After %2$s failed attempts the emergency access closes until the code in the configuration is changed. If nobody of you set a code, remove it from the configuration.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationSignInAgain => __('Please confirm briefly that it is you: sign in again at %1$s. Afterwards the change continues.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationDone => __('Done. The change has been made.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationNotAllowed => __('Your account may not make this change. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationNeedsLink => __('First connect your account on this website with %1$s. Until then you cannot make this change. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationExpired => __('The confirmation of your sign-in is no longer valid. Nothing was changed. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationOtherPerson => __('You signed in at %1$s with another account than the one connected with your account on this website. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationCancelled => __('The sign-in was not completed. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationStateChanged => __('Something changed in the meantime. Nothing was changed. Please check and start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationFailed => __('The change could not be completed. Please check the current state and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWaiting => __('Waiting for the approval of a second administrator. Nothing has been changed yet. The request expires after 48 hours.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRequestOpen => __('There is already an open request for this. Wait for its decision or withdraw it. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FourEyesOnlyOneAdmin => __('Four-eyes approval not possible: only one administrator is connected with %1$s. Critical changes are confirmed with a link sent to your e-mail address instead.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesConfirmationSent => __('We sent a confirmation link to the e-mail address of your account. The change is made only after you confirm it; the link is valid for 60 minutes.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::FourEyesRequestSubject => __('A change on %1$s is waiting for your approval', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesRequestBody => __('An administrator of %1$s asked for a change that needs the approval of a second administrator: %2$s. Open the approvals of the plugin in the administration of the website to see exactly what is to happen, and approve or reject it. The request expires after 48 hours.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::FourEyesResultSubject => __('Outcome of a requested change on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesDoneBody => __('The requested change on %1$s was approved and has been made exactly as requested: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesNotDoneBody => __('The requested change on %1$s was approved, but it could not be completed as requested: something changed in the meantime or a step of it failed. Please check the current state. The change was: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesRejectedBody => __('The requested change on %1$s was rejected. Nothing was changed. The change was: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesLapsedBody => __('Your requested change on %1$s is no longer valid: it expired, was withdrawn, or an administrator lost access to the administration or the connection. Nothing was changed. The change was: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRejected => __('The request was rejected. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWithdrawn => __('The request was withdrawn. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesExpired => __('This request is no longer valid. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FourEyesNotAllowed => __('You cannot decide on this request. It needs another administrator with another account at %1$s. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::FourEyesConfirmSubject => __('Confirm a change on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 3: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesConfirmBody => __('You asked for a change on %1$s: %3$s. Open this link to see it and to confirm it: %2$s The link is valid for 60 minutes and works once. If you did not ask for it, ignore this e-mail; nothing is changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesConfirmQuestion => __('Do you confirm this change?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FourEyesConfirmSignInFirst => __('This link was opened in another browser than the one in which the change was asked for. Sign in again with the same account at %1$s first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesLinkInvalid => __('This link is no longer valid. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesApproveButton => __('Approve', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRejectButton => __('Reject', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWithdrawButton => __('Withdraw', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesConfirmButton => __('Confirm', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsOwnAccountNotLinked => __('You can switch off the password sign-in of this website only after your own account is connected with %1$s; otherwise you would lock yourself out. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The changed settings, each with its label and its new value, for example "Four-eyes approval: off".
            UserMessage::SettingsWeakenSummary => __('Change settings so that the protection becomes weaker: %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::SettingsWeakenedSubject => __('The protection settings of %1$s were made weaker', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The changed settings, each with its label and its new value, for example "Four-eyes approval: off".
            UserMessage::SettingsWeakenedBody => __('An administrator changed settings of %1$s so that the protection is weaker: %2$s. If nobody of you planned this, check the settings at once.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::EmergencyRelinkButton => __('Connect my account with %1$s again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyRelinkSummary => __('Connect this account anew after the emergency access; an earlier connection of it is removed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmergencyRelinkedSubject => __('An administrator account of %1$s was connected anew after the emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::EmergencyRelinkedBody => __('After a sign-in through the emergency access, the account %2$s on %1$s was connected with an account at the sign-in service anew; an earlier connection of this account was removed. If nobody of you planned this, remove the code from the configuration and check the administrator accounts at once.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccessUnderReview => __('Your access is being checked. You will receive an e-mail with the next step. Check your inbox and spam folder. If you need help, contact the operator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAutoLinkOff => __('Linking accounts automatically is switched off; an administrator decides about every sign-in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAlreadyLinked => __('The website account with this address already belongs to another sign-in account. Probably another person uses this address now. A confirmation link to this address proves nothing here.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonBackendAccess => __('The website account with this address has access to the administration; it is never linked automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAddressUnverified => __('The website account with this address was unlinked, and no administrator has confirmed its stored address yet.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonSeveralAccounts => __('Several website accounts have this address; a link could not tell them apart.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNoAddress => __('The website account has no stored address, or the confirmation e-mail could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAutoCreateOff => __('No website account has this address, and new accounts are created only after approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNoDefaultRole => __('No website account has this address, and no default role for new accounts is set.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonDefaultRoleBackend => __('The default role for new accounts gives access to the administration; no account was created.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonPoolAlwaysBackend => __('Every account of this kind has access to the administration; it can only be linked with an existing account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNotMember => __('The account is not a member of this part of the website, and this part admits no one automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonFormRegistration => __('The account was created by the registration form of another plugin after a sign-in here and is not connected yet. Connect it to this person or reject the entry.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingWarningOtherPerson => __('Caution: probably another person uses this address now. Do not link this entry with the account that is already linked; remove that link first only if you have checked on another way that it is the same person.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::WaitingLimitSubject => __('Many sign-ins are waiting on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::WaitingLimitBody => __('The limit of new entries in the waiting room of %1$s per hour is reached. Further sign-ins get no entry until the next hour. Check the waiting room and the registration settings at the sign-in service.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::WaitingBackendSubject => __('A sign-in for an administration account is waiting on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::WaitingBackendBody => __('Someone signed in to %1$s with an address that belongs to an account with access to the administration. The sign-in waits in the waiting room. Ask the person on a known way whether it is them before you link it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::DefaultRoleBackendSubject => __('No account was created on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::DefaultRoleBackendBody => __('A new account on %1$s was not created, because the default role for new accounts gives access to the administration. Choose a default role without that access in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::AccountDisabledSubject => __('An account on %1$s was made unusable', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::AccountDisabledBody => __('A new account on %1$s could not be linked and could not be removed again. It has no rights, no link and no password sign-in. Check it in the user administration and delete it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingExpired => __('This form is no longer valid. Please open the page again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingAlreadyDecided => __('This entry was already decided or is being decided right now.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingNotAllowed => __('You cannot decide this; it belongs to another part of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingRejected => __('The sign-in was rejected.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingRefusalRevoked => __('The refusal was taken back. The person can sign in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingStateChanged => __('Something changed meanwhile; nothing was linked. Please check the entry again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingLinked => __('The sign-in was linked with the account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingCreated => __('A new account was created and linked.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::LinkRequestSubject => __('Review your account connection on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The address of the confirmation link; it must stay complete and unchanged.
            UserMessage::LinkRequestBody => __("Someone requested a connection between your existing account on this website and a sign-in account.\n\nWebsite:\n%1\$s\n\nReview both accounts, then choose \"Connect accounts\" or \"Decline request\":\n%2\$s\n\nOpening the page does not connect the accounts.\n\nThe link is valid for 60 minutes and can be used once.\n\nIf you did not request this, you can ignore this e-mail. The accounts will remain separate.", 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmQuestion => __('Do you want to use the sign-in account below to access your existing account on this website?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmHeading => __('Connect your accounts', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::LinkConfirmEffect => __('After connecting, sign in to this website with %1$s. The password of this website will no longer sign you in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmOnlyIfRequested => __('Only connect these accounts if you requested this yourself.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmButton => __('Connect accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkDeclineButton => __('Decline request', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRenewedSignInNeeded => __('You opened this link in another browser. Sign in again with the same sign-in account to continue.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRenewedSignInButton => __('Sign in again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRequestInvalid => __('This link is no longer valid. Sign in again to receive a new one.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmed => __('Your account is now connected. Sign in again to continue.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmedSignedIn => __('Your accounts are connected. You are signed in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkDeclined => __('The request was declined. Nothing was connected.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkStateChanged => __('The accounts could not be connected because something changed meanwhile. Sign in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmQuestion => __('Your sign-in account reports a new e-mail address. Use it for your account on this website?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmButton => __('Use the new address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailRejectButton => __('This is not my address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmExpired => __('There is no address change to confirm, or this form is no longer valid.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmed => __('The new address is now stored for your account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailRejected => __('The previous address stays. The administrators have been informed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConflict => __('Another account on this website already has this address. An administrator has been informed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailTakenOverNewSubject => __('Your address on %1$s was updated', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailTakenOverNewBody => __('The address of your account on %1$s was taken over from your sign-in account. From now on the website writes to this address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailTakenOverOldSubject => __('This address is no longer used on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailTakenOverOldBody => __('This address is no longer used for an account on %1$s. If you did not change it, contact the operator of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailPendingOldSubject => __('An address change waits for confirmation on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailPendingOldBody => __('For your account on %1$s an address change waits for your confirmation. If that was not you, contact the operator of the website at once.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailPendingAdminsSubject => __('Address change of an administration account on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailPendingAdminsBody => __('The sign-in service reports a new address for an account with access to the administration of %1$s. The owner must confirm it; until then the previous address stays.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailRejectedAdminsSubject => __('An address change was rejected on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailRejectedAdminsBody => __('The owner of an account with access to the administration of %1$s rejected a new address reported by the sign-in service. Check the sign-in account at the sign-in service.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailConflictAdminsSubject => __('An address could not be taken over on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::EmailConflictAdminsBody => __('The sign-in service reports an address for an account on %1$s that another account already has. The previous address stays; the account is marked "address reconciliation open" until you have checked it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::RightsRaisedSubject => __('An account got access to the administration of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::RightsRaisedBody => __('The linked website account %2$s on %1$s now has access to the administration. If that was not intended, withdraw the rights in the user administration.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkConsequence => __('After the link is removed, the person is signed out. The stored address counts as unchecked until an administrator confirms it; until then the password of the website does not work for this account, and it can only be linked again through the waiting room.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkBackendWarning => __('This account has access to the administration. A lock at the sign-in service does not take away its rights on this website; withdraw them here if needed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkLastPathWarning => __('Please confirm: after this, fewer accounts can enter the administration. If you lose access, only the emergency access helps.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkRefusedLastPath => __('This link cannot be removed: afterwards no account could enter the administration. Link another administrator first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkExpired => __('This form is no longer valid. Please open the page again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkStateChanged => __('The link changed meanwhile; nothing was removed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::Unlinked => __('The link was removed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::UnlinkNoticeSubject => __('Your account on %1$s is no longer connected', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::UnlinkNoticeBody => __('The connection of your account on %1$s with your account at %2$s was removed by an administrator. To sign in again, contact the operator of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressConfirmed => __('The stored address is confirmed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LastAccessPathWarning => __('Caution: after this change no account can enter the administration any more. Only the emergency access would help.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::AccountDeletedTuurioStays => __('Your account on this website was deleted. Your sign-in account at %1$s stays; you can delete it on its account page.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::ForgotPasswordLinkedSubject => __('Signing in to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::ForgotPasswordLinkedBody => __('Your account on %1$s is connected with your account at %2$s, so the website has no password for it. If you cannot sign in, use the recovery at %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith). 2: An e-mail address, inserted exactly as given, for example jane@example.org.
            UserMessage::CriticalLinkBackendSummary => __('Link the waiting sign-in of %2$s with the website account %1$s, which has access to the administration', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::CriticalLinkBackendMailSummary => __('Link a waiting sign-in with the website account %1$s, which has access to the administration', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::CriticalUnlinkBackendSummary => __('Remove the connection of the website account %1$s, which has access to the administration', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalConfirmEmailSummary => __('Use the new e-mail address of your account', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelLastSignIn => __('Last sign-in', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressTakenOver => __('Address last taken over', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressUnverified => __('Address unchecked', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressConflict => __('Address reconciliation open', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentSubject => __('Sign-in through %2$s on %1$s is disrupted', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentReminderSubject => __('Reminder: the sign-in through %2$s on %1$s is still disrupted', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentResolvedSubject => __('Sign-in through %2$s on %1$s works again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentResolvedBody => __('The disruption of the sign-in through %2$s on %1$s has ended. Nothing more needs to be done.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentUnreachable => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s cannot be reached. Check the status page of %2$s at %3$s; if %2$s works there, write to the support of %2$s at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentCertificateInvalid => __('Nobody can sign in to %1$s through %2$s at the moment, because the connection to %2$s is not trustworthy: its certificate does not verify. Check the status page of %2$s at %3$s and write to the support of %2$s at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentServerTrustOutdated => __('Nobody can sign in to %1$s through %2$s at the moment, because the list of trusted certificate authorities on the server of this website is outdated. Please ask the host of this website to update it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentDiscoveryUnusable => __('Nobody can sign in to %1$s through %2$s at the moment, because the address of your tenant at %2$s does not answer as a tenant. Check the tenant domain in the settings; if it is correct, check the status page of %2$s at %3$s or write to the support of %2$s at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentKeySetUnusable => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s offers no usable signing key for your tenant. Check the status page of %2$s at %3$s; if the error remains, write to the support of %2$s at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that. 4: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentKeyMismatch => __('Sign-ins to %1$s through %2$s keep failing, because the signing key of %2$s does not fit. If this lasts longer than a few minutes, check the status page of %2$s at %3$s and write to the support of %2$s at %4$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentAddressesChanged => __('Nobody can sign in to %1$s through %2$s at the moment, because the address of this website changed and no longer fits the addresses registered at %2$s. Enter the new addresses in the administration of your tenant at %2$s; the plugin shows them in its settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentAddressesChangedLink => __('Nobody can sign in to %1$s through %2$s at the moment, because the address of this website changed and no longer fits the addresses registered at %2$s. Enter the new addresses in the administration of your tenant at %3$s; the plugin shows them in its settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentCredentialsRejected => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s rejects the access data of this website. Check in the administration of your tenant at %2$s whether the client of this website still exists, and enter its access data again in the settings of the plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentCredentialsRejectedLink => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s rejects the access data of this website. Check in the administration of your tenant at %3$s whether the client of this website still exists, and enter its access data again in the settings of the plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentUserLimit => __('%2$s refused a sign-in to %1$s. Possibly the user limit of your %2$s plan has been reached. Check your plan in the administration of your tenant at %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentUserLimitLink => __('%2$s refused a sign-in to %1$s. Possibly the user limit of your %2$s plan has been reached. Check your plan in the administration of your tenant at %3$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentScopeRefused => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %2$s, check that the client of this website has the permissions openid, email and profile.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::IncidentScopeRefusedLink => __('Nobody can sign in to %1$s through %2$s at the moment, because %2$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %3$s, check that the client of this website has the permissions openid, email and profile.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentClockSkew => __('Sign-ins to %1$s through %2$s may fail, because the clock of the server of this website deviates from the time of %2$s. Please ask the host of this website to set the clock of the server correctly.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentSecretUnreadable => __('Nobody can sign in to %1$s through %2$s at the moment, because the stored client secret of this website can no longer be read, for example after a move of the website. Please enter the client secret again in the settings of the plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentLogoutUnreachable => __('Logout notifications from %2$s probably cannot reach %1$s, so signing out, locking or deleting at %2$s does not end the sessions on the website at once. Ask the host of this website to make the logout notification address reachable from the internet, or shorten the session length in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::IncidentEmergencyAccessOpen => __('The emergency access of %1$s is open: a code for it is set in the configuration of the server, so signing in is possible without %2$s. Remove the code as soon as you no longer need it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisCheckFailed => __('This check could not be run. Please try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisNotConnected => __('This website is not connected with %1$s yet. Please finish the setup first.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisDiscoveryOk => __('%1$s can be reached, and the address belongs to your tenant.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisDiscoveryFailed => __('%1$s cannot be reached or is entered wrongly. Check the tenant domain in the settings; if it is correct, check the status page of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysOk => __('%1$s offers a suitable signing key.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysFailed => __('The signing key of %1$s cannot be loaded. Please try again later; if the error remains, contact the support of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysNotChecked => __('The signing key was not checked, because %1$s could not be reached first.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisCertificateOk => __('The connection to %1$s is trustworthy; its certificate is valid for %2$s more days.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisCertificateExpiring => __('The certificate of %1$s expires in %2$s days. %1$s renews it automatically; if it is not renewed within a few days, contact the support of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCertificateInvalid => __('The connection to %1$s is not trustworthy: its certificate does not verify. Check the status page of %1$s and contact its support.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisServerTrustOutdated => __('The connection to %1$s is not trustworthy, because the list of trusted certificate authorities on the server of this website is outdated. Please ask the host of this website to update it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCertificateNotChecked => __('The certificate of %1$s could not be checked from this server.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: An IP address or a network, inserted exactly as given, for example 192.0.2.1/32. 3: A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language.
            UserMessage::DiagnosisLogoutOk => __('Logout notifications from %1$s can reach this website. If a firewall protects the website, allow the sender address %2$s of %1$s (as of %3$s; check it again if %1$s moves).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: An IP address or a network, inserted exactly as given, for example 192.0.2.1/32. 3: A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language.
            UserMessage::DiagnosisLogoutUnreachable => __('Logout notifications from %1$s probably cannot reach this website, so signing out, locking or deleting at %1$s does not end the sessions on this website at once. Allow the sender address %2$s of %1$s in your firewall (as of %3$s; check it again if %1$s moves), or shorten the session length in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisEmergencyClosed => __('The emergency access is closed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisEmergencyOpen => __('The emergency access is open: a code for it is set in the configuration of the server. Remove it as soon as you no longer need it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisRefusalsNormal => __('Sign-ins are not failing more often than usual.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisRefusalsAccumulated => __('Sign-ins have been failing often in the last 15 minutes. The details name the reason; the log of the plugin and the audit log of your tenant at %1$s say more.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisNothingPending => __('Nobody is waiting for approval, and every connection belongs to an account on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number, written as is usual in the language.
            UserMessage::DiagnosisPeopleWaiting => __('%1$s people are waiting for approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisOnePersonWaiting => __('One person is waiting for approval.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisOrphanedLinks => __('%2$s connections with %1$s belong to no account on this website any more.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisUpToDate => __('The plugin is up to date (version %1$s).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisUpdateAvailable => __('Version %1$s of the plugin is available. Please update.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisSecurityUpdate => __('A security update of the plugin is available (version %1$s). Please update now.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesFit => __('The addresses registered at %1$s fit the address of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesChanged => __('Signing in through %1$s no longer works, because the address of this website has changed. Enter the new addresses at %1$s; the settings show them.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesUnknown => __('It is not recorded which addresses are registered at %1$s, so they cannot be compared. The test sign-in shows whether they fit.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsAccepted => __('%1$s accepts the access data of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsRejected => __('%1$s rejects the access data of this website; signing in through %1$s does not work. Please enter the access data of the client again in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsNotChecked => __('Whether %1$s accepts the access data could not be checked yet; the plugin checks it again within a day.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisSecretUnreadable => __('The stored secret can no longer be read, for example after a move of the website. Please enter the client secret again in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisTestMailSent => __('The test e-mail was sent to your e-mail address.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisTestMailFailed => __('The test e-mail could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::TestMailSubject => __('Test e-mail from %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::TestMailBody => __('This is the test e-mail of the diagnosis of %1$s. If you can read it, this website can send you e-mails.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisReturnReachable => __('This website reaches its own return address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisReturnBlocked => __('The return from %1$s to this website is blocked, for example by a firewall; signing in through %1$s fails.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisReturnNotTestable => __('The website could not call its return address itself; check the sign-in with the test sign-in.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisClockOk => __('The clock of the server agrees with the time of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisClockSkew => __('The clock of the server deviates from the time of %1$s by %2$s seconds, so sign-ins may fail. Please ask the host of this website to set the clock correctly.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisClockNotChecked => __('The clock of the server could not be compared with the time of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::TestSignInStepRedirect => __('Forwarding to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::TestSignInStepReturn => __('Return from %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInStepRedeem => __('Redeeming the sign-in code', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInStepToken => __('Checking the confirmation of the sign-in (ID token)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInPassed => __('The test sign-in worked: every step was successful.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInFailed => __('The test sign-in failed at the step marked; the details name the reason.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportVersions => __('Versions of the plugin and its environment', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportSettings => __('Settings and their changes', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLinkedAccounts => __('Linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportHardening => __('State of "Protect your access"', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportDiagnosis => __('Result of the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLog => __('Excerpt of the log', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportReferences => __('Documents of this version', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLimits => __('Limits', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportOpenDecisions => __('Principal decisions still open', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AuditLimitProtectionLevel => __('%1$s claims for itself only the protection level "normal" of the German Federal Office for Information Security (BSI).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AuditLimitNoCertification => __('%1$s itself holds no certification after ISO/IEC 27001.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverAdministrators => __('Administrators connected with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HandoverEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverEmergencyAccessText => __('If no administrator can sign in through %1$s any more, the emergency access lets an administrator in with a code set in the configuration of the server. The handbook of the plugin describes how; it needs access to the server of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverTenantOwner => __('Who owns the tenant at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverTenantOwnerText => __('The owner and the administrators of the tenant at %1$s can change the e-mail addresses of its accounts, lock accounts and appoint administrators. Whoever holds the tenant therefore decides who can sign in to this website. After the handover, make sure that you own the tenant or hold an administrator account in it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsNone => __('No disruption of the sign-in is open.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsOpen => __('A disruption of the sign-in is open; the administrators were informed by e-mail. The other checks name its cause.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisScopeRefused => __('Sign-ins fail because %1$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %1$s, check that this client has the permissions openid, email and profile.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsNotSent => __('A disruption of the sign-in is open, and this website could not send the e-mail about it. Check that the website can send e-mails, for example with the test e-mail.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisProfileMissing => __('Sign-ins work, but %1$s refuses the permission profile for the client of this website, so new accounts get the default name. In %1$s, switch on the permission profile for the client of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisProfileOk => __('New accounts get their name from %1$s; no refusal of the permission profile is open.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::ProfileMissingSubject => __('Names from %2$s do not reach %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::ProfileMissingReminderSubject => __('Reminder: names from %2$s still do not reach %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::ProfileMissingBody => __('Signing in to %1$s through %2$s works, but %2$s refuses the permission profile for the client of this website. New accounts therefore get the default name instead of the name from %2$s. In %2$s, switch on the permission profile for the client of this website. Until a sign-in with profile succeeds, this e-mail comes again at most once a day.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The name of the provider of the sign-in service, Tuurio. 3: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::ProfileMissingBodyLink => __('Signing in to %1$s through %2$s works, but %2$s refuses the permission profile for the client of this website. New accounts therefore get the default name instead of the name from %2$s. In %2$s, switch on the permission profile for the client of this website, in the administration of your tenant at %3$s. Until a sign-in with profile succeeds, this e-mail comes again at most once a day.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesSecondAdmin => __('A second administrator is connected now, so this link no longer counts. Nothing was changed. Please ask for the change again; a second administrator approves it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the administration".
            UserMessage::FourEyesSecondAdminBody => __('Your confirmation link for a change on %1$s no longer counts, because a second administrator is connected now. Nothing was changed. Ask for the change again; a second administrator approves it. The change was: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedRunOpen => __('A guided setup is already open, for example in another window. Continue it there, or start again and confirm that the open setup is replaced.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedReplaceRunConfirm => __('Replace the open guided setup and start again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptLock => __('The account was locked when the plugin was switched off and is still locked. The record stays until an administrator has checked the address and lifted the lock; it shows which accounts still need this check.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::LinkLimitSubject => __('Many confirmation e-mails for one account on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::LinkLimitBody => __('An account on %1$s reached the limit of confirmation e-mails for today. No further link goes to it until tomorrow. If somebody keeps asking to connect this account, check the waiting room and the sign-ins at the sign-in service.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangePasskeyWarning => __('Before you activate your own domain at the sign-in service: with the activation, the sign-in service deletes every passkey of every person of your tenant. Where the tenant uses "passkey only", people then get in only through the recovery. Tell your users before you activate it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeExplanation => __('Enter the new address of your tenant. You then sign in through it; afterwards every connection moves to the new address at once, and every person signs in through it from then on.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeWarningConfirm => __('I have read the warning about passkeys.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeStartButton => __('Check the new address and sign in', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeWarningRequired => __('Please confirm the warning about passkeys first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeInvalid => __('This is not a valid new address of your tenant. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeNotActive => __('The new address does not answer as an address of your tenant yet. Activate it at the sign-in service first and try again. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeOtherTenant => __('The sign-in through the new address does not belong to the same tenant or not to your account. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeExpired => __('This change is no longer valid. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::TenantChangeSummary => __('Change the address of the tenant to %1$s and move every connection', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::TenantChangedAdminsSubject => __('The address of the tenant changed on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::TenantChangedAdminsBody => __('The connections of %1$s moved to the new address of the tenant, %2$s. Everybody signs in through it from now on; sign-ins through the previous address are refused.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::TenantChangedNoticeSubject => __('Your sign-in to %1$s now uses a new address', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org. 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::TenantChangedNoticeBody => __('Your account on %1$s stays connected; from now on you sign in through the new address %2$s. If you did not expect this change, contact the operator of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTenantChangeOffer => __('To move the sign-in to another address of your tenant, for example your own domain, change the address of the tenant below. Activate your own domain at the sign-in service only after reading the warning above.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedBusy => __('Another step of the guided setup is running, for example in another window. Please wait a few seconds and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptAddressBlock => __('The address of the account has not been checked since its link was removed. The record stays until an administrator has checked the address; until then the website\'s own password sign-in and "forgot password" refuse the account. It keeps only the account and the time.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewOn => __('Switching this on asks you to sign in at %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewOff => __('Switching this off asks you to sign in at %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewLonger => __('A longer time asks you to sign in at %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewNewAddress => __('Adding an address asks you to sign in at %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewHigher => __('A higher limit asks you to sign in at %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CriticalOperationPending => __('A change is waiting for your sign-in at %1$s. If you cancelled the sign-in there, nothing was changed; make the change again if you still want it.', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a text of the core with its placeholders filled.
     *
     * A value that is itself a text of the core, the summary of a requested change or changed settings
     * with their labels and new values, is written in the same language first
     * ({@see MessageValues::fill()}, UC-25 step 4).
     *
     * @param UserMessage $message The text.
     * @param string[]    $values  The values for `%1$s`, `%2$s` and so on, in their order.
     *
     * @return string The text with the values in the places the translation chose.
     *
     * @throws \InvalidArgumentException If fewer values are given than the text has placeholders.
     */
    public static function format(UserMessage $message, array $values): string
    {
        $values = array_values(array_map('strval', $values));
        try {
            return vsprintf(self::text($message), MessageValues::fill($message, $values, static fn(UserMessage $text, array $filled): string => vsprintf(self::text($text), $filled)));
        } catch (\ValueError) {
            throw new \InvalidArgumentException('Fewer values than placeholders');
        }
    }
}

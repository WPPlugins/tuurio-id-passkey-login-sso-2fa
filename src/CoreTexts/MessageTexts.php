<?php

/**
 * The core's texts of one kind, translated through WordPress: messages: the result of an action or the reason it failed.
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
namespace TuurioId\WordPress\CoreTexts;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds one translation call per text of the core of this kind, with the English text written out;
 * {@see \TuurioId\WordPress\Texts} hands each text to the file of its kind.
 */
final class MessageTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the core of this kind in the language WordPress uses for the current output.
     *
     * @param UserMessage $message The text.
     *
     * @return string The translated text, with its numbered placeholders.
     *
     * @throws \InvalidArgumentException If the text is of another kind.
     */
    public static function text(UserMessage $message): string
    {
        return match ($message) {
            UserMessage::SignInCancelled => __('The login was not completed. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInJustSignedOut => __('You were just logged out. Please wait 30 seconds, then log in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInExpired => __('This login is no longer valid. Please log in again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInFormExpired => __('This login form has expired. Please click the button to log in with “%1$s” again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInFailed => __('Your login could not be confirmed. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInNotSetUp => __('Logging in with “%1$s” isn\'t fully set up on this website yet. Please contact the site administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOtherAccount => __('Which account do you want to use?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TuurioUnreachable => __('The login service is unavailable right now. Please try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInNotPossible => __('You can\'t use this “%1$s” account to log in to this website. Please contact the site administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::NoNewAccountsHere => __('This shop is not accepting new customer accounts. If you already have an account here, please log in with it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UserLimitReached => __('You can\'t log in right now. Please try again later or contact the site administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInPaused => __('Too many attempts. Please wait a few minutes and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInUnavailable => __('Login is not set up on this website yet. Please try again later or contact the site administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConfirmed => __('You are also logged out of “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutStayedSignedIn => __('You are logged out of this website. You are still logged in to “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignedOutOfWebsite => __('You are now logged out.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutNotConfirmed => __('You are logged out of this website, but your logout from “%1$s” could not be confirmed. To be safe, log out on your account page at “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service". 2: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::SignOutReturnNotConfirmed => __('You are logged out of this website, but your logout from “%1$s” was not confirmed. To be safe, open %2$s and log out there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutExpired => __('You\'re logged out here, but the option to log out of “%1$s” has expired. You can still log out on your account page at “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkCompleted => __('Your account on this website is now linked to your account at “%1$s”. From now on, you log in to this website with “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkCancelled => __('Your account was not linked. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkExpired => __('This confirmation is no longer valid. Please start linking again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkReplaced => __('You started a new login before finishing this one, so no accounts were linked. Continue with the latest login or start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkNotAssigned => __('The plugin couldn\'t match your %1$s login to your request to link accounts, so nothing was linked. Start linking your accounts again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkConfirmationExpired => __('The five-minute window to confirm after logging in at %1$s has expired, so no accounts were linked. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkFailed => __('The plugin couldn\'t verify your login, so your accounts weren\'t linked. Log in with an account from the organization shown here.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkStateChanged => __('Your account on this website or its permissions changed in the meantime, so nothing was linked. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkTuurioAccountTaken => __('This account at %1$s is already linked to another account on this website. An administrator can remove that link first.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkNotAvailable => __('Another administrator account on this website is already linked to %1$s. That administrator can link more administrators.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkNotAllowed => __('Only administrators of this website can link their own account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkAlreadyLinked => __('Your account on this website is already linked to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisSetupIncomplete => __('To complete setup, link your administrator account to your account at %1$s. Until then, no one else can log in here with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisNoAdminConnected => __('No administrator account on this website is linked to %1$s. Please link an administrator account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisHardeningOpen => __('Administrator accounts linked to %1$s: %2$s. Some items in the "Security checklist" are still open.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisAdminConnected => __('Administrator accounts linked to %1$s: %2$s. No items in the "Security checklist" are open.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisAdminLongUnseen => __('Administrator accounts linked to %1$s: %2$s. At least one has not logged in for a long time (see Linked accounts).', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupExpired => __('This page was open too long or changed in the meantime, so nothing was saved. Please enter your details again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupSaveFailed => __('Your changes could not be saved. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupCompleted => __('Setup is complete.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupPrerequisitesMissing => __('Setup cannot be completed yet. This page shows what is missing.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedStillWaiting => __('Approval has not arrived yet. Please complete the approval at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedTryAgain => __('%1$s could not be reached, but nothing is lost. Please check again in a moment.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedWait => __('Please wait a few seconds before checking again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCancelled => __('Guided setup was canceled, and nothing was saved. You can start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedExpired => __('The confirmation timed out, and nothing was saved. Start the guided setup again or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedFailed => __('Guided setup could not be completed, so nothing was saved. Please start again or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedNoContract => __('Setup failed because your organization has no active contract or has reached its website limit. Check your plan in the %1$s admin dashboard.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedNoPermission => __('Your %1$s account can\'t add sites or your plan doesn\'t include guided setup. Ask your organization\'s administrator or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedConnected => __('%1$s created the application (client) for this website. The website is now connected.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedConnectedReplaced => __('This site uses a new %1$s client. To stop logout notifications from the old client, delete it under “Clients” in the %1$s admin dashboard.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalNoTenantId => __('Guided setup gets the organization ID (tenant ID) when a linked admin logs in via %1$s. Until then, enter a new Client ID and Client secret.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalNotLinked => __('Only admins linked to this organization at %1$s can do this. Link your account first or manually enter a new Client ID and Client secret.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalNoProtection => __('This site can\'t store a Client secret securely or switch clients, so nothing changed. Delete any client listed below at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalOtherDomain => __('You chose a different tenant domain at %1$s, so nothing changed. Check both domains below and try again with this site\'s organization.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalOtherTenant => __('You chose an organization with a different ID at %1$s, so nothing changed. Check both IDs below and try again with this site\'s organization.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalCreatedOtherTenant => __('%1$s created the new client in another organization, so the website keeps its current client. Delete the new one at %1$s with the IDs below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalRejected => __('%1$s rejected the new client\'s credentials, so the website keeps its current client. Delete the new one at %1$s using the Client ID below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalProbeFailed => __('The test login failed or showed a different account or organization, so nothing changed. Delete the new client at %1$s using the IDs below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalProbeMissing => __('The login through the new client was not completed, so nothing was changed. Delete the new client at %1$s using the Client ID below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalChanged => __('The credentials changed during setup, so the website did not switch clients. Delete the new client at %1$s using the Client ID below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalNotTaken => __('The website could not switch to the new client and keeps its current client. Delete the new client at %1$s using the Client ID below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalUnclear => __('%1$s did not respond, so the website keeps its current client. If this attempt created a new client at %1$s, delete it there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalDone => __('The website now uses the new client, with all linked accounts and settings. You can delete the previous client at %1$s at any time.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalCancelled => __('The website keeps using the current client. To remove the new client, go to %1$s and delete the client with the Client ID shown below.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedUnsupported => __('Guided setup is not available for this website right now. Please connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedTooManyAddresses => __('This installation has more website addresses than guided setup can register at %1$s. Please connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedSharedHost => __('Guided setup registers one address per domain, but several sites here share a domain. Connect manually and add all listed addresses at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedAddressesChanged => __('This website\'s addresses changed in the meantime. Please check them and confirm them again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PhpVersionTooOld => __('The plugin requires PHP 8.2 or later. Ask your hosting provider to update PHP before you activate or update the plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateFailed => __('The update couldn\'t convert the plugin data, so nothing was changed and emergency access still works. Reinstall the previous version.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffOwnAccessMissing => __('Your account here has no email address, so "Lost your password?" may fail after plugin deactivation. Set a password or email address first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffListChanged => __('The account list changed after you opened this page, so the plugin didn\'t apply your changes. Please review the list again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffLockFailed => __('Not every account could be locked, so the plugin was not deactivated. Please try again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RemovedStillAtTuurio => __('All plugin data was removed, but the site is still registered at %1$s. You can delete its application (client) in the admin dashboard there.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RemovalFailed => __('The plugin data could not be removed completely. Please try again, or delete the data manually as described in the documentation.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccountUnlocked => __('The account was unlocked.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsSaved => __('Settings saved.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldRequired => __('Please fill in this field.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldInvalid => __('This entry contains characters that are not allowed. Please copy it again from %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckMainDomain => __('This is the general %1$s address. Please enter your tenant domain.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckIssuerMismatch => __('This address does not belong to your organization. Enter the exact address you use to log in to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckNoKey => __('%1$s has no usable signing key here, so logins can\'t be verified. Try again later and contact %1$s support if the problem persists.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckOtherTenant => __('These credentials are for another organization. To switch, select "Remove all plugin data", repeat setup and restore all account links.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTenantFormat => __('This is not a valid tenant domain. Enter it without "https://", using only letters, numbers, dots and hyphens, like yourname.id.tuurio.com.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckNoTenant => __('The plugin couldn\'t find a %1$s organization at this address. Check the tenant domain and, if it\'s correct, try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInWindowDone => __('You are logged in. You can close this window and continue in the first one.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The address of this website, for example https://www.example.org.
            UserMessage::ImprintNotOwnSite => __('This address is not a page on this website. Enter an address that starts with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisLogoutOtherClient => __('A logout notification for another client of your organization arrived here. Check which clients at Tuurio ID use this website\'s addresses.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisLogoutOtherClientNone => __('The log has no logout notifications meant for another client. This doesn\'t confirm that your website receives logout notifications.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessRefused => __('The emergency access code or the account was not accepted. All attempts are reported to the administrators of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessClosed => __('Emergency access is not open. Someone with access to the server must set a new code in this website\'s configuration.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessFailed => __('Emergency access could not log you in, and the code has been used up. Someone with access to the server needs to set a new code.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::EmergencyAccessSignedIn => __('Emergency access lasts up to an hour. Select "Link my account to %1$s again" and review the "Security checklist". Then remove the emergency access code from the configuration file.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessUnacceptable => __('Emergency access stays off because its code isn\'t secure enough. Use the command in the emergency access guide to create a new code.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationDone => __('Done. The change has been made.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationNotAllowed => __('Your account is not allowed to make this change. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationNeedsLink => __('You can\'t make this change until you link your account on this website to %1$s. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationExpired => __('Your login confirmation is no longer valid, so nothing was changed. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationOtherPerson => __('You logged in at %1$s with a different account than the one linked to your account on this website. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationCancelled => __('The login was not completed. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationStateChanged => __('Something changed in the meantime, so your change was not made. Please check and start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalOperationFailed => __('The change could not be completed. Please check the current status and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWaiting => __('This change needs approval from a second administrator and has not been made yet. The request expires after 48 hours.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRequestOpen => __('There is already an open request for this, so nothing was changed. Wait for a decision or withdraw the request.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesLapsedExpired => __('No one decided within 48 hours.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRejected => __('The request was rejected. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWithdrawn => __('The request was withdrawn. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesExpired => __('This request is no longer valid. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FourEyesNotAllowed => __('You cannot decide on this request, so nothing was changed. Another administrator with a different account at %1$s must decide.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsOwnAccountNotLinked => __('You can turn off password login only after you link your own account to %1$s, so you can still log in. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccessUnderReview => __('You can\'t log in now. Check your inbox and spam folder for instructions and contact the site admin if no email arrived or you need help.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNoAddress => __('The website account has no saved email address, or the confirmation email could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingExpired => __('This form is no longer valid. Please open the page again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingAlreadyDecided => __('This request is no longer available or is already being processed. Refresh the list and check its current status.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingNotAllowed => __('You can\'t manage this request because it belongs to another site in the network.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingRejected => __('The login was rejected.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingRefusalRevoked => __('The rejection was withdrawn. The user can try to log in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingStateChanged => __('Something changed in the meantime, so nothing was linked. Please check the entry again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingLinked => __('The user\'s Tuurio ID account was linked to their account on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingCreated => __('A new account was created and linked.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRenewedSignInNeeded => __('You opened this link in a different browser. To continue, log in again with the same account you used with the login service.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRequestInvalid => __('This link is no longer valid. Log in again to request a new confirmation link.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmed => __('Your account is now linked. Log in again to continue.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmedSignedIn => __('Your accounts are linked. You are logged in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkDeclined => __('The request was declined. Nothing was linked.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkStateChanged => __('Your accounts could not be linked because something changed in the meantime. Please log in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmExpired => __('There is no email address change to confirm, or this form is no longer valid.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmed => __('The new email address is now saved for your account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailRejected => __('Your account will keep its previous email address. The plugin tried to notify the other linked administrators.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConflict => __('Another account on this website already uses this email address. An administrator has been notified.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkRefusedLastPath => __('This account cannot be unlinked, because then no account could access the admin area. Link another administrator first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkExpired => __('This form is no longer valid. Please open the page again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkStateChanged => __('The account link changed in the meantime, so nothing was removed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::Unlinked => __('The account was unlinked.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressConfirmed => __('The saved email address is confirmed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::AccountDeletedTuurioStays => __('Your account on this site was deleted. Your account at %1$s still exists and you can delete it from your account page there.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisCheckFailed => __('This check could not run. Please try again later.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisNotConnected => __('This website is not connected to %1$s yet. Please finish setup first.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisDiscoveryOk => __('%1$s is reachable, and the address belongs to your organization.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisDiscoveryFailed => __('%1$s cannot be reached, or the address is wrong. Check the tenant domain in the settings and, if it\'s correct, the %1$s status page.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysOk => __('%1$s provides a suitable signing key.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysFailed => __('The %1$s signing key can\'t be loaded. Try again later, and contact %1$s support if the error continues.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisKeysNotChecked => __('The signing key was not checked because %1$s could not be reached.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisCertificateOk => __('The connection to %1$s is trusted. Days until its certificate expires: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisCertificateExpiring => __('The %1$s certificate expires soon (days left: %2$s) and usually renews on its own. If it hasn\'t renewed in a few days, contact %1$s support.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCertificateInvalid => __('The plugin couldn\'t verify the %1$s security certificate, so it doesn\'t trust the connection. Check the status page and contact support.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisServerTrustOutdated => __('The connection to %1$s isn\'t trusted because this server\'s list of trusted certificates is outdated. Ask your hosting provider to update it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCertificateNotChecked => __('The certificate of %1$s could not be checked from this server.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: An IP address or a network, inserted exactly as given, for example 192.0.2.1/32. 3: A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language.
            UserMessage::DiagnosisLogoutOk => __('The %1$s logout notification address seems public, but delivery is unconfirmed. If you use a firewall, allow %2$s (as of %3$s) and check again if %1$s changes servers.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisEmergencyClosed => __('Emergency access is closed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisEmergencyOpen => __('Emergency access is open because its code is set in this website\'s configuration. Remove the code when you no longer need it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisRefusalsNormal => __('The plugin hasn\'t detected 10 or more failed logins for the same reason within a 15-minute period.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisRefusalsAccumulated => __('At least 10 logins failed for the same reason in 15 minutes. Check the details below, the plugin log and your organization\'s %1$s audit log.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisNothingPending => __('No logins are awaiting approval. Every Tuurio ID link belongs to an account on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number, written as is usual in the language.
            UserMessage::DiagnosisPeopleWaiting => __('Logins awaiting approval: %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisOnePersonWaiting => __('One login is awaiting approval.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisOrphanedLinks => __('Links to %1$s that no longer belong to any account on this website: %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisUpToDate => __('The plugin is up to date (version %1$s).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisUpdateAvailable => __('Version %1$s of the plugin is available. Please update.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version number, inserted exactly as given, for example 1.4.2.
            UserMessage::DiagnosisSecurityUpdate => __('A security update for the plugin is available (version %1$s). Please update now.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesFit => __('This website\'s current addresses match the registration details the plugin saved for %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesChanged => __('Some site addresses don\'t match those at %1$s, so logins, redirects after logout or logout notifications may fail. Update the affected addresses in %1$s using the values in the plugin settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisAddressesUnknown => __('The plugin has no record of the addresses at %1$s, so it can\'t compare them. Run a test login to check the login return address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsAccepted => __('%1$s accepts this website\'s credentials.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsRejected => __('%1$s rejected the site\'s credentials, so users can\'t log in with this service. Reenter Client ID and Client secret in the plugin settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisCredentialsNotChecked => __('The plugin hasn\'t verified whether %1$s accepts the client credentials yet. It normally checks once a day.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisSecretUnreadable => __('The saved Client secret can no longer be read, for example after a site move. Please enter the Client secret again in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisTestMailSent => __('The test email was sent to your email address.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisTestMailFailed => __('The test email could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisReturnReachable => __('This website can reach its own return address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisReturnBlocked => __('The login return address didn\'t respond as expected. A firewall may be blocking the return from %1$s, so logins with %1$s may fail.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisReturnNotTestable => __('The plugin couldn\'t test the login return address from this server. Run a test login to check whether users can log in.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisClockOk => __('The server clock matches the time at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: A number, written as is usual in the language.
            UserMessage::DiagnosisClockSkew => __('Logins may fail because the server clock differs from the time at %1$s (difference in seconds: %2$s). Ask your hosting provider to fix it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisClockNotChecked => __('The server clock could not be compared with the time at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInPassed => __('The test login worked. Every step was successful.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInFailed => __('The test login failed at the marked step. The details show why.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsNone => __('The plugin has no unresolved service issues on record.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisScopeRefused => __('Logins with %1$s fail because this site\'s client lacks permissions. In the %1$s admin dashboard, allow openid, email and profile for it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsNotSent => __('The plugin detected a service issue but couldn\'t send the notification email. Send a test email to check if this website can send emails.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisProfileMissing => __('Logins work, but new accounts get a default name. In %1$s, turn on the "profile" permission for this website\'s client.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DiagnosisProfileOk => __('The plugin has no record of %1$s rejecting "profile". This permission lets new accounts use the user\'s name from the login service.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedRunOpen => __('A guided setup is already open, for example in another window. Continue it there, or start again and confirm that you want to replace it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeWarningRequired => __('Please confirm the passkey warning first.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeInvalid => __('This is not a valid new tenant domain. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeNotActive => __('The plugin couldn\'t verify your organization\'s new domain, so nothing was changed. Activate the domain in Tuurio ID first, then try again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeOtherTenant => __('The login through the new address belongs to a different organization or account. Nothing was changed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeExpired => __('This change is no longer valid. Please start again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedBusy => __('Another step of guided setup is running, for example in another window. Please wait a few seconds and try again.', 'tuurio-id-passkey-login-sso-2fa'),
            default => throw new \InvalidArgumentException('The text is of another kind'),
        };
    }
}

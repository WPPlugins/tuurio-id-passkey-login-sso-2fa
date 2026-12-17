<?php

/**
 * The core's texts of one kind, translated through WordPress: labels: names of fields, buttons, headings and states.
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
final class LabelTexts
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
            UserMessage::LabelEmailEntered => __('Email address you entered', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::LabelSignedInAs => __('Logged in to “%1$s” as', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SignInOtherAccountContinue => __('Continue with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOtherAccountSwitch => __('Log in with a different account', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ButtonTenant => __('Log in with “%1$s”', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ButtonNeutral => __('Log in', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutQuestion => __('Log out of “%1$s” too?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutHeading => __('You are logged out of this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutYes => __('Log out of “%1$s” too', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutNo => __('Stay logged in to “%1$s”', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ServiceNeutral => __('the login service', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name the sign-in pages of the tenant show, for example Member Login; keep it inside the quotation marks of your language.
            UserMessage::ServiceSignInPage => __('login page "%1$s"', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxAccountPage => __('Open your account page at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminAlone => __('Sole admin, emergency access available', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminLabelAdministers => __('Administrator of this website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminLabelYou => __('You', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminLabelUnseen => __('No login with Tuurio ID in over 30 days', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkStartButton => __('Link my account to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkConfirmQuestion => __('Link this %1$s account to yours here?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkConfirmButton => __('Connect', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::OwnLinkCancelButton => __('Cancel', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupTitle => __('%1$s - Setup', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupMenu => __('Setup', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number, written as is usual in the language. 2: A number, written as is usual in the language.
            UserMessage::SetupProgress => __('Step %1$s of %2$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepConsent => __('Consent', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepWay => __('Method', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepConnection => __('Connection', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepCheck => __('Check', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepOwnAccount => __('Your account', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupStepLimits => __('Important notes', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RisksHeading => __('Important notes', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RisksConfirm => __('I have read this', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswordsTitle => __('Deactivating the plugin', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskCodeRemovedPastThePluginTitle => __('Deleting plugin files or data manually', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoSchedulerTitle => __('Regular checks need site activity', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOtherSignInPathsTitle => __('Other ways to log in', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddressTitle => __('Does signup show if an email is taken?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOpenTabAfterSignOutTitle => __('Open browser tabs after logout', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChangeTitle => __('Changing the organization (tenant)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantAdministratorTitle => __('Administrators of your organization', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskApproverRightsTakenTitle => __('Two-person approval and admin rights', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskPreviousClientTitle => __('The previous client after a change', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskProbeSignInTitle => __('What the new client\'s test login checks', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupBack => __('Back', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupContinue => __('Continue', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupLater => __('Set up later', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupConsentHeading => __('Connect your website to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextHeading => __('What happens next?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SetupConsentCheckbox => __('I agree to connect this website to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupWayHeading => __('How do you want to connect this website?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedAddressesHeading => __('Check the addresses to register at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedApproveAddresses => __('Confirm addresses and continue to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedOpenApproval => __('Open approval page at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedOpenConfirmation => __('Open approval page at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCheckNow => __('Check approval now', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedCancel => __('Cancel guided setup', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalStoredValue => __('Saved on this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalReportedValue => __('Reported by %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalNewClientId => __('Client ID of the new client', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalPreviousClientId => __('Client ID of the previous client', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalTitle => __('New client in the same organization', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalStart => __('Create a new client', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalProbeButton => __('Switch to the new client', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalProbeTitle => __('Switch to the new client?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalKeepCurrent => __('Keep the current client', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateNoteEntriesTitle => __('New account settings after the update', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateNoteEntriesDone => __('Got it', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupHintPlanName => __('Your plan', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LockedAtSwitchOff => __('Accounts locked on plugin deactivation', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlockAfterCheck => __('Unlock after checking the email address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingAutoCreate => __('Create new accounts automatically', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingDefaultRole => __('Role for new accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsEntriesHeading => __('Settings for each form', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAutoCreate => __('New accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRole => __('Role for new accounts from this form', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryFollowArea => __('Same as the rest of this website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetAdmit => __('Use form default (automatic approval)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetWait => __('Use form default (manual approval)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryPresetRole => __('Use form default', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAdmit => __('Approve new users automatically', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryWait => __('Require approval for new users', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyes => __('Two-person approval', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingValueOn => __('on', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingValueOff => __('off', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingWaitingRoomLimit => __('Hourly limit for new pending logins', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingContact => __('Contact for users who need help', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualHeading => __('Connect manually', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLoginReturn => __('Login return address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLogoutReturn => __('Logout return address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AddressLogoutNotification => __('Logout notification address', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::AddressesAtService => __('Addresses at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CopyButton => __('Copy', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CopyDone => __('Copied', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldTenantDomain => __('Tenant domain', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldTenantDomainExample => __('yourname.id.tuurio.com', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldClientId => __('Client ID (as shown in %1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FieldClientSecret => __('Client secret', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SaveAndCheck => __('Save and check', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckHeading => __('Checking the connection', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckReachable => __('%1$s can be reached at this address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTenant => __('Address belongs to this organization', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckAgain => __('Check again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusOk => __('OK', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusNotice => __('Notice', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusError => __('Error', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::StatusNotChecked => __('Not checked', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::SettingsTitle => __('%1$s - Settings', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsMenu => __('Settings', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTabConnection => __('Connection', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTabMyAccount => __('Security checklist', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelClientId => __('Client ID', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SecretSaved => __('saved', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EnterNewAccessData => __('Enter new client credentials', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OpenTenantAdmin => __('Open the %1$s admin dashboard', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AccountOnThisWebsite => __('Account on this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::AccountAtService => __('Account at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelName => __('Name', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelDisplayName => __('Display name', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelWebsite => __('Website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelWebsiteAddress => __('Website address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelEmail => __('Email address', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::LabelEmailAtService => __('Email address at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelTenant => __('Organization (tenant)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkOtherAccount => __('Log in with a different account at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningHeading => __('Keep your account secure', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningMarkDone => __('Mark as done', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningMarkOpen => __('Mark as not done', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInOr => __('or', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInContinue => __('Continue', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInNewWindowButton => __('Continue in a new window', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutButton => __('Log out', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutFallbackButton => __('Log out of “%1$s”', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignOutHome => __('Back to the home page', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::NoticeContinueSetup => __('Continue setup', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::DiagnosisTitle => __('%1$s - Diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleDiscovery => __('Connection to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleKeySet => __('Signing keys of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleCertificate => __('Certificate of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleLogoutAddress => __('Logout notifications from %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleAdminConnected => __('Linked administrator', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleRefusals => __('Rejected logins', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitlePending => __('Pending logins, links to absent accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleVersions => __('Plugin version', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleTestSignIn => __('Test login', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleRegisteredAddresses => __('Addresses registered at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckTitleCredentials => __('Client credentials at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleTestMail => __('Test email', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleReturnAddress => __('Return address of this website', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleClock => __('Server time', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleIncidents => __('Login and security issues', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleProfile => __('Names of new accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSiteName => __('Website name in emails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailLogo => __('Logo in emails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailColor => __('Accent color for emails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailFooter => __('Sender details', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailImprint => __('Legal notice address (optional)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSenderNone => __('I don\'t need sender details', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderStepTitle => __('Sender of your emails', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderPreview => __('This is how every email ends', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderSave => __('Save and continue', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderLater => __('Do this later', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderOpenTitle => __('Sender details for emails are missing', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderOpenButton => __('Enter sender details', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::MailButton => __('Open the link', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::MailImprint => __('Legal notice', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WasThisNotYou => __('Was this not you?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WhatYouCanDo => __('What can you do?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WhatThisMeans => __('What does this mean?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleLogoutAudience => __('Logout notifications for other clients', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CheckTitleFailed => __('Check could not run', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisMenu => __('Diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::EmergencyAccessTitle => __('%1$s - Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessCodeLabel => __('Emergency access code', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessAccountLabel => __('Username or email address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessButton => __('Log in with emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesApproveButton => __('Approve', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesRejectButton => __('Reject', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesWithdrawButton => __('Withdraw', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::EmergencyRelinkButton => __('Link my account to %1$s again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmQuestion => __('Link this account to yours on this site?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmHeading => __('Link your accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmButton => __('Link accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkDeclineButton => __('Decline request', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkRenewedSignInButton => __('Log in again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmButton => __('Use the new address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailRejectButton => __('This is not my address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::CriticalConfirmEmailSummary => __('Use your account\'s new email address', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelLastSignIn => __('Last login', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressTakenOver => __('Address last updated', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressUnverified => __('Email address not yet confirmed', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LabelAddressConflict => __('Address conflict not yet checked', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::TestSignInStepRedirect => __('Redirect to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::TestSignInStepReturn => __('Return from %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInStepRedeem => __('Redeeming the login code', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportVersions => __('Plugin and environment versions', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportSettings => __('Settings and their changes', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLinkedAccounts => __('Linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportHardening => __('Status of the security checklist', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportDiagnosis => __('Result of the diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLog => __('Activity log excerpt', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportReferences => __('Documents of this version', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportLimits => __('Limits', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::AuditReportOpenDecisions => __('Fundamental decisions still open', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverAdministrators => __('Active accounts with admin area access linked to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HandoverEmergencyAccess => __('Emergency access', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverTenantOwner => __('Who manages your organization at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::GuidedReplaceRunConfirm => __('Replace the open setup and start again', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeWarningConfirm => __('I have read the warning about passkeys.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeStartButton => __('Check the new address and log in', 'tuurio-id-passkey-login-sso-2fa'),
            default => throw new \InvalidArgumentException('The text is of another kind'),
        };
    }
}

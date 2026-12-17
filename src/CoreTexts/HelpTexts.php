<?php

/**
 * The core's texts of one kind, translated through WordPress: help: explanations beside a field or a step.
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
final class HelpTexts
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
            // translators: 1: A web address or an e-mail address, inserted exactly as given, for example https://www.example.org/confirm?code=… or support@example.org; keep it on a line of its own if the language needs that.
            UserMessage::SignInContact => __('If you need help, please contact: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInOtherAccountExplain => __('You\'re logged in to “%1$s” with an email address that differs from the one you entered.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConsequence => __('Log out of “%1$s”. Otherwise, others on this device may log in without entering anything here or on other sites that use the same service.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxConnected => __('Your account on this website is linked to your account at “%1$s”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxEmailNote => __('Change your email address at “%1$s”. This site can use the new one once verified and available, and you may need to confirm it here too.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::ProfileBoxDeletion => __('This deletes only your account here. You can also delete your “%1$s” account, but deleting it at “%1$s” means you can\'t log in here anymore.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningSignIn => __('Add a passkey at %1$s to log in with your fingerprint, face or device PIN. Also require passkeys or passkey-only login for your organization. Alternatively, require two-factor authentication (2FA) for your role.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningRecovery => __('Set up account recovery at %1$s with a backup passkey or recovery contacts. You can reset your password unless passkeys alone are required.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningEmergencyAccess => __('Read the emergency access guide in case you can no longer log in with %1$s. Emergency access requires access to this website\'s server.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::HardeningFurtherAdmin => __('Make sure another administrator is linked, so the website does not depend on a single account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FurtherAdminFulfilled => __('At least two administrator accounts of this website are linked to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FurtherAdminOpen => __('Only one administrator account here is linked to %1$s. If that administrator is unavailable, no one can approve logins or other requests.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FurtherAdminAttention => __('Another administrator linked to %1$s has not logged in for more than 30 days, but nothing was locked. Check whether they still have access.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminDecided => __('You confirmed that one person runs this website alone and knows how emergency access works. This task is done.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminFullRights => __('Another administrator has full rights, including over your account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminStepRights => __('Give the person administrator rights.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FurtherAdminStepSignIn => __('The user logs in with %1$s on this website\'s login page using the email address of their account on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminStepApprove => __('A linked administrator approves the login under "Accounts and approvals" → "Login approvals".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminNoRights => __('The plugin gives no rights and creates no account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FurtherAdminSystemMeans => __('Admins can revoke each other\'s permissions or delete accounts. The plugin shows but can\'t stop these changes and counts accounts, not users.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FurtherAdminTenant => __('Your organization in %1$s should also have a second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FurtherAdminNotLinked => __('To link accounts, the user logs in with %1$s using the email address of their account on this website. A linked administrator must then approve the login under “Accounts and approvals” → “Login approvals”.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesFactOperations => __('Critical changes take effect only after another administrator approves them. These include weaker settings, tenant domain changes and selecting “Remove all plugin data”. They also include linking a pending login to an account with admin area access or unlinking such an account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number, written as is usual in the language. 2: A list of accounts of this website, each as area/identifier with the name in brackets, separated by commas, for example customers/42 (Jane Doe).
            UserMessage::FourEyesFactApprovers => __('Accounts that can approve your requests: %1$s (%2$s).', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesFactNoApprover => __('No other account can approve your requests at the moment.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesFactFirstDecision => __('If several accounts can approve, the first approval or rejection counts.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesFactSwitchesOff => __('If no other account can approve changes, the plugin turns off two-person approval and notifies the administrators.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesFactTwoAccounts => __('With just two accounts, changes wait for the other administrator. If their account loses rights or is unlinked, two-person approval ends.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HardeningLimits => __('This site can\'t tell if you use a passkey at %1$s or have set up account recovery. It assumes you use the least secure login method.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptLog => __('This user\'s log entries are deleted after 90 days and email addresses after 30. The log shows account history in a security incident.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Where the setup can be found in the administration, for example Tuurio ID → Setup.
            UserMessage::SetupLaterNote => __('Nothing is lost. You can continue under %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID. 2: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupConsentMeaning => __('With this connection, visitors log in to your website with %1$s. %2$s processes the login data on your behalf, in the EU.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextConsent => __('You agree to the connection.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextWay => __('You choose how to connect.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupNextRegister => __('You register this website with %1$s using guided or manual setup.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextCheck => __('The plugin checks the connection.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextOwnAccount => __('You link your own account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNextLimits => __('You read the important notes.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupNoContactBeforeConsent => __('Until you agree, the plugin does not connect to anything outside this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupWayManual => __('For manual setup, use an application (client) you created at %1$s for this site only. Enter the Tenant domain, Client ID and Client secret.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupWayGuided => __('In guided setup, log in or register at %1$s. Then %1$s automatically creates an application (client) for this site in your organization.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedWaitingApproval => __('Approve the connection on the %1$s page, then come back here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedWaitingConfirmation => __('An administrator who manages clients in %1$s must first approve registering this website and its addresses. Open the approval page below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalOffer => __('Guided setup can create a new client in the same organization at %1$s and switch this site to it. All account links and settings are kept.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::ClientRenewalProbe => __('When you switch, you log in once at %1$s so the website can test the new client. This usually happens automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::ClientRenewalProbeOtherwise => __('If you don\'t choose within 30 minutes, the website keeps using the current client.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SwitchOffWhatApplies => __('Deactivation stops %1$s logins. Unlocked accounts need their website password, and users relying on %1$s alone may lose access.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingAutoLink => __('Automatically link accounts without access to the admin area', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingAutoLinkEffect => __('At first login, users without admin area access can confirm the link by email. Their email verified at %1$s must match exactly one account on this site, and that account must not be linked yet. Unverified addresses and pending links need administrator approval.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingAutoCreateEffect => __('New users logging in with %1$s get an account with the default role. They need approval if no suitable role exists or the form requires it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingDefaultRoleEffect => __('New accounts get this role. Only roles without access to the admin area can be chosen.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryAutoCreateEffect => __('Decides whether a user who logs in here for the first time gets an account right away or waits for an administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRoleEffect => __('Accounts created from here get this role. Only roles without access to the admin area can be chosen.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryRoleByExtension => __('The plugin that provides this form creates the account and sets its role itself.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingEntryNoProtection => __('Any form with automatic approval lets users skip review. To review all new users, set every form to "Require approval for new users".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyesEffect => __('Critical changes, like weakening these settings or removing the plugin, take effect only after another linked administrator approves them.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingFourEyesSuggested => __('A second administrator is now linked. We recommend turning on two-person approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingPasswordLogin => __('Log in with website password (for accounts not linked to Tuurio ID)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingPasswordLoginEffect => __('Accounts that are not linked to %1$s can still log in with their website password. Linked accounts always log in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMaxWithoutBackend => __('Maximum time logged in, accounts without access to the admin area (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingIdleWithoutBackend => __('Enter the seconds of inactivity before users without access to the admin area are logged out. Leave this field blank for no limit.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMaxWithBackend => __('Maximum time logged in, accounts with access to the admin area (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingIdleWithBackend => __('Log out after inactivity, accounts with access to the admin area (seconds)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingSessionEffect => __('These limits set how long users can stay logged in here with Tuurio ID. You can shorten them or raise them up to the default values.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingTrustedProxies => __('Proxy servers in front of this website (IP addresses)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingTrustedProxiesEffect => __('The plugin trusts visitor IP addresses from another server only if it is listed here. Leave empty unless your hosting provider uses a proxy.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingWaitingRoomLimitEffect => __('Above this number, new logins awaiting approval are rejected for the rest of the hour, so the list cannot overflow.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingContactEffect => __('Enter an email address or a web page where users can get help if they cannot log in or link their account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsInvalid => __('Some entries are not valid, so nothing was saved. Please check the marked fields.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsImportInvalid => __('This file is not a settings file from this plugin, or it contains entries that are not settings. Nothing was imported.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupManualOpenClients => __('In the %1$s admin dashboard, open "OAuth2 client applications" and choose "Create new client".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualEnterAddresses => __('Enter every address below there exactly as shown.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupManualCopyAccessData => __('Copy the Client ID and Client secret of the new client into the fields below.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AddressesExplanation => __('%1$s sends visitors back to a return address after they log in or out. It sends logout notifications to the logout notification address.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldTenantDomainHelp => __('Use the domain in your address bar while logged in to %1$s, such as yourname.id.tuurio.com or login.example.com. It is not the client name.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::FieldClientSecretHelp => __('In %1$s under "Show client secret". After you save it here, it is never shown again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckSigningKey => __('Signing key available (the website uses it to verify logins from %1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SetupTenantFixed => __('This site is connected, so you can\'t edit the tenant domain here. Add a client in the same organization or change the domain in settings.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::SettingsConnectedTenant => __('This website is connected to the organization at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsTenantDomainNote => __('The address where you log in to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SettingsClientIdNote => __('The ID of this website in %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsClientSecretNote => __('The secret that proves the identity of this website. It is never shown again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnAccountIntro => __('First, link your administrator account here to your account at %1$s. Until then, no one else can log in to this website with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SignInEmailHint => __('Enter your email address to continue logging in.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInDirectHint => __('Do you use %1$s to log in?', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInNewWindow => __('Log in again with “%1$s” in a new window. This window and your work will stay open.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInLostAccess => __('Having trouble logging in? Use account recovery at “%1$s” or contact the site administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSiteNameEffect => __('Shown at the top of every email from the plugin. If empty, the website name is used.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailLogoEffect => __('Choose a PNG or JPEG up to 100 KB from the media library or leave blank for no logo. Emails include the logo and never load it remotely.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailColorEffect => __('Choose a color for the top bar and button. The plugin uses a neutral color if you leave this blank or white text is hard to read on it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The main domain of this website without subdomains, for example example.org; it follows the @ of an example e-mail address, so keep the @ right before it.
            UserMessage::SettingMailFooterEffect => __('Enter sender details for the end of each email, such as Example Ltd, contact@%1$s. Leave blank to show the site name and address.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailImprintEffect => __('A page on this website. It appears as the "Legal notice" link at the end of every email.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingMailSenderNoneEffect => __('Select this if you don\'t need sender details, for example on a private website. The reminder then disappears from the Tuurio ID dashboard.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderStepIntro => __('The plugin sends emails in your website\'s name, for example to new users and administrators. Each email ends by saying who sent it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The main domain of this website without subdomains, for example example.org; it follows the @ of an example e-mail address, so keep the @ right before it.
            UserMessage::SenderStepExample => __('For example, Example Ltd, 1 Example Street, Example Town · Directors: Anna Example · Registered in England, no. 1234567 · contact@%1$s', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderOpenText => __('Your emails show only the website\'s name and address as the sender.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessIntro => __('Enter the code from the configuration and the username or email address of an account with admin area access. The code works only once.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::CriticalOperationSignInAgain => __('Log in to %1$s again to confirm your identity. If another administrator must approve the change, it takes effect only with that approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesLapsedWithdrawn => __('It was withdrawn.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesLapsedSwitchedOff => __('Two-person approval was turned off or restarted.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::FourEyesLapsedAccess => __('You may lack permissions, your link may have changed or been removed, or you may be logged out of Tuurio ID. There may also be no other administrator who can approve your request.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The changed settings, each with its label and its new value, for example "Four-eyes approval: off".
            UserMessage::SettingsWeakenSummary => __('Weaken protection settings: %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyRelinkSummary => __('Link this account again after using emergency access. Any previous link is removed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAutoLinkOff => __('Automatic account linking is off. An administrator must review this request to link an account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAlreadyLinked => __('This site account is linked to another Tuurio ID account. The email may have a new owner, so a link can\'t prove who owns the site account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonBackendAccess => __('The website account with this address has access to the admin area, so it is never linked automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAddressUnverified => __('The website account with this address was unlinked, and no administrator has confirmed its stored address yet.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonSeveralAccounts => __('Several website accounts use this address, so it is not clear which one to link.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonAutoCreateOff => __('No website account has this address, and new accounts are created only after approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNoDefaultRole => __('No website account has this address, and no default role for new accounts is set.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonDefaultRoleBackend => __('The default role for new accounts gives access to the admin area, so no account was created.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonPoolAlwaysBackend => __('Every account of this type has access to the admin area, so it can only be linked to an existing account.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonNotMember => __('This account is not a member of this site in the network. The site does not approve new members automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingReasonFormRegistration => __('Another plugin\'s registration form created this unlinked account after a login. Link it to this user or reject the entry.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::LinkConfirmEffect => __('After linking your accounts, log in to this website with “%1$s”. Your website password will no longer work here.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmailConfirmQuestion => __('Tuurio ID reports a new email address for your account. Do you want to use it for this website too?', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkConsequence => __('The user is logged out. Until an administrator verifies their email, their website password stays blocked. If they log in with Tuurio ID before then, an administrator must approve the account link under "Login approvals".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith). 2: An e-mail address, inserted exactly as given, for example jane@example.org.
            UserMessage::CriticalLinkBackendSummary => __('Link the login awaiting approval for %2$s to the website account %1$s, which has access to the admin area', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::CriticalLinkBackendMailSummary => __('Link a login awaiting approval to the website account %1$s, which has access to the admin area', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of an account on this website: its display name, with its user name in brackets when the two differ, for example Jane Smith (jsmith).
            UserMessage::CriticalUnlinkBackendSummary => __('Unlink the website account %1$s, which has access to the admin area', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TestSignInStepToken => __('Checking the login confirmation', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AuditLimitProtectionLevel => __('%1$s claims only the "normal" protection level defined by the German Federal Office for Information Security (BSI).', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::AuditLimitNoCertification => __('%1$s itself is not certified to ISO/IEC 27001.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverEmergencyAccessText => __('If no administrator can log in with %1$s, use emergency access. You need access to the site server to set the code as shown in the handbook.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptLock => __('This account has been locked since deactivation. It stays flagged for review until an administrator checks the address and unlocks it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangeExplanation => __('Enter your organization\'s new domain and log in there when prompted. The switch takes effect only after the checks and any required approval. Then all account links move there and sessions end, so users must log in there again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The domain of the tenant at the sign-in service, for example example.id.tuurio.com.
            UserMessage::TenantChangeSummary => __('Change the tenant domain to %1$s and transfer all account links to the new domain', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SettingsTenantChangeOffer => __('Enter another domain for your organization below, such as your own. Read the warning above before activating it in Tuurio ID.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::PersonalDataKeptAddressBlock => __('Unlinking left this email unverified. Website password login and "Lost your password?" stay blocked until an admin checks it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewOn => __('If you turn this on, you will be asked to log in to %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewOff => __('If you turn this off, you will be asked to log in to %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewLonger => __('If you set a longer time, you will be asked to log in to %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewNewAddress => __('If you add an address, you will be asked to log in to %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SettingRenewHigher => __('If you raise the limit, you will be asked to log in to %1$s again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CriticalOperationPending => __('A change is pending until you log in to %1$s. If you canceled the login, nothing changed and you can try again if you still want the change.', 'tuurio-id-passkey-login-sso-2fa'),
            default => throw new \InvalidArgumentException('The text is of another kind'),
        };
    }
}

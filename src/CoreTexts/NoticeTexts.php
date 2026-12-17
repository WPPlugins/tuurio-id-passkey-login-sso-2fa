<?php

/**
 * The core's texts of one kind, translated through WordPress: notices: what an administrator is told on the pages of the administration.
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
final class NoticeTexts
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
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignInOtherAccountHint => __('If this isn\'t your account, choose "Log in with a different account". You\'ll be asked to log in to “%1$s” again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::SignOutConfirmationNote => __('This website can confirm that you are logged out of “%1$s” only after you return here. If you do not come back, open your account page at “%1$s” and log out there.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::FourEyesSwitchedOff => __('The plugin turned off two-person approval because no other administrator linked to %1$s can approve changes here. Until you turn it back on, just log in again for critical changes.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: What the requested change does, as one sentence of the plugin without its full stop, for example "Remove the connection of the website account jsmith, which has access to the admin area".
            UserMessage::FourEyesLapsedHint => __('A change you requested is no longer valid and was not made: %1$s. Please request it again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::OwnLinkWarning => __('After linking, your website password no longer works. If %1$s login fails, try recovery or ask another admin, then use emergency access if needed (server access required).', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswords => __('Website passwords and "Lost your password?" work again for accounts that aren\'t locked. If an account has an old email address, whoever controls it now could log in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskSwitchOffOpensPasswordsRemedy => __('Read the warning before you deactivate the plugin. Afterwards, check the email addresses of the accounts and delete accounts you no longer need.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskCodeRemovedPastThePlugin => __('If you delete plugin files or data by hand outside the plugin\'s removal process, sessions started via %1$s may stay active. The “Lost your password?” link may work again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskCodeRemovedPastThePluginRemedy => __('To replace the website\'s security keys or end its sessions, follow the steps for this case in the handbook.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoScheduler => __('The regular checks run only when the website gets visits or the server runs a scheduled task. Without them, problems may only show up at the next visit.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNoSchedulerRemedy => __('Ask your hosting provider to set up a scheduled task on the server.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskOtherSignInPaths => __('Another plugin may let users log in without %1$s if the Tuurio ID plugin cannot block that login method.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOtherSignInPathsRemedy => __('Review the login plugins listed in Diagnostics. Deactivate a plugin, or keep it if you accept this limitation.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddress => __('If a new account is created right away, this shows that its email address was not registered on this website before.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskNewAccountShowsAddressRemedy => __('Turn off automatic account creation if your website must keep this information private.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskOpenTabAfterSignOut => __('A browser tab opened before logout can still display its contents until you reload it. You can no longer perform actions that require you to be logged in.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChange => __('If you switch to another organization (tenant), every account on this website must be linked again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskTenantChangeRemedy => __('Plan the switch and notify everyone who uses this website before you make the change.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskTenantAdministrator => __('An administrator of your organization at %1$s can access a linked account through email and password recovery, unless it uses two-factor authentication (2FA) or "passkey only".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, or the replacement for an unnamed service, "the sign-in service".
            UserMessage::RiskTenantAdministratorRemedy => __('Protect administrator accounts at %1$s with two-factor authentication (2FA) or "passkey only".', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskApproverRightsTaken => __('Admins can revoke each other\'s rights despite two-person approval. If no other admin can approve, the plugin turns it off and logging in again is enough for critical changes.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::RiskApproverRightsTakenRemedy => __('If you get an email saying two-person approval was turned off, check the administrators\' permissions. Turn it back on once another linked administrator can approve changes.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RiskPreviousClient => __('The previous client stays valid at %1$s until an administrator deletes it there. Until then, its secret still works, even if it was leaked, and the client counts toward your plan.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RiskPreviousClientRemedy => __('Delete the previous client in %1$s once the website works with the new one. The confirmation message shows the "Client ID of the previous client".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RiskProbeSignIn => __('The test login with a new client checks only your own account. If %1$s changes how it identifies an account, that account\'s link breaks, with or without the new client.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RiskProbeSignInRemedy => __('If an account can no longer log in correctly through %1$s, link it again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedManualCheck => __('After approving at %1$s, return here and choose "Check approval now".', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::GuidedApprovalHint => __('Can\'t reach the approval step at %1$s, or does the login page keep reloading? Check whether your contract is active in the Tuurio ID admin dashboard or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateNoteEntriesWaiting => __('Check “New accounts”, now used by the website\'s login page and registration form. Since one required approval, new accounts created through either now need approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateNoteEntriesStricter => __('Check “New accounts”, which now applies to the website\'s login page and registration form. New users who would have been approved automatically now need manual approval.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UpdateNoteEntriesRole => __('The website\'s login page or registration form no longer has a separate role setting for new accounts. Both now assign the role shown under “New accounts”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupHintPlanLimits => __('Once your organization (tenant) reaches its %1$s site limit, you can\'t add sites. At the active user limit, new users may be unable to log in until you change plans.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::SetupHintAvailability => __('%1$s commits to a set level of availability only in the Business and Enterprise plans.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffLockOffer => __('Deactivation locks affected accounts except yours and any you exclude. Someone who now controls an account’s email address could reset its password via “Lost your password?”', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SwitchOffNoLockNotice => __('Without the plugin, these accounts won\'t be locked. Anyone who controls an account\'s last saved email address can use "Lost your password?" to reset its password.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::LogoutAddressNotPublic => __('If %1$s can\'t reach the logout notification address, sessions may stay active. Ask your host to make it public or lower the limits in Settings → Security → Session length.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::CheckRegistrationHint => __('By default, users cannot create their own account in your organization at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product, Tuurio ID.
            UserMessage::NoticeSetupUnfinished => __('The setup of %1$s is not finished yet.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderStepHint => __('Businesses may have to include full sender details in emails by law. Which details are required depends on the country and business structure, and the plugin doesn\'t check this.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::SenderNotice => __('Your emails can now include full sender details, which may be legally required for businesses.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::BackendLockedOut => __('Locked out as an administrator? Here\'s how to log in again.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::EmergencyAccessWarning => __('An emergency access code is set in this website\'s configuration. Remove it as soon as you no longer need it.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::WaitingWarningOtherPerson => __('Someone else may now use this email address. Verify that the person requesting the link owns the existing account before you unlink it and link the pending login.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LinkConfirmOnlyIfRequested => __('Only link these accounts if you requested this yourself.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkBackendWarning => __('This account can access the admin area. Locking it in Tuurio ID doesn\'t remove its rights on this website, so remove them here if needed.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::UnlinkLastPathWarning => __('Please confirm that fewer accounts will be able to access the admin area after this. If you lose access, only emergency access can help.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::UnlinkSoleAdminWarning => __('Only one admin stays linked to %1$s, so two-person approval turns off and "Link another administrator" reopens. If locked out, you may need emergency access via the server.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::DeleteSoleAdminWarning => __('After deletion, only one administrator will stay linked to %1$s. Two-person approval turns off and the "Link another administrator" task in the "Security checklist" reopens.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::RightsSoleAdminWarning => __('After this change, only one administrator will stay linked to %1$s. Two-person approval turns off and the "Link another administrator" task in the "Security checklist" reopens.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::LastAccessPathWarning => __('After this change, no account can access the admin area anymore. Only emergency access could help then.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio. 2: An IP address or a network, inserted exactly as given, for example 192.0.2.1/32. 3: A date given as YYYY-MM-DD, for example 2026-10-13; it may be written as is usual in the language.
            UserMessage::DiagnosisLogoutUnreachable => __('Without logout notifications from %1$s, sessions may stay active here after logout, account lockout or deletion there. Allow %2$s (as of %3$s) in your firewall and check again if %1$s changes servers. Alternatively, lower the limits under Settings → Security → Session length.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the provider of the sign-in service, Tuurio.
            UserMessage::HandoverTenantOwnerText => __('Your %1$s organization\'s owner and admins control who can log in here by changing email addresses, locking accounts and appointing admins. Make sure you\'re one of them.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::DiagnosisIncidentsOpen => __('The plugin detected a service issue. Open Diagnostics to see what\'s affected and whether the notification email was sent.', 'tuurio-id-passkey-login-sso-2fa'),
            UserMessage::TenantChangePasskeyWarning => __('Activating your own domain in Tuurio ID deletes all passkeys in your organization. Tell users first that with "passkey only" they\'ll need account recovery to log in.', 'tuurio-id-passkey-login-sso-2fa'),
            default => throw new \InvalidArgumentException('The text is of another kind'),
        };
    }
}

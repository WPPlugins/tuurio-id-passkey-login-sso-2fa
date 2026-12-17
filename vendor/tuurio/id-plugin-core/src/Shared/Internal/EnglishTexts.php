<?php

/**
 * The English texts of the core, written from `texts/en.json`.
 *
 * Use cases UC-12 and UC-13. Requirements ANF-KERN-613 and ANF-KERN-706. Written by
 * `tools/scripts/generate-texts.php`; a test fails while it differs from the text file. Do not
 * edit it by hand: change `texts/en.json` and run the script.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Internal;

/**
 * Holds the English source text of every text of the core by its key.
 *
 * Example:
 *
 * ```php
 * $text = EnglishTexts::TEXTS['sign_in_cancelled'];
 * ```
 */
final class EnglishTexts
{
    /**
     * The texts by the value of their case of `UserMessage`.
     *
     * @var array<string, string>
     */
    public const TEXTS = ['sign_in_cancelled' => 'The login was not completed. Please try again.', 'sign_in_just_signed_out' => 'You were just logged out. Please wait 30 seconds, then log in again.', 'sign_in_expired' => 'This login is no longer valid. Please log in again.', 'sign_in_form_expired' => 'This login form has expired. Please click the button to log in with “%1$s” again.', 'sign_in_failed' => 'Your login could not be confirmed. Please try again.', 'sign_in_contact' => 'If you need help, please contact: %1$s', 'sign_in_not_set_up' => 'Logging in with “%1$s” isn\'t fully set up on this website yet. Please contact the site administrator.', 'sign_in_other_account' => 'Which account do you want to use?', 'sign_in_other_account_explain' => 'You\'re logged in to “%1$s” with an email address that differs from the one you entered.', 'label_email_entered' => 'Email address you entered', 'label_signed_in_as' => 'Logged in to “%1$s” as', 'sign_in_other_account_hint' => 'If this isn\'t your account, choose "Log in with a different account". You\'ll be asked to log in to “%1$s” again.', 'sign_in_other_account_continue' => 'Continue with %1$s', 'sign_in_other_account_switch' => 'Log in with a different account', 'tuurio_unreachable' => 'The login service is unavailable right now. Please try again later.', 'sign_in_not_possible' => 'You can\'t use this “%1$s” account to log in to this website. Please contact the site administrator.', 'no_new_accounts_here' => 'This shop is not accepting new customer accounts. If you already have an account here, please log in with it.', 'user_limit_reached' => 'You can\'t log in right now. Please try again later or contact the site administrator.', 'sign_in_paused' => 'Too many attempts. Please wait a few minutes and try again.', 'sign_in_unavailable' => 'Login is not set up on this website yet. Please try again later or contact the site administrator.', 'button_tenant' => 'Log in with “%1$s”', 'button_neutral' => 'Log in', 'sign_out_question' => 'Log out of “%1$s” too?', 'sign_out_heading' => 'You are logged out of this website', 'sign_out_consequence' => 'Log out of “%1$s”. Otherwise, others on this device may log in without entering anything here or on other sites that use the same service.', 'sign_out_confirmation_note' => 'This website can confirm that you are logged out of “%1$s” only after you return here. If you do not come back, open your account page at “%1$s” and log out there.', 'sign_out_yes' => 'Log out of “%1$s” too', 'sign_out_no' => 'Stay logged in to “%1$s”', 'sign_out_confirmed' => 'You are also logged out of “%1$s”.', 'sign_out_stayed_signed_in' => 'You are logged out of this website. You are still logged in to “%1$s”.', 'signed_out_of_website' => 'You are now logged out.', 'sign_out_not_confirmed' => 'You are logged out of this website, but your logout from “%1$s” could not be confirmed. To be safe, log out on your account page at “%1$s”.', 'sign_out_return_not_confirmed' => 'You are logged out of this website, but your logout from “%1$s” was not confirmed. To be safe, open %2$s and log out there.', 'sign_out_expired' => 'You\'re logged out here, but the option to log out of “%1$s” has expired. You can still log out on your account page at “%1$s”.', 'service_neutral' => 'the login service', 'service_sign_in_page' => 'login page "%1$s"', 'profile_box_connected' => 'Your account on this website is linked to your account at “%1$s”.', 'profile_box_email_note' => 'Change your email address at “%1$s”. This site can use the new one once verified and available, and you may need to confirm it here too.', 'profile_box_account_page' => 'Open your account page at %1$s', 'profile_box_deletion' => 'This deletes only your account here. You can also delete your “%1$s” account, but deleting it at “%1$s” means you can\'t log in here anymore.', 'hardening_sign_in' => 'Add a passkey at %1$s to log in with your fingerprint, face or device PIN. Also require passkeys or passkey-only login for your organization. Alternatively, require two-factor authentication (2FA) for your role.', 'hardening_recovery' => 'Set up account recovery at %1$s with a backup passkey or recovery contacts. You can reset your password unless passkeys alone are required.', 'hardening_emergency_access' => 'Read the emergency access guide in case you can no longer log in with %1$s. Emergency access requires access to this website\'s server.', 'hardening_further_admin' => 'Make sure another administrator is linked, so the website does not depend on a single account.', 'further_admin_fulfilled' => 'At least two administrator accounts of this website are linked to %1$s.', 'further_admin_open' => 'Only one administrator account here is linked to %1$s. If that administrator is unavailable, no one can approve logins or other requests.', 'further_admin_attention' => 'Another administrator linked to %1$s has not logged in for more than 30 days, but nothing was locked. Check whether they still have access.', 'further_admin_decided' => 'You confirmed that one person runs this website alone and knows how emergency access works. This task is done.', 'further_admin_full_rights' => 'Another administrator has full rights, including over your account.', 'further_admin_step_rights' => 'Give the person administrator rights.', 'further_admin_step_sign_in' => 'The user logs in with %1$s on this website\'s login page using the email address of their account on this website.', 'further_admin_step_approve' => 'A linked administrator approves the login under "Accounts and approvals" → "Login approvals".', 'further_admin_no_rights' => 'The plugin gives no rights and creates no account.', 'further_admin_system_means' => 'Admins can revoke each other\'s permissions or delete accounts. The plugin shows but can\'t stop these changes and counts accounts, not users.', 'further_admin_tenant' => 'Your organization in %1$s should also have a second administrator.', 'further_admin_alone' => 'Sole admin, emergency access available', 'further_admin_not_linked' => 'To link accounts, the user logs in with %1$s using the email address of their account on this website. A linked administrator must then approve the login under “Accounts and approvals” → “Login approvals”.', 'further_admin_label_administers' => 'Administrator of this website', 'further_admin_label_you' => 'You', 'further_admin_label_unseen' => 'No login with Tuurio ID in over 30 days', 'account_relocked_subject' => '%1$s: %2$s was locked again', 'account_relocked_body' => 'The account %2$s on your website %3$s was locked when the plugin was deactivated. Someone later unlocked it outside the plugin. The plugin locked it again because its email address has not been checked yet.

**What does this mean?** The account stays locked until an administrator unlocks it.

**What can you do?** Check the email address of %2$s. Then unlock the account on the plugin\'s deactivation page.

[Open the deactivation page](%4$s)

--

This email is sent at most once every 24 hours per account. You received it because you have access to the admin area of %1$s and your account is linked to Tuurio ID.', 'accounts_relocked_subject' => '%1$s: accounts locked again after reactivation', 'accounts_relocked_body' => 'The plugin was reactivated on your website %3$s. These accounts had been locked when the plugin was deactivated but were later unlocked:

- %2$s

The plugin locked them again because their email addresses have not been checked yet.

**What does this mean?** The accounts stay locked until an administrator unlocks them.

**What can you do?** Check the email addresses of these accounts. Then unlock them on the plugin\'s deactivation page.

[Open the deactivation page](%4$s)

--

The plugin sends one email for these accounts when it is reactivated, with at most one notification per account every 24 hours. You received it because you have access to the admin area of %1$s and your account is linked to Tuurio ID.', 'further_admin_unseen_subject' => '%1$s: %2$s has not logged in with Tuurio ID for over 30 days', 'further_admin_unseen_body' => 'Administrator %2$s on your website %3$s has not logged in with Tuurio ID since %4$s.

**What does this mean?** Nothing was locked or changed. The account keeps its permissions, its link to Tuurio ID and its ability to approve changes. If this administrator has lost access, fewer administrators may be available to manage your website.

**What can you do?** Ask this administrator whether they still have access. If necessary, unlink their account from Tuurio ID.

[Show linked administrators](%5$s)

--

The plugin sends this email once and sends no further reminder until the administrator logs in again. You received it because you have access to the admin area of %1$s and your account is linked to Tuurio ID.', 'four_eyes_switched_off' => 'The plugin turned off two-person approval because no other administrator linked to %1$s can approve changes here. Until you turn it back on, just log in again for critical changes.', 'four_eyes_switched_off_subject' => '%1$s: two-person approval was turned off', 'four_eyes_switched_off_body' => 'The plugin turned off two-person approval on your website %2$s because no other linked administrator can approve critical changes.

%4$s

**What does this mean?** Previously, critical changes required another administrator\'s approval. Now the administrator making a change only needs to log in again. All open requests are invalid. None of the requested changes were made.

**What can you do?** Link another administrator\'s account to Tuurio ID. Then turn two-person approval back on under Settings → Security. The plugin does not turn it back on automatically.

[Open the security settings](%3$s)

[Open "Security checklist"](%5$s)

--

The plugin sends this email whenever it turns off two-person approval. It notifies the eligible linked accounts on %1$s and, when possible, the account whose loss of access caused the change.', 'four_eyes_gone_account' => 'The account %1$s lost its access.', 'four_eyes_lapsed_hint' => 'A change you requested is no longer valid and was not made: %1$s. Please request it again.', 'four_eyes_fact_operations' => 'Critical changes take effect only after another administrator approves them. These include weaker settings, tenant domain changes and selecting “Remove all plugin data”. They also include linking a pending login to an account with admin area access or unlinking such an account.', 'four_eyes_fact_approvers' => 'Accounts that can approve your requests: %1$s (%2$s).', 'four_eyes_fact_no_approver' => 'No other account can approve your requests at the moment.', 'four_eyes_fact_first_decision' => 'If several accounts can approve, the first approval or rejection counts.', 'four_eyes_fact_switches_off' => 'If no other account can approve changes, the plugin turns off two-person approval and notifies the administrators.', 'four_eyes_fact_two_accounts' => 'With just two accounts, changes wait for the other administrator. If their account loses rights or is unlinked, two-person approval ends.', 'hardening_limits' => 'This site can\'t tell if you use a passkey at %1$s or have set up account recovery. It assumes you use the least secure login method.', 'own_link_start_button' => 'Link my account to %1$s', 'own_link_confirm_question' => 'Link this %1$s account to yours here?', 'own_link_warning' => 'After linking, your website password no longer works. If %1$s login fails, try recovery or ask another admin, then use emergency access if needed (server access required).', 'own_link_confirm_button' => 'Connect', 'own_link_cancel_button' => 'Cancel', 'own_link_completed' => 'Your account on this website is now linked to your account at “%1$s”. From now on, you log in to this website with “%1$s”.', 'own_link_cancelled' => 'Your account was not linked. Nothing was changed.', 'own_link_expired' => 'This confirmation is no longer valid. Please start linking again.', 'own_link_replaced' => 'You started a new login before finishing this one, so no accounts were linked. Continue with the latest login or start again.', 'own_link_not_assigned' => 'The plugin couldn\'t match your %1$s login to your request to link accounts, so nothing was linked. Start linking your accounts again.', 'own_link_confirmation_expired' => 'The five-minute window to confirm after logging in at %1$s has expired, so no accounts were linked. Please start again.', 'own_link_failed' => 'The plugin couldn\'t verify your login, so your accounts weren\'t linked. Log in with an account from the organization shown here.', 'own_link_state_changed' => 'Your account on this website or its permissions changed in the meantime, so nothing was linked. Please start again.', 'own_link_tuurio_account_taken' => 'This account at %1$s is already linked to another account on this website. An administrator can remove that link first.', 'own_link_not_available' => 'Another administrator account on this website is already linked to %1$s. That administrator can link more administrators.', 'own_link_not_allowed' => 'Only administrators of this website can link their own account.', 'own_link_already_linked' => 'Your account on this website is already linked to %1$s.', 'own_link_notice_subject' => '%1$s: you now log in through %2$s', 'own_link_notice_body' => 'Your account on %3$s is now linked to your account at “%4$s” (%2$s).

**What does this mean?** From now on, log in to %1$s with “%4$s”. Your previous website password no longer works for this account.

**Was this not you?** Contact the website owner immediately and ask them to unlink your account.', 'diagnosis_setup_incomplete' => 'To complete setup, link your administrator account to your account at %1$s. Until then, no one else can log in here with %1$s.', 'diagnosis_no_admin_connected' => 'No administrator account on this website is linked to %1$s. Please link an administrator account.', 'diagnosis_hardening_open' => 'Administrator accounts linked to %1$s: %2$s. Some items in the "Security checklist" are still open.', 'diagnosis_admin_connected' => 'Administrator accounts linked to %1$s: %2$s. No items in the "Security checklist" are open.', 'diagnosis_admin_long_unseen' => 'Administrator accounts linked to %1$s: %2$s. At least one has not logged in for a long time (see Linked accounts).', 'personal_data_kept_log' => 'This user\'s log entries are deleted after 90 days and email addresses after 30. The log shows account history in a security incident.', 'setup_title' => '%1$s - Setup', 'setup_menu' => 'Setup', 'setup_progress' => 'Step %1$s of %2$s', 'setup_step_consent' => 'Consent', 'setup_step_way' => 'Method', 'setup_step_connection' => 'Connection', 'setup_step_check' => 'Check', 'setup_step_own_account' => 'Your account', 'setup_step_limits' => 'Important notes', 'risks_heading' => 'Important notes', 'risks_confirm' => 'I have read this', 'risk_switch_off_opens_passwords' => 'Website passwords and "Lost your password?" work again for accounts that aren\'t locked. If an account has an old email address, whoever controls it now could log in.', 'risk_switch_off_opens_passwords_remedy' => 'Read the warning before you deactivate the plugin. Afterwards, check the email addresses of the accounts and delete accounts you no longer need.', 'risk_switch_off_opens_passwords_title' => 'Deactivating the plugin', 'risk_code_removed_past_the_plugin' => 'If you delete plugin files or data by hand outside the plugin\'s removal process, sessions started via %1$s may stay active. The “Lost your password?” link may work again.', 'risk_code_removed_past_the_plugin_remedy' => 'To replace the website\'s security keys or end its sessions, follow the steps for this case in the handbook.', 'risk_code_removed_past_the_plugin_title' => 'Deleting plugin files or data manually', 'risk_no_scheduler' => 'The regular checks run only when the website gets visits or the server runs a scheduled task. Without them, problems may only show up at the next visit.', 'risk_no_scheduler_remedy' => 'Ask your hosting provider to set up a scheduled task on the server.', 'risk_no_scheduler_title' => 'Regular checks need site activity', 'risk_other_sign_in_paths' => 'Another plugin may let users log in without %1$s if the Tuurio ID plugin cannot block that login method.', 'risk_other_sign_in_paths_remedy' => 'Review the login plugins listed in Diagnostics. Deactivate a plugin, or keep it if you accept this limitation.', 'risk_other_sign_in_paths_title' => 'Other ways to log in', 'risk_new_account_shows_address' => 'If a new account is created right away, this shows that its email address was not registered on this website before.', 'risk_new_account_shows_address_remedy' => 'Turn off automatic account creation if your website must keep this information private.', 'risk_new_account_shows_address_title' => 'Does signup show if an email is taken?', 'risk_open_tab_after_sign_out' => 'A browser tab opened before logout can still display its contents until you reload it. You can no longer perform actions that require you to be logged in.', 'risk_open_tab_after_sign_out_title' => 'Open browser tabs after logout', 'risk_tenant_change' => 'If you switch to another organization (tenant), every account on this website must be linked again.', 'risk_tenant_change_remedy' => 'Plan the switch and notify everyone who uses this website before you make the change.', 'risk_tenant_change_title' => 'Changing the organization (tenant)', 'risk_tenant_administrator' => 'An administrator of your organization at %1$s can access a linked account through email and password recovery, unless it uses two-factor authentication (2FA) or "passkey only".', 'risk_tenant_administrator_remedy' => 'Protect administrator accounts at %1$s with two-factor authentication (2FA) or "passkey only".', 'risk_tenant_administrator_title' => 'Administrators of your organization', 'risk_approver_rights_taken' => 'Admins can revoke each other\'s rights despite two-person approval. If no other admin can approve, the plugin turns it off and logging in again is enough for critical changes.', 'risk_approver_rights_taken_remedy' => 'If you get an email saying two-person approval was turned off, check the administrators\' permissions. Turn it back on once another linked administrator can approve changes.', 'risk_approver_rights_taken_title' => 'Two-person approval and admin rights', 'risk_previous_client' => 'The previous client stays valid at %1$s until an administrator deletes it there. Until then, its secret still works, even if it was leaked, and the client counts toward your plan.', 'risk_previous_client_remedy' => 'Delete the previous client in %1$s once the website works with the new one. The confirmation message shows the "Client ID of the previous client".', 'risk_previous_client_title' => 'The previous client after a change', 'risk_probe_sign_in' => 'The test login with a new client checks only your own account. If %1$s changes how it identifies an account, that account\'s link breaks, with or without the new client.', 'risk_probe_sign_in_remedy' => 'If an account can no longer log in correctly through %1$s, link it again.', 'risk_probe_sign_in_title' => 'What the new client\'s test login checks', 'risk_mail_subject' => '%1$s: %2$s', 'risk_mail_body' => 'The Tuurio ID plugin found a problem on your website %3$s that limits how well it can protect logins.

%2$s

- %8$s

**What does this mean?** %4$s

**What can you do?** %5$s

[Open Diagnostics](%7$s)

[Open "Important notes"](%6$s)

--

The plugin sends this email once while the problem persists. You received it because you have access to the admin area of %1$s.', 'risk_mail_unnamed' => 'Something you should know about logging in', 'risk_mail_read_more' => 'Open "Important notes" to read what this means and what you can do.', 'extension_mail_subject' => '%1$s: %2$s needs your decision', 'extension_mail_info_subject' => '%1$s: %2$s may affect login', 'extension_mail_body' => 'The Tuurio ID plugin detected a login conflict with %2$s on your website %3$s.

**What does this mean?** %4$s

**What can you do?** %5$s

[Review %2$s](%6$s)

The plugin has not deactivated anything automatically.

[All plugins that affect login](%7$s)

--

The plugin sends this email once for each type of conflict while it persists. You received it because you have access to the admin area of %1$s.', 'extension_mail_several_subject' => '%1$s: new plugins to check (%2$s)', 'extension_mail_several_body' => 'The Tuurio ID plugin detected login conflicts with the following plugins on your website %3$s (%2$s in total):

- %4$s

**What can you do?** Open each plugin\'s page under "Other plugins". Review the conflict and choose what to do.

[Open "Other plugins"](%5$s)

The plugin has not deactivated anything automatically.

--

The plugin sends one notification per type of conflict while it persists. Conflicts detected together are listed in one email. You received it because you have access to the admin area of %1$s.', 'sign_in_block_mail_subject' => '%1$s: %2$s blocks login with Tuurio ID', 'sign_in_block_mail_body' => '%2$s on your website %3$s has its own two-factor authentication (2FA) turned on.

**What does this mean?** While it is on, nobody can log in with Tuurio ID or link an account. Users who are already logged in stay logged in. Emergency access is still available. It requires access to the server to set a code in the website\'s configuration.

**What can you do?** Set up a second factor or a passkey in Tuurio ID, then turn off 2FA in the settings for %4$s. Alternatively, deactivate %4$s. A passkey lets you log in with your fingerprint, face or device PIN instead of a password.

[Open the plugin\'s page](%5$s)

[Open "Security checklist"](%6$s)

--

The plugin sends this email once per plugin while its 2FA blocks login. You received it because you have access to the admin area of %1$s.', 'page_layout_mail_subject' => '%1$s: a Tuurio ID page is shown in a simple layout', 'page_layout_mail_body' => 'On your website %2$s, a page of the Tuurio ID plugin couldn\'t use your theme\'s page template. The plugin showed the page in a simple layout instead. Login still works.

**What does this mean?** Another plugin or the theme replaces the title or content in that template. Diagnostics shows which template it is.

**What can you do?** Check the plugins and the theme that change this template. If you can\'t find the cause, write to %4$s.

[Open Diagnostics](%3$s)

--

The plugin sends this email once per cause. You received it because you have access to the admin area of %1$s.', 'session_store_mail_subject' => '%1$s: Tuurio ID was deactivated', 'session_store_mail_body' => 'On your website %2$s, %3$s stores login sessions instead of the website. The Tuurio ID plugin can\'t start or end these sessions safely, so it deactivated itself.

**What does this mean?** Login with Tuurio ID is off. Everyone logs in with their password again, and resetting a forgotten password works again. Settings and linked accounts are kept.

**What can you do?**

- If you want to keep Tuurio ID, turn off session storage in %3$s or deactivate that plugin. Then activate Tuurio ID again. This only works once sessions are no longer stored elsewhere.
- If you want to continue without Tuurio ID, you don\'t need to do anything. You can delete the plugin later.

If you need help, write to %4$s.

--

The plugin sends this email once per cause. You received it because you have access to the admin area of %1$s.', 'extension_version_mail_subject' => '%1$s: %2$s has not been tested yet', 'extension_version_mail_body' => '%4$s

**What does this mean?** Login with Tuurio ID on your website %3$s is still enabled. %2$s has not been tested with Tuurio ID yet. Nothing was deactivated.

**What can you do?** Review the options by %5$s. Choose "I\'ll deactivate the other plugin", "I\'ll deactivate Tuurio ID" or "Keep both running". If you keep both running, read and confirm the warning first.

[Review the options for %2$s](%6$s)

[All plugins that affect login](%7$s)

--

This email is sent once per plugin and version. You received it because you have access to the admin area of %1$s.', 'extension_version_installed' => '%1$s version %2$s is installed. Tuurio ID has tested it up to version %3$s.', 'extension_version_unreadable' => 'The installed version of %1$s cannot be detected. Tuurio ID has tested it up to version %2$s.', 'extension_version_reminder_subject' => '%1$s: reminder to decide about %2$s', 'extension_version_reminder_body' => 'The deadline to review %2$s on your website %3$s was %4$s.

%5$s

**What does this mean?** Nothing was deactivated. The notice remains in the admin area.

**What can you do?** Open the plugin\'s page and choose "I\'ll deactivate the other plugin", "I\'ll deactivate Tuurio ID" or "Keep both running". If you keep both running, read and confirm the warning first.

[Review the options for %2$s](%6$s)

[All plugins that affect login](%7$s)

--

This reminder is sent once a week until you decide or Tuurio ID approves the version. You received it because you have access to the admin area of %1$s.', 'setup_back' => 'Back', 'setup_continue' => 'Continue', 'setup_later' => 'Set up later', 'setup_later_note' => 'Nothing is lost. You can continue under %1$s.', 'setup_consent_heading' => 'Connect your website to %1$s', 'setup_consent_meaning' => 'With this connection, visitors log in to your website with %1$s. %2$s processes the login data on your behalf, in the EU.', 'setup_next_heading' => 'What happens next?', 'setup_next_consent' => 'You agree to the connection.', 'setup_next_way' => 'You choose how to connect.', 'setup_next_register' => 'You register this website with %1$s using guided or manual setup.', 'setup_next_check' => 'The plugin checks the connection.', 'setup_next_own_account' => 'You link your own account.', 'setup_next_limits' => 'You read the important notes.', 'setup_consent_checkbox' => 'I agree to connect this website to %1$s.', 'setup_no_contact_before_consent' => 'Until you agree, the plugin does not connect to anything outside this website.', 'setup_expired' => 'This page was open too long or changed in the meantime, so nothing was saved. Please enter your details again.', 'setup_save_failed' => 'Your changes could not be saved. Please try again.', 'setup_completed' => 'Setup is complete.', 'setup_prerequisites_missing' => 'Setup cannot be completed yet. This page shows what is missing.', 'setup_way_heading' => 'How do you want to connect this website?', 'setup_way_manual' => 'For manual setup, use an application (client) you created at %1$s for this site only. Enter the Tenant domain, Client ID and Client secret.', 'setup_way_guided' => 'In guided setup, log in or register at %1$s. Then %1$s automatically creates an application (client) for this site in your organization.', 'guided_addresses_heading' => 'Check the addresses to register at %1$s', 'guided_approve_addresses' => 'Confirm addresses and continue to %1$s', 'guided_waiting_approval' => 'Approve the connection on the %1$s page, then come back here.', 'guided_open_approval' => 'Open approval page at %1$s', 'guided_waiting_confirmation' => 'An administrator who manages clients in %1$s must first approve registering this website and its addresses. Open the approval page below.', 'guided_open_confirmation' => 'Open approval page at %1$s', 'guided_check_now' => 'Check approval now', 'guided_manual_check' => 'After approving at %1$s, return here and choose "Check approval now".', 'guided_still_waiting' => 'Approval has not arrived yet. Please complete the approval at %1$s.', 'guided_try_again' => '%1$s could not be reached, but nothing is lost. Please check again in a moment.', 'guided_wait' => 'Please wait a few seconds before checking again.', 'guided_cancel' => 'Cancel guided setup', 'guided_cancelled' => 'Guided setup was canceled, and nothing was saved. You can start again.', 'guided_expired' => 'The confirmation timed out, and nothing was saved. Start the guided setup again or connect manually.', 'guided_failed' => 'Guided setup could not be completed, so nothing was saved. Please start again or connect manually.', 'guided_no_contract' => 'Setup failed because your organization has no active contract or has reached its website limit. Check your plan in the %1$s admin dashboard.', 'guided_no_permission' => 'Your %1$s account can\'t add sites or your plan doesn\'t include guided setup. Ask your organization\'s administrator or connect manually.', 'guided_approval_hint' => 'Can\'t reach the approval step at %1$s, or does the login page keep reloading? Check whether your contract is active in the Tuurio ID admin dashboard or connect manually.', 'guided_connected' => '%1$s created the application (client) for this website. The website is now connected.', 'guided_connected_replaced' => 'This site uses a new %1$s client. To stop logout notifications from the old client, delete it under “Clients” in the %1$s admin dashboard.', 'client_renewal_offer' => 'Guided setup can create a new client in the same organization at %1$s and switch this site to it. All account links and settings are kept.', 'client_renewal_no_tenant_id' => 'Guided setup gets the organization ID (tenant ID) when a linked admin logs in via %1$s. Until then, enter a new Client ID and Client secret.', 'client_renewal_not_linked' => 'Only admins linked to this organization at %1$s can do this. Link your account first or manually enter a new Client ID and Client secret.', 'client_renewal_no_protection' => 'This site can\'t store a Client secret securely or switch clients, so nothing changed. Delete any client listed below at %1$s.', 'client_renewal_other_domain' => 'You chose a different tenant domain at %1$s, so nothing changed. Check both domains below and try again with this site\'s organization.', 'client_renewal_other_tenant' => 'You chose an organization with a different ID at %1$s, so nothing changed. Check both IDs below and try again with this site\'s organization.', 'client_renewal_created_other_tenant' => '%1$s created the new client in another organization, so the website keeps its current client. Delete the new one at %1$s with the IDs below.', 'client_renewal_rejected' => '%1$s rejected the new client\'s credentials, so the website keeps its current client. Delete the new one at %1$s using the Client ID below.', 'client_renewal_probe' => 'When you switch, you log in once at %1$s so the website can test the new client. This usually happens automatically.', 'client_renewal_probe_failed' => 'The test login failed or showed a different account or organization, so nothing changed. Delete the new client at %1$s using the IDs below.', 'client_renewal_probe_missing' => 'The login through the new client was not completed, so nothing was changed. Delete the new client at %1$s using the Client ID below.', 'client_renewal_changed' => 'The credentials changed during setup, so the website did not switch clients. Delete the new client at %1$s using the Client ID below.', 'client_renewal_not_taken' => 'The website could not switch to the new client and keeps its current client. Delete the new client at %1$s using the Client ID below.', 'client_renewal_unclear' => '%1$s did not respond, so the website keeps its current client. If this attempt created a new client at %1$s, delete it there.', 'client_renewal_done' => 'The website now uses the new client, with all linked accounts and settings. You can delete the previous client at %1$s at any time.', 'client_renewal_cancelled' => 'The website keeps using the current client. To remove the new client, go to %1$s and delete the client with the Client ID shown below.', 'client_renewal_stored_value' => 'Saved on this website', 'client_renewal_reported_value' => 'Reported by %1$s', 'client_renewal_new_client_id' => 'Client ID of the new client', 'client_renewal_previous_client_id' => 'Client ID of the previous client', 'client_renewal_title' => 'New client in the same organization', 'client_renewal_start' => 'Create a new client', 'client_renewal_probe_button' => 'Switch to the new client', 'client_renewal_probe_title' => 'Switch to the new client?', 'client_renewal_keep_current' => 'Keep the current client', 'client_renewal_probe_otherwise' => 'If you don\'t choose within 30 minutes, the website keeps using the current client.', 'update_note_entries_title' => 'New account settings after the update', 'update_note_entries_waiting' => 'Check “New accounts”, now used by the website\'s login page and registration form. Since one required approval, new accounts created through either now need approval.', 'update_note_entries_stricter' => 'Check “New accounts”, which now applies to the website\'s login page and registration form. New users who would have been approved automatically now need manual approval.', 'update_note_entries_role' => 'The website\'s login page or registration form no longer has a separate role setting for new accounts. Both now assign the role shown under “New accounts”.', 'update_note_entries_done' => 'Got it', 'guided_unsupported' => 'Guided setup is not available for this website right now. Please connect manually.', 'guided_too_many_addresses' => 'This installation has more website addresses than guided setup can register at %1$s. Please connect manually.', 'guided_shared_host' => 'Guided setup registers one address per domain, but several sites here share a domain. Connect manually and add all listed addresses at %1$s.', 'guided_addresses_changed' => 'This website\'s addresses changed in the meantime. Please check them and confirm them again.', 'setup_hint_plan_limits' => 'Once your organization (tenant) reaches its %1$s site limit, you can\'t add sites. At the active user limit, new users may be unable to log in until you change plans.', 'setup_hint_availability' => '%1$s commits to a set level of availability only in the Business and Enterprise plans.', 'setup_hint_plan_name' => 'Your plan', 'php_version_too_old' => 'The plugin requires PHP 8.2 or later. Ask your hosting provider to update PHP before you activate or update the plugin.', 'update_failed' => 'The update couldn\'t convert the plugin data, so nothing was changed and emergency access still works. Reinstall the previous version.', 'switch_off_what_applies' => 'Deactivation stops %1$s logins. Unlocked accounts need their website password, and users relying on %1$s alone may lose access.', 'switch_off_lock_offer' => 'Deactivation locks affected accounts except yours and any you exclude. Someone who now controls an account’s email address could reset its password via “Lost your password?”', 'switch_off_no_lock_notice' => 'Without the plugin, these accounts won\'t be locked. Anyone who controls an account\'s last saved email address can use "Lost your password?" to reset its password.', 'switch_off_own_access_missing' => 'Your account here has no email address, so "Lost your password?" may fail after plugin deactivation. Set a password or email address first.', 'switch_off_list_changed' => 'The account list changed after you opened this page, so the plugin didn\'t apply your changes. Please review the list again.', 'switch_off_lock_failed' => 'Not every account could be locked, so the plugin was not deactivated. Please try again.', 'switched_off_subject' => '%1$s: login with Tuurio ID has been turned off', 'switched_off_body' => 'The Tuurio ID plugin was deactivated or removed, or its data was deleted on your website %2$s. All sessions started through Tuurio ID have ended.

%4$s

- %3$s
- %5$s

**What does this mean?** The website handles login itself again. Locked accounts remain locked. Your website is still registered with Tuurio ID.

**What can you do?** Choose the option that applies to you:

- To keep using Tuurio ID, reactivate the plugin or set it up again if its data was deleted.
- To stop using Tuurio ID on this website, delete the website\'s application (client) in the Tuurio ID admin dashboard. The client is the entry for your website there.
- %6$s

--

This email is sent when login with Tuurio ID is turned off. You received it because you have access to the admin area of %1$s.', 'switched_off_body_link' => 'The Tuurio ID plugin was deactivated or removed, or its data was deleted on your website %2$s. All sessions started through Tuurio ID have ended.

%4$s

- %3$s
- %5$s

**What does this mean?** The website handles login itself again. Locked accounts remain locked. Your website is still registered with Tuurio ID.

**What can you do?** Choose the option that applies to you:

- To keep using Tuurio ID, reactivate the plugin or set it up again if its data was deleted.
- To stop using Tuurio ID on this website, delete the website\'s application (client) under [Clients](%7$s) in the Tuurio ID admin dashboard. The client is the entry for your website there.
- %6$s

--

This email is sent when login with Tuurio ID is turned off. You received it because you have access to the admin area of %1$s.', 'switched_off_accounts' => 'Accounts linked to Tuurio ID: %1$s.', 'switched_off_no_accounts' => 'No account was linked to Tuurio ID.', 'switched_off_more_accounts' => 'and %1$s more accounts', 'switched_off_locked' => 'Some accounts were locked when the plugin was deactivated. Unlock an account only after you have checked its email address.', 'removed_still_at_tuurio' => 'All plugin data was removed, but the site is still registered at %1$s. You can delete its application (client) in the admin dashboard there.', 'removal_failed' => 'The plugin data could not be removed completely. Please try again, or delete the data manually as described in the documentation.', 'locked_at_switch_off' => 'Accounts locked on plugin deactivation', 'unlock_after_check' => 'Unlock after checking the email address', 'account_unlocked' => 'The account was unlocked.', 'setting_auto_link' => 'Automatically link accounts without access to the admin area', 'setting_auto_link_effect' => 'At first login, users without admin area access can confirm the link by email. Their email verified at %1$s must match exactly one account on this site, and that account must not be linked yet. Unverified addresses and pending links need administrator approval.', 'setting_auto_create' => 'Create new accounts automatically', 'setting_auto_create_effect' => 'New users logging in with %1$s get an account with the default role. They need approval if no suitable role exists or the form requires it.', 'setting_default_role' => 'Role for new accounts', 'setting_default_role_effect' => 'New accounts get this role. Only roles without access to the admin area can be chosen.', 'settings_entries_heading' => 'Settings for each form', 'setting_entry_auto_create' => 'New accounts', 'setting_entry_auto_create_effect' => 'Decides whether a user who logs in here for the first time gets an account right away or waits for an administrator.', 'setting_entry_role' => 'Role for new accounts from this form', 'setting_entry_role_effect' => 'Accounts created from here get this role. Only roles without access to the admin area can be chosen.', 'setting_entry_role_by_extension' => 'The plugin that provides this form creates the account and sets its role itself.', 'setting_entry_no_protection' => 'Any form with automatic approval lets users skip review. To review all new users, set every form to "Require approval for new users".', 'setting_entry_follow_area' => 'Same as the rest of this website', 'setting_entry_preset_admit' => 'Use form default (automatic approval)', 'setting_entry_preset_wait' => 'Use form default (manual approval)', 'setting_entry_preset_role' => 'Use form default', 'setting_entry_admit' => 'Approve new users automatically', 'setting_entry_wait' => 'Require approval for new users', 'setting_four_eyes' => 'Two-person approval', 'setting_value_on' => 'on', 'setting_value_off' => 'off', 'setting_four_eyes_effect' => 'Critical changes, like weakening these settings or removing the plugin, take effect only after another linked administrator approves them.', 'setting_four_eyes_suggested' => 'A second administrator is now linked. We recommend turning on two-person approval.', 'setting_password_login' => 'Log in with website password (for accounts not linked to Tuurio ID)', 'setting_password_login_effect' => 'Accounts that are not linked to %1$s can still log in with their website password. Linked accounts always log in with %1$s.', 'setting_max_without_backend' => 'Maximum time logged in, accounts without access to the admin area (seconds)', 'setting_idle_without_backend' => 'Enter the seconds of inactivity before users without access to the admin area are logged out. Leave this field blank for no limit.', 'setting_max_with_backend' => 'Maximum time logged in, accounts with access to the admin area (seconds)', 'setting_idle_with_backend' => 'Log out after inactivity, accounts with access to the admin area (seconds)', 'setting_session_effect' => 'These limits set how long users can stay logged in here with Tuurio ID. You can shorten them or raise them up to the default values.', 'setting_trusted_proxies' => 'Proxy servers in front of this website (IP addresses)', 'setting_trusted_proxies_effect' => 'The plugin trusts visitor IP addresses from another server only if it is listed here. Leave empty unless your hosting provider uses a proxy.', 'setting_waiting_room_limit' => 'Hourly limit for new pending logins', 'setting_waiting_room_limit_effect' => 'Above this number, new logins awaiting approval are rejected for the rest of the hour, so the list cannot overflow.', 'setting_contact' => 'Contact for users who need help', 'setting_contact_effect' => 'Enter an email address or a web page where users can get help if they cannot log in or link their account.', 'settings_saved' => 'Settings saved.', 'settings_invalid' => 'Some entries are not valid, so nothing was saved. Please check the marked fields.', 'settings_import_invalid' => 'This file is not a settings file from this plugin, or it contains entries that are not settings. Nothing was imported.', 'setup_manual_heading' => 'Connect manually', 'setup_manual_open_clients' => 'In the %1$s admin dashboard, open "OAuth2 client applications" and choose "Create new client".', 'setup_manual_enter_addresses' => 'Enter every address below there exactly as shown.', 'setup_manual_copy_access_data' => 'Copy the Client ID and Client secret of the new client into the fields below.', 'address_login_return' => 'Login return address', 'address_logout_return' => 'Logout return address', 'address_logout_notification' => 'Logout notification address', 'addresses_explanation' => '%1$s sends visitors back to a return address after they log in or out. It sends logout notifications to the logout notification address.', 'addresses_at_service' => 'Addresses at %1$s', 'copy_button' => 'Copy', 'copy_done' => 'Copied', 'logout_address_not_public' => 'If %1$s can\'t reach the logout notification address, sessions may stay active. Ask your host to make it public or lower the limits in Settings → Security → Session length.', 'field_tenant_domain' => 'Tenant domain', 'field_tenant_domain_help' => 'Use the domain in your address bar while logged in to %1$s, such as yourname.id.tuurio.com or login.example.com. It is not the client name.', 'field_tenant_domain_example' => 'yourname.id.tuurio.com', 'field_client_id' => 'Client ID (as shown in %1$s)', 'field_client_secret' => 'Client secret', 'field_client_secret_help' => 'In %1$s under "Show client secret". After you save it here, it is never shown again.', 'save_and_check' => 'Save and check', 'field_required' => 'Please fill in this field.', 'field_invalid' => 'This entry contains characters that are not allowed. Please copy it again from %1$s.', 'check_heading' => 'Checking the connection', 'check_reachable' => '%1$s can be reached at this address', 'check_tenant' => 'Address belongs to this organization', 'check_signing_key' => 'Signing key available (the website uses it to verify logins from %1$s)', 'check_main_domain' => 'This is the general %1$s address. Please enter your tenant domain.', 'check_issuer_mismatch' => 'This address does not belong to your organization. Enter the exact address you use to log in to %1$s.', 'check_no_key' => '%1$s has no usable signing key here, so logins can\'t be verified. Try again later and contact %1$s support if the problem persists.', 'check_other_tenant' => 'These credentials are for another organization. To switch, select "Remove all plugin data", repeat setup and restore all account links.', 'setup_tenant_fixed' => 'This site is connected, so you can\'t edit the tenant domain here. Add a client in the same organization or change the domain in settings.', 'check_tenant_format' => 'This is not a valid tenant domain. Enter it without "https://", using only letters, numbers, dots and hyphens, like yourname.id.tuurio.com.', 'check_no_tenant' => 'The plugin couldn\'t find a %1$s organization at this address. Check the tenant domain and, if it\'s correct, try again later.', 'check_again' => 'Check again', 'check_registration_hint' => 'By default, users cannot create their own account in your organization at %1$s.', 'status_ok' => 'OK', 'status_notice' => 'Notice', 'status_error' => 'Error', 'status_not_checked' => 'Not checked', 'settings_title' => '%1$s - Settings', 'settings_menu' => 'Settings', 'settings_tab_connection' => 'Connection', 'settings_tab_my_account' => 'Security checklist', 'settings_connected_tenant' => 'This website is connected to the organization at %1$s.', 'settings_tenant_domain_note' => 'The address where you log in to %1$s.', 'label_client_id' => 'Client ID', 'settings_client_id_note' => 'The ID of this website in %1$s.', 'settings_client_secret_note' => 'The secret that proves the identity of this website. It is never shown again.', 'secret_saved' => 'saved', 'enter_new_access_data' => 'Enter new client credentials', 'open_tenant_admin' => 'Open the %1$s admin dashboard', 'own_account_intro' => 'First, link your administrator account here to your account at %1$s. Until then, no one else can log in to this website with %1$s.', 'account_on_this_website' => 'Account on this website', 'account_at_service' => 'Account at %1$s', 'label_name' => 'Name', 'label_display_name' => 'Display name', 'label_website' => 'Website', 'label_website_address' => 'Website address', 'label_email' => 'Email address', 'label_email_at_service' => 'Email address at %1$s', 'label_tenant' => 'Organization (tenant)', 'own_link_other_account' => 'Log in with a different account at %1$s', 'hardening_heading' => 'Keep your account secure', 'hardening_mark_done' => 'Mark as done', 'hardening_mark_open' => 'Mark as not done', 'sign_in_or' => 'or', 'sign_in_continue' => 'Continue', 'sign_in_email_hint' => 'Enter your email address to continue logging in.', 'sign_in_direct_hint' => 'Do you use %1$s to log in?', 'sign_in_new_window' => 'Log in again with “%1$s” in a new window. This window and your work will stay open.', 'sign_in_new_window_button' => 'Continue in a new window', 'sign_in_window_done' => 'You are logged in. You can close this window and continue in the first one.', 'sign_in_lost_access' => 'Having trouble logging in? Use account recovery at “%1$s” or contact the site administrator.', 'sign_out_button' => 'Log out', 'sign_out_fallback_button' => 'Log out of “%1$s”', 'sign_out_home' => 'Back to the home page', 'notice_setup_unfinished' => 'The setup of %1$s is not finished yet.', 'notice_continue_setup' => 'Continue setup', 'diagnosis_title' => '%1$s - Diagnostics', 'check_title_discovery' => 'Connection to %1$s', 'check_title_key_set' => 'Signing keys of %1$s', 'check_title_certificate' => 'Certificate of %1$s', 'check_title_logout_address' => 'Logout notifications from %1$s', 'check_title_admin_connected' => 'Linked administrator', 'check_title_emergency_access' => 'Emergency access', 'check_title_refusals' => 'Rejected logins', 'check_title_pending' => 'Pending logins, links to absent accounts', 'check_title_versions' => 'Plugin version', 'check_title_test_sign_in' => 'Test login', 'check_title_registered_addresses' => 'Addresses registered at %1$s', 'check_title_credentials' => 'Client credentials at %1$s', 'check_title_test_mail' => 'Test email', 'check_title_return_address' => 'Return address of this website', 'check_title_clock' => 'Server time', 'check_title_incidents' => 'Login and security issues', 'check_title_profile' => 'Names of new accounts', 'setting_mail_site_name' => 'Website name in emails', 'setting_mail_site_name_effect' => 'Shown at the top of every email from the plugin. If empty, the website name is used.', 'setting_mail_logo' => 'Logo in emails', 'setting_mail_logo_effect' => 'Choose a PNG or JPEG up to 100 KB from the media library or leave blank for no logo. Emails include the logo and never load it remotely.', 'setting_mail_color' => 'Accent color for emails', 'setting_mail_color_effect' => 'Choose a color for the top bar and button. The plugin uses a neutral color if you leave this blank or white text is hard to read on it.', 'setting_mail_footer' => 'Sender details', 'setting_mail_footer_effect' => 'Enter sender details for the end of each email, such as Example Ltd, contact@%1$s. Leave blank to show the site name and address.', 'setting_mail_imprint' => 'Legal notice address (optional)', 'setting_mail_imprint_effect' => 'A page on this website. It appears as the "Legal notice" link at the end of every email.', 'imprint_not_own_site' => 'This address is not a page on this website. Enter an address that starts with %1$s.', 'setting_mail_sender_none' => 'I don\'t need sender details', 'setting_mail_sender_none_effect' => 'Select this if you don\'t need sender details, for example on a private website. The reminder then disappears from the Tuurio ID dashboard.', 'sender_step_title' => 'Sender of your emails', 'sender_step_intro' => 'The plugin sends emails in your website\'s name, for example to new users and administrators. Each email ends by saying who sent it.', 'sender_step_hint' => 'Businesses may have to include full sender details in emails by law. Which details are required depends on the country and business structure, and the plugin doesn\'t check this.', 'sender_step_example' => 'For example, Example Ltd, 1 Example Street, Example Town · Directors: Anna Example · Registered in England, no. 1234567 · contact@%1$s', 'sender_preview' => 'This is how every email ends', 'sender_save' => 'Save and continue', 'sender_later' => 'Do this later', 'sender_open_title' => 'Sender details for emails are missing', 'sender_open_text' => 'Your emails show only the website\'s name and address as the sender.', 'sender_open_button' => 'Enter sender details', 'sender_notice' => 'Your emails can now include full sender details, which may be legally required for businesses.', 'mail_button' => 'Open the link', 'mail_copy_link' => 'If a link does not work, copy its address into your browser:', 'mail_imprint' => 'Legal notice', 'mail_footer_default' => 'This message comes from %1$s (%2$s).', 'was_this_not_you' => 'Was this not you?', 'what_you_can_do' => 'What can you do?', 'what_this_means' => 'What does this mean?', 'check_title_logout_audience' => 'Logout notifications for other clients', 'diagnosis_logout_other_client' => 'A logout notification for another client of your organization arrived here. Check which clients at Tuurio ID use this website\'s addresses.', 'diagnosis_logout_other_client_none' => 'The log has no logout notifications meant for another client. This doesn\'t confirm that your website receives logout notifications.', 'check_title_failed' => 'Check could not run', 'diagnosis_menu' => 'Diagnostics', 'backend_locked_out' => 'Locked out as an administrator? Here\'s how to log in again.', 'emergency_access_title' => '%1$s - Emergency access', 'emergency_access_intro' => 'Enter the code from the configuration and the username or email address of an account with admin area access. The code works only once.', 'emergency_access_code_label' => 'Emergency access code', 'emergency_access_account_label' => 'Username or email address', 'emergency_access_button' => 'Log in with emergency access', 'emergency_access_refused' => 'The emergency access code or the account was not accepted. All attempts are reported to the administrators of this website.', 'emergency_access_closed' => 'Emergency access is not open. Someone with access to the server must set a new code in this website\'s configuration.', 'emergency_access_failed' => 'Emergency access could not log you in, and the code has been used up. Someone with access to the server needs to set a new code.', 'emergency_access_signed_in' => 'Emergency access lasts up to an hour. Select "Link my account to %1$s again" and review the "Security checklist". Then remove the emergency access code from the configuration file.', 'emergency_access_warning' => 'An emergency access code is set in this website\'s configuration. Remove it as soon as you no longer need it.', 'emergency_access_unacceptable' => 'Emergency access stays off because its code isn\'t secure enough. Use the command in the emergency access guide to create a new code.', 'emergency_access_used_subject' => '%1$s: someone logged in with emergency access', 'emergency_access_used_body' => '%2$s logged in to your website %3$s with emergency access.

**What does this mean?** This login requires a code from your website\'s configuration file on the server.

**What can you do?** If nobody on your team planned this login, remove the code from the configuration file immediately. Check the administrator accounts as well.

[Open the account %2$s](%4$s)

[Read how emergency access works](%5$s)

--

This email is sent once per code. You received it because you have access to the admin area of %1$s.', 'emergency_access_failed_subject' => '%1$s: a login with emergency access failed', 'emergency_access_failed_body' => 'Someone tried to log in to your website %2$s with emergency access. They entered an incorrect code or tried to use an account that isn\'t eligible for emergency access.

%4$s

**What does this mean?** Emergency access lets you log in with a code from your website\'s configuration file on the server. After %3$s failed attempts, emergency access is disabled until someone changes the code in that file.

**What can you do?** If nobody on your team set up emergency access, remove the code from the configuration file.

[Read how emergency access works](%5$s)

--

This email is sent once per failed attempt. You received it because you have access to the admin area of %1$s.', 'emergency_access_attempts' => 'This was failed attempt %1$s of %2$s.', 'critical_operation_sign_in_again' => 'Log in to %1$s again to confirm your identity. If another administrator must approve the change, it takes effect only with that approval.', 'critical_operation_done' => 'Done. The change has been made.', 'critical_operation_not_allowed' => 'Your account is not allowed to make this change. Nothing was changed.', 'critical_operation_needs_link' => 'You can\'t make this change until you link your account on this website to %1$s. Nothing was changed.', 'critical_operation_expired' => 'Your login confirmation is no longer valid, so nothing was changed. Please start again.', 'critical_operation_other_person' => 'You logged in at %1$s with a different account than the one linked to your account on this website. Nothing was changed.', 'critical_operation_cancelled' => 'The login was not completed. Nothing was changed.', 'critical_operation_state_changed' => 'Something changed in the meantime, so your change was not made. Please check and start again.', 'critical_operation_failed' => 'The change could not be completed. Please check the current status and try again.', 'four_eyes_waiting' => 'This change needs approval from a second administrator and has not been made yet. The request expires after 48 hours.', 'four_eyes_request_open' => 'There is already an open request for this, so nothing was changed. Wait for a decision or withdraw the request.', 'four_eyes_request_subject' => '%1$s: %2$s asks for your approval', 'four_eyes_request_body' => '%2$s requested a change to your website %3$s.

Requested change: %4$s.

**What does this mean?** Two-person approval is on. The plugin can make this change only after another administrator approves it.

**What can you do?** Review the requested change carefully. Approve or reject it within 48 hours of the request. After that, the request expires.

[Open "Two-person approvals"](%5$s)

--

This email is sent once per request to the other linked administrators responsible for this change on %1$s.', 'four_eyes_done_body' => '%4$s approved the requested change to your website %3$s. The plugin made the change exactly as requested.

Requested change: %2$s.

**What does this mean?** The change is now in effect.

**What can you do?** You don\'t need to do anything.

[Open "Two-person approvals"](%5$s)

--

This email is sent once per request to the administrators who requested and approved the change on %1$s.', 'four_eyes_done_subject' => '%1$s: the requested change was made', 'four_eyes_not_done_body' => '%4$s approved the requested change to your website %3$s, but the plugin couldn\'t complete it. Something changed in the meantime, or one of the steps failed.

Requested change: %2$s.

**What does this mean?** The plugin may have made only part of the change or none of it.

**What can you do?** Check which parts of the requested change are in effect on your website.

[Open "Two-person approvals"](%5$s)

--

This email is sent once per request to the administrators who requested and approved the change on %1$s.', 'four_eyes_not_done_subject' => '%1$s: the approved change was not completed', 'four_eyes_rejected_body' => '%4$s rejected the requested change to your website %3$s.

Requested change: %2$s.

**What does this mean?** Nothing was changed.

**What can you do?** You don\'t need to do anything. Request the change again only if you still need it.

[Open "Two-person approvals"](%5$s)

--

This email is sent once per request to the administrators who requested and rejected the change on %1$s.', 'four_eyes_rejected_subject' => '%1$s: the requested change was rejected', 'four_eyes_lapsed_body' => 'Your request to change your website %3$s is no longer valid.

%4$s

Requested change: %2$s.

**What does this mean?** Nothing was changed.

**What can you do?** Request the change again if you still need it.

[Open "Two-person approvals"](%5$s)

--

This email is sent once per request, only to the administrator who requested the change on %1$s.', 'four_eyes_lapsed_subject' => '%1$s: your change request is no longer valid', 'four_eyes_lapsed_expired' => 'No one decided within 48 hours.', 'four_eyes_lapsed_withdrawn' => 'It was withdrawn.', 'four_eyes_lapsed_switched_off' => 'Two-person approval was turned off or restarted.', 'four_eyes_lapsed_access' => 'You may lack permissions, your link may have changed or been removed, or you may be logged out of Tuurio ID. There may also be no other administrator who can approve your request.', 'four_eyes_rejected' => 'The request was rejected. Nothing was changed.', 'four_eyes_withdrawn' => 'The request was withdrawn. Nothing was changed.', 'four_eyes_expired' => 'This request is no longer valid. Nothing was changed.', 'four_eyes_not_allowed' => 'You cannot decide on this request, so nothing was changed. Another administrator with a different account at %1$s must decide.', 'four_eyes_approve_button' => 'Approve', 'four_eyes_reject_button' => 'Reject', 'four_eyes_withdraw_button' => 'Withdraw', 'settings_own_account_not_linked' => 'You can turn off password login only after you link your own account to %1$s, so you can still log in. Nothing was changed.', 'settings_weaken_summary' => 'Weaken protection settings: %1$s.', 'settings_weakened_subject' => '%1$s: %2$s weakened the security settings', 'settings_weakened_body' => '%2$s changed the security settings on your website %3$s.

Changed settings: %4$s.

**What does this mean?** These changes reduce the protection provided by the plugin.

**What can you do?** If nobody on your team planned these changes, review the settings immediately.

[Open the security settings](%5$s)

--

This email is sent whenever a change weakens the security settings. You received it because you have access to the admin area of %1$s.', 'emergency_relink_button' => 'Link my account to %1$s again', 'emergency_relink_summary' => 'Link this account again after using emergency access. Any previous link is removed.', 'emergency_relinked_subject' => '%1$s: %2$s was linked again', 'emergency_relinked_body' => 'After someone used emergency access, they confirmed the link between the account %2$s on your website %3$s and a Tuurio ID account. The plugin created the link if none existed or replaced it if it pointed to a different account. Emergency access requires a code from your website\'s configuration file on the server.

**What does this mean?** The user now logs in with the Tuurio ID account they confirmed.

**What can you do?** If nobody on your team planned this action, remove the code from the configuration file and check the administrator accounts immediately.

[Open "Linked accounts"](%4$s)

--

This email is sent each time a user confirms an account link after using emergency access. You received it because you have access to the admin area of %1$s.', 'access_under_review' => 'You can\'t log in now. Check your inbox and spam folder for instructions and contact the site admin if no email arrived or you need help.', 'waiting_reason_auto_link_off' => 'Automatic account linking is off. An administrator must review this request to link an account.', 'waiting_reason_already_linked' => 'This site account is linked to another Tuurio ID account. The email may have a new owner, so a link can\'t prove who owns the site account.', 'waiting_reason_backend_access' => 'The website account with this address has access to the admin area, so it is never linked automatically.', 'waiting_reason_address_unverified' => 'The website account with this address was unlinked, and no administrator has confirmed its stored address yet.', 'waiting_reason_several_accounts' => 'Several website accounts use this address, so it is not clear which one to link.', 'waiting_reason_no_address' => 'The website account has no saved email address, or the confirmation email could not be sent.', 'waiting_reason_auto_create_off' => 'No website account has this address, and new accounts are created only after approval.', 'waiting_reason_no_default_role' => 'No website account has this address, and no default role for new accounts is set.', 'waiting_reason_default_role_backend' => 'The default role for new accounts gives access to the admin area, so no account was created.', 'waiting_reason_pool_always_backend' => 'Every account of this type has access to the admin area, so it can only be linked to an existing account.', 'waiting_reason_not_member' => 'This account is not a member of this site in the network. The site does not approve new members automatically.', 'waiting_reason_form_registration' => 'Another plugin\'s registration form created this unlinked account after a login. Link it to this user or reject the entry.', 'waiting_warning_other_person' => 'Someone else may now use this email address. Verify that the person requesting the link owns the existing account before you unlink it and link the pending login.', 'waiting_limit_subject' => '%1$s: hourly limit for logins awaiting approval reached', 'waiting_limit_body' => 'Your website %3$s received more requests for login approval than the hourly limit allows. The limit is %2$s per hour.

**What does this mean?** The plugin won\'t add any more logins to "Logins awaiting approval" until the next hour begins.

**What can you do?** Review the logins awaiting approval. If you didn\'t expect these requests, check the registration settings for your organization (tenant) in Tuurio ID.

[Open "Logins awaiting approval"](%4$s)

--

This email is sent at most once an hour to the linked administrators responsible for %1$s.', 'waiting_backend_subject' => '%1$s: login for %2$s is awaiting approval', 'waiting_backend_body' => 'Someone tried to log in to your website %3$s with Tuurio ID using the email address of the account %2$s. This account has access to the admin area.

**What does this mean?** The login is awaiting approval. The account isn\'t linked to Tuurio ID yet.

**What can you do?** Before you link the account, ask the account owner whether they tried to log in. Contact them in a way you already trust, such as by phone.

[Open "Logins awaiting approval"](%4$s)

[Open the account %2$s](%5$s)

--

This email is sent once per login awaiting approval to the linked administrators responsible for %1$s.', 'default_role_backend_subject' => '%1$s: the default role blocks new accounts', 'default_role_backend_body' => 'The plugin couldn\'t create an account for someone who tried to log in to your website %2$s with Tuurio ID.

%3$s

**What does this mean?** The plugin didn\'t create the account because the default role would give the user access to the admin area. The login is awaiting approval.

**What can you do?** Open the general settings of the website. Choose a default role without access to the admin area, such as Subscriber. The "New accounts" tab in the plugin settings shows the current role.

[Open the plugin settings](%4$s)

--

This email is sent once per default role to the linked administrators responsible for %1$s.', 'default_role_named' => 'The default role for new accounts is "%1$s". This role has access to the admin area.', 'default_role_unnamed' => 'The default role for new accounts has access to the admin area.', 'account_disabled_subject' => '%1$s: account %2$s cannot be used', 'account_disabled_body' => 'The plugin created the account %2$s on your website %3$s during a login with Tuurio ID. It couldn\'t link or delete the account.

**What does this mean?** The plugin tried to remove the account\'s permissions, replace its password with a random password, lock the account and end its sessions. It couldn\'t confirm that all these steps succeeded.

**What can you do?** Check the account under Users immediately and delete it.

[Open the account %2$s](%4$s)

--

This email is sent once per affected account to the linked administrators responsible for %1$s.', 'waiting_expired' => 'This form is no longer valid. Please open the page again.', 'waiting_already_decided' => 'This request is no longer available or is already being processed. Refresh the list and check its current status.', 'waiting_not_allowed' => 'You can\'t manage this request because it belongs to another site in the network.', 'waiting_rejected' => 'The login was rejected.', 'waiting_refusal_revoked' => 'The rejection was withdrawn. The user can try to log in again.', 'waiting_state_changed' => 'Something changed in the meantime, so nothing was linked. Please check the entry again.', 'waiting_linked' => 'The user\'s Tuurio ID account was linked to their account on this website.', 'waiting_created' => 'A new account was created and linked.', 'link_request_subject' => '%1$s: review the request to link your account', 'link_request_body' => 'Someone requested to link your existing account on %2$s to an account with the login service.

Review both accounts, then choose "Link accounts" or "Decline request".

[Review the request](%3$s)

Opening the page does not link the accounts.

The review link is valid for 60 minutes and can be used only once.

**Was this not you?** You can ignore this email. The accounts will stay separate.

--

You received this email because someone requested to link the account that uses this email address on %1$s.', 'link_confirm_question' => 'Link this account to yours on this site?', 'link_confirm_heading' => 'Link your accounts', 'link_confirm_effect' => 'After linking your accounts, log in to this website with “%1$s”. Your website password will no longer work here.', 'link_confirm_only_if_requested' => 'Only link these accounts if you requested this yourself.', 'link_confirm_button' => 'Link accounts', 'link_decline_button' => 'Decline request', 'link_renewed_sign_in_needed' => 'You opened this link in a different browser. To continue, log in again with the same account you used with the login service.', 'link_renewed_sign_in_button' => 'Log in again', 'link_request_invalid' => 'This link is no longer valid. Log in again to request a new confirmation link.', 'link_confirmed' => 'Your account is now linked. Log in again to continue.', 'link_confirmed_signed_in' => 'Your accounts are linked. You are logged in.', 'link_declined' => 'The request was declined. Nothing was linked.', 'link_state_changed' => 'Your accounts could not be linked because something changed in the meantime. Please log in again.', 'email_confirm_question' => 'Tuurio ID reports a new email address for your account. Do you want to use it for this website too?', 'email_confirm_button' => 'Use the new address', 'email_reject_button' => 'This is not my address', 'email_confirm_expired' => 'There is no email address change to confirm, or this form is no longer valid.', 'email_confirmed' => 'The new email address is now saved for your account.', 'email_rejected' => 'Your account will keep its previous email address. The plugin tried to notify the other linked administrators.', 'email_conflict' => 'Another account on this website already uses this email address. An administrator has been notified.', 'email_taken_over_new_subject' => '%1$s: your email address was updated', 'email_taken_over_new_body' => 'Your account on %2$s now uses the email address of your login account. From now on, the website sends its emails to this address.

--

You are getting this email because this is the new email address of your account on %1$s.', 'email_taken_over_old_subject' => '%1$s: this email address is no longer used', 'email_taken_over_old_body' => 'This email address is no longer used for an account on %2$s. If you didn\'t change the email address, contact the site administrator.

--

You received this email because an account on %1$s previously used this address.', 'email_pending_old_subject' => '%1$s: please confirm your new email address', 'email_pending_old_body' => '“%5$s” reported a new email address for your account %2$s on %3$s.

**What does this mean?** The website will keep using the email address that received this message until you confirm the new one.

**What can you do?** Log in to the website and confirm or reject the new address. If you didn\'t change your email address, reject the new one and contact another administrator.

[Log in to the website](%4$s)

--

This email is sent once per new address, only to the email address currently saved for your account on %1$s.', 'email_pending_admins_subject' => '%1$s: email address of %2$s may change', 'email_pending_admins_body' => 'Tuurio ID reported a new email address for the administrator account %2$s on your website %3$s.

**What does this mean?** The website will keep using the previous email address until the account owner logs in again and confirms the new one.

**What can you do?** Ask %2$s whether they changed their email address in Tuurio ID. If they didn\'t, check their Tuurio ID account.

[Open "Linked accounts"](%4$s)

--

This email is sent once per new address to the other linked administrators responsible for %1$s.', 'email_rejected_admins_subject' => '%1$s: %2$s rejected a new email address', 'email_rejected_admins_body' => 'Tuurio ID reported a new email address for the administrator account %2$s on your website %3$s. The account owner rejected it.

**What does this mean?** The previous address stays. Someone else may have changed the address at Tuurio ID.

**What can you do?** Check the account of %2$s at Tuurio ID.

[Open "Linked accounts"](%4$s)

--

This email is sent once per rejected address. It goes to every other administrator of %1$s who is linked to Tuurio ID.', 'email_conflict_admins_subject' => '%1$s: email address unchanged for %2$s', 'email_conflict_admins_body' => 'Tuurio ID reported a new email address for the account %2$s on your website %3$s. Another account on the website already uses this address.

**What does this mean?** The email address for %2$s hasn\'t changed. The plugin shows the status "Address conflict not yet checked".

**What can you do?** Check both accounts. Once you\'ve verified the stored email address, select "Confirm the stored email address".

[Open "Linked accounts"](%4$s)

--

This email is sent once per affected account until the conflict is checked. It goes to the linked administrators responsible for %1$s.', 'rights_raised_subject' => '%1$s: %2$s now has access to the admin area', 'rights_raised_body' => 'The linked account %2$s on your website %3$s now has access to the admin area.

**What does this mean?** From now on, the account can make changes to the website.

**What can you do?** If this was not intended, remove its rights under Users.

[Open the account %2$s](%4$s)

--

This email is sent each time a linked account gets access to the admin area. It goes to every other administrator of %1$s who is linked to Tuurio ID.', 'unlink_consequence' => 'The user is logged out. Until an administrator verifies their email, their website password stays blocked. If they log in with Tuurio ID before then, an administrator must approve the account link under "Login approvals".', 'unlink_backend_warning' => 'This account can access the admin area. Locking it in Tuurio ID doesn\'t remove its rights on this website, so remove them here if needed.', 'unlink_last_path_warning' => 'Please confirm that fewer accounts will be able to access the admin area after this. If you lose access, only emergency access can help.', 'unlink_sole_admin_warning' => 'Only one admin stays linked to %1$s, so two-person approval turns off and "Link another administrator" reopens. If locked out, you may need emergency access via the server.', 'delete_sole_admin_warning' => 'After deletion, only one administrator will stay linked to %1$s. Two-person approval turns off and the "Link another administrator" task in the "Security checklist" reopens.', 'rights_sole_admin_warning' => 'After this change, only one administrator will stay linked to %1$s. Two-person approval turns off and the "Link another administrator" task in the "Security checklist" reopens.', 'sole_admin_left_subject' => '%1$s: only one linked administrator is left', 'sole_admin_left_unlinked_body' => '%6$s unlinked the account %2$s on your website %3$s from Tuurio ID.

**What does this mean?** Only one administrator is still linked to Tuurio ID. If that administrator can\'t log in, they should try account recovery in Tuurio ID first. If that fails, they can use emergency access. It requires a code from the website\'s configuration file on the server. Two-person approval is also off. When it\'s on, critical changes take effect only after another administrator approves them.

**What can you do?** If this was unintended, the remaining linked administrator should link another administrator to Tuurio ID.

[Open "Security checklist"](%4$s)

[Open "Linked accounts"](%5$s)

--

This email is sent whenever only one linked administrator remains. It goes to the affected account and the remaining linked administrator on %1$s.', 'sole_admin_left_deleted_body' => '%6$s deleted the account %2$s on your website %3$s. This also removed its link to Tuurio ID.

**What does this mean?** Only one administrator is still linked to Tuurio ID. If that administrator can\'t log in, they should try account recovery in Tuurio ID first. If that fails, they can use emergency access. It requires a code from the website\'s configuration file on the server. Two-person approval is also off. When it\'s on, critical changes take effect only after another administrator approves them.

**What can you do?** If this was unintended, the remaining linked administrator should link another administrator to Tuurio ID.

[Open "Security checklist"](%4$s)

[Open "Linked accounts"](%5$s)

--

This email is sent whenever only one linked administrator remains. It goes to the affected account and the remaining linked administrator on %1$s.', 'sole_admin_left_rights_body' => '%6$s removed administrator permissions from the account %2$s on your website %3$s. The account is still linked to Tuurio ID, but it no longer counts as an administrator.

**What does this mean?** Only one administrator is still linked to Tuurio ID. If that administrator can\'t log in, they should try account recovery in Tuurio ID first. If that fails, they can use emergency access. It requires a code from the website\'s configuration file on the server. Two-person approval is also off. When it\'s on, critical changes take effect only after another administrator approves them.

**What can you do?** If this was unintended, the remaining linked administrator should link another administrator to Tuurio ID.

[Open "Security checklist"](%4$s)

[Open "Linked accounts"](%5$s)

--

This email is sent whenever only one linked administrator remains. It goes to the affected account and the remaining linked administrator on %1$s.', 'sole_admin_left_body' => 'The account %2$s on your website %3$s no longer counts as a linked administrator. The account was unlinked from Tuurio ID, deleted or stripped of its administrator permissions. The plugin couldn\'t determine who made the change.

**What does this mean?** Only one administrator is still linked to Tuurio ID. If that administrator can\'t log in, they should try account recovery in Tuurio ID first. If that fails, they can use emergency access. It requires a code from the website\'s configuration file on the server. Two-person approval is also off. When it\'s on, critical changes take effect only after another administrator approves them.

**What can you do?** If this was unintended, the remaining linked administrator should link another administrator to Tuurio ID.

[Open "Security checklist"](%4$s)

[Open "Linked accounts"](%5$s)

--

This email is sent whenever only one linked administrator remains. It goes to the affected account and the remaining linked administrator on %1$s.', 'unlink_refused_last_path' => 'This account cannot be unlinked, because then no account could access the admin area. Link another administrator first.', 'unlink_expired' => 'This form is no longer valid. Please open the page again.', 'unlink_state_changed' => 'The account link changed in the meantime, so nothing was removed.', 'unlinked' => 'The account was unlinked.', 'unlink_notice_subject' => '%1$s: your account is no longer linked', 'unlink_notice_body' => 'An administrator unlinked your account on %2$s from your account at %3$s. Contact the site administrator for help logging in again.

--

You received this email because your account on %1$s was unlinked.', 'address_confirmed' => 'The saved email address is confirmed.', 'last_access_path_warning' => 'After this change, no account can access the admin area anymore. Only emergency access could help then.', 'account_deleted_tuurio_stays' => 'Your account on this site was deleted. Your account at %1$s still exists and you can delete it from your account page there.', 'forgot_password_linked_subject' => '%1$s: your account has no password on this website', 'forgot_password_linked_body' => 'Your account on %2$s is linked to your account at %3$s. You can\'t use or reset a website password for this account. If you can\'t log in, use account recovery at %3$s.

--

You received this email because someone requested a password reset for your account on %1$s.', 'critical_link_backend_summary' => 'Link the login awaiting approval for %2$s to the website account %1$s, which has access to the admin area', 'critical_link_backend_mail_summary' => 'Link a login awaiting approval to the website account %1$s, which has access to the admin area', 'critical_unlink_backend_summary' => 'Unlink the website account %1$s, which has access to the admin area', 'critical_confirm_email_summary' => 'Use your account\'s new email address', 'label_last_sign_in' => 'Last login', 'label_address_taken_over' => 'Address last updated', 'label_address_unverified' => 'Email address not yet confirmed', 'label_address_conflict' => 'Address conflict not yet checked', 'incident_subject' => '%1$s: Tuurio ID needs your attention', 'incident_reminder_subject' => '%1$s: Tuurio ID still needs your attention', 'incident_resolved_subject' => '%1$s: a Tuurio ID issue has been resolved', 'incident_resolved_body' => 'The plugin no longer detects the previously reported Tuurio ID issue on your website %2$s.

**What does this mean?** This issue is no longer listed as active.

**What can you do?** You don\'t need to take any further action for this issue.

[Open Diagnostics](%3$s)

--

This email is sent once when a reported issue is resolved. You received it because you have access to the admin area of %1$s.', 'incident_reminder_since' => 'This is a reminder. The problem has been going on since %1$s.', 'incident_unreachable' => '%6$s

Users can\'t log in to your website %2$s with Tuurio ID right now. The plugin can\'t reach Tuurio ID.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Check the Tuurio ID status page at %4$s. If it shows no issues, contact Tuurio ID support at %5$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_certificate_invalid' => '%6$s

Users can\'t log in to your website %2$s with Tuurio ID right now. The plugin couldn\'t verify Tuurio ID\'s security certificate, so it can\'t trust the connection.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Check the Tuurio ID status page at %4$s and contact Tuurio ID support at %5$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_server_trust_outdated' => '%4$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Your server\'s list of trusted certificate authorities is out of date.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Ask your hosting provider to update the server\'s list of trusted certificate authorities.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_discovery_unusable' => '%6$s

Users can\'t log in to your website %2$s with Tuurio ID right now. The plugin couldn\'t verify that the configured tenant domain belongs to a Tuurio ID organization.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Check the "Tenant domain" field in the plugin settings. If the domain is correct, check the Tuurio ID status page at %4$s or contact Tuurio ID support at %5$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_key_set_unusable' => '%6$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Tuurio ID hasn\'t provided a usable signing key for your organization (tenant).

**What does this mean?** The plugin needs this key to verify logins. Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Check the Tuurio ID status page at %4$s. If the problem persists, contact Tuurio ID support at %5$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_key_mismatch' => '%6$s

Logins to your website %2$s with Tuurio ID keep failing. The signing key doesn\'t match the one needed to verify the login.

**What does this mean?** Logins with Tuurio ID will fail as long as the keys don\'t match. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** If the problem lasts more than a few minutes, check the Tuurio ID status page at %4$s. Also contact Tuurio ID support at %5$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_addresses_changed' => '%4$s

One or more current addresses for your website %2$s or another site in its network don\'t match the registration details saved by the plugin for Tuurio ID.

**What does this mean?** Logins, redirects after logout or logout notifications may fail. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Find the current addresses in the plugin settings. Update the affected addresses in the Tuurio ID admin dashboard.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_addresses_changed_link' => '%5$s

One or more current addresses for your website %2$s or another site in its network don\'t match the registration details saved by the plugin for Tuurio ID.

**What does this mean?** Logins, redirects after logout or logout notifications may fail. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Find the current addresses in the plugin settings. Open the list of applications (clients) in the Tuurio ID admin dashboard at %4$s. Update the affected addresses for this website\'s client.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_credentials_rejected' => '%4$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Tuurio ID rejected the website\'s client credentials.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** In the Tuurio ID admin dashboard, check that the application (client) for this website still exists. The client is the entry for your website. Then reenter the Client ID and Client secret in the plugin settings.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_credentials_rejected_link' => '%5$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Tuurio ID rejected the website\'s client credentials.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Open the list of clients at %4$s in the Tuurio ID admin dashboard. Check that the application (client) for this website still exists. The client is the entry for your website. Then reenter the Client ID and Client secret in the plugin settings.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_user_limit' => '%4$s

Tuurio ID rejected a login to your website %2$s. You may have reached your plan\'s user limit.

**What does this mean?** New users may be unable to create accounts through Tuurio ID until your plan allows more users.

**What can you do?** Check your plan in the Tuurio ID admin dashboard.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_user_limit_link' => '%5$s

Tuurio ID rejected a login to your website %2$s. You may have reached your plan\'s user limit.

**What does this mean?** New users may be unable to create accounts through Tuurio ID until your plan allows more users.

**What can you do?** Check your plan in the Tuurio ID admin dashboard at %4$s.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_scope_refused' => '%4$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Tuurio ID rejected the permissions requested for this website\'s application (client). It also rejected the request without the "profile" permission. The client is the entry for your website in Tuurio ID.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** In the Tuurio ID admin dashboard, check that the client has the openid, email and profile permissions.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_scope_refused_link' => '%5$s

Users can\'t log in to your website %2$s with Tuurio ID right now. Tuurio ID rejected the permissions requested for this website\'s application (client). It also rejected the request without the "profile" permission. The client is the entry for your website in Tuurio ID.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Open the list of clients at %4$s in the Tuurio ID admin dashboard. Check that this website\'s client has the openid, email and profile permissions.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_clock_skew' => '%4$s

Logins to your website %2$s with Tuurio ID may fail because your server\'s clock differs from the time at Tuurio ID.

**What does this mean?** Some logins may fail until the clocks are synchronized.

**What can you do?** Ask your hosting provider to correct the server clock.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_secret_unreadable' => '%4$s

Users can\'t log in to your website %2$s with Tuurio ID right now. The plugin can no longer read the saved client secret. This can happen after you move your website. The client secret identifies your website to Tuurio ID, much like a password.

**What does this mean?** Logins with Tuurio ID will fail until the problem is resolved. The plugin checks again automatically and notifies you when the issue is resolved.

**What can you do?** Find the client secret for this website in the Tuurio ID admin dashboard. Enter it again in the "Client secret" field in the plugin settings.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_logout_unreachable' => '%4$s

Tuurio ID may be unable to send logout notifications to your website %2$s.

**What does this mean?** When a user logs out of Tuurio ID or an account is locked or deleted there, sessions on this website may remain active.

**What can you do?** Ask your hosting provider to make the logout notification address accessible from the internet. Alternatively, go to Settings → Security → Session length and reduce the maximum time users can stay logged in for both account types.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'incident_emergency_access_open' => '%4$s

Emergency access is enabled on your website %2$s. A code is set in the website\'s configuration file on the server.

**What does this mean?** Someone with the code and the details of an eligible administrator account can log in without Tuurio ID.

**What can you do?** Remove the code from the configuration file as soon as you no longer need emergency access.

[Open Diagnostics](%3$s)

--

This email is sent once per issue, with one reminder if the issue persists for 24 hours. You received it because you have access to the admin area of %1$s.', 'diagnosis_check_failed' => 'This check could not run. Please try again later.', 'diagnosis_not_connected' => 'This website is not connected to %1$s yet. Please finish setup first.', 'diagnosis_discovery_ok' => '%1$s is reachable, and the address belongs to your organization.', 'diagnosis_discovery_failed' => '%1$s cannot be reached, or the address is wrong. Check the tenant domain in the settings and, if it\'s correct, the %1$s status page.', 'diagnosis_keys_ok' => '%1$s provides a suitable signing key.', 'diagnosis_keys_failed' => 'The %1$s signing key can\'t be loaded. Try again later, and contact %1$s support if the error continues.', 'diagnosis_keys_not_checked' => 'The signing key was not checked because %1$s could not be reached.', 'diagnosis_certificate_ok' => 'The connection to %1$s is trusted. Days until its certificate expires: %2$s.', 'diagnosis_certificate_expiring' => 'The %1$s certificate expires soon (days left: %2$s) and usually renews on its own. If it hasn\'t renewed in a few days, contact %1$s support.', 'diagnosis_certificate_invalid' => 'The plugin couldn\'t verify the %1$s security certificate, so it doesn\'t trust the connection. Check the status page and contact support.', 'diagnosis_server_trust_outdated' => 'The connection to %1$s isn\'t trusted because this server\'s list of trusted certificates is outdated. Ask your hosting provider to update it.', 'diagnosis_certificate_not_checked' => 'The certificate of %1$s could not be checked from this server.', 'diagnosis_logout_ok' => 'The %1$s logout notification address seems public, but delivery is unconfirmed. If you use a firewall, allow %2$s (as of %3$s) and check again if %1$s changes servers.', 'diagnosis_logout_unreachable' => 'Without logout notifications from %1$s, sessions may stay active here after logout, account lockout or deletion there. Allow %2$s (as of %3$s) in your firewall and check again if %1$s changes servers. Alternatively, lower the limits under Settings → Security → Session length.', 'diagnosis_emergency_closed' => 'Emergency access is closed.', 'diagnosis_emergency_open' => 'Emergency access is open because its code is set in this website\'s configuration. Remove the code when you no longer need it.', 'diagnosis_refusals_normal' => 'The plugin hasn\'t detected 10 or more failed logins for the same reason within a 15-minute period.', 'diagnosis_refusals_accumulated' => 'At least 10 logins failed for the same reason in 15 minutes. Check the details below, the plugin log and your organization\'s %1$s audit log.', 'diagnosis_nothing_pending' => 'No logins are awaiting approval. Every Tuurio ID link belongs to an account on this website.', 'diagnosis_people_waiting' => 'Logins awaiting approval: %1$s.', 'diagnosis_one_person_waiting' => 'One login is awaiting approval.', 'diagnosis_orphaned_links' => 'Links to %1$s that no longer belong to any account on this website: %2$s.', 'diagnosis_up_to_date' => 'The plugin is up to date (version %1$s).', 'diagnosis_update_available' => 'Version %1$s of the plugin is available. Please update.', 'diagnosis_security_update' => 'A security update for the plugin is available (version %1$s). Please update now.', 'diagnosis_addresses_fit' => 'This website\'s current addresses match the registration details the plugin saved for %1$s.', 'diagnosis_addresses_changed' => 'Some site addresses don\'t match those at %1$s, so logins, redirects after logout or logout notifications may fail. Update the affected addresses in %1$s using the values in the plugin settings.', 'diagnosis_addresses_unknown' => 'The plugin has no record of the addresses at %1$s, so it can\'t compare them. Run a test login to check the login return address.', 'diagnosis_credentials_accepted' => '%1$s accepts this website\'s credentials.', 'diagnosis_credentials_rejected' => '%1$s rejected the site\'s credentials, so users can\'t log in with this service. Reenter Client ID and Client secret in the plugin settings.', 'diagnosis_credentials_not_checked' => 'The plugin hasn\'t verified whether %1$s accepts the client credentials yet. It normally checks once a day.', 'diagnosis_secret_unreadable' => 'The saved Client secret can no longer be read, for example after a site move. Please enter the Client secret again in the settings.', 'diagnosis_test_mail_sent' => 'The test email was sent to your email address.', 'diagnosis_test_mail_failed' => 'The test email could not be sent.', 'test_mail_subject' => '%1$s: test email', 'test_mail_body' => 'This is the test email from Diagnostics on %2$s. If you can read it, this website can send you emails.

[Open Diagnostics](%3$s)

--

You are getting this email because you sent the test email from Diagnostics on %1$s. It goes only to you.', 'diagnosis_return_reachable' => 'This website can reach its own return address.', 'diagnosis_return_blocked' => 'The login return address didn\'t respond as expected. A firewall may be blocking the return from %1$s, so logins with %1$s may fail.', 'diagnosis_return_not_testable' => 'The plugin couldn\'t test the login return address from this server. Run a test login to check whether users can log in.', 'diagnosis_clock_ok' => 'The server clock matches the time at %1$s.', 'diagnosis_clock_skew' => 'Logins may fail because the server clock differs from the time at %1$s (difference in seconds: %2$s). Ask your hosting provider to fix it.', 'diagnosis_clock_not_checked' => 'The server clock could not be compared with the time at %1$s.', 'test_sign_in_step_redirect' => 'Redirect to %1$s', 'test_sign_in_step_return' => 'Return from %1$s', 'test_sign_in_step_redeem' => 'Redeeming the login code', 'test_sign_in_step_token' => 'Checking the login confirmation', 'test_sign_in_passed' => 'The test login worked. Every step was successful.', 'test_sign_in_failed' => 'The test login failed at the marked step. The details show why.', 'audit_report_versions' => 'Plugin and environment versions', 'audit_report_settings' => 'Settings and their changes', 'audit_report_linked_accounts' => 'Linked accounts', 'audit_report_hardening' => 'Status of the security checklist', 'audit_report_diagnosis' => 'Result of the diagnostics', 'audit_report_emergency_access' => 'Emergency access', 'audit_report_log' => 'Activity log excerpt', 'audit_report_references' => 'Documents of this version', 'audit_report_limits' => 'Limits', 'audit_report_open_decisions' => 'Fundamental decisions still open', 'audit_limit_protection_level' => '%1$s claims only the "normal" protection level defined by the German Federal Office for Information Security (BSI).', 'audit_limit_no_certification' => '%1$s itself is not certified to ISO/IEC 27001.', 'handover_administrators' => 'Active accounts with admin area access linked to %1$s', 'handover_emergency_access' => 'Emergency access', 'handover_emergency_access_text' => 'If no administrator can log in with %1$s, use emergency access. You need access to the site server to set the code as shown in the handbook.', 'handover_tenant_owner' => 'Who manages your organization at %1$s', 'handover_tenant_owner_text' => 'Your %1$s organization\'s owner and admins control who can log in here by changing email addresses, locking accounts and appointing admins. Make sure you\'re one of them.', 'diagnosis_incidents_none' => 'The plugin has no unresolved service issues on record.', 'diagnosis_incidents_open' => 'The plugin detected a service issue. Open Diagnostics to see what\'s affected and whether the notification email was sent.', 'diagnosis_scope_refused' => 'Logins with %1$s fail because this site\'s client lacks permissions. In the %1$s admin dashboard, allow openid, email and profile for it.', 'diagnosis_incidents_not_sent' => 'The plugin detected a service issue but couldn\'t send the notification email. Send a test email to check if this website can send emails.', 'diagnosis_profile_missing' => 'Logins work, but new accounts get a default name. In %1$s, turn on the "profile" permission for this website\'s client.', 'diagnosis_profile_ok' => 'The plugin has no record of %1$s rejecting "profile". This permission lets new accounts use the user\'s name from the login service.', 'profile_missing_subject' => '%1$s: new accounts don\'t get names from Tuurio ID', 'profile_missing_reminder_subject' => '%1$s: new accounts still don\'t get names from Tuurio ID', 'profile_missing_body' => '%4$s

Users can log in to your website %2$s with Tuurio ID. However, Tuurio ID rejected the "profile" permission for this website\'s application (client). The client is the entry for your website in Tuurio ID.

**What does this mean?** New accounts get a default name instead of the user\'s name from Tuurio ID.

**What can you do?** In the Tuurio ID admin dashboard, turn on the "profile" permission for this website\'s client.

[Open Diagnostics](%3$s)

--

This email is sent at most once a day until a login with the "profile" permission succeeds. You received it because you have access to the admin area of %1$s.', 'profile_missing_body_link' => '%5$s

Users can log in to your website %2$s with Tuurio ID. However, Tuurio ID rejected the "profile" permission for this website\'s application (client). The client is the entry for your website in Tuurio ID.

**What does this mean?** New accounts get a default name instead of the user\'s name from Tuurio ID.

**What can you do?** In the Tuurio ID admin dashboard, turn on the "profile" permission for this website\'s client.

[Open clients in Tuurio ID](%3$s)

[Open Diagnostics](%4$s)

--

This email is sent at most once a day until a login with the "profile" permission succeeds. You received it because you have access to the admin area of %1$s.', 'profile_missing_since' => 'This is a reminder. The permission has been refused since %1$s.', 'guided_run_open' => 'A guided setup is already open, for example in another window. Continue it there, or start again and confirm that you want to replace it.', 'guided_replace_run_confirm' => 'Replace the open setup and start again', 'personal_data_kept_lock' => 'This account has been locked since deactivation. It stays flagged for review until an administrator checks the address and unlocks it.', 'link_limit_subject' => '%1$s: %2$s reached the daily limit', 'link_limit_body' => 'The account %2$s on your website %4$s has reached the limit of %3$s account linking confirmation emails in 24 hours.

**What does this mean?** The plugin won\'t send another confirmation email until fewer than the maximum number have been sent in the past 24 hours.

**What can you do?** If the account owner didn\'t request an account link, review the logins awaiting approval and the account\'s login history in Tuurio ID.

[Open the account %2$s](%5$s)

[Open "Logins awaiting approval"](%6$s)

--

This email is sent at most once per 24 hours for each affected account to the linked administrators responsible for %1$s.', 'tenant_change_passkey_warning' => 'Activating your own domain in Tuurio ID deletes all passkeys in your organization. Tell users first that with "passkey only" they\'ll need account recovery to log in.', 'tenant_change_explanation' => 'Enter your organization\'s new domain and log in there when prompted. The switch takes effect only after the checks and any required approval. Then all account links move there and sessions end, so users must log in there again.', 'tenant_change_warning_confirm' => 'I have read the warning about passkeys.', 'tenant_change_start_button' => 'Check the new address and log in', 'tenant_change_warning_required' => 'Please confirm the passkey warning first.', 'tenant_change_invalid' => 'This is not a valid new tenant domain. Nothing was changed.', 'tenant_change_not_active' => 'The plugin couldn\'t verify your organization\'s new domain, so nothing was changed. Activate the domain in Tuurio ID first, then try again.', 'tenant_change_other_tenant' => 'The login through the new address belongs to a different organization or account. Nothing was changed.', 'tenant_change_expired' => 'This change is no longer valid. Please start again.', 'tenant_change_summary' => 'Change the tenant domain to %1$s and transfer all account links to the new domain', 'tenant_changed_admins_subject' => '%1$s: tenant domain is now %2$s', 'tenant_changed_admins_body' => '%4$s changed the tenant domain for your website %3$s from %5$s to %2$s. All account links were moved to the new domain.

**What does this mean?** Users who log in with Tuurio ID now use %2$s. Logins through the previous domain are rejected.

**What can you do?** If your team planned this change, you don\'t need to do anything. Otherwise, check the "Tuurio ID configuration" tab in the plugin settings immediately.

[Open "Tuurio ID configuration"](%6$s)

--

This email is sent once per tenant domain change to the linked administrators responsible for %1$s.', 'tenant_changed_notice_subject' => '%1$s: you now log in through a new address', 'tenant_changed_notice_body' => 'Your account on %2$s is still linked. You\'ll now log in at %3$s. If you didn\'t expect this change, contact the site administrator.

--

You received this email because your account on %1$s is linked.', 'settings_tenant_change_offer' => 'Enter another domain for your organization below, such as your own. Read the warning above before activating it in Tuurio ID.', 'guided_busy' => 'Another step of guided setup is running, for example in another window. Please wait a few seconds and try again.', 'personal_data_kept_address_block' => 'Unlinking left this email unverified. Website password login and "Lost your password?" stay blocked until an admin checks it.', 'setting_renew_on' => 'If you turn this on, you will be asked to log in to %1$s again.', 'setting_renew_off' => 'If you turn this off, you will be asked to log in to %1$s again.', 'setting_renew_longer' => 'If you set a longer time, you will be asked to log in to %1$s again.', 'setting_renew_new_address' => 'If you add an address, you will be asked to log in to %1$s again.', 'setting_renew_higher' => 'If you raise the limit, you will be asked to log in to %1$s again.', 'critical_operation_pending' => 'A change is pending until you log in to %1$s. If you canceled the login, nothing changed and you can try again if you still want the change.'];
    /**
     * Prevents instances; the class holds data only.
     */
    private function __construct()
    {
    }
}

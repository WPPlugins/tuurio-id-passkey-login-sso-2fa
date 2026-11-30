<?php

/**
 * The fixed messages the core shows to people.
 *
 * Use cases UC-12 and UC-13. Requirements:
 *
 * - ANF-KERN-501 (one fixed, understandable sentence per kind of error, without technical details and without
 *   revealing the state of an account)
 * - ANF-KERN-506 (user limit)
 * - ANF-KERN-403 (pause)
 * - ANF-KERN-610 (label of the sign-in button and the name of the sign-in service in every text)
 * - ANF-KERN-205 (the question when signing out, with the sentence about its consequence and the note before
 *   "Yes")
 * - ANF-KERN-426 and ANF-KERN-427 (the checklist to secure the access, and what the plugin cannot check)
 * - ANF-KERN-118 and ANF-KERN-111 (linking the own administrator account: the warning before the confirmation,
 *   the outcomes and the notification; UC-08)
 * - ANF-KERN-621 and ANF-KERN-117 (the sentences of check D5 of the diagnosis)
 * - ANF-KERN-405 to ANF-KERN-407 (the hint at the entrance to the backend and the emergency access; UC-24)
 * - ANF-KERN-613 (English is the source language; every text goes through the host's translation)
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Lists every text of the core with its key and English source text.
 *
 * The core passes only these keys to the system binding, which translates and shows them in the
 * host's markup (ANF-KERN-613, 614). Because all texts live here, a check can confirm that no text of
 * the core bypasses the translation. A key received from outside, for example in an address, is
 * accepted only if it is one of these cases ({@see self::tryFrom()}), so no free text reaches a page.
 */
enum UserMessage : string
{
    /**
     * The person cancelled at Tuurio, or Tuurio reported an error.
     */
    case SignInCancelled = 'sign_in_cancelled';
    /**
     * The sign-in took too long, its binding to the browser expired, or it was already used.
     */
    case SignInExpired = 'sign_in_expired';
    /**
     * The form with the button to sign in was no longer valid when it was sent; clicking the button
     * again signs in.
     */
    case SignInFormExpired = 'sign_in_form_expired';
    /**
     * A check of the answer from Tuurio failed.
     */
    case SignInFailed = 'sign_in_failed';
    /**
     * The contact the administrators set for people who get stuck, shown after a message of the sign-in
     * page that is not a success (ANF-KERN-501, ANF-KERN-607).
     */
    case SignInContact = 'sign_in_contact';
    /**
     * Tuurio refused a scope of the client: the sign-in is not fully set up (ANF-KERN-505).
     */
    case SignInNotSetUp = 'sign_in_not_set_up';
    /**
     * Tuurio signed in another account than the address entered; nothing was signed in (ANF-KERN-315).
     */
    case SignInOtherAccount = 'sign_in_other_account';
    /**
     * The two addresses of the choice after a sign-in with another account (ANF-KERN-315).
     */
    case SignInOtherAccountExplain = 'sign_in_other_account_explain';
    /**
     * Label of the choice after a sign-in with another account: the address entered (ANF-KERN-315).
     */
    case LabelEmailEntered = 'label_email_entered';
    /**
     * Label of the choice after a sign-in with another account: the account signed in at the service (ANF-KERN-315).
     */
    case LabelSignedInAs = 'label_signed_in_as';
    /**
     * Hint of the choice after a sign-in with another account: what the main way does (ANF-KERN-315).
     */
    case SignInOtherAccountHint = 'sign_in_other_account_hint';
    /**
     * Button: sign in with the account signed in at the service, without the address entered (ANF-KERN-315).
     */
    case SignInOtherAccountContinue = 'sign_in_other_account_continue';
    /**
     * Button: sign in again, as the address entered; the service asks for a new sign-in (ANF-KERN-315).
     */
    case SignInOtherAccountSwitch = 'sign_in_other_account_switch';
    /**
     * Tuurio could not be reached.
     */
    case TuurioUnreachable = 'tuurio_unreachable';
    /**
     * The website does not accept this account; the same text for every reason (ANF-KERN-501 (2)).
     */
    case SignInNotPossible = 'sign_in_not_possible';
    /**
     * Tuurio refused the code with `access_denied`, possibly because of the user limit (ANF-KERN-506).
     */
    case UserLimitReached = 'user_limit_reached';
    /**
     * Too many e-mail queries on the sign-in page (ANF-KERN-403).
     */
    case SignInPaused = 'sign_in_paused';
    /**
     * The website is not connected to Tuurio.
     */
    case SignInUnavailable = 'sign_in_unavailable';
    /**
     * Button label in the mode `STANDARD` (ANF-KERN-610).
     */
    case ButtonTuurio = 'button_tuurio';
    /**
     * Button label in the mode `WHITE_LABEL`; `%1$s` is the tenant's display name (ANF-KERN-610).
     */
    case ButtonTenant = 'button_tenant';
    /**
     * Neutral button label when the discovery names no branding (ANF-KERN-610).
     */
    case ButtonNeutral = 'button_neutral';
    /**
     * Question after the website session ended (ANF-KERN-205); `%1$s` is the name of the sign-in
     * service.
     */
    case SignOutQuestion = 'sign_out_question';
    /**
     * Heading of the question after signing out: the website is signed out already.
     */
    case SignOutHeading = 'sign_out_heading';
    /**
     * The consequence of either answer (ANF-KERN-205; UC-13 step 3, error F3).
     */
    case SignOutConsequence = 'sign_out_consequence';
    /**
     * Note before "Yes": the sign-out at the service is confirmed only on the return (ANF-KERN-205).
     */
    case SignOutConfirmationNote = 'sign_out_confirmation_note';
    /**
     * Button "Yes": also sign out of the sign-in service.
     */
    case SignOutYes = 'sign_out_yes';
    /**
     * Button "No": stay signed out of this website only.
     */
    case SignOutNo = 'sign_out_no';
    /**
     * The person came back from the sign-out at the sign-in service (UC-13 step 5).
     */
    case SignOutConfirmed = 'sign_out_confirmed';
    /**
     * The person chose "No" and stays signed in to the sign-in service: the website confirms the choice
     * (UC-13 step 4a).
     */
    case SignOutStayedSignedIn = 'sign_out_stayed_signed_in';
    /**
     * The sign-in page after the website signed the person out by its own way, without the question
     * about the sign-in service (UC-13 step 2).
     */
    case SignedOutOfWebsite = 'signed_out_of_website';
    /**
     * The sign-out at the sign-in service could not be started or confirmed (UC-13 F1).
     */
    case SignOutNotConfirmed = 'sign_out_not_confirmed';
    /**
     * The return page after the sign-out at the sign-in service saw no checked return of this
     * browser, so the sign-out there is not confirmed; it names the tenant domain to sign out there by
     * hand (UC-13 F5, ANF-KERN-205).
     */
    case SignOutReturnNotConfirmed = 'sign_out_return_not_confirmed';
    /**
     * The question was answered too late, twice, or in another browser.
     */
    case SignOutExpired = 'sign_out_expired';
    /**
     * Name of the sign-in service for `%1$s` when the discovery names no branding (ANF-KERN-610).
     */
    case ServiceNeutral = 'service_neutral';
    /**
     * Profile box of a linked account: the connection (ANF-KERN-611; UC-16).
     */
    case ProfileBoxConnected = 'profile_box_connected';
    /**
     * Profile box: the e-mail address is managed at the sign-in service (ANF-KERN-611).
     */
    case ProfileBoxEmailNote = 'profile_box_email_note';
    /**
     * Profile box: label of the link to the account page at the tenant (ANF-KERN-611).
     */
    case ProfileBoxAccountPage = 'profile_box_account_page';
    /**
     * Profile box: where each account is deleted, and what deleting only the one at the sign-in
     * service means (ANF-KERN-611; UC-22 step 5).
     */
    case ProfileBoxDeletion = 'profile_box_deletion';
    /**
     * Checklist point (a): strengthen the sign-in at the service (ANF-KERN-426); `%1$s` is the name of
     * the sign-in service.
     */
    case HardeningSignIn = 'hardening_sign_in';
    /**
     * Checklist point (b): set up recovery at the service (ANF-KERN-426).
     */
    case HardeningRecovery = 'hardening_recovery';
    /**
     * Checklist point (c): know the emergency access through the server (ANF-KERN-426).
     */
    case HardeningEmergencyAccess = 'hardening_emergency_access';
    /**
     * Checklist point (d): a further administrator is linked (ANF-KERN-426 (d)).
     */
    case HardeningFurtherAdmin = 'hardening_further_admin';
    /**
     * State of point (d): at least two accounts administer the installation, are usable and linked
     * (ANF-KERN-426 (d), criterion (5)).
     */
    case FurtherAdminFulfilled = 'further_admin_fulfilled';
    /**
     * State of point (d): fewer than two such accounts (ANF-KERN-426 (d), criteria (4), (6)).
     */
    case FurtherAdminOpen = 'further_admin_open';
    /**
     * State of point (d): a linked administrator did not sign in for longer than the period; nothing is
     * locked (ANF-KERN-426 (d), criterion (8)).
     */
    case FurtherAdminAttention = 'further_admin_attention';
    /**
     * State of point (d): an administrator confirmed to administer alone; decided, not fulfilled
     * (ANF-KERN-426 (d), criterion (9)).
     */
    case FurtherAdminDecided = 'further_admin_decided';
    /**
     * The way to a further linked administrator, shown while point (d) is open: rights with the means
     * of the system, the sign-in with the same e-mail address, the approval in the waiting room; the
     * plugin gives no rights and creates no account (ANF-KERN-426 (d), criteria (4), (7);
     * ANF-KERN-105).
     */
    case FurtherAdminWay = 'further_admin_way';
    /**
     * Sentence of the checklist and of the page of the linked accounts: administrators can take each
     * other's rights with the means of the system, the plugin shows it and counts accounts, not persons
     * (ANF-KERN-426 (d), criterion (10)).
     */
    case FurtherAdminSystemMeans = 'further_admin_system_means';
    /**
     * Sentence of the checklist: the tenant at the provider should have a second manager as well, shown
     * with the link to the tenant's administration (ANF-KERN-426 (d), criterion (10)).
     */
    case FurtherAdminTenant = 'further_admin_tenant';
    /**
     * Label of the confirmation that one person administers the website alone (ANF-KERN-426 (d),
     * criterion (9)).
     */
    case FurtherAdminAlone = 'further_admin_alone';
    /**
     * Next step for an account that administers the installation and is not linked, on the page of the
     * linked accounts (ANF-KERN-426 (d), criterion (7)).
     */
    case FurtherAdminNotLinked = 'further_admin_not_linked';
    /**
     * Mark of an account that administers the installation, on the page of the linked accounts
     * (ANF-KERN-426 (d), criterion (7)).
     */
    case FurtherAdminLabelAdministers = 'further_admin_label_administers';
    /**
     * Mark of the own account on the page of the linked accounts (ANF-KERN-426 (d), criterion (7)).
     */
    case FurtherAdminLabelYou = 'further_admin_label_you';
    /**
     * Mark of a linked administrator who did not sign in for longer than the period (ANF-KERN-426 (d),
     * criterion (8)).
     */
    case FurtherAdminLabelUnseen = 'further_admin_label_unseen';
    /**
     * Subject of the e-mail after an account locked at switching off was locked again, because its lock
     * was lifted past the plugin (ANF-KERN-735); `%1$s` is the website's address.
     */
    case AccountRelockedSubject = 'account_relocked_subject';
    /**
     * Text of that e-mail: which account, why it was locked again and how the lock is lifted; `%1$s` is
     * the website's address, `%2$s` the name of the account (ANF-KERN-735, ANF-KERN-630).
     */
    case AccountRelockedBody = 'account_relocked_body';
    /**
     * Subject of the one e-mail after the plugin was switched on again and found accounts locked at
     * switching off unlocked (ANF-KERN-735); `%1$s` is the website's address.
     */
    case AccountsRelockedSubject = 'accounts_relocked_subject';
    /**
     * Text of that e-mail: which accounts, why they were locked again and how the lock is lifted;
     * `%1$s` is the website's address, `%2$s` the list of the accounts (ANF-KERN-735, ANF-KERN-630).
     */
    case AccountsRelockedBody = 'accounts_relocked_body';
    /**
     * Subject of the one notification about a linked administrator who did not sign in for longer than
     * the period (ANF-KERN-426 (d), criterion (8)); `%1$s` is the website's address.
     */
    case FurtherAdminUnseenSubject = 'further_admin_unseen_subject';
    /**
     * Text of that notification: who, that nothing was locked or changed, and what to check; `%1$s` is
     * the website's address, `%2$s` the name of the account, `%3$s` the provider (ANF-KERN-426 (d),
     * criterion (8)).
     */
    case FurtherAdminUnseenBody = 'further_admin_unseen_body';
    /**
     * Warning on the settings page after the four-eyes approval switched itself off because no other
     * account can approve (ANF-KERN-425).
     */
    case FourEyesSwitchedOff = 'four_eyes_switched_off';
    /**
     * Subject of the mail to the linked administrators and to the account whose loss caused it, after
     * the four-eyes approval switched itself off (ANF-KERN-425); `%1$s` is the website's address.
     */
    case FourEyesSwitchedOffSubject = 'four_eyes_switched_off_subject';
    /**
     * Text of that mail: what happened, what holds now and what to do (ANF-KERN-425); `%1$s` is the
     * website's address.
     */
    case FourEyesSwitchedOffBody = 'four_eyes_switched_off_body';
    /**
     * The account whose loss switched two-person approval off, in the e-mail about it (ANF-KERN-425).
     */
    case FourEyesGoneAccount = 'four_eyes_gone_account';
    /**
     * Hint in the plugin for the requester after a request lapsed: nothing was carried out, ask again;
     * there is no other way (ANF-KERN-424); `%1$s` is the change.
     */
    case FourEyesLapsedHint = 'four_eyes_lapsed_hint';
    /**
     * At the switch of the four-eyes approval: the operations it applies to (ANF-KERN-423, criterion
     * (5); ANF-KERN-422).
     */
    case FourEyesFactOperations = 'four_eyes_fact_operations';
    /**
     * At the switch: how many and which accounts can approve a request of the viewer (ANF-KERN-423,
     * criterion (5)); `%1$s` is the number, `%2$s` the accounts.
     */
    case FourEyesFactApprovers = 'four_eyes_fact_approvers';
    /**
     * At the switch, in place of the accounts: no other account can approve (ANF-KERN-423, criterion
     * (5); ANF-KERN-425).
     */
    case FourEyesFactNoApprover = 'four_eyes_fact_no_approver';
    /**
     * At the switch: with several approvers the first decision counts (ANF-KERN-423, criteria (4),
     * (5)).
     */
    case FourEyesFactFirstDecision = 'four_eyes_fact_first_decision';
    /**
     * At the switch: the approval switches itself off when no other account can approve (ANF-KERN-423,
     * criterion (5); ANF-KERN-425).
     */
    case FourEyesFactSwitchesOff = 'four_eyes_fact_switches_off';
    /**
     * At the switch: with exactly two accounts every critical change waits while the other person cannot
     * be reached and their account is still connected; once that account goes, the approval switches
     * itself off (ANF-KERN-423, criterion (5)).
     */
    case FourEyesFactTwoAccounts = 'four_eyes_fact_two_accounts';
    /**
     * What the plugin cannot check, shown with the checklist (ANF-KERN-427; UC-08 step 7).
     */
    case HardeningLimits = 'hardening_limits';
    /**
     * Button that starts linking the own account (UC-08 step 1); `%1$s` is the name of the sign-in
     * service.
     */
    case OwnLinkStartButton = 'own_link_start_button';
    /**
     * Question before linking, above both accounts (UC-08 step 3); `%1$s` is the name of the sign-in
     * service.
     */
    case OwnLinkConfirmQuestion = 'own_link_confirm_question';
    /**
     * Warning before the confirmation (ANF-KERN-118 (4); UC-08 step 3, F6); `%1$s` is the name of the
     * sign-in service.
     */
    case OwnLinkWarning = 'own_link_warning';
    /**
     * Button that confirms linking the own account.
     */
    case OwnLinkConfirmButton = 'own_link_confirm_button';
    /**
     * Button that cancels linking the own account.
     */
    case OwnLinkCancelButton = 'own_link_cancel_button';
    /**
     * The own account is linked now (UC-08 step 4).
     */
    case OwnLinkCompleted = 'own_link_completed';
    /**
     * The administrator cancelled at the sign-in service or on the confirmation (UC-08 F1).
     */
    case OwnLinkCancelled = 'own_link_cancelled';
    /**
     * The confirmation took too long, was used already or belongs to another session.
     */
    case OwnLinkExpired = 'own_link_expired';
    /**
     * The return belongs to an attempt of linking that a newer start replaced (UC-08 F7, ANF-KERN-421).
     */
    case OwnLinkReplaced = 'own_link_replaced';
    /**
     * A return from the sign-in service fit no open flow while an attempt of linking runs (UC-08 F8).
     */
    case OwnLinkNotAssigned = 'own_link_not_assigned';
    /**
     * The confirmation waited longer than the renewed sign-in holds (ANF-KERN-421).
     */
    case OwnLinkConfirmationExpired = 'own_link_confirmation_expired';
    /**
     * The sign-in could not be confirmed, also with an account of another tenant (UC-08 F2).
     */
    case OwnLinkFailed = 'own_link_failed';
    /**
     * The account or its rights changed meanwhile; nothing was linked (ANF-KERN-136, ANF-KERN-142).
     */
    case OwnLinkStateChanged = 'own_link_state_changed';
    /**
     * The account at the sign-in service is linked to another account of this website (UC-08 F3).
     */
    case OwnLinkTuurioAccountTaken = 'own_link_tuurio_account_taken';
    /**
     * Another administrator account is linked already (ANF-KERN-118 (1)).
     */
    case OwnLinkNotAvailable = 'own_link_not_available';
    /**
     * The acting account is no administrator of the website (UC-08 F4).
     */
    case OwnLinkNotAllowed = 'own_link_not_allowed';
    /**
     * The acting account is linked already.
     */
    case OwnLinkAlreadyLinked = 'own_link_already_linked';
    /**
     * Subject of the notification after linking (ANF-KERN-111).
     */
    case OwnLinkNoticeSubject = 'own_link_notice_subject';
    /**
     * Text of the notification after linking (ANF-KERN-111): what happened and what to do if it was
     * not the owner; `%1$s` is the website's address, `%2$s` the tenant domain.
     */
    case OwnLinkNoticeBody = 'own_link_notice_body';
    /**
     * Diagnosis D5 during the initial setup (UC-03 D5, ANF-KERN-117).
     */
    case DiagnosisSetupIncomplete = 'diagnosis_setup_incomplete';
    /**
     * Diagnosis D5 when no usable administrator account is linked any more (UC-03 D5, ANF-KERN-117).
     */
    case DiagnosisNoAdminConnected = 'diagnosis_no_admin_connected';
    /**
     * Diagnosis D5 with open points of the checklist; `%2$s` is the number of linked administrator
     * accounts (ANF-KERN-426).
     */
    case DiagnosisHardeningOpen = 'diagnosis_hardening_open';
    /**
     * Diagnosis D5 in order; `%2$s` is the number of linked administrator accounts.
     */
    case DiagnosisAdminConnected = 'diagnosis_admin_connected';
    /**
     * Diagnosis D5 when a linked administrator has not signed in for a long time; `%2$s` is the number
     * of linked administrator accounts (ANF-KERN-426 (d), criterion (8)).
     */
    case DiagnosisAdminLongUnseen = 'diagnosis_admin_long_unseen';
    /**
     * Reason why log entries about a person stay after a request for deletion (ANF-KERN-633, 631).
     */
    case PersonalDataKeptLog = 'personal_data_kept_log';
    /**
     * Title of the setup assistant (UC-01).
     */
    case SetupTitle = 'setup_title';
    /**
     * Menu entry of the setup assistant (UC-01).
     */
    case SetupMenu = 'setup_menu';
    /**
     * Position in the setup assistant, for example step 2 of 6 (UC-01).
     */
    case SetupProgress = 'setup_progress';
    /**
     * Name of setup step 1, the consent (ANF-KERN-601).
     */
    case SetupStepConsent = 'setup_step_consent';
    /**
     * Name of setup step 2, the choice of the way (ANF-KERN-602).
     */
    case SetupStepWay = 'setup_step_way';
    /**
     * Name of setup step 3, the connection (ANF-KERN-602).
     */
    case SetupStepConnection = 'setup_step_connection';
    /**
     * Name of setup step 4, the check (ANF-KERN-603).
     */
    case SetupStepCheck = 'setup_step_check';
    /**
     * Name of setup step 5, linking the own account (UC-08).
     */
    case SetupStepOwnAccount = 'setup_step_own_account';
    /**
     * Name of setup step 6, the limits and residual risks (ANF-KERN-634).
     */
    case SetupStepLimits = 'setup_step_limits';
    /**
     * Heading of the page of limits and residual risks (ANF-KERN-634).
     */
    case RisksHeading = 'risks_heading';
    /**
     * Button that confirms the page of limits and residual risks as read (ANF-KERN-634 (1)).
     */
    case RisksConfirm = 'risks_confirm';
    /**
     * Entry GR-01: what switching off opens (ANF-KERN-634).
     */
    case RiskSwitchOffOpensPasswords = 'risk_switch_off_opens_passwords';
    /**
     * Entry GR-01: what the administrator can do.
     */
    case RiskSwitchOffOpensPasswordsRemedy = 'risk_switch_off_opens_passwords_remedy';
    /**
     * Entry GR-01: its short heading (ANF-KERN-634).
     */
    case RiskSwitchOffOpensPasswordsTitle = 'risk_switch_off_opens_passwords_title';
    /**
     * Entry GR-03: code removed past the plugin.
     */
    case RiskCodeRemovedPastThePlugin = 'risk_code_removed_past_the_plugin';
    /**
     * Entry GR-03: what the administrator can do.
     */
    case RiskCodeRemovedPastThePluginRemedy = 'risk_code_removed_past_the_plugin_remedy';
    /**
     * Entry GR-03: its short heading (ANF-KERN-634).
     */
    case RiskCodeRemovedPastThePluginTitle = 'risk_code_removed_past_the_plugin_title';
    /**
     * Entry GR-04: no visitors and no scheduler.
     */
    case RiskNoScheduler = 'risk_no_scheduler';
    /**
     * Entry GR-04: what the administrator can do.
     */
    case RiskNoSchedulerRemedy = 'risk_no_scheduler_remedy';
    /**
     * Entry GR-04: its short heading (ANF-KERN-634).
     */
    case RiskNoSchedulerTitle = 'risk_no_scheduler_title';
    /**
     * Entry GR-05: other extensions with a sign-in of their own.
     */
    case RiskOtherSignInPaths = 'risk_other_sign_in_paths';
    /**
     * Entry GR-05: what the administrator can do.
     */
    case RiskOtherSignInPathsRemedy = 'risk_other_sign_in_paths_remedy';
    /**
     * Entry GR-05: its short heading (ANF-KERN-634).
     */
    case RiskOtherSignInPathsTitle = 'risk_other_sign_in_paths_title';
    /**
     * Entry GR-07: creating an account at once shows that none existed.
     */
    case RiskNewAccountShowsAddress = 'risk_new_account_shows_address';
    /**
     * Entry GR-07: what the administrator can do.
     */
    case RiskNewAccountShowsAddressRemedy = 'risk_new_account_shows_address_remedy';
    /**
     * Entry GR-07: its short heading (ANF-KERN-634).
     */
    case RiskNewAccountShowsAddressTitle = 'risk_new_account_shows_address_title';
    /**
     * Entry GR-08: a tab opened before signing out (ANF-KERN-205).
     */
    case RiskOpenTabAfterSignOut = 'risk_open_tab_after_sign_out';
    /**
     * Entry GR-08: its short heading (ANF-KERN-634).
     */
    case RiskOpenTabAfterSignOutTitle = 'risk_open_tab_after_sign_out_title';
    /**
     * Entry GR-09: changing the tenant.
     */
    case RiskTenantChange = 'risk_tenant_change';
    /**
     * Entry GR-09: what the administrator can do.
     */
    case RiskTenantChangeRemedy = 'risk_tenant_change_remedy';
    /**
     * Entry GR-09: its short heading (ANF-KERN-634).
     */
    case RiskTenantChangeTitle = 'risk_tenant_change_title';
    /**
     * Entry GR-10: an administrator of the tenant can take over a linked account.
     */
    case RiskTenantAdministrator = 'risk_tenant_administrator';
    /**
     * Entry GR-10: what the administrator can do.
     */
    case RiskTenantAdministratorRemedy = 'risk_tenant_administrator_remedy';
    /**
     * Entry GR-10: its short heading (ANF-KERN-634).
     */
    case RiskTenantAdministratorTitle = 'risk_tenant_administrator_title';
    /**
     * Subject of the e-mail when the plugin notices a case of an entry (ANF-KERN-634 (3)).
     */
    case RiskMailSubject = 'risk_mail_subject';
    /**
     * Text of the e-mail when the plugin notices a case of an entry (ANF-KERN-634 (3)).
     */
    case RiskMailBody = 'risk_mail_body';
    /**
     * The case of an e-mail about a residual risk whose entry has no text of the core (ANF-KERN-634 (3)).
     */
    case RiskMailUnnamed = 'risk_mail_unnamed';
    /**
     * The meaning and the next step of an e-mail about a residual risk whose entry has none of the core (ANF-KERN-634 (3)).
     */
    case RiskMailReadMore = 'risk_mail_read_more';
    /**
     * Subject of the e-mail when another extension that can affect the sign-in became active
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
     */
    case ExtensionMailSubject = 'extension_mail_subject';
    /**
     * Subject of the e-mail about one new plugin that can affect the sign-in and needs no decision (ANF-WP-211).
     */
    case ExtensionMailInfoSubject = 'extension_mail_info_subject';
    /**
     * Text of the e-mail when another extension that can affect the sign-in became active: the
     * extensions with what they do and what to do, and the address of the list
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
     */
    case ExtensionMailBody = 'extension_mail_body';
    /**
     * Subject of the e-mail about several new plugins that can affect the sign-in (ANF-WP-211: in one e-mail).
     */
    case ExtensionMailSeveralSubject = 'extension_mail_several_subject';
    /**
     * Text of the e-mail about several new plugins: each with its name and version, what it means and what to do (ANF-WP-211).
     */
    case ExtensionMailSeveralBody = 'extension_mail_several_body';
    /**
     * Subject of the e-mail when the system binding begins to block the sign-in
     * ({@see \TuurioId\Core\Diagnostics\Api\SignInBlockNotices}).
     */
    case SignInBlockMailSubject = 'sign_in_block_mail_subject';
    /**
     * Text of the e-mail when the system binding begins to block the sign-in: what blocks and what
     * to do, as sentences of the binding, and the address of the page with the details
     * ({@see \TuurioId\Core\Diagnostics\Api\SignInBlockNotices}).
     */
    case SignInBlockMailBody = 'sign_in_block_mail_body';
    /**
     * Subject of the e-mail when another extension has a version that needs a decision
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}).
     */
    case ExtensionVersionMailSubject = 'extension_version_mail_subject';
    /**
     * Text of the e-mail when another extension has a version that needs a decision: the extensions
     * with their versions as sentences of the binding, the day to decide by and the address of the
     * page with the details ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}).
     */
    case ExtensionVersionMailBody = 'extension_version_mail_body';
    /**
     * The installed and the tested version of another plugin, in the e-mails about it (ANF-WP-216).
     */
    case ExtensionVersionInstalled = 'extension_version_installed';
    /**
     * The tested version of another plugin whose installed version cannot be read, in the e-mails about it (ANF-WP-216).
     */
    case ExtensionVersionUnreadable = 'extension_version_unreadable';
    /**
     * Subject of the weekly reminder while a decision about the version of another extension is open
     * after the day to decide by ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}).
     */
    case ExtensionVersionReminderSubject = 'extension_version_reminder_subject';
    /**
     * Text of that reminder: the extensions as sentences of the binding and the address of the page
     * with the details ({@see \TuurioId\Core\Diagnostics\Api\ExtensionVersions}).
     */
    case ExtensionVersionReminderBody = 'extension_version_reminder_body';
    /**
     * Button that goes back one setup step.
     */
    case SetupBack = 'setup_back';
    /**
     * Button that goes on to the next setup step.
     */
    case SetupContinue = 'setup_continue';
    /**
     * Link that leaves the setup to continue it later (UC-01).
     */
    case SetupLater = 'setup_later';
    /**
     * Sentence after the link to continue later (UC-01).
     */
    case SetupLaterNote = 'setup_later_note';
    /**
     * Heading of the consent step (ANF-KERN-601).
     */
    case SetupConsentHeading = 'setup_consent_heading';
    /**
     * The sentence on what the connection means (ANF-KERN-601).
     */
    case SetupConsentMeaning = 'setup_consent_meaning';
    /**
     * Heading of the overview of the setup steps.
     */
    case SetupNextHeading = 'setup_next_heading';
    /**
     * Overview of the setup, step 1.
     */
    case SetupNextConsent = 'setup_next_consent';
    /**
     * Overview of the setup, step 2.
     */
    case SetupNextWay = 'setup_next_way';
    /**
     * Overview of the setup, step 3.
     */
    case SetupNextRegister = 'setup_next_register';
    /**
     * Overview of the setup, step 4.
     */
    case SetupNextCheck = 'setup_next_check';
    /**
     * Overview of the setup, step 5.
     */
    case SetupNextOwnAccount = 'setup_next_own_account';
    /**
     * Overview of the setup, step 6.
     */
    case SetupNextLimits = 'setup_next_limits';
    /**
     * Check box of the consent (ANF-KERN-601).
     */
    case SetupConsentCheckbox = 'setup_consent_checkbox';
    /**
     * Sentence that nothing connects to the outside before the consent (ANF-KERN-601).
     */
    case SetupNoContactBeforeConsent = 'setup_no_contact_before_consent';
    /**
     * Message when a form of the setup is no longer valid: its protection value expired or was used,
     * or the session or the rights of the account changed meanwhile (ANF-KERN-429, 501, 602).
     */
    case SetupExpired = 'setup_expired';
    /**
     * Message when the entries of the setup could not be stored (ANF-KERN-501, 615).
     */
    case SetupSaveFailed = 'setup_save_failed';
    /**
     * Heading of the choice of the way (ANF-KERN-602).
     */
    case SetupWayHeading = 'setup_way_heading';
    /**
     * The way by hand (ANF-KERN-602 (2)).
     */
    case SetupWayManual = 'setup_way_manual';
    /**
     * The guided way (ANF-KERN-602 (1)).
     */
    case SetupWayGuided = 'setup_way_guided';
    /**
     * Heading of the addresses the guided way registers (ANF-KERN-602 (b)).
     */
    case GuidedAddressesHeading = 'guided_addresses_heading';
    /**
     * Button that approves the addresses and starts the guided way (ANF-KERN-602 (b)).
     */
    case GuidedApproveAddresses = 'guided_approve_addresses';
    /**
     * The guided way waits for the confirmation in the browser (ANF-KERN-602 (1)).
     */
    case GuidedWaitingApproval = 'guided_waiting_approval';
    /**
     * Link that opens the confirmation in the browser again (ANF-KERN-602 (c)).
     */
    case GuidedOpenApproval = 'guided_open_approval';
    /**
     * The guided way waits for the confirmation of the write (ANF-KERN-602 (i)).
     */
    case GuidedWaitingConfirmation = 'guided_waiting_confirmation';
    /**
     * Link to the confirmation of the write (ANF-KERN-602 (i)).
     */
    case GuidedOpenConfirmation = 'guided_open_confirmation';
    /**
     * Button that asks Tuurio for the approval of an open run at once (ANF-KERN-602 (d)).
     */
    case GuidedCheckNow = 'guided_check_now';
    /**
     * Hint of an open run where the page cannot ask by itself (ANF-KERN-602 (d)).
     */
    case GuidedManualCheck = 'guided_manual_check';
    /**
     * The confirmation has not arrived yet (ANF-KERN-602 (d)).
     */
    case GuidedStillWaiting = 'guided_still_waiting';
    /**
     * Tuurio could not be reached or was busy; the run stays (ANF-KERN-602 (d)).
     */
    case GuidedTryAgain = 'guided_try_again';
    /**
     * Asked again too early (ANF-KERN-602 (d)).
     */
    case GuidedWait = 'guided_wait';
    /**
     * Button that cancels the guided way (ANF-KERN-602 (f)).
     */
    case GuidedCancel = 'guided_cancel';
    /**
     * The guided way was cancelled, or a newer run replaced it (UC-01 F5).
     */
    case GuidedCancelled = 'guided_cancelled';
    /**
     * The time for the confirmation at Tuurio ran out before the guided way ended (UC-01 F5,
     * ANF-KERN-602 (d)); kept apart from a cancellation so that the administrator knows why.
     */
    case GuidedExpired = 'guided_expired';
    /**
     * The guided way could not be completed (ANF-KERN-602).
     */
    case GuidedFailed = 'guided_failed';
    /**
     * Tuurio refused the guided way with status 402: the tenant has no active contract, or the limit
     * of its plan for websites is reached (UC-01 F2, ANF-KERN-501).
     */
    case GuidedNoContract = 'guided_no_contract';
    /**
     * Tuurio refused the guided way with status 403: the approving account lacks the right, or the
     * plan does not include the function (UC-01 F9, ANF-KERN-501).
     */
    case GuidedNoPermission = 'guided_no_permission';
    /**
     * Hint on the waiting page: what to check if the approval at Tuurio cannot be reached (UC-01 F5).
     */
    case GuidedApprovalHint = 'guided_approval_hint';
    /**
     * The guided way took over the access data Tuurio created; the binding goes on with the steps
     * after the connection (UC-01 step 7).
     */
    case GuidedConnected = 'guided_connected';
    /**
     * The guided way took over new access data in place of an earlier connection with another client;
     * the earlier entry still exists at Tuurio and should be deleted there, so that it no longer sends
     * sign-out messages to this website (UC-01 step 7, ANF-KERN-602).
     */
    case GuidedConnectedReplaced = 'guided_connected_replaced';
    /**
     * The guided way is not available; the way by hand is offered (ANF-KERN-602 (a)).
     */
    case GuidedUnsupported = 'guided_unsupported';
    /**
     * The installation has more addresses than the guided way registers (ANF-KERN-602, E-A3).
     */
    case GuidedTooManyAddresses = 'guided_too_many_addresses';
    /**
     * Two areas share a host with different return addresses, which the guided way cannot register
     * (ANF-KERN-602, E-A3, ANF-KERN-138).
     */
    case GuidedSharedHost = 'guided_shared_host';
    /**
     * The addresses changed after they were shown (ANF-KERN-602 (b)).
     */
    case GuidedAddressesChanged = 'guided_addresses_changed';
    /**
     * Hint on the limits of the plan (ANF-KERN-605).
     */
    case SetupHintPlanLimits = 'setup_hint_plan_limits';
    /**
     * Hint on the availability promise (ANF-KERN-605).
     */
    case SetupHintAvailability = 'setup_hint_availability';
    /**
     * Label of the plan Tuurio named (ANF-KERN-605).
     */
    case SetupHintPlanName = 'setup_hint_plan_name';
    /**
     * The PHP version of the server is too old (ANF-KERN-606).
     */
    case PhpVersionTooOld = 'php_version_too_old';
    /**
     * An update could not take over the stored data (ANF-KERN-627).
     */
    case UpdateFailed = 'update_failed';
    /**
     * What applies after switching off (ANF-KERN-628).
     */
    case SwitchOffWhatApplies = 'switch_off_what_applies';
    /**
     * Warning with the offer of the lock, with an example (ANF-KERN-628).
     */
    case SwitchOffLockOffer = 'switch_off_lock_offer';
    /**
     * Notice on a host without a lock that lasts without the plugin (ANF-KERN-628 (4)).
     */
    case SwitchOffNoLockNotice = 'switch_off_no_lock_notice';
    /**
     * The acting administrator may not get back in after switching off (ANF-KERN-628).
     */
    case SwitchOffOwnAccessMissing = 'switch_off_own_access_missing';
    /**
     * The list of accounts changed after it was shown (ANF-KERN-628).
     */
    case SwitchOffListChanged = 'switch_off_list_changed';
    /**
     * An account could not be locked (ANF-KERN-628).
     */
    case SwitchOffLockFailed = 'switch_off_lock_failed';
    /**
     * Subject of the e-mail when the sign-in through Tuurio ends (ANF-KERN-628 (5)).
     */
    case SwitchedOffSubject = 'switched_off_subject';
    /**
     * Text of the e-mail when the sign-in through Tuurio ends (ANF-KERN-628 (5)).
     */
    case SwitchedOffBody = 'switched_off_body';
    /**
     * Text of the e-mail when the sign-in through Tuurio ends, with the link to the tenant's
     * administration Tuurio named in the guided setup (ANF-KERN-628 (5), ANF-KERN-629 (3),
     * ANF-KERN-505).
     */
    case SwitchedOffBodyLink = 'switched_off_body_link';
    /**
     * The final notice after removing the plugin (ANF-KERN-629 (3)).
     */
    case RemovedStillAtTuurio = 'removed_still_at_tuurio';
    /**
     * The removal could not be completed (ANF-KERN-629, ANF-KERN-633).
     */
    case RemovalFailed = 'removal_failed';
    /**
     * Heading of the accounts locked at switching off (ANF-KERN-630).
     */
    case LockedAtSwitchOff = 'locked_at_switch_off';
    /**
     * Button that lifts a lock after checking the address (ANF-KERN-630).
     */
    case UnlockAfterCheck = 'unlock_after_check';
    /**
     * A lock was lifted (ANF-KERN-630).
     */
    case AccountUnlocked = 'account_unlocked';
    /**
     * Setting: connect accounts without backend access automatically (ANF-KERN-607).
     */
    case SettingAutoLink = 'setting_auto_link';
    /**
     * Effect of the setting (ANF-KERN-607).
     */
    case SettingAutoLinkEffect = 'setting_auto_link_effect';
    /**
     * Setting: create new accounts automatically (ANF-KERN-607).
     */
    case SettingAutoCreate = 'setting_auto_create';
    /**
     * Effect of the setting (ANF-KERN-607).
     */
    case SettingAutoCreateEffect = 'setting_auto_create_effect';
    /**
     * Setting: the role of new accounts (ANF-KERN-607).
     */
    case SettingDefaultRole = 'setting_default_role';
    /**
     * Effect of the setting (ANF-KERN-607 (2)).
     */
    case SettingDefaultRoleEffect = 'setting_default_role_effect';
    /**
     * Heading of the settings per entry point (ANF-KERN-607).
     */
    case SettingsEntriesHeading = 'settings_entries_heading';
    /**
     * Setting of an entry point: admit at once or waiting room (ANF-KERN-144, ANF-KERN-607).
     */
    case SettingEntryAutoCreate = 'setting_entry_auto_create';
    /**
     * Effect of the setting of an entry point (ANF-KERN-607).
     */
    case SettingEntryAutoCreateEffect = 'setting_entry_auto_create_effect';
    /**
     * Setting of an entry point: the role of accounts the core creates (ANF-KERN-144, ANF-KERN-607).
     */
    case SettingEntryRole = 'setting_entry_role';
    /**
     * Effect of the role setting of an entry point (ANF-KERN-607).
     */
    case SettingEntryRoleEffect = 'setting_entry_role_effect';
    /**
     * The other extension sets the role of accounts from its form (ANF-KERN-145, ANF-KERN-607).
     */
    case SettingEntryRoleByExtension = 'setting_entry_role_by_extension';
    /**
     * The sentence ANF-KERN-607 requires on the settings page.
     */
    case SettingEntryNoProtection = 'setting_entry_no_protection';
    /**
     * Choice: the entry point follows the setting of the area (ANF-KERN-144).
     */
    case SettingEntryFollowArea = 'setting_entry_follow_area';
    /**
     * Choice: the entry point follows its preset, which admits new accounts at once (ANF-KERN-144, ANF-KERN-607).
     */
    case SettingEntryPresetAdmit = 'setting_entry_preset_admit';
    /**
     * Choice: the entry point follows its preset, which puts new accounts into the waiting room (ANF-KERN-144, ANF-KERN-607).
     */
    case SettingEntryPresetWait = 'setting_entry_preset_wait';
    /**
     * Choice: the entry point follows its preset role; the binding names the role after it (ANF-KERN-144).
     */
    case SettingEntryPresetRole = 'setting_entry_preset_role';
    /**
     * Choice: new accounts from the entry point are admitted at once (ANF-KERN-607).
     */
    case SettingEntryAdmit = 'setting_entry_admit';
    /**
     * Choice: new accounts from the entry point wait in the waiting room (ANF-KERN-607).
     */
    case SettingEntryWait = 'setting_entry_wait';
    /**
     * Setting: the four-eyes approval (ANF-KERN-607).
     */
    case SettingFourEyes = 'setting_four_eyes';
    /**
     * The value "on" of a setting that is switched on, where a text names a changed setting with its
     * new value (UC-25 step 4).
     */
    case SettingValueOn = 'setting_value_on';
    /**
     * The value "off" of a setting that is switched off, where a text names a changed setting with its
     * new value (UC-25 step 4).
     */
    case SettingValueOff = 'setting_value_off';
    /**
     * Effect of the setting (ANF-KERN-607).
     */
    case SettingFourEyesEffect = 'setting_four_eyes_effect';
    /**
     * Suggestion once a second administrator is connected (ANF-KERN-607).
     */
    case SettingFourEyesSuggested = 'setting_four_eyes_suggested';
    /**
     * Setting: the website's own password sign-in for accounts without a link (ANF-KERN-607).
     */
    case SettingPasswordLogin = 'setting_password_login';
    /**
     * Effect of the setting (ANF-KERN-607).
     */
    case SettingPasswordLoginEffect = 'setting_password_login_effect';
    /**
     * Setting: longest session of accounts without backend access (ANF-KERN-206).
     */
    case SettingMaxWithoutBackend = 'setting_max_without_backend';
    /**
     * Setting: inactivity of accounts without backend access (ANF-KERN-206).
     */
    case SettingIdleWithoutBackend = 'setting_idle_without_backend';
    /**
     * Setting: longest session of accounts with backend access (ANF-KERN-206).
     */
    case SettingMaxWithBackend = 'setting_max_with_backend';
    /**
     * Setting: inactivity of accounts with backend access (ANF-KERN-206).
     */
    case SettingIdleWithBackend = 'setting_idle_with_backend';
    /**
     * Effect of the session limits (ANF-KERN-206).
     */
    case SettingSessionEffect = 'setting_session_effect';
    /**
     * Setting: upstream servers (ANF-KERN-430).
     */
    case SettingTrustedProxies = 'setting_trusted_proxies';
    /**
     * Effect of the setting (ANF-KERN-430).
     */
    case SettingTrustedProxiesEffect = 'setting_trusted_proxies_effect';
    /**
     * Setting: limit of new waiting-room entries per hour (ANF-KERN-115).
     */
    case SettingWaitingRoomLimit = 'setting_waiting_room_limit';
    /**
     * Effect of the setting (ANF-KERN-115).
     */
    case SettingWaitingRoomLimitEffect = 'setting_waiting_room_limit_effect';
    /**
     * Setting: contact for users who get stuck (ANF-KERN-607).
     */
    case SettingContact = 'setting_contact';
    /**
     * Effect of the setting (ANF-KERN-607).
     */
    case SettingContactEffect = 'setting_contact_effect';
    /**
     * The settings were saved (UC-02, step 3; ANF-KERN-607).
     */
    case SettingsSaved = 'settings_saved';
    /**
     * A setting was refused; nothing was saved (ANF-KERN-433, ANF-KERN-612, ANF-KERN-615).
     */
    case SettingsInvalid = 'settings_invalid';
    /**
     * A settings file was refused (ANF-KERN-609, ANF-KERN-433).
     */
    case SettingsImportInvalid = 'settings_import_invalid';
    /**
     * Heading of the way by hand (ANF-KERN-602 (2)).
     */
    case SetupManualHeading = 'setup_manual_heading';
    /**
     * Instruction 1 of the way by hand.
     */
    case SetupManualOpenClients = 'setup_manual_open_clients';
    /**
     * Instruction 2 of the way by hand (ANF-KERN-604).
     */
    case SetupManualEnterAddresses = 'setup_manual_enter_addresses';
    /**
     * Instruction 3 of the way by hand.
     */
    case SetupManualCopyAccessData = 'setup_manual_copy_access_data';
    /**
     * Label of the return address after the sign-in, as Tuurio names it (ANF-KERN-604).
     */
    case AddressLoginReturn = 'address_login_return';
    /**
     * Label of the return address after the sign-out, as Tuurio names it (ANF-KERN-604).
     */
    case AddressLogoutReturn = 'address_logout_return';
    /**
     * Label of the address for logout notifications, as Tuurio names it (ANF-KERN-604).
     */
    case AddressLogoutNotification = 'address_logout_notification';
    /**
     * What the addresses for Tuurio are for (ANF-KERN-604).
     */
    case AddressesExplanation = 'addresses_explanation';
    /**
     * Label of the addresses for Tuurio on the settings page (ANF-KERN-604).
     */
    case AddressesAtService = 'addresses_at_service';
    /**
     * Button that copies an address.
     */
    case CopyButton = 'copy_button';
    /**
     * Status after an address was copied, announced to assistive technology (ANF-KERN-612).
     */
    case CopyDone = 'copy_done';
    /**
     * Hint when the address for logout notifications is not reachable from the internet (ANF-KERN-604 (2); UC-01 F4).
     */
    case LogoutAddressNotPublic = 'logout_address_not_public';
    /**
     * Label of the field for the tenant domain.
     */
    case FieldTenantDomain = 'field_tenant_domain';
    /**
     * Help below the field for the tenant domain.
     */
    case FieldTenantDomainHelp = 'field_tenant_domain_help';
    /**
     * Example of a tenant domain, shown in the empty field for it (UC-01 step 4; ANF-KERN-602).
     */
    case FieldTenantDomainExample = 'field_tenant_domain_example';
    /**
     * Label of the field for the client ID in the way by hand.
     */
    case FieldClientId = 'field_client_id';
    /**
     * Label of the field for the client secret.
     */
    case FieldClientSecret = 'field_client_secret';
    /**
     * Help below the field for the client secret (ANF-KERN-431).
     */
    case FieldClientSecretHelp = 'field_client_secret_help';
    /**
     * Button that saves the access data and checks the connection.
     */
    case SaveAndCheck = 'save_and_check';
    /**
     * Message at an empty required field (ANF-KERN-612).
     */
    case FieldRequired = 'field_required';
    /**
     * Message at a field whose entry has characters that are not allowed (ANF-KERN-433, 612).
     */
    case FieldInvalid = 'field_invalid';
    /**
     * Heading of the check of the connection (ANF-KERN-603).
     */
    case CheckHeading = 'check_heading';
    /**
     * Line of the check: Tuurio answers at the address (ANF-KERN-603).
     */
    case CheckReachable = 'check_reachable';
    /**
     * Line of the check: the issuer is the tenant domain (ANF-KERN-603).
     */
    case CheckTenant = 'check_tenant';
    /**
     * Line of the check: a signing key is available (ANF-KERN-603).
     */
    case CheckSigningKey = 'check_signing_key';
    /**
     * Error: the main domain was entered (UC-01 F3).
     */
    case CheckMainDomain = 'check_main_domain';
    /**
     * Error: the issuer does not match the address (ANF-KERN-603).
     */
    case CheckIssuerMismatch = 'check_issuer_mismatch';
    /**
     * Error: no suitable signing key (ANF-KERN-603).
     */
    case CheckNoKey = 'check_no_key';
    /**
     * Error: access data of another tenant on a website that is set up (ANF-KERN-602; UC-01 F8).
     */
    case CheckOtherTenant = 'check_other_tenant';
    /**
     * Once connected: the tenant domain is fixed and the guided way is not offered; what can be
     * changed, and how (ANF-KERN-602; UC-01 F8, UC-05, UC-06).
     */
    case SetupTenantFixed = 'setup_tenant_fixed';
    /**
     * Error: the entry is not a tenant domain by its form, before anything is asked of Tuurio
     * (UC-01 F3; ANF-KERN-602).
     */
    case CheckTenantFormat = 'check_tenant_format';
    /**
     * Error: no tenant answers at the address (ANF-KERN-603, 501).
     */
    case CheckNoTenant = 'check_no_tenant';
    /**
     * Button that runs the check again.
     */
    case CheckAgain = 'check_again';
    /**
     * Hint on self-registration in the tenant (ANF-KERN-605).
     */
    case CheckRegistrationHint = 'check_registration_hint';
    /**
     * Result of a check or of the diagnosis: in order (ANF-KERN-621).
     */
    case StatusOk = 'status_ok';
    /**
     * Result of the diagnosis: a notice (ANF-KERN-621).
     */
    case StatusNotice = 'status_notice';
    /**
     * Result of a check or of the diagnosis: an error (ANF-KERN-621).
     */
    case StatusError = 'status_error';
    /**
     * Result of a line of the check that did not run, because a line before it failed or no result
     * is known (ANF-KERN-603).
     */
    case StatusNotChecked = 'status_not_checked';
    /**
     * Title of the settings page (ANF-KERN-607).
     */
    case SettingsTitle = 'settings_title';
    /**
     * Menu entry of the settings page.
     */
    case SettingsMenu = 'settings_menu';
    /**
     * Tab of the connection on the settings page.
     */
    case SettingsTabConnection = 'settings_tab_connection';
    /**
     * Tab of the own account on the settings page, "Your access" (UC-08).
     */
    case SettingsTabMyAccount = 'settings_tab_my_account';
    /**
     * State of the connection.
     */
    case SettingsConnectedTenant = 'settings_connected_tenant';
    /**
     * Explanation of the tenant domain on the settings page.
     */
    case SettingsTenantDomainNote = 'settings_tenant_domain_note';
    /**
     * Label of the client ID.
     */
    case LabelClientId = 'label_client_id';
    /**
     * Explanation of the client ID on the settings page.
     */
    case SettingsClientIdNote = 'settings_client_id_note';
    /**
     * Explanation of the client secret on the settings page (ANF-KERN-431).
     */
    case SettingsClientSecretNote = 'settings_client_secret_note';
    /**
     * Shown instead of the client secret once it is stored (ANF-KERN-431).
     */
    case SecretSaved = 'secret_saved';
    /**
     * Button that leads to entering new access data (ANF-KERN-602).
     */
    case EnterNewAccessData = 'enter_new_access_data';
    /**
     * Link to the administration of the tenant (ANF-KERN-505).
     */
    case OpenTenantAdmin = 'open_tenant_admin';
    /**
     * Sentence before linking the own account (ANF-KERN-117; UC-08 step 8).
     */
    case OwnAccountIntro = 'own_account_intro';
    /**
     * Heading of the account on this website in the confirmation (ANF-KERN-118).
     */
    case AccountOnThisWebsite = 'account_on_this_website';
    /**
     * Heading of the account at the sign-in service in the confirmation (ANF-KERN-118).
     */
    case AccountAtService = 'account_at_service';
    /**
     * Label of a name.
     */
    case LabelName = 'label_name';
    /**
     * Label: the display name of an account on the website.
     */
    case LabelDisplayName = 'label_display_name';
    /**
     * Label: the name of the website.
     */
    case LabelWebsite = 'label_website';
    /**
     * Label: the address of the website.
     */
    case LabelWebsiteAddress = 'label_website_address';
    /**
     * Label of an e-mail address.
     */
    case LabelEmail = 'label_email';
    /**
     * Label of the e-mail address at the sign-in service (ANF-KERN-118).
     */
    case LabelEmailAtService = 'label_email_at_service';
    /**
     * Label of the tenant.
     */
    case LabelTenant = 'label_tenant';
    /**
     * Button that starts linking again with a fresh sign-in at the service (UC-08).
     */
    case OwnLinkOtherAccount = 'own_link_other_account';
    /**
     * Heading of the checklist to secure the access (ANF-KERN-426).
     */
    case HardeningHeading = 'hardening_heading';
    /**
     * Button that marks a point of the checklist as done (ANF-KERN-426).
     */
    case HardeningMarkDone = 'hardening_mark_done';
    /**
     * Button that marks a point of the checklist as open again (ANF-KERN-426).
     */
    case HardeningMarkOpen = 'hardening_mark_open';
    /**
     * Separator between the sign-in button and the e-mail field (ANF-KERN-401).
     */
    case SignInOr = 'sign_in_or';
    /**
     * Button after the e-mail address on the two-step sign-in page (ANF-KERN-401).
     */
    case SignInContinue = 'sign_in_continue';
    /**
     * Step 1 of the sign-in page: what the e-mail address is for (ANF-WP-204); the same for every address
     * (ANF-KERN-120).
     */
    case SignInEmailHint = 'sign_in_email_hint';
    /**
     * Step 1 of the sign-in page: the direct way through the sign-in service (ANF-KERN-401).
     */
    case SignInDirectHint = 'sign_in_direct_hint';
    /**
     * Help on the sign-in page (ANF-KERN-405).
     */
    case SignInLostAccess = 'sign_in_lost_access';
    /**
     * Button or menu entry that signs out (ANF-KERN-205).
     */
    case SignOutButton = 'sign_out_button';
    /**
     * Button of the form to the sign-out at the service, if it does not send itself (ANF-KERN-205).
     */
    case SignOutFallbackButton = 'sign_out_fallback_button';
    /**
     * Link back to the home page after the sign-out.
     */
    case SignOutHome = 'sign_out_home';
    /**
     * Notice in the administration while the setup is not finished (UC-01).
     */
    case NoticeSetupUnfinished = 'notice_setup_unfinished';
    /**
     * Link of the notice that continues the setup (UC-01).
     */
    case NoticeContinueSetup = 'notice_continue_setup';
    /**
     * Title of the diagnosis page (ANF-KERN-621).
     */
    case DiagnosisTitle = 'diagnosis_title';
    /**
     * Short title of the check D1 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleDiscovery = 'check_title_discovery';
    /**
     * Short title of the check D2 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleKeySet = 'check_title_key_set';
    /**
     * Short title of the check D3 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleCertificate = 'check_title_certificate';
    /**
     * Short title of the check D4 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleLogoutAddress = 'check_title_logout_address';
    /**
     * Short title of the check D5 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleAdminConnected = 'check_title_admin_connected';
    /**
     * Short title of the check D6 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleEmergencyAccess = 'check_title_emergency_access';
    /**
     * Short title of the check D7 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleRefusals = 'check_title_refusals';
    /**
     * Short title of the check D8 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitlePending = 'check_title_pending';
    /**
     * Short title of the check D9 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleVersions = 'check_title_versions';
    /**
     * Short title of the check D10 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleTestSignIn = 'check_title_test_sign_in';
    /**
     * Short title of the check D11 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleRegisteredAddresses = 'check_title_registered_addresses';
    /**
     * Short title of the check D12 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleCredentials = 'check_title_credentials';
    /**
     * Short title of the check D13 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleTestMail = 'check_title_test_mail';
    /**
     * Short title of the check D14 on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleReturnAddress = 'check_title_return_address';
    /**
     * Short title of the check clock on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleClock = 'check_title_clock';
    /**
     * Short title of the check incidents on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleIncidents = 'check_title_incidents';
    /**
     * Short title of the check profile on the diagnosis page (ANF-KERN-621, ANF-KERN-143).
     */
    case CheckTitleProfile = 'check_title_profile';
    /**
     * Name of the website in the head of the e-mails (ANF-KERN-616).
     */
    case SettingMailSiteName = 'setting_mail_site_name';
    /**
     * What the name in the e-mails does (ANF-KERN-616).
     */
    case SettingMailSiteNameEffect = 'setting_mail_site_name_effect';
    /**
     * The logo of the e-mails (ANF-KERN-616).
     */
    case SettingMailLogo = 'setting_mail_logo';
    /**
     * What the logo in the e-mails does (ANF-KERN-616).
     */
    case SettingMailLogoEffect = 'setting_mail_logo_effect';
    /**
     * The accent colour of the e-mails (ANF-KERN-616).
     */
    case SettingMailColor = 'setting_mail_color';
    /**
     * What the accent colour does (ANF-KERN-616).
     */
    case SettingMailColorEffect = 'setting_mail_color_effect';
    /**
     * The footer of the e-mails (ANF-KERN-616).
     */
    case SettingMailFooter = 'setting_mail_footer';
    /**
     * What the footer does (ANF-KERN-616).
     */
    case SettingMailFooterEffect = 'setting_mail_footer_effect';
    /**
     * The label of the button of the main action in the HTML version of an e-mail (ANF-KERN-616).
     */
    case MailButton = 'mail_button';
    /**
     * The sentence before the address of the main action to copy (ANF-KERN-616).
     */
    case MailCopyLink = 'mail_copy_link';
    /**
     * The default footer of the e-mails: the name and the address of the website (ANF-KERN-616).
     */
    case MailFooterDefault = 'mail_footer_default';
    /**
     * Short title of the check of sign-out messages for another website connection on the diagnosis
     * page (ANF-KERN-621 D15, ANF-KERN-635).
     */
    case CheckTitleLogoutAudience = 'check_title_logout_audience';
    /**
     * D15: the log holds sign-out messages that were meant for another website connection; the cause
     * is not claimed (ANF-KERN-635).
     */
    case DiagnosisLogoutOtherClient = 'diagnosis_logout_other_client';
    /**
     * D15: the log holds no such sign-out message; that confirms no delivery (ANF-KERN-621).
     */
    case DiagnosisLogoutOtherClientNone = 'diagnosis_logout_other_client_none';
    /**
     * Short title of the check a check that failed on the diagnosis page (ANF-KERN-621).
     */
    case CheckTitleFailed = 'check_title_failed';
    /**
     * Menu entry of the diagnosis page (ANF-KERN-621).
     */
    case DiagnosisMenu = 'diagnosis_menu';
    /**
     * Hint at the entrance to the backend, the same for every visitor, with the link to the handbook (ANF-KERN-405).
     */
    case BackendLockedOut = 'backend_locked_out';
    /**
     * Title of the emergency access page (ANF-KERN-406).
     */
    case EmergencyAccessTitle = 'emergency_access_title';
    /**
     * Explanation on the emergency access page (ANF-KERN-406).
     */
    case EmergencyAccessIntro = 'emergency_access_intro';
    /**
     * Label of the code field on the emergency access page.
     */
    case EmergencyAccessCodeLabel = 'emergency_access_code_label';
    /**
     * Label of the account field on the emergency access page.
     */
    case EmergencyAccessAccountLabel = 'emergency_access_account_label';
    /**
     * Button of the emergency access page.
     */
    case EmergencyAccessButton = 'emergency_access_button';
    /**
     * The code or the account was not accepted; the same text for every reason (ANF-KERN-406 (3)).
     */
    case EmergencyAccessRefused = 'emergency_access_refused';
    /**
     * The emergency access is not open: not set, used, expired or closed after too many failed attempts (ANF-KERN-406 (3)).
     */
    case EmergencyAccessClosed = 'emergency_access_closed';
    /**
     * The code was accepted, but the website could not start the session; the code is used up (ANF-KERN-406).
     */
    case EmergencyAccessFailed = 'emergency_access_failed';
    /**
     * After the emergency access opened a session: what to do now (ANF-KERN-407, ANF-KERN-408).
     */
    case EmergencyAccessSignedIn = 'emergency_access_signed_in';
    /**
     * Warning in the backend and in the diagnosis while a code is set in the configuration (ANF-KERN-407).
     */
    case EmergencyAccessWarning = 'emergency_access_warning';
    /**
     * The code in the configuration is too short or recognisably not random; the emergency access stays closed (ANF-KERN-406 (2)).
     */
    case EmergencyAccessUnacceptable = 'emergency_access_unacceptable';
    /**
     * Subject of the mail after a use of the emergency access (ANF-KERN-407).
     */
    case EmergencyAccessUsedSubject = 'emergency_access_used_subject';
    /**
     * Mail to every account with backend access after a use of the emergency access (ANF-KERN-407).
     */
    case EmergencyAccessUsedBody = 'emergency_access_used_body';
    /**
     * Subject of the mail after a failed attempt at the emergency access (ANF-KERN-407).
     */
    case EmergencyAccessFailedSubject = 'emergency_access_failed_subject';
    /**
     * Mail to every account with backend access after a failed attempt at the emergency access (ANF-KERN-407).
     */
    case EmergencyAccessFailedBody = 'emergency_access_failed_body';
    /**
     * How many failed attempts the emergency access has counted, in the e-mail about one (ANF-KERN-407).
     */
    case EmergencyAccessAttempts = 'emergency_access_attempts';
    /**
     * Before the redirect for a renewed sign-in: why (UC-15 views; ANF-KERN-427: no more than "signed in again").
     */
    case CriticalOperationSignInAgain = 'critical_operation_sign_in_again';
    /**
     * A critical operation ran (ANF-KERN-421).
     */
    case CriticalOperationDone = 'critical_operation_done';
    /**
     * The acting account may not ask for this operation (ANF-KERN-140 (2)).
     */
    case CriticalOperationNotAllowed = 'critical_operation_not_allowed';
    /**
     * An account without a link asked for a critical operation (ANF-KERN-421 (6)).
     */
    case CriticalOperationNeedsLink = 'critical_operation_needs_link';
    /**
     * The renewed sign-in is too old, unknown, from another session or ineffective (ANF-KERN-421 (3)).
     */
    case CriticalOperationExpired = 'critical_operation_expired';
    /**
     * Another person signed in at Tuurio than the one linked with the acting account (ANF-KERN-421 (2)).
     */
    case CriticalOperationOtherPerson = 'critical_operation_other_person';
    /**
     * The renewed sign-in was cancelled (UC-15 F1).
     */
    case CriticalOperationCancelled = 'critical_operation_cancelled';
    /**
     * The subject, the rights or the settings changed since the operation was asked for (ANF-KERN-423 (2)).
     */
    case CriticalOperationStateChanged = 'critical_operation_state_changed';
    /**
     * The operation could not run, or failed (ANF-KERN-142).
     */
    case CriticalOperationFailed = 'critical_operation_failed';
    /**
     * The operation waits for the approval of a second administrator (UC-25 views; ANF-KERN-423).
     */
    case FourEyesWaiting = 'four_eyes_waiting';
    /**
     * An open request has the same subject (ANF-KERN-424, UC-25 F5).
     */
    case FourEyesRequestOpen = 'four_eyes_request_open';
    /**
     * Subject of the mail to the other administrators about a new request (ANF-KERN-423).
     */
    case FourEyesRequestSubject = 'four_eyes_request_subject';
    /**
     * Mail to the other administrators about a new request (ANF-KERN-423).
     */
    case FourEyesRequestBody = 'four_eyes_request_body';
    /**
     * Mail: the request was approved or confirmed and the change was made (ANF-KERN-423).
     */
    case FourEyesDoneBody = 'four_eyes_done_body';
    /**
     * Subject of the e-mail after an approved change was made (ANF-KERN-423).
     */
    case FourEyesDoneSubject = 'four_eyes_done_subject';
    /**
     * Mail: the request was approved but the change was not made, because something changed or it failed (ANF-KERN-423 (2)).
     */
    case FourEyesNotDoneBody = 'four_eyes_not_done_body';
    /**
     * Subject of the e-mail after an approved change could not be completed (ANF-KERN-423).
     */
    case FourEyesNotDoneSubject = 'four_eyes_not_done_subject';
    /**
     * Mail: the request was rejected (UC-25, step 5).
     */
    case FourEyesRejectedBody = 'four_eyes_rejected_body';
    /**
     * Subject of the e-mail after a requested change was rejected (ANF-KERN-423).
     */
    case FourEyesRejectedSubject = 'four_eyes_rejected_subject';
    /**
     * Mail to the requester: the request lapsed (ANF-KERN-424).
     */
    case FourEyesLapsedBody = 'four_eyes_lapsed_body';
    /**
     * Subject of the e-mail after a requested change lapsed (ANF-KERN-424).
     */
    case FourEyesLapsedSubject = 'four_eyes_lapsed_subject';
    /**
     * Why a requested change lapsed: nobody decided in time (ANF-KERN-424).
     */
    case FourEyesLapsedExpired = 'four_eyes_lapsed_expired';
    /**
     * Why a requested change lapsed: it was withdrawn (ANF-KERN-424).
     */
    case FourEyesLapsedWithdrawn = 'four_eyes_lapsed_withdrawn';
    /**
     * Why a requested change lapsed: two-person approval was switched off or the plugin switched on again (ANF-KERN-424).
     */
    case FourEyesLapsedSwitchedOff = 'four_eyes_lapsed_switched_off';
    /**
     * Why a requested change lapsed: the requester lost the rights, the connection or the session (ANF-KERN-424).
     */
    case FourEyesLapsedAccess = 'four_eyes_lapsed_access';
    /**
     * The request was rejected (UC-25, step 5).
     */
    case FourEyesRejected = 'four_eyes_rejected';
    /**
     * The requester withdrew the request (ANF-KERN-424, UC-25 F2).
     */
    case FourEyesWithdrawn = 'four_eyes_withdrawn';
    /**
     * The request is unknown, decided or lapsed (ANF-KERN-424).
     */
    case FourEyesExpired = 'four_eyes_expired';
    /**
     * The account may not decide on the request (ANF-KERN-423, ANF-KERN-424, UC-25 F3).
     */
    case FourEyesNotAllowed = 'four_eyes_not_allowed';
    /**
     * Button: approve a request.
     */
    case FourEyesApproveButton = 'four_eyes_approve_button';
    /**
     * Button: reject a request or a confirmation.
     */
    case FourEyesRejectButton = 'four_eyes_reject_button';
    /**
     * Button: withdraw the own request.
     */
    case FourEyesWithdrawButton = 'four_eyes_withdraw_button';
    /**
     * The own password sign-in cannot be switched off before the own account is linked (ANF-KERN-404, UC-02 F2).
     */
    case SettingsOwnAccountNotLinked = 'settings_own_account_not_linked';
    /**
     * What a request to weaken settings does, for the approver and the confirmation page (ANF-KERN-608, ANF-KERN-423).
     */
    case SettingsWeakenSummary = 'settings_weaken_summary';
    /**
     * Subject of the mail to every administrator after a weakening change (ANF-KERN-608).
     */
    case SettingsWeakenedSubject = 'settings_weakened_subject';
    /**
     * Mail to every administrator after a weakening change (ANF-KERN-608).
     */
    case SettingsWeakenedBody = 'settings_weakened_body';
    /**
     * Button on the settings page in a session of the emergency access (ANF-KERN-408).
     */
    case EmergencyRelinkButton = 'emergency_relink_button';
    /**
     * What the new link after the emergency access does (ANF-KERN-408).
     */
    case EmergencyRelinkSummary = 'emergency_relink_summary';
    /**
     * Subject of the mail to every account with backend access after the new link (ANF-KERN-408).
     */
    case EmergencyRelinkedSubject = 'emergency_relinked_subject';
    /**
     * Mail to every account with backend access after the new link (ANF-KERN-408).
     */
    case EmergencyRelinkedBody = 'emergency_relinked_body';
    /**
     * The one message after a Tuurio sign-in without a link that creates no account at once (ANF-KERN-120).
     */
    case AccessUnderReview = 'access_under_review';
    /**
     * Waiting-room reason (a): linking automatically is off (ANF-KERN-104, ANF-KERN-112).
     */
    case WaitingReasonAutoLinkOff = 'waiting_reason_auto_link_off';
    /**
     * Waiting-room reason (b), with the warning of ANF-KERN-113.
     */
    case WaitingReasonAlreadyLinked = 'waiting_reason_already_linked';
    /**
     * Waiting-room reason (c): the account has backend access (ANF-KERN-104, ANF-KERN-105).
     */
    case WaitingReasonBackendAccess = 'waiting_reason_backend_access';
    /**
     * Waiting-room reason (d): the account was unlinked and its address is unchecked (ANF-KERN-122).
     */
    case WaitingReasonAddressUnverified = 'waiting_reason_address_unverified';
    /**
     * Waiting-room reason (e): several accounts have the address.
     */
    case WaitingReasonSeveralAccounts = 'waiting_reason_several_accounts';
    /**
     * Waiting-room reason (f): no stored address, or the e-mail failed.
     */
    case WaitingReasonNoAddress = 'waiting_reason_no_address';
    /**
     * Waiting-room reason: no account has the address and creating accounts automatically is off (UC-10 5b).
     */
    case WaitingReasonAutoCreateOff = 'waiting_reason_auto_create_off';
    /**
     * Waiting-room reason: no default role for new accounts is set.
     */
    case WaitingReasonNoDefaultRole = 'waiting_reason_no_default_role';
    /**
     * Waiting-room reason: the default role gives backend access (ANF-KERN-116 (2), ANF-KERN-139 (3)).
     */
    case WaitingReasonDefaultRoleBackend = 'waiting_reason_default_role_backend';
    /**
     * Waiting-room reason: every account of this kind has backend access (ANF-KERN-141 (3)).
     */
    case WaitingReasonPoolAlwaysBackend = 'waiting_reason_pool_always_backend';
    /**
     * Waiting-room reason: the account is no member of the area (ANF-KERN-139 (2)).
     */
    case WaitingReasonNotMember = 'waiting_reason_not_member';
    /**
     * Reason in the waiting room: the account comes from the registration form of another extension
     * (ANF-KERN-145).
     */
    case WaitingReasonFormRegistration = 'waiting_reason_form_registration';
    /**
     * Prominent warning in the waiting room (ANF-KERN-113).
     */
    case WaitingWarningOtherPerson = 'waiting_warning_other_person';
    /**
     * Subject of the e-mail to the administrators when the hourly limit of new entries is reached (ANF-KERN-115).
     */
    case WaitingLimitSubject = 'waiting_limit_subject';
    /**
     * Text of that e-mail.
     */
    case WaitingLimitBody = 'waiting_limit_body';
    /**
     * Subject of the e-mail to the linked administrators when an account with backend access waits (ANF-KERN-114 (3)).
     */
    case WaitingBackendSubject = 'waiting_backend_subject';
    /**
     * Text of that e-mail.
     */
    case WaitingBackendBody = 'waiting_backend_body';
    /**
     * Subject of the e-mail when the default role gives backend access (ANF-KERN-116 (2), ANF-KERN-139 (3)).
     */
    case DefaultRoleBackendSubject = 'default_role_backend_subject';
    /**
     * Text of that e-mail.
     */
    case DefaultRoleBackendBody = 'default_role_backend_body';
    /**
     * The default role in the e-mail about it, by its name (ANF-KERN-116).
     */
    case DefaultRoleNamed = 'default_role_named';
    /**
     * The default role in the e-mail about it, where the system did not name it (ANF-KERN-116).
     */
    case DefaultRoleUnnamed = 'default_role_unnamed';
    /**
     * Subject of the e-mail when a new account could not be withdrawn and was made unusable (ANF-KERN-142 (2)).
     */
    case AccountDisabledSubject = 'account_disabled_subject';
    /**
     * Text of that e-mail.
     */
    case AccountDisabledBody = 'account_disabled_body';
    /**
     * The form of the waiting room or another account form is no longer valid.
     */
    case WaitingExpired = 'waiting_expired';
    /**
     * Another administrator decided first (ANF-KERN-109 (2)).
     */
    case WaitingAlreadyDecided = 'waiting_already_decided';
    /**
     * The administrator is not responsible (ANF-KERN-140).
     */
    case WaitingNotAllowed = 'waiting_not_allowed';
    /**
     * Rejected.
     */
    case WaitingRejected = 'waiting_rejected';
    /**
     * A refusal was taken back (ANF-KERN-115).
     */
    case WaitingRefusalRevoked = 'waiting_refusal_revoked';
    /**
     * The state changed since the decision began (ANF-KERN-109).
     */
    case WaitingStateChanged = 'waiting_state_changed';
    /**
     * Linked from the waiting room.
     */
    case WaitingLinked = 'waiting_linked';
    /**
     * A new account was created and linked.
     */
    case WaitingCreated = 'waiting_created';
    /**
     * Subject of the confirmation e-mail (ANF-KERN-106).
     */
    case LinkRequestSubject = 'link_request_subject';
    /**
     * Text of the confirmation e-mail; the link opens a page that asks before anything is connected (ANF-KERN-106, ANF-KERN-107).
     */
    case LinkRequestBody = 'link_request_body';
    /**
     * Question of the confirmation page, shown with both accounts (ANF-KERN-107 (3)).
     */
    case LinkConfirmQuestion = 'link_confirm_question';
    /**
     * Heading of the confirmation page of a link (ANF-KERN-107).
     */
    case LinkConfirmHeading = 'link_confirm_heading';
    /**
     * What connecting changes, shown before the decision (ANF-KERN-107, UC-11).
     */
    case LinkConfirmEffect = 'link_confirm_effect';
    /**
     * Warning on the confirmation page: connect only a request of one's own (UC-11 F5).
     */
    case LinkConfirmOnlyIfRequested = 'link_confirm_only_if_requested';
    /**
     * Button that confirms the link.
     */
    case LinkConfirmButton = 'link_confirm_button';
    /**
     * Button that declines the link.
     */
    case LinkDeclineButton = 'link_decline_button';
    /**
     * The link was opened in another browser (ANF-KERN-108).
     */
    case LinkRenewedSignInNeeded = 'link_renewed_sign_in_needed';
    /**
     * Button that starts the renewed sign-in.
     */
    case LinkRenewedSignInButton = 'link_renewed_sign_in_button';
    /**
     * The link is used, expired or void (ANF-KERN-106, ANF-KERN-110).
     */
    case LinkRequestInvalid = 'link_request_invalid';
    /**
     * The link was confirmed.
     */
    case LinkConfirmed = 'link_confirmed';
    /**
     * The link was confirmed and the sign-in that followed at once succeeded (UC-11, result).
     */
    case LinkConfirmedSignedIn = 'link_confirmed_signed_in';
    /**
     * The link was declined (ANF-KERN-107 (2)).
     */
    case LinkDeclined = 'link_declined';
    /**
     * Something changed before the link was stored (ANF-KERN-109).
     */
    case LinkStateChanged = 'link_state_changed';
    /**
     * Question to the owner of an account with backend access about a new address (ANF-KERN-126).
     */
    case EmailConfirmQuestion = 'email_confirm_question';
    /**
     * Button that accepts the new address.
     */
    case EmailConfirmButton = 'email_confirm_button';
    /**
     * Button that rejects the new address.
     */
    case EmailRejectButton = 'email_reject_button';
    /**
     * The form is no longer valid or no address waits.
     */
    case EmailConfirmExpired = 'email_confirm_expired';
    /**
     * The new address was taken over.
     */
    case EmailConfirmed = 'email_confirmed';
    /**
     * The new address was rejected (ANF-KERN-126 (3)).
     */
    case EmailRejected = 'email_rejected';
    /**
     * Another account holds the new address (ANF-KERN-127).
     */
    case EmailConflict = 'email_conflict';
    /**
     * Subject of the e-mail to the new address after a takeover (ANF-KERN-128).
     */
    case EmailTakenOverNewSubject = 'email_taken_over_new_subject';
    /**
     * Text of that e-mail.
     */
    case EmailTakenOverNewBody = 'email_taken_over_new_body';
    /**
     * Subject of the e-mail to the previous address after a takeover; it never names the new address (ANF-KERN-128).
     */
    case EmailTakenOverOldSubject = 'email_taken_over_old_subject';
    /**
     * Text of that e-mail; it never names the new address.
     */
    case EmailTakenOverOldBody = 'email_taken_over_old_body';
    /**
     * Subject of the warning to the previous address of an account with backend access (ANF-KERN-126).
     */
    case EmailPendingOldSubject = 'email_pending_old_subject';
    /**
     * Text of that warning; it never names the new address.
     */
    case EmailPendingOldBody = 'email_pending_old_body';
    /**
     * Subject of the warning to the other linked administrators (ANF-KERN-126).
     */
    case EmailPendingAdminsSubject = 'email_pending_admins_subject';
    /**
     * Text of that warning; it never names the new address.
     */
    case EmailPendingAdminsBody = 'email_pending_admins_body';
    /**
     * Subject of the report of a rejected address (ANF-KERN-126 (3)).
     */
    case EmailRejectedAdminsSubject = 'email_rejected_admins_subject';
    /**
     * Text of that report.
     */
    case EmailRejectedAdminsBody = 'email_rejected_admins_body';
    /**
     * Subject of the report of an address conflict (ANF-KERN-127).
     */
    case EmailConflictAdminsSubject = 'email_conflict_admins_subject';
    /**
     * Text of that report.
     */
    case EmailConflictAdminsBody = 'email_conflict_admins_body';
    /**
     * Subject of the report that a linked account got backend access (ANF-KERN-124).
     */
    case RightsRaisedSubject = 'rights_raised_subject';
    /**
     * Text of that report.
     */
    case RightsRaisedBody = 'rights_raised_body';
    /**
     * What follows from removing a link (ANF-KERN-121, ANF-KERN-122).
     */
    case UnlinkConsequence = 'unlink_consequence';
    /**
     * Extra warning for an account with backend access (ANF-KERN-121).
     */
    case UnlinkBackendWarning = 'unlink_backend_warning';
    /**
     * Clear warning when an access path remains (ANF-KERN-123).
     */
    case UnlinkLastPathWarning = 'unlink_last_path_warning';
    /**
     * The warning of its own before the link of the last other linked administrator is removed: after
     * it one account is the only linked administrator; it is confirmed like the general warning
     * (ANF-KERN-123, criterion (4)).
     */
    case UnlinkSoleAdminWarning = 'unlink_sole_admin_warning';
    /**
     * The same warning on the page of the host that asks before it deletes an account (ANF-KERN-123,
     * criterion (5)).
     */
    case DeleteSoleAdminWarning = 'delete_sole_admin_warning';
    /**
     * The same warning right after the host took the rights of an administrator from an account, where
     * the host does not ask before (ANF-KERN-123, criterion (6)).
     */
    case RightsSoleAdminWarning = 'rights_sole_admin_warning';
    /**
     * Subject of the e-mail to the affected account and the remaining administrator when only one
     * linked administrator is left; `%1$s` is the website's address (ANF-KERN-123, ANF-KERN-130).
     */
    case SoleAdminLeftSubject = 'sole_admin_left_subject';
    /**
     * Text of that e-mail after the link was removed: what happened, who did it and what applies now;
     * `%1$s` the website's address, `%2$s` the affected account, `%3$s` the acting account, `%4$s` the
     * provider (ANF-KERN-123).
     */
    case SoleAdminLeftUnlinkedBody = 'sole_admin_left_unlinked_body';
    /**
     * Text of that e-mail when the account is deleted; the same values (ANF-KERN-123, ANF-KERN-130).
     */
    case SoleAdminLeftDeletedBody = 'sole_admin_left_deleted_body';
    /**
     * Text of that e-mail after the account lost the rights of an administrator; the same values
     * (ANF-KERN-123).
     */
    case SoleAdminLeftRightsBody = 'sole_admin_left_rights_body';
    /**
     * Text of that e-mail when no acting account is known, for example after a program of the host
     * changed the account; `%1$s` the website's address, `%2$s` the affected account, `%3$s` the
     * provider (ANF-KERN-123).
     */
    case SoleAdminLeftBody = 'sole_admin_left_body';
    /**
     * Unlinking refused because no access path would remain (ANF-KERN-123).
     */
    case UnlinkRefusedLastPath = 'unlink_refused_last_path';
    /**
     * The form is no longer valid.
     */
    case UnlinkExpired = 'unlink_expired';
    /**
     * The link changed meanwhile.
     */
    case UnlinkStateChanged = 'unlink_state_changed';
    /**
     * The link was removed.
     */
    case Unlinked = 'unlinked';
    /**
     * Subject of the e-mail after removing a link (ANF-KERN-121).
     */
    case UnlinkNoticeSubject = 'unlink_notice_subject';
    /**
     * Text of that e-mail.
     */
    case UnlinkNoticeBody = 'unlink_notice_body';
    /**
     * An administrator confirmed the stored address (ANF-KERN-122, ANF-KERN-127).
     */
    case AddressConfirmed = 'address_confirmed';
    /**
     * Warning before the host withdraws rights or deletes the last account with an access path (ANF-KERN-123).
     */
    case LastAccessPathWarning = 'last_access_path_warning';
    /**
     * Shown after a website account was deleted (ANF-KERN-130).
     */
    case AccountDeletedTuurioStays = 'account_deleted_tuurio_stays';
    /**
     * Subject of the hint instead of a password link for a linked account (ANF-KERN-402 (2)).
     */
    case ForgotPasswordLinkedSubject = 'forgot_password_linked_subject';
    /**
     * Text of that hint; it contains no link to set a password.
     */
    case ForgotPasswordLinkedBody = 'forgot_password_linked_body';
    /**
     * Summary of the critical operation that links a waiting sign-in with an account with backend access,
     * naming the account and the address at Tuurio, so whoever approves sees whom it concerns (ANF-KERN-422,
     * UC-25 step 4).
     */
    case CriticalLinkBackendSummary = 'critical_link_backend_summary';
    /**
     * The form of {@see self::CriticalLinkBackendSummary} for e-mails: it names the website account only,
     * not the address at Tuurio, which the pages of the administration show (UC-25 steps 3, 4 and 6;
     * data minimisation, GDPR Art. 5 (1) (c)).
     */
    case CriticalLinkBackendMailSummary = 'critical_link_backend_mail_summary';
    /**
     * Summary of the critical operation that removes the link of an account with backend access, naming the
     * account (ANF-KERN-422, UC-25 step 4).
     */
    case CriticalUnlinkBackendSummary = 'critical_unlink_backend_summary';
    /**
     * Summary of the critical operation that confirms the own new address of an account with backend access (ANF-KERN-422).
     */
    case CriticalConfirmEmailSummary = 'critical_confirm_email_summary';
    /**
     * Label: last sign-in through the sign-in service (ANF-KERN-112, ANF-KERN-129).
     */
    case LabelLastSignIn = 'label_last_sign_in';
    /**
     * Label: when the address was last taken over (ANF-KERN-122).
     */
    case LabelAddressTakenOver = 'label_address_taken_over';
    /**
     * Label of the state "address unchecked" (ANF-KERN-129).
     */
    case LabelAddressUnverified = 'label_address_unverified';
    /**
     * Label of the state "address reconciliation open" (ANF-KERN-129).
     */
    case LabelAddressConflict = 'label_address_conflict';
    /**
     * Subject of the first e-mail about a disruption (ANF-KERN-505).
     */
    case IncidentSubject = 'incident_subject';
    /**
     * Subject of the one reminder about a lasting disruption (ANF-KERN-505).
     */
    case IncidentReminderSubject = 'incident_reminder_subject';
    /**
     * Subject of the all-clear after a disruption (ANF-KERN-505).
     */
    case IncidentResolvedSubject = 'incident_resolved_subject';
    /**
     * Text of the all-clear after a disruption (ANF-KERN-505).
     */
    case IncidentResolvedBody = 'incident_resolved_body';
    /**
     * The first line of the reminder about a disruption: since when it lasts (ANF-KERN-505).
     */
    case IncidentReminderSince = 'incident_reminder_since';
    /**
     * E-mail text, Tuurio cannot be reached (ANF-KERN-505).
     */
    case IncidentUnreachable = 'incident_unreachable';
    /**
     * E-mail text, the certificate of Tuurio does not verify (ANF-KERN-505, 507).
     */
    case IncidentCertificateInvalid = 'incident_certificate_invalid';
    /**
     * E-mail text, the list of trusted authorities on the server is outdated (ANF-KERN-507).
     */
    case IncidentServerTrustOutdated = 'incident_server_trust_outdated';
    /**
     * E-mail text, the tenant's discovery cannot be used (ANF-KERN-505).
     */
    case IncidentDiscoveryUnusable = 'incident_discovery_unusable';
    /**
     * E-mail text, the tenant's key set cannot be used (ANF-KERN-505).
     */
    case IncidentKeySetUnusable = 'incident_key_set_unusable';
    /**
     * E-mail text, Tuurio's key does not fit (ANF-KERN-509).
     */
    case IncidentKeyMismatch = 'incident_key_mismatch';
    /**
     * E-mail text, the registered addresses no longer fit, without a link (ANF-KERN-505, 621 D11).
     */
    case IncidentAddressesChanged = 'incident_addresses_changed';
    /**
     * E-mail text, the registered addresses no longer fit, with the link from the guided setup (ANF-KERN-505, 621 D11).
     */
    case IncidentAddressesChangedLink = 'incident_addresses_changed_link';
    /**
     * E-mail text, Tuurio rejects the access data, without a link (ANF-KERN-505, 623).
     */
    case IncidentCredentialsRejected = 'incident_credentials_rejected';
    /**
     * E-mail text, Tuurio rejects the access data, with the link from the guided setup (ANF-KERN-505, 623).
     */
    case IncidentCredentialsRejectedLink = 'incident_credentials_rejected_link';
    /**
     * E-mail text, Tuurio refused with access_denied, without a link (ANF-KERN-506).
     */
    case IncidentUserLimit = 'incident_user_limit';
    /**
     * E-mail text, Tuurio refused with access_denied, with the link from the guided setup (ANF-KERN-506).
     */
    case IncidentUserLimitLink = 'incident_user_limit_link';
    /**
     * Disruption: Tuurio refuses the scopes of the client of the website, also without `profile` (ANF-KERN-505, ANF-KERN-301).
     */
    case IncidentScopeRefused = 'incident_scope_refused';
    /**
     * Disruption: Tuurio refuses the scopes of the client of the website, also without `profile`, with the link to the tenant's administration (ANF-KERN-505, ANF-KERN-301).
     */
    case IncidentScopeRefusedLink = 'incident_scope_refused_link';
    /**
     * E-mail text, the clock of the server deviates (ANF-KERN-508).
     */
    case IncidentClockSkew = 'incident_clock_skew';
    /**
     * E-mail text, the stored client secret can no longer be read (ANF-KERN-505, 623).
     */
    case IncidentSecretUnreadable = 'incident_secret_unreadable';
    /**
     * E-mail text, logout notifications probably do not reach the website (ANF-KERN-623, 632).
     */
    case IncidentLogoutUnreachable = 'incident_logout_unreachable';
    /**
     * E-mail text, the emergency access is open (ANF-KERN-623, 621 D6).
     */
    case IncidentEmergencyAccessOpen = 'incident_emergency_access_open';
    /**
     * Result of a check that could not run (ANF-KERN-621, UC-03 F1).
     */
    case DiagnosisCheckFailed = 'diagnosis_check_failed';
    /**
     * Result of a check that needs the connection, before the setup (ANF-KERN-621).
     */
    case DiagnosisNotConnected = 'diagnosis_not_connected';
    /**
     * D1 in order (ANF-KERN-621).
     */
    case DiagnosisDiscoveryOk = 'diagnosis_discovery_ok';
    /**
     * D1 failed: Tuurio cannot be reached or is entered wrongly (ANF-KERN-621, UC-03).
     */
    case DiagnosisDiscoveryFailed = 'diagnosis_discovery_failed';
    /**
     * D2 in order (ANF-KERN-621).
     */
    case DiagnosisKeysOk = 'diagnosis_keys_ok';
    /**
     * D2 failed: the signing key cannot be loaded (ANF-KERN-621, UC-03).
     */
    case DiagnosisKeysFailed = 'diagnosis_keys_failed';
    /**
     * D2 not checked, because D1 failed (ANF-KERN-621).
     */
    case DiagnosisKeysNotChecked = 'diagnosis_keys_not_checked';
    /**
     * D3 in order, with the remaining days (ANF-KERN-621).
     */
    case DiagnosisCertificateOk = 'diagnosis_certificate_ok';
    /**
     * D3 hint: the certificate expires soon (ANF-KERN-621).
     */
    case DiagnosisCertificateExpiring = 'diagnosis_certificate_expiring';
    /**
     * D3 failed: the certificate of Tuurio does not verify (ANF-KERN-621, 507, UC-03).
     */
    case DiagnosisCertificateInvalid = 'diagnosis_certificate_invalid';
    /**
     * D3 failed: the list of trusted authorities on the server is outdated (ANF-KERN-507).
     */
    case DiagnosisServerTrustOutdated = 'diagnosis_server_trust_outdated';
    /**
     * D3 not checked (ANF-KERN-621).
     */
    case DiagnosisCertificateNotChecked = 'diagnosis_certificate_not_checked';
    /**
     * D4 in order, with the sender address for firewalls (ANF-KERN-621, 632).
     */
    case DiagnosisLogoutOk = 'diagnosis_logout_ok';
    /**
     * D4 failed, or the operator knows logout notifications do not arrive: sender address, date and consequence (ANF-KERN-621, 632).
     */
    case DiagnosisLogoutUnreachable = 'diagnosis_logout_unreachable';
    /**
     * D6 in order (ANF-KERN-621).
     */
    case DiagnosisEmergencyClosed = 'diagnosis_emergency_closed';
    /**
     * D6: the emergency access is open (ANF-KERN-621, UC-03).
     */
    case DiagnosisEmergencyOpen = 'diagnosis_emergency_open';
    /**
     * D7 in order (ANF-KERN-621, 510).
     */
    case DiagnosisRefusalsNormal = 'diagnosis_refusals_normal';
    /**
     * D7 hint: an accumulation of refused sign-ins (ANF-KERN-621, 510, UC-03).
     */
    case DiagnosisRefusalsAccumulated = 'diagnosis_refusals_accumulated';
    /**
     * D8 in order (ANF-KERN-621).
     */
    case DiagnosisNothingPending = 'diagnosis_nothing_pending';
    /**
     * D8 hint: people waiting for approval (ANF-KERN-621, UC-03).
     */
    case DiagnosisPeopleWaiting = 'diagnosis_people_waiting';
    /**
     * D8 hint: one person waiting for approval, the singular of {@see self::DiagnosisPeopleWaiting}
     * (ANF-KERN-621, UC-03).
     */
    case DiagnosisOnePersonWaiting = 'diagnosis_one_person_waiting';
    /**
     * D8 hint: links whose account no longer exists (ANF-KERN-621).
     */
    case DiagnosisOrphanedLinks = 'diagnosis_orphaned_links';
    /**
     * D9 in order, with the version (ANF-KERN-621).
     */
    case DiagnosisUpToDate = 'diagnosis_up_to_date';
    /**
     * D9 hint: an update is available (ANF-KERN-621).
     */
    case DiagnosisUpdateAvailable = 'diagnosis_update_available';
    /**
     * D9 error: a security update is available (ANF-KERN-621, UC-03).
     */
    case DiagnosisSecurityUpdate = 'diagnosis_security_update';
    /**
     * D11 in order (ANF-KERN-621).
     */
    case DiagnosisAddressesFit = 'diagnosis_addresses_fit';
    /**
     * D11 failed: the address of the website changed (ANF-KERN-621, UC-03).
     */
    case DiagnosisAddressesChanged = 'diagnosis_addresses_changed';
    /**
     * D11 not checked: no record of the registered addresses (ANF-KERN-621).
     */
    case DiagnosisAddressesUnknown = 'diagnosis_addresses_unknown';
    /**
     * D12 in order (ANF-KERN-621, 623).
     */
    case DiagnosisCredentialsAccepted = 'diagnosis_credentials_accepted';
    /**
     * D12 failed: Tuurio rejects the access data (ANF-KERN-621, 623, UC-03).
     */
    case DiagnosisCredentialsRejected = 'diagnosis_credentials_rejected';
    /**
     * D12 not checked (ANF-KERN-623).
     */
    case DiagnosisCredentialsNotChecked = 'diagnosis_credentials_not_checked';
    /**
     * D12 failed: the stored secret can no longer be read (ANF-KERN-623, UC-03).
     */
    case DiagnosisSecretUnreadable = 'diagnosis_secret_unreadable';
    /**
     * D13 in order (ANF-KERN-621).
     */
    case DiagnosisTestMailSent = 'diagnosis_test_mail_sent';
    /**
     * D13 failed (ANF-KERN-621, UC-03).
     */
    case DiagnosisTestMailFailed = 'diagnosis_test_mail_failed';
    /**
     * Subject of the test e-mail of D13 (ANF-KERN-621).
     */
    case TestMailSubject = 'test_mail_subject';
    /**
     * Text of the test e-mail of D13 (ANF-KERN-621).
     */
    case TestMailBody = 'test_mail_body';
    /**
     * D14 in order (ANF-KERN-621).
     */
    case DiagnosisReturnReachable = 'diagnosis_return_reachable';
    /**
     * D14 failed: a block answers instead of the return address (ANF-KERN-621, UC-03).
     */
    case DiagnosisReturnBlocked = 'diagnosis_return_blocked';
    /**
     * D14 hint: the call from inside was not possible (ANF-KERN-621, UC-03).
     */
    case DiagnosisReturnNotTestable = 'diagnosis_return_not_testable';
    /**
     * The clock of the server agrees with Tuurio's (ANF-KERN-508).
     */
    case DiagnosisClockOk = 'diagnosis_clock_ok';
    /**
     * The clock of the server deviates (ANF-KERN-508).
     */
    case DiagnosisClockSkew = 'diagnosis_clock_skew';
    /**
     * The clock could not be compared (ANF-KERN-508).
     */
    case DiagnosisClockNotChecked = 'diagnosis_clock_not_checked';
    /**
     * Step of the test sign-in: forwarding to Tuurio (ANF-KERN-622).
     */
    case TestSignInStepRedirect = 'test_sign_in_step_redirect';
    /**
     * Step of the test sign-in: return from Tuurio (ANF-KERN-622).
     */
    case TestSignInStepReturn = 'test_sign_in_step_return';
    /**
     * Step of the test sign-in: redeeming the code (ANF-KERN-622).
     */
    case TestSignInStepRedeem = 'test_sign_in_step_redeem';
    /**
     * Step of the test sign-in: checking the ID token (ANF-KERN-622).
     */
    case TestSignInStepToken = 'test_sign_in_step_token';
    /**
     * D10 in order (ANF-KERN-622).
     */
    case TestSignInPassed = 'test_sign_in_passed';
    /**
     * D10 failed at a step (ANF-KERN-622).
     */
    case TestSignInFailed = 'test_sign_in_failed';
    /**
     * Heading of the audit report: versions (ANF-KERN-625).
     */
    case AuditReportVersions = 'audit_report_versions';
    /**
     * Heading of the audit report and the handover: settings and their changes (ANF-KERN-625, 626).
     */
    case AuditReportSettings = 'audit_report_settings';
    /**
     * Heading of the audit report: linked accounts (ANF-KERN-625).
     */
    case AuditReportLinkedAccounts = 'audit_report_linked_accounts';
    /**
     * Heading of the audit report: state of the hardening (ANF-KERN-625, 426).
     */
    case AuditReportHardening = 'audit_report_hardening';
    /**
     * Heading of the audit report and the handover: result of the diagnosis (ANF-KERN-625, 626).
     */
    case AuditReportDiagnosis = 'audit_report_diagnosis';
    /**
     * Heading of the audit report: emergency access open or closed (ANF-KERN-625).
     */
    case AuditReportEmergencyAccess = 'audit_report_emergency_access';
    /**
     * Heading of the audit report: excerpt of the log (ANF-KERN-625).
     */
    case AuditReportLog = 'audit_report_log';
    /**
     * Heading of the audit report: documents of the version (ANF-KERN-625).
     */
    case AuditReportReferences = 'audit_report_references';
    /**
     * Heading of the audit report: limits (ANF-KERN-625, 427).
     */
    case AuditReportLimits = 'audit_report_limits';
    /**
     * Heading of the audit report: principal decisions still open (ANF-KERN-625).
     */
    case AuditReportOpenDecisions = 'audit_report_open_decisions';
    /**
     * Limit in the audit report: the protection level Tuurio claims (ANF-KERN-625).
     */
    case AuditLimitProtectionLevel = 'audit_limit_protection_level';
    /**
     * Limit in the audit report: Tuurio itself holds no ISO 27001 certification (ANF-KERN-625).
     */
    case AuditLimitNoCertification = 'audit_limit_no_certification';
    /**
     * Heading of the handover: the linked administrators (ANF-KERN-626).
     */
    case HandoverAdministrators = 'handover_administrators';
    /**
     * Heading of the handover: the emergency access (ANF-KERN-626).
     */
    case HandoverEmergencyAccess = 'handover_emergency_access';
    /**
     * Instructions for the emergency access in the handover (ANF-KERN-626).
     */
    case HandoverEmergencyAccessText = 'handover_emergency_access_text';
    /**
     * Heading of the handover: who owns the tenant (ANF-KERN-626).
     */
    case HandoverTenantOwner = 'handover_tenant_owner';
    /**
     * Note in the handover on the owner of the tenant and what follows from it (ANF-KERN-626).
     */
    case HandoverTenantOwnerText = 'handover_tenant_owner_text';
    /**
     * No disruption is open (ANF-KERN-505).
     */
    case DiagnosisIncidentsNone = 'diagnosis_incidents_none';
    /**
     * Disruptions are open and the administrators were informed (ANF-KERN-505).
     */
    case DiagnosisIncidentsOpen = 'diagnosis_incidents_open';
    /**
     * Diagnosis: Tuurio refuses the scopes of the client of the website, also without `profile` (ANF-KERN-505, ANF-KERN-301).
     */
    case DiagnosisScopeRefused = 'diagnosis_scope_refused';
    /**
     * A disruption is open and its e-mail reached nobody (ANF-KERN-505 (2)).
     */
    case DiagnosisIncidentsNotSent = 'diagnosis_incidents_not_sent';
    /**
     * Diagnosis and notice in the administration: Tuurio refuses `profile`, with the instruction (ANF-KERN-143 (2), (3)).
     */
    case DiagnosisProfileMissing = 'diagnosis_profile_missing';
    /**
     * Diagnosis: no refusal of `profile` is open (ANF-KERN-143).
     */
    case DiagnosisProfileOk = 'diagnosis_profile_ok';
    /**
     * E-mail subject: Tuurio refuses `profile`, at the first refusal (ANF-KERN-143 (1)).
     */
    case ProfileMissingSubject = 'profile_missing_subject';
    /**
     * E-mail subject: Tuurio still refuses `profile`, the daily reminder (ANF-KERN-143 (1)).
     */
    case ProfileMissingReminderSubject = 'profile_missing_reminder_subject';
    /**
     * E-mail text: Tuurio refuses `profile`, with the instruction (ANF-KERN-143 (1)).
     */
    case ProfileMissingBody = 'profile_missing_body';
    /**
     * E-mail text: Tuurio refuses `profile`, with the instruction and the link to the tenant's administration (ANF-KERN-143 (1)).
     */
    case ProfileMissingBodyLink = 'profile_missing_body_link';
    /**
     * The first line of the reminder that names from the sign-in service do not arrive: since when (ANF-KERN-634).
     */
    case ProfileMissingSince = 'profile_missing_since';
    /**
     * A guided setup is already open; it is replaced only after a confirmation (ANF-KERN-136, ANF-KERN-602 (f)).
     */
    case GuidedRunOpen = 'guided_run_open';
    /**
     * Tick box that confirms replacing the open guided setup (ANF-KERN-136).
     */
    case GuidedReplaceRunConfirm = 'guided_replace_run_confirm';
    /**
     * Why the record of an account locked at switching off stays after a deletion (ANF-KERN-633, ANF-KERN-630).
     */
    case PersonalDataKeptLock = 'personal_data_kept_lock';
    /**
     * Subject of the e-mail to the linked administrators when an account reached the daily limit of confirmation e-mails (ANF-KERN-115 (2)).
     */
    case LinkLimitSubject = 'link_limit_subject';
    /**
     * Text of that e-mail.
     */
    case LinkLimitBody = 'link_limit_body';
    /**
     * The warning before the own domain is activated at Tuurio (ANF-KERN-135).
     */
    case TenantChangePasskeyWarning = 'tenant_change_passkey_warning';
    /**
     * What the change of the tenant domain does (UC-06).
     */
    case TenantChangeExplanation = 'tenant_change_explanation';
    /**
     * Label of the checkbox that confirms the passkey warning (ANF-KERN-135 (2)).
     */
    case TenantChangeWarningConfirm = 'tenant_change_warning_confirm';
    /**
     * Button that checks the new address and starts the sign-in through it.
     */
    case TenantChangeStartButton = 'tenant_change_start_button';
    /**
     * The passkey warning was not confirmed (ANF-KERN-135 (2)).
     */
    case TenantChangeWarningRequired = 'tenant_change_warning_required';
    /**
     * The entry is no other tenant domain.
     */
    case TenantChangeInvalid = 'tenant_change_invalid';
    /**
     * The new address does not answer as a tenant domain yet (ANF-KERN-133 (3)).
     */
    case TenantChangeNotActive = 'tenant_change_not_active';
    /**
     * The sign-in through the new address does not belong to the same tenant or account (ANF-KERN-133 (1), (2), (4)).
     */
    case TenantChangeOtherTenant = 'tenant_change_other_tenant';
    /**
     * The change is no longer valid.
     */
    case TenantChangeExpired = 'tenant_change_expired';
    /**
     * Summary of the critical operation that changes the tenant domain (ANF-KERN-422).
     */
    case TenantChangeSummary = 'tenant_change_summary';
    /**
     * Subject of the e-mail to the administrators after the change (ANF-KERN-134).
     */
    case TenantChangedAdminsSubject = 'tenant_changed_admins_subject';
    /**
     * Text of that e-mail.
     */
    case TenantChangedAdminsBody = 'tenant_changed_admins_body';
    /**
     * Subject of the notice to every moved account (ANF-KERN-111).
     */
    case TenantChangedNoticeSubject = 'tenant_changed_notice_subject';
    /**
     * Text of that notice.
     */
    case TenantChangedNoticeBody = 'tenant_changed_notice_body';
    /**
     * Where the settings page offers to change the tenant domain, after the passkey warning (ANF-KERN-135 (1), UC-06 step 2).
     */
    case SettingsTenantChangeOffer = 'settings_tenant_change_offer';
    /**
     * Another step of the guided setup is running; one step at a time (ANF-KERN-602 (d), (f)).
     */
    case GuidedBusy = 'guided_busy';
    /**
     * Why the record "address unchecked" of an account stays after a deletion (ANF-KERN-633, ANF-KERN-122).
     */
    case PersonalDataKeptAddressBlock = 'personal_data_kept_address_block';
    /**
     * A setting whose switching on weakens the protection (ANF-KERN-608).
     */
    case SettingRenewOn = 'setting_renew_on';
    /**
     * A setting whose switching off weakens the protection (ANF-KERN-608).
     */
    case SettingRenewOff = 'setting_renew_off';
    /**
     * A time whose lengthening weakens the protection (ANF-KERN-608).
     */
    case SettingRenewLonger = 'setting_renew_longer';
    /**
     * A list of servers whose new entries weaken the protection (ANF-KERN-608).
     */
    case SettingRenewNewAddress = 'setting_renew_new_address';
    /**
     * A limit whose raising weakens the protection (ANF-KERN-608).
     */
    case SettingRenewHigher = 'setting_renew_higher';
    /**
     * A change that asked for a renewed sign-in has not been completed yet (ANF-KERN-608, UC-15 F1).
     */
    case CriticalOperationPending = 'critical_operation_pending';
    /**
     * Returns the English source text.
     *
     * @return string One sentence, or a button label; `%1$s`, `%2$s` mark the places that
     *                {@see self::placeholders()} describes.
     */
    public function english(): string
    {
        return match ($this) {
            self::SignInCancelled => 'The sign-in was not completed. You can try again.',
            self::SignInExpired => 'This sign-in is no longer valid. Please sign in again.',
            self::SignInFormExpired => 'This sign-in form has expired. Please click the button to sign in with %1$s once more.',
            self::SignInFailed => 'The sign-in could not be confirmed. Please try again.',
            self::SignInContact => 'If you need help, please contact: %1$s',
            self::SignInNotSetUp => 'Signing in with %1$s is not fully set up on this website yet. Please tell the operator of this website.',
            self::SignInOtherAccount => 'Which account do you want to use?',
            self::SignInOtherAccountExplain => 'You are signed in to %1$s with a different e-mail address from the one you entered.',
            self::LabelEmailEntered => 'E-mail address you entered',
            self::LabelSignedInAs => 'Signed in to %1$s as',
            self::SignInOtherAccountHint => 'If this is not your account, sign in with a different account. %1$s will ask you to sign in again.',
            self::SignInOtherAccountContinue => 'Continue with %1$s',
            self::SignInOtherAccountSwitch => 'Sign in with a different account',
            self::TuurioUnreachable => 'The sign-in service cannot be reached at the moment. Please try again later.',
            self::SignInNotPossible => 'You cannot sign in to this website with this account at %1$s. Please contact the operator of this website.',
            self::UserLimitReached => 'Signing in is not possible at the moment. The operator has been informed.',
            self::SignInPaused => 'Too many attempts. Please wait a few minutes and try again.',
            self::SignInUnavailable => 'Signing in is not set up on this website yet. Please try again later or contact the operator of this website.',
            self::ButtonTuurio => 'Sign in with Tuurio',
            self::ButtonTenant => 'Sign in with %1$s',
            self::ButtonNeutral => 'Sign in',
            self::SignOutQuestion => 'Sign out of %1$s too?',
            self::SignOutHeading => 'Signed out of this website',
            self::SignOutConsequence => 'If you stay signed in to %1$s, you or the next person on this device can sign in here and on other websites without entering anything. Signing out ends your %1$s session for other websites too.',
            self::SignOutConfirmationNote => 'This website can confirm your sign-out at %1$s only after you return. If you do not come back here, open your account page at %1$s and sign out there.',
            self::SignOutYes => 'Sign out of %1$s too',
            self::SignOutNo => 'Stay signed in to %1$s',
            self::SignOutConfirmed => 'You are also signed out of %1$s.',
            self::SignOutStayedSignedIn => 'You are signed out of this website. You are still signed in to %1$s.',
            self::SignedOutOfWebsite => 'You are signed out.',
            self::SignOutNotConfirmed => 'You are signed out of this website. Your sign-out at %1$s could not be confirmed. To be sure, open your account page at %1$s and sign out there.',
            self::SignOutReturnNotConfirmed => 'You are signed out of this website. Your sign-out at %1$s is not confirmed. To be sure, open %2$s and sign out there.',
            self::SignOutExpired => 'You are signed out of this website. The question about signing out of %1$s has expired. To sign out there as well, open your account page at %1$s and sign out there.',
            self::ServiceNeutral => 'the sign-in service',
            self::ProfileBoxConnected => 'Your account on this website is connected with your account at %1$s.',
            self::ProfileBoxEmailNote => 'Your e-mail address is managed at %1$s. Change it there; this website then uses the new address.',
            self::ProfileBoxAccountPage => 'Open your account page at %1$s',
            self::ProfileBoxDeletion => 'Here you delete your account on this website. Your account at %1$s can only be deleted at %1$s itself. If you delete only your account at %1$s, you can no longer get into your account on this website.',
            self::HardeningSignIn => 'Strengthen your sign-in at %1$s: add a passkey. In addition, switch on the passkey requirement or "passkey only" for your tenant, or the multi-factor requirement for your role.',
            self::HardeningRecovery => 'Set up recovery at %1$s, so that you can get back into your account if you lose access: a recovery code and a second e-mail address. If your tenant does not use "passkey only", "forgot password" at %1$s also helps.',
            self::HardeningEmergencyAccess => 'Read in the handbook how the emergency access works, in case you can no longer sign in with %1$s. It needs access to the server of this website.',
            self::OwnLinkStartButton => 'Connect my account with %1$s',
            self::OwnLinkConfirmQuestion => 'Connect your account on this website with this account at %1$s?',
            self::OwnLinkWarning => 'After connecting, the password of this website no longer works for this account. If you can no longer sign in with %1$s, only the emergency access helps; it needs access to the server of this website.',
            self::OwnLinkConfirmButton => 'Connect',
            self::OwnLinkCancelButton => 'Cancel',
            self::OwnLinkCompleted => 'Your account on this website is now connected with your account at %1$s. From now on, you sign in to this website with %1$s.',
            self::OwnLinkCancelled => 'Your account on this website was not connected. Nothing was changed.',
            self::OwnLinkExpired => 'The confirmation is no longer valid. Please start connecting again.',
            self::OwnLinkReplaced => 'This sign-in belongs to an earlier attempt that you have since restarted. Nothing was connected. Continue with the newer attempt or start again.',
            self::OwnLinkNotAssigned => 'The sign-in at %1$s could not be matched to your attempt to connect. Nothing was connected. Please start connecting again.',
            self::OwnLinkConfirmationExpired => 'The confirmation took longer than five minutes after the sign-in at %1$s. Nothing was connected. Please start connecting again.',
            self::OwnLinkFailed => 'Connecting was not possible: the sign-in could not be confirmed. Please sign in with an account at the tenant shown here.',
            self::OwnLinkStateChanged => 'Your account on this website or its rights changed in the meantime. Nothing was connected. Please start again.',
            self::OwnLinkTuurioAccountTaken => 'This account at %1$s is already connected with another account on this website. An administrator can first remove that connection.',
            self::OwnLinkNotAvailable => 'Another administrator account on this website is already connected with %1$s. That administrator can connect further administrators.',
            self::OwnLinkNotAllowed => 'Only administrators of this website can connect their own account.',
            self::OwnLinkAlreadyLinked => 'Your account on this website is already connected with %1$s.',
            self::OwnLinkNoticeSubject => '%1$s: your account was connected with an account at %2$s',
            self::OwnLinkNoticeBody => "Your account on %3\$s was connected with an account at %2\$s. From now on, you sign in to %3\$s with your account at %2\$s; the password of the website no longer works for this account. If you did not connect these accounts yourself, contact the operator of the website at once and ask them to remove the connection.\n\nYou get this e-mail because your account on %1\$s was connected.",
            self::DiagnosisSetupIncomplete => 'Setup not completed: connect your administrator account on this website with your account at %1$s. Until then, nobody else can sign in to this website with %1$s.',
            self::DiagnosisNoAdminConnected => 'No administrator account on this website is connected with %1$s. Please connect an administrator account.',
            self::DiagnosisHardeningOpen => 'Administrator accounts connected with %1$s: %2$s. Some points under "Protect your access" are still open.',
            self::DiagnosisAdminConnected => 'Administrator accounts connected with %1$s: %2$s. No point under "Protect your access" is open.',
            self::DiagnosisAdminLongUnseen => 'Administrator accounts connected with %1$s: %2$s. At least one of them has not signed in for a long time; the list of the linked accounts shows which.',
            self::PersonalDataKeptLog => 'Log entries about this person stay until their retention period ends: they are deleted after 90 days, the e-mail addresses in them after 30 days. They show what happened to the account and are needed to investigate security incidents.',
            self::HardeningFurtherAdmin => 'Make sure a further administrator is connected, so that the website does not depend on a single account.',
            self::FurtherAdminFulfilled => 'At least two accounts administer this website and are connected with %1$s.',
            self::FurtherAdminOpen => 'Only one account that administers this website is connected with %1$s. If that person is unavailable, nobody decides about waiting sign-ins and approvals.',
            self::FurtherAdminAttention => 'A further administrator is connected with %1$s but has not signed in for more than 30 days. Please check whether the person still has access. Nothing was locked.',
            self::FurtherAdminDecided => 'It was confirmed that one person administers this website alone and knows the emergency access. This point counts as decided, not as fulfilled.',
            self::FurtherAdminWay => 'How a further administrator is connected: 1. Give the person the rights of an administrator with the means of the system. 2. The person signs in on the sign-in page of this website with %1$s, with the same e-mail address as in their account here. 3. A connected administrator approves the sign-in in the waiting room. The plugin gives no rights and creates no account.',
            self::FurtherAdminSystemMeans => 'Administrators can take each other\'s rights or delete each other\'s accounts with the means of the system. The plugin does not prevent that; it shows it. The plugin counts accounts, not persons.',
            self::FurtherAdminTenant => 'The tenant at %1$s should have a second manager as well.',
            self::FurtherAdminAlone => 'I administer this website alone and know the emergency access',
            self::FurtherAdminNotLinked => 'This account administers the website but is not connected with %1$s. Next step: the person signs in on the sign-in page with %1$s, with the same e-mail address as in the account here; a connected administrator then approves the sign-in in the waiting room.',
            self::FurtherAdminLabelAdministers => 'Administers the website',
            self::FurtherAdminLabelYou => 'You',
            self::FurtherAdminLabelUnseen => 'Not signed in for more than 30 days',
            self::AccountRelockedSubject => '%1$s: %2$s was locked again',
            self::AccountsRelockedSubject => '%1$s: accounts were locked again after reactivation',
            self::AccountsRelockedBody => "When the plugin was activated again, these accounts on your website %3\$s were unlocked although they were locked when it was switched off: %2\$s. The plugin locked them again, because their e-mail addresses have not been checked yet.\n\nWhat this means: The accounts stay locked until an administrator lifts the lock.\n\nWhat you should do: Check the addresses of these accounts and unlock them on the page of the plugin for switching off:\n%4\$s\n\nThis e-mail comes once when the plugin is activated again. It goes to every connected administrator of %1\$s.",
            self::AccountRelockedBody => "The account %2\$s on your website %3\$s was locked when the plugin was switched off, and its lock was lifted without the plugin. The plugin locked it again, because the e-mail address of the account has not been checked yet.\n\nWhat this means: The account stays locked until an administrator lifts the lock.\n\nWhat you should do: Check the address of %2\$s and unlock the account on the page of the plugin for switching off:\n%4\$s\n\nThis e-mail comes at most once a day per account. It goes to every connected administrator of %1\$s.",
            self::FurtherAdminUnseenSubject => '%1$s: %2$s has not signed in for 30 days',
            self::FurtherAdminUnseenBody => "The administrator %2\$s of your website %3\$s is connected, but has not signed in through %6\$s since %4\$s.\n\nWhat this means: Nothing was locked or changed: the account keeps its rights, its connection and the right to approve. If the person no longer has access, the website depends on fewer accounts than you think.\n\nWhat you should do: Ask the person whether they still have access, or remove the connection. The connected administrators:\n%5\$s\n\nThis e-mail comes once until the administrator signs in again. It goes to every connected administrator of %1\$s.",
            self::FourEyesSwitchedOff => 'Two-person approval switched off: only one administrator is connected with %1$s. Critical changes now need only your renewed sign-in. The approval does not switch on again by itself.',
            self::FourEyesSwitchedOffSubject => '%1$s: two-person approval was switched off',
            self::FourEyesSwitchedOffBody => "Two-person approval on your website %2\$s switched itself off, because no other connected administrator can approve any more. %4\$s\n\nWhat this means: Critical changes now need only the renewed sign-in of the acting administrator. Open requests are no longer valid; nothing was carried out.\n\nWhat you should do: Connect a further administrator, then switch two-person approval on again in the settings, tab \"Security rules\"; it does not switch on again by itself:\n%3\$s\n\nThe task \"further administrator\" under \"Your access\":\n%5\$s\n\nThis e-mail comes once each time two-person approval switches itself off. It goes to every connected administrator of %1\$s.",
            self::FourEyesGoneAccount => 'The account %1$s lost its access.',
            self::FourEyesLapsedHint => 'A change you asked for is no longer valid: %1$s. Nothing was carried out. Please ask for it again.',
            self::FourEyesFactOperations => 'It applies to: weakening these settings, removing the plugin, changing the tenant domain, and connecting or disconnecting an account with access to the administration.',
            self::FourEyesFactApprovers => 'Accounts that can approve your requests: %1$s (%2$s).',
            self::FourEyesFactNoApprover => 'No other account can approve your requests at the moment.',
            self::FourEyesFactFirstDecision => 'If several accounts can approve, the first approval or rejection counts.',
            self::FourEyesFactSwitchesOff => 'If no other account can approve any more, the approval switches itself off and the administrators are told.',
            self::FourEyesFactTwoAccounts => 'With exactly two such accounts: if the other person cannot be reached while their account is still connected, every critical change waits. If that account loses its rights, is deleted or is disconnected, the approval switches itself off.',
            self::HardeningLimits => 'This website cannot check how you sign in to %1$s, for example whether with a passkey, nor whether you have set up recovery there; it does not receive this information from %1$s. That is why it treats every sign-in like the least secure one possible.',
            self::SetupTitle => '%1$s – Setup',
            self::SetupMenu => 'Setup',
            self::SetupProgress => 'Step %1$s of %2$s',
            self::SetupStepConsent => 'Consent',
            self::SetupStepWay => 'Method',
            self::SetupStepConnection => 'Connection',
            self::SetupStepCheck => 'Check',
            self::SetupStepOwnAccount => 'Your account',
            self::SetupStepLimits => 'Notes and limitations',
            self::RisksHeading => 'Things you should know',
            self::RisksConfirm => 'I have read this',
            self::RiskSwitchOffOpensPasswords => 'Website passwords and "forgot password" work again for accounts that are not locked. If an account still uses an old e-mail address, the person who now owns that address could gain access.',
            self::RiskSwitchOffOpensPasswordsRemedy => 'Read the warning before switching off. Afterwards, check the e-mail addresses of the accounts and remove accounts that are no longer needed.',
            self::RiskSwitchOffOpensPasswordsTitle => 'Switching off the plugin',
            self::RiskCodeRemovedPastThePlugin => 'Removing the plugin\'s files or data outside its removal process can leave sessions begun through %1$s active and make "forgot password" of this website available again.',
            self::RiskCodeRemovedPastThePluginRemedy => 'Follow the steps for this case in the handbook: replace the security keys of the website or end its sessions.',
            self::RiskCodeRemovedPastThePluginTitle => 'Removing files or data directly',
            self::RiskNoScheduler => 'Without visits to the website or a scheduled task on the server, the regular checks do not run. Problems may only be noticed at the next visit.',
            self::RiskNoSchedulerRemedy => 'Ask your host to set up a regular task on the server, also called cron.',
            self::RiskNoSchedulerTitle => 'Checks need regular activity',
            self::RiskOtherSignInPaths => 'Another plugin may let people sign in without %1$s if this plugin cannot block that way of signing in.',
            self::RiskOtherSignInPathsRemedy => 'Review the sign-in plugins the diagnostics list. Switch a plugin off, or keep it after deciding to accept this limit.',
            self::RiskOtherSignInPathsTitle => 'Other ways of signing in',
            self::RiskNewAccountShowsAddress => 'When a new account is created at once, this reveals that its e-mail address was not registered on this website before.',
            self::RiskNewAccountShowsAddressRemedy => 'Switch off the automatic creation of accounts if your website needs to keep this information private.',
            self::RiskNewAccountShowsAddressTitle => 'New accounts reveal addresses',
            self::RiskOpenTabAfterSignOut => 'A browser tab that was open before signing out keeps showing its content until it is reloaded; nothing can be done in it any more.',
            self::RiskOpenTabAfterSignOutTitle => 'Open tabs after signing out',
            self::RiskTenantChange => 'Changing to another tenant means that every account on this website has to be connected again.',
            self::RiskTenantChangeRemedy => 'Plan the change and inform the people who sign in to this website beforehand.',
            self::RiskTenantChangeTitle => 'Changing the tenant',
            self::RiskTenantAdministrator => 'An administrator of your tenant at %1$s can gain access to a connected account through its e-mail address and password recovery, unless the account is protected by multi-factor sign-in or "passkey only".',
            self::RiskTenantAdministratorRemedy => 'Protect administrator accounts at %1$s with multi-factor sign-in or "passkey only".',
            self::RiskTenantAdministratorTitle => 'Administrators of the tenant',
            self::RiskMailSubject => '%1$s: %2$s',
            self::RiskMailBody => "The plugin noticed a case on your website %3\$s that limits how well it can protect the sign-in: %2\$s.\n\nWhat this means: %4\$s\n\nWhat you should do: %5\$s The limits of the plugin:\n%6\$s\n\nThe diagnosis of the plugin:\n%7\$s\n\nThis e-mail comes once per case while it lasts. It goes to every account with access to the administration of %1\$s.",
            self::RiskMailUnnamed => 'Something you should know about the sign-in',
            self::RiskMailReadMore => 'Open the limits of the plugin to read what it means and what you can do.',
            self::ExtensionMailSubject => '%1$s: %2$s needs your decision',
            self::ExtensionMailInfoSubject => '%1$s: %2$s can affect the sign-in',
            self::SignInBlockMailSubject => '%1$s: sign-in through %3$s is blocked by %2$s',
            self::SignInBlockMailBody => "%2\$s on your website %4\$s has a second sign-in step of its own switched on.\n\nWhat this means: As long as it is on, nobody can sign in through %3\$s and no account can be connected. People who are signed in stay signed in; the emergency access still works.\n\nWhat you should do: Either set up a second factor or a passkey at %3\$s and switch the second step of %5\$s off in its settings, or deactivate %5\$s. The page of the plugin:\n%6\$s\n\nYour access, where you protect your own sign-in:\n%7\$s\n\nThis e-mail comes once per plugin while its second step blocks the sign-in. It goes to every account with access to the administration of %1\$s.",
            self::ExtensionVersionMailSubject => '%1$s: %2$s is not tested with %3$s yet',
            self::ExtensionVersionMailBody => "%5\$s\n\nWhat this means: The sign-in through %3\$s on your website %4\$s keeps working; nobody knows yet whether %2\$s works well with it. Nothing was switched off.\n\nWhat you should do: Please decide by %6\$s on the page of the plugin whether you keep it, switch it off or go on with a warning:\n%7\$s\n\nAll other plugins that affect the sign-in:\n%8\$s\n\nThis e-mail comes once per plugin and version. It goes to every account with access to the administration of %1\$s.",
            self::ExtensionVersionInstalled => '%1$s is installed in version %2$s; %3$s has tested it up to version %4$s.',
            self::ExtensionVersionUnreadable => 'The installed version of %1$s cannot be read; %2$s has tested it up to version %3$s.',
            self::ExtensionVersionReminderSubject => 'Reminder – %1$s: decision on %2$s is open',
            self::ExtensionVersionReminderBody => "The day to decide on %2\$s on your website %3\$s has passed (%4\$s). %5\$s\n\nWhat this means: Nothing was switched off. The notice in the administration stays.\n\nWhat you should do: Please decide on the page of the plugin whether you keep it, switch it off or go on with a warning:\n%6\$s\n\nAll other plugins that affect the sign-in:\n%7\$s\n\nThis reminder comes once a week until you decide or %8\$s approves the version. It goes to every account with access to the administration of %1\$s.",
            self::ExtensionMailBody => "The plugin %2\$s became active on your website %3\$s.\n\nWhat this means: %4\$s\n\nWhat you should do: %5\$s The page of the plugin:\n%6\$s\n\nNothing was switched off; the sign-in through %8\$s keeps working. All other plugins that affect the sign-in:\n%7\$s\n\nThis e-mail comes once per plugin. It goes to every account with access to the administration of %1\$s.",
            self::ExtensionMailSeveralSubject => '%1$s: new plugins affect the sign-in (%2$s)',
            self::ExtensionMailSeveralBody => "Plugins that affect the sign-in became active on your website %3\$s (number: %2\$s). %4\$s\n\nWhat you should do: Open the page of each plugin under \"Other plugins\" and decide where it asks for a decision:\n%5\$s\n\nNothing was switched off; the sign-in through %6\$s keeps working.\n\nThis e-mail comes once per plugin; plugins that become active together come in one e-mail. It goes to every account with access to the administration of %1\$s.",
            self::SetupBack => 'Back',
            self::SetupContinue => 'Continue',
            self::SetupLater => 'Set up later',
            self::SetupLaterNote => 'Nothing is lost. You can continue under %1$s.',
            self::SetupConsentHeading => 'Connect your website with %1$s',
            self::SetupConsentMeaning => 'With this connection, visitors sign in to your website through %1$s. %2$s processes the sign-in data on your behalf, in the EU.',
            self::SetupNextHeading => 'What happens next?',
            self::SetupNextConsent => 'You agree to the connection.',
            self::SetupNextWay => 'You choose how to connect.',
            self::SetupNextRegister => 'You register this website at %1$s, guided or by hand.',
            self::SetupNextCheck => 'The plugin checks the connection.',
            self::SetupNextOwnAccount => 'You connect your own account.',
            self::SetupNextLimits => 'You read what you should know.',
            self::SetupConsentCheckbox => 'I agree that this website connects to %1$s.',
            self::SetupNoContactBeforeConsent => 'Until you agree, the plugin does not connect to anything outside this website.',
            self::SetupExpired => 'This page was open too long or was changed in the meantime. Nothing was saved. Please enter the data again.',
            self::SetupSaveFailed => 'Your entries could not be saved. Please try again.',
            self::SetupWayHeading => 'How do you want to connect this website?',
            self::SetupWayManual => 'Use a client that already exists (connect manually): you enter the tenant domain, the client ID and the client secret of a client you created at %1$s yourself. Use a client for one website only: if its secret ever becomes known, only that website is affected.',
            self::SetupWayGuided => 'Create a new client automatically (guided setup): you sign in to %1$s or register there. That sign-in shows which tenant is yours, and %1$s creates the client for this website in it (a client is %1$s\'s name for the entry of a website).',
            self::GuidedAddressesHeading => 'These addresses of this website will be registered at %1$s. Please check them.',
            self::GuidedApproveAddresses => 'Addresses are correct, continue at %1$s',
            self::GuidedWaitingApproval => 'Approve the connection on the %1$s page, then return here.',
            self::GuidedOpenApproval => 'Open approval at %1$s',
            self::GuidedWaitingConfirmation => 'An administrator who can manage clients at %1$s must approve this website before setup can continue. Open the approval page below. This approval allows %1$s to register this website and its sign-in and sign-out addresses.',
            self::GuidedOpenConfirmation => 'Open approval at %1$s',
            self::GuidedCheckNow => 'Check approval now',
            self::GuidedManualCheck => 'After approving at %1$s, return here and choose "Check approval now".',
            self::GuidedStillWaiting => 'Approval has not been received yet. Complete the approval at %1$s.',
            self::GuidedTryAgain => '%1$s could not be reached. Nothing is lost. Try checking again in a moment.',
            self::GuidedWait => 'Please wait a few seconds before checking again.',
            self::GuidedCancel => 'Cancel guided setup',
            self::GuidedCancelled => 'The guided setup was cancelled. Nothing was saved. You can start again.',
            self::GuidedExpired => 'The time for the confirmation has run out. Nothing was saved. Start the guided setup again with one click. If you could not get as far as the approval, check in the administration of your tenant whether its contract is active, or connect manually.',
            self::GuidedFailed => 'The guided setup could not be completed. Nothing was saved. Please start again or connect manually.',
            self::GuidedNoContract => '%1$s refused the setup: your tenant has no active contract, or the limit of your plan for websites is reached. Check your plan in the administration of your tenant at %1$s. Nothing was saved.',
            self::GuidedNoPermission => '%1$s refused the setup: your %1$s account lacks the right to add websites, or your plan does not include the guided setup. Ask an administrator of your tenant or connect manually. Nothing was taken over.',
            self::GuidedApprovalHint => 'Unable to get as far as the approval at %1$s, for example because its sign-in page keeps coming back? Check in the administration of your tenant whether its contract is active, or connect manually.',
            self::GuidedConnected => '%1$s created the client for this website, and the website is now connected.',
            self::GuidedConnectedReplaced => '%1$s created a new client for this website, and the website is now connected with it. The previous client still exists at %1$s: delete it under "Clients" in the administration of %1$s, so that it no longer sends logout notifications to this website.',
            self::GuidedUnsupported => 'The guided setup is not available for this website at the moment. Please connect manually.',
            self::GuidedTooManyAddresses => 'This installation has more website addresses than the guided setup can register at %1$s. Please connect manually.',
            self::GuidedSharedHost => 'Several sites of this installation share one domain with different paths. The guided setup registers only one address per domain at %1$s. Please connect manually and enter all addresses shown there at %1$s.',
            self::GuidedAddressesChanged => 'The addresses of this website changed in the meantime. Please check them and confirm them again.',
            self::SetupHintPlanLimits => 'Your plan at %1$s limits how many websites and active users your tenant may have. When a limit is reached, no further website can be added and new people cannot sign in until you change the plan.',
            self::SetupHintAvailability => '%1$s commits to a set level of availability only in the Business and Enterprise plans.',
            self::SetupHintPlanName => 'Your plan',
            self::PhpVersionTooOld => 'The plugin needs PHP 8.2 or newer. Please ask your host to update PHP; until then the plugin cannot be activated or updated.',
            self::UpdateFailed => 'The update could not convert the stored data. Nothing was changed. Please go back to the previous version of the plugin; the emergency access still works.',
            self::SwitchOffWhatApplies => 'After deactivating, the sign-in with %1$s ends. Anyone who can sign in to this website only with %1$s will no longer get in, and the website\'s own password sign-in applies to every account again.',
            self::SwitchOffLockOffer => 'The e-mail address of a connected account may be outdated and now belong to someone else, for example the address of a former employee that was given to a new colleague. That person could get into the account with "forgot password". The connected accounts below are therefore locked with the website\'s own lock; you can exclude individual accounts. An administrator lifts a lock after checking the address.',
            self::SwitchOffNoLockNotice => 'This website has no account lock that keeps working without the plugin. After switching off, connected accounts can be opened with "forgot password" at their last address, even if that address now belongs to someone else.',
            self::SwitchOffOwnAccessMissing => 'Your account has no e-mail address on this website. After switching off you may not get back in with "forgot password". Set a password or an e-mail address for your account first.',
            self::SwitchOffListChanged => 'The list of accounts changed in the meantime. Nothing was changed. Please check the list again.',
            self::SwitchOffLockFailed => 'Not every account could be locked. The plugin was not deactivated. Please try again.',
            self::SwitchedOffSubject => '%1$s: sign-in through %2$s has ended',
            self::SwitchedOffBody => "The sign-in with %2\$s on your website %3\$s has ended because the plugin was deactivated or removed. Every sign-in that began through %2\$s has ended. Connected accounts: %4\$s.\n\nWhat this means: From now on, the website's own sign-in applies to every account. This website stays registered at %2\$s.\n\nWhat you should do: Check the locked accounts and lift a lock only after checking the address; to use %2\$s again, activate the plugin again. If you no longer want to use %2\$s on this website, you can delete its client in the administration of your tenant.\n\nThis e-mail comes each time the plugin is switched off. It goes to every account with access to the administration of %1\$s.",
            self::SwitchedOffBodyLink => "The sign-in with %2\$s on your website %3\$s has ended because the plugin was deactivated or removed. Every sign-in that began through %2\$s has ended. Connected accounts: %4\$s.\n\nWhat this means: From now on, the website's own sign-in applies to every account. This website stays registered at %2\$s.\n\nWhat you should do: Check the locked accounts and lift a lock only after checking the address; to use %2\$s again, activate the plugin again. If you no longer want to use %2\$s on this website, you can delete its client in the administration of your tenant:\n%5\$s\n\nThis e-mail comes each time the plugin is switched off. It goes to every account with access to the administration of %1\$s.",
            self::RemovedStillAtTuurio => 'The plugin and all its data were removed. This website is still registered at %1$s; you can delete its client in the administration of your tenant.',
            self::RemovalFailed => 'The plugin\'s data could not be removed completely. Please try again; the handbook describes how to delete the data by hand.',
            self::LockedAtSwitchOff => 'Accounts locked when the plugin was deactivated',
            self::UnlockAfterCheck => 'Lift the lock after checking the address',
            self::AccountUnlocked => 'The lock of the account was lifted.',
            self::SettingAutoLink => 'Connect accounts without access to the administration automatically',
            self::SettingAutoLinkEffect => 'If a person\'s account here has no access to the administration and has the same confirmed e-mail address as their account at %1$s, the two are connected at the first sign-in. No administrator is asked.',
            self::SettingAutoCreate => 'Create new accounts automatically',
            self::SettingAutoCreateEffect => 'A person who signs in with %1$s and has no account here gets a new account with the default role.',
            self::SettingDefaultRole => 'Role of new accounts',
            self::SettingDefaultRoleEffect => 'New accounts get this role. Only roles without access to the administration can be chosen.',
            self::SettingsEntriesHeading => 'Settings per entry point',
            self::SettingEntryAutoCreate => 'New accounts',
            self::SettingEntryAutoCreateEffect => 'Decides whether a person who signs in here for the first time gets an account at once or waits for an administrator.',
            self::SettingEntryRole => 'Role of new accounts from here',
            self::SettingEntryRoleEffect => 'Accounts created from here get this role. Only roles without access to the administration can be chosen.',
            self::SettingEntryRoleByExtension => 'The plugin that provides this form creates the account and sets its role itself.',
            self::SettingEntryNoProtection => 'Entry points are no protection: a person who wants to avoid the waiting room can sign in at an entry point that admits at once. To review every new person, set every entry point to "Waiting room".',
            self::SettingEntryFollowArea => 'Like the rest of this website',
            self::SettingEntryPresetAdmit => 'Default of this entry point: admit immediately',
            self::SettingEntryPresetWait => 'Default of this entry point: waiting room',
            self::SettingEntryPresetRole => 'Default of this entry point',
            self::SettingEntryAdmit => 'Admit immediately',
            self::SettingEntryWait => 'Waiting room',
            self::SettingFourEyes => 'Two-person approval',
            self::SettingValueOn => 'on',
            self::SettingValueOff => 'off',
            self::SettingFourEyesEffect => 'Critical changes, such as weakening these settings or removing the plugin, need the approval of a second connected administrator.',
            self::SettingFourEyesSuggested => 'A second administrator is connected now. We suggest switching on two-person approval.',
            self::SettingPasswordLogin => 'Website password sign-in for accounts that are not connected',
            self::SettingPasswordLoginEffect => 'Accounts that are not connected with %1$s can still sign in with the password of this website. Connected accounts always sign in with %1$s.',
            self::SettingMaxWithoutBackend => 'Longest time signed in, accounts without access to the administration (seconds)',
            self::SettingIdleWithoutBackend => 'Sign-out after inactivity, accounts without access to the administration (seconds, empty for none)',
            self::SettingMaxWithBackend => 'Longest time signed in, accounts with access to the administration (seconds)',
            self::SettingIdleWithBackend => 'Sign-out after inactivity, accounts with access to the administration (seconds)',
            self::SettingSessionEffect => 'A sign-in on this website ends at the latest after this time. The values can be shortened, not extended beyond the defaults.',
            self::SettingTrustedProxies => 'Proxy servers in front of this website (IP addresses)',
            self::SettingTrustedProxiesEffect => 'The plugin trusts the visitor\'s address passed on by a server only if that server is listed here. Leave this empty unless your host runs a proxy in front of the website.',
            self::SettingWaitingRoomLimit => 'Maximum new waiting-room entries per hour',
            self::SettingWaitingRoomLimitEffect => 'Beyond this number, further people who wait for an administrator are turned away for the rest of the hour, so the waiting room cannot be flooded.',
            self::SettingContact => 'Contact for people who get stuck',
            self::SettingContactEffect => 'Shown to people who cannot sign in or connect their account, for example an e-mail address or a page.',
            self::SettingsSaved => 'The settings were saved.',
            self::SettingsInvalid => 'Some entries are not valid. Nothing was saved. Please check the marked fields.',
            self::SettingsImportInvalid => 'This file is not a settings file of this plugin, or it holds entries that are not settings. Nothing was imported.',
            self::SetupManualHeading => 'Connect manually',
            self::SetupManualOpenClients => 'In the administration of your tenant at %1$s, open "OAuth2 client applications" and choose "Create new client".',
            self::SetupManualEnterAddresses => 'Enter every address below there exactly as shown.',
            self::SetupManualCopyAccessData => 'Copy the client ID and the client secret of the new client into the fields below.',
            self::AddressLoginReturn => 'Login return address',
            self::AddressLogoutReturn => 'Logout return address',
            self::AddressLogoutNotification => 'Logout notification address',
            self::AddressesExplanation => '%1$s sends visitors back to a return address after they sign in or out, and sends logout notifications to the logout notification address.',
            self::AddressesAtService => 'Addresses at %1$s',
            self::CopyButton => 'Copy',
            self::CopyDone => 'Copied',
            self::LogoutAddressNotPublic => '%1$s cannot reach the logout notification address. If someone signs out at %1$s, this website is not told, and their sign-in here only ends when its time runs out. Ask your host to make the address reachable from the internet, or shorten the time under "Longest time signed in" in the settings.',
            self::FieldTenantDomain => 'Tenant domain',
            self::FieldTenantDomainHelp => 'The address at which you sign in to %1$s, for example yourname.id.tuurio.com or login.example.com. You can find it in the address bar of your browser while you are signed in there. It is not the name of the client.',
            self::FieldTenantDomainExample => 'yourname.id.tuurio.com',
            self::FieldClientId => 'Client ID (as at %1$s)',
            self::FieldClientSecret => 'Client secret',
            self::FieldClientSecretHelp => 'At %1$s under "Show client secret". After saving here, it is never shown again.',
            self::SaveAndCheck => 'Save and check',
            self::FieldRequired => 'Please fill in this field.',
            self::FieldInvalid => 'This entry contains characters that are not allowed. Please copy it again from %1$s.',
            self::CheckHeading => 'Checking the connection',
            self::CheckReachable => '%1$s reachable at this address',
            self::CheckTenant => 'Address belongs to this tenant',
            self::CheckSigningKey => 'Signing key available (the website uses it to check sign-ins from %1$s)',
            self::CheckMainDomain => 'This is the general %1$s address. Please enter your tenant domain.',
            self::CheckIssuerMismatch => 'This address does not belong to your tenant. Enter exactly the address at which you sign in to %1$s.',
            self::CheckNoKey => '%1$s offers no suitable signing key at this address, so the website cannot check sign-ins. Please try again later; if the error remains, contact %1$s support.',
            self::CheckOtherTenant => 'These access details belong to a different tenant. To switch tenants, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.',
            self::SetupTenantFixed => 'This website is already connected, so its tenant domain can no longer be changed here and the guided setup is no longer offered. You can enter a new client ID and a new client secret of the same tenant by hand: every account link and every setting stays. To move to another domain of the same tenant, for example your own domain, change the tenant domain in the settings. Another tenant has other accounts: for it, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.',
            self::CheckTenantFormat => 'This is not a tenant domain. Enter it without "https://", for example yourname.id.tuurio.com. Letters, digits, dots and hyphens are allowed.',
            self::CheckNoTenant => 'No tenant of %1$s answers at this address. Check the tenant domain; if it is correct, try again later.',
            self::CheckAgain => 'Check again',
            self::CheckRegistrationHint => 'By default, people cannot create an account in your tenant at %1$s themselves.',
            self::StatusOk => 'OK',
            self::StatusNotice => 'Notice',
            self::StatusError => 'Error',
            self::StatusNotChecked => 'Not checked',
            self::SettingsTitle => '%1$s – Settings',
            self::SettingsMenu => 'Settings',
            self::SettingsTabConnection => 'Connection',
            self::SettingsTabMyAccount => 'Your access',
            self::SettingsConnectedTenant => 'This website is connected with the tenant %1$s.',
            self::SettingsTenantDomainNote => 'The address at which you sign in to %1$s.',
            self::LabelClientId => 'Client ID',
            self::SettingsClientIdNote => 'The identifier of this website at %1$s.',
            self::SettingsClientSecretNote => 'The secret that proves the identity of this website. It is never shown again.',
            self::SecretSaved => 'saved',
            self::EnterNewAccessData => 'Enter new access details',
            self::OpenTenantAdmin => 'Open the administration of your tenant at %1$s',
            self::OwnAccountIntro => 'First connect your administrator account on this website with your account at %1$s. Until then, nobody else can sign in to this website with %1$s.',
            self::AccountOnThisWebsite => 'Account on this website',
            self::AccountAtService => 'Account at %1$s',
            self::LabelName => 'Name',
            self::LabelDisplayName => 'Display name',
            self::LabelWebsite => 'Website',
            self::LabelWebsiteAddress => 'Website address',
            self::LabelEmail => 'E-mail address',
            self::LabelEmailAtService => 'E-mail address at %1$s',
            self::LabelTenant => 'Tenant',
            self::OwnLinkOtherAccount => 'Sign in with a different account at %1$s',
            self::HardeningHeading => 'Protect your access',
            self::HardeningMarkDone => 'Mark as done',
            self::HardeningMarkOpen => 'Mark as open',
            self::SignInOr => 'or',
            self::SignInContinue => 'Continue',
            self::SignInEmailHint => 'Enter your e-mail address to continue to the next sign-in step.',
            self::SignInDirectHint => 'Already use %1$s? You can skip the e-mail step here.',
            self::SignInLostAccess => 'Need help signing in? Recover access with %1$s or contact the operator of this website.',
            self::SignOutButton => 'Sign out',
            self::SignOutFallbackButton => 'Sign out of %1$s',
            self::SignOutHome => 'Back to the home page',
            self::NoticeSetupUnfinished => 'The setup of %1$s is not finished yet.',
            self::NoticeContinueSetup => 'Continue the setup',
            self::DiagnosisTitle => '%1$s – Diagnostics',
            self::CheckTitleDiscovery => 'Connection to %1$s',
            self::CheckTitleKeySet => 'Signing keys of %1$s',
            self::CheckTitleCertificate => 'Certificate of %1$s',
            self::CheckTitleLogoutAddress => 'Logout notifications from %1$s',
            self::CheckTitleAdminConnected => 'Connected administrator',
            self::CheckTitleEmergencyAccess => 'Emergency access',
            self::CheckTitleRefusals => 'Rejected sign-ins',
            self::CheckTitlePending => 'Waiting room and connections',
            self::CheckTitleVersions => 'Version of the plugin',
            self::CheckTitleTestSignIn => 'Test sign-in',
            self::CheckTitleRegisteredAddresses => 'Addresses registered at %1$s',
            self::CheckTitleCredentials => 'Access details at %1$s',
            self::CheckTitleTestMail => 'Test e-mail',
            self::CheckTitleReturnAddress => 'Return address of this website',
            self::CheckTitleClock => 'Time of the server',
            self::CheckTitleIncidents => 'Disruptions',
            self::CheckTitleProfile => 'Names of new accounts',
            self::SettingMailSiteName => 'Name of the website in e-mails',
            self::SettingMailSiteNameEffect => 'Shown at the top of every e-mail of the plugin. Empty: the name of the website.',
            self::SettingMailLogo => 'Logo in e-mails',
            self::SettingMailLogoEffect => 'An image of this website, PNG or JPEG up to 100 KB, sent within the e-mail, never loaded from elsewhere. Empty: no logo.',
            self::SettingMailColor => 'Accent colour of e-mails',
            self::SettingMailColorEffect => 'Colour of the line on top and of the button. A colour with too little contrast for white text is replaced by the neutral one. Empty: neutral.',
            self::SettingMailFooter => 'Footer of e-mails',
            self::SettingMailFooterEffect => 'Plain text up to 300 characters at the end of every e-mail. Empty: "This message comes from" with the name and address of the website.',
            self::MailButton => 'Open the link',
            self::MailCopyLink => 'If the button does not work, copy this address into your browser:',
            self::MailFooterDefault => 'This message comes from %1$s (%2$s).',
            self::CheckTitleLogoutAudience => 'Logout notifications for other clients',
            self::DiagnosisLogoutOtherClient => 'A logout notification arrived that was meant for a different client of your tenant. Check which clients at the sign-in service use the addresses of this website.',
            self::DiagnosisLogoutOtherClientNone => 'The log holds no logout notification meant for another client. This does not prove that logout notifications are arriving.',
            self::CheckTitleFailed => 'Check that could not run',
            self::DiagnosisMenu => 'Diagnostics',
            self::EmergencyRelinkButton => 'Connect my account with %1$s again',
            self::EmergencyRelinkSummary => 'Connect this account again after the emergency access; an earlier connection of it is removed.',
            self::EmergencyRelinkedSubject => '%1$s: %2$s was connected again after the emergency access',
            self::EmergencyRelinkedBody => "After a sign-in through the emergency access, the account %2\$s on your website %3\$s was connected with an account at %5\$s again; its earlier connection was removed.\n\nWhat this means: From now on the account signs in through its new connection.\n\nWhat you should do: If none of you planned this, remove the code from the configuration and check the administrator accounts at once. The connected accounts:\n%4\$s\n\nThis e-mail comes once per new connection. It goes to every account with access to the administration of %1\$s.",
            self::SettingsOwnAccountNotLinked => 'You can switch off the password sign-in of this website only after your own account is connected with %1$s; otherwise you would lock yourself out. Nothing was changed.',
            self::SettingsWeakenSummary => 'Change settings so that the protection becomes weaker: %1$s.',
            self::SettingsWeakenedSubject => '%1$s: %2$s made the protection weaker',
            self::SettingsWeakenedBody => "%2\$s changed settings of your website %3\$s: %4\$s.\n\nWhat this means: The sign-in is less well protected from now on.\n\nWhat you should do: If none of you planned this, check the settings at once, tab \"Security rules\":\n%5\$s\n\nThis e-mail comes each time the protection is made weaker. It goes to every account with access to the administration of %1\$s.",
            self::FourEyesWaiting => 'Waiting for the approval of a second administrator. Nothing has been changed yet. The request expires after 48 hours.',
            self::FourEyesRequestOpen => 'There is already an open request for this. Wait for its decision or withdraw it. Nothing was changed.',
            self::FourEyesRequestSubject => '%1$s: %2$s asks for your approval',
            self::FourEyesRequestBody => "%2\$s wants to make this change on your website %3\$s: %4\$s.\n\nWhat this means: Two-person approval is on: the change happens only after another administrator approves it.\n\nWhat you should do: Open the approvals, check exactly what is to happen, and approve or reject the request within 48 hours; after that it expires:\n%5\$s\n\nThis e-mail comes once per request. It goes to every other connected administrator of %1\$s.",
            self::FourEyesDoneBody => "%4\$s approved the requested change on the website %3\$s, and it was made exactly as requested: %2\$s.\n\nWhat this means: The change is in effect from now on.\n\nWhat you should do: You need to do nothing. The approvals:\n%5\$s\n\nThis e-mail comes once per request. It goes to the administrator who asked for the change and to the one who decided on it on %1\$s.",
            self::FourEyesDoneSubject => '%1$s: the requested change was made',
            self::FourEyesNotDoneBody => "%4\$s approved the requested change on the website %3\$s, but it could not be completed as requested: something changed in the meantime or a step of it failed. The change was: %2\$s.\n\nWhat this means: The website may not be in the state that was requested.\n\nWhat you should do: Please check the current state. The approvals:\n%5\$s\n\nThis e-mail comes once per request. It goes to the administrator who asked for the change and to the one who decided on it on %1\$s.",
            self::FourEyesNotDoneSubject => '%1$s: the requested change was approved but not completed',
            self::FourEyesRejectedBody => "%4\$s rejected the requested change on the website %3\$s. The change was: %2\$s.\n\nWhat this means: Nothing was changed.\n\nWhat you should do: You need to do nothing. Ask for the change again only if it is still needed. The approvals:\n%5\$s\n\nThis e-mail comes once per request. It goes to the administrator who asked for the change and to the one who decided on it on %1\$s.",
            self::FourEyesRejectedSubject => '%1$s: the requested change was rejected',
            self::FourEyesLapsedBody => "Your requested change on the website %3\$s is no longer valid. %4\$s The change was: %2\$s.\n\nWhat this means: Nothing was changed.\n\nWhat you should do: Ask for it again if it is still needed. The approvals:\n%5\$s\n\nThis e-mail comes once per request. It goes only to the administrator who asked for the change on %1\$s.",
            self::FourEyesLapsedSubject => '%1$s: your requested change is no longer valid',
            self::FourEyesLapsedExpired => 'Nobody decided on it within 48 hours.',
            self::FourEyesLapsedWithdrawn => 'It was withdrawn.',
            self::FourEyesLapsedSwitchedOff => 'Two-person approval was switched off or started anew.',
            self::FourEyesLapsedAccess => 'The administrator who asked for it lost access to the administration, the connection or the sign-in.',
            self::FourEyesRejected => 'The request was rejected. Nothing was changed.',
            self::FourEyesWithdrawn => 'The request was withdrawn. Nothing was changed.',
            self::FourEyesExpired => 'This request is no longer valid. Nothing was changed.',
            self::FourEyesNotAllowed => 'You cannot decide on this request. It needs another administrator with another account at %1$s. Nothing was changed.',
            self::FourEyesApproveButton => 'Approve',
            self::FourEyesRejectButton => 'Reject',
            self::FourEyesWithdrawButton => 'Withdraw',
            self::CriticalOperationSignInAgain => 'Please confirm that it is you: sign in again at %1$s. The change is then carried out.',
            self::CriticalOperationDone => 'Done. The change has been made.',
            self::CriticalOperationNotAllowed => 'Your account may not make this change. Nothing was changed.',
            self::CriticalOperationNeedsLink => 'First connect your account on this website with %1$s. Until then you cannot make this change. Nothing was changed.',
            self::CriticalOperationExpired => 'The confirmation of your sign-in is no longer valid. Nothing was changed. Please start again.',
            self::CriticalOperationOtherPerson => 'You signed in at %1$s with a different account from the one connected with your account on this website. Nothing was changed.',
            self::CriticalOperationCancelled => 'The sign-in was not completed. Nothing was changed.',
            self::CriticalOperationStateChanged => 'The situation has changed in the meantime, so your change was not made. Please check and start again.',
            self::CriticalOperationFailed => 'The change could not be completed. Please check the current state and try again.',
            self::BackendLockedOut => 'Locked out as an administrator? This is how you get back in.',
            self::EmergencyAccessTitle => '%1$s – Emergency access',
            self::EmergencyAccessIntro => 'Enter the emergency access code from the configuration of this website and the user name or e-mail address of an account with access to the administration. The code works once.',
            self::EmergencyAccessCodeLabel => 'Emergency access code',
            self::EmergencyAccessAccountLabel => 'User name or e-mail address',
            self::EmergencyAccessButton => 'Sign in with the emergency access',
            self::EmergencyAccessRefused => 'The emergency access code or the account was not accepted. Every attempt is reported to the administrators of this website.',
            self::EmergencyAccessClosed => 'The emergency access is not open. Someone with access to the server must set a new code in the configuration of this website.',
            self::EmergencyAccessFailed => 'The emergency access could not sign you in. The code is used up; someone with access to the server must set a new code.',
            self::EmergencyAccessSignedIn => 'You are signed in through the emergency access for at most 60 minutes. Connect your account with %1$s again now, check "Protect your access" and remove the code from the configuration of this website.',
            self::EmergencyAccessWarning => 'An emergency access code is set in the configuration of this website. Remove it as soon as you no longer need it.',
            self::EmergencyAccessUnacceptable => 'The emergency access code in the configuration of this website is too short or not random enough, so the emergency access stays closed. Create a code with the command from the handbook.',
            self::EmergencyAccessUsedSubject => '%1$s: someone signed in through the emergency access',
            self::EmergencyAccessUsedBody => "%2\$s signed in to your website %3\$s through the emergency access.\n\nWhat this means: This needs the code from the configuration of the website on the server.\n\nWhat you should do: If none of you planned this, remove the code from the configuration at once and check the administrator accounts. The account %2\$s in the user administration:\n%4\$s\n\nThe handbook on the emergency access:\n%5\$s\n\nThis e-mail comes once per code. It goes to every account with access to the administration of %1\$s.",
            self::EmergencyAccessFailedSubject => '%1$s: failed attempt at the emergency access',
            self::EmergencyAccessFailedBody => "Someone tried to sign in to your website %2\$s through the emergency access and entered a wrong code or an account that is not accepted. %4\$s\n\nWhat this means: After %3\$s failed attempts the emergency access closes until the code in the configuration is changed.\n\nWhat you should do: If none of you set a code, remove it from the configuration. The handbook on the emergency access:\n%5\$s\n\nThis e-mail comes once per failed attempt. It goes to every account with access to the administration of %1\$s.",
            self::EmergencyAccessAttempts => 'This was failed attempt %1$s of %2$s.',
            self::AccessUnderReview => 'Your access is being checked. You will receive an e-mail with the next step. Check your inbox and spam folder. If you need help, contact the operator of this website.',
            self::WaitingReasonAutoLinkOff => 'Connecting accounts automatically is switched off; an administrator decides about every sign-in.',
            self::WaitingReasonAlreadyLinked => 'The website account with this address already belongs to another sign-in account. Probably another person uses this address now. A confirmation link to this address proves nothing here.',
            self::WaitingReasonBackendAccess => 'The website account with this address has access to the administration; it is never connected automatically.',
            self::WaitingReasonAddressUnverified => 'The website account with this address was disconnected, and no administrator has confirmed its stored address yet.',
            self::WaitingReasonSeveralAccounts => 'Several website accounts have this address, so it is not clear which one to connect.',
            self::WaitingReasonNoAddress => 'The website account has no stored address, or the confirmation e-mail could not be sent.',
            self::WaitingReasonAutoCreateOff => 'No website account has this address, and new accounts are created only after approval.',
            self::WaitingReasonNoDefaultRole => 'No website account has this address, and no default role for new accounts is set.',
            self::WaitingReasonDefaultRoleBackend => 'The default role for new accounts gives access to the administration; no account was created.',
            self::WaitingReasonPoolAlwaysBackend => 'Every account of this kind has access to the administration; it can only be connected with an existing account.',
            self::WaitingReasonNotMember => 'The account is not a member of this part of the website, and this part admits no one automatically.',
            self::WaitingReasonFormRegistration => 'The account was created by the registration form of another plugin after a sign-in here and is not connected yet. Connect it to this person or reject the entry.',
            self::WaitingWarningOtherPerson => 'Caution: probably another person uses this address now. Do not connect this entry with the account that is already connected. Remove that connection first, and only if you have confirmed by other means that it is the same person.',
            self::WaitingLimitSubject => '%1$s: unusually many sign-ins are waiting',
            self::WaitingLimitBody => "In the last hour, the sign-ins into the waiting room of your website %3\$s went over the limit (%2\$s per hour).\n\nWhat this means: Further sign-ins get no entry in the waiting room until the next hour.\n\nWhat you should do: Check the waiting room. If the sign-ins are not expected, check the registration settings of your tenant at %5\$s. Open the waiting room:\n%4\$s\n\nThis e-mail comes at most once an hour. It goes to every connected administrator of %1\$s.",
            self::WaitingBackendSubject => '%1$s: sign-in for the administrator account %2$s is waiting',
            self::WaitingBackendBody => "Someone signed in through %6\$s on your website %3\$s with the e-mail address of the account %2\$s, which has access to the administration.\n\nWhat this means: The sign-in waits in the waiting room; the account is not connected yet.\n\nWhat you should do: Before you connect it, ask the person through a channel you already trust, for example by phone, whether it was them. Open the waiting room:\n%4\$s\n\nThe account %2\$s in the user administration:\n%5\$s\n\nThis e-mail comes once per waiting sign-in. It goes to every connected administrator of %1\$s.",
            self::DefaultRoleBackendSubject => '%1$s: new accounts are refused – check the default role',
            self::DefaultRoleBackendBody => "A sign-in through %5\$s on your website %2\$s did not get a new account. %3\$s\n\nWhat this means: So that nobody gets the administration by signing in, no new account is created; the person waits.\n\nWhat you should do: Choose a default role without access to the administration in the settings, tab \"Sign-in on the website\":\n%4\$s\n\nThis e-mail comes once per default role. It goes to every connected administrator of %1\$s.",
            self::DefaultRoleNamed => 'The default role for new accounts is "%1$s", and that role has access to the administration.',
            self::DefaultRoleUnnamed => 'The default role for new accounts has access to the administration.',
            self::AccountDisabledSubject => '%1$s: account %2$s was made unusable',
            self::AccountDisabledBody => "The new account %2\$s was created on your website %3\$s for a sign-in through %5\$s, but it could not be connected and could not be removed again.\n\nWhat this means: It has no rights, no connection and no password; nobody can sign in with it.\n\nWhat you should do: Check it in the user administration and delete it:\n%4\$s\n\nThis e-mail comes once per account. It goes to every connected administrator of %1\$s.",
            self::WaitingExpired => 'This form is no longer valid. Please open the page again.',
            self::WaitingAlreadyDecided => 'This entry was already decided or is being decided right now.',
            self::WaitingNotAllowed => 'You cannot decide this; it belongs to another part of the website.',
            self::WaitingRejected => 'The sign-in was rejected.',
            self::WaitingRefusalRevoked => 'The rejection was withdrawn. The person can sign in again.',
            self::WaitingStateChanged => 'Something changed in the meantime; nothing was connected. Please check the entry again.',
            self::WaitingLinked => 'The sign-in was connected with the account.',
            self::WaitingCreated => 'A new account was created and connected.',
            self::LinkRequestSubject => '%1$s: review your account connection',
            self::LinkRequestBody => "Someone requested a connection between your existing account on this website and a sign-in account.\n\nWebsite:\n%2\$s\n\nReview both accounts, then choose \"Connect accounts\" or \"Decline request\":\n%3\$s\n\nOpening the page does not connect the accounts.\n\nThe link is valid for 60 minutes and can be used once.\n\nIf you did not request this, you can ignore this e-mail. The accounts will remain separate.\n\nYou get this e-mail because someone asked to connect the account of this address on %1\$s.",
            self::LinkConfirmQuestion => 'Do you want to use the sign-in account below to access your existing account on this website?',
            self::LinkConfirmHeading => 'Connect your accounts',
            self::LinkConfirmEffect => 'After connecting, sign in to this website with %1$s. The password of this website will no longer sign you in.',
            self::LinkConfirmOnlyIfRequested => 'Only connect these accounts if you requested this yourself.',
            self::LinkConfirmButton => 'Connect accounts',
            self::LinkDeclineButton => 'Decline request',
            self::LinkRenewedSignInNeeded => 'You opened this link in another browser. Sign in again with the same sign-in account to continue.',
            self::LinkRenewedSignInButton => 'Sign in again',
            self::LinkRequestInvalid => 'This link is no longer valid. Sign in again to receive a new one.',
            self::LinkConfirmed => 'Your account is now connected. Sign in again to continue.',
            self::LinkConfirmedSignedIn => 'Your accounts are connected. You are signed in.',
            self::LinkDeclined => 'The request was declined. Nothing was connected.',
            self::LinkStateChanged => 'The accounts could not be connected because something changed in the meantime. Sign in again.',
            self::EmailConfirmQuestion => 'Your sign-in account reports a new e-mail address. Use it for your account on this website?',
            self::EmailConfirmButton => 'Use the new address',
            self::EmailRejectButton => 'This is not my address',
            self::EmailConfirmExpired => 'There is no address change to confirm, or this form is no longer valid.',
            self::EmailConfirmed => 'The new address is now stored for your account.',
            self::EmailRejected => 'The previous address stays. The administrators have been informed.',
            self::EmailConflict => 'Another account on this website already has this address. An administrator has been informed.',
            self::EmailTakenOverNewSubject => '%1$s: your address was updated',
            self::EmailTakenOverNewBody => "The address of your account on %2\$s was copied from your sign-in account. From now on the website sends its e-mails to this address.\n\nYou get this e-mail because this is the new address of your account on %1\$s.",
            self::EmailTakenOverOldSubject => '%1$s: this address is no longer used',
            self::EmailTakenOverOldBody => "This address is no longer used for an account on %2\$s. If you did not change it, contact the operator of the website.\n\nYou get this e-mail because this address was used for an account on %1\$s until now.",
            self::EmailPendingOldSubject => '%1$s: please confirm your new e-mail address',
            self::EmailPendingOldBody => "%5\$s reports a new e-mail address for your account %2\$s on the website %3\$s.\n\nWhat this means: The website keeps this address until you confirm the new one.\n\nWhat you should do: Sign in to the website and confirm or reject the new address. If you did not change your address, reject it and contact another administrator. Sign in:\n%4\$s\n\nThis e-mail comes once per new address. It goes only to this address of your account on %1\$s.",
            self::EmailPendingAdminsSubject => '%1$s: e-mail address of %2$s is to change',
            self::EmailPendingAdminsBody => "%5\$s reports a new e-mail address for the administrator account %2\$s on your website %3\$s.\n\nWhat this means: The website keeps the previous address until the owner confirms the new one after signing in again.\n\nWhat you should do: If %2\$s did not change the address at %5\$s, ask the person and check the account at %5\$s. The connected accounts:\n%4\$s\n\nThis e-mail comes once per new address. It goes to every other connected administrator of %1\$s.",
            self::EmailRejectedAdminsSubject => '%1$s: %2$s rejected a new e-mail address',
            self::EmailRejectedAdminsBody => "The owner of the administrator account %2\$s on your website %3\$s rejected the new e-mail address %5\$s reported.\n\nWhat this means: The previous address stays. Someone else may have changed the address at %5\$s.\n\nWhat you should do: Check the account of %2\$s at %5\$s. The connected accounts:\n%4\$s\n\nThis e-mail comes once per rejected address. It goes to every other connected administrator of %1\$s.",
            self::EmailConflictAdminsSubject => '%1$s: e-mail address of %2$s could not be updated',
            self::EmailConflictAdminsBody => "%5\$s reports a new e-mail address for the account %2\$s on your website %3\$s, but another account of the website already has it.\n\nWhat this means: %2\$s keeps its previous address and is marked \"address conflict not yet checked\".\n\nWhat you should do: Check both accounts and mark the conflict as checked. The connected accounts:\n%4\$s\n\nThis e-mail comes once per account until the conflict is checked. It goes to every connected administrator of %1\$s.",
            self::RightsRaisedSubject => '%1$s: %2$s got access to the administration',
            self::RightsRaisedBody => "The connected account %2\$s on your website %3\$s now has access to the administration.\n\nWhat this means: It can change the website from now on.\n\nWhat you should do: If that was not intended, withdraw the rights in the user administration:\n%4\$s\n\nThis e-mail comes each time a connected account gets access to the administration. It goes to every other connected administrator of %1\$s.",
            self::UnlinkConsequence => 'After the connection is removed, the person is signed out. The stored address counts as unchecked until an administrator confirms it; until then the password of the website does not work for this account, and it can only be connected again through the waiting room.',
            self::UnlinkBackendWarning => 'This account has access to the administration. A lock at the sign-in service does not take away its rights on this website; withdraw them here if needed.',
            self::UnlinkLastPathWarning => 'Please confirm: after this, fewer accounts can enter the administration. If you lose access, only the emergency access helps.',
            self::UnlinkSoleAdminWarning => 'Please confirm: after this, only one administrator of this website is connected with %1$s. Two-person approval switches itself off, and the task "further administrator" under "Protect your access" is open again. If that account loses access, only the emergency access helps.',
            self::DeleteSoleAdminWarning => 'If you delete this account, only one administrator of this website stays connected with %1$s. Two-person approval switches itself off, and the task "further administrator" under "Protect your access" is open again.',
            self::RightsSoleAdminWarning => 'Only one administrator of this website is still connected with %1$s. Two-person approval switches itself off, and the task "further administrator" under "Protect your access" is open again.',
            self::SoleAdminLeftSubject => '%1$s: only one connected administrator is left',
            self::SoleAdminLeftUnlinkedBody => "%6\$s removed the connection of the account %2\$s on your website %3\$s with %7\$s.\n\nWhat this means: Now only one administrator of the website is connected. If that account loses access, only the emergency access helps. Two-person approval is off.\n\nWhat you should do: If this was not intended, connect a further administrator. The task \"further administrator\" under \"Your access\":\n%4\$s\n\nThe connected accounts:\n%5\$s\n\nThis e-mail comes each time only one connected administrator is left. It goes to the account concerned and to the administrator who is left on %1\$s.",
            self::SoleAdminLeftDeletedBody => "%6\$s deleted the account %2\$s on your website %3\$s; its connection with %7\$s was removed.\n\nWhat this means: Now only one administrator of the website is connected. If that account loses access, only the emergency access helps. Two-person approval is off.\n\nWhat you should do: If this was not intended, connect a further administrator. The task \"further administrator\" under \"Your access\":\n%4\$s\n\nThe connected accounts:\n%5\$s\n\nThis e-mail comes each time only one connected administrator is left. It goes to the account concerned and to the administrator who is left on %1\$s.",
            self::SoleAdminLeftRightsBody => "%6\$s took the rights of an administrator from the account %2\$s on your website %3\$s. The account stays connected with %7\$s, but it no longer counts as an administrator.\n\nWhat this means: Now only one administrator of the website is connected. If that account loses access, only the emergency access helps. Two-person approval is off.\n\nWhat you should do: If this was not intended, connect a further administrator. The task \"further administrator\" under \"Your access\":\n%4\$s\n\nThe connected accounts:\n%5\$s\n\nThis e-mail comes each time only one connected administrator is left. It goes to the account concerned and to the administrator who is left on %1\$s.",
            self::SoleAdminLeftBody => "The account %2\$s on your website %3\$s is no longer a connected administrator: its connection with %6\$s was removed, it was deleted or it lost the rights of an administrator. No signed-in person is known for this change.\n\nWhat this means: Now only one administrator of the website is connected. If that account loses access, only the emergency access helps. Two-person approval is off.\n\nWhat you should do: If this was not intended, connect a further administrator. The task \"further administrator\" under \"Your access\":\n%4\$s\n\nThe connected accounts:\n%5\$s\n\nThis e-mail comes each time only one connected administrator is left. It goes to the account concerned and to the administrator who is left on %1\$s.",
            self::UnlinkRefusedLastPath => 'This connection cannot be removed: afterwards no account could enter the administration. Connect another administrator first.',
            self::UnlinkExpired => 'This form is no longer valid. Please open the page again.',
            self::UnlinkStateChanged => 'The connection changed in the meantime; nothing was removed.',
            self::Unlinked => 'The connection was removed.',
            self::UnlinkNoticeSubject => '%1$s: your account is no longer connected',
            self::UnlinkNoticeBody => "The connection of your account on %2\$s with your account at %3\$s was removed by an administrator. To sign in again, contact the operator of the website.\n\nYou get this e-mail because the connection of your account on %1\$s was removed.",
            self::AddressConfirmed => 'The stored address is confirmed.',
            self::LastAccessPathWarning => 'Caution: after this change no account can enter the administration any more. Only the emergency access would help.',
            self::AccountDeletedTuurioStays => 'Your account on this website was deleted. Your sign-in account at %1$s stays; you can delete it on its account page.',
            self::ForgotPasswordLinkedSubject => '%1$s: signing in',
            self::ForgotPasswordLinkedBody => "Your account on %2\$s is connected with your account at %3\$s, so the website has no password for it. If you cannot sign in, use account recovery at %3\$s.\n\nYou get this e-mail because someone asked to reset the password of your account on %1\$s.",
            self::CriticalLinkBackendSummary => 'Connect the waiting sign-in of %2$s with the website account %1$s, which has access to the administration',
            self::CriticalLinkBackendMailSummary => 'Connect a waiting sign-in with the website account %1$s, which has access to the administration',
            self::CriticalUnlinkBackendSummary => 'Remove the connection of the website account %1$s, which has access to the administration',
            self::CriticalConfirmEmailSummary => 'Use the new e-mail address of your account',
            self::LabelLastSignIn => 'Last sign-in',
            self::LabelAddressTakenOver => 'Address last updated',
            self::LabelAddressUnverified => 'Address unchecked',
            self::LabelAddressConflict => 'Address conflict not yet checked',
            self::IncidentSubject => '%1$s: sign-in through %2$s is disrupted',
            self::IncidentReminderSubject => 'Reminder – %1$s: sign-in through %2$s is still disrupted',
            self::IncidentResolvedSubject => '%1$s: sign-in through %2$s works again',
            self::IncidentResolvedBody => "The disruption of the sign-in through %2\$s on your website %3\$s has ended.\n\nWhat this means: Sign-ins through %2\$s work again.\n\nWhat you should do: You need to do nothing. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once when a disruption ends. It goes to every account with access to the administration of %1\$s.",
            self::IncidentReminderSince => 'This is a reminder: the disruption has lasted since %1$s.',
            self::IncidentUnreachable => "%7\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s cannot be reached.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check the status page of %2\$s at %5\$s; if %2\$s works there, write to %2\$s support at %6\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentCertificateInvalid => "%7\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the connection to %2\$s is not trustworthy: its security certificate could not be verified.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check the status page of %2\$s at %5\$s and write to %2\$s support at %6\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentServerTrustOutdated => "%5\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the list of trusted certificate authorities on the server of this website is outdated.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Please ask the host of this website to update it. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentDiscoveryUnusable => "%7\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the tenant domain at %2\$s does not answer as a tenant.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check the tenant domain in the settings; if it is correct, check the status page of %2\$s at %5\$s or write to %2\$s support at %6\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentKeySetUnusable => "%7\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s offers no usable signing key for your tenant.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check the status page of %2\$s at %5\$s; if the error remains, write to %2\$s support at %6\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentKeyMismatch => "%7\$s\n\nSign-ins to your website %3\$s through %2\$s keep failing, because the signing key of %2\$s does not match.\n\nWhat this means: Sign-ins through %2\$s fail while the key does not match. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: If this lasts longer than a few minutes, check the status page of %2\$s at %5\$s and write to %2\$s support at %6\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentAddressesChanged => "%5\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the address of this website changed and no longer matches the addresses registered at %2\$s.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Enter the new addresses in the administration of your tenant at %2\$s; the plugin shows them in its settings. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentAddressesChangedLink => "%6\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the address of this website changed and no longer matches the addresses registered at %2\$s.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Enter the new addresses in the administration of your tenant at %5\$s; the plugin shows them in its settings. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentCredentialsRejected => "%5\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s rejects the access details of this website.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check in the administration of your tenant at %2\$s whether the client of this website still exists, and enter its access details again in the settings of the plugin. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentCredentialsRejectedLink => "%6\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s rejects the access details of this website.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Check in the administration of your tenant at %5\$s whether the client of this website still exists, and enter its access details again in the settings of the plugin. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentUserLimit => "%5\$s\n\n%2\$s refused a sign-in to your website %3\$s. Possibly the user limit of your %2\$s plan has been reached.\n\nWhat this means: Further people may not get an account through %2\$s until the plan allows more users.\n\nWhat you should do: Check your plan in the administration of your tenant at %2\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentUserLimitLink => "%6\$s\n\n%2\$s refused a sign-in to your website %3\$s. Possibly the user limit of your %2\$s plan has been reached.\n\nWhat this means: Further people may not get an account through %2\$s until the plan allows more users.\n\nWhat you should do: Check your plan in the administration of your tenant at %5\$s. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentScopeRefused => "%5\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s refuses the permissions for the client of this website, even when the \"profile\" permission is left out.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: In the administration of your tenant at %2\$s, check that the client of this website has the permissions openid, email and profile. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentScopeRefusedLink => "%6\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because %2\$s refuses the permissions for the client of this website, even when the \"profile\" permission is left out.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: In the administration of your tenant at %5\$s, check that the client of this website has the permissions openid, email and profile. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentClockSkew => "%5\$s\n\nSign-ins to your website %3\$s through %2\$s may fail, because the clock of the server of this website deviates from the time of %2\$s.\n\nWhat this means: Some sign-ins through %2\$s fail while the clock deviates.\n\nWhat you should do: Please ask the host of this website to set the clock of the server correctly. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentSecretUnreadable => "%5\$s\n\nNobody can sign in to your website %3\$s through %2\$s at the moment, because the stored client secret of this website can no longer be read, for example after the website was moved.\n\nWhat this means: Sign-ins through %2\$s fail until the cause is removed. The plugin checks again by itself and tells you when it works again.\n\nWhat you should do: Please enter the client secret again in the settings of the plugin. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentLogoutUnreachable => "%5\$s\n\nLogout notifications from %2\$s probably cannot reach your website %3\$s.\n\nWhat this means: Signing out, locking or deleting at %2\$s does not end the sessions on the website at once.\n\nWhat you should do: Ask the host of this website to make the logout notification address reachable from the internet, or shorten the time under \"Longest time signed in\" in the settings. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::IncidentEmergencyAccessOpen => "%5\$s\n\nThe emergency access of your website %3\$s is open: a code for it is set in the configuration of this website.\n\nWhat this means: Signing in is possible without %2\$s.\n\nWhat you should do: Remove the code as soon as you no longer need it. The diagnosis of the plugin:\n%4\$s\n\nThis e-mail comes once per disruption, and once more as a reminder if it lasts a day. It goes to every account with access to the administration of %1\$s.",
            self::DiagnosisCheckFailed => 'This check could not be run. Please try again later.',
            self::DiagnosisNotConnected => 'This website is not connected with %1$s yet. Please finish the setup first.',
            self::DiagnosisDiscoveryOk => '%1$s can be reached, and the address belongs to your tenant.',
            self::DiagnosisDiscoveryFailed => '%1$s cannot be reached or is entered wrongly. Check the tenant domain in the settings; if it is correct, check the status page of %1$s.',
            self::DiagnosisKeysOk => '%1$s offers a suitable signing key.',
            self::DiagnosisKeysFailed => 'The signing key of %1$s cannot be loaded. Please try again later; if the error remains, contact %1$s support.',
            self::DiagnosisKeysNotChecked => 'The signing key was not checked, because %1$s could not be reached first.',
            self::DiagnosisCertificateOk => 'The connection to %1$s is trustworthy; days left until its certificate expires: %2$s.',
            self::DiagnosisCertificateExpiring => 'The certificate of %1$s expires soon (days left: %2$s). %1$s renews it automatically; if it is not renewed within a few days, contact %1$s support.',
            self::DiagnosisCertificateInvalid => 'The connection to %1$s is not trustworthy: its security certificate could not be verified. Check the status page of %1$s and contact its support.',
            self::DiagnosisServerTrustOutdated => 'The connection to %1$s is not trustworthy, because the list of trusted certificate authorities on the server of this website is outdated. Please ask the host of this website to update it.',
            self::DiagnosisCertificateNotChecked => 'The certificate of %1$s could not be checked from this server.',
            self::DiagnosisLogoutOk => 'Logout notifications from %1$s can reach this website. If a firewall protects the website, allow the sender address %2$s of %1$s (as of %3$s; check it again if %1$s changes its servers).',
            self::DiagnosisLogoutUnreachable => 'Logout notifications from %1$s probably cannot reach this website, so signing out, locking or deleting at %1$s does not end the sessions on this website at once. Allow the sender address %2$s of %1$s in your firewall (as of %3$s; check it again if %1$s changes its servers), or shorten the time under "Longest time signed in" in the settings.',
            self::DiagnosisEmergencyClosed => 'The emergency access is closed.',
            self::DiagnosisEmergencyOpen => 'The emergency access is open: a code for it is set in the configuration of this website. Remove it as soon as you no longer need it.',
            self::DiagnosisRefusalsNormal => 'Sign-ins are not failing more often than usual.',
            self::DiagnosisRefusalsAccumulated => 'Sign-ins have been failing often in the last 15 minutes. The details name the reason; the log of the plugin and the audit log of your tenant at %1$s say more.',
            self::DiagnosisNothingPending => 'Nobody is waiting for approval, and every connection belongs to an account on this website.',
            self::DiagnosisPeopleWaiting => 'People waiting for approval: %1$s.',
            self::DiagnosisOnePersonWaiting => 'One person is waiting for approval.',
            self::DiagnosisOrphanedLinks => 'Connections with %1$s that no longer belong to any account on this website: %2$s.',
            self::DiagnosisUpToDate => 'The plugin is up to date (version %1$s).',
            self::DiagnosisUpdateAvailable => 'Version %1$s of the plugin is available. Please update.',
            self::DiagnosisSecurityUpdate => 'A security update of the plugin is available (version %1$s). Please update now.',
            self::DiagnosisAddressesFit => 'The addresses registered at %1$s match the address of this website.',
            self::DiagnosisAddressesChanged => 'Signing in through %1$s no longer works, because the address of this website has changed. Enter the new addresses at %1$s; the settings show them.',
            self::DiagnosisAddressesUnknown => 'It is not recorded which addresses are registered at %1$s, so they cannot be compared. The test sign-in shows whether they match.',
            self::DiagnosisCredentialsAccepted => '%1$s accepts the access details of this website.',
            self::DiagnosisCredentialsRejected => '%1$s rejects the access details of this website; signing in through %1$s does not work. Please enter the access details of the client again in the settings.',
            self::DiagnosisCredentialsNotChecked => 'Whether %1$s accepts the access details could not be checked yet; the plugin checks it again within a day.',
            self::DiagnosisSecretUnreadable => 'The stored secret can no longer be read, for example after the website was moved. Please enter the client secret again in the settings.',
            self::DiagnosisTestMailSent => 'The test e-mail was sent to your e-mail address.',
            self::DiagnosisTestMailFailed => 'The test e-mail could not be sent.',
            self::TestMailSubject => '%1$s: test e-mail',
            self::TestMailBody => "This is the test e-mail of the diagnostics of %2\$s. If you can read it, this website can send you e-mails.\n\nThe diagnosis of the plugin:\n%3\$s\n\nThis e-mail comes each time you send the test e-mail in the diagnosis of %1\$s. It goes only to you.",
            self::DiagnosisReturnReachable => 'This website reaches its own return address.',
            self::DiagnosisReturnBlocked => 'The return from %1$s to this website is blocked, for example by a firewall; signing in through %1$s fails.',
            self::DiagnosisReturnNotTestable => 'The website could not call its return address itself; check the sign-in with the test sign-in.',
            self::DiagnosisClockOk => 'The clock of the server agrees with the time of %1$s.',
            self::DiagnosisClockSkew => 'The clock of the server deviates from the time of %1$s (difference in seconds: %2$s), so sign-ins may fail. Please ask the host of this website to set the clock correctly.',
            self::DiagnosisClockNotChecked => 'The clock of the server could not be compared with the time of %1$s.',
            self::TestSignInStepRedirect => 'Forwarding to %1$s',
            self::TestSignInStepReturn => 'Return from %1$s',
            self::TestSignInStepRedeem => 'Redeeming the sign-in code',
            self::TestSignInStepToken => 'Checking the confirmation of the sign-in (ID token)',
            self::TestSignInPassed => 'The test sign-in worked: every step was successful.',
            self::TestSignInFailed => 'The test sign-in failed at the step marked; the details name the reason.',
            self::AuditReportVersions => 'Versions of the plugin and its environment',
            self::AuditReportSettings => 'Settings and their changes',
            self::AuditReportLinkedAccounts => 'Connected accounts',
            self::AuditReportHardening => 'State of "Protect your access"',
            self::AuditReportDiagnosis => 'Result of the diagnostics',
            self::AuditReportEmergencyAccess => 'Emergency access',
            self::AuditReportLog => 'Excerpt of the log',
            self::AuditReportReferences => 'Documents of this version',
            self::AuditReportLimits => 'Limits',
            self::AuditReportOpenDecisions => 'Fundamental decisions still open',
            self::AuditLimitProtectionLevel => '%1$s claims only the "normal" protection level defined by the German Federal Office for Information Security (BSI).',
            self::AuditLimitNoCertification => '%1$s itself is not certified to ISO/IEC 27001.',
            self::HandoverAdministrators => 'Administrators connected with %1$s',
            self::HandoverEmergencyAccess => 'Emergency access',
            self::HandoverEmergencyAccessText => 'If no administrator can sign in through %1$s any more, the emergency access lets an administrator in with a code set in the configuration of this website. The handbook of the plugin describes how; it needs access to the server of this website.',
            self::HandoverTenantOwner => 'Who owns the tenant at %1$s',
            self::HandoverTenantOwnerText => 'The owner and the administrators of the tenant at %1$s can change the e-mail addresses of its accounts, lock accounts and appoint administrators. Whoever holds the tenant therefore decides who can sign in to this website. If someone else set this up for you, make sure that you own the tenant or hold an administrator account in it.',
            self::DiagnosisIncidentsNone => 'No disruption of the sign-in is open.',
            self::DiagnosisIncidentsOpen => 'A disruption of the sign-in is open; the administrators were informed by e-mail. The other checks name its cause.',
            self::DiagnosisScopeRefused => 'Sign-ins fail because %1$s refuses the permissions for the client of this website, even when the "profile" permission is left out. In the administration of your tenant at %1$s, check that this client has the permissions openid, email and profile.',
            self::DiagnosisIncidentsNotSent => 'A disruption of the sign-in is open, and this website could not send the e-mail about it. Check that the website can send e-mails, for example with the test e-mail.',
            self::DiagnosisProfileMissing => 'Sign-ins work, but %1$s refuses the "profile" permission for the client of this website, so new accounts get the default name. In %1$s, switch on the "profile" permission for the client of this website.',
            self::DiagnosisProfileOk => 'New accounts get their name from %1$s; no refusal of the "profile" permission is open.',
            self::ProfileMissingSubject => '%1$s: new accounts get no names from %2$s',
            self::ProfileMissingReminderSubject => 'Reminder – %1$s: new accounts still get no names from %2$s',
            self::ProfileMissingBody => "%5\$s\n\nSigning in to your website %3\$s through %2\$s works, but %2\$s refuses the \"profile\" permission for the client of this website.\n\nWhat this means: New accounts get the default name instead of the name from %2\$s.\n\nWhat you should do: In the administration of your tenant at %2\$s, switch on the \"profile\" permission for the client of this website. The diagnosis of the plugin:\n%4\$s\n\nUntil a sign-in with the \"profile\" permission succeeds, this e-mail comes again at most once a day. It goes to every account with access to the administration of %1\$s.",
            self::ProfileMissingBodyLink => "%6\$s\n\nSigning in to your website %3\$s through %2\$s works, but %2\$s refuses the \"profile\" permission for the client of this website.\n\nWhat this means: New accounts get the default name instead of the name from %2\$s.\n\nWhat you should do: Switch on the \"profile\" permission for the client of this website in the administration of your tenant:\n%4\$s\n\nThe diagnosis of the plugin:\n%5\$s\n\nUntil a sign-in with the \"profile\" permission succeeds, this e-mail comes again at most once a day. It goes to every account with access to the administration of %1\$s.",
            self::ProfileMissingSince => 'This is a reminder: the permission has been refused since %1$s.',
            self::GuidedRunOpen => 'A guided setup is already open, for example in another window. Continue it there, or start again and confirm that the open setup is replaced.',
            self::GuidedReplaceRunConfirm => 'Replace the open guided setup and start again',
            self::PersonalDataKeptLock => 'The account was locked when the plugin was switched off and is still locked. The record stays until an administrator has checked the address and lifted the lock; it shows which accounts still need this check.',
            self::LinkLimitSubject => '%1$s: many connection requests for %2$s',
            self::LinkLimitBody => "Today the account %2\$s on your website %4\$s reached the limit of %3\$s e-mails to confirm a connection.\n\nWhat this means: No further e-mail of this kind goes to this account until tomorrow.\n\nWhat you should do: If the person did not ask for it, check the waiting room and the sign-ins of the account at %7\$s. The account %2\$s in the user administration:\n%5\$s\n\nThe waiting room:\n%6\$s\n\nThis e-mail comes at most once a day per account. It goes to every connected administrator of %1\$s.",
            self::TenantChangePasskeyWarning => 'Before you activate your own domain at the sign-in service: with the activation, the sign-in service deletes every passkey of every person of your tenant. Where the tenant uses "passkey only", people can then get in only through account recovery. Tell your users before you activate it.',
            self::TenantChangeExplanation => 'Enter the new domain of your tenant. You will be asked to sign in through it. If that works, every connection moves to the new domain at once, and everyone signs in through it from then on.',
            self::TenantChangeWarningConfirm => 'I have read the warning about passkeys.',
            self::TenantChangeStartButton => 'Check the new address and sign in',
            self::TenantChangeWarningRequired => 'Please confirm the warning about passkeys first.',
            self::TenantChangeInvalid => 'This is not a valid new tenant domain. Nothing was changed.',
            self::TenantChangeNotActive => 'The new domain does not answer as a domain of your tenant yet. Activate it at the sign-in service first and try again. Nothing was changed.',
            self::TenantChangeOtherTenant => 'The sign-in through the new address belongs to a different tenant or to a different account. Nothing was changed.',
            self::TenantChangeExpired => 'This change is no longer valid. Please start again.',
            self::TenantChangeSummary => 'Change the tenant domain to %1$s and move every connection',
            self::TenantChangedAdminsSubject => '%1$s: the tenant domain is now %2$s',
            self::TenantChangedAdminsBody => "%4\$s changed the tenant domain of your website %3\$s from %5\$s to %2\$s; every connection moved.\n\nWhat this means: Everybody signs in through %2\$s from now on; sign-ins through the previous domain are refused.\n\nWhat you should do: You need to do nothing. If none of you planned this, check the settings of the connection at once:\n%6\$s\n\nThis e-mail comes once per change of the tenant domain. It goes to every connected administrator of %1\$s.",
            self::TenantChangedNoticeSubject => '%1$s: your sign-in now uses a new address',
            self::TenantChangedNoticeBody => "Your account on %2\$s stays connected; from now on you sign in through the new address %3\$s. If you did not expect this change, contact the operator of the website.\n\nYou get this e-mail because your account on %1\$s is connected.",
            self::SettingsTenantChangeOffer => 'To move the sign-in to another domain of your tenant, for example your own domain, change the tenant domain below. Activate your own domain at the sign-in service only after reading the warning above.',
            self::GuidedBusy => 'Another step of the guided setup is running, for example in another window. Please wait a few seconds and try again.',
            self::PersonalDataKeptAddressBlock => 'The address of the account has not been checked since its link was removed. The record stays until an administrator has checked the address; until then the website\'s own password sign-in and "forgot password" refuse the account. The record holds only the account and the time.',
            self::SettingRenewOn => 'If you switch this on, you will be asked to sign in at %1$s again.',
            self::SettingRenewOff => 'If you switch this off, you will be asked to sign in at %1$s again.',
            self::SettingRenewLonger => 'If you set a longer time, you will be asked to sign in at %1$s again.',
            self::SettingRenewNewAddress => 'If you add an address, you will be asked to sign in at %1$s again.',
            self::SettingRenewHigher => 'If you raise the limit, you will be asked to sign in at %1$s again.',
            self::CriticalOperationPending => 'A change is waiting for your sign-in at %1$s. If you cancelled the sign-in there, nothing was changed; make the change again if you still want it.',
        };
    }
    /**
     * Returns the form of a text for e-mails, which names no e-mail address.
     *
     * A summary of a change that names the address at Tuurio of the person it concerns stands in the
     * mails of the four-eyes approval in a form without it: the mails reach other administrators and
     * their mailboxes, the pages of the administration show the address to whoever may decide (UC-25
     * steps 3, 4 and 6). Every text with a {@see MessagePlaceholder::EmailAddress} has such a form, with
     * the same placeholders apart from the address; every other text is its own form.
     *
     * @return self The form for e-mails.
     */
    public function withoutAddresses(): self
    {
        return match ($this) {
            self::CriticalLinkBackendSummary => self::CriticalLinkBackendMailSummary,
            default => $this,
        };
    }
    /**
     * Returns what each placeholder of the text holds, in the order of their numbers.
     *
     * The system binding fills `%1$s` with the value of the first entry, `%2$s` with the second, and
     * shows each entry's {@see MessagePlaceholder::translatorNote()} to translators (ANF-KERN-613).
     * A text without placeholders returns an empty list.
     *
     * @return list<MessagePlaceholder> One entry per numbered placeholder of {@see self::english()}.
     */
    public function placeholders(): array
    {
        return match ($this) {
            self::DiagnosisProfileMissing, self::DiagnosisProfileOk => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SignInOtherAccountHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::LabelSignedInAs => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SignInDirectHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SignInOtherAccountContinue => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SignInContact => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SignInOtherAccountExplain => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::ButtonTenant, self::SignOutQuestion, self::SignOutConsequence, self::SignOutConfirmationNote, self::SignOutYes, self::SignOutConfirmed, self::SignOutStayedSignedIn, self::OwnLinkStartButton, self::OwnLinkConfirmQuestion, self::OwnLinkWarning, self::OwnLinkCompleted, self::OwnLinkTuurioAccountTaken, self::OwnLinkNotAssigned, self::OwnLinkConfirmationExpired, self::OwnLinkNotAvailable, self::OwnLinkAlreadyLinked, self::SignInNotPossible, self::SignOutNo, self::SignOutNotConfirmed, self::SignOutExpired, self::SignInFormExpired, self::RiskCodeRemovedPastThePlugin, self::RiskOtherSignInPaths, self::RiskTenantAdministrator, self::RiskTenantAdministratorRemedy, self::ProfileBoxConnected, self::ProfileBoxEmailNote, self::ProfileBoxAccountPage, self::ProfileBoxDeletion => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::MailFooterDefault => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::SignOutReturnNotConfirmed => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::SetupTitle, self::SetupConsentHeading, self::SetupConsentCheckbox, self::SettingsTitle, self::NoticeSetupUnfinished, self::DiagnosisTitle => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName],
            self::SetupProgress => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::SetupLaterNote => [\TuurioId\Core\Shared\Api\MessagePlaceholder::SetupLocation],
            self::SetupConsentMeaning => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            // Texts for administrators name the provider, as the setup does, whatever the branding says.
            self::SetupNextRegister, self::SetupWayManual, self::SettingAutoLinkEffect, self::SettingAutoCreateEffect, self::SettingPasswordLoginEffect, self::SwitchOffWhatApplies, self::RemovedStillAtTuurio, self::SetupWayGuided, self::GuidedAddressesHeading, self::GuidedApproveAddresses, self::GuidedWaitingApproval, self::GuidedOpenApproval, self::GuidedWaitingConfirmation, self::GuidedOpenConfirmation, self::SignInNotSetUp, self::DiagnosisScopeRefused, self::GuidedManualCheck, self::CheckTitleDiscovery, self::CheckTitleKeySet, self::CheckTitleCertificate, self::CheckTitleLogoutAddress, self::CheckTitleRegisteredAddresses, self::CheckTitleCredentials, self::LinkConfirmEffect, self::GuidedStillWaiting, self::GuidedTooManyAddresses, self::GuidedSharedHost, self::GuidedTryAgain, self::GuidedNoContract, self::GuidedNoPermission, self::GuidedApprovalHint, self::GuidedConnected, self::GuidedConnectedReplaced, self::SetupHintPlanLimits, self::SetupHintAvailability, self::SetupManualOpenClients, self::AddressesExplanation, self::LogoutAddressNotPublic, self::FieldTenantDomainHelp, self::FieldClientId, self::FieldClientSecretHelp, self::FieldInvalid, self::CheckReachable, self::CheckSigningKey, self::CheckMainDomain, self::CheckIssuerMismatch, self::CheckNoKey, self::CheckNoTenant, self::HardeningSignIn, self::HardeningRecovery, self::HardeningEmergencyAccess, self::HardeningLimits, self::DiagnosisSetupIncomplete, self::DiagnosisNoAdminConnected, self::SettingRenewOn, self::SettingRenewOff, self::SettingRenewLonger, self::SettingRenewNewAddress, self::SettingRenewHigher, self::CriticalOperationPending, self::CheckRegistrationHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::AddressesAtService, self::SettingsTenantDomainNote, self::SettingsClientIdNote, self::OpenTenantAdmin, self::OwnAccountIntro, self::AccountAtService, self::LabelEmailAtService, self::OwnLinkOtherAccount, self::SignInLostAccess, self::SignOutFallbackButton => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsConnectedTenant => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::EmergencyAccessTitle => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName],
            self::EmergencyAccessSignedIn => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalOperationSignInAgain => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalOperationNeedsLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalOperationOtherPerson => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FourEyesNotAllowed => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsOwnAccountNotLinked => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsWeakenSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames],
            self::EmergencyRelinkButton => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalLinkBackendSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::EmailAddress],
            self::CriticalLinkBackendMailSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::CriticalUnlinkBackendSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::AccountDeletedTuurioStays => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::DiagnosisNotConnected, self::DiagnosisDiscoveryOk, self::DiagnosisDiscoveryFailed, self::DiagnosisKeysOk, self::DiagnosisKeysFailed, self::DiagnosisKeysNotChecked, self::DiagnosisCertificateInvalid, self::DiagnosisServerTrustOutdated, self::DiagnosisCertificateNotChecked, self::DiagnosisRefusalsAccumulated, self::DiagnosisAddressesFit, self::DiagnosisAddressesChanged, self::DiagnosisAddressesUnknown, self::DiagnosisCredentialsAccepted, self::DiagnosisCredentialsRejected, self::DiagnosisCredentialsNotChecked, self::DiagnosisReturnBlocked, self::DiagnosisClockOk, self::DiagnosisClockNotChecked, self::TestSignInStepRedirect, self::TestSignInStepReturn => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::DiagnosisCertificateOk, self::DiagnosisCertificateExpiring, self::DiagnosisOrphanedLinks, self::DiagnosisClockSkew => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::DiagnosisLogoutOk, self::DiagnosisLogoutUnreachable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::NetworkAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date],
            self::DiagnosisPeopleWaiting => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::DiagnosisUpToDate, self::DiagnosisUpdateAvailable, self::DiagnosisSecurityUpdate => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Version],
            self::AuditLimitProtectionLevel, self::AuditLimitNoCertification, self::HandoverAdministrators, self::HandoverEmergencyAccessText, self::HandoverTenantOwner, self::HandoverTenantOwnerText => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::FurtherAdminFulfilled => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FurtherAdminOpen => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FurtherAdminAttention => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FurtherAdminWay => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FurtherAdminTenant => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::FurtherAdminNotLinked => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::UnlinkSoleAdminWarning, self::DeleteSoleAdminWarning, self::RightsSoleAdminWarning => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::FourEyesSwitchedOff => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FourEyesLapsedHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesFactApprovers => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList],
            self::DiagnosisHardeningOpen, self::DiagnosisAdminConnected, self::DiagnosisAdminLongUnseen => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::TenantChangeSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::WaitingBackendSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::WaitingBackendBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::WaitingLimitSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::WaitingLimitBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::LinkLimitSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::LinkLimitBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::DefaultRoleBackendSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::DefaultRoleBackendBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::DefaultRoleNamed => [\TuurioId\Core\Shared\Api\MessagePlaceholder::RoleName],
            self::AccountDisabledSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::AccountDisabledBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::RightsRaisedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::RightsRaisedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::EmailPendingAdminsSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::EmailPendingAdminsBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::EmailPendingOldSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::EmailPendingOldBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::EmailRejectedAdminsSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::EmailRejectedAdminsBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::EmailConflictAdminsSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::EmailConflictAdminsBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::LinkRequestSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::LinkRequestBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ConfirmationAddress],
            self::OwnLinkNoticeSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::OwnLinkNoticeBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::UnlinkNoticeSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::UnlinkNoticeBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::ForgotPasswordLinkedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::ForgotPasswordLinkedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::EmailTakenOverNewSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::EmailTakenOverNewBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::EmailTakenOverOldSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::EmailTakenOverOldBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::TenantChangedNoticeSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::TenantChangedNoticeBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::FourEyesRequestSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::FourEyesRequestBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesDoneSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::FourEyesDoneBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesNotDoneSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::FourEyesNotDoneBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesRejectedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::FourEyesRejectedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesLapsedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::FourEyesLapsedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesSwitchedOffSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::FourEyesSwitchedOffBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::FourEyesGoneAccount => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::SoleAdminLeftSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::SoleAdminLeftBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SoleAdminLeftUnlinkedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SoleAdminLeftDeletedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SoleAdminLeftRightsBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::FurtherAdminUnseenSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::FurtherAdminUnseenBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SettingsWeakenedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::SettingsWeakenedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::TenantChangedAdminsSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::TenantChangedAdminsBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::EmergencyAccessUsedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::EmergencyAccessUsedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::EmergencyAccessFailedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::EmergencyAccessFailedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::EmergencyAccessAttempts => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::EmergencyRelinkedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::EmergencyRelinkedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::IncidentSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::IncidentReminderSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::IncidentResolvedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::IncidentResolvedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::IncidentReminderSince => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Date],
            self::IncidentUnreachable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentCertificateInvalid => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentServerTrustOutdated => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentDiscoveryUnusable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentKeySetUnusable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentKeyMismatch => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentAddressesChanged => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentAddressesChangedLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentCredentialsRejected => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentCredentialsRejectedLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentUserLimit => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentUserLimitLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentScopeRefused => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentScopeRefusedLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentClockSkew => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentSecretUnreadable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentLogoutUnreachable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::IncidentEmergencyAccessOpen => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::ProfileMissingSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ProfileMissingReminderSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ProfileMissingBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::ProfileMissingBodyLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::ProfileMissingSince => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Date],
            self::RiskMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence],
            self::RiskMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SwitchedOffSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SwitchedOffBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList],
            self::SwitchedOffBodyLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::AccountRelockedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::AccountsRelockedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::AccountsRelockedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::AccountRelockedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::TestMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost],
            self::TestMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::ExtensionMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName],
            self::ExtensionMailInfoSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName],
            self::ExtensionMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ExtensionMailSeveralSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::ExtensionMailSeveralBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ExtensionVersionMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ExtensionVersionMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::ExtensionVersionInstalled => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Version, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Version],
            self::ExtensionVersionUnreadable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Version],
            self::ExtensionVersionReminderSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName],
            self::ExtensionVersionReminderBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date, \TuurioId\Core\Shared\Api\MessagePlaceholder::Sentence, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SignInBlockMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SignInBlockMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteHost, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            default => [],
        };
    }
}

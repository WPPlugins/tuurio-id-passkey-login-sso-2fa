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
     * Checklist point (d): set up a second administrator (ANF-KERN-426).
     */
    case HardeningSecondAdmin = 'hardening_second_admin';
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
     * Subject of the notification to the person chosen as the second administrator (ANF-KERN-426 (d),
     * criterion (6)); `%1$s` is the website's address.
     */
    case SecondAdminChosenSubject = 'second_admin_chosen_subject';
    /**
     * Text of the notification to the person chosen as the second administrator (ANF-KERN-426 (d),
     * criteria (6), (6a)): who chose, what the office means and the two next steps, with the addresses
     * of the sign-in page and of the page of the own account and no value that unlocks anything;
     * `%1$s` is the website's address, `%2$s` the name of the choosing administrator, `%3$s` the name
     * of the provider, `%4$s` the sign-in page, `%5$s` the page of the own account.
     */
    case SecondAdminChosenBody = 'second_admin_chosen_body';
    /**
     * Subject of the notification to the choosing administrator that the second administrator is set
     * up (ANF-KERN-426 (d), criterion (6e)); `%1$s` is the website's address.
     */
    case SecondAdminDoneSubject = 'second_admin_done_subject';
    /**
     * Text of the notification to the choosing administrator that the second administrator is set up
     * (ANF-KERN-426 (d), criterion (6e)); `%1$s` is the website's address, `%2$s` the name of the
     * second administrator.
     */
    case SecondAdminDoneBody = 'second_admin_done_body';
    /**
     * Subject of the notification to the former second administrator that an administrator ended the
     * office (ANF-KERN-426 (d), criterion (7b)); `%1$s` is the website's address.
     */
    case SecondAdminEndedSubject = 'second_admin_ended_subject';
    /**
     * Text of the notification to the former second administrator that an administrator ended the
     * office (ANF-KERN-426 (d), criterion (7b)); `%1$s` is the website's address, `%2$s` the name of
     * the administrator who ended it.
     */
    case SecondAdminEndedBody = 'second_admin_ended_body';
    /**
     * Subject of the notification to the choosing administrator that the chosen person gave the
     * office back (ANF-KERN-426 (d), criterion (7c)); `%1$s` is the website's address.
     */
    case SecondAdminReturnedSubject = 'second_admin_returned_subject';
    /**
     * Text of the notification to the choosing administrator that the chosen person gave the office
     * back (ANF-KERN-426 (d), criterion (7c)); `%1$s` is the website's address, `%2$s` the name of the
     * person.
     */
    case SecondAdminReturnedBody = 'second_admin_returned_body';
    /**
     * Diagnosis D5 during the initial setup (UC-03 D5, ANF-KERN-117).
     */
    case DiagnosisSetupIncomplete = 'diagnosis_setup_incomplete';
    /**
     * Diagnosis D5 when no usable administrator account is linked any more (UC-03 D5, ANF-KERN-117).
     */
    case DiagnosisNoAdminConnected = 'diagnosis_no_admin_connected';
    /**
     * Diagnosis D5 with open points of the checklist (ANF-KERN-426).
     */
    case DiagnosisHardeningOpen = 'diagnosis_hardening_open';
    /**
     * Diagnosis D5 in order.
     */
    case DiagnosisAdminConnected = 'diagnosis_admin_connected';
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
     * Subject of the e-mail when another extension that can affect the sign-in became active
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
     */
    case ExtensionMailSubject = 'extension_mail_subject';
    /**
     * Text of the e-mail when another extension that can affect the sign-in became active: the
     * extensions with what they do and what to do, and the address of the list
     * ({@see \TuurioId\Core\Diagnostics\Api\ExtensionNotices}).
     */
    case ExtensionMailBody = 'extension_mail_body';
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
     * Notice on the settings page while only one administrator is linked (ANF-KERN-425).
     */
    case FourEyesOnlyOneAdmin = 'four_eyes_only_one_admin';
    /**
     * The confirmation link was mailed (ANF-KERN-425).
     */
    case FourEyesConfirmationSent = 'four_eyes_confirmation_sent';
    /**
     * Subject of the mail to the other administrators about a new request (ANF-KERN-423).
     */
    case FourEyesRequestSubject = 'four_eyes_request_subject';
    /**
     * Mail to the other administrators about a new request (ANF-KERN-423).
     */
    case FourEyesRequestBody = 'four_eyes_request_body';
    /**
     * Subject of the mails about the outcome of a request (ANF-KERN-423, ANF-KERN-424).
     */
    case FourEyesResultSubject = 'four_eyes_result_subject';
    /**
     * Mail: the request was approved or confirmed and the change was made (ANF-KERN-423).
     */
    case FourEyesDoneBody = 'four_eyes_done_body';
    /**
     * Mail: the request was approved but the change was not made, because something changed or it failed (ANF-KERN-423 (2)).
     */
    case FourEyesNotDoneBody = 'four_eyes_not_done_body';
    /**
     * Mail: the request was rejected (UC-25, step 5).
     */
    case FourEyesRejectedBody = 'four_eyes_rejected_body';
    /**
     * Mail to the requester: the request lapsed (ANF-KERN-424).
     */
    case FourEyesLapsedBody = 'four_eyes_lapsed_body';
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
     * Subject of the mail with the confirmation link (ANF-KERN-425).
     */
    case FourEyesConfirmSubject = 'four_eyes_confirm_subject';
    /**
     * Mail with the confirmation link (ANF-KERN-425, ANF-KERN-106).
     */
    case FourEyesConfirmBody = 'four_eyes_confirm_body';
    /**
     * Question on the confirmation page (ANF-KERN-107).
     */
    case FourEyesConfirmQuestion = 'four_eyes_confirm_question';
    /**
     * The link was opened in another browser: sign in again first (ANF-KERN-108).
     */
    case FourEyesConfirmSignInFirst = 'four_eyes_confirm_sign_in_first';
    /**
     * The confirmation link is unknown, used or expired (ANF-KERN-106).
     */
    case FourEyesLinkInvalid = 'four_eyes_link_invalid';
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
     * Button: confirm on the confirmation page.
     */
    case FourEyesConfirmButton = 'four_eyes_confirm_button';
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
     * The confirmation link lapsed because a second administrator can approve now (ANF-KERN-136 (2), ANF-KERN-425).
     */
    case FourEyesSecondAdmin = 'four_eyes_second_admin';
    /**
     * Mail to the requester: the confirmation link lapsed because a second administrator can approve now (ANF-KERN-136 (2)).
     */
    case FourEyesSecondAdminBody = 'four_eyes_second_admin_body';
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
            self::ProfileBoxEmailNote => 'Your e-mail address is managed at %1$s. Change it there; this website takes over the new address.',
            self::ProfileBoxAccountPage => 'Open your account page at %1$s',
            self::ProfileBoxDeletion => 'You delete your account on this website here, and your account at %1$s at %1$s. If you delete only your account at %1$s, you can no longer get into your account on this website.',
            self::HardeningSignIn => 'Strengthen your sign-in at %1$s: add a passkey. In addition, switch on the passkey requirement or "passkey only" for your tenant, or the multi-factor requirement for your role.',
            self::HardeningRecovery => 'Set up recovery at %1$s, so that you can get back into your account if you lose access: a recovery code and a second e-mail address. If your tenant does not use "passkey only", "forgot password" at %1$s also helps.',
            self::HardeningEmergencyAccess => 'Read in the handbook how the emergency access works, in case you can no longer sign in with %1$s. It needs access to the server of this website.',
            self::HardeningSecondAdmin => 'Set up a second administrator, so that the website does not depend on a single account.',
            self::OwnLinkStartButton => 'Connect my account with %1$s',
            self::OwnLinkConfirmQuestion => 'Connect your account on this website with this account at %1$s?',
            self::OwnLinkWarning => 'After connecting, the password of this website no longer works for this account. If you can no longer sign in with %1$s, only the emergency access helps; it needs access to the server of this website.',
            self::OwnLinkConfirmButton => 'Connect',
            self::OwnLinkCancelButton => 'Cancel',
            self::OwnLinkCompleted => 'Your account on this website is now connected with your account at %1$s. From now on, you sign in to this website with %1$s.',
            self::OwnLinkCancelled => 'Your account on this website was not connected. Nothing was changed.',
            self::OwnLinkExpired => 'The confirmation is no longer valid. Please start connecting again.',
            self::OwnLinkReplaced => 'This sign-in belongs to an attempt you have started again since. Nothing was connected. Continue with the newer attempt or start again.',
            self::OwnLinkNotAssigned => 'The sign-in at %1$s could not be matched to your attempt to connect. Nothing was connected. Please start connecting again.',
            self::OwnLinkConfirmationExpired => 'The confirmation took longer than five minutes after the sign-in at %1$s. Nothing was connected. Please start connecting again.',
            self::OwnLinkFailed => 'Connecting was not possible: the sign-in could not be confirmed. Please sign in with an account at the tenant shown here.',
            self::OwnLinkStateChanged => 'Your account on this website or its rights changed in the meantime. Nothing was connected. Please start again.',
            self::OwnLinkTuurioAccountTaken => 'This account at %1$s is already connected with another account on this website. An administrator can first remove that connection.',
            self::OwnLinkNotAvailable => 'Another administrator account on this website is already connected with %1$s. That administrator can connect further administrators.',
            self::OwnLinkNotAllowed => 'Only administrators of this website can connect their own account.',
            self::OwnLinkAlreadyLinked => 'Your account on this website is already connected with %1$s.',
            self::OwnLinkNoticeSubject => 'Your account on %1$s was connected with an account at %2$s',
            self::OwnLinkNoticeBody => 'Your account on %1$s was connected with an account at %2$s. From now on, you sign in to %1$s with your account at %2$s; the password of the website no longer works for this account. If you did not connect these accounts yourself, contact the operator of the website at once and ask them to remove the connection.',
            self::SecondAdminChosenSubject => 'You were chosen as the second administrator of %1$s',
            self::SecondAdminChosenBody => "%2\$s chose you as the second administrator of %1\$s. If %2\$s is unavailable, you keep the website reachable: you decide about waiting sign-ins and approvals, and you get the same warnings by e-mail.\n\nOne step is left: accept the role on the page of your account. Sign in on the sign-in page of the website with your account at %3\$s:\n%4\$s\nThen open the page of your account:\n%5\$s\n\nThis e-mail contains no link that changes anything by itself. If you do not want the role, give it back on the page of your account.",
            self::SecondAdminDoneSubject => 'The second administrator of %1$s is set up',
            self::SecondAdminDoneBody => '%2$s is now the second administrator of %1$s: the account is connected and %2$s accepted the role. From now on, %2$s gets the same warnings as you.',
            self::SecondAdminEndedSubject => 'You are no longer the second administrator of %1$s',
            self::SecondAdminEndedBody => '%2$s ended your role as the second administrator of %1$s. Your account and its rights on the website stay as they are; you are just no longer named as the second administrator.',
            self::SecondAdminReturnedSubject => 'The second administrator of %1$s gave back the role',
            self::SecondAdminReturnedBody => '%2$s gave back the role of second administrator of %1$s. The account and its rights on the website stay as they are. Choose another person on the page of the second administrator in the settings, so that the website does not depend on a single account.',
            self::DiagnosisSetupIncomplete => 'Setup not completed: connect your administrator account on this website with your account at %1$s. Until then, nobody else can sign in to this website with %1$s.',
            self::DiagnosisNoAdminConnected => 'No administrator account on this website is connected with %1$s. Please connect an administrator account.',
            self::DiagnosisHardeningOpen => 'An administrator account is connected with %1$s. Some points under "Protect your access" are still open.',
            self::DiagnosisAdminConnected => 'An administrator account is connected with %1$s, and all points under "Protect your access" are confirmed.',
            self::PersonalDataKeptLog => 'Log entries about this person stay until their period ends: they are deleted after 90 days, the e-mail addresses in them after 30 days. They show what happened to the account and are needed to follow up security incidents.',
            self::HardeningLimits => 'This website cannot check how you sign in to %1$s, for example whether with a passkey, nor whether you have set up recovery there; it does not receive this information from %1$s. That is why it treats every sign-in like the least secure one possible.',
            self::SetupTitle => '%1$s – Setup',
            self::SetupMenu => 'Setup',
            self::SetupProgress => 'Step %1$s of %2$s',
            self::SetupStepConsent => 'Consent',
            self::SetupStepWay => 'Way',
            self::SetupStepConnection => 'Connection',
            self::SetupStepCheck => 'Check',
            self::SetupStepOwnAccount => 'Own account',
            self::SetupStepLimits => 'Hints',
            self::RisksHeading => 'Hints: where the plugin needs you',
            self::RisksConfirm => 'I have read this',
            self::RiskSwitchOffOpensPasswords => 'Website passwords and "forgot password" work again for accounts that are not locked. If an account still uses an old e-mail address, the person who now owns that address could gain access.',
            self::RiskSwitchOffOpensPasswordsRemedy => 'Read the warning before switching off. Afterwards, check the e-mail addresses of the accounts and remove accounts that are no longer needed.',
            self::RiskSwitchOffOpensPasswordsTitle => 'Switching off the plugin',
            self::RiskCodeRemovedPastThePlugin => 'Removing the plugin\'s files or data outside its removal process can leave sessions begun through %1$s active and make "forgot password" of this website available again.',
            self::RiskCodeRemovedPastThePluginRemedy => 'Follow the steps for this case in the handbook: replace the security keys of the website or end its sessions.',
            self::RiskCodeRemovedPastThePluginTitle => 'Removing files or data directly',
            self::RiskNoScheduler => 'Without visits to the website or a scheduled task on the server, the regular checks do not run. Problems may only be noticed at the next visit.',
            self::RiskNoSchedulerRemedy => 'Ask your hosting provider to set up a regular task on the server, also called cron.',
            self::RiskNoSchedulerTitle => 'Checks need regular activity',
            self::RiskOtherSignInPaths => 'Another extension may let people sign in without %1$s if this plugin cannot block that way of signing in.',
            self::RiskOtherSignInPathsRemedy => 'Review the sign-in extensions the diagnosis lists. Switch an extension off, or keep it after deciding to accept this limit.',
            self::RiskOtherSignInPathsTitle => 'Other ways of signing in',
            self::RiskNewAccountShowsAddress => 'When a new account is created at once, this reveals that its e-mail address was not registered on this website before.',
            self::RiskNewAccountShowsAddressRemedy => 'Switch off the automatic creation of accounts if your website needs to keep this information private.',
            self::RiskNewAccountShowsAddressTitle => 'New accounts reveal addresses',
            self::RiskOpenTabAfterSignOut => 'A browser tab that was open before signing out keeps showing its content until it is reloaded; nothing can be done in it any more.',
            self::RiskOpenTabAfterSignOutTitle => 'Open tabs after signing out',
            self::RiskTenantChange => 'Changing to another tenant means that every account on this website has to be connected again.',
            self::RiskTenantChangeRemedy => 'Plan the change and inform the people who sign in to this website beforehand.',
            self::RiskTenantChangeTitle => 'Changing the tenant',
            self::RiskTenantAdministrator => 'An administrator of your tenant at %1$s can gain access to a connected account through its e-mail address and password recovery, unless the account is protected by several factors or "passkey only".',
            self::RiskTenantAdministratorRemedy => 'Protect administrator accounts at %1$s with several factors or "passkey only".',
            self::RiskTenantAdministratorTitle => 'Administrators of the tenant',
            self::RiskMailSubject => 'Something you should know about the sign-in on %1$s',
            self::RiskMailBody => 'The sign-in plugin on %1$s noticed a case that limits how well it can protect the sign-in. Open the plugin\'s diagnosis to read what it means and what you can do.',
            self::ExtensionMailSubject => 'An extension that can affect the sign-in is now active on %1$s',
            self::SignInBlockMailSubject => 'The sign-in through the sign-in service is locked on %1$s',
            self::SignInBlockMailBody => 'On %1$s nobody can sign in through the sign-in service at the moment, and no account can be connected: %2$s People who are signed in stay signed in, and the emergency access still works. The page of the other extensions shows the details: %3$s',
            self::ExtensionVersionMailSubject => 'An extension on %1$s has a version that is not approved for the sign-in',
            self::ExtensionVersionMailBody => 'On %1$s the following has a newer version than the one tested with the sign-in service: %2$s Please decide by %3$s how to go on. Nothing was switched off: the other extensions and the sign-in through the sign-in service keep running. The page of the other extensions shows the details: %4$s',
            self::ExtensionVersionReminderSubject => 'Reminder: a decision about an extension is open on %1$s',
            self::ExtensionVersionReminderBody => 'On %1$s a decision is still open: %2$s The time to decide has passed. Nothing was switched off. This reminder comes once a week until it is decided. The page of the other extensions shows the details: %3$s',
            self::ExtensionMailBody => 'On %1$s the following is now active and can affect the sign-in: %2$s Please check now whether this is intended. No other extension was switched off. The list of the other extensions shows every finding: %3$s',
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
            self::SetupWayGuided => 'Create a new client automatically (guided setup): you sign in to %1$s or register there. Your tenant follows from that sign-in, and %1$s creates the client of this website in it (a client is %1$s\'s name for the entry of a website).',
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
            self::GuidedCancelled => 'The guided setup was cancelled. Nothing was taken over. You can start again.',
            self::GuidedExpired => 'The time for the confirmation has run out. Nothing was taken over. Start the guided setup again with one click. If you could not get as far as the approval, check in the administration of your tenant whether its contract is active, or connect manually.',
            self::GuidedFailed => 'The guided setup could not be completed. Nothing was taken over. Please start again or connect manually.',
            self::GuidedNoContract => '%1$s refused the setup: your tenant has no active contract, or the limit of your plan for websites is reached. Check your plan in the administration of your tenant at %1$s. Nothing was taken over.',
            self::GuidedNoPermission => '%1$s refused the setup: your %1$s account lacks the right to add websites, or your plan does not include the guided setup. Ask an administrator of your tenant or connect manually. Nothing was taken over.',
            self::GuidedApprovalHint => 'Can you not get as far as the approval at %1$s, for example because its sign-in page keeps coming back? Check in the administration of your tenant whether its contract is active, or connect manually.',
            self::GuidedConnected => '%1$s created the entry of this website, and the website is now connected.',
            self::GuidedConnectedReplaced => '%1$s created a new entry of this website, and the website is now connected with it. The previous entry still exists at %1$s: delete it under "Clients" in the administration of %1$s, so that it no longer sends sign-out messages to this website.',
            self::GuidedUnsupported => 'The guided setup is not available for this website at the moment. Please connect manually.',
            self::GuidedTooManyAddresses => 'This installation has more website addresses than the guided setup can register at %1$s. Please connect manually.',
            self::GuidedSharedHost => 'Several sites of this installation share one domain with different paths. The guided setup registers only one address per domain at %1$s. Please connect manually and enter all addresses shown there at %1$s.',
            self::GuidedAddressesChanged => 'The addresses of this website changed in the meantime. Please check them and confirm them again.',
            self::SetupHintPlanLimits => 'Your plan at %1$s limits how many websites and active users your tenant may have. When a limit is reached, no further website can be added and new people cannot sign in until you change the plan.',
            self::SetupHintAvailability => '%1$s promises a fixed availability only in the plans Business and Enterprise.',
            self::SetupHintPlanName => 'Your plan',
            self::PhpVersionTooOld => 'The plugin needs PHP 8.2 or newer. Please ask your host to update PHP; until then the plugin cannot be switched on or updated.',
            self::UpdateFailed => 'The update could not take over the stored data. Nothing was changed. Please go back to the previous version of the plugin; the emergency access still works.',
            self::SwitchOffWhatApplies => 'After switching off, the sign-in with %1$s ends. Whoever can sign in to this website only with %1$s no longer gets in, and the website\'s own password sign-in applies to every account again.',
            self::SwitchOffLockOffer => 'The address of a connected account may be outdated and now belong to someone else, who could then open the account with "forgot password" — for example the address of a former employee that was given to a new colleague. Therefore the connected accounts below are locked with the website\'s own lock; you can leave out single accounts. An administrator lifts a lock after checking the address.',
            self::SwitchOffNoLockNotice => 'This website has no account lock that keeps working without the plugin. After switching off, connected accounts can be opened with "forgot password" at their last address, even if that address now belongs to someone else.',
            self::SwitchOffOwnAccessMissing => 'Your account has no e-mail address on this website. After switching off you may not get back in with "forgot password". Set a password or an e-mail address for your account first.',
            self::SwitchOffListChanged => 'The list of accounts changed in the meantime. Nothing was changed. Please check the list again.',
            self::SwitchOffLockFailed => 'Not every account could be locked. The plugin was not switched off. Please try again.',
            self::SwitchedOffSubject => 'The sign-in with %1$s on %2$s has ended',
            self::SwitchedOffBody => 'The sign-in with %1$s on %2$s has ended because the plugin was switched off or removed. Every sign-in that began through %1$s has ended. Connected accounts: %3$s. From now on, the website\'s own sign-in applies to every account. Check the locked accounts and lift a lock only after checking the address; to use %1$s again, switch the plugin on again. This website stays registered at %1$s. If you no longer want to use %1$s on it, you can delete its entry in the administration of your tenant.',
            self::SwitchedOffBodyLink => 'The sign-in with %1$s on %2$s has ended because the plugin was switched off or removed. Every sign-in that began through %1$s has ended. Connected accounts: %3$s. From now on, the website\'s own sign-in applies to every account. Check the locked accounts and lift a lock only after checking the address; to use %1$s again, switch the plugin on again. This website stays registered at %1$s. If you no longer want to use %1$s on it, you can delete its entry in the administration of your tenant at %4$s.',
            self::RemovedStillAtTuurio => 'The plugin and all its data were removed. This website is still registered at %1$s; you can delete its entry in the administration of your tenant.',
            self::RemovalFailed => 'The plugin\'s data could not be removed completely. Please try again; the handbook describes how to delete the data by hand.',
            self::LockedAtSwitchOff => 'Accounts locked when the plugin was switched off',
            self::UnlockAfterCheck => 'Lift the lock after checking the address',
            self::AccountUnlocked => 'The lock of the account was lifted.',
            self::SettingAutoLink => 'Connect accounts without backend access automatically',
            self::SettingAutoLinkEffect => 'A person whose account here has no backend access and the same confirmed e-mail address as at %1$s is connected at the first sign-in without asking an administrator.',
            self::SettingAutoCreate => 'Create new accounts automatically',
            self::SettingAutoCreateEffect => 'A person who signs in with %1$s and has no account here gets a new account with the default role.',
            self::SettingDefaultRole => 'Role of new accounts',
            self::SettingDefaultRoleEffect => 'New accounts get this role. Only roles without backend access can be chosen.',
            self::SettingsEntriesHeading => 'Settings per entry point',
            self::SettingEntryAutoCreate => 'New accounts',
            self::SettingEntryAutoCreateEffect => 'Decides whether a person who signs in here for the first time gets an account at once or waits for an administrator.',
            self::SettingEntryRole => 'Role of new accounts from here',
            self::SettingEntryRoleEffect => 'Accounts created from here get this role. Only roles without backend access can be chosen.',
            self::SettingEntryRoleByExtension => 'The plugin of this form creates the account and sets its role itself.',
            self::SettingEntryNoProtection => 'Entry points are no protection: a person who wants to avoid the waiting room can sign in at an entry point that admits at once. To review every new person, set every entry point to “Waiting room”.',
            self::SettingEntryFollowArea => 'Like the rest of this website',
            self::SettingEntryPresetAdmit => 'Default of this entry point: admit at once',
            self::SettingEntryPresetWait => 'Default of this entry point: waiting room',
            self::SettingEntryPresetRole => 'Default of this entry point',
            self::SettingEntryAdmit => 'Admit at once',
            self::SettingEntryWait => 'Waiting room',
            self::SettingFourEyes => 'Four-eyes approval',
            self::SettingValueOn => 'on',
            self::SettingValueOff => 'off',
            self::SettingFourEyesEffect => 'Critical changes, such as weakening these settings or removing the plugin, need the approval of a second connected administrator.',
            self::SettingFourEyesSuggested => 'A second administrator is connected now. We suggest switching on the four-eyes approval.',
            self::SettingPasswordLogin => 'Own password sign-in for accounts without a connection',
            self::SettingPasswordLoginEffect => 'Accounts that are not connected with %1$s can still sign in with the password of this website. Connected accounts always sign in with %1$s.',
            self::SettingMaxWithoutBackend => 'Longest sign-in of accounts without backend access (seconds)',
            self::SettingIdleWithoutBackend => 'Sign-out after inactivity, accounts without backend access (seconds, empty for none)',
            self::SettingMaxWithBackend => 'Longest sign-in of accounts with backend access (seconds)',
            self::SettingIdleWithBackend => 'Sign-out after inactivity, accounts with backend access (seconds)',
            self::SettingSessionEffect => 'A sign-in on this website ends at the latest after this time. The values can be shortened, not extended beyond the defaults.',
            self::SettingTrustedProxies => 'Upstream servers (IP addresses)',
            self::SettingTrustedProxiesEffect => 'Only if a request comes from one of these servers does the plugin believe the visitor\'s address it passes on. Leave it empty unless your host runs a proxy in front of the website.',
            self::SettingWaitingRoomLimit => 'New waiting-room entries per hour at most',
            self::SettingWaitingRoomLimitEffect => 'Beyond this number, further people who wait for an administrator are turned away for the hour, so the waiting room cannot be flooded.',
            self::SettingContact => 'Contact for people who get stuck',
            self::SettingContactEffect => 'Shown to people who cannot sign in or connect their account, for example an e-mail address or a page.',
            self::SettingsSaved => 'The settings were saved.',
            self::SettingsInvalid => 'Some entries are not valid. Nothing was saved. Please check the marked fields.',
            self::SettingsImportInvalid => 'This file is not a settings file of this plugin, or it holds entries that are not settings. Nothing was taken over.',
            self::SetupManualHeading => 'Connect manually',
            self::SetupManualOpenClients => 'In the administration of your tenant at %1$s, open "OAuth2 client applications" and choose "Create new client".',
            self::SetupManualEnterAddresses => 'Enter every address below there exactly as shown.',
            self::SetupManualCopyAccessData => 'Copy the client ID and the client secret of the new client into the fields below.',
            self::AddressLoginReturn => 'Login return address',
            self::AddressLogoutReturn => 'Logout return address',
            self::AddressLogoutNotification => 'Logout notification address',
            self::AddressesExplanation => '%1$s sends visitors back to a return address after they sign in or out, and sends sign-out messages to the logout notification address.',
            self::AddressesAtService => 'Addresses at %1$s',
            self::CopyButton => 'Copy',
            self::CopyDone => 'Copied',
            self::LogoutAddressNotPublic => '%1$s cannot reach the logout notification address. If someone signs out at %1$s, this website is not told, and their sign-in here only ends when its time runs out. Ask your host to make the address reachable from the internet, or shorten the session length in the settings.',
            self::FieldTenantDomain => 'Tenant domain',
            self::FieldTenantDomainHelp => 'The address at which you sign in to %1$s, for example yourname.id.tuurio.com or login.example.com. You find it in the address bar of your browser while you are signed in there. It is not the name of the client.',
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
            self::CheckMainDomain => 'This is the general %1$s address. Please enter the address of your tenant.',
            self::CheckIssuerMismatch => 'This address does not belong to your tenant. Enter exactly the address at which you sign in to %1$s.',
            self::CheckNoKey => '%1$s offers no suitable signing key at this address, so the website cannot check sign-ins. Please try again later; if the error remains, contact the support of %1$s.',
            self::CheckOtherTenant => 'These access data belong to a different tenant. To switch tenants, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.',
            self::SetupTenantFixed => 'This website is already connected, so its tenant domain can no longer be changed here and the guided setup is no longer offered. You can enter a new client ID and a new client secret of the same tenant by hand: every account link and every setting stays. To move to another address of the same tenant, for example your own domain, change the address of the tenant in the settings. Another tenant has other accounts: for it, delete the plugin with all its data and set it up again; afterwards every account on this website that was connected must be connected again.',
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
            self::SettingsClientSecretNote => 'The secret access value of this website. It is never shown again.',
            self::SecretSaved => 'saved',
            self::EnterNewAccessData => 'Enter new access data',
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
            self::DiagnosisTitle => '%1$s – Diagnosis',
            self::CheckTitleDiscovery => 'Connection to %1$s',
            self::CheckTitleKeySet => 'Signing keys of %1$s',
            self::CheckTitleCertificate => 'Certificate of %1$s',
            self::CheckTitleLogoutAddress => 'Logout notices from %1$s',
            self::CheckTitleAdminConnected => 'Connected administrator',
            self::CheckTitleEmergencyAccess => 'Emergency access',
            self::CheckTitleRefusals => 'Refused sign-ins',
            self::CheckTitlePending => 'Waiting room and connections',
            self::CheckTitleVersions => 'Version of the plugin',
            self::CheckTitleTestSignIn => 'Test sign-in',
            self::CheckTitleRegisteredAddresses => 'Addresses registered at %1$s',
            self::CheckTitleCredentials => 'Access data at %1$s',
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
            self::CheckTitleLogoutAudience => 'Sign-out messages for other connections',
            self::DiagnosisLogoutOtherClient => 'A sign-out message was meant for another website connection; check the connections of this website at the sign-in service.',
            self::DiagnosisLogoutOtherClientNone => 'The log holds no sign-out message for another website connection. This does not show that sign-out messages arrive.',
            self::CheckTitleFailed => 'Check that could not run',
            self::DiagnosisMenu => 'Diagnosis',
            self::EmergencyRelinkButton => 'Connect my account with %1$s again',
            self::EmergencyRelinkSummary => 'Connect this account anew after the emergency access; an earlier connection of it is removed.',
            self::EmergencyRelinkedSubject => 'An administrator account of %1$s was connected anew after the emergency access',
            self::EmergencyRelinkedBody => 'After a sign-in through the emergency access, the account %2$s on %1$s was connected with an account at the sign-in service anew; an earlier connection of this account was removed. If nobody of you planned this, remove the code from the configuration and check the administrator accounts at once.',
            self::SettingsOwnAccountNotLinked => 'You can switch off the password sign-in of this website only after your own account is connected with %1$s; otherwise you would lock yourself out. Nothing was changed.',
            self::SettingsWeakenSummary => 'Change settings so that the protection becomes weaker: %1$s.',
            self::SettingsWeakenedSubject => 'The protection settings of %1$s were made weaker',
            self::SettingsWeakenedBody => 'An administrator changed settings of %1$s so that the protection is weaker: %2$s. If nobody of you planned this, check the settings at once.',
            self::FourEyesWaiting => 'Waiting for the approval of a second administrator. Nothing has been changed yet. The request expires after 48 hours.',
            self::FourEyesRequestOpen => 'There is already an open request for this. Wait for its decision or withdraw it. Nothing was changed.',
            self::FourEyesOnlyOneAdmin => 'Four-eyes approval not possible: only one administrator is connected with %1$s. Critical changes are confirmed with a link sent to your e-mail address instead.',
            self::FourEyesConfirmationSent => 'We sent a confirmation link to the e-mail address of your account. The change is made only after you confirm it; the link is valid for 60 minutes.',
            self::FourEyesRequestSubject => 'A change on %1$s is waiting for your approval',
            self::FourEyesRequestBody => 'An administrator of %1$s asked for a change that needs the approval of a second administrator: %2$s. Open the approvals of the plugin in the administration of the website to see exactly what is to happen, and approve or reject it. The request expires after 48 hours.',
            self::FourEyesResultSubject => 'Outcome of a requested change on %1$s',
            self::FourEyesDoneBody => 'The requested change on %1$s was approved and has been made exactly as requested: %2$s.',
            self::FourEyesNotDoneBody => 'The requested change on %1$s was approved, but it could not be completed as requested: something changed in the meantime or a step of it failed. Please check the current state. The change was: %2$s.',
            self::FourEyesRejectedBody => 'The requested change on %1$s was rejected. Nothing was changed. The change was: %2$s.',
            self::FourEyesLapsedBody => 'Your requested change on %1$s is no longer valid: it expired, was withdrawn, or an administrator lost access to the administration or the connection. Nothing was changed. The change was: %2$s.',
            self::FourEyesRejected => 'The request was rejected. Nothing was changed.',
            self::FourEyesWithdrawn => 'The request was withdrawn. Nothing was changed.',
            self::FourEyesExpired => 'This request is no longer valid. Nothing was changed.',
            self::FourEyesNotAllowed => 'You cannot decide on this request. It needs another administrator with another account at %1$s. Nothing was changed.',
            self::FourEyesConfirmSubject => 'Confirm a change on %1$s',
            self::FourEyesConfirmBody => 'You asked for a change on %1$s: %3$s. Open this link to see it and to confirm it: %2$s The link is valid for 60 minutes and works once. If you did not ask for it, ignore this e-mail; nothing is changed.',
            self::FourEyesConfirmQuestion => 'Do you confirm this change?',
            self::FourEyesConfirmSignInFirst => 'This link was opened in another browser than the one in which the change was asked for. Sign in again with the same account at %1$s first.',
            self::FourEyesLinkInvalid => 'This link is no longer valid. Nothing was changed.',
            self::FourEyesApproveButton => 'Approve',
            self::FourEyesRejectButton => 'Reject',
            self::FourEyesWithdrawButton => 'Withdraw',
            self::FourEyesConfirmButton => 'Confirm',
            self::CriticalOperationSignInAgain => 'Please confirm briefly that it is you: sign in again at %1$s. Afterwards the change continues.',
            self::CriticalOperationDone => 'Done. The change has been made.',
            self::CriticalOperationNotAllowed => 'Your account may not make this change. Nothing was changed.',
            self::CriticalOperationNeedsLink => 'First connect your account on this website with %1$s. Until then you cannot make this change. Nothing was changed.',
            self::CriticalOperationExpired => 'The confirmation of your sign-in is no longer valid. Nothing was changed. Please start again.',
            self::CriticalOperationOtherPerson => 'You signed in at %1$s with another account than the one connected with your account on this website. Nothing was changed.',
            self::CriticalOperationCancelled => 'The sign-in was not completed. Nothing was changed.',
            self::CriticalOperationStateChanged => 'Something changed in the meantime. Nothing was changed. Please check and start again.',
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
            self::EmergencyAccessUsedSubject => 'The emergency access of %1$s was used',
            self::EmergencyAccessUsedBody => 'Someone signed in to %1$s through the emergency access as the account %2$s. This needs the code from the configuration of the website on the server. If nobody of you planned this, remove the code from the configuration at once and check the administrator accounts.',
            self::EmergencyAccessFailedSubject => 'Failed attempt at the emergency access of %1$s',
            self::EmergencyAccessFailedBody => 'Someone tried to sign in to %1$s through the emergency access and entered a wrong code or an account that was not accepted. After %2$s failed attempts the emergency access closes until the code in the configuration is changed. If nobody of you set a code, remove it from the configuration.',
            self::AccessUnderReview => 'Your access is being checked. You will receive an e-mail with the next step. Check your inbox and spam folder. If you need help, contact the operator of this website.',
            self::WaitingReasonAutoLinkOff => 'Linking accounts automatically is switched off; an administrator decides about every sign-in.',
            self::WaitingReasonAlreadyLinked => 'The website account with this address already belongs to another sign-in account. Probably another person uses this address now. A confirmation link to this address proves nothing here.',
            self::WaitingReasonBackendAccess => 'The website account with this address has access to the administration; it is never linked automatically.',
            self::WaitingReasonAddressUnverified => 'The website account with this address was unlinked, and no administrator has confirmed its stored address yet.',
            self::WaitingReasonSeveralAccounts => 'Several website accounts have this address; a link could not tell them apart.',
            self::WaitingReasonNoAddress => 'The website account has no stored address, or the confirmation e-mail could not be sent.',
            self::WaitingReasonAutoCreateOff => 'No website account has this address, and new accounts are created only after approval.',
            self::WaitingReasonNoDefaultRole => 'No website account has this address, and no default role for new accounts is set.',
            self::WaitingReasonDefaultRoleBackend => 'The default role for new accounts gives access to the administration; no account was created.',
            self::WaitingReasonPoolAlwaysBackend => 'Every account of this kind has access to the administration; it can only be linked with an existing account.',
            self::WaitingReasonNotMember => 'The account is not a member of this part of the website, and this part admits no one automatically.',
            self::WaitingReasonFormRegistration => 'The account was created by the registration form of another plugin after a sign-in here and is not connected yet. Connect it to this person or reject the entry.',
            self::WaitingWarningOtherPerson => 'Caution: probably another person uses this address now. Do not link this entry with the account that is already linked; remove that link first only if you have checked on another way that it is the same person.',
            self::WaitingLimitSubject => 'Many sign-ins are waiting on %1$s',
            self::WaitingLimitBody => 'The limit of new entries in the waiting room of %1$s per hour is reached. Further sign-ins get no entry until the next hour. Check the waiting room and the registration settings at the sign-in service.',
            self::WaitingBackendSubject => 'A sign-in for an administration account is waiting on %1$s',
            self::WaitingBackendBody => 'Someone signed in to %1$s with an address that belongs to an account with access to the administration. The sign-in waits in the waiting room. Ask the person on a known way whether it is them before you link it.',
            self::DefaultRoleBackendSubject => 'No account was created on %1$s',
            self::DefaultRoleBackendBody => 'A new account on %1$s was not created, because the default role for new accounts gives access to the administration. Choose a default role without that access in the settings.',
            self::AccountDisabledSubject => 'An account on %1$s was made unusable',
            self::AccountDisabledBody => 'A new account on %1$s could not be linked and could not be removed again. It has no rights, no link and no password sign-in. Check it in the user administration and delete it.',
            self::WaitingExpired => 'This form is no longer valid. Please open the page again.',
            self::WaitingAlreadyDecided => 'This entry was already decided or is being decided right now.',
            self::WaitingNotAllowed => 'You cannot decide this; it belongs to another part of the website.',
            self::WaitingRejected => 'The sign-in was rejected.',
            self::WaitingRefusalRevoked => 'The refusal was taken back. The person can sign in again.',
            self::WaitingStateChanged => 'Something changed meanwhile; nothing was linked. Please check the entry again.',
            self::WaitingLinked => 'The sign-in was linked with the account.',
            self::WaitingCreated => 'A new account was created and linked.',
            self::LinkRequestSubject => 'Review your account connection on %1$s',
            self::LinkRequestBody => "Someone requested a connection between your existing account on this website and a sign-in account.\n\nWebsite:\n%1\$s\n\nReview both accounts, then choose \"Connect accounts\" or \"Decline request\":\n%2\$s\n\nOpening the page does not connect the accounts.\n\nThe link is valid for 60 minutes and can be used once.\n\nIf you did not request this, you can ignore this e-mail. The accounts will remain separate.",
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
            self::LinkStateChanged => 'The accounts could not be connected because something changed meanwhile. Sign in again.',
            self::EmailConfirmQuestion => 'Your sign-in account reports a new e-mail address. Use it for your account on this website?',
            self::EmailConfirmButton => 'Use the new address',
            self::EmailRejectButton => 'This is not my address',
            self::EmailConfirmExpired => 'There is no address change to confirm, or this form is no longer valid.',
            self::EmailConfirmed => 'The new address is now stored for your account.',
            self::EmailRejected => 'The previous address stays. The administrators have been informed.',
            self::EmailConflict => 'Another account on this website already has this address. An administrator has been informed.',
            self::EmailTakenOverNewSubject => 'Your address on %1$s was updated',
            self::EmailTakenOverNewBody => 'The address of your account on %1$s was taken over from your sign-in account. From now on the website writes to this address.',
            self::EmailTakenOverOldSubject => 'This address is no longer used on %1$s',
            self::EmailTakenOverOldBody => 'This address is no longer used for an account on %1$s. If you did not change it, contact the operator of the website.',
            self::EmailPendingOldSubject => 'An address change waits for confirmation on %1$s',
            self::EmailPendingOldBody => 'For your account on %1$s an address change waits for your confirmation. If that was not you, contact the operator of the website at once.',
            self::EmailPendingAdminsSubject => 'Address change of an administration account on %1$s',
            self::EmailPendingAdminsBody => 'The sign-in service reports a new address for an account with access to the administration of %1$s. The owner must confirm it; until then the previous address stays.',
            self::EmailRejectedAdminsSubject => 'An address change was rejected on %1$s',
            self::EmailRejectedAdminsBody => 'The owner of an account with access to the administration of %1$s rejected a new address reported by the sign-in service. Check the sign-in account at the sign-in service.',
            self::EmailConflictAdminsSubject => 'An address could not be taken over on %1$s',
            self::EmailConflictAdminsBody => 'The sign-in service reports an address for an account on %1$s that another account already has. The previous address stays; the account is marked "address reconciliation open" until you have checked it.',
            self::RightsRaisedSubject => 'An account got access to the administration of %1$s',
            self::RightsRaisedBody => 'The linked website account %2$s on %1$s now has access to the administration. If that was not intended, withdraw the rights in the user administration.',
            self::UnlinkConsequence => 'After the link is removed, the person is signed out. The stored address counts as unchecked until an administrator confirms it; until then the password of the website does not work for this account, and it can only be linked again through the waiting room.',
            self::UnlinkBackendWarning => 'This account has access to the administration. A lock at the sign-in service does not take away its rights on this website; withdraw them here if needed.',
            self::UnlinkLastPathWarning => 'Please confirm: after this, fewer accounts can enter the administration. If you lose access, only the emergency access helps.',
            self::UnlinkRefusedLastPath => 'This link cannot be removed: afterwards no account could enter the administration. Link another administrator first.',
            self::UnlinkExpired => 'This form is no longer valid. Please open the page again.',
            self::UnlinkStateChanged => 'The link changed meanwhile; nothing was removed.',
            self::Unlinked => 'The link was removed.',
            self::UnlinkNoticeSubject => 'Your account on %1$s is no longer connected',
            self::UnlinkNoticeBody => 'The connection of your account on %1$s with your account at %2$s was removed by an administrator. To sign in again, contact the operator of the website.',
            self::AddressConfirmed => 'The stored address is confirmed.',
            self::LastAccessPathWarning => 'Caution: after this change no account can enter the administration any more. Only the emergency access would help.',
            self::AccountDeletedTuurioStays => 'Your account on this website was deleted. Your sign-in account at %1$s stays; you can delete it on its account page.',
            self::ForgotPasswordLinkedSubject => 'Signing in to %1$s',
            self::ForgotPasswordLinkedBody => 'Your account on %1$s is connected with your account at %2$s, so the website has no password for it. If you cannot sign in, use the recovery at %2$s.',
            self::CriticalLinkBackendSummary => 'Link the waiting sign-in of %2$s with the website account %1$s, which has access to the administration',
            self::CriticalLinkBackendMailSummary => 'Link a waiting sign-in with the website account %1$s, which has access to the administration',
            self::CriticalUnlinkBackendSummary => 'Remove the connection of the website account %1$s, which has access to the administration',
            self::CriticalConfirmEmailSummary => 'Use the new e-mail address of your account',
            self::LabelLastSignIn => 'Last sign-in',
            self::LabelAddressTakenOver => 'Address last taken over',
            self::LabelAddressUnverified => 'Address unchecked',
            self::LabelAddressConflict => 'Address reconciliation open',
            self::IncidentSubject => 'Sign-in through %2$s on %1$s is disrupted',
            self::IncidentReminderSubject => 'Reminder: the sign-in through %2$s on %1$s is still disrupted',
            self::IncidentResolvedSubject => 'Sign-in through %2$s on %1$s works again',
            self::IncidentResolvedBody => 'The disruption of the sign-in through %2$s on %1$s has ended. Nothing more needs to be done.',
            self::IncidentUnreachable => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s cannot be reached. Check the status page of %2$s at %3$s; if %2$s works there, write to the support of %2$s at %4$s.',
            self::IncidentCertificateInvalid => 'Nobody can sign in to %1$s through %2$s at the moment, because the connection to %2$s is not trustworthy: its certificate does not verify. Check the status page of %2$s at %3$s and write to the support of %2$s at %4$s.',
            self::IncidentServerTrustOutdated => 'Nobody can sign in to %1$s through %2$s at the moment, because the list of trusted certificate authorities on the server of this website is outdated. Please ask the host of this website to update it.',
            self::IncidentDiscoveryUnusable => 'Nobody can sign in to %1$s through %2$s at the moment, because the address of your tenant at %2$s does not answer as a tenant. Check the tenant domain in the settings; if it is correct, check the status page of %2$s at %3$s or write to the support of %2$s at %4$s.',
            self::IncidentKeySetUnusable => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s offers no usable signing key for your tenant. Check the status page of %2$s at %3$s; if the error remains, write to the support of %2$s at %4$s.',
            self::IncidentKeyMismatch => 'Sign-ins to %1$s through %2$s keep failing, because the signing key of %2$s does not fit. If this lasts longer than a few minutes, check the status page of %2$s at %3$s and write to the support of %2$s at %4$s.',
            self::IncidentAddressesChanged => 'Nobody can sign in to %1$s through %2$s at the moment, because the address of this website changed and no longer fits the addresses registered at %2$s. Enter the new addresses in the administration of your tenant at %2$s; the plugin shows them in its settings.',
            self::IncidentAddressesChangedLink => 'Nobody can sign in to %1$s through %2$s at the moment, because the address of this website changed and no longer fits the addresses registered at %2$s. Enter the new addresses in the administration of your tenant at %3$s; the plugin shows them in its settings.',
            self::IncidentCredentialsRejected => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s rejects the access data of this website. Check in the administration of your tenant at %2$s whether the client of this website still exists, and enter its access data again in the settings of the plugin.',
            self::IncidentCredentialsRejectedLink => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s rejects the access data of this website. Check in the administration of your tenant at %3$s whether the client of this website still exists, and enter its access data again in the settings of the plugin.',
            self::IncidentUserLimit => '%2$s refused a sign-in to %1$s. Possibly the user limit of your %2$s plan has been reached. Check your plan in the administration of your tenant at %2$s.',
            self::IncidentUserLimitLink => '%2$s refused a sign-in to %1$s. Possibly the user limit of your %2$s plan has been reached. Check your plan in the administration of your tenant at %3$s.',
            self::IncidentScopeRefused => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %2$s, check that the client of this website has the permissions openid, email and profile.',
            self::IncidentScopeRefusedLink => 'Nobody can sign in to %1$s through %2$s at the moment, because %2$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %3$s, check that the client of this website has the permissions openid, email and profile.',
            self::IncidentClockSkew => 'Sign-ins to %1$s through %2$s may fail, because the clock of the server of this website deviates from the time of %2$s. Please ask the host of this website to set the clock of the server correctly.',
            self::IncidentSecretUnreadable => 'Nobody can sign in to %1$s through %2$s at the moment, because the stored client secret of this website can no longer be read, for example after a move of the website. Please enter the client secret again in the settings of the plugin.',
            self::IncidentLogoutUnreachable => 'Logout notifications from %2$s probably cannot reach %1$s, so signing out, locking or deleting at %2$s does not end the sessions on the website at once. Ask the host of this website to make the logout notification address reachable from the internet, or shorten the session length in the settings.',
            self::IncidentEmergencyAccessOpen => 'The emergency access of %1$s is open: a code for it is set in the configuration of the server, so signing in is possible without %2$s. Remove the code as soon as you no longer need it.',
            self::DiagnosisCheckFailed => 'This check could not be run. Please try again later.',
            self::DiagnosisNotConnected => 'This website is not connected with %1$s yet. Please finish the setup first.',
            self::DiagnosisDiscoveryOk => '%1$s can be reached, and the address belongs to your tenant.',
            self::DiagnosisDiscoveryFailed => '%1$s cannot be reached or is entered wrongly. Check the tenant domain in the settings; if it is correct, check the status page of %1$s.',
            self::DiagnosisKeysOk => '%1$s offers a suitable signing key.',
            self::DiagnosisKeysFailed => 'The signing key of %1$s cannot be loaded. Please try again later; if the error remains, contact the support of %1$s.',
            self::DiagnosisKeysNotChecked => 'The signing key was not checked, because %1$s could not be reached first.',
            self::DiagnosisCertificateOk => 'The connection to %1$s is trustworthy; its certificate is valid for %2$s more days.',
            self::DiagnosisCertificateExpiring => 'The certificate of %1$s expires in %2$s days. %1$s renews it automatically; if it is not renewed within a few days, contact the support of %1$s.',
            self::DiagnosisCertificateInvalid => 'The connection to %1$s is not trustworthy: its certificate does not verify. Check the status page of %1$s and contact its support.',
            self::DiagnosisServerTrustOutdated => 'The connection to %1$s is not trustworthy, because the list of trusted certificate authorities on the server of this website is outdated. Please ask the host of this website to update it.',
            self::DiagnosisCertificateNotChecked => 'The certificate of %1$s could not be checked from this server.',
            self::DiagnosisLogoutOk => 'Logout notifications from %1$s can reach this website. If a firewall protects the website, allow the sender address %2$s of %1$s (as of %3$s; check it again if %1$s moves).',
            self::DiagnosisLogoutUnreachable => 'Logout notifications from %1$s probably cannot reach this website, so signing out, locking or deleting at %1$s does not end the sessions on this website at once. Allow the sender address %2$s of %1$s in your firewall (as of %3$s; check it again if %1$s moves), or shorten the session length in the settings.',
            self::DiagnosisEmergencyClosed => 'The emergency access is closed.',
            self::DiagnosisEmergencyOpen => 'The emergency access is open: a code for it is set in the configuration of the server. Remove it as soon as you no longer need it.',
            self::DiagnosisRefusalsNormal => 'Sign-ins are not failing more often than usual.',
            self::DiagnosisRefusalsAccumulated => 'Sign-ins have been failing often in the last 15 minutes. The details name the reason; the log of the plugin and the audit log of your tenant at %1$s say more.',
            self::DiagnosisNothingPending => 'Nobody is waiting for approval, and every connection belongs to an account on this website.',
            self::DiagnosisPeopleWaiting => '%1$s people are waiting for approval.',
            self::DiagnosisOnePersonWaiting => 'One person is waiting for approval.',
            self::DiagnosisOrphanedLinks => '%2$s connections with %1$s belong to no account on this website any more.',
            self::DiagnosisUpToDate => 'The plugin is up to date (version %1$s).',
            self::DiagnosisUpdateAvailable => 'Version %1$s of the plugin is available. Please update.',
            self::DiagnosisSecurityUpdate => 'A security update of the plugin is available (version %1$s). Please update now.',
            self::DiagnosisAddressesFit => 'The addresses registered at %1$s fit the address of this website.',
            self::DiagnosisAddressesChanged => 'Signing in through %1$s no longer works, because the address of this website has changed. Enter the new addresses at %1$s; the settings show them.',
            self::DiagnosisAddressesUnknown => 'It is not recorded which addresses are registered at %1$s, so they cannot be compared. The test sign-in shows whether they fit.',
            self::DiagnosisCredentialsAccepted => '%1$s accepts the access data of this website.',
            self::DiagnosisCredentialsRejected => '%1$s rejects the access data of this website; signing in through %1$s does not work. Please enter the access data of the client again in the settings.',
            self::DiagnosisCredentialsNotChecked => 'Whether %1$s accepts the access data could not be checked yet; the plugin checks it again within a day.',
            self::DiagnosisSecretUnreadable => 'The stored secret can no longer be read, for example after a move of the website. Please enter the client secret again in the settings.',
            self::DiagnosisTestMailSent => 'The test e-mail was sent to your e-mail address.',
            self::DiagnosisTestMailFailed => 'The test e-mail could not be sent.',
            self::TestMailSubject => 'Test e-mail from %1$s',
            self::TestMailBody => 'This is the test e-mail of the diagnosis of %1$s. If you can read it, this website can send you e-mails.',
            self::DiagnosisReturnReachable => 'This website reaches its own return address.',
            self::DiagnosisReturnBlocked => 'The return from %1$s to this website is blocked, for example by a firewall; signing in through %1$s fails.',
            self::DiagnosisReturnNotTestable => 'The website could not call its return address itself; check the sign-in with the test sign-in.',
            self::DiagnosisClockOk => 'The clock of the server agrees with the time of %1$s.',
            self::DiagnosisClockSkew => 'The clock of the server deviates from the time of %1$s by %2$s seconds, so sign-ins may fail. Please ask the host of this website to set the clock correctly.',
            self::DiagnosisClockNotChecked => 'The clock of the server could not be compared with the time of %1$s.',
            self::TestSignInStepRedirect => 'Forwarding to %1$s',
            self::TestSignInStepReturn => 'Return from %1$s',
            self::TestSignInStepRedeem => 'Redeeming the sign-in code',
            self::TestSignInStepToken => 'Checking the confirmation of the sign-in (ID token)',
            self::TestSignInPassed => 'The test sign-in worked: every step was successful.',
            self::TestSignInFailed => 'The test sign-in failed at the step marked; the details name the reason.',
            self::AuditReportVersions => 'Versions of the plugin and its environment',
            self::AuditReportSettings => 'Settings and their changes',
            self::AuditReportLinkedAccounts => 'Linked accounts',
            self::AuditReportHardening => 'State of "Protect your access"',
            self::AuditReportDiagnosis => 'Result of the diagnosis',
            self::AuditReportEmergencyAccess => 'Emergency access',
            self::AuditReportLog => 'Excerpt of the log',
            self::AuditReportReferences => 'Documents of this version',
            self::AuditReportLimits => 'Limits',
            self::AuditReportOpenDecisions => 'Principal decisions still open',
            self::AuditLimitProtectionLevel => '%1$s claims for itself only the protection level "normal" of the German Federal Office for Information Security (BSI).',
            self::AuditLimitNoCertification => '%1$s itself holds no certification after ISO/IEC 27001.',
            self::HandoverAdministrators => 'Administrators connected with %1$s',
            self::HandoverEmergencyAccess => 'Emergency access',
            self::HandoverEmergencyAccessText => 'If no administrator can sign in through %1$s any more, the emergency access lets an administrator in with a code set in the configuration of the server. The handbook of the plugin describes how; it needs access to the server of this website.',
            self::HandoverTenantOwner => 'Who owns the tenant at %1$s',
            self::HandoverTenantOwnerText => 'The owner and the administrators of the tenant at %1$s can change the e-mail addresses of its accounts, lock accounts and appoint administrators. Whoever holds the tenant therefore decides who can sign in to this website. After the handover, make sure that you own the tenant or hold an administrator account in it.',
            self::DiagnosisIncidentsNone => 'No disruption of the sign-in is open.',
            self::DiagnosisIncidentsOpen => 'A disruption of the sign-in is open; the administrators were informed by e-mail. The other checks name its cause.',
            self::DiagnosisScopeRefused => 'Sign-ins fail because %1$s refuses the permissions for the client of this website, also without the permission profile. In the administration of your tenant at %1$s, check that this client has the permissions openid, email and profile.',
            self::DiagnosisIncidentsNotSent => 'A disruption of the sign-in is open, and this website could not send the e-mail about it. Check that the website can send e-mails, for example with the test e-mail.',
            self::DiagnosisProfileMissing => 'Sign-ins work, but %1$s refuses the permission profile for the client of this website, so new accounts get the default name. In %1$s, switch on the permission profile for the client of this website.',
            self::DiagnosisProfileOk => 'New accounts get their name from %1$s; no refusal of the permission profile is open.',
            self::ProfileMissingSubject => 'Names from %2$s do not reach %1$s',
            self::ProfileMissingReminderSubject => 'Reminder: names from %2$s still do not reach %1$s',
            self::ProfileMissingBody => 'Signing in to %1$s through %2$s works, but %2$s refuses the permission profile for the client of this website. New accounts therefore get the default name instead of the name from %2$s. In %2$s, switch on the permission profile for the client of this website. Until a sign-in with profile succeeds, this e-mail comes again at most once a day.',
            self::ProfileMissingBodyLink => 'Signing in to %1$s through %2$s works, but %2$s refuses the permission profile for the client of this website. New accounts therefore get the default name instead of the name from %2$s. In %2$s, switch on the permission profile for the client of this website, in the administration of your tenant at %3$s. Until a sign-in with profile succeeds, this e-mail comes again at most once a day.',
            self::FourEyesSecondAdmin => 'A second administrator is connected now, so this link no longer counts. Nothing was changed. Please ask for the change again; a second administrator approves it.',
            self::FourEyesSecondAdminBody => 'Your confirmation link for a change on %1$s no longer counts, because a second administrator is connected now. Nothing was changed. Ask for the change again; a second administrator approves it. The change was: %2$s.',
            self::GuidedRunOpen => 'A guided setup is already open, for example in another window. Continue it there, or start again and confirm that the open setup is replaced.',
            self::GuidedReplaceRunConfirm => 'Replace the open guided setup and start again',
            self::PersonalDataKeptLock => 'The account was locked when the plugin was switched off and is still locked. The record stays until an administrator has checked the address and lifted the lock; it shows which accounts still need this check.',
            self::LinkLimitSubject => 'Many confirmation e-mails for one account on %1$s',
            self::LinkLimitBody => 'An account on %1$s reached the limit of confirmation e-mails for today. No further link goes to it until tomorrow. If somebody keeps asking to connect this account, check the waiting room and the sign-ins at the sign-in service.',
            self::TenantChangePasskeyWarning => 'Before you activate your own domain at the sign-in service: with the activation, the sign-in service deletes every passkey of every person of your tenant. Where the tenant uses "passkey only", people then get in only through the recovery. Tell your users before you activate it.',
            self::TenantChangeExplanation => 'Enter the new address of your tenant. You then sign in through it; afterwards every connection moves to the new address at once, and every person signs in through it from then on.',
            self::TenantChangeWarningConfirm => 'I have read the warning about passkeys.',
            self::TenantChangeStartButton => 'Check the new address and sign in',
            self::TenantChangeWarningRequired => 'Please confirm the warning about passkeys first.',
            self::TenantChangeInvalid => 'This is not a valid new address of your tenant. Nothing was changed.',
            self::TenantChangeNotActive => 'The new address does not answer as an address of your tenant yet. Activate it at the sign-in service first and try again. Nothing was changed.',
            self::TenantChangeOtherTenant => 'The sign-in through the new address does not belong to the same tenant or not to your account. Nothing was changed.',
            self::TenantChangeExpired => 'This change is no longer valid. Please start again.',
            self::TenantChangeSummary => 'Change the address of the tenant to %1$s and move every connection',
            self::TenantChangedAdminsSubject => 'The address of the tenant changed on %1$s',
            self::TenantChangedAdminsBody => 'The connections of %1$s moved to the new address of the tenant, %2$s. Everybody signs in through it from now on; sign-ins through the previous address are refused.',
            self::TenantChangedNoticeSubject => 'Your sign-in to %1$s now uses a new address',
            self::TenantChangedNoticeBody => 'Your account on %1$s stays connected; from now on you sign in through the new address %2$s. If you did not expect this change, contact the operator of the website.',
            self::SettingsTenantChangeOffer => 'To move the sign-in to another address of your tenant, for example your own domain, change the address of the tenant below. Activate your own domain at the sign-in service only after reading the warning above.',
            self::GuidedBusy => 'Another step of the guided setup is running, for example in another window. Please wait a few seconds and try again.',
            self::PersonalDataKeptAddressBlock => 'The address of the account has not been checked since its link was removed. The record stays until an administrator has checked the address; until then the website\'s own password sign-in and "forgot password" refuse the account. It keeps only the account and the time.',
            self::SettingRenewOn => 'Switching this on asks you to sign in at %1$s again.',
            self::SettingRenewOff => 'Switching this off asks you to sign in at %1$s again.',
            self::SettingRenewLonger => 'A longer time asks you to sign in at %1$s again.',
            self::SettingRenewNewAddress => 'Adding an address asks you to sign in at %1$s again.',
            self::SettingRenewHigher => 'A higher limit asks you to sign in at %1$s again.',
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
            self::ProfileMissingSubject, self::ProfileMissingReminderSubject, self::ProfileMissingBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::ProfileMissingBodyLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::DiagnosisProfileMissing, self::DiagnosisProfileOk => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SignInOtherAccountHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::LabelSignedInAs => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SignInDirectHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SignInOtherAccountContinue => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SignInContact => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SignInOtherAccountExplain => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::ButtonTenant, self::SignOutQuestion, self::SignOutConsequence, self::SignOutConfirmationNote, self::SignOutYes, self::SignOutConfirmed, self::SignOutStayedSignedIn, self::OwnLinkStartButton, self::OwnLinkConfirmQuestion, self::OwnLinkWarning, self::OwnLinkCompleted, self::OwnLinkTuurioAccountTaken, self::OwnLinkNotAssigned, self::OwnLinkConfirmationExpired, self::OwnLinkNotAvailable, self::OwnLinkAlreadyLinked, self::SignInNotPossible, self::SignOutNo, self::SignOutNotConfirmed, self::SignOutExpired, self::SignInFormExpired, self::RiskCodeRemovedPastThePlugin, self::RiskOtherSignInPaths, self::RiskTenantAdministrator, self::RiskTenantAdministratorRemedy, self::ProfileBoxConnected, self::ProfileBoxEmailNote, self::ProfileBoxAccountPage, self::ProfileBoxDeletion => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::RiskMailSubject, self::RiskMailBody, self::ExtensionMailSubject, self::ExtensionVersionMailSubject, self::ExtensionVersionReminderSubject, self::SignInBlockMailSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::ExtensionVersionMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::ExtensionVersionReminderBody, self::ExtensionMailBody, self::SignInBlockMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ExtensionList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::MailFooterDefault => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::SignOutReturnNotConfirmed => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::OwnLinkNoticeSubject, self::OwnLinkNoticeBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::SecondAdminChosenSubject, self::SecondAdminDoneSubject, self::SecondAdminEndedSubject, self::SecondAdminReturnedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::SecondAdminChosenBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SecondAdminDoneBody, self::SecondAdminEndedBody, self::SecondAdminReturnedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::SetupTitle, self::SetupConsentHeading, self::SetupConsentCheckbox, self::SettingsTitle, self::NoticeSetupUnfinished, self::DiagnosisTitle => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName],
            self::SetupProgress => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::SwitchedOffSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::SwitchedOffBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList],
            self::SwitchedOffBodyLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountList, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::SetupLaterNote => [\TuurioId\Core\Shared\Api\MessagePlaceholder::SetupLocation],
            self::SetupConsentMeaning => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::SetupNextRegister, self::SetupWayManual, self::SettingAutoLinkEffect, self::SettingAutoCreateEffect, self::SettingPasswordLoginEffect, self::SwitchOffWhatApplies, self::RemovedStillAtTuurio, self::SetupWayGuided, self::GuidedAddressesHeading, self::GuidedApproveAddresses, self::GuidedWaitingApproval, self::GuidedOpenApproval, self::GuidedWaitingConfirmation, self::GuidedOpenConfirmation, self::SignInNotSetUp, self::DiagnosisScopeRefused, self::GuidedManualCheck, self::CheckTitleDiscovery, self::CheckTitleKeySet, self::CheckTitleCertificate, self::CheckTitleLogoutAddress, self::CheckTitleRegisteredAddresses, self::CheckTitleCredentials, self::LinkConfirmEffect, self::GuidedStillWaiting, self::GuidedTooManyAddresses, self::GuidedSharedHost, self::GuidedTryAgain, self::GuidedNoContract, self::GuidedNoPermission, self::GuidedApprovalHint, self::GuidedConnected, self::GuidedConnectedReplaced, self::SetupHintPlanLimits, self::SetupHintAvailability, self::SetupManualOpenClients, self::AddressesExplanation, self::LogoutAddressNotPublic, self::FieldTenantDomainHelp, self::FieldClientId, self::FieldClientSecretHelp, self::FieldInvalid, self::CheckReachable, self::CheckSigningKey, self::CheckMainDomain, self::CheckIssuerMismatch, self::CheckNoKey, self::CheckNoTenant, self::HardeningSignIn, self::HardeningRecovery, self::HardeningEmergencyAccess, self::HardeningLimits, self::DiagnosisSetupIncomplete, self::DiagnosisNoAdminConnected, self::DiagnosisHardeningOpen, self::DiagnosisAdminConnected, self::SettingRenewOn, self::SettingRenewOff, self::SettingRenewLonger, self::SettingRenewNewAddress, self::SettingRenewHigher, self::CriticalOperationPending, self::CheckRegistrationHint => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::AddressesAtService, self::SettingsTenantDomainNote, self::SettingsClientIdNote, self::OpenTenantAdmin, self::OwnAccountIntro, self::AccountAtService, self::LabelEmailAtService, self::OwnLinkOtherAccount, self::SignInLostAccess, self::SignOutFallbackButton => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsConnectedTenant => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::EmergencyAccessTitle => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProductName],
            self::EmergencyAccessSignedIn => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::EmergencyAccessUsedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::EmergencyAccessUsedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::EmergencyAccessFailedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::EmergencyAccessFailedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::CriticalOperationSignInAgain => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalOperationNeedsLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::CriticalOperationOtherPerson => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FourEyesOnlyOneAdmin => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FourEyesRequestSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::FourEyesRequestBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesResultSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::FourEyesDoneBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesNotDoneBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesRejectedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesLapsedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesNotAllowed => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::FourEyesConfirmSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::FourEyesConfirmBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::FourEyesConfirmSignInFirst => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsOwnAccountNotLinked => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::SettingsWeakenSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames],
            self::SettingsWeakenedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::SettingsWeakenedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::SettingNames],
            self::EmergencyRelinkButton => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ServiceName],
            self::EmergencyRelinkedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::EmergencyRelinkedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::WaitingLimitSubject, self::WaitingLimitBody, self::WaitingBackendSubject, self::WaitingBackendBody, self::DefaultRoleBackendSubject, self::DefaultRoleBackendBody, self::AccountDisabledSubject, self::AccountDisabledBody, self::LinkRequestSubject, self::EmailTakenOverNewSubject, self::EmailTakenOverNewBody, self::EmailTakenOverOldSubject, self::EmailTakenOverOldBody, self::EmailPendingOldSubject, self::EmailPendingOldBody, self::EmailPendingAdminsSubject, self::EmailPendingAdminsBody, self::EmailRejectedAdminsSubject, self::EmailRejectedAdminsBody, self::EmailConflictAdminsSubject, self::EmailConflictAdminsBody, self::RightsRaisedSubject, self::UnlinkNoticeSubject, self::ForgotPasswordLinkedSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::LinkRequestBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ConfirmationAddress],
            self::RightsRaisedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::CriticalLinkBackendSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName, \TuurioId\Core\Shared\Api\MessagePlaceholder::EmailAddress],
            self::CriticalLinkBackendMailSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::CriticalUnlinkBackendSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::AccountName],
            self::UnlinkNoticeBody, self::ForgotPasswordLinkedBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::AccountDeletedTuurioStays => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::IncidentSubject, self::IncidentReminderSubject, self::IncidentResolvedSubject, self::IncidentResolvedBody, self::IncidentServerTrustOutdated, self::IncidentAddressesChanged, self::IncidentCredentialsRejected, self::IncidentScopeRefused, self::IncidentUserLimit, self::IncidentClockSkew => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::IncidentUnreachable, self::IncidentCertificateInvalid, self::IncidentDiscoveryUnusable, self::IncidentKeySetUnusable, self::IncidentKeyMismatch => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::IncidentAddressesChangedLink, self::IncidentCredentialsRejectedLink, self::IncidentScopeRefusedLink, self::IncidentUserLimitLink => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Link],
            self::IncidentSecretUnreadable, self::IncidentLogoutUnreachable, self::IncidentEmergencyAccessOpen => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::DiagnosisNotConnected, self::DiagnosisDiscoveryOk, self::DiagnosisDiscoveryFailed, self::DiagnosisKeysOk, self::DiagnosisKeysFailed, self::DiagnosisKeysNotChecked, self::DiagnosisCertificateInvalid, self::DiagnosisServerTrustOutdated, self::DiagnosisCertificateNotChecked, self::DiagnosisRefusalsAccumulated, self::DiagnosisAddressesFit, self::DiagnosisAddressesChanged, self::DiagnosisAddressesUnknown, self::DiagnosisCredentialsAccepted, self::DiagnosisCredentialsRejected, self::DiagnosisCredentialsNotChecked, self::DiagnosisReturnBlocked, self::DiagnosisClockOk, self::DiagnosisClockNotChecked, self::TestSignInStepRedirect, self::TestSignInStepReturn => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::DiagnosisCertificateOk, self::DiagnosisCertificateExpiring, self::DiagnosisOrphanedLinks, self::DiagnosisClockSkew => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::DiagnosisLogoutOk, self::DiagnosisLogoutUnreachable => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName, \TuurioId\Core\Shared\Api\MessagePlaceholder::NetworkAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::Date],
            self::DiagnosisPeopleWaiting => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Number],
            self::DiagnosisUpToDate, self::DiagnosisUpdateAvailable, self::DiagnosisSecurityUpdate => [\TuurioId\Core\Shared\Api\MessagePlaceholder::Version],
            self::TestMailSubject, self::TestMailBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::AuditLimitProtectionLevel, self::AuditLimitNoCertification, self::HandoverAdministrators, self::HandoverEmergencyAccessText, self::HandoverTenantOwner, self::HandoverTenantOwnerText => [\TuurioId\Core\Shared\Api\MessagePlaceholder::ProviderName],
            self::FourEyesSecondAdminBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::ChangeSummary],
            self::LinkLimitSubject, self::LinkLimitBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::TenantChangeSummary => [\TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            self::TenantChangedAdminsSubject, self::TenantChangedNoticeSubject => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress],
            self::TenantChangedAdminsBody, self::TenantChangedNoticeBody => [\TuurioId\Core\Shared\Api\MessagePlaceholder::WebsiteAddress, \TuurioId\Core\Shared\Api\MessagePlaceholder::TenantDomain],
            default => [],
        };
    }
}

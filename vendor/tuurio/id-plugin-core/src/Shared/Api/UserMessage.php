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
 * - ANF-KERN-744 and ANF-KERN-610 (every text states its kind and its readers)
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

use TuurioId\Core\Shared\Internal\AccountTexts;
use TuurioId\Core\Shared\Internal\AdministratorTexts;
use TuurioId\Core\Shared\Internal\ApprovalTexts;
use TuurioId\Core\Shared\Internal\CheckTexts;
use TuurioId\Core\Shared\Internal\ClientTexts;
use TuurioId\Core\Shared\Internal\DiagnosisTexts;
use TuurioId\Core\Shared\Internal\EnglishTexts;
use TuurioId\Core\Shared\Internal\IncidentTexts;
use TuurioId\Core\Shared\Internal\MessageCatalog;
use TuurioId\Core\Shared\Internal\RiskTexts;
use TuurioId\Core\Shared\Internal\SettingsTexts;
use TuurioId\Core\Shared\Internal\SetupPageTexts;
use TuurioId\Core\Shared\Internal\SetupTexts;
use TuurioId\Core\Shared\Internal\SignInTexts;
use TuurioId\Core\Shared\Internal\WaitingRoomTexts;
/**
 * Lists every text of the core with its key, English source text, kind and readers.
 *
 * The core passes only these keys to the system binding, which translates and shows them in the
 * host's markup (ANF-KERN-613, 614). Because all texts are listed here, a check can confirm that no
 * text of the core bypasses the translation. The English wording of each text is kept in
 * `texts/en.json` outside the program ({@see EnglishTexts}); kind, readers and placeholders are held
 * by its part of the list ({@see MessageCatalog}). A key received from outside, for example in an address, is
 * accepted only if it is one of these cases ({@see self::tryFrom()}), so no free text reaches a page.
 */
enum UserMessage : string
{
    /**
     * The parts of the message list that hold the kind, readers and placeholders of the texts, in the
     * order of the cases.
     *
     * @var list<class-string<MessageCatalog>>
     */
    private const CATALOGS = [SignInTexts::class, AdministratorTexts::class, RiskTexts::class, SetupTexts::class, ClientTexts::class, SettingsTexts::class, SetupPageTexts::class, CheckTexts::class, ApprovalTexts::class, WaitingRoomTexts::class, AccountTexts::class, IncidentTexts::class, DiagnosisTexts::class];
    /**
     * The person cancelled at Tuurio, or Tuurio reported an error.
     */
    case SignInCancelled = 'sign_in_cancelled';
    /**
     * A logout reached the sign-in while its session began: Tuurio ended the person's sign-in a moment
     * ago, and for up to thirty seconds after a refused check at Tuurio every new sign-in is refused, so
     * the text asks the person to wait and sign in again.
     */
    case SignInJustSignedOut = 'sign_in_just_signed_out';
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
     * The entry point of the sign-in opens no new accounts: the other extension behind it has its own
     * registration switched off, so no account is created for a person without one (ANF-WP-502 (i),
     * ANF-KERN-501).
     */
    case NoNewAccountsHere = 'no_new_accounts_here';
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
     * Addition to the product's name in a text of the administration: the tenant's display name as
     * the name of its sign-in page; a page or an e-mail shows it at most once (ANF-KERN-610).
     */
    case ServiceSignInPage = 'service_sign_in_page';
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
     * Sentence of the checklist, visible without unfolding: a further administrator has full rights,
     * also over the first (ANF-KERN-426 (d), criterion (10)).
     */
    case FurtherAdminFullRights = 'further_admin_full_rights';
    /**
     * First of the numbered steps to a further linked administrator, shown while point (d) is open:
     * the rights come with the means of the system (ANF-KERN-426 (d), criteria (4), (12)).
     */
    case FurtherAdminStepRights = 'further_admin_step_rights';
    /**
     * Second of the numbered steps: the sign-in with the same e-mail address as in the account on the
     * website (ANF-KERN-426 (d), criteria (7), (12); ANF-KERN-114).
     */
    case FurtherAdminStepSignIn = 'further_admin_step_sign_in';
    /**
     * Third of the numbered steps: a linked administrator approves the sign-in in the waiting room
     * (ANF-KERN-426 (d), criterion (12); ANF-KERN-114).
     */
    case FurtherAdminStepApprove = 'further_admin_step_approve';
    /**
     * Sentence below the numbered steps: the plugin gives no rights and creates no account
     * (ANF-KERN-426 (d), criterion (4); ANF-KERN-105).
     */
    case FurtherAdminNoRights = 'further_admin_no_rights';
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
     * Entry GR-22: with the two-person approval on, one administrator can take the other's rights.
     */
    case RiskApproverRightsTaken = 'risk_approver_rights_taken';
    /**
     * Entry GR-22: what the administrator can do.
     */
    case RiskApproverRightsTakenRemedy = 'risk_approver_rights_taken_remedy';
    /**
     * Entry GR-22: its short heading (ANF-KERN-634).
     */
    case RiskApproverRightsTakenTitle = 'risk_approver_rights_taken_title';
    /**
     * Entry GR-23: after a change to a new client the previous client stays valid at Tuurio.
     */
    case RiskPreviousClient = 'risk_previous_client';
    /**
     * Entry GR-23: what the administrator can do.
     */
    case RiskPreviousClientRemedy = 'risk_previous_client_remedy';
    /**
     * Entry GR-23: its short heading (ANF-KERN-634).
     */
    case RiskPreviousClientTitle = 'risk_previous_client_title';
    /**
     * Entry GR-24: the probe sign-in proves only the account of the acting administrator.
     */
    case RiskProbeSignIn = 'risk_probe_sign_in';
    /**
     * Entry GR-24: what the administrator can do.
     */
    case RiskProbeSignInRemedy = 'risk_probe_sign_in_remedy';
    /**
     * Entry GR-24: its short heading (ANF-KERN-634).
     */
    case RiskProbeSignInTitle = 'risk_probe_sign_in_title';
    /**
     * Subject of the e-mail when the plugin notices a case of an entry (ANF-KERN-634 (3)).
     */
    case RiskMailSubject = 'risk_mail_subject';
    /**
     * Text of the e-mail when the plugin notices a case of an entry (ANF-KERN-634 (3)); the names of the
     * other extensions the case is about stand as a list, one per line, and the list is left out where
     * the case names none.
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
     * Subject of the e-mail when a page of the plugin could not use the page template of the theme
     * ({@see \TuurioId\Core\Diagnostics\Api\PageLayoutNotices}).
     */
    case PageLayoutMailSubject = 'page_layout_mail_subject';
    /**
     * Text of that e-mail: what it means, the support address and the address of the diagnosis ({@see \TuurioId\Core\Diagnostics\Api\PageLayoutNotices}).
     */
    case PageLayoutMailBody = 'page_layout_mail_body';
    /**
     * Subject of the e-mail when another extension keeps the sign-in sessions in place of the host system
     * ({@see \TuurioId\Core\Diagnostics\Api\SessionStoreNotices}).
     */
    case SessionStoreMailSubject = 'session_store_mail_subject';
    /**
     * Text of that e-mail: the extension, that the plugin deactivated itself, what it means, the options
     * and the support address ({@see \TuurioId\Core\Diagnostics\Api\SessionStoreNotices}).
     */
    case SessionStoreMailBody = 'session_store_mail_body';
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
     * Confirmation, shown once on the start page, that the setup is complete (ANF-KERN-637 (c),
     * criterion (6)).
     */
    case SetupCompleted = 'setup_completed';
    /**
     * Message when the setup cannot be completed because a prerequisite is missing at the moment of
     * the click; the page names it with its link (ANF-KERN-637 (c), criterion (11)).
     */
    case SetupPrerequisitesMissing = 'setup_prerequisites_missing';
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
     * On a connected website: the guided way creates a new client of the same tenant (ANF-KERN-749).
     */
    case ClientRenewalOffer = 'client_renewal_offer';
    /**
     * The change to a new client is not offered: the identifier of the tenant is not kept yet (ANF-KERN-749 (a), ANF-KERN-747).
     */
    case ClientRenewalNoTenantId = 'client_renewal_no_tenant_id';
    /**
     * The change to a new client is not offered: the acting administrator's own account is not linked with an account of this tenant (ANF-KERN-749 (a)).
     */
    case ClientRenewalNotLinked = 'client_renewal_not_linked';
    /**
     * The website cannot store a client secret protected, so no new client is created or taken over (ANF-KERN-749 (a), ANF-KERN-431).
     */
    case ClientRenewalNoProtection = 'client_renewal_no_protection';
    /**
     * After the approval Tuurio reported another tenant domain; nothing was created (ANF-KERN-749 (b)). The page lists both domains.
     */
    case ClientRenewalOtherDomain = 'client_renewal_other_domain';
    /**
     * After the approval Tuurio reported another identifier of the tenant; nothing was created (ANF-KERN-749 (b)). The page lists both identifiers.
     */
    case ClientRenewalOtherTenant = 'client_renewal_other_tenant';
    /**
     * The answer to the creation names another identifier of the tenant; nothing was taken over (ANF-KERN-749 (b)). The page lists the client ID and both identifiers.
     */
    case ClientRenewalCreatedOtherTenant = 'client_renewal_created_other_tenant';
    /**
     * Tuurio did not accept the access data of the new client; nothing was taken over (ANF-KERN-749 (d)). The page lists the client ID.
     */
    case ClientRenewalRejected = 'client_renewal_rejected';
    /**
     * The new client is created and held back; the administrator signs in once through it (ANF-KERN-749 (d), (e)).
     */
    case ClientRenewalProbe = 'client_renewal_probe';
    /**
     * The probe sign-in failed or named another account or tenant; nothing was taken over (ANF-KERN-749 (e)). The page lists the client ID and both values where they differ.
     */
    case ClientRenewalProbeFailed = 'client_renewal_probe_failed';
    /**
     * The probe sign-in did not return before the run ended; nothing was taken over (ANF-KERN-749 (e)). The page lists the client ID.
     */
    case ClientRenewalProbeMissing = 'client_renewal_probe_missing';
    /**
     * The access data the change rests on changed meanwhile; nothing was taken over (ANF-KERN-749 (c)). The page lists the client ID.
     */
    case ClientRenewalChanged = 'client_renewal_changed';
    /**
     * The new client could not be taken over for another reason; the website stays at its client (ANF-KERN-749 (c)). The page lists the client ID.
     */
    case ClientRenewalNotTaken = 'client_renewal_not_taken';
    /**
     * Whether a new client was created is unclear; nothing was taken over (ANF-KERN-749 (g)).
     */
    case ClientRenewalUnclear = 'client_renewal_unclear';
    /**
     * The website is connected with the new client; the task about the previous client is open (ANF-KERN-749 (f), GR-23).
     */
    case ClientRenewalDone = 'client_renewal_done';
    /**
     * The change to a new client was cancelled after Tuurio created the new client; it names that client
     * to delete at Tuurio (ANF-KERN-749 (f)).
     */
    case ClientRenewalCancelled = 'client_renewal_cancelled';
    /**
     * Label of the value stored at the website, under a message of a change to a new client (ANF-KERN-749 (b), (e)).
     */
    case ClientRenewalStoredValue = 'client_renewal_stored_value';
    /**
     * Label of the value Tuurio reported, under a message of a change to a new client (ANF-KERN-749 (b), (e)).
     */
    case ClientRenewalReportedValue = 'client_renewal_reported_value';
    /**
     * Label of the client ID of the new client (ANF-KERN-749 (e), (f)).
     */
    case ClientRenewalNewClientId = 'client_renewal_new_client_id';
    /**
     * Label of the client ID of the previous client (ANF-KERN-749 (f)).
     */
    case ClientRenewalPreviousClientId = 'client_renewal_previous_client_id';
    /**
     * Heading of the way to a new client of the same tenant on the page of the connection (ANF-KERN-749, ANF-WP-516 (a)).
     */
    case ClientRenewalTitle = 'client_renewal_title';
    /**
     * Button that starts the change to a new client (ANF-KERN-749 (a)).
     */
    case ClientRenewalStart = 'client_renewal_start';
    /**
     * Button that begins the probe sign-in through the new client (ANF-KERN-749 (d), (e)).
     */
    case ClientRenewalProbeButton = 'client_renewal_probe_button';
    /**
     * Heading of the open probe step, first on the tab: the change is done only after the sign-in
     * through the new client (ANF-KERN-749 (d)).
     */
    case ClientRenewalProbeTitle = 'client_renewal_probe_title';
    /**
     * Button of the open probe step that ends the run and keeps the current client, whose access data
     * stay stored until a takeover (ANF-KERN-749 (d)).
     */
    case ClientRenewalKeepCurrent = 'client_renewal_keep_current';
    /**
     * Second sentence of the open probe step: keeping the current client, or letting the step run out,
     * leaves the website on its current client, which stays active (ANF-KERN-749 (d)).
     */
    case ClientRenewalProbeOtherwise = 'client_renewal_probe_otherwise';
    /**
     * Heading of the note after the update that took the values of the sign-in page and the registration
     * form over into the settings of the area (ANF-KERN-607 "Update").
     */
    case UpdateNoteEntriesTitle = 'update_note_entries_title';
    /**
     * The note: the area now puts new accounts into the waiting room, because the sign-in page or the
     * registration form did (ANF-KERN-607 "Update").
     */
    case UpdateNoteEntriesWaiting = 'update_note_entries_waiting';
    /**
     * The note: the area did not change, but people from the sign-in page or the registration form, who
     * were admitted at once, now wait as the area says (ANF-KERN-607 "Update").
     */
    case UpdateNoteEntriesStricter = 'update_note_entries_stricter';
    /**
     * The note: a role of its own of the sign-in page or the registration form was removed; the role of the
     * area applies (ANF-KERN-607 "Update").
     */
    case UpdateNoteEntriesRole = 'update_note_entries_role';
    /**
     * Button that confirms the note after the update (ANF-KERN-607, ANF-KERN-638 (b)).
     */
    case UpdateNoteEntriesDone = 'update_note_entries_done';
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
     * Sentence of the e-mail when the sign-in through Tuurio ends: how many accounts were connected, before the list of at most three of them (ANF-KERN-628 (5)).
     */
    case SwitchedOffAccounts = 'switched_off_accounts';
    /**
     * Sentence of the e-mail when the sign-in through Tuurio ends and no account was connected (ANF-KERN-628 (5)).
     */
    case SwitchedOffNoAccounts = 'switched_off_no_accounts';
    /**
     * Last line of the list of accounts in the e-mail when the sign-in through Tuurio ends: the accounts not named (ANF-KERN-628 (5); the list has at most three lines).
     */
    case SwitchedOffMoreAccounts = 'switched_off_more_accounts';
    /**
     * Step in the e-mail when the sign-in through Tuurio ends, only while accounts locked at switching off are on record (ANF-KERN-628 (5), ANF-KERN-630).
     */
    case SwitchedOffLocked = 'switched_off_locked';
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
     * Effect of the setting (ANF-KERN-607), with the cases in which a new person still waits in the
     * waiting room: no default role, a default role with backend access, an entry point that admits
     * nobody automatically (ANF-KERN-116, ANF-KERN-141, ANF-KERN-144).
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
     * Sign-in dialog of the administration: the account signs in through the sign-in service, which
     * opens in a window of its own, because the service shows its page in no other website
     * (ANF-KERN-401, ANF-WP-204).
     */
    case SignInNewWindow = 'sign_in_new_window';
    /**
     * Sign-in dialog of the administration: the button that opens the sign-in service in a window of its
     * own (ANF-KERN-401).
     */
    case SignInNewWindowButton = 'sign_in_new_window_button';
    /**
     * The window of its own after the sign-in from the administration's dialog: the work goes on in the
     * first window (ANF-WP-204).
     */
    case SignInWindowDone = 'sign_in_window_done';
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
     * The name of the setting of the address of the imprint (ANF-KERN-607, ANF-KERN-742).
     */
    case SettingMailImprint = 'setting_mail_imprint';
    /**
     * What the address of the imprint does (ANF-KERN-742 (e)).
     */
    case SettingMailImprintEffect = 'setting_mail_imprint_effect';
    /**
     * The error below the field of the imprint when its address is not a page of this website over
     * HTTPS (ANF-KERN-616 (3), ANF-KERN-742 (e)); it names the address of the website, with which every
     * accepted entry starts.
     */
    case ImprintNotOwnSite = 'imprint_not_own_site';
    /**
     * The name of the confirmation that an area needs no sender details (ANF-KERN-742 (b)).
     */
    case SettingMailSenderNone = 'setting_mail_sender_none';
    /**
     * What that confirmation does (ANF-KERN-742 (b)).
     */
    case SettingMailSenderNoneEffect = 'setting_mail_sender_none_effect';
    /**
     * The title of the step of the setup on the sender details (ANF-KERN-742 (a)).
     */
    case SenderStepTitle = 'sender_step_title';
    /**
     * What the sender details are for, at the start of the step (ANF-KERN-742 (d)).
     */
    case SenderStepIntro = 'sender_step_intro';
    /**
     * That the details can be mandatory and that the plugin does not check them (ANF-KERN-742 (d)).
     */
    case SenderStepHint = 'sender_step_hint';
    /**
     * The example below the field of the sender details (ANF-KERN-607, ANF-KERN-742 (a)).
     */
    case SenderStepExample = 'sender_step_example';
    /**
     * The heading of the preview of the footer, in the step and at the field (ANF-KERN-742 (a), (d)).
     */
    case SenderPreview = 'sender_preview';
    /**
     * The button that stores the entries of the step and goes on (ANF-KERN-742 (a)).
     */
    case SenderSave = 'sender_save';
    /**
     * The button that leaves the sender details for later and goes on (ANF-KERN-742 (a)).
     */
    case SenderLater = 'sender_later';
    /**
     * The title of the open item of the start page (ANF-KERN-742 (b)).
     */
    case SenderOpenTitle = 'sender_open_title';
    /**
     * The text of the open item of the start page (ANF-KERN-742 (b)).
     */
    case SenderOpenText = 'sender_open_text';
    /**
     * The button of the open item and the link of the notice after the update, to the field (ANF-KERN-742 (b), (c)).
     */
    case SenderOpenButton = 'sender_open_button';
    /**
     * The notice after the update from a version without sender details (ANF-KERN-742 (c)).
     */
    case SenderNotice = 'sender_notice';
    /**
     * The general label of the button of the main action, for a text without a named link
     * (ANF-KERN-616).
     */
    case MailButton = 'mail_button';
    /**
     * The sentence before the links of an e-mail to copy, at its end (ANF-KERN-616).
     */
    case MailCopyLink = 'mail_copy_link';
    /**
     * The name of the link to the imprint in the footer of the e-mails (ANF-KERN-616, ANF-KERN-742).
     */
    case MailImprint = 'mail_imprint';
    /**
     * The default footer of the e-mails: the name and the address of the website (ANF-KERN-616).
     */
    case MailFooterDefault = 'mail_footer_default';
    /**
     * The head before the paragraph that says what to do if the reader did not start the case (ANF-KERN-616).
     */
    case WasThisNotYou = 'was_this_not_you';
    /**
     * The head before the paragraph that says what the reader can do, in e-mails and at the entries of the limits (ANF-KERN-616, ANF-KERN-634).
     */
    case WhatYouCanDo = 'what_you_can_do';
    /**
     * The head before the paragraph that says what a case means, in e-mails and at the entries of the limits (ANF-KERN-616, ANF-KERN-634).
     */
    case WhatThisMeans = 'what_this_means';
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
     * The wording is kept in `texts/en.json`, outside the program; {@see EnglishTexts} holds it as
     * written from that file (ANF-KERN-613, ANF-KERN-706).
     *
     * @return string One sentence, or a button label; `%1$s`, `%2$s` mark the places that
     *                {@see self::placeholders()} describes.
     */
    public function english(): string
    {
        return EnglishTexts::TEXTS[$this->value] ?? throw new \LogicException('The text file holds no text for ' . $this->value);
    }
    /**
     * Returns where the text stands: its kind.
     *
     * The text check holds a text to the limits of its kind (ANF-KERN-744, ANF-KERN-743 rule 4). A text
     * that stands in places of different kinds has the strictest of them, so that it fits every place.
     *
     * @return TextKind The kind of the text.
     */
    public function kind(): \TuurioId\Core\Shared\Api\TextKind
    {
        return $this->catalog()::kind($this) ?? throw new \LogicException('The message list holds no kind for ' . $this->value);
    }
    /**
     * Returns who reads the text.
     *
     * The text check and the name of the sign-in service depend on it (ANF-KERN-744, ANF-KERN-610). A
     * text that both groups read, such as a part of every e-mail, is one for visitors.
     *
     * @return TextAudience The readers of the text.
     */
    public function audience(): \TuurioId\Core\Shared\Api\TextAudience
    {
        return $this->catalog()::audience($this) ?? throw new \LogicException('The message list holds no readers for ' . $this->value);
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
     * Returns the form of a text that names no sign-in service.
     *
     * Visitors of a tenant whose branding is not known read texts that name no service
     * (ANF-KERN-610). A replacement word in place of the name does not fit every sentence and every
     * language, so such a text has a second wording of its own: the same statement and the same
     * placeholders apart from {@see MessagePlaceholder::ServiceName}. {@see ServiceNames::form()}
     * chooses between the two. The label of the sign-in button is the first such pair: without a
     * name the button reads `Sign in`.
     *
     * @return self|null The form without the name, or null if the text has none; then the text is
     *                   shown as it is.
     */
    public function withoutServiceName(): ?self
    {
        return match ($this) {
            self::ButtonTenant => self::ButtonNeutral,
            default => null,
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
        return $this->catalog()::placeholders($this);
    }
    /**
     * Returns the part of the message list that holds this text.
     *
     * @return class-string<MessageCatalog> The part.
     *
     * @throws \LogicException If no part holds the text; every case has its part.
     */
    private function catalog(): string
    {
        foreach (self::CATALOGS as $catalog) {
            if ($catalog::kind($this) !== null) {
                return $catalog;
            }
        }
        throw new \LogicException('The message list holds no kind for ' . $this->value);
    }
}

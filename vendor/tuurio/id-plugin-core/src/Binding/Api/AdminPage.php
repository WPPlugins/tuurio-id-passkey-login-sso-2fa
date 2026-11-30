<?php

/**
 * The pages of the plugin in the administration that an e-mail to administrators leads to.
 *
 * Use cases UC-03, UC-08, UC-10, UC-20, UC-21, UC-22, UC-25 and UC-30. Requirements ANF-KERN-616 (the
 * main action of an e-mail as its one button, every other place as a link), ANF-WP-211 (the e-mail
 * names where the list stands and, where a decision is needed, links the page of the plugin),
 * ANF-KERN-505 and ANF-KERN-634 (3) (the next step of a case); Marcus: the recipient can jump straight
 * to the page concerned.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names a page; the system binding gives its address ({@see PluginPages::adminPage()}).
 *
 * The names say what the page is for, not how a host calls it: a binding without a page of its own for
 * one of them gives the page that holds it.
 */
enum AdminPage : string
{
    /**
     * The settings for signing in on the website: default role, entry points, admission.
     */
    case SettingsSignIn = 'settings_sign_in';
    /**
     * The settings of the security rules, two-person approval among them.
     */
    case SettingsSecurity = 'settings_security';
    /**
     * The settings of the connection with the sign-in service: tenant domain, client, secret.
     */
    case SettingsConnection = 'settings_connection';
    /**
     * The own access of the signed-in administrator and the checklist "Protect your access".
     */
    case YourAccess = 'your_access';
    /**
     * The waiting room.
     */
    case WaitingRoom = 'waiting_room';
    /**
     * The linked accounts.
     */
    case LinkedAccounts = 'linked_accounts';
    /**
     * The linked accounts that administer the installation.
     */
    case LinkedAdministrators = 'linked_administrators';
    /**
     * The open requests of the two-person approval.
     */
    case Approvals = 'approvals';
    /**
     * The diagnosis.
     */
    case Diagnosis = 'diagnosis';
    /**
     * The other extensions of the system that can affect the sign-in.
     */
    case OtherExtensions = 'other_extensions';
    /**
     * The page before switching the plugin off, with the accounts it locks.
     */
    case SwitchOff = 'switch_off';
    /**
     * The limits and residual risks.
     */
    case Limits = 'limits';
}

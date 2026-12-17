<?php

/**
 * Module description of Protection, critical operations and emergency access.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Protection: critical operations and emergency access.
 *
 * Purpose: Requires a fresh Tuurio sign-in and, where switched on, a second administrator before critical operations, protects the core's pages in the browser and opens the emergency access from the server.
 *
 * Requirements: ANF-KERN-405 to ANF-KERN-409, ANF-KERN-421 to ANF-KERN-433. The website's sign-in paths and the switch of the own password sign-in (ANF-KERN-401 to ANF-KERN-404) belong to the Session module, which already depends on the account links, so that Protection need not.
 *
 * Interfaces: {@see BrowserBinding} (binding of flows to the browser), {@see CoreResponses} and {@see PageHeaders} (redirects with the page headers), {@see ClientIp} (visitor address behind trusted proxies, or from the binding's {@see TuurioIdCoreBindingApiClientAddressSource} alone), {@see RateLimiter} (limits per subject and period), {@see FormTokens} (protection values of the core's forms, redeemed once; value {@see FormToken}), {@see CriticalOperation} (the fixed list of critical operations), {@see Reauthentication} (rules of the renewed sign-in before them, result {@see ReauthenticationResult}), {@see HardeningChecklist} (the checklist to secure the access: {@see HardeningItem}, {@see HardeningLink}, {@see HardeningPoint}), {@see FurtherAdministrators} (the accounts that administer the installation and are linked, read fresh, with the state of point (d): {@see FurtherAdministratorsState}, {@see FurtherAdministrator}), {@see EmergencyAccess} (the emergency access from the server: rules of the code {@see EmergencyAccessCode}, state {@see EmergencyAccessState}, page {@see EmergencyAccessPage}, record of its session {@see EmergencySession}), {@see BackendEntryNotice} (the hint at the entrance to the backend), {@see SignInWay} (the complete list of ways to sign in), {@see CriticalOperations} (the one entrance for every critical operation of the core, the host or an extension: register {@see CriticalOperationRegistry}, handler {@see CriticalOperationHandler}, request {@see OperationRequest}, persons {@see OperationActors}, renewed sign-in {@see RenewedSignIn}, the one place that runs an operation {@see OperationRunner}), {@see EmergencyRelink} (the new link of the own account after the emergency access), {@see ProtectionPersonalData} (open requests and kept operations for requests about a person), {@see SettingsChanges} (every change of the settings; the weaker ones, defined in {@see SettingsChangeRules}, as a critical operation) and {@see FourEyesApproval} (approval by another linked administrator; it switches itself off while no other account can approve: request {@see FourEyesRequest}, page {@see FourEyesPage} with {@see FourEyesItem} and the hints {@see FourEyesLapsed}).
 *
 * Dependencies: Shared, Binding and the `Api` namespace of other modules; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). Between the modules the floor order of the architecture check applies (README, "Floors"): the web parts of this module (form tokens, responses, page headers, browser binding, client address, rate limit) form a floor below the settings, the record of an emergency session sits on the floor of the stored sessions, and the rest of the module uses nothing of the account flows, the diagnostics, signing in and out or the setup.
 *
 * Errors: none; malformed input is treated as absent (a missing binding, no visitor address).
 *
 * Side effects: kept operations and approvals during a renewed sign-in in the short-lived store; open four-eyes requests, the hints about lapsed ones and the note that the approval switched itself off in the durable store, with mails to the administrators ({@see CriticalOperations}, {@see FourEyesApproval}); counters ({@see RateLimiter}) and the entries of protection values ({@see FormTokens}) in the short-lived store; ticked points of the checklist in the settings ({@see HardeningChecklist}); the confirmation "I administer alone", the notes about administrators who did not sign in for long and the list of the administrators last seen in the durable store, with one mail per long absence ({@see FurtherAdministrators}); one entry per emergency access code and the moment of the last reopening of the checklist in the durable store, sessions of the emergency access, entries in the log store and mails to the administrators ({@see EmergencyAccess}); log entries.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Protection\Api\ProtectionModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class ProtectionModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of Protection.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Protection', 'Requires a fresh Tuurio sign-in and, where switched on, a second administrator before critical operations, protects the core\'s pages in the browser and opens the emergency access from the server.', 'ANF-KERN-404 to ANF-KERN-409, ANF-KERN-421 to ANF-KERN-433');
    }
}

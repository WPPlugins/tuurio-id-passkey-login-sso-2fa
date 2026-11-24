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
 * Interfaces: {@see BrowserBinding} (binding of flows to the browser), {@see CoreResponses} and {@see PageHeaders} (redirects with the page headers), {@see ClientIp} (visitor address behind trusted proxies, or from the binding's {@see TuurioIdCoreBindingApiClientAddressSource} alone), {@see RateLimiter} (limits per subject and period), {@see FormTokens} (protection values of the core's forms, redeemed once; value {@see FormToken}), {@see CriticalOperation} (the fixed list of critical operations), {@see Reauthentication} (rules of the renewed sign-in before them, result {@see ReauthenticationResult}), {@see HardeningChecklist} (the checklist to secure the access: {@see HardeningItem}, {@see HardeningLink}, {@see HardeningPoint}), {@see SecondAdministrator} (the guided setup of a second administrator, who is chosen, links the own account and accepts the office: {@see SecondAdministratorState}), {@see EmergencyAccess} (the emergency access from the server: rules of the code {@see EmergencyAccessCode}, state {@see EmergencyAccessState}, page {@see EmergencyAccessPage}, record of its session {@see EmergencySession}), {@see BackendEntryNotice} (the hint at the entrance to the backend), {@see SignInWay} (the complete list of ways to sign in), {@see CriticalOperations} (the one entrance for every critical operation of the core, the host or an extension: register {@see CriticalOperationRegistry}, handler {@see CriticalOperationHandler}, request {@see OperationRequest}, persons {@see OperationActors}, renewed sign-in {@see RenewedSignIn}, the one place that runs an operation {@see OperationRunner}), {@see EmergencyRelink} (the new link of the own account after the emergency access), {@see ProtectionPersonalData} (open requests and kept operations for requests about a person), {@see SettingsChanges} (every change of the settings; the weaker ones, defined in {@see SettingsChangeRules}, as a critical operation) and {@see FourEyesApproval} (approval by a second administrator and confirmation by link while only one is linked: request {@see FourEyesRequest}, pages {@see FourEyesPage}, {@see FourEyesItem}, {@see FourEyesConfirmationPage}).
 *
 * Dependencies: Shared, Binding and the `Api` namespace of other modules; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules).
 *
 * Errors: none; malformed input is treated as absent (a missing binding, no visitor address).
 *
 * Side effects: kept operations, approvals during a renewed sign-in and opened confirmation links in the short-lived store; open four-eyes requests and confirmation links in the durable store, with mails to the administrators ({@see CriticalOperations}, {@see FourEyesApproval}); counters ({@see RateLimiter}) and the entries of protection values ({@see FormTokens}) in the short-lived store; ticked points of the checklist in the settings ({@see HardeningChecklist}); the chosen second administrator and the acceptance in the durable store ({@see SecondAdministrator}); one entry per emergency access code and the moment of the last reopening of the checklist in the durable store, sessions of the emergency access, entries in the log store and mails to the administrators ({@see EmergencyAccess}); log entries.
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

<?php

/**
 * Module description of Binding, interfaces the system binding implements.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Binding: interfaces the system binding implements.
 *
 * Purpose: Declares what the system binding provides to the core, so that the core needs no term, class or call of a host system.
 *
 * Requirements: ANF-KERN-703 and the services the baseline lists for the system binding.
 *
 * Interfaces: {@see AccountDirectory} and {@see AccountStatus}, {@see AccountProvisioning} with {@see NewAccount} and {@see AccountCreation}, {@see TransactionScope} (optional: one database transaction for a new account and its link), {@see AccountProfile} and {@see AccountProfileData}, {@see AccountNames} (optional: the name from Tuurio for an account that still has the default name), {@see AccountLocks}, {@see AccountPools} with {@see AccountPoolInfo} and {@see RoleInfo}, {@see EntryPoints} with {@see EntryPointInfo} (optional: the places where a sign-in begins, with the presets of their settings), {@see SiteAreas} with {@see SiteArea}, {@see AreaMembership}, {@see SystemInfo}, {@see TlsCertificates} with {@see CertificateReport} and {@see CertificateStatus}, {@see PluginPages}, {@see ServerConfiguration}, {@see DurableStore} and {@see DurableEntry}, {@see AuditLog} with {@see AuditEntry} and {@see AuditQuery}, {@see PluginDataRemoval}, {@see SessionsLeftCheck} (optional: the final check of the host's own sessions when the sign-in through Tuurio ends), {@see SignInBlock} (optional: the report that the sign-in through Tuurio must not be used now); and the entry points the binding calls: {@see HostEvents} for the host's reports to the modules' {@see AccountEventListener} and {@see LifecycleListener}, {@see PeriodicTasks} for the modules' {@see PeriodicTask}, {@see PersonalDataRequests} for the modules' {@see PersonalDataSource} with {@see PersonQuery}, {@see PersonalDataItem} and {@see PersonalDataReport}; {@see LinkStore} and {@see LinkRecord}, {@see HostSessions} and {@see HostSession}, {@see ShortLivedStore}, {@see SettingsSource}, {@see ClientSecretSource} and {@see ClientSecretProtection}, {@see SiteContext} and {@see ClientAddressSource}, {@see SignInLandings} (optional: where a sign-in without a target leads, by kind of account), {@see HttpServices}, {@see Mailer}; each states what the binding must guarantee.
 *
 * Dependencies: Shared and the PSR interfaces; no other module, and no class or function of a host system.
 *
 * Errors: as stated by each interface.
 *
 * Side effects: the entry points log failures and note the last start of each periodic task in the durable store; the binding's implementations change the host's data as each interface states.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Binding\Api\BindingModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class BindingModule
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
     * @return ModuleDescriptor Name, purpose and requirements of Binding.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Binding', 'Declares what the system binding provides to the core, so that the core needs no term, class or call of a host system.', 'ANF-KERN-703 and the services the baseline lists for the system binding');
    }
}

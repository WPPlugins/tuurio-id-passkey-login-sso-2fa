<?php

/**
 * Module description of Diagnostics, diagnosis, disruptions, log and reports.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Diagnostics: diagnosis, disruptions, log and reports.
 *
 * Purpose: Shows whether the sign-in through Tuurio works, handles disruptions with clear messages and notifications, keeps the log and produces the reports for experts and handovers.
 *
 * Requirements: ANF-KERN-501 to ANF-KERN-510, ANF-KERN-621 to ANF-KERN-634.
 *
 * Interfaces: {@see AdminConnectionCheck} (check D5: a usable linked administrator account and the open points to secure the access), with {@see DiagnosisResult} and {@see DiagnosisStatus}; {@see IncidentNotices} (e-mails about a disruption, {@see Incident}, {@see IncidentState}); {@see SignInWatch} (reads the sign-in's log) with {@see RefusalCounts}; {@see RegistrationRecord} with {@see RegisteredAddresses} (implemented by the setup); {@see Diagnosis} with {@see DiagnosisCheck} and {@see DiagnosisReport}, and the checks of the system binding {@see HostDiagnosisCheck} with {@see HostCheckOutcome}, and the checks {@see ConnectionChecks} (D1, D2), {@see CertificateCheck} (D3), {@see LogoutAddressCheck} (D4) with {@see LogoutDelivery}, {@see StateChecks} (D6 to D9) with {@see EmergencyAccessCheck} and {@see AccountFigures}, {@see TestSignIn} (D10) with {@see TestSignInResult}, {@see RegisteredAddressesCheck} (D11), {@see CredentialsCheck} (D12), {@see TestMail} (D13), {@see ReturnAddressCheck} (D14) with {@see ReturnProbe}, and {@see ClockCheck}, and {@see IncidentsCheck} (open disruptions and whether their e-mail went out), and {@see CheckTitles} (the title of each check for the diagnosis page instead of its identifier); the periodic tasks {@see ConnectionWatch}, {@see CredentialWatch} and {@see ExpiredEntriesCleanup} (removes the expired entries of the lasting store); the reports {@see SupportReport}, {@see AuditReport} and {@see HandoverOverview}; the log {@see AuditTrail} (the PSR-3 log every module writes to) with {@see LogIpAddress}, {@see AuditReader}, the periodic task {@see AuditRetention} and the source {@see AuditPersonalData} for requests about a person; the limits and residual risks {@see ResidualRisks} with {@see ResidualRisk}; {@see ExtensionNotices} (the e-mail when another extension that can affect the sign-in becomes active, and with {@see ExtensionDecision} the decision of an administrator about it); {@see SignInBlockNotices} (the e-mail when the binding begins to block the sign-in, once per occasion); {@see PageLayoutNotices} (the e-mail when a page could not use the page template of the theme, once per cause); {@see SessionStoreNotices} (the e-mail when another extension keeps the sign-in sessions in place of the host system, once per cause); {@see ExtensionVersions} (the installed version of every other extension the binding detects, the e-mail about a version that needs a decision with the day to decide by, and the weekly reminder after it).
 *
 * Dependencies: Shared, Binding and the `Api` namespace of other modules; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). Logging only through PSR-3 (ANF-KERN-706). Between the modules the floor order of the architecture check applies (README, "Floors"): the module sits above the account flows and below signing in and out; the classes that modules below it use (the address in the log, the addresses registered with Tuurio, the check of the emergency access, the open approvals and the figures of the accounts) are listed on the floor of their users.
 *
 * Errors: a check reports what it finds as its state; the notices throw `\RuntimeException` if the durable store fails, the watch never throws.
 *
 * Side effects: the checks only read (ANF-KERN-621 (2)); the notices store the open disruptions and send e-mails; the watch counts refusals in the short-lived store; the log writes every entry to the binding's log storage without forbidden keys, and its retention removes e-mail addresses after 30 days and entries after 90 days.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Diagnostics\Api\DiagnosticsModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class DiagnosticsModule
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
     * @return ModuleDescriptor Name, purpose and requirements of Diagnostics.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Diagnostics', 'Shows whether the sign-in through Tuurio works, handles disruptions with clear messages and notifications, keeps the log and produces the reports for experts and handovers.', 'ANF-KERN-501 to ANF-KERN-510, ANF-KERN-621 to ANF-KERN-634');
    }
}

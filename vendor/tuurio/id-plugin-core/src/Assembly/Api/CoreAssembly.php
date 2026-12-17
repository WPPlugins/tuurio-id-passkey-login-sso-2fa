<?php

/**
 * Builds every service of the core from the parts of a system binding.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (modules with fixed boundaries; the core reaches its host
 * only through the declared interfaces) and ANF-KERN-706 (logging through PSR-3, HTTP through PSR-18).
 * One place builds the services for every system, so that a changed dependency of a service changes the
 * core only and no system binding repeats the wiring.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Assembly\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AccountServices;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\AccountLink\Api\ForgottenPassword;
use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\AccountLink\Api\ProfileBox;
use TuurioId\Core\Admin\Api\SettingsChangeTexts;
use TuurioId\Core\Admin\Api\SettingsPageModel;
use TuurioId\Core\Admin\Api\StartPageModel;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Binding\Api\PeriodicTasks;
use TuurioId\Core\Binding\Api\PersonalDataRequests;
use TuurioId\Core\Diagnostics\Api\AdminConnectionCheck;
use TuurioId\Core\Diagnostics\Api\AuditPersonalData;
use TuurioId\Core\Diagnostics\Api\AuditReader;
use TuurioId\Core\Diagnostics\Api\AuditReport;
use TuurioId\Core\Diagnostics\Api\AuditRetention;
use TuurioId\Core\Diagnostics\Api\AuditTrail;
use TuurioId\Core\Diagnostics\Api\CertificateCheck;
use TuurioId\Core\Diagnostics\Api\ClockCheck;
use TuurioId\Core\Diagnostics\Api\ConnectionChecks;
use TuurioId\Core\Diagnostics\Api\ConnectionWatch;
use TuurioId\Core\Diagnostics\Api\CredentialsCheck;
use TuurioId\Core\Diagnostics\Api\CredentialWatch;
use TuurioId\Core\Diagnostics\Api\Diagnosis;
use TuurioId\Core\Diagnostics\Api\ExpiredEntriesCleanup;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Diagnostics\Api\ExtensionVersions;
use TuurioId\Core\Diagnostics\Api\HandoverOverview;
use TuurioId\Core\Diagnostics\Api\IncidentNotices;
use TuurioId\Core\Diagnostics\Api\IncidentsCheck;
use TuurioId\Core\Diagnostics\Api\LoggedMailer;
use TuurioId\Core\Diagnostics\Api\LogoutAddressCheck;
use TuurioId\Core\Diagnostics\Api\LogoutAudienceCheck;
use TuurioId\Core\Diagnostics\Api\OpenItems;
use TuurioId\Core\Diagnostics\Api\ProfileCheck;
use TuurioId\Core\Diagnostics\Api\ProfileNotices;
use TuurioId\Core\Diagnostics\Api\RefusalCounts;
use TuurioId\Core\Diagnostics\Api\RegisteredAddressesCheck;
use TuurioId\Core\Diagnostics\Api\ResidualRisks;
use TuurioId\Core\Diagnostics\Api\ReturnAddressCheck;
use TuurioId\Core\Diagnostics\Api\PageLayoutNotices;
use TuurioId\Core\Diagnostics\Api\SessionStoreNotices;
use TuurioId\Core\Diagnostics\Api\SignInBlockNotices;
use TuurioId\Core\Diagnostics\Api\SignInWatch;
use TuurioId\Core\Diagnostics\Api\StartPage;
use TuurioId\Core\Diagnostics\Api\StateChecks;
use TuurioId\Core\Diagnostics\Api\SupportReport;
use TuurioId\Core\Diagnostics\Api\TestMail;
use TuurioId\Core\Diagnostics\Api\TestSignIn;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\CredentialProbe;
use TuurioId\Core\Oidc\Api\EndSessionRequests;
use TuurioId\Core\Oidc\Api\LogoutTokens;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\AdministratorsUpdate;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\EmergencyAccess;
use TuurioId\Core\Protection\Api\EmergencyRelink;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FurtherAdministrators;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Protection\Api\OperationRunner;
use TuurioId\Core\Protection\Api\ProtectionPersonalData;
use TuurioId\Core\Protection\Api\RateLimiter;
use TuurioId\Core\Protection\Api\RenewedSignIn;
use TuurioId\Core\Protection\Api\SettingsChanges;
use TuurioId\Core\Session\Api\BackChannelLogout;
use TuurioId\Core\Session\Api\ExpiredSessions;
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Session\Api\WebsiteSessions;
use TuurioId\Core\Settings\Api\ClientRenewal;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\Lifecycle;
use TuurioId\Core\Settings\Api\LockedAccountsPersonalData;
use TuurioId\Core\Settings\Api\LockKeeper;
use TuurioId\Core\Settings\Api\PluginRemoval;
use TuurioId\Core\Settings\Api\RegistrationQuery;
use TuurioId\Core\Settings\Api\SenderNoticeUpdate;
use TuurioId\Core\Settings\Api\SenderStep;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupCompletedUpdate;
use TuurioId\Core\Settings\Api\SetupCompletion;
use TuurioId\Core\Settings\Api\SetupReview;
use TuurioId\Core\Settings\Api\SwitchOff;
use TuurioId\Core\Settings\Api\SystemEntryUpdate;
use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\SystemRandom;
/**
 * Builds every service of the core once, in one fixed order, and offers those a binding calls.
 *
 * The binding hands over its parts ({@see HostParts}) and reads the services from the fields below; it
 * builds no service of the core itself. Each shared part is built once and handed to every service that
 * needs it: the log, the e-mails through the log, the register of critical operations, the check of the
 * access data, the settings' write path. The system decides its own rules only through its parts.
 *
 * Building allocates, checks the arguments and registers the handlers of the core's critical operations
 * in the register; it reads no store and sends no request, so building costs no query. The register is
 * complete when the constructor returns: the core's operations, and "remove all data of the plugin"
 * with the handler the binding chose ({@see HostParts::$removalHandler}). Each call builds a new set;
 * how long a set lives (for example one per request) is the binding's decision.
 *
 * Example:
 *
 * ```php
 * $core = new CoreAssembly(new HostParts(clock: $clock, shortLived: $store, ...));
 * $response = $core->signIn->start($request, null);
 * ```
 */
final class CoreAssembly
{
    /**
     * The core's log: every entry lands in the binding's log table (ANF-KERN-631).
     *
     * @var LoggerInterface
     */
    public readonly LoggerInterface $log;
    /**
     * Reads the settings with their defaults.
     *
     * @var CoreSettings
     */
    public readonly CoreSettings $settings;
    /**
     * The one write path of the settings (ANF-KERN-615).
     *
     * @var SettingsWriter
     */
    public readonly SettingsWriter $writer;
    /**
     * Discovery and key set of the tenant.
     *
     * @var ProviderDirectory
     */
    public readonly ProviderDirectory $provider;
    /**
     * Protection values of the core's forms.
     *
     * @var FormTokens
     */
    public readonly FormTokens $formTokens;
    /**
     * The core's answers as PSR-7 responses.
     *
     * @var CoreResponses
     */
    public readonly CoreResponses $responses;
    /**
     * Links between website accounts and Tuurio accounts.
     *
     * @var AccountLinks
     */
    public readonly AccountLinks $links;
    /**
     * The account module (UC-09 to UC-11, UC-20 to UC-22, UC-06).
     *
     * @var AccountServices
     */
    public readonly AccountServices $accounts;
    /**
     * The register of critical operations; complete once the assembly is built (ANF-KERN-422).
     *
     * @var CriticalOperationRegistry
     */
    public readonly CriticalOperationRegistry $registry;
    /**
     * Every critical operation runs through it (ANF-KERN-421, ANF-KERN-422).
     *
     * @var CriticalOperations
     */
    public readonly CriticalOperations $critical;
    /**
     * The four-eyes approval (ANF-KERN-423 to ANF-KERN-425).
     *
     * @var FourEyesApproval
     */
    public readonly FourEyesApproval $fourEyes;
    /**
     * The further connected administrators, read fresh at every call (ANF-KERN-426 (d)).
     *
     * @var FurtherAdministrators
     */
    public readonly FurtherAdministrators $further;
    /**
     * "Protect your access" (ANF-KERN-426).
     *
     * @var HardeningChecklist
     */
    public readonly HardeningChecklist $hardening;
    /**
     * The check of linked administrators (D5).
     *
     * @var AdminConnectionCheck
     */
    public readonly AdminConnectionCheck $adminCheck;
    /**
     * What the website registered at Tuurio (D11).
     *
     * @var RegistrationQuery
     */
    public readonly RegistrationQuery $registration;
    /**
     * E-mails about disruptions (ANF-KERN-505).
     *
     * @var IncidentNotices
     */
    public readonly IncidentNotices $incidents;
    /**
     * The state that Tuurio refuses `profile`, with its e-mails (ANF-KERN-143, ANF-KERN-301).
     *
     * @var ProfileNotices
     */
    public readonly ProfileNotices $profile;
    /**
     * The test sign-in (D10).
     *
     * @var TestSignIn
     */
    public readonly TestSignIn $testSignIn;
    /**
     * The test e-mail (D13).
     *
     * @var TestMail
     */
    public readonly TestMail $testMail;
    /**
     * The check of the website session on every request (ANF-KERN-201, ANF-KERN-206).
     *
     * @var WebsiteSessions
     */
    public readonly WebsiteSessions $websiteSessions;
    /**
     * Linking the own account again after the emergency access (ANF-KERN-408).
     *
     * @var EmergencyRelink
     */
    public readonly EmergencyRelink $emergencyRelink;
    /**
     * Linking the own administrator account (UC-08).
     *
     * @var OwnAdminLink
     */
    public readonly OwnAdminLink $ownAdminLink;
    /**
     * The sign-in through Tuurio (UC-12).
     *
     * @var SignIn
     */
    public readonly SignIn $signIn;
    /**
     * The two-step sign-in page and the guard of the own password ways (ANF-KERN-401, ANF-KERN-402).
     *
     * @var SignInPaths
     */
    public readonly SignInPaths $paths;
    /**
     * "Forgot password" of the host (ANF-KERN-402 (2)).
     *
     * @var ForgottenPassword
     */
    public readonly ForgottenPassword $forgottenPassword;
    /**
     * Logout notices from Tuurio (UC-14).
     *
     * @var BackChannelLogout
     */
    public readonly BackChannelLogout $backChannelLogout;
    /**
     * Signing out with the question about Tuurio (UC-13, ANF-KERN-205).
     *
     * @var SignOut
     */
    public readonly SignOut $signOut;
    /**
     * The setup by hand (UC-01).
     *
     * @var Setup
     */
    public readonly Setup $setup;
    /**
     * The step of the setup on the sender details of the e-mails (UC-01 step 8a, ANF-KERN-742).
     *
     * @var SenderStep
     */
    public readonly SenderStep $senderStep;
    /**
     * The check step of the setup: the other extensions that take hold of the sign-in (UC-01 step 1a, ANF-KERN-636).
     *
     * @var SetupReview
     */
    public readonly SetupReview $setupReview;
    /**
     * The guided setup through Tuurio's provisioning interface (UC-01 step 3).
     *
     * @var GuidedSetup
     */
    public readonly GuidedSetup $guidedSetup;
    /**
     * The emergency access (ANF-KERN-405 to ANF-KERN-407).
     *
     * @var EmergencyAccess
     */
    public readonly EmergencyAccess $emergencyAccess;
    /**
     * The takeover of the values an earlier version stored for the system's own entry points (ANF-KERN-607, ANF-KERN-144 (7)).
     *
     * @var SystemEntryUpdate
     */
    public readonly SystemEntryUpdate $systemEntries;
    /**
     * Decides and writes changes of the settings (ANF-KERN-608).
     *
     * @var SettingsChanges
     */
    public readonly SettingsChanges $settingsChanges;
    /**
     * The settings page (UC-02).
     *
     * @var SettingsEditor
     */
    public readonly SettingsEditor $settingsEditor;
    /**
     * The forms of the settings page as the page shows them (UC-02).
     *
     * @var SettingsPageModel
     */
    public readonly SettingsPageModel $settingsPage;
    /**
     * Discards what version 1.0.0 stored for the second administrator and for confirmation links (ANF-KERN-627, ANF-KERN-425).
     *
     * @var AdministratorsUpdate
     */
    public readonly AdministratorsUpdate $administratorsUpdate;
    /**
     * Keeps an account locked at switching off locked until an administrator unlocks it (ANF-KERN-630, ANF-KERN-735).
     *
     * @var LockKeeper
     */
    public readonly LockKeeper $lockKeeper;
    /**
     * Activation, update, switching off and removal (UC-04, UC-05; ANF-KERN-627 to ANF-KERN-630).
     *
     * @var Lifecycle
     */
    public readonly Lifecycle $lifecycle;
    /**
     * The plugin's own page for switching off and removing.
     *
     * @var SwitchOff
     */
    public readonly SwitchOff $switchOff;
    /**
     * The core's handler of "remove all data of the plugin" (ANF-KERN-422).
     *
     * @var PluginRemoval
     */
    public readonly PluginRemoval $pluginRemoval;
    /**
     * Reports of the host about accounts and the plugin's life cycle.
     *
     * @var HostEvents
     */
    public readonly HostEvents $hostEvents;
    /**
     * The check of the access data (D12), shared by the diagnosis, its watch and the last step of the setup.
     *
     * @var CredentialsCheck
     */
    public readonly CredentialsCheck $credentials;
    /**
     * The action that completes the setup at its last step (UC-01 step 9, ANF-KERN-637 (c)).
     *
     * @var SetupCompletion
     */
    public readonly SetupCompletion $setupCompletion;
    /**
     * The diagnosis (UC-03, ANF-KERN-621), with the system's checks after the core's own.
     *
     * @var Diagnosis
     */
    public readonly Diagnosis $diagnosis;
    /**
     * Every periodic task of the core (ANF-KERN-623).
     *
     * @var PeriodicTasks
     */
    public readonly PeriodicTasks $periodicTasks;
    /**
     * Limits and residual risks (ANF-KERN-634).
     *
     * @var ResidualRisks
     */
    public readonly ResidualRisks $residualRisks;
    /**
     * The report for the support (ANF-KERN-624).
     *
     * @var SupportReport
     */
    public readonly SupportReport $supportReport;
    /**
     * The report for an expert (ANF-KERN-625).
     *
     * @var AuditReport
     */
    public readonly AuditReport $auditReport;
    /**
     * The overview for handing the website over (ANF-KERN-626).
     *
     * @var HandoverOverview
     */
    public readonly HandoverOverview $handover;
    /**
     * Reading the log (ANF-KERN-631).
     *
     * @var AuditReader
     */
    public readonly AuditReader $auditReader;
    /**
     * Everything further that waits for an administrator (ANF-KERN-638 (b)).
     *
     * @var OpenItems
     */
    public readonly OpenItems $openItems;
    /**
     * What the start page shows (ANF-KERN-638).
     *
     * @var StartPageModel
     */
    public readonly StartPageModel $startPage;
    /**
     * Information and deletion about a person (ANF-KERN-633).
     *
     * @var PersonalDataRequests
     */
    public readonly PersonalDataRequests $personalData;
    /**
     * The box in the profile (ANF-KERN-611).
     *
     * @var ProfileBox
     */
    public readonly ProfileBox $profileBox;
    /**
     * The e-mail when another extension that can affect the sign-in becomes active (ANF-WP-211).
     *
     * @var ExtensionNotices
     */
    public readonly ExtensionNotices $extensionNotices;
    /**
     * The e-mail to the administrators when the sign-in begins to be locked (ANF-WP-210).
     *
     * @var SignInBlockNotices
     */
    public readonly SignInBlockNotices $signInBlockNotices;
    /**
     * The e-mail to the administrators when a page could not use the page template of the theme (ANF-WP-413).
     *
     * @var PageLayoutNotices
     */
    public readonly PageLayoutNotices $pageLayoutNotices;
    /**
     * The e-mail to the administrators when another extension keeps the sign-in sessions (ANF-WP-301).
     *
     * @var SessionStoreNotices
     */
    public readonly SessionStoreNotices $sessionStoreNotices;
    /**
     * The stored versions of other extensions and the e-mails about a version that needs a decision (ANF-WP-216).
     *
     * @var ExtensionVersions
     */
    public readonly ExtensionVersions $extensionVersions;
    /**
     * Builds every service from the binding's parts.
     *
     * @param HostParts $host The binding's parts.
     *
     * @throws \InvalidArgumentException If the service that takes a part refuses it, for example a
     *                                   scheduler interval outside its bounds.
     * @throws InvalidInput              If the system's diagnosis checks share an identifier.
     * @throws \LogicException           If the handler of the removal is not a {@see CriticalOperationHandler},
     *                                   or a critical operation gets a second handler.
     */
    public function __construct(\TuurioId\Core\Assembly\Api\HostParts $host)
    {
        $clock = $host->clock;
        $random = new SystemRandom();
        $log = new AuditTrail($host->auditLog, $clock);
        $mailer = new LoggedMailer($host->mailer, $log);
        $http = $host->http;
        $responses = new CoreResponses($host->responseFactory);
        $binding = new BrowserBinding($random);
        $shortLived = $host->shortLived;
        $durable = $host->durable;
        $accounts = $host->accounts;
        $profiles = $host->profiles;
        $sessions = $host->sessions;
        $site = $host->site;
        $this->log = $log;
        $this->settings = new CoreSettings($host->settings);
        $this->writer = new SettingsWriter($host->settings, $shortLived, $host->hostSettings);
        $settings = $this->settings;
        $writer = $this->writer;
        $this->responses = $responses;
        $this->provider = new ProviderDirectory($http, $shortLived, $clock, $log);
        $this->formTokens = new FormTokens($shortLived, $random, $binding);
        // The system's block is asked where every flow starts and completes (ANF-KERN-740, ANF-WP-210).
        $flows = new AuthorizationFlows($this->provider, $http, $shortLived, $host->secretSource, $binding, $random, $clock, $log, null, $host->signInBlock);
        $this->links = new AccountLinks($host->linkStore, $accounts);
        $administrators = new AdministratorMail($accounts, $this->links, $host->membership, $mailer, $log, $durable, $host->pages, $profiles, $host->areas);
        $this->registry = new CriticalOperationRegistry();
        $registry = $this->registry;
        $runner = new OperationRunner($registry, $host->auditLog, $clock, $log);
        $renewed = new RenewedSignIn($settings, $flows, $this->links, $site, $shortLived, $clock);
        // The checklist and the four-eyes approval ask the same service who administers and is
        // connected (ANF-KERN-426 (d), ANF-KERN-425).
        $this->further = new FurtherAdministrators($accounts, $this->links, $sessions, $durable, $this->formTokens, $administrators, $profiles, $site, $clock, $log);
        $this->fourEyes = new FourEyesApproval($registry, $runner, $renewed, $durable, $shortLived, $host->settings, $accounts, $this->links, $administrators, $mailer, $sessions, $this->formTokens, $site, $responses, $random, $host->auditLog, $clock, $log, $writer, $this->further);
        $this->critical = new CriticalOperations($registry, $runner, $renewed, $accounts, $this->links, $sessions, $shortLived, $site, $responses, $random, $log, $this->fourEyes);
        $this->accounts = new AccountServices($settings, $flows, $this->links, $administrators, $host->linkStore, $accounts, $profiles, $host->pools, $host->newAccounts, $host->areas, $host->membership, $sessions, $shortLived, $durable, $host->auditLog, $host->settings, $mailer, $site, $this->formTokens, $responses, $random, $clock, $log, $registry, $this->critical, $writer, $this->provider, transactions: $host->transactions, names: $host->names, entryPoints: $host->entryPoints, accountSessions: $host->accountSessions);
        $accountServices = $this->accounts;
        $this->hardening = new HardeningChecklist($settings, $writer, $this->formTokens, $sessions, $accounts, $clock, $log, $durable, $this->further);
        $this->adminCheck = new AdminConnectionCheck($this->links, $this->hardening, $clock);
        $this->registration = new RegistrationQuery($settings);
        // The e-mails about a disruption name the support address of the system's plugin (ANF-KERN-711).
        $this->incidents = new IncidentNotices($durable, $administrators, $site, $this->registration, $clock, $log, $host->supportAddress);
        $this->profile = new ProfileNotices($durable, $administrators, $site, $this->registration, $clock, $log);
        $refusals = new RefusalCounts($shortLived);
        $watch = new SignInWatch($log, $refusals, $this->incidents);
        $this->testSignIn = new TestSignIn($settings, $flows, $sessions, $accounts, $site, $shortLived, $responses, $clock, $log);
        $this->testMail = new TestMail($sessions, $accounts, $mailer, $site, $clock, $log, $administrators);
        $this->websiteSessions = new WebsiteSessions($settings, $flows, $accounts, $sessions, $site, $shortLived, $responses, $clock, $log, $this->links, $accountServices->signIn);
        // The change to a new client of the same tenant: the guided way offers it on a connected website,
        // and the sign-in hands it the return of its probe sign-in (ANF-KERN-749).
        $renewal = new ClientRenewal($settings, $writer, $this->provider, $host->secretProtection, $accounts, $sessions, $this->websiteSessions, $accountServices->tenants, $shortLived, $site, $http, $responses, $clock, $random, $log, $host->signInBlock);
        // The new link after the emergency access is written by its own write path once its owner
        // confirmed it on the page of the own administrator's link (ANF-KERN-118, ANF-KERN-408).
        $this->emergencyRelink = new EmergencyRelink($host->linkStore, $this->links, $profiles, $sessions, $administrators, $this->hardening, $host->auditLog, $site, $clock, $log);
        $this->ownAdminLink = new OwnAdminLink($settings, $flows, $this->provider, $this->links, $accounts, $host->linkStore, $sessions, $shortLived, $this->formTokens, $mailer, $site, $responses, $clock, $log, $writer, $this->emergencyRelink->relinkConfirmed(...));
        $this->signIn = new SignIn($settings, $flows, $this->websiteSessions, $this->links, $accounts, $sessions, $site, $shortLived, $responses, $clock, $watch, $this->ownAdminLink, $this->critical, $accountServices->signIn, $accountServices->renewed, $this->testSignIn, $accountServices->tenantChange, $host->landings, $this->profile, formRegistrations: $accountServices->formRegistrations, heldClient: $renewal);
        $this->paths = new SignInPaths($settings, $accounts, $this->links, new RateLimiter($shortLived), $site, $writer, $log, $accountServices->states, $host->clientAddresses);
        $this->forgottenPassword = $accountServices->forgottenPassword($this->paths);
        $this->backChannelLogout = new BackChannelLogout($settings, new LogoutTokens($this->provider, $http, $shortLived, $clock, $log), $sessions, $shortLived, $responses, $log, $this->fourEyes->signedOutAtTuurio(...));
        $this->signOut = new SignOut($settings, $this->provider, new EndSessionRequests($this->provider), $sessions, $this->formTokens, $site, $shortLived, $responses, $log);
        $this->setup = new Setup($settings, $writer, $this->provider, $host->secretProtection, $accounts, $sessions, $shortLived, $this->formTokens, $site, $responses, $clock, $random, $log, $host->areas);
        $this->senderStep = new SenderStep($settings, $writer, $accounts, $sessions, $shortLived, $this->formTokens, $site, $host->areas, $responses, $clock, $log);
        $this->setupReview = new SetupReview($host->extensionReview, $durable, $this->formTokens, $sessions, $accounts, $log);
        $this->guidedSetup = new GuidedSetup($settings, $writer, $this->provider, $host->secretProtection, $accounts, $sessions, $shortLived, $this->formTokens, $site, $host->areas, $host->system, $http, $responses, $clock, $random, $log, $host->framework, $accountServices->tenants, $renewal);
        $this->emergencyAccess = new EmergencyAccess($host->serverConfiguration, $durable, $accounts, $profiles, $sessions, $this->formTokens, $administrators, $host->auditLog, $this->hardening, $site, $settings, $responses, $clock, $log, $host->clientAddresses);
        // The takeover of the values of the system's own entry points reads them as stored (ANF-KERN-607).
        $this->systemEntries = new SystemEntryUpdate($settings, $writer, $host->entryPoints, $clock, $log, $host->readAsStored);
        // The core registers its own handler of weakening a setting (ANF-KERN-422, ANF-KERN-608).
        $this->settingsChanges = SettingsChanges::register($registry, $this->critical, $writer, $host->settings, $accounts, $this->links, $sessions, $administrators, $host->auditLog, $site, $host->areas, $host->pools, $responses, $clock, $log, new SettingsChangeTexts(), $host->hostSettings);
        $this->settingsEditor = new SettingsEditor($settings, $accounts, $sessions, $host->pools, $host->areas, $this->links, $shortLived, $this->formTokens, $site, $responses, $log, $this->settingsChanges->submit(...), $host->entryPoints);
        $this->settingsPage = new SettingsPageModel($this->settingsEditor);
        $fourEyes = $this->fourEyes;
        $this->administratorsUpdate = new AdministratorsUpdate($durable, $fourEyes, $log);
        // An account locked at switching off stays locked until an administrator unlocks it on the plugin's
        // page (ANF-KERN-630, ANF-KERN-735).
        $this->lockKeeper = new LockKeeper($host->locks, $accounts, $durable, $sessions, $log, $administrators, $profiles, $site, $clock);
        $this->lifecycle = new Lifecycle($settings, $writer, $sessions, $host->linkStore, $profiles, $host->locks, $administrators, $host->removal, $shortLived, $site, $http, $clock, $log, [$this->administratorsUpdate, new SenderNoticeUpdate($clock), new SetupCompletedUpdate($clock)], confirmationLinks: $accountServices->confirmationLinks, voidFourEyes: static fn(): int => $fourEyes->voidAll(), sessionsLeft: $host->sessionsLeft, lockKeeper: $this->lockKeeper);
        $this->switchOff = new SwitchOff($this->lifecycle, $settings, $accounts, $profiles, $host->locks, $host->linkStore, $durable, $host->removal, $sessions, $this->formTokens, $site, $responses, $clock, $log, static fn(): array => $accountServices->states->accounts(), $host->removalDelay);
        $this->pluginRemoval = new PluginRemoval($this->switchOff, $log);
        $this->hostEvents = new HostEvents([$accountServices->events, $this->fourEyes], [$this->lifecycle], $log, [$accountServices->events, $this->lockKeeper, $this->fourEyes]);
        // The check of the access data is one service: the diagnosis, its watch and the last step of the
        // setup share what it learned (D12, B-1).
        $this->credentials = new CredentialsCheck($settings, $host->secretSource, new CredentialProbe($this->provider, $http, $host->secretSource, $random, $log), $site, $durable, $clock);
        $stateChecks = new StateChecks($this->emergencyAccess, $refusals, $accountServices->figures, $host->system, $clock);
        $connection = new ConnectionChecks($settings, $this->provider, $clock);
        $certificate = new CertificateCheck($settings, $host->certificates, $clock);
        $logout = new LogoutAddressCheck($site, $clock);
        $registered = new RegisteredAddressesCheck($this->registration, $host->areas, $clock);
        $clockCheck = new ClockCheck($settings, $http, $clock);
        $this->setupCompletion = new SetupCompletion($settings, $writer, $this->setupReview, $this->senderStep, $host->linkStore, $accounts, $sessions, $this->formTokens, $site, $responses, $clock, $this->credentials, $log);
        $this->diagnosis = new Diagnosis([$connection, $certificate, $logout, $this->adminCheck, $stateChecks, $registered, $this->credentials, new ReturnAddressCheck($http, $site, $random, $clock), $clockCheck, new IncidentsCheck($this->incidents, $clock), new ProfileCheck($this->profile, $clock), new LogoutAudienceCheck($host->auditLog, $clock)], $sessions, $accounts, $clock, $log, $host->hostChecks);
        $tasks = [new ConnectionWatch($connection, $certificate, $logout, $stateChecks, $registered, $clockCheck, $this->incidents, $log), new CredentialWatch($this->credentials, $this->incidents), new AuditRetention($host->auditLog, $clock), new ExpiredEntriesCleanup($durable), $this->emergencyAccess, $this->fourEyes, $this->further];
        if ($host->sessionReader !== null) {
            // Sessions nobody uses any more end by their limits, not only at their next request (ANF-KERN-731).
            $tasks[] = new ExpiredSessions($sessions, $host->sessionReader, $settings, $accounts, $clock, $log);
        }
        $this->periodicTasks = new PeriodicTasks($tasks, $durable, $shortLived, $clock, $log, $host->schedulerInterval);
        $this->residualRisks = new ResidualRisks([...ResidualRisks::coreEntries(), ...$host->residualRisks], $durable, $this->formTokens, $sessions, $accounts, $administrators, $clock, $log);
        $this->supportReport = new SupportReport($this->diagnosis, $host->system, $this->registration);
        $this->auditReport = new AuditReport($this->diagnosis, $this->supportReport, $host->settings, $accountServices->figures, $this->hardening, $host->auditLog, $clock, $this->residualRisks);
        $this->handover = new HandoverOverview($this->auditReport, $this->links, $sessions, $accounts, $host->auditLog, $clock, $log);
        $this->auditReader = new AuditReader($host->auditLog, $sessions, $accounts, $log);
        $this->openItems = new OpenItems($this->systemEntries);
        $this->startPage = new StartPageModel(new StartPage($this->diagnosis, $this->auditReader, $accountServices->figures, $this->fourEyes, $this->hardening, $sessions, $accounts, $settings, $host->areas, $this->residualRisks, $this->openItems));
        $this->personalData = new PersonalDataRequests([...$accountServices->personalDataSources(), new ProtectionPersonalData($this->critical, $this->fourEyes, $this->further), new LockedAccountsPersonalData($durable, $accounts, $host->pools), new AuditPersonalData($host->auditLog, $host->linkStore)], $log);
        $this->profileBox = new ProfileBox($host->linkStore, $profiles, $this->provider, new TuurioLinks($settings));
        $this->extensionNotices = new ExtensionNotices($durable, $administrators, $this->formTokens, $sessions, $accounts, $clock, $log);
        $this->signInBlockNotices = new SignInBlockNotices($durable, $administrators, $clock, $log);
        $this->pageLayoutNotices = new PageLayoutNotices($administrators, $log, $host->supportAddress);
        $this->sessionStoreNotices = new SessionStoreNotices($administrators, $log, $host->supportAddress);
        $this->extensionVersions = new ExtensionVersions($durable, $administrators, $clock, $log);
        // Last, so that the register is complete before the binding reads any service: the handler of
        // "remove all data of the plugin" is the binding's, where it stands in front of the core's, or
        // the core's own (ANF-KERN-422).
        $handler = $host->removalHandler === null ? $this->pluginRemoval : ($host->removalHandler)($this);
        if (!$handler instanceof CriticalOperationHandler) {
            throw new \LogicException('The handler of the removal must be a critical operation handler');
        }
        $registry->registerCore(CriticalOperation::RemovePlugin, $handler);
    }
}

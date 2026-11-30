<?php

/**
 * The composition root: every service of the core, built from the binding's WordPress parts.
 *
 * Use case UC-40; requirements ANF-KERN-703 (the core reaches WordPress only through its declared
 * binding interfaces), ANF-KERN-706 (logging through PSR-3, HTTP through PSR-18), ANF-WP-414 (the
 * binding provides both itself) and the wiring the core's README prescribes for every system
 * binding: `AccountServices`, `SignIn` with its optional parts, `PersonalDataRequests`,
 * `HostEvents` and the hand-over points of `SwitchOff` and `Lifecycle`.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Nyholm\Psr7\Factory\Psr17Factory;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AccountServices;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\AccountLink\Api\ForgottenPassword;
use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\AccountLink\Api\ProfileBox;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\PeriodicTasks;
use TuurioId\Core\Binding\Api\SignInLandings;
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
use TuurioId\Core\Diagnostics\Api\HandoverOverview;
use TuurioId\Core\Diagnostics\Api\IncidentNotices;
use TuurioId\Core\Diagnostics\Api\ExtensionVersions;
use TuurioId\Core\Diagnostics\Api\SignInBlockNotices;
use TuurioId\Core\Diagnostics\Api\IncidentsCheck;
use TuurioId\Core\Diagnostics\Api\LoggedMailer;
use TuurioId\Core\Diagnostics\Api\LogoutAddressCheck;
use TuurioId\Core\Diagnostics\Api\LogoutAudienceCheck;
use TuurioId\Core\Diagnostics\Api\ProfileCheck;
use TuurioId\Core\Diagnostics\Api\ProfileNotices;
use TuurioId\Core\Diagnostics\Api\RefusalCounts;
use TuurioId\Core\Diagnostics\Api\RegisteredAddressesCheck;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Diagnostics\Api\ResidualRisks;
use TuurioId\Core\Diagnostics\Api\ReturnAddressCheck;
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
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Session\Api\WebsiteSessions;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\Lifecycle;
use TuurioId\Core\Settings\Api\LockKeeper;
use TuurioId\Core\Settings\Api\LockedAccountsPersonalData;
use TuurioId\Core\Settings\Api\PluginRemoval;
use TuurioId\Core\Settings\Api\RegistrationQuery;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupReview;
use TuurioId\Core\Settings\Api\SwitchOff;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\SystemClock;
use TuurioId\Core\Shared\Api\SystemRandom;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Builds the core once per request and holds its services.
 *
 * Constructors of the core and of the binding's parts only keep their arguments, so building every
 * service costs no database query and no request to Tuurio; the first call of a service does the
 * work. The core logs through {@see AuditTrail} into the binding's log table, and the sign-in logs
 * through {@see SignInWatch} around it, as the core's README prescribes. Every module that offers a
 * critical operation registers its handler in the one register while it is built here, so the
 * register is complete before any request is handled.
 */
final class CoreServices
{
    /**
     * Name under which Tuurio's provisioning interface knows WordPress websites.
     */
    public const FRAMEWORK = 'WORDPRESS';
    /**
     * The instance of this request, see {@see self::instance()}.
     *
     * @var self|null
     */
    private static ?self $instance = null;
    /**
     * The core's clock.
     *
     * @var Clock
     */
    public readonly Clock $clock;
    /**
     * PSR-7 and PSR-17 factory for the core's requests and answers.
     *
     * @var Psr17Factory
     */
    public readonly Psr17Factory $psr17;
    /**
     * The core's log: every entry lands in the binding's log table (ANF-KERN-631).
     *
     * @var LoggerInterface
     */
    public readonly LoggerInterface $log;
    /**
     * The binding's parts the pages and hooks use directly.
     *
     * @var Parts
     */
    public readonly \TuurioId\WordPress\Parts $parts;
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
    public readonly FormTokens $form_tokens;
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
     * The register of critical operations; every operation of the core has its handler here
     * (ANF-KERN-422).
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
    public readonly FourEyesApproval $four_eyes;
    /**
     * The sign-in through Tuurio (UC-12).
     *
     * @var SignIn
     */
    public readonly SignIn $sign_in;
    /**
     * The check of the website session on every request (ANF-KERN-201, ANF-KERN-206).
     *
     * @var WebsiteSessions
     */
    public readonly WebsiteSessions $website_sessions;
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
    public readonly ForgottenPassword $forgotten_password;
    /**
     * Logout notices from Tuurio (UC-14).
     *
     * @var BackChannelLogout
     */
    public readonly BackChannelLogout $back_channel_logout;
    /**
     * Signing out with the question about Tuurio (UC-13, ANF-KERN-205).
     *
     * @var SignOut
     */
    public readonly SignOut $sign_out;
    /**
     * Linking the own administrator account (UC-08).
     *
     * @var OwnAdminLink
     */
    public readonly OwnAdminLink $own_admin_link;
    /**
     * "Protect your access" (ANF-KERN-426).
     *
     * @var HardeningChecklist
     */
    public readonly HardeningChecklist $hardening;
    /**
     * The further connected administrators, read fresh at every call (ANF-KERN-426 (d)).
     *
     * @var FurtherAdministrators
     */
    public readonly FurtherAdministrators $further;
    /**
     * Discards what version 1.0.0 stored for the second administrator and for confirmation links
     * (ANF-KERN-627, ANF-KERN-425).
     *
     * @var AdministratorsUpdate
     */
    public readonly AdministratorsUpdate $administrators_update;
    /**
     * The setup by hand (UC-01).
     *
     * @var Setup
     */
    public readonly Setup $setup;
    /**
     * The check step of the setup: the other plugins that take hold of the sign-in (UC-01 step 1a,
     * ANF-KERN-636).
     *
     * @var SetupReview
     */
    public readonly SetupReview $setup_review;
    /**
     * The guided setup through Tuurio's provisioning interface (UC-01 step 3).
     *
     * @var GuidedSetup
     */
    public readonly GuidedSetup $guided_setup;
    /**
     * The settings page (UC-02).
     *
     * @var SettingsEditor
     */
    public readonly SettingsEditor $settings_editor;
    /**
     * Decides and writes changes of the settings (ANF-KERN-608).
     *
     * @var SettingsChanges
     */
    public readonly SettingsChanges $settings_changes;
    /**
     * The emergency access (ANF-KERN-405 to ANF-KERN-407).
     *
     * @var EmergencyAccess
     */
    public readonly EmergencyAccess $emergency_access;
    /**
     * Linking the own account again after the emergency access (ANF-KERN-408).
     *
     * @var EmergencyRelink
     */
    public readonly EmergencyRelink $emergency_relink;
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
    public readonly SwitchOff $switch_off;
    /**
     * The core's handler of "remove all data of the plugin" (ANF-KERN-422); the binding's
     * {@see RemovePluginOperation} stands in front of it.
     *
     * @var PluginRemoval
     */
    public readonly PluginRemoval $plugin_removal;
    /**
     * Reports of WordPress about accounts and the plugin's life cycle.
     *
     * @var HostEvents
     */
    public readonly HostEvents $host_events;
    /**
     * The diagnosis (UC-03, ANF-KERN-621), with the checks of WordPress after the core's own
     * ({@see HostDiagnosis::checks()}).
     *
     * @var Diagnosis
     */
    public readonly Diagnosis $diagnosis;
    /**
     * The check of linked administrators (D5).
     *
     * @var AdminConnectionCheck
     */
    public readonly AdminConnectionCheck $admin_check;
    /**
     * The test sign-in (D10).
     *
     * @var TestSignIn
     */
    public readonly TestSignIn $test_sign_in;
    /**
     * The test e-mail (D13).
     *
     * @var TestMail
     */
    public readonly TestMail $test_mail;
    /**
     * Every periodic task of the core (ANF-KERN-623).
     *
     * @var PeriodicTasks
     */
    public readonly PeriodicTasks $periodic_tasks;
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
     * Limits and residual risks (ANF-KERN-634).
     *
     * @var ResidualRisks
     */
    public readonly ResidualRisks $residual_risks;
    /**
     * The e-mail when another plugin that can affect the sign-in becomes active, and which of the
     * plugins found an administrator settled (ANF-WP-211).
     *
     * @var ExtensionNotices
     */
    public readonly ExtensionNotices $extension_notices;
    /**
     * The e-mail to the administrators when the sign-in begins to be locked (ANF-WP-210).
     *
     * @var SignInBlockNotices
     */
    public readonly SignInBlockNotices $sign_in_block_notices;
    /**
     * The stored versions of the other plugins and the e-mails about a version that needs a decision (ANF-WP-216).
     *
     * @var ExtensionVersions
     */
    public readonly ExtensionVersions $extension_versions;
    /**
     * The report for the support (ANF-KERN-624).
     *
     * @var SupportReport
     */
    public readonly SupportReport $support_report;
    /**
     * The report for an expert (ANF-KERN-625).
     *
     * @var AuditReport
     */
    public readonly AuditReport $audit_report;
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
    public readonly AuditReader $audit_reader;
    /**
     * What the start page shows (ANF-KERN-638).
     *
     * @var StartPage
     */
    public readonly StartPage $start_page;
    /**
     * Information and deletion about a person (ANF-KERN-633).
     *
     * @var PersonalDataRequests
     */
    public readonly PersonalDataRequests $personal_data;
    /**
     * What the website registered at Tuurio (D11).
     *
     * @var RegistrationQuery
     */
    public readonly RegistrationQuery $registration;
    /**
     * The box in the profile (ANF-KERN-611).
     *
     * @var ProfileBox
     */
    public readonly ProfileBox $profile_box;
    /**
     * Builds every service from the binding's parts.
     *
     * @param Parts $parts The binding's implementations of the core's interfaces.
     */
    public function __construct(\TuurioId\WordPress\Parts $parts)
    {
        // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
        $clock = $parts->clock;
        $random = new SystemRandom();
        $psr17 = new Psr17Factory();
        $this->clock = $clock;
        $this->psr17 = $psr17;
        $this->parts = $parts;
        $log = new AuditTrail($parts->audit_log, $clock);
        $mailer = new LoggedMailer($parts->mailer, $log);
        $this->log = $log;
        $http = new HttpServices($parts->http_client, $psr17, $psr17, $parts->provisioning_http_client);
        $responses = new CoreResponses($psr17);
        $binding = new BrowserBinding($random);
        $short_lived = $parts->short_lived;
        $durable = $parts->durable;
        $accounts = $parts->accounts;
        $sessions = $parts->sessions;
        $site = $parts->site;
        $this->settings = new CoreSettings($parts->settings);
        $this->writer = new SettingsWriter($parts->settings, $parts->short_lived);
        $settings = $this->settings;
        $writer = $this->writer;
        $this->responses = $responses;
        $this->provider = new ProviderDirectory($http, $short_lived, $clock, $log);
        $this->form_tokens = new FormTokens($short_lived, $random, $binding);
        // The lock while another plugin has a second step of its own on is asked where every flow starts
        // and completes (ANF-WP-210).
        $flows = new AuthorizationFlows($this->provider, $http, $short_lived, $parts->client_secret, $binding, $random, $clock, $log, null, new \TuurioId\WordPress\SecondStepLock());
        $this->links = new AccountLinks($parts->link_store, $accounts);
        $administrators = new AdministratorMail($accounts, $this->links, $parts->areas, $mailer, $log, $parts->durable, $parts->system, $accounts);
        $registry = new CriticalOperationRegistry();
        $this->registry = $registry;
        $runner = new OperationRunner($registry, $parts->audit_log, $clock, $log);
        // The entry points of the website, read fresh on every call (ANF-KERN-144).
        $entry_points = new \TuurioId\WordPress\EntryPointList();
        $renewed = new RenewedSignIn($settings, $flows, $this->links, $site, $short_lived, $clock);
        // Who administers the installation and is connected is read from WordPress at every call; the
        // checklist and the four-eyes approval ask the same service (ANF-KERN-426 (d), ANF-KERN-425).
        $this->further = new FurtherAdministrators($accounts, $this->links, $sessions, $durable, $this->form_tokens, $administrators, $accounts, $site, $clock, $log);
        $this->four_eyes = new FourEyesApproval($registry, $runner, $renewed, $durable, $short_lived, $parts->settings, $accounts, $this->links, $administrators, $mailer, $sessions, $this->form_tokens, $site, $responses, $random, $parts->audit_log, $clock, $log, $writer, $this->further);
        $this->critical = new CriticalOperations($registry, $runner, $renewed, $accounts, $this->links, $sessions, $short_lived, $site, $responses, $random, $log, $this->four_eyes);
        $this->accounts = new AccountServices($settings, $flows, $this->links, $administrators, $parts->link_store, $accounts, $accounts, $parts->roles, $parts->new_accounts, $parts->areas, $parts->areas, $sessions, $short_lived, $durable, $parts->audit_log, $parts->settings, $mailer, $site, $this->form_tokens, $responses, $random, $clock, $log, $registry, $this->critical, $writer, $this->provider, names: $accounts, entryPoints: $entry_points, accountSessions: new \TuurioId\WordPress\AccountSessions());
        $account_services = $this->accounts;
        $this->hardening = new HardeningChecklist($settings, $writer, $this->form_tokens, $sessions, $accounts, $clock, $log, $durable, $this->further);
        $this->admin_check = new AdminConnectionCheck($this->links, $this->hardening, $clock);
        \TuurioId\WordPress\RemovePluginOperation::register_in($registry, $this);
        $this->registration = new RegistrationQuery($settings);
        // The e-mails about a disruption name the support address of this plugin (ANF-KERN-711).
        $this->incidents = new IncidentNotices($durable, $administrators, $site, $this->registration, $clock, $log, \TuurioId\WordPress\Plugin::SUPPORT_ADDRESS);
        $this->profile = new ProfileNotices($durable, $administrators, $site, $this->registration, $clock, $log);
        $refusals = new RefusalCounts($short_lived);
        $watch = new SignInWatch($log, $refusals, $this->incidents);
        $this->test_sign_in = new TestSignIn($settings, $flows, $sessions, $accounts, $site, $short_lived, $responses, $clock, $log);
        $this->test_mail = new TestMail($sessions, $accounts, $mailer, $site, $clock, $log, $administrators);
        $this->website_sessions = new WebsiteSessions($settings, $flows, $accounts, $sessions, $site, $short_lived, $responses, $clock, $log, $this->links, $account_services->signIn);
        // The new link after the emergency access is written by its own write path once its owner
        // confirmed it on the page; the protection module is built further down (ANF-KERN-408).
        /**
         * Set once the protection module is built below; the closure reads it when an owner confirms.
         *
         * @var EmergencyRelink|null $emergency_relink
         */
        $emergency_relink = null;
        $relink = static function (AccountRef $account, TuurioAccountId $tuurio_account, \Closure $deviation) use (&$emergency_relink): bool {
            return $emergency_relink instanceof EmergencyRelink && $emergency_relink->relinkConfirmed($account, $tuurio_account, $deviation);
        };
        $this->own_admin_link = new OwnAdminLink($settings, $flows, $this->provider, $this->links, $accounts, $parts->link_store, $sessions, $short_lived, $this->form_tokens, $mailer, $site, $responses, $clock, $log, $writer, $relink);
        $this->sign_in = new SignIn($settings, $flows, $this->website_sessions, $this->links, $accounts, $sessions, $site, $short_lived, $responses, $clock, $watch, $this->own_admin_link, $this->critical, $account_services->signIn, $account_services->renewed, $this->test_sign_in, $account_services->tenantChange, $site instanceof SignInLandings ? $site : null, $this->profile, formRegistrations: $account_services->formRegistrations);
        $this->paths = new SignInPaths($settings, $accounts, $this->links, new RateLimiter($short_lived), $site, $writer, $log, $account_services->states);
        $this->forgotten_password = $account_services->forgottenPassword($this->paths);
        $this->back_channel_logout = new BackChannelLogout($settings, new LogoutTokens($this->provider, $http, $short_lived, $clock, $log), $sessions, $short_lived, $responses, $log, $this->four_eyes->signedOutAtTuurio(...));
        $this->sign_out = new SignOut($settings, $this->provider, new EndSessionRequests($this->provider), $sessions, $this->form_tokens, $site, $short_lived, $responses, $log);
        $this->setup = new Setup($settings, $writer, $this->provider, $parts->client_secret, $accounts, $sessions, $short_lived, $this->form_tokens, $site, $responses, $clock, $random, $log, $parts->areas);
        $this->setup_review = new SetupReview(new \TuurioId\WordPress\OtherPlugins\Review(), $durable, $this->form_tokens, $sessions, $accounts, $log);
        $this->guided_setup = new GuidedSetup($settings, $writer, $this->provider, $parts->client_secret, $accounts, $sessions, $short_lived, $this->form_tokens, $site, $parts->areas, $parts->system, $http, $responses, $clock, $random, $log, self::FRAMEWORK);
        $this->emergency_access = new EmergencyAccess($parts->system, $durable, $accounts, $accounts, $sessions, $this->form_tokens, $administrators, $parts->audit_log, $this->hardening, $site, $settings, $responses, $clock, $log);
        $this->emergency_relink = new EmergencyRelink($parts->link_store, $this->links, $accounts, $sessions, $administrators, $this->hardening, $parts->audit_log, $site, $clock, $log);
        $emergency_relink = $this->emergency_relink;
        // The core registers its own handler of weakening a setting (ANF-KERN-422, ANF-KERN-608).
        $this->settings_changes = SettingsChanges::register($registry, $this->critical, $writer, $parts->settings, $accounts, $this->links, $sessions, $administrators, $parts->audit_log, $site, $responses, $clock, $log);
        $this->settings_editor = new SettingsEditor($settings, $accounts, $sessions, $parts->roles, $parts->areas, $this->links, $short_lived, $this->form_tokens, $site, $responses, $log, $this->settings_changes->submit(...), $entry_points);
        // Linking the own account, also anew after the emergency access, goes the way of the own
        // administrator's link with its confirmation (ANF-KERN-118, ANF-KERN-408).
        $four_eyes = $this->four_eyes;
        $this->administrators_update = new AdministratorsUpdate($durable, $four_eyes, $log);
        // An account locked at switching off stays locked until an administrator unlocks it on the plugin's
        // page: a lock lifted past the plugin is set again, when WordPress reports it and when the plugin is
        // switched on again, and the connected administrators are told (ANF-KERN-630, ANF-KERN-735).
        $lock_keeper = new LockKeeper($parts->locks, $accounts, $durable, $sessions, $log, $administrators, $accounts, $site, $clock);
        $this->lifecycle = new Lifecycle($settings, $writer, $sessions, $parts->link_store, $accounts, $parts->locks, $administrators, $parts->removal, $short_lived, $site, $http, $clock, $log, array($this->administrators_update), \PHP_VERSION_ID, $account_services->confirmationLinks, static fn(): int => $four_eyes->voidAll(), new \TuurioId\WordPress\SessionsLeft(), $lock_keeper);
        $this->switch_off = new SwitchOff($this->lifecycle, $settings, $accounts, $accounts, $parts->locks, $parts->link_store, $durable, $parts->removal, $sessions, $this->form_tokens, $site, $responses, $clock, $log, static fn(): array => $account_services->states->accounts());
        // The core removes the plugin's data; the binding's handler in the register stands in front of it
        // (ANF-KERN-422).
        $this->plugin_removal = new PluginRemoval($this->switch_off, $log);
        $this->host_events = new HostEvents(array($account_services->events, $this->four_eyes), array($this->lifecycle), $log, array($account_services->events, $lock_keeper, $this->four_eyes));
        $credentials = new CredentialsCheck($settings, $parts->client_secret, new CredentialProbe($this->provider, $http, $parts->client_secret, $random, $log), $site, $durable, $clock);
        $state_checks = new StateChecks($this->emergency_access, $refusals, $account_services->figures, $parts->system, $clock);
        $connection = new ConnectionChecks($settings, $this->provider, $clock);
        $certificate = new CertificateCheck($settings, $parts->certificates, $clock);
        $logout = new LogoutAddressCheck($site, $clock);
        $registered = new RegisteredAddressesCheck($this->registration, $parts->areas, $clock);
        $clock_check = new ClockCheck($settings, $http, $clock);
        $this->diagnosis = new Diagnosis(array($connection, $certificate, $logout, $this->admin_check, $state_checks, $registered, $credentials, new ReturnAddressCheck($http, $site, $random, $clock), $clock_check, new IncidentsCheck($this->incidents, $clock), new ProfileCheck($this->profile, $clock), new LogoutAudienceCheck($parts->audit_log, $clock)), $sessions, $accounts, $clock, $log, \TuurioId\WordPress\HostDiagnosis::checks(null, $parts->settings));
        $this->periodic_tasks = new PeriodicTasks(
            array(new ConnectionWatch($connection, $certificate, $logout, $state_checks, $registered, $clock_check, $this->incidents, $log), new CredentialWatch($credentials, $this->incidents), new AuditRetention($parts->audit_log, $clock), new ExpiredEntriesCleanup($durable), $this->emergency_access, $this->four_eyes, $this->further),
            $durable,
            $short_lived,
            $clock,
            $log,
            // The scheduler of WordPress calls every hour (ANF-WP-405); the core measures "overdue" by it
            // (ANF-KERN-730).
            \TuurioId\WordPress\Cron::INTERVAL
        );
        $this->residual_risks = new ResidualRisks(ResidualRisks::coreEntries(), $durable, $this->form_tokens, $sessions, $accounts, $administrators, $clock, $log);
        $this->support_report = new SupportReport($this->diagnosis, $parts->system, $this->registration);
        $this->audit_report = new AuditReport($this->diagnosis, $this->support_report, $parts->settings, $account_services->figures, $this->hardening, $parts->audit_log, $clock, $this->residual_risks);
        $this->handover = new HandoverOverview($this->audit_report, $this->links, $sessions, $accounts, $parts->audit_log, $clock, $log);
        $this->audit_reader = new AuditReader($parts->audit_log, $sessions, $accounts, $log);
        $this->start_page = new StartPage($this->diagnosis, $this->audit_reader, $account_services->figures, $this->four_eyes, $this->hardening, $sessions, $accounts);
        $this->personal_data = new PersonalDataRequests(array_merge($account_services->personalDataSources(), array(new ProtectionPersonalData($this->critical, $this->four_eyes, $this->further), new LockedAccountsPersonalData($durable, $accounts, $parts->roles), new AuditPersonalData($parts->audit_log, $parts->link_store))), $log);
        $this->profile_box = new ProfileBox($parts->link_store, $accounts, $this->provider);
        $this->extension_notices = new ExtensionNotices($durable, $administrators, $this->form_tokens, $sessions, $accounts, $clock, $log);
        $this->sign_in_block_notices = new SignInBlockNotices($durable, $administrators, $clock, $log);
        $this->extension_versions = new ExtensionVersions($durable, $administrators, $clock, $log);
        // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
    }
    /**
     * Returns the services of this request, built on first use from WordPress.
     *
     * @return self The services.
     */
    public static function instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self(\TuurioId\WordPress\Parts::from_wordpress(new SystemClock()));
        }
        return self::$instance;
    }
    /**
     * Builds a new set of services from WordPress, apart from the one of {@see self::instance()}.
     *
     * @param ClientSecret|null $client_secret The client secret's protection, or null for the one
     *                                         the constants of `wp-config.php` give.
     *
     * @return self The services.
     */
    public static function from_wordpress(?\TuurioId\WordPress\ClientSecret $client_secret = null): self
    {
        return new self(\TuurioId\WordPress\Parts::from_wordpress(new SystemClock(), $client_secret));
    }
    /**
     * Forgets the services of this request, so that the next call builds them anew.
     *
     * Tests use it after they changed constants or filters the parts read once.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }
}

<?php

/**
 * The services of the core for WordPress: the WordPress parts handed to the core's assembly.
 *
 * Use case UC-40; requirements ANF-KERN-703 (the core reaches WordPress only through its declared
 * binding interfaces), ANF-KERN-706 (logging through PSR-3, HTTP through PSR-18) and ANF-WP-414 (the
 * binding provides both itself). The core builds its services itself (README, "Assembly"); this file
 * names which part of WordPress fills which interface and which optional connection point WordPress
 * uses.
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
use TuurioId\Core\AccountLink\Api\ForgottenPassword;
use TuurioId\Core\AccountLink\Api\OwnAdminLink;
use TuurioId\Core\AccountLink\Api\ProfileBox;
use TuurioId\Core\Admin\Api\SettingsPageModel;
use TuurioId\Core\Admin\Api\StartPageModel;
use TuurioId\Core\Assembly\Api\CoreAssembly;
use TuurioId\Core\Assembly\Api\HostParts;
use TuurioId\Core\Binding\Api\HostEvents;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\PeriodicTasks;
use TuurioId\Core\Binding\Api\PersonalDataRequests;
use TuurioId\Core\Binding\Api\SignInLandings;
use TuurioId\Core\Diagnostics\Api\AdminConnectionCheck;
use TuurioId\Core\Diagnostics\Api\AuditReader;
use TuurioId\Core\Diagnostics\Api\AuditReport;
use TuurioId\Core\Diagnostics\Api\Diagnosis;
use TuurioId\Core\Diagnostics\Api\ExtensionNotices;
use TuurioId\Core\Diagnostics\Api\ExtensionVersions;
use TuurioId\Core\Diagnostics\Api\HandoverOverview;
use TuurioId\Core\Diagnostics\Api\IncidentNotices;
use TuurioId\Core\Diagnostics\Api\OpenItems;
use TuurioId\Core\Diagnostics\Api\ProfileNotices;
use TuurioId\Core\Diagnostics\Api\ResidualRisks;
use TuurioId\Core\Diagnostics\Api\PageLayoutNotices;
use TuurioId\Core\Diagnostics\Api\SessionStoreNotices;
use TuurioId\Core\Diagnostics\Api\SignInBlockNotices;
use TuurioId\Core\Diagnostics\Api\SupportReport;
use TuurioId\Core\Diagnostics\Api\TestMail;
use TuurioId\Core\Diagnostics\Api\TestSignIn;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\AdministratorsUpdate;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\EmergencyAccess;
use TuurioId\Core\Protection\Api\EmergencyRelink;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FurtherAdministrators;
use TuurioId\Core\Protection\Api\HardeningChecklist;
use TuurioId\Core\Protection\Api\SettingsChanges;
use TuurioId\Core\Session\Api\BackChannelLogout;
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Session\Api\SignOut;
use TuurioId\Core\Session\Api\WebsiteSessions;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\Lifecycle;
use TuurioId\Core\Settings\Api\PluginRemoval;
use TuurioId\Core\Settings\Api\RegistrationQuery;
use TuurioId\Core\Settings\Api\SenderStep;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Settings\Api\SetupCompletion;
use TuurioId\Core\Settings\Api\SetupReview;
use TuurioId\Core\Settings\Api\SwitchOff;
use TuurioId\Core\Settings\Api\SystemEntryUpdate;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\SystemClock;
/**
 * Builds the core once per request and holds its services.
 *
 * Building the services reads no store and sends no request to Tuurio; the first call of a service
 * does the work. The core's assembly builds every service, logs into the binding's log table and fills
 * the register of critical operations, with this plugin's handler of the removal in front of the
 * core's ({@see RemovePluginOperation}), so the register is complete before any request is handled.
 * The properties keep the names the plugin's pages and hooks use.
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
     * The step of the setup on the sender details of the e-mails (UC-01 step 8a, ANF-KERN-742).
     *
     * @var SenderStep
     */
    public readonly SenderStep $sender_step;
    /**
     * The check step of the setup: the other plugins that take hold of the sign-in (UC-01 step 1a,
     * ANF-KERN-636).
     *
     * @var SetupReview
     */
    public readonly SetupReview $setup_review;
    /**
     * The action that completes the setup at its last step, with the four prerequisites it checks again
     * (UC-01 step 9, ANF-KERN-637 (c)).
     *
     * @var SetupCompletion
     */
    public readonly SetupCompletion $setup_completion;
    /**
     * The guided setup through Tuurio's provisioning interface (UC-01 step 3).
     *
     * @var GuidedSetup
     */
    public readonly GuidedSetup $guided_setup;
    /**
     * The takeover of the values an earlier version stored for the sign-in page and the registration form
     * of WordPress, and its note on the start page (ANF-KERN-607 "Update", ANF-KERN-144 (7)).
     *
     * @var SystemEntryUpdate
     */
    public readonly SystemEntryUpdate $system_entries;
    /**
     * The settings page (UC-02).
     *
     * @var SettingsEditor
     */
    public readonly SettingsEditor $settings_editor;
    /**
     * The forms of the settings page as the page shows them (UC-02): the form of the module Settings with
     * its settings in the order of the page, arranged by the core's administration. Saving goes through
     * {@see self::$settings_editor} (ANF-KERN-615).
     *
     * @var SettingsPageModel
     */
    public readonly SettingsPageModel $settings_page;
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
     * The e-mail to the administrators when a page could not use the page template of the theme (ANF-WP-413).
     *
     * @var PageLayoutNotices
     */
    public readonly PageLayoutNotices $page_layout_notices;
    /**
     * The e-mail to the administrators when another plugin keeps the sessions of WordPress (ANF-WP-301).
     *
     * @var SessionStoreNotices
     */
    public readonly SessionStoreNotices $session_store_notices;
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
     * Everything further that waits for an administrator, gathered from the parts that can have
     * something open (ANF-KERN-638 (b)); the start page reads it at every visit. A further part is one
     * more argument where this gathering is created, in the order to show; the start page itself needs
     * no change for a new one.
     *
     * @var OpenItems
     */
    public readonly OpenItems $open_items;
    /**
     * What the start page shows (ANF-KERN-638): the facts of the diagnostics, arranged for the page by
     * the core's administration.
     *
     * @var StartPageModel
     */
    public readonly StartPageModel $start_page;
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
     * The core's assembly builds the services; this class only says which WordPress part fills which of
     * the core's interfaces, and which optional connection point WordPress uses (the core's README,
     * "Assembly").
     *
     * @param Parts $parts The binding's implementations of the core's interfaces.
     */
    public function __construct(\TuurioId\WordPress\Parts $parts)
    {
        // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
        $psr17 = new Psr17Factory();
        $this->clock = $parts->clock;
        $this->psr17 = $psr17;
        $this->parts = $parts;
        $stored_settings = $parts->settings;
        $core = new CoreAssembly(new HostParts(
            clock: $parts->clock,
            shortLived: $parts->short_lived,
            durable: $parts->durable,
            auditLog: $parts->audit_log,
            linkStore: $parts->link_store,
            sessions: $parts->sessions,
            settings: $parts->settings,
            secretSource: $parts->client_secret,
            secretProtection: $parts->client_secret,
            accounts: $parts->accounts,
            profiles: $parts->accounts,
            newAccounts: $parts->new_accounts,
            pools: $parts->roles,
            locks: $parts->locks,
            areas: $parts->areas,
            membership: $parts->areas,
            site: $parts->site,
            system: $parts->system,
            serverConfiguration: $parts->system,
            pages: $parts->system,
            mailer: $parts->mailer,
            http: new HttpServices($parts->http_client, $psr17, $psr17, $parts->provisioning_http_client),
            responseFactory: $psr17,
            certificates: $parts->certificates,
            removal: $parts->removal,
            framework: self::FRAMEWORK,
            extensionReview: new \TuurioId\WordPress\OtherPlugins\Review(),
            // Every session of an account ends when its link changes (ANF-KERN-729); before a removal the
            // sessions left in WordPress are counted (ANF-KERN-628).
            accountSessions: new \TuurioId\WordPress\AccountSessions(),
            sessionsLeft: new \TuurioId\WordPress\SessionsLeft(),
            names: $parts->accounts,
            landings: $parts->site instanceof SignInLandings ? $parts->site : null,
            // The lock while another plugin has a second step of its own on is asked where every flow
            // starts and completes (ANF-WP-210).
            signInBlock: new \TuurioId\WordPress\SecondStepLock(),
            // The entry points of the website, read fresh on every call (ANF-KERN-144).
            entryPoints: new \TuurioId\WordPress\EntryPointList(),
            // The e-mails about a disruption name the support address of this plugin (ANF-KERN-711).
            supportAddress: \TuurioId\WordPress\Plugin::SUPPORT_ADDRESS,
            // The scheduler of WordPress calls every hour (ANF-WP-405); the core measures "overdue" by it
            // (ANF-KERN-730).
            schedulerInterval: \TuurioId\WordPress\Cron::INTERVAL,
            hostChecks: \TuurioId\WordPress\HostDiagnosis::checks(null, $parts->settings),
            // The takeover of the values of WordPress's own entry points reads them as stored, a role
            // included (ANF-KERN-607).
            readAsStored: $stored_settings instanceof \TuurioId\WordPress\Settings ? static fn(): array => $stored_settings->read_as_stored() : null,
            // The binding's handler of the removal stands in front of the core's (ANF-KERN-422).
            removalHandler: fn(): \TuurioId\WordPress\RemovePluginOperation => \TuurioId\WordPress\RemovePluginOperation::handler_for($this)
        ));
        $this->log = $core->log;
        $this->settings = $core->settings;
        $this->writer = $core->writer;
        $this->provider = $core->provider;
        $this->form_tokens = $core->formTokens;
        $this->responses = $core->responses;
        $this->links = $core->links;
        $this->accounts = $core->accounts;
        $this->registry = $core->registry;
        $this->critical = $core->critical;
        $this->four_eyes = $core->fourEyes;
        $this->further = $core->further;
        $this->hardening = $core->hardening;
        $this->admin_check = $core->adminCheck;
        $this->registration = $core->registration;
        $this->incidents = $core->incidents;
        $this->profile = $core->profile;
        $this->test_sign_in = $core->testSignIn;
        $this->test_mail = $core->testMail;
        $this->website_sessions = $core->websiteSessions;
        $this->emergency_relink = $core->emergencyRelink;
        $this->own_admin_link = $core->ownAdminLink;
        $this->sign_in = $core->signIn;
        $this->paths = $core->paths;
        $this->forgotten_password = $core->forgottenPassword;
        $this->back_channel_logout = $core->backChannelLogout;
        $this->sign_out = $core->signOut;
        $this->setup = $core->setup;
        $this->sender_step = $core->senderStep;
        $this->setup_review = $core->setupReview;
        $this->guided_setup = $core->guidedSetup;
        $this->emergency_access = $core->emergencyAccess;
        $this->system_entries = $core->systemEntries;
        $this->settings_changes = $core->settingsChanges;
        $this->settings_editor = $core->settingsEditor;
        $this->settings_page = $core->settingsPage;
        $this->administrators_update = $core->administratorsUpdate;
        $this->lifecycle = $core->lifecycle;
        $this->switch_off = $core->switchOff;
        $this->plugin_removal = $core->pluginRemoval;
        $this->host_events = $core->hostEvents;
        $this->setup_completion = $core->setupCompletion;
        $this->diagnosis = $core->diagnosis;
        $this->periodic_tasks = $core->periodicTasks;
        $this->residual_risks = $core->residualRisks;
        $this->support_report = $core->supportReport;
        $this->audit_report = $core->auditReport;
        $this->handover = $core->handover;
        $this->audit_reader = $core->auditReader;
        $this->open_items = $core->openItems;
        $this->start_page = $core->startPage;
        $this->personal_data = $core->personalData;
        $this->profile_box = $core->profileBox;
        $this->extension_notices = $core->extensionNotices;
        $this->sign_in_block_notices = $core->signInBlockNotices;
        $this->page_layout_notices = $core->pageLayoutNotices;
        $this->session_store_notices = $core->sessionStoreNotices;
        $this->extension_versions = $core->extensionVersions;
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

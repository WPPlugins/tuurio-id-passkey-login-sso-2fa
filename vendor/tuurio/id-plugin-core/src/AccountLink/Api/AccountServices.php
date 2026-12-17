<?php

/**
 * Wires the account services of UC-10, UC-11, UC-20, UC-21, UC-22, UC-23 and UC-26 from the binding's
 * interfaces.
 *
 * Use cases UC-10, UC-11, UC-20, UC-21, UC-22, UC-23, UC-26. Requirements ANF-KERN-101 to ANF-KERN-142
 * as the services name them, ANF-KERN-703 (modules work together only through declared interfaces; the
 * binding never builds an internal class) and ANF-KERN-709 (one owner per interface).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Internal\AccountCreator;
use TuurioId\Core\AccountLink\Internal\AreaScope;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkMail;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\AccountLink\Internal\SoleAdministratorNotice;
use TuurioId\Core\AccountLink\Internal\UnlinkEffects;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountNames;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\TransactionScope;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\RandomSource;
/**
 * Holds one instance of each account service, built once.
 *
 * The system binding builds it after the core's other services and passes {@see self::$signIn} and
 * {@see self::$renewed} to {@see \TuurioId\Core\Session\Api\SignIn}, {@see self::$signIn} to
 * {@see \TuurioId\Core\Session\Api\WebsiteSessions}, {@see self::$states} to
 * {@see SignInPaths} and {@see self::$events} to {@see \TuurioId\Core\Binding\Api\HostEvents}.
 *
 * Example:
 *
 * ```php
 * $services = new AccountServices($settings, $flows, $links, $administratorMail, ...);
 * $page = $services->waitingRoom->page($request);
 * ```
 */
final class AccountServices
{
    /**
     * The account settings.
     */
    public readonly \TuurioId\Core\AccountLink\Api\AccountSettings $settings;
    /**
     * The two address states.
     */
    public readonly \TuurioId\Core\AccountLink\Api\AddressStates $states;
    /**
     * Renewed sign-ins for a confirmation link opened in another browser (ANF-KERN-108).
     */
    public readonly \TuurioId\Core\AccountLink\Api\RenewedSignIns $renewed;
    /**
     * The waiting room.
     */
    public readonly \TuurioId\Core\AccountLink\Api\WaitingRoom $waitingRoom;
    /**
     * Confirmation links.
     */
    public readonly \TuurioId\Core\AccountLink\Api\ConfirmationLinks $confirmationLinks;
    /**
     * Reconciliation of addresses.
     */
    public readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email;
    /**
     * Handling of sign-ins for the session module.
     */
    public readonly \TuurioId\Core\AccountLink\Api\SignInAccounts $signIn;
    /**
     * The identifier of the website's tenant at Tuurio, set once (ANF-KERN-747); the guided setup
     * offers Tuurio's answer to it.
     */
    public readonly \TuurioId\Core\AccountLink\Api\TenantIdentity $tenants;
    /**
     * Registration in the forms of other extensions (ANF-KERN-144, ANF-KERN-145).
     */
    public readonly \TuurioId\Core\AccountLink\Api\FormRegistrations $formRegistrations;
    /**
     * Removing links and confirming addresses.
     */
    public readonly \TuurioId\Core\AccountLink\Api\Unlinking $unlinking;
    /**
     * The listener for the host's reports about accounts.
     */
    public readonly \TuurioId\Core\AccountLink\Api\AccountEvents $events;
    /**
     * The change of the tenant domain (UC-06).
     */
    public readonly \TuurioId\Core\AccountLink\Api\TenantDomainChange $tenantChange;
    /**
     * The overview of links.
     */
    public readonly \TuurioId\Core\AccountLink\Api\LinkOverview $overview;
    /**
     * The numbers for the diagnosis and the reports.
     */
    public readonly \TuurioId\Core\AccountLink\Api\LinkFigures $figures;
    /**
     * The sources of the account module's data for information and deletion (ANF-KERN-633).
     *
     * @var list<AccountPersonalData>
     */
    private readonly array $personalData;
    /**
     * The binding's link store.
     */
    private readonly LinkStore $store;
    /**
     * The binding's mailer.
     */
    private readonly Mailer $mailer;
    /**
     * The website.
     */
    private readonly SiteContext $site;
    /**
     * Builds every account service.
     *
     * @param CoreSettings        $core           The settings.
     * @param AuthorizationFlows  $flows          Flows to Tuurio.
     * @param AccountLinks        $links          The lookup of links.
     * @param AdministratorMail   $administrators E-mails to the administrators.
     * @param LinkStore           $store          The binding's link store.
     * @param AccountDirectory    $accounts       The website's accounts.
     * @param AccountProfile      $profiles       Addresses and names.
     * @param AccountPools        $pools          The account pools.
     * @param AccountProvisioning $provisioning   Account creation.
     * @param SiteAreas           $areas          The areas.
     * @param AreaMembership      $membership     Membership in the areas.
     * @param HostSessions        $sessions       The host's sessions.
     * @param ShortLivedStore     $shortLived     The short-lived store.
     * @param DurableStore        $durable        The durable store.
     * @param AuditLog            $auditLog       The log store.
     * @param SettingsSource      $source         The stored settings.
     * @param Mailer              $mailer         The binding's mailer.
     * @param SiteContext         $site           The website.
     * @param FormTokens          $formTokens     Protection values of forms.
     * @param CoreResponses       $responses      Builder of redirects.
     * @param RandomSource        $random         The secure random source.
     * @param Clock               $clock          The clock.
     * @param LoggerInterface     $logger         The binding's PSR-3 log.
     * @param CriticalOperationRegistry $registry The register of critical operations; the account
     *                                            services register their handlers in it
     *                                            (ANF-KERN-422).
     * @param CriticalOperations  $critical       The entrance of critical operations, built with that
     *                                            register.
     * @param SettingsWriter      $settingsWriter The one write path of the settings, for the new tenant
     *                                            domain.
     * @param ProviderDirectory   $provider       Discovery and keys of tenant domains.
     * @param TransactionScope|null $transactions The binding's database transaction, where its host
     *                                            offers one: a new account and its link are then
     *                                            created in it (ANF-T3-104); null keeps the undo by
     *                                            the core (ANF-KERN-142).
     * @param AccountNames|null     $names        The binding's naming of accounts, where it offers it: an
     *                                            account that still has the default name gets the name
     *                                            from Tuurio at a sign-in (ANF-KERN-143); null keeps
     *                                            every name as created.
     * @param EntryPoints|null      $entryPoints  The entry points the binding reports, or null: new
     *                                            accounts then follow the settings of the area
     *                                            (ANF-KERN-144).
     * @param HostAccountSessions|null $accountSessions Ends every session of an account, also the ones
     *                                            of the website's own sign-in: unlinking then ends
     *                                            them all (ANF-KERN-729); null for a binding that
     *                                            does not offer it yet.
     *
     * @throws \LogicException If a handler of the two account operations is registered already.
     */
    public function __construct(CoreSettings $core, AuthorizationFlows $flows, \TuurioId\Core\AccountLink\Api\AccountLinks $links, \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators, LinkStore $store, AccountDirectory $accounts, AccountProfile $profiles, AccountPools $pools, AccountProvisioning $provisioning, SiteAreas $areas, AreaMembership $membership, HostSessions $sessions, ShortLivedStore $shortLived, DurableStore $durable, AuditLog $auditLog, SettingsSource $source, Mailer $mailer, SiteContext $site, FormTokens $formTokens, CoreResponses $responses, RandomSource $random, Clock $clock, LoggerInterface $logger, CriticalOperationRegistry $registry, CriticalOperations $critical, SettingsWriter $settingsWriter, ProviderDirectory $provider, ?TransactionScope $transactions = null, ?AccountNames $names = null, ?EntryPoints $entryPoints = null, ?HostAccountSessions $accountSessions = null)
    {
        $this->store = $store;
        $this->mailer = $mailer;
        $this->site = $site;
        $audit = new AuditTrail($auditLog, $logger, $clock);
        $this->settings = new \TuurioId\Core\AccountLink\Api\AccountSettings($source, $entryPoints);
        $this->states = new \TuurioId\Core\AccountLink\Api\AddressStates($durable, $clock);
        $writer = new LinkWriter($store, $links, $accounts, $pools, new LinkMail($mailer, $site, $core, $provider), $audit, $logger, $this->states);
        $creator = new AccountCreator($provisioning, $pools, $areas, $this->settings, $writer, $administrators, $site, $audit, new LogoutMarks($shortLived), $clock, $transactions, $profiles);
        $this->renewed = new \TuurioId\Core\AccountLink\Api\RenewedSignIns($core, $flows, $sessions, $shortLived, $site, $responses, $random, $clock, $logger);
        $this->waitingRoom = new \TuurioId\Core\AccountLink\Api\WaitingRoom($durable, $shortLived, $this->settings, $accounts, $profiles, $store, $membership, $areas, $sessions, $formTokens, $critical, $responses, $administrators, $site, $creator, $writer, $audit, $clock);
        $this->confirmationLinks = new \TuurioId\Core\AccountLink\Api\ConfirmationLinks($durable, $profiles, $this->settings, $this->states, $core, $mailer, $site, $formTokens, $this->renewed, $writer, $random, $audit, $clock, $shortLived, $responses, $administrators);
        $this->email = new \TuurioId\Core\AccountLink\Api\EmailReconciliation($store, $profiles, $this->states, $durable, $writer, $mailer, $administrators, $site, $sessions, $formTokens, $critical, $responses, $audit, $clock, $logger);
        $this->formRegistrations = new \TuurioId\Core\AccountLink\Api\FormRegistrations($shortLived, $accounts, $this->settings, $this->states, $this->waitingRoom, $writer, $this->email, $audit, $clock);
        $this->tenants = new \TuurioId\Core\AccountLink\Api\TenantIdentity($settingsWriter, $core, $store, $accounts, $logger, $durable);
        $this->signIn = new \TuurioId\Core\AccountLink\Api\SignInAccounts($links, $accounts, $areas, $membership, $this->settings, $this->states, $this->waitingRoom, $this->confirmationLinks, $creator, $writer, $this->email, $administrators, $audit, $names, $this->formRegistrations, $this->tenants);
        // One definition and one e-mail for "only one linked administrator is left" (ANF-KERN-123).
        $sole = new SoleAdministratorNotice($links, $mailer, $site, $audit, $profiles, $administrators);
        $this->unlinking = new \TuurioId\Core\AccountLink\Api\Unlinking($store, $links, $accounts, $membership, $areas, $this->states, $core, $writer, $sessions, $site, $formTokens, $critical, $responses, new UnlinkEffects($store, $sessions, $this->states, $mailer, $site, $audit, $shortLived, $accountSessions, $sole), $audit, $profiles);
        $registry->registerCore(CriticalOperation::LinkOrUnlinkBackendAccount, new \TuurioId\Core\AccountLink\Api\BackendAccountOperations($this->waitingRoom, $this->unlinking));
        $registry->registerCore(CriticalOperation::ConfirmBackendEmail, $this->email);
        $this->tenantChange = new \TuurioId\Core\AccountLink\Api\TenantDomainChange($core, $settingsWriter, $provider, $flows, $critical, $store, $links, $accounts, $sessions, $this->confirmationLinks, $administrators, $mailer, $site, $formTokens, $responses, $audit, $clock);
        $registry->registerCore(CriticalOperation::ChangeTenantDomain, $this->tenantChange);
        $this->events = new \TuurioId\Core\AccountLink\Api\AccountEvents($store, $links, $accounts, $sessions, $this->states, $this->confirmationLinks, $this->unlinking, $this->email, $audit, $sole);
        $this->personalData = [new \TuurioId\Core\AccountLink\Api\AccountPersonalData(\TuurioId\Core\AccountLink\Api\AccountPersonalData::LINKS, $store, $durable, $sessions, $this->states, $audit, $shortLived), new \TuurioId\Core\AccountLink\Api\AccountPersonalData(\TuurioId\Core\AccountLink\Api\AccountPersonalData::WAITING_ROOM, $store, $durable, $sessions, $this->states, $audit, $shortLived), new \TuurioId\Core\AccountLink\Api\AccountPersonalData(\TuurioId\Core\AccountLink\Api\AccountPersonalData::LINK_REQUESTS, $store, $durable, $sessions, $this->states, $audit, $shortLived)];
        $this->overview = new \TuurioId\Core\AccountLink\Api\LinkOverview($store, $accounts, $this->states, $this->email, $sessions, $formTokens, $audit, new AreaScope($areas, $membership));
        $this->figures = new \TuurioId\Core\AccountLink\Api\LinkFigures($store, $accounts, $this->waitingRoom);
    }
    /**
     * Returns the sources of the account module's data on a person, for information and deletion.
     *
     * The binding passes them to {@see \TuurioId\Core\Binding\Api\PersonalDataRequests} together
     * with the sources of the other modules (ANF-KERN-633).
     *
     * @return list<AccountPersonalData> Links, waiting room and confirmation links.
     */
    public function personalDataSources(): array
    {
        return $this->personalData;
    }
    /**
     * Builds the answer to the host's "forgot password" with the binding's sign-in paths.
     *
     * @param SignInPaths $paths The sign-in paths, built with {@see self::$states}.
     *
     * @return ForgottenPassword The service.
     */
    public function forgottenPassword(SignInPaths $paths): \TuurioId\Core\AccountLink\Api\ForgottenPassword
    {
        return new \TuurioId\Core\AccountLink\Api\ForgottenPassword($paths, $this->states, $this->store, $this->mailer, $this->site);
    }
}

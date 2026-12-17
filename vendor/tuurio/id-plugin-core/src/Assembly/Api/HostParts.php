<?php

/**
 * What a system binding hands over so that the core can build its services.
 *
 * Use case UC-40. Requirement ANF-KERN-703: the core reaches its host only through the declared
 * interfaces of `Binding\Api`; this object names each of them once, with the optional connection
 * points of the README section "Connection points every system binding uses".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Assembly\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseFactoryInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Binding\Api\AccountNames;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\ClientAddressSource;
use TuurioId\Core\Binding\Api\ClientSecretProtection;
use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Binding\Api\HostAccountSessions;
use TuurioId\Core\Binding\Api\HostSessionReader;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\PeriodicTasks;
use TuurioId\Core\Binding\Api\PluginDataRemoval;
use TuurioId\Core\Binding\Api\PluginPages;
use TuurioId\Core\Binding\Api\RemovalDelay;
use TuurioId\Core\Binding\Api\ServerConfiguration;
use TuurioId\Core\Binding\Api\SessionsLeftCheck;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SignInBlock;
use TuurioId\Core\Binding\Api\SignInLandings;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Binding\Api\TlsCertificates;
use TuurioId\Core\Binding\Api\TransactionScope;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\Core\Diagnostics\Api\ResidualRisk;
use TuurioId\Core\Settings\Api\ExtensionReview;
use TuurioId\Core\Settings\Api\HostSettings;
use TuurioId\Core\Shared\Api\Clock;
/**
 * The parts of one system binding, each under the name of the interface it fills.
 *
 * The binding decides everything about its host here and nowhere else: which class answers each
 * interface, which decorator wraps it (for example `SessionEndingLinks` around the link store or
 * `SessionTickets` around the sessions, README "Connection points every system binding uses"), and
 * which optional point its host needs. One object of the binding that fills several interfaces is
 * passed once per interface; the core uses each part as given and wraps none of them a second time.
 *
 * Parameters without a default are decisions every binding makes, even where `null` is allowed:
 * `null` for {@see self::$accountSessions} keeps only the sessions begun through Tuurio ending, and
 * `null` for {@see self::$sessionsLeft} lets the removal of the plugin's data count no remaining
 * session of the host. Parameters with a default are connection points a host needs only in the
 * situation the README names; the default is the core's behaviour without them.
 */
final class HostParts
{
    /**
     * Names every part.
     *
     * @param Clock                       $clock               The clock of the core.
     * @param ShortLivedStore             $shortLived          Values with a lifetime: flows, tokens, locks, counters.
     * @param DurableStore                $durable             Values without a lifetime: states, approvals, notices.
     * @param AuditLog                    $auditLog            The binding's log table (ANF-KERN-631).
     * @param LinkStore                   $linkStore           The links, already wrapped as the binding decides.
     * @param HostSessions                $sessions            The host's sessions, already wrapped as the binding decides.
     * @param SettingsSource              $settings            The stored settings of the plugin.
     * @param ClientSecretSource          $secretSource        Reads the client secret.
     * @param ClientSecretProtection      $secretProtection    Protects a new client secret.
     * @param AccountDirectory            $accounts            Finds accounts and their state.
     * @param AccountProfile              $profiles            Reads the profile of an account.
     * @param AccountProvisioning         $newAccounts         Creates and changes accounts.
     * @param AccountPools                $pools               The pools and roles of accounts.
     * @param AccountLocks                $locks               Locks accounts that last.
     * @param SiteAreas                   $areas               The areas of the website.
     * @param AreaMembership              $membership          Who belongs to which area.
     * @param SiteContext                 $site                The current request's website.
     * @param SystemInfo                  $system              Facts about the host system.
     * @param ServerConfiguration         $serverConfiguration The server's configuration (emergency access).
     * @param PluginPages                 $pages               The addresses of the plugin's own pages.
     * @param Mailer                      $mailer              Sends the core's e-mails.
     * @param HttpServices                $http                The HTTP client and factories for calls to Tuurio.
     * @param ResponseFactoryInterface    $responseFactory     PSR-17 factory of the core's answers.
     * @param TlsCertificates             $certificates        Reads the certificate of the website.
     * @param PluginDataRemoval           $removal             Removes the plugin's data of the host.
     * @param string                      $framework           Name under which Tuurio's provisioning interface knows the system.
     * @param ExtensionReview             $extensionReview     The review of other extensions in the setup (ANF-KERN-636).
     * @param HostAccountSessions|null    $accountSessions     Ends every session of an account (ANF-KERN-729).
     * @param SessionsLeftCheck|null      $sessionsLeft        Counts the host's sessions left before a removal.
     * @param AccountNames|null           $names               The names of accounts, where the host has them.
     * @param SignInLandings|null         $landings            Where a sign-in lands, where the host decides it.
     * @param SignInBlock|null            $signInBlock         Blocks every sign-in through Tuurio while it holds (ANF-KERN-740).
     * @param EntryPoints|null            $entryPoints         The entry points of the website (ANF-KERN-144).
     * @param string|null                 $supportAddress      The support address of the plugin (ANF-KERN-711).
     * @param int                         $schedulerInterval   Seconds between two calls of the host's scheduler (ANF-KERN-730).
     * @param list<HostDiagnosisCheck>    $hostChecks          The system's checks, after the core's own (ANF-KERN-621).
     * @param \Closure|null               $readAsStored        Reads the settings as stored, for the takeover of earlier values (ANF-KERN-607).
     * @param TransactionScope|null       $transactions        Account and link in one transaction (ANF-KERN-145).
     * @param HostSettings|null           $hostSettings        Settings of the binding (ANF-KERN-734).
     * @param HostSessionReader|null      $sessionReader       Reads one session; adds the task for sessions past their time (ANF-KERN-731).
     * @param RemovalDelay|null           $removalDelay        A removal that has to wait (ANF-KERN-739).
     * @param ClientAddressSource|null    $clientAddresses     The visitor's address as the host knows it (ANF-KERN-430).
     * @param list<ResidualRisk>          $residualRisks       The system's residual risks, after the core's (ANF-KERN-634).
     * @param \Closure|null               $removalHandler      `fn(CoreAssembly): CriticalOperationHandler`, the handler of
     *                                                         "remove all data of the plugin" the binding puts in front of
     *                                                         {@see CoreAssembly::$pluginRemoval}; null registers that one
     *                                                         itself (ANF-KERN-422).
     */
    public function __construct(public readonly Clock $clock, public readonly ShortLivedStore $shortLived, public readonly DurableStore $durable, public readonly AuditLog $auditLog, public readonly LinkStore $linkStore, public readonly HostSessions $sessions, public readonly SettingsSource $settings, public readonly ClientSecretSource $secretSource, public readonly ClientSecretProtection $secretProtection, public readonly AccountDirectory $accounts, public readonly AccountProfile $profiles, public readonly AccountProvisioning $newAccounts, public readonly AccountPools $pools, public readonly AccountLocks $locks, public readonly SiteAreas $areas, public readonly AreaMembership $membership, public readonly SiteContext $site, public readonly SystemInfo $system, public readonly ServerConfiguration $serverConfiguration, public readonly PluginPages $pages, public readonly Mailer $mailer, public readonly HttpServices $http, public readonly ResponseFactoryInterface $responseFactory, public readonly TlsCertificates $certificates, public readonly PluginDataRemoval $removal, public readonly string $framework, public readonly ExtensionReview $extensionReview, public readonly ?HostAccountSessions $accountSessions, public readonly ?SessionsLeftCheck $sessionsLeft, public readonly ?AccountNames $names = null, public readonly ?SignInLandings $landings = null, public readonly ?SignInBlock $signInBlock = null, public readonly ?EntryPoints $entryPoints = null, public readonly ?string $supportAddress = null, public readonly int $schedulerInterval = PeriodicTasks::CALL_INTERVAL_SECONDS, public readonly array $hostChecks = [], public readonly ?\Closure $readAsStored = null, public readonly ?TransactionScope $transactions = null, public readonly ?HostSettings $hostSettings = null, public readonly ?HostSessionReader $sessionReader = null, public readonly ?RemovalDelay $removalDelay = null, public readonly ?ClientAddressSource $clientAddresses = null, public readonly array $residualRisks = [], public readonly ?\Closure $removalHandler = null)
    {
    }
}

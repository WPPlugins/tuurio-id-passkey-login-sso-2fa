<?php

/**
 * The binding's implementations of the core's interfaces, gathered in one place.
 *
 * Use case UC-40; requirement ANF-KERN-703 (the core reaches WordPress only through its declared
 * binding interfaces). {@see CoreServices} builds the core from these parts; tests build the same
 * parts with a test clock or another HTTP client.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Nyholm\Psr7\Factory\Psr17Factory;
use TuurioIdVendor\Psr\Http\Client\ClientInterface;
use TuurioId\Core\Binding\Api\AccountLocks;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\AccountProvisioning;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\PluginDataRemoval;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\TlsCertificates;
use TuurioId\Core\Session\Api\SessionEndingLinks;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Holds one implementation per interface of the core's binding.
 *
 * The classes that implement several interfaces at once ({@see Accounts}, {@see Areas},
 * {@see System}, {@see ClientSecret}) are typed by their class, every other part by its interface.
 */
final class Parts
{
    /**
     * Gathers the parts.
     *
     * @param Clock                $clock          The core's clock.
     * @param ShortLivedStore      $short_lived    Entries with a lifetime of minutes.
     * @param DurableStore         $durable        Entries that stay until deleted or expired.
     * @param AuditLog             $audit_log      The plugin's log table.
     * @param LinkStore            $link_store     The links between website and Tuurio accounts.
     * @param HostSessions         $sessions       Sessions of WordPress.
     * @param SettingsSource       $settings       The plugin's settings.
     * @param ClientSecret         $client_secret  Protection and reading of the client secret.
     * @param Accounts             $accounts       Accounts of WordPress: state and profile.
     * @param AccountProvisioning  $new_accounts   Creating accounts.
     * @param AccountPools         $roles          Pools and roles.
     * @param AccountLocks         $locks          Locking accounts.
     * @param Areas                $areas          Sites of the installation and membership.
     * @param SiteContext          $site           Addresses of the current site.
     * @param System               $system         Versions, configuration constants and pages.
     * @param Mailer               $mailer         E-mail through WordPress.
     * @param ClientInterface      $http_client    HTTP through WordPress.
     * @param TlsCertificates      $certificates   Inspection of Tuurio's certificate.
     * @param PluginDataRemoval    $removal        Removal of every piece of the plugin's data.
     * @param ClientInterface|null $provisioning_http_client HTTP through WordPress for the guided
     *                                                       setup, with its longer time limit; null
     *                                                       to use `$http_client`.
     */
    public function __construct(public readonly Clock $clock, public readonly ShortLivedStore $short_lived, public readonly DurableStore $durable, public readonly AuditLog $audit_log, public readonly LinkStore $link_store, public readonly HostSessions $sessions, public readonly SettingsSource $settings, public readonly \TuurioId\WordPress\ClientSecret $client_secret, public readonly \TuurioId\WordPress\Accounts $accounts, public readonly AccountProvisioning $new_accounts, public readonly AccountPools $roles, public readonly AccountLocks $locks, public readonly \TuurioId\WordPress\Areas $areas, public readonly SiteContext $site, public readonly \TuurioId\WordPress\System $system, public readonly Mailer $mailer, public readonly ClientInterface $http_client, public readonly TlsCertificates $certificates, public readonly PluginDataRemoval $removal, public readonly ?ClientInterface $provisioning_http_client = null)
    {
    }
    /**
     * Builds the parts that work on this WordPress installation.
     *
     * @param Clock             $clock         The core's clock.
     * @param ClientSecret|null $client_secret The client secret's protection, or null for the one the
     *                                         constants of `wp-config.php` give (ANF-WP-404).
     *
     * @return self The parts.
     */
    public static function from_wordpress(Clock $clock, ?\TuurioId\WordPress\ClientSecret $client_secret = null): self
    {
        $psr17 = new Psr17Factory();
        $sessions = new \TuurioId\WordPress\SessionTable($clock);
        // The core ends every session of an account whenever its link is stored, at the one place every
        // way of linking passes (ANF-KERN-729).
        $links = new SessionEndingLinks(new \TuurioId\WordPress\LinkTable($clock), $sessions, new \TuurioId\WordPress\AccountSessions());
        return new self($clock, new \TuurioId\WordPress\ShortLivedTable($clock), new \TuurioId\WordPress\DurableTable($clock), new \TuurioId\WordPress\AuditTable(), $links, $sessions, new \TuurioId\WordPress\Settings(), $client_secret ?? \TuurioId\WordPress\ClientSecret::from_constants(), new \TuurioId\WordPress\Accounts(), new \TuurioId\WordPress\NewAccounts(), new \TuurioId\WordPress\Roles(), new \TuurioId\WordPress\AccountLock(), new \TuurioId\WordPress\Areas(), new \TuurioId\WordPress\Site(), new \TuurioId\WordPress\System(), new \TuurioId\WordPress\Mail(), new \TuurioId\WordPress\HttpClient($psr17, $psr17), new \TuurioId\WordPress\Certificates(), new \TuurioId\WordPress\DataRemoval(), new \TuurioId\WordPress\HttpClient($psr17, $psr17, \TuurioId\WordPress\HttpClient::PROVISIONING_TIMEOUT));
    }
}

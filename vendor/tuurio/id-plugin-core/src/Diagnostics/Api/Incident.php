<?php

/**
 * The disruptions that stop every sign-in through Tuurio, and how the administrators hear of them.
 *
 * Use cases UC-30 (step 4, errors F1 to F3), UC-31 (step 3), UC-32 (error F1) and UC-03 (step 5,
 * D11, D12). Requirements ANF-KERN-505 (the list of disruptions; per cause one sentence, the next
 * step and a link to Tuurio's status page and support or to the tenant's administration),
 * ANF-KERN-506 (user limit), ANF-KERN-507 (an outdated list of trusted authorities on the server names
 * the host), ANF-KERN-508 (clock of the server), ANF-KERN-509 (Tuurio's key does not fit) and
 * ANF-KERN-623 (Tuurio rejects the website's access data).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names each disruption and the texts of its e-mail.
 *
 * Every disruption leads to one of three places for its next step: Tuurio's status page and support
 * (Tuurio is disrupted), the administration of the tenant (something there must change), or the host
 * of the website (the server itself is the cause). A link to the tenant's administration exists only
 * with the address Tuurio gave in the guided setup (ANF-KERN-505), so those disruptions have a text
 * with and one without the link.
 */
enum Incident : string
{
    /**
     * Tuurio's status page, as Tuurio's service level agreement names it (TUU-078).
     */
    public const STATUS_PAGE = 'https://stats.uptimerobot.com/Aj09EzmVyY';
    /**
     * The support address the core names when the binding passes none: the one address that belongs to
     * no single plugin (ANF-KERN-741). The address of a plugin is defined by its binding and handed to
     * the core (ANF-KERN-711); the core holds no other address.
     */
    public const FALLBACK_SUPPORT_ADDRESS = 'pluginsupport@tuurio.com';
    /**
     * Form of a support address the core takes from a binding: one `@`, no blank, no control character,
     * at most 254 characters.
     */
    private const ADDRESS_PATTERN = '/^(?=.{6,254}$)[A-Za-z0-9._%+-]{1,64}@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+$/D';
    /**
     * Returns the support address to name: the binding's, or the fallback.
     *
     * Use cases UC-30 step 4 and UC-03. A value that is no e-mail address, for example one with a line
     * break that would add a header line to an e-mail, is not named; the fallback is.
     *
     * @param string|null $ofThePlugin The support address of the plugin as its binding defines it, or
     *                                 null if it passes none.
     *
     * @return string The address to name in e-mails and help texts.
     */
    public static function supportAddress(?string $ofThePlugin): string
    {
        return $ofThePlugin !== null && preg_match(self::ADDRESS_PATTERN, $ofThePlugin) === 1 ? $ofThePlugin : self::FALLBACK_SUPPORT_ADDRESS;
    }
    /**
     * Tuurio cannot be reached, or answers only with server errors.
     */
    case TuurioUnreachable = 'tuurio_unreachable';
    /**
     * The certificate of Tuurio does not verify, although the server's list of trusted authorities is
     * current.
     */
    case CertificateInvalid = 'certificate_invalid';
    /**
     * The certificate of Tuurio verifies only with a current list of trusted authorities: the list on
     * the server is outdated (ANF-KERN-507).
     */
    case ServerTrustOutdated = 'server_trust_outdated';
    /**
     * The tenant's discovery cannot be used: no document, another issuer, or addresses that are not
     * `https://`.
     */
    case DiscoveryUnusable = 'discovery_unusable';
    /**
     * The tenant's key set cannot be loaded or holds no accepted key.
     */
    case KeySetUnusable = 'key_set_unusable';
    /**
     * ID tokens keep naming a key the key set does not hold, also after reloading it (ANF-KERN-509).
     */
    case KeyMismatch = 'key_mismatch';
    /**
     * The addresses registered at Tuurio no longer fit the website's domain (D11).
     */
    case AddressesChanged = 'addresses_changed';
    /**
     * Tuurio rejects the website's access data with `invalid_client` (D12, ANF-KERN-623).
     */
    case CredentialsRejected = 'credentials_rejected';
    /**
     * Tuurio refused a code with `access_denied`, possibly because of the user limit (ANF-KERN-506).
     */
    case UserLimit = 'user_limit';
    /**
     * Tuurio refuses a scope the client of the website does not have, with `invalid_scope`, for example
     * `profile` (ANF-KERN-505, ANF-KERN-301).
     */
    case ScopeRefused = 'scope_refused';
    /**
     * The clock of the server deviates from Tuurio's by more than the tolerance (ANF-KERN-508).
     */
    case ClockSkew = 'clock_skew';
    /**
     * The stored client secret can no longer be decrypted (D12, ANF-KERN-623).
     */
    case SecretUnreadable = 'secret_unreadable';
    /**
     * Logout notifications from Tuurio probably do not reach the website (D4, ANF-KERN-623,
     * ANF-KERN-632).
     */
    case LogoutUnreachable = 'logout_unreachable';
    /**
     * A code of the emergency access is set in the server's configuration (D6, ANF-KERN-623).
     */
    case EmergencyAccessOpen = 'emergency_access_open';
    /**
     * Tells where the next step of this disruption is done.
     *
     * @return string `tuurio` for Tuurio's status page and support, `tenant` for the administration of
     *                the tenant, `host` for the host of the website, `website` for the plugin's own
     *                settings or the server's configuration; only the first two have links.
     */
    public function nextStepAt(): string
    {
        return match ($this) {
            self::TuurioUnreachable, self::CertificateInvalid, self::DiscoveryUnusable, self::KeySetUnusable, self::KeyMismatch => 'tuurio',
            self::AddressesChanged, self::CredentialsRejected, self::UserLimit, self::ScopeRefused => 'tenant',
            self::ServerTrustOutdated, self::ClockSkew, self::LogoutUnreachable => 'host',
            self::SecretUnreadable, self::EmergencyAccessOpen => 'website',
        };
    }
    /**
     * Returns the text of the first e-mail and of the reminder.
     *
     * @param bool $withTenantLink True if the address of the tenant's administration from the guided
     *                             setup is known; only disruptions handled there have a text with it.
     *
     * @return UserMessage The text: cause in one sentence, the next step and, as placeholders, the
     *                     links.
     */
    public function body(bool $withTenantLink): UserMessage
    {
        return match ($this) {
            self::TuurioUnreachable => UserMessage::IncidentUnreachable,
            self::CertificateInvalid => UserMessage::IncidentCertificateInvalid,
            self::ServerTrustOutdated => UserMessage::IncidentServerTrustOutdated,
            self::DiscoveryUnusable => UserMessage::IncidentDiscoveryUnusable,
            self::KeySetUnusable => UserMessage::IncidentKeySetUnusable,
            self::KeyMismatch => UserMessage::IncidentKeyMismatch,
            self::AddressesChanged => $withTenantLink ? UserMessage::IncidentAddressesChangedLink : UserMessage::IncidentAddressesChanged,
            self::CredentialsRejected => $withTenantLink ? UserMessage::IncidentCredentialsRejectedLink : UserMessage::IncidentCredentialsRejected,
            self::UserLimit => $withTenantLink ? UserMessage::IncidentUserLimitLink : UserMessage::IncidentUserLimit,
            self::ScopeRefused => $withTenantLink ? UserMessage::IncidentScopeRefusedLink : UserMessage::IncidentScopeRefused,
            self::ClockSkew => UserMessage::IncidentClockSkew,
            self::SecretUnreadable => UserMessage::IncidentSecretUnreadable,
            self::LogoutUnreachable => UserMessage::IncidentLogoutUnreachable,
            self::EmergencyAccessOpen => UserMessage::IncidentEmergencyAccessOpen,
        };
    }
}

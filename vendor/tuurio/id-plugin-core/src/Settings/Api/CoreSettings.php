<?php

/**
 * The plugin settings the core needs, validated and with their safe defaults.
 *
 * Use cases UC-12, UC-08 and UC-01. Requirements ANF-KERN-206 (session limits are defaults that an
 * admin can shorten but not extend), ANF-KERN-307, ANF-KERN-401, ANF-KERN-402 and ANF-KERN-404 (own
 * password sign-in for accounts without a link), ANF-KERN-426 (the ticked points of the checklist to
 * secure the access), ANF-KERN-430 (trusted upstream servers), ANF-KERN-601 (the consent),
 * ANF-KERN-603 (connected only after the check of exactly the stored access data), ANF-KERN-431 (the
 * client secret only in its protected form) and ANF-KERN-607.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Reads the stored settings fresh on every call and turns them into checked values.
 *
 * A stored value of the wrong type or outside its range counts as not stored, so its safe default
 * applies; a session limit above its default counts as the default, because a website may shorten
 * the limits only (ANF-KERN-206). Limits are therefore computed at every check from today's
 * settings, and a shortened limit applies to running sessions at once (ANF-KERN-608).
 */
final class CoreSettings
{
    /**
     * Setting: the tenant domain.
     */
    public const TENANT_DOMAIN = 'tenant_domain';
    /**
     * Setting: the client ID.
     */
    public const CLIENT_ID = 'client_id';
    /**
     * Setting: whether accounts without a link may sign in with the website's own password.
     */
    public const PASSWORD_LOGIN_FOR_UNLINKED = 'password_login_for_unlinked';
    /**
     * Setting: maximum session duration in seconds for accounts without backend access.
     */
    public const MAX_SECONDS_WITHOUT_BACKEND = 'session_max_seconds_without_backend';
    /**
     * Setting: inactivity limit in seconds for accounts without backend access.
     */
    public const IDLE_SECONDS_WITHOUT_BACKEND = 'session_idle_seconds_without_backend';
    /**
     * Setting: maximum session duration in seconds for accounts with backend access.
     */
    public const MAX_SECONDS_WITH_BACKEND = 'session_max_seconds_with_backend';
    /**
     * Setting: inactivity limit in seconds for accounts with backend access.
     */
    public const IDLE_SECONDS_WITH_BACKEND = 'session_idle_seconds_with_backend';
    /**
     * Setting: addresses of trusted upstream servers (proxies), as a list of IP addresses.
     */
    public const TRUSTED_PROXIES = 'trusted_proxies';
    /**
     * Setting: when the point "strengthen the sign-in at Tuurio" of the checklist was ticked.
     */
    public const HARDENING_SIGN_IN = 'hardening_sign_in';
    /**
     * Setting: when the point "set up recovery at Tuurio" of the checklist was ticked.
     */
    public const HARDENING_RECOVERY = 'hardening_recovery';
    /**
     * Setting: when the point "know the emergency access" of the checklist was ticked.
     */
    public const HARDENING_EMERGENCY_ACCESS = 'hardening_emergency_access';
    /**
     * A setting of earlier versions: when the point "set up a second administrator" of the checklist
     * was ticked. The point is no longer ticked (ANF-KERN-426 (d)); the name stays known only so that
     * the update can remove the stored value through the one write path
     * (`Protection\Api\AdministratorsUpdate`, ANF-KERN-627).
     */
    public const LEGACY_HARDENING_SECOND_ADMIN = 'hardening_second_admin';
    /**
     * Setting: when an administrator agreed that the website connects to Tuurio (ANF-KERN-601).
     */
    public const CONSENT_AT = 'consent_at';
    /**
     * Setting: the identifier of the account that agreed.
     */
    public const CONSENT_ACCOUNT = 'consent_account';
    /**
     * Setting: the account pool of the account that agreed.
     */
    public const CONSENT_POOL = 'consent_pool';
    /**
     * Setting: the client secret in the protected form of the system binding, never in plain text
     * (ANF-KERN-431).
     */
    public const CLIENT_SECRET = 'client_secret';
    /**
     * Setting: the identifier of the access data stored last; every storing of access data gets a new
     * one.
     */
    public const SETUP_ID = 'setup_id';
    /**
     * Setting: the {@see self::SETUP_ID} whose access data passed the check of the connection last
     * (ANF-KERN-603).
     */
    public const CONNECTION_CHECKED = 'connection_checked';
    /**
     * Setting of the area: connect accounts without backend access automatically (ANF-KERN-607).
     */
    public const AUTO_LINK = 'auto_link_unlinked';
    /**
     * Setting of the area: create new accounts automatically (ANF-KERN-607, ANF-KERN-139).
     */
    public const AUTO_CREATE = 'auto_create_accounts';
    /**
     * Setting of the area: the role of new accounts, only one without backend access (ANF-KERN-607).
     */
    public const DEFAULT_ROLE = 'default_role';
    /**
     * Setting of an entry point: admit new accounts from it at once (true) or put them into the waiting
     * room (false), stored by `area|entry` (ANF-KERN-144, ANF-KERN-607).
     */
    public const ENTRY_AUTO_CREATE = 'entry_auto_create_accounts';
    /**
     * Setting of an entry point: the role of the accounts the core creates from it, only one without
     * backend access, stored by `area|entry` (ANF-KERN-144, ANF-KERN-607).
     */
    public const ENTRY_DEFAULT_ROLE = 'entry_default_role';
    /**
     * Setting of the installation: the four-eyes approval (ANF-KERN-607, ANF-KERN-423).
     */
    public const FOUR_EYES = 'four_eyes_approval';
    /**
     * Setting of the installation: the limit of new waiting-room entries per hour (ANF-KERN-607,
     * ANF-KERN-115).
     */
    public const WAITING_ROOM_LIMIT = 'waiting_room_hourly_limit';
    /**
     * Setting of the area: the contact for users who get stuck (ANF-KERN-607).
     */
    public const CONTACT = 'support_contact';
    /**
     * Setting of the area: the website's name in the head of the e-mails; empty for the name in the
     * system (ANF-KERN-607, ANF-KERN-616).
     */
    public const MAIL_SITE_NAME = 'mail_site_name';
    /**
     * Setting of the area: the image of the installation embedded as logo in the e-mails, by the
     * binding's identifier of the file; empty for none (ANF-KERN-616).
     */
    public const MAIL_LOGO = 'mail_logo';
    /**
     * Setting of the area: the accent colour of the e-mails as `#rrggbb`; empty for the neutral one
     * (ANF-KERN-616).
     */
    public const MAIL_COLOR = 'mail_color';
    /**
     * Setting of the area: the footer of the e-mails, plain text up to 300 characters; empty for the
     * default sentence (ANF-KERN-616).
     */
    public const MAIL_FOOTER = 'mail_footer';
    /**
     * Setting: true if, at the first setup, the website had no account besides the administrator who
     * set it up; then the own password sign-in for accounts without a link is to be switched off once
     * that administrator's account is linked (ANF-KERN-607 (1), UC-01 step 8, UC-08 step 4).
     */
    public const PASSWORD_LOGIN_PRESET_OFF = 'password_login_preset_off';
    /**
     * Setting: the client ID in Tuurio's proof of the registration after a guided setup
     * (ANF-KERN-602 (e), ANF-KERN-621 D11); absent after a setup by hand.
     */
    public const REGISTERED_CLIENT_ID = 'registered_client_id';
    /**
     * Setting: the login return addresses in Tuurio's proof of the registration, a list.
     */
    public const REGISTERED_REDIRECT_URIS = 'registered_redirect_uris';
    /**
     * Setting: the logout return addresses in Tuurio's proof of the registration, a list.
     */
    public const REGISTERED_POST_LOGOUT_URIS = 'registered_post_logout_uris';
    /**
     * Setting: the logout notification address in Tuurio's proof of the registration, if it names one.
     */
    public const REGISTERED_BACK_CHANNEL_URI = 'registered_back_channel_logout_uri';
    /**
     * Setting: the address of the tenant's administration Tuurio named in the guided setup
     * (ANF-KERN-602 (e), ANF-KERN-505, ANF-KERN-629); never derived.
     */
    public const TENANT_ADMIN_URL = 'tenant_admin_url';
    /**
     * Setting: the name of the tenant's plan Tuurio named in the guided setup (ANF-KERN-605).
     */
    public const TENANT_PLAN = 'tenant_plan';
    /**
     * The settings a setup leaves besides the access data: every new access data replace them or
     * remove them in the same write (ANF-KERN-602, supplement N2).
     */
    public const REGISTRATION_FIELDS = [self::REGISTERED_CLIENT_ID, self::REGISTERED_REDIRECT_URIS, self::REGISTERED_POST_LOGOUT_URIS, self::REGISTERED_BACK_CHANNEL_URI, self::TENANT_ADMIN_URL, self::TENANT_PLAN];
    /**
     * Form of a stored address from Tuurio: `https://`, printable ASCII, at most 2 048 characters.
     */
    public const URL_PATTERN = '#^https://[\x21-\x7E]{1,2040}$#D';
    /**
     * Form of a client ID: 1 to 255 visible ASCII characters.
     */
    public const CLIENT_ID_PATTERN = '/^[\x21-\x7E]{1,255}$/D';
    /**
     * Form of a protected client secret: 1 to 4096 visible ASCII characters.
     */
    public const PROTECTED_SECRET_PATTERN = '/^[\x21-\x7E]{1,4096}$/D';
    /**
     * Form of a {@see self::SETUP_ID}: 32 lower-case hexadecimal digits.
     */
    public const SETUP_ID_PATTERN = '/^[0-9a-f]{32}$/D';
    /**
     * Form of a stored text such as an account identifier: 1 to 255 bytes of UTF-8 without control
     * characters.
     */
    public const TEXT_PATTERN = '/^[^\x00-\x1F\x7F]{1,255}$/Du';
    /**
     * Default maximum duration without backend access: 30 days (NIST SP 800-63B-4 level 1).
     */
    public const DEFAULT_MAX_WITHOUT_BACKEND = 2592000;
    /**
     * Default maximum duration with backend access: 24 hours (NIST SP 800-63B-4 level 2).
     */
    public const DEFAULT_MAX_WITH_BACKEND = 86400;
    /**
     * Default inactivity limit with backend access: 1 hour; without backend access there is none.
     */
    public const DEFAULT_IDLE_WITH_BACKEND = 3600;
    /**
     * Interval of the check at Tuurio without backend access: 24 hours (OP-18, variant A).
     */
    public const CHECK_INTERVAL_WITHOUT_BACKEND = 86400;
    /**
     * Interval of the check at Tuurio with backend access: 1 hour (OP-18, variant A).
     */
    public const CHECK_INTERVAL_WITH_BACKEND = 3600;
    /**
     * Creates the settings reader.
     *
     * @param SettingsSource $source The stored settings.
     */
    public function __construct(private readonly SettingsSource $source)
    {
    }
    /**
     * Returns the connection to Tuurio.
     *
     * @return Connection|null The connection, or null if tenant domain or client ID are missing or
     *                         invalid; then no sign-in starts.
     */
    public function connection(): ?\TuurioId\Core\Settings\Api\Connection
    {
        return self::connectionIn($this->source->read());
    }
    /**
     * Reads the connection from stored settings; the one definition for {@see self::connection()}
     * and for the setup, which reads and writes within one operation of the write path.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return Connection|null The connection, or null if tenant domain or client ID are missing or
     *                         invalid.
     */
    public static function connectionIn(array $stored): ?\TuurioId\Core\Settings\Api\Connection
    {
        $domain = $stored[self::TENANT_DOMAIN] ?? null;
        $clientId = $stored[self::CLIENT_ID] ?? null;
        if (!is_string($domain) || !is_string($clientId) || preg_match(self::CLIENT_ID_PATTERN, $clientId) !== 1) {
            return null;
        }
        try {
            return new \TuurioId\Core\Settings\Api\Connection(Issuer::fromString($domain), $clientId);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns how far the setup is.
     *
     * @return SetupState The state after the settings as stored now ({@see self::setupStateIn()}).
     */
    public function setupState(): \TuurioId\Core\Settings\Api\SetupState
    {
        return self::setupStateIn($this->source->read());
    }
    /**
     * Reads from stored settings how far the setup is; the one definition of "connected" in the core
     * (ANF-KERN-603).
     *
     * The website is connected when an administrator agreed, tenant domain, client ID, protected
     * client secret and the identifier of these access data are stored, and the check of the
     * connection passed for exactly these access data. A stored value of the wrong type or form counts
     * as not stored.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return SetupState The state.
     */
    public static function setupStateIn(array $stored): \TuurioId\Core\Settings\Api\SetupState
    {
        if (!self::consentGivenIn($stored)) {
            return \TuurioId\Core\Settings\Api\SetupState::ConsentMissing;
        }
        $setupId = self::setupIdIn($stored);
        if ($setupId === null || self::connectionIn($stored) === null || self::matching($stored, self::CLIENT_SECRET, self::PROTECTED_SECRET_PATTERN) === null) {
            return \TuurioId\Core\Settings\Api\SetupState::AccessDataMissing;
        }
        return self::matching($stored, self::CONNECTION_CHECKED, self::SETUP_ID_PATTERN) === $setupId ? \TuurioId\Core\Settings\Api\SetupState::Connected : \TuurioId\Core\Settings\Api\SetupState::CheckOpen;
    }
    /**
     * Tells from stored settings whether an administrator agreed that the website connects to Tuurio.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True if a time of the consent above zero is stored (ANF-KERN-601).
     */
    public static function consentGivenIn(array $stored): bool
    {
        $consent = $stored[self::CONSENT_AT] ?? null;
        return is_int($consent) && $consent > 0;
    }
    /**
     * Tells whether an administrator agreed that the website connects to Tuurio.
     *
     * @return bool True after the consent ({@see self::consentGivenIn()}).
     */
    public function consentGiven(): bool
    {
        return self::consentGivenIn($this->source->read());
    }
    /**
     * Returns the identifier of the access data stored last.
     *
     * @return string|null The identifier, or null if none is stored.
     */
    public function setupId(): ?string
    {
        return self::setupIdIn($this->source->read());
    }
    /**
     * Reads the identifier of the access data stored last from stored settings.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The identifier, or null if none of its form is stored.
     */
    public static function setupIdIn(array $stored): ?string
    {
        return self::matching($stored, self::SETUP_ID, self::SETUP_ID_PATTERN);
    }
    /**
     * Tells whether the website was connected once: a check of the connection passed for some stored
     * access data.
     *
     * Use case UC-01, error F8 (ANF-KERN-602): from then on, new access data must belong to the same
     * tenant domain; before, the administrator may correct the tenant domain freely.
     *
     * @return bool True if the identifier of a passed check is stored.
     */
    public function wasConnected(): bool
    {
        return self::wasConnectedIn($this->source->read());
    }
    /**
     * Tells whether given stored settings show a website that was connected once.
     *
     * The one definition behind {@see self::wasConnected()}, for a decision that must rest on one
     * reading of the settings.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True if the identifier of a passed check is stored.
     */
    public static function wasConnectedIn(array $stored): bool
    {
        return self::matching($stored, self::CONNECTION_CHECKED, self::SETUP_ID_PATTERN) !== null;
    }
    /**
     * Tells whether the tenant domain of given stored settings is fixed.
     *
     * Use case UC-01, error F8 (ANF-KERN-602): the account links of a website that was connected once
     * hold the tenant domain as their issuer, so new access data must belong to the same tenant
     * domain. The one definition for the refusal of other access data and for the setup page that
     * shows the tenant domain without a field.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True if a connection is stored and the website was connected once.
     */
    public static function tenantFixedIn(array $stored): bool
    {
        return self::connectionIn($stored) !== null && self::wasConnectedIn($stored);
    }
    /**
     * Returns Tuurio's proof of the registration from given stored settings.
     *
     * Use case UC-01, steps 3 and 4 (ANF-KERN-602 (e), (7)): kept for the diagnosis D11 (ANF-KERN-621);
     * after the setup by hand the addresses the plugin showed, without a client ID.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return Registration|null The addresses, or null if none are stored or a part is damaged.
     */
    public static function registrationIn(array $stored): ?\TuurioId\Core\Settings\Api\Registration
    {
        $clientId = self::matching($stored, self::REGISTERED_CLIENT_ID, self::CLIENT_ID_PATTERN);
        $redirects = self::urls($stored[self::REGISTERED_REDIRECT_URIS] ?? null);
        $postLogout = self::urls($stored[self::REGISTERED_POST_LOGOUT_URIS] ?? null);
        $backChannel = $stored[self::REGISTERED_BACK_CHANNEL_URI] ?? null;
        if ($clientId === null && isset($stored[self::REGISTERED_CLIENT_ID]) || $redirects === null || $postLogout === null || $backChannel !== null && self::matching($stored, self::REGISTERED_BACK_CHANNEL_URI, self::URL_PATTERN) === null) {
            return null;
        }
        return new \TuurioId\Core\Settings\Api\Registration($clientId, $redirects, $postLogout, is_string($backChannel) ? $backChannel : null, self::tenantAdminUrlIn($stored));
    }
    /**
     * Tells whether the first setup preset the own password sign-in to "off".
     *
     * Use case UC-01, step 8 (ANF-KERN-607 (1)): the module that links the administrator's own account
     * applies the preset after linking it (UC-08 step 4) and then removes this setting.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True only if the setting is stored as true.
     */
    public static function passwordLoginPresetOffIn(array $stored): bool
    {
        return ($stored[self::PASSWORD_LOGIN_PRESET_OFF] ?? null) === \true;
    }
    /**
     * Returns the address of the tenant's administration Tuurio named in the guided setup.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The address, or null if none is stored (ANF-KERN-505: never derived).
     */
    public static function tenantAdminUrlIn(array $stored): ?string
    {
        return self::matching($stored, self::TENANT_ADMIN_URL, self::URL_PATTERN);
    }
    /**
     * Returns the address of the tenant's administration that a link may name.
     *
     * Use cases UC-05 step 6, UC-31 step 3 (ANF-KERN-505, ANF-KERN-629): the one definition for every
     * link to the tenant's administration. Only the address Tuurio named in the guided setup counts, and
     * only while the tenant domain is still the one it lies on; after a setup by hand, without such an
     * address or once the tenant domain changed, the administration is named without a link.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The `https://` address, or null if no link may be formed.
     */
    public static function tenantAdministrationIn(array $stored): ?string
    {
        $url = self::setupIdIn($stored) === null || self::registrationIn($stored)?->fromTuurio() !== \true ? null : self::tenantAdminUrlIn($stored);
        $issuer = self::connectionIn($stored)?->issuer;
        return $url !== null && $issuer !== null && str_starts_with($url, rtrim($issuer->value, '/') . '/') ? $url : null;
    }
    /**
     * Returns the name of the tenant's plan Tuurio named in the guided setup.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The name, or null if none is stored.
     */
    public static function tenantPlanIn(array $stored): ?string
    {
        return self::matching($stored, self::TENANT_PLAN, self::TEXT_PATTERN);
    }
    /**
     * Returns the value of a setting of the catalog from given stored settings.
     *
     * Use case UC-02 (ANF-KERN-607, ANF-KERN-138): the one way every module reads a setting of the
     * settings page. A setting of the area is stored as one value for every area or as a map from the
     * area to its value; an area without an entry, and a value that is not of the setting's form, count
     * as not set, so the safe default of {@see SettingsCatalog} applies.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting's name, one of {@see SettingsCatalog::all()}.
     * @param string|null          $area   The area, for a setting of the area; ignored for one of the
     *                                     installation.
     *
     * @return mixed The value, or the default.
     *
     * @throws \InvalidArgumentException If the catalog has no such setting, or a setting of the area is
     *                                   read without an area.
     */
    public static function valueIn(array $stored, string $name, ?string $area = null): mixed
    {
        $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name) ?? throw new \InvalidArgumentException('Unknown setting');
        $value = $stored[$name] ?? null;
        if ($setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::AREA) {
            if ($area === null) {
                throw new \InvalidArgumentException('A setting of the area needs an area');
            }
            // Every array of a setting of the area is a map; PHP finds the key '1' as 1 too.
            if (is_array($value)) {
                $value = $value[$area] ?? null;
            }
            if (is_array($value)) {
                return $setting->default;
            }
        }
        return $value !== null && $setting->accepts($value) ? $value : $setting->default;
    }
    /**
     * Returns the default role of new accounts of a pool in an area.
     *
     * Use case UC-02 (ANF-KERN-607 (2), ANF-KERN-139): stored as a map from `area|pool` or `pool` to the
     * role, `area|pool` first, or as one role for every area and pool.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $area   The area.
     * @param string               $pool   The pool of the new account.
     *
     * @return string|null The role, or null if none is set; then no account is created automatically.
     */
    public static function defaultRoleIn(array $stored, string $area, string $pool): ?string
    {
        $value = $stored[self::DEFAULT_ROLE] ?? null;
        if (is_array($value)) {
            $value = $value[$area . '|' . $pool] ?? $value[$pool] ?? null;
        }
        return is_string($value) && preg_match(self::TEXT_PATTERN, $value) === 1 ? $value : null;
    }
    /**
     * Returns the stored value of a setting of an entry point in an area.
     *
     * Use case UC-10 step 5 (ANF-KERN-144, ANF-KERN-607): only the value stored for exactly this area and
     * this entry point counts; a missing or malformed value returns null, and the caller then follows the
     * preset of the entry point and after it the setting of the area.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   {@see self::ENTRY_AUTO_CREATE} or {@see self::ENTRY_DEFAULT_ROLE}.
     * @param string               $area   The area.
     * @param string               $entry  The entry point's identifier.
     *
     * @return mixed The stored value, or null if none of the setting's form is stored.
     *
     * @throws \InvalidArgumentException If the setting is no setting of an entry point.
     */
    public static function entryValueIn(array $stored, string $name, string $area, string $entry): mixed
    {
        $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name);
        if ($setting === null || !$setting->byEntry) {
            throw new \InvalidArgumentException('Not a setting of an entry point');
        }
        $map = $stored[$name] ?? null;
        $value = is_array($map) ? $map[$area . '|' . $entry] ?? null : null;
        return $value !== null && $setting->accepts($value) ? $value : null;
    }
    /**
     * Reads the stored settings once, as they are now.
     *
     * Use case UC-01 (ANF-KERN-603, ANF-KERN-615): a step that decides on several settings together,
     * such as the tenant domain and the identifier of the access data it checks, takes them from one
     * reading, so another request cannot change one of them in between. The values
     * are raw; the static methods of this class interpret them.
     *
     * @return array<string, mixed> Raw values by setting name.
     */
    public function snapshot(): array
    {
        return $this->source->read();
    }
    /**
     * Tells whether a client secret is stored, without reading it.
     *
     * @return bool True if a protected client secret of the expected form is stored (ANF-KERN-431).
     */
    public function clientSecretStored(): bool
    {
        return self::clientSecretStoredIn($this->source->read());
    }
    /**
     * Tells whether given stored settings hold a protected client secret.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True if a client secret in its protected form is stored.
     */
    public static function clientSecretStoredIn(array $stored): bool
    {
        return self::matching($stored, self::CLIENT_SECRET, self::PROTECTED_SECRET_PATTERN) !== null;
    }
    /**
     * Tells whether the stored settings hold exactly the given values.
     *
     * The setup reads the access data back after writing them (ANF-KERN-142).
     *
     * @param array<string, mixed> $fields Values by setting name.
     *
     * @return bool True if every named setting is stored with exactly its value.
     */
    public function holds(array $fields): bool
    {
        $stored = $this->source->read();
        foreach ($fields as $name => $value) {
            if ($value === null ? isset($stored[$name]) : !array_key_exists($name, $stored) || $stored[$name] !== $value) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Returns the limits of a session.
     *
     * @param bool $backendAccess True for an account with backend access.
     *
     * @return SessionLimits The defaults, shortened where the admin stored a shorter value.
     */
    public function sessionLimits(bool $backendAccess): \TuurioId\Core\Settings\Api\SessionLimits
    {
        $values = $this->source->read();
        if ($backendAccess) {
            return new \TuurioId\Core\Settings\Api\SessionLimits(self::shortened($values[self::MAX_SECONDS_WITH_BACKEND] ?? null, self::DEFAULT_MAX_WITH_BACKEND), self::shortened($values[self::IDLE_SECONDS_WITH_BACKEND] ?? null, self::DEFAULT_IDLE_WITH_BACKEND), self::CHECK_INTERVAL_WITH_BACKEND);
        }
        $idle = $values[self::IDLE_SECONDS_WITHOUT_BACKEND] ?? null;
        return new \TuurioId\Core\Settings\Api\SessionLimits(self::shortened($values[self::MAX_SECONDS_WITHOUT_BACKEND] ?? null, self::DEFAULT_MAX_WITHOUT_BACKEND), is_int($idle) && $idle > 0 ? $idle : null, self::CHECK_INTERVAL_WITHOUT_BACKEND);
    }
    /**
     * Tells whether accounts without a link may sign in with the website's own password.
     *
     * @return bool The stored value; true if none is stored, because the host's own sign-in stays in
     *              place until a setup or an admin switches it off (ANF-KERN-404, 607). During the
     *              initial setup a stored "off" does not take effect yet; the website's sign-in paths
     *              apply that rule (ANF-KERN-404 (2)).
     */
    public function passwordLoginForUnlinked(): bool
    {
        return self::passwordLoginForUnlinkedIn($this->source->read());
    }
    /**
     * Reads from stored settings whether accounts without a link may sign in with the website's own
     * password; the one definition for {@see self::passwordLoginForUnlinked()} and for the write path,
     * which logs the value before a change (ANF-KERN-608).
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool The stored value; true if none is stored.
     */
    public static function passwordLoginForUnlinkedIn(array $stored): bool
    {
        $value = $stored[self::PASSWORD_LOGIN_FOR_UNLINKED] ?? null;
        return is_bool($value) ? $value : \true;
    }
    /**
     * Returns when a point of the checklist to secure the access was ticked.
     *
     * @param string $setting One of the `HARDENING_` settings.
     *
     * @return int|null The Unix time, or null if the point is open; a stored value that is no
     *                  positive integer counts as open, so the point stays visible (ANF-KERN-426).
     */
    public function hardeningTickedAt(string $setting): ?int
    {
        $value = $this->source->read()[$setting] ?? null;
        return is_int($value) && $value > 0 ? $value : null;
    }
    /**
     * Returns the trusted upstream servers.
     *
     * @return list<string> Valid IP addresses only; other entries are ignored.
     */
    public function trustedProxies(): array
    {
        $value = $this->source->read()[self::TRUSTED_PROXIES] ?? null;
        if (!is_array($value)) {
            return [];
        }
        $proxies = [];
        foreach ($value as $entry) {
            if (is_string($entry) && filter_var($entry, \FILTER_VALIDATE_IP) !== \false) {
                $proxies[] = $entry;
            }
        }
        return $proxies;
    }
    /**
     * Returns a stored string if it has the expected form.
     *
     * @param array<string, mixed> $stored  The settings as stored.
     * @param string               $name    The setting.
     * @param non-empty-string     $pattern The form it must have.
     *
     * @return string|null The value, or null if it is not stored or has another type or form.
     */
    private static function matching(array $stored, string $name, string $pattern): ?string
    {
        $value = $stored[$name] ?? null;
        return is_string($value) && preg_match($pattern, $value) === 1 ? $value : null;
    }
    /**
     * Reads a stored list of addresses from Tuurio.
     *
     * The list has no upper bound: it holds the return addresses of every address of every area
     * (ANF-KERN-138 (1)), and Tuurio takes any number of them for a website; it checks only each
     * address, at most 2 048 characters (`OAuthClientRedirectUriPolicy.kt` in `Tuurio/auth`), as
     * {@see SiteAddress::isReturnAddress()} does, which also takes plain `http` on a loopback host.
     *
     * @param mixed $value The stored value.
     *
     * @return list<string>|null The addresses, or null unless it is a list of at least one of them.
     */
    private static function urls(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value) || $value === []) {
            return null;
        }
        foreach ($value as $url) {
            if (!is_string($url) || !SiteAddress::isReturnAddress($url)) {
                return null;
            }
        }
        return $value;
    }
    /**
     * Applies a stored limit that may only shorten its default.
     *
     * @param mixed        $stored  The stored value.
     * @param positive-int $default The default.
     *
     * @return positive-int The stored value if it is a positive integer below the default, otherwise
     *                      the default.
     */
    private static function shortened(mixed $stored, int $default): int
    {
        return is_int($stored) && $stored > 0 && $stored < $default ? $stored : $default;
    }
}

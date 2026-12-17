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
use TuurioId\Core\Binding\Api\SiteArea;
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
 *
 * The names of the settings are declared in {@see CoreSettingNames}, their forms and safe defaults in
 * {@see CoreSettingRules}; both are reached through this class, for example
 * `CoreSettings::TENANT_DOMAIN`.
 */
final class CoreSettings implements \TuurioId\Core\Settings\Api\CoreSettingNames, \TuurioId\Core\Settings\Api\CoreSettingRules
{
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
        return self::timeIn($stored, self::CONSENT_AT);
    }
    /**
     * Lists the areas whose e-mails lack sender details.
     *
     * Use cases UC-01 step 8a and UC-03; requirement ANF-KERN-742 (b), (e): an area counts while no
     * administrator confirmed that it needs no sender details, and either its sender details are empty
     * or another area has an address of an imprint and this one has none. The second part is the one
     * rule for (e): the address of the imprint from the setup belongs to one website only, so the other
     * areas keep the open point until they get an address of their own or the confirmation; it needs no
     * record of where an address came from.
     *
     * The step of the setup and the notice after the update ask for the sender details only and pass
     * `$withImprint = false`: once the step saved them for every area it does not come back for the
     * imprint of the other websites, and the setup goes on (ANF-KERN-742 (a), (c)).
     *
     * @param array<string, mixed> $stored      The settings as stored.
     * @param list<string>         $areas       The identifiers of the areas, the main area first.
     * @param bool                 $withImprint False to count only empty sender details.
     *
     * @return list<string> The areas that still lack sender details or an imprint, without the
     *                      confirmation, in the order given.
     */
    public static function senderMissingIn(array $stored, array $areas, bool $withImprint = \true): array
    {
        $imprint = $withImprint ? array_filter($areas, static fn(string $area): bool => self::valueIn($stored, self::MAIL_IMPRINT, $area) !== null) : [];
        return array_values(array_filter($areas, static fn(string $area): bool => self::valueIn($stored, self::MAIL_SENDER_NONE, $area) !== \true && (self::valueIn($stored, self::MAIL_FOOTER, $area) === null || $imprint !== [] && !in_array($area, $imprint, \true))));
    }
    /**
     * Tells whether the setup leads to its step on the sender details.
     *
     * Requirement ANF-KERN-742 (a): while an area lacks them and nobody chose "Do this later".
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param list<string>         $areas  The identifiers of the areas.
     *
     * @return bool True if the setup shows the step.
     */
    public static function senderStepDueIn(array $stored, array $areas): bool
    {
        return !self::timeIn($stored, self::MAIL_SENDER_LATER) && self::senderMissingIn($stored, $areas, \false) !== [];
    }
    /**
     * Tells whether the notice after an update on the sender details is due.
     *
     * Requirement ANF-KERN-742 (c): after the update from a version without them, while an area lacks
     * them; whether an administrator closed it, the binding keeps.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param list<string>         $areas  The identifiers of the areas.
     *
     * @return bool True if the notice is due.
     */
    public static function senderNoticeDueIn(array $stored, array $areas): bool
    {
        return self::timeIn($stored, self::MAIL_SENDER_NOTICE) && self::senderMissingIn($stored, $areas, \false) !== [];
    }
    /**
     * Completes an address of an imprint entered without a scheme.
     *
     * Requirement ANF-KERN-616 (3): an address of the imprint is only ever one of the own website over
     * HTTPS, so an entry such as `example.com/legal-notice` is read as `https://example.com/legal-notice`
     * instead of being refused. An entry that names a scheme, any scheme, stays as it is and is checked
     * as entered; an entry that starts with a host and its port, such as `shop.example:8443/imprint`, names
     * no scheme and is completed as well; an empty entry stays empty. The setup and the settings both read the field through
     * this method, so they accept the same entries.
     *
     * @param string $entered The entry, already trimmed.
     *
     * @return string The entry with `https://` in front if it named no scheme; otherwise unchanged.
     */
    public static function imprintAddress(string $entered): string
    {
        // A scheme is a name before a colon; a colon followed only by digits up to the path, the query or
        // the end is the port of a host entered without a scheme, such as `shop.example:8443/imprint`.
        if ($entered === '' || preg_match('#^[A-Za-z][A-Za-z0-9+.-]*:(?![0-9]+(?:[/?\#]|$))#D', $entered) === 1) {
            return $entered;
        }
        return 'https://' . ltrim($entered, '/');
    }
    /**
     * Finds the area whose website an address of an imprint belongs to.
     *
     * Requirements ANF-KERN-616 (only an address of the own website over HTTPS) and ANF-KERN-742 (e)
     * (only an address of the area's website): the address is `https://` and a page of an address of the
     * area ({@see SiteAddress::contains()}: scheme, host and port alike, the path below its path). Where
     * several areas contain it, as the main site of a network with sites in folders contains the folders
     * of the others, it belongs to the area with the longest such address, so the page of a site in a
     * folder never counts for the main site.
     *
     * @param string         $address The address of the imprint.
     * @param list<SiteArea>|array<array-key, \Closure(): list<string>> $areas The areas or the
     *        configured base addresses by active area, including areas with a broken sign-in page.
     *
     * @return string|null The identifier of the area, or null if the address belongs to none.
     */
    public static function imprintArea(string $address, array $areas): ?string
    {
        if (!str_starts_with($address, 'https://')) {
            return null;
        }
        $found = null;
        $longest = -1;
        foreach ($areas as $key => $area) {
            $id = $area instanceof SiteArea ? $area->area : (string) $key;
            $addresses = $area instanceof SiteArea ? $area->addresses : self::imprintBases($area());
            foreach ($addresses as $own) {
                if ($own->contains($address) && strlen($own->baseUrl) > $longest) {
                    $found = $id;
                    $longest = strlen($own->baseUrl);
                }
            }
        }
        return $found;
    }
    /**
     * Uses the same URL validation and path boundaries as the sign-in flow. The base is the only
     * page considered here. These objects never supply endpoints to a flow or a registration.
     *
     * @param list<string> $bases Configured home addresses for one area.
     *
     * @return list<SiteAddress> The usable bases for the ownership check.
     */
    private static function imprintBases(array $bases): array
    {
        $valid = [];
        foreach ($bases as $base) {
            try {
                $valid[] = new SiteAddress($base, $base, $base, $base, $base, $base);
            } catch (InvalidInput) {
                // A malformed home address cannot establish ownership.
            }
        }
        return $valid;
    }
    /**
     * Tells from stored settings whether the setup is complete (ANF-KERN-637 (c), (d)).
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return bool True if a time of the completion above zero is stored ({@see self::SETUP_COMPLETED}).
     */
    public static function setupCompletedIn(array $stored): bool
    {
        return self::timeIn($stored, self::SETUP_COMPLETED);
    }
    /**
     * Tells whether a time above zero is stored for a setting.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting.
     *
     * @return bool True for a whole number above zero.
     */
    private static function timeIn(array $stored, string $name): bool
    {
        $time = $stored[$name] ?? null;
        return is_int($time) && $time > 0;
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
     * Returns the address of the list of clients in the tenant's administration.
     *
     * Use cases UC-05 step 6, UC-31 step 3 (ANF-KERN-505, ANF-KERN-629, ANF-KERN-748): the address comes
     * from the one place that forms the links to Tuurio; the address Tuurio named in the guided setup
     * plays no part any more.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The `https://` address, or null while the website is not connected.
     *
     * @deprecated Use {@see TuurioLinks::in()} with the target; kept until the pages of the bindings
     *             name their target.
     */
    public static function tenantAdministrationIn(array $stored): ?string
    {
        return \TuurioId\Core\Settings\Api\TuurioLinks::in($stored, \TuurioId\Core\Settings\Api\TuurioTarget::Clients);
    }
    /**
     * Returns the identifier of the website's tenant at Tuurio.
     *
     * Use cases UC-01 and UC-08 (ANF-KERN-747): the value the core set once.
     *
     * @param array<string, mixed> $stored The settings as stored.
     *
     * @return string|null The identifier, or null if none is kept or it has another form.
     */
    public static function tenantIdIn(array $stored): ?string
    {
        if (array_key_exists(self::TENANT_ID_CONFLICT, $stored)) {
            return null;
        }
        return self::matching($stored, self::TENANT_ID, self::TENANT_ID_PATTERN);
    }
    /**
     * Tells whether a tenant Tuurio names is the website's tenant.
     *
     * Use cases UC-01 error F8 and UC-08 (ANF-KERN-747): the one definition of "the same tenant" in the
     * core. The identifier equals the kept value, and the tenant domain is exactly the stored one,
     * except in the checked change of the tenant domain (ANF-KERN-133, UC-06), where only the
     * identifier counts. Without a kept value no tenant is the same, because nothing proves it.
     *
     * @param array<string, mixed> $stored              The settings as stored.
     * @param string|null          $tenantId            The identifier Tuurio named, or null.
     * @param Issuer               $issuer              The tenant domain it was named for.
     * @param bool                 $domainChangeChecked True within the checked change of the tenant
     *                                                  domain.
     *
     * @return bool True if it is the same tenant.
     */
    public static function sameTenantIn(array $stored, ?string $tenantId, Issuer $issuer, bool $domainChangeChecked = \false): bool
    {
        $kept = self::tenantIdIn($stored);
        if ($kept === null || $tenantId === null || !hash_equals($kept, $tenantId)) {
            return \false;
        }
        return $domainChangeChecked || (self::connectionIn($stored)?->issuer->equals($issuer->value) ?? \false);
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
     *
     * @phpstan-impure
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

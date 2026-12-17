<?php

/**
 * The one write path of the plugin settings.
 *
 * Use cases UC-08, step 6, errors F5 and F6, and UC-01. Requirements ANF-KERN-615 (one write path that
 * reads the stored state immediately before, bypassing any cache, and changes only the fields of the
 * operation; fields another operation changed meanwhile stay), ANF-KERN-433 (a fixed list of fields
 * with type, never fields taken over unchecked), ANF-KERN-404, ANF-KERN-426, ANF-KERN-601 and
 * ANF-KERN-602 (the fields written in this version).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Every change of the settings goes through {@see self::change()}.
 *
 * The operation receives the settings as stored now and returns only the fields it changes; the
 * binding stores exactly those and leaves every other setting as it is, also one another request
 * stored since this read ({@see SettingsSource::write()}). A field outside {@see self::FIELDS}, or a
 * value of the wrong type, is refused before anything is written. With a short-lived store, every change
 * holds one lock from its read to its write, so that two operations never decide on the same stored
 * state: two that overlap run one after the other, the second on the state the first
 * left; one that cannot get the lock within about two seconds fails and writes nothing.
 */
final class SettingsWriter
{
    /**
     * The settings the core writes in this version, each with its type: `bool`, `time` for a Unix time
     * above zero, `text` for 1 to 255 bytes of UTF-8 without control characters, `tenant-domain` for a
     * tenant domain {@see \TuurioId\Core\Shared\Api\Issuer} accepts, `client-id`, `client-id-list` for a list of client IDs, each once, `protected` for a
     * protected client secret, `identifier` for the identifier of access data and `tenant-id` for the
     * identifier of the tenant, each of the form
     * {@see CoreSettings} names, and `note` for a list of the facts of {@see CoreSettings::ENTRIES_UPDATE_FACTS},
     * each once.
     */
    public const FIELDS = [\TuurioId\Core\Settings\Api\CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => 'bool', \TuurioId\Core\Settings\Api\CoreSettings::HARDENING_SIGN_IN => 'time', \TuurioId\Core\Settings\Api\CoreSettings::HARDENING_RECOVERY => 'time', \TuurioId\Core\Settings\Api\CoreSettings::HARDENING_EMERGENCY_ACCESS => 'time', \TuurioId\Core\Settings\Api\CoreSettings::LEGACY_HARDENING_SECOND_ADMIN => 'time', \TuurioId\Core\Settings\Api\CoreSettings::CONSENT_AT => 'time', \TuurioId\Core\Settings\Api\CoreSettings::CONSENT_ACCOUNT => 'text', \TuurioId\Core\Settings\Api\CoreSettings::CONSENT_POOL => 'text', \TuurioId\Core\Settings\Api\CoreSettings::TENANT_DOMAIN => 'tenant-domain', \TuurioId\Core\Settings\Api\CoreSettings::CLIENT_ID => 'client-id', \TuurioId\Core\Settings\Api\CoreSettings::CLIENT_SECRET => 'protected', \TuurioId\Core\Settings\Api\CoreSettings::SETUP_ID => 'identifier', \TuurioId\Core\Settings\Api\CoreSettings::CONNECTION_CHECKED => 'identifier', \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_CLIENT_ID => 'client-id', \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_REDIRECT_URIS => 'url-list', \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_POST_LOGOUT_URIS => 'url-list', \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_BACK_CHANNEL_URI => 'url', \TuurioId\Core\Settings\Api\CoreSettings::TENANT_ADMIN_URL => 'url', \TuurioId\Core\Settings\Api\CoreSettings::TENANT_PLAN => 'text', \TuurioId\Core\Settings\Api\CoreSettings::TENANT_ID => 'tenant-id', \TuurioId\Core\Settings\Api\CoreSettings::TENANT_ID_CONFLICT => 'bool', \TuurioId\Core\Settings\Api\CoreSettings::PREVIOUS_CLIENT_ID => 'client-id-list', \TuurioId\Core\Settings\Api\CoreSettings::SYSTEM_ENTRIES_TAKEN_OVER => 'time', \TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_NOTE => 'note', \TuurioId\Core\Settings\Api\CoreSettings::PASSWORD_LOGIN_PRESET_OFF => 'bool', \TuurioId\Core\Settings\Api\CoreSettings::FOUR_EYES => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITHOUT_BACKEND => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITH_BACKEND => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITH_BACKEND => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::TRUSTED_PROXIES => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::WAITING_ROOM_LIMIT => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::AUTO_LINK => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::AUTO_CREATE => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_ROLE => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::CONTACT => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_SITE_NAME => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_LOGO => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_COLOR => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_IMPRINT => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NONE => 'catalog', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_LATER => 'time', \TuurioId\Core\Settings\Api\CoreSettings::MAIL_SENDER_NOTICE => 'time', \TuurioId\Core\Settings\Api\CoreSettings::SETUP_COMPLETED => 'time'];
    /**
     * Key of the lock a change holds from its read to its write.
     */
    public const LOCK = 'tuurio-id:settings:write-lock';
    /**
     * Lifetime of that lock, far longer than one change.
     */
    public const LOCK_SECONDS = 10;
    /**
     * How often a change tries to take the lock before it gives up.
     */
    public const LOCK_ATTEMPTS = 40;
    /**
     * Pause between two attempts; with {@see self::LOCK_ATTEMPTS} about two seconds in all, far longer
     * than one change takes.
     */
    public const LOCK_PAUSE_MICROSECONDS = 50000;
    /**
     * Creates the write path.
     *
     * @param SettingsSource       $source The stored settings.
     * @param ShortLivedStore|null $locks  The store of the lock that makes each change one indivisible
     *                                     step; null only where a single process writes, as in tests.
     * @param HostSettings|null    $hostSettings The settings the binding registered; they are written by
     *                                     this same path and checked against their registered form
     *                                     (ANF-KERN-734); null for a binding without settings of its own.
     */
    public function __construct(private readonly SettingsSource $source, private readonly ?ShortLivedStore $locks = null, private readonly ?\TuurioId\Core\Settings\Api\HostSettings $hostSettings = null)
    {
    }
    /**
     * Changes settings for one operation.
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $operation Receives the settings as
     *                                                                       stored now and returns
     *                                                                       the fields it changes;
     *                                                                       an empty result writes
     *                                                                       nothing; a field with
     *                                                                       the value null is
     *                                                                       removed.
     *
     * @return array<string, mixed> The fields written.
     *
     * @throws InvalidInput      If the operation returns a field outside {@see self::FIELDS} or a
     *                           value of the wrong type; then nothing is written.
     * @throws \RuntimeException If the binding cannot store the settings, or another change holds the lock
     *                           for longer than {@see self::LOCK_ATTEMPTS} attempts; then nothing is
     *                           written.
     */
    public function change(\Closure $operation): array
    {
        if ($this->locks === null) {
            return $this->unlockedChange($operation);
        }
        for ($attempt = 1; !$this->locks->add(self::LOCK, '1', self::LOCK_SECONDS); $attempt++) {
            if ($attempt >= self::LOCK_ATTEMPTS) {
                throw new \RuntimeException('The settings are being changed by another operation');
            }
            usleep(self::LOCK_PAUSE_MICROSECONDS);
        }
        try {
            return $this->unlockedChange($operation);
        } finally {
            try {
                $this->locks->delete(self::LOCK);
            } catch (\RuntimeException) {
                // The lock ends with its lifetime.
            }
        }
    }
    /**
     * Changes settings for one operation, while the lock is held or without one.
     *
     * @param \Closure(array<string, mixed>): array<string, mixed> $operation See {@see self::change()}.
     *
     * @return array<string, mixed> The fields written.
     *
     * @throws InvalidInput      If the operation returns a field outside {@see self::FIELDS} or a
     *                           value of the wrong type; then nothing is written.
     * @throws \RuntimeException If the binding cannot store the settings.
     */
    private function unlockedChange(\Closure $operation): array
    {
        $fields = $operation($this->source->read());
        foreach ($fields as $name => $value) {
            if (!self::accepts($name, $value) && !($this->hostSettings?->acceptsStored($name, $value) ?? \false)) {
                throw new InvalidInput('Setting "' . $name . '" is not writable with this value');
            }
        }
        if ($fields !== []) {
            $this->source->write($fields);
        }
        return $fields;
    }
    /**
     * Tells whether the write path takes a value for a setting.
     *
     * Use case UC-01 (ANF-KERN-142): the setup restores a value it read before only if the write path
     * takes it, and removes the setting otherwise.
     *
     * @param string $name  The setting's name.
     * @param mixed  $value The value; null stands for removing the setting.
     *
     * @return bool True if the setting is one of {@see self::FIELDS} and the value has its form — for a
     *              setting of {@see SettingsCatalog} its stored form — or is null.
     */
    public static function accepts(string $name, mixed $value): bool
    {
        $type = self::FIELDS[$name] ?? null;
        $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name);
        if ($setting !== null) {
            return $setting->acceptsStored($value);
        }
        return $type !== null && $value === null || match ($type) {
            'bool' => is_bool($value),
            'time' => is_int($value) && $value > 0,
            'text' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::TEXT_PATTERN, $value) === 1,
            'tenant-domain' => is_string($value) && self::isTenantDomain($value),
            'client-id' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::CLIENT_ID_PATTERN, $value) === 1,
            'client-id-list' => is_array($value) && array_is_list($value) && $value !== [] && array_unique($value, \SORT_REGULAR) === $value && array_filter($value, static fn(mixed $id): bool => !is_string($id) || preg_match(\TuurioId\Core\Settings\Api\CoreSettings::CLIENT_ID_PATTERN, $id) !== 1) === [],
            'protected' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::PROTECTED_SECRET_PATTERN, $value) === 1,
            'identifier' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::SETUP_ID_PATTERN, $value) === 1,
            'tenant-id' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::TENANT_ID_PATTERN, $value) === 1,
            'note' => is_array($value) && array_is_list($value) && $value !== [] && array_unique($value, \SORT_REGULAR) === $value && array_filter($value, static fn(mixed $fact): bool => !in_array($fact, \TuurioId\Core\Settings\Api\CoreSettings::ENTRIES_UPDATE_FACTS, \true)) === [],
            'url' => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::URL_PATTERN, $value) === 1,
            'url-list' => is_array($value) && array_is_list($value) && $value !== [] && array_filter($value, static fn(mixed $url): bool => !is_string($url) || !SiteAddress::isReturnAddress($url)) === [],
            default => \false,
        };
    }
    /**
     * Tells whether a value is a tenant domain the core accepts.
     *
     * @param string $value The value.
     *
     * @return bool True if {@see Issuer::fromString()} accepts it, so never the main domain.
     */
    private static function isTenantDomain(string $value): bool
    {
        try {
            Issuer::fromString($value);
            return \true;
        } catch (InvalidInput) {
            return \false;
        }
    }
}

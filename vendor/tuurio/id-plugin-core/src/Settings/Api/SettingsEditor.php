<?php

/**
 * The plugin's settings page: show, change, give out as a file and take over from one.
 *
 * Use cases UC-01 step 8, UC-02, UC-07 (steps 2, 5) and UC-17. Requirements ANF-KERN-607 (exactly the
 * points of {@see SettingsCatalog} with their effect and safe default; only roles without backend access
 * as the default role; installation and area apart, an area never overriding the installation; the
 * suggestion of the four-eyes approval at the second connected administrator), ANF-KERN-609 (a file
 * without access data or secrets; taking one over is a change like any other), ANF-KERN-138,
 * ANF-KERN-433, ANF-KERN-429 and ANF-KERN-631.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountPoolInfo;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\RoleInfo;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\DownloadFile;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the settings of one scope and hands every change of an administrator of the installation to
 * the one place that decides on changes of the settings.
 *
 * Every change — through the page or a file — goes the same way: the entered values are checked
 * against the setting's form (a refused one leaves its message at its field and nothing is handed on),
 * compared with the values as stored right now, and only the changed settings are handed to the
 * submission given at construction — `Protection\Api\SettingsChanges::submit()`, which decides which
 * changes weaken the protection, asks for the renewed sign-in and the four-eyes approval, writes
 * through the one write path, tells the administrators and logs (ANF-KERN-608, ANF-KERN-615). A setting
 * of the area is handed on as its whole stored value, the map of every area with the change of this
 * one; the default role as the map from `area|pool` to the role.
 *
 * A settings file holds exactly the settings of the catalog as JSON, settings of the area as maps;
 * access data, secrets, the consent and the state of the setup are never in it, and a file that names
 * anything else, an unknown area or pool, or a role with backend access is refused as a whole.
 *
 * Module description: see {@see SettingsModule}.
 */
final class SettingsEditor
{
    /**
     * Purpose of the protection value of the settings form.
     */
    public const PURPOSE = 'settings_save';
    /**
     * Purpose of the protection value of the form that takes a file over.
     */
    public const PURPOSE_IMPORT = 'settings_import';
    /**
     * Name of the hidden field with the area of the form; empty for the installation.
     */
    public const AREA_FIELD = 'tuurio-id-area';
    /**
     * Name of the field with the text of a settings file.
     */
    public const FILE_FIELD = 'tuurio-id-settings-file';
    /**
     * Value of a ticked box.
     */
    public const ON = 'on';
    /**
     * Value of the choice "waiting room" of an entry point (ANF-KERN-607); "admit at once" is
     * {@see self::ON}, and an empty value follows the area.
     */
    public const OFF = 'off';
    /**
     * Version of the format of a settings file.
     */
    public const FILE_FORMAT = 1;
    /**
     * Name of the file given out.
     */
    public const FILE_NAME = 'tuurio-id-settings.json';
    /**
     * How long the messages of refused fields wait for the next view: 10 minutes.
     */
    public const ERROR_SECONDS = 600;
    /**
     * Validity of a form's protection value: 30 minutes.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Largest form body read, in bytes; a settings file stays far below.
     */
    private const MAX_BODY_BYTES = 65536;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the editor.
     *
     * @param CoreSettings                                                    $settings   The settings.
     * @param AccountDirectory                                                $accounts   The website's accounts.
     * @param HostSessions                                                    $sessions   The host's sessions.
     * @param AccountPools                                                    $pools      Pools and roles of the website.
     * @param SiteAreas                                                       $areas      The areas of the installation.
     * @param AccountLinks                                                    $links      The connected administrators.
     * @param ShortLivedStore                                                 $store      Holds refused fields for the next view.
     * @param FormTokens                                                      $formTokens Protection values of the core's forms.
     * @param SiteContext                                                     $site       The website.
     * @param CoreResponses                                                   $responses  Builder of redirects.
     * @param LoggerInterface                                                 $logger     The log.
     * @param \Closure(ServerRequestInterface, array<string, mixed>, string): ResponseInterface $submit The submission
     *        with the form of `SettingsChanges::submit()`: the browser's request, the changed settings and
     *        the settings page; it reads the acting session itself and answers with a redirect.
     * @param EntryPoints|null $entryPoints The entry points the binding reports, or null for a binding
     *        without them (ANF-KERN-144).
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly AccountPools $pools, private readonly SiteAreas $areas, private readonly AccountLinks $links, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly CoreResponses $responses, LoggerInterface $logger, private readonly \Closure $submit, private readonly ?EntryPoints $entryPoints = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Returns the name of the field of a setting.
     *
     * @param string $name The setting's name.
     *
     * @return string The field's name.
     */
    public static function fieldName(string $name): string
    {
        return 'tuurio-id-setting-' . $name;
    }
    /**
     * Returns the name of the field of the default role of a pool.
     *
     * @param int $index The pool's place in {@see SettingsForm::$pools}, from 0.
     *
     * @return string The field's name.
     */
    public static function roleField(int $index): string
    {
        return self::fieldName(\TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_ROLE) . '-' . $index;
    }
    /**
     * Returns the name of the field of a setting of an entry point.
     *
     * @param string $name  {@see CoreSettings::ENTRY_AUTO_CREATE} or {@see CoreSettings::ENTRY_DEFAULT_ROLE}.
     * @param int    $index The entry point's place in {@see SettingsForm::$entries}, from 0.
     *
     * @return string The field's name.
     */
    public static function entryField(string $name, int $index): string
    {
        return self::fieldName($name) . '-' . $index;
    }
    /**
     * Tells the settings page what to show.
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param string|null            $area    The area whose settings to show, or null for those of the
     *                                        installation; an unknown area shows nothing.
     *
     * @return SettingsForm The page state.
     *
     * @throws \RuntimeException If the binding or the store fails.
     */
    public function page(ServerRequestInterface $request, ?string $area = null): \TuurioId\Core\Settings\Api\SettingsForm
    {
        $current = $this->administrator();
        if ($current === null || $area !== null && !in_array($area, $this->areaIds(), \true)) {
            return new \TuurioId\Core\Settings\Api\SettingsForm(\false);
        }
        $stored = $this->settings->snapshot();
        $scope = self::formSettings($area);
        $pools = $area === null ? [] : $this->newAccountPools();
        $entries = $area === null ? [] : $this->entries();
        $values = [];
        foreach ($entries === [] ? [] : [\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] as $name) {
            foreach ($entries as $entry) {
                $values[$name][$entry->id] = \TuurioId\Core\Settings\Api\CoreSettings::entryValueIn($stored, $name, (string) $area, $entry->id);
            }
        }
        foreach ($scope as $setting) {
            $values[$setting->name] = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? array_combine(array_map(static fn(AccountPoolInfo $pool): string => $pool->pool, $pools), array_map(static fn(AccountPoolInfo $pool): ?string => \TuurioId\Core\Settings\Api\CoreSettings::defaultRoleIn($stored, (string) $area, $pool->pool), $pools)) : \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $setting->name, $area);
        }
        $form = $this->formTokens->issue($request, self::PURPOSE, $current->id, self::FORM_SECONDS);
        [$cookie, $value] = explode('=', explode(';', $form->bindingCookie, 2)[0], 2) + ['', ''];
        $sameBrowser = $request->withCookieParams([$cookie => $value] + $request->getCookieParams());
        return new \TuurioId\Core\Settings\Api\SettingsForm(
            \true,
            $area,
            $scope,
            $values,
            $pools,
            $area === null ? [] : $this->roles($pools),
            $this->areas->areas(),
            $this->takeErrors($current->id),
            $area === null && \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, \TuurioId\Core\Settings\Api\CoreSettings::FOUR_EYES) !== \true && count($this->links->usableLinkedBackendAccounts()) >= 2,
            // Before the change of the tenant domain is offered, the warning about passkeys (ANF-KERN-135).
            $area === null && \TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($stored) === \TuurioId\Core\Settings\Api\SetupState::Connected ? [UserMessage::TenantChangePasskeyWarning, UserMessage::SettingsTenantChangeOffer] : [],
            $form,
            $this->formTokens->issue($sameBrowser, self::PURPOSE_IMPORT, $current->id, self::FORM_SECONDS),
            $entries,
            $this->entryRoles($entries)
        );
    }
    /**
     * Hands the changes of the settings form of one scope on.
     *
     * @param ServerRequestInterface $request The submission of the settings form.
     * @param string                 $page    The settings page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the page with a message.
     */
    public function save(ServerRequestInterface $request, string $page): ResponseInterface
    {
        $target = $this->target($page);
        try {
            $pools = $this->newAccountPools();
            $names = [FormTokens::FIELD, self::AREA_FIELD];
            foreach (\TuurioId\Core\Settings\Api\SettingsCatalog::all() as $setting) {
                $names[] = self::fieldName($setting->name);
            }
            foreach (array_keys($pools) as $index) {
                $names[] = self::roleField($index);
            }
            $entries = $this->entries();
            foreach (array_keys($entries) as $index) {
                $names[] = self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, $index);
                $names[] = self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE, $index);
            }
            $current = $this->redeemed($request, self::PURPOSE, $names, $fields);
            if ($current === null) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            $area = ($fields[self::AREA_FIELD] ?? '') === '' ? null : $fields[self::AREA_FIELD];
            if ($area !== null && !in_array($area, $this->areaIds(), \true)) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            [$entered, $errors] = $this->entered($fields, $area, $pools);
            if ($area !== null) {
                [$byEntry, $entryErrors] = $this->enteredForEntries($fields, $entries);
                $entered += $byEntry;
                $errors += $entryErrors;
            }
            if ($errors !== []) {
                $this->store->put(self::errorsKey($current->id), StrictJson::encode(array_map(static fn(UserMessage $message): string => $message->value, $errors)), self::ERROR_SECONDS);
                $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'entries refused', 'fields' => array_keys($errors), 'account' => $current->account->id, 'pool' => $current->account->pool]);
                return $this->responses->withMessage($target, UserMessage::SettingsInvalid);
            }
            return $this->handOn($this->changes($entered, $area, $pools), $request, $target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Gives out the settings as a file.
     *
     * Use case UC-07 step 2 (ANF-KERN-609): the settings of the catalog for the installation and every
     * area, nothing else.
     *
     * @return DownloadFile|null The file, or null for an account that is no administrator of the
     *                           installation.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function export(): ?DownloadFile
    {
        if ($this->administrator() === null) {
            return null;
        }
        $stored = $this->settings->snapshot();
        $pools = $this->newAccountPools();
        $values = [];
        foreach (\TuurioId\Core\Settings\Api\SettingsCatalog::all() as $setting) {
            if ($setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION) {
                $values[$setting->name] = \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $setting->name);
                continue;
            }
            $map = [];
            if ($setting->byEntry) {
                // The values of the entry points as stored, for the areas of this installation
                // (ANF-KERN-144); nothing of the default role of the pools belongs here.
                $areas = $this->areaIds();
                $entries = $stored[$setting->name] ?? null;
                foreach (is_array($entries) ? $entries : [] as $key => $value) {
                    if (in_array(explode('|', (string) $key, 2)[0], $areas, \true) && $setting->accepts($value)) {
                        $map[(string) $key] = $value;
                    }
                }
                $values[$setting->name] = (object) array_filter($map, static fn(mixed $value): bool => $value !== null);
                continue;
            }
            foreach ($this->areaIds() as $area) {
                if ($setting->type !== \TuurioId\Core\Settings\Api\SettingDefinition::ROLE) {
                    $map[$area] = \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $setting->name, $area);
                    continue;
                }
                foreach ($pools as $pool) {
                    $role = \TuurioId\Core\Settings\Api\CoreSettings::defaultRoleIn($stored, $area, $pool->pool);
                    if ($role !== null) {
                        $map[$area . '|' . $pool->pool] = $role;
                    }
                }
            }
            // An object, so that keys such as '0' and '1' stay keys of the area and never turn into a list.
            $values[$setting->name] = (object) array_filter($map, static fn(mixed $value): bool => $value !== null);
        }
        return new DownloadFile(self::FILE_NAME, 'application/json', StrictJson::encode(['format' => self::FILE_FORMAT, 'settings' => $values]));
    }
    /**
     * Hands the settings of a file on, as a change through the page.
     *
     * Use case UC-07 step 5 (ANF-KERN-609, ANF-KERN-433).
     *
     * @param ServerRequestInterface $request The submission with the file's text in
     *                                        {@see self::FILE_FIELD}.
     * @param string                 $page    The settings page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the page with a message.
     */
    public function import(ServerRequestInterface $request, string $page): ResponseInterface
    {
        $target = $this->target($page);
        try {
            $current = $this->redeemed($request, self::PURPOSE_IMPORT, [FormTokens::FIELD, self::FILE_FIELD], $fields);
            if ($current === null) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            $values = $this->fromFile($fields[self::FILE_FIELD] ?? '');
            if ($values === null) {
                $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'settings file refused', 'account' => $current->account->id, 'pool' => $current->account->pool]);
                return $this->responses->withMessage($target, UserMessage::SettingsImportInvalid);
            }
            $stored = $this->settings->snapshot();
            return $this->handOn(array_filter($values, static fn(mixed $value, string $name): bool => !self::sameAsStored($stored, $name, $value), \ARRAY_FILTER_USE_BOTH), $request, $target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Tells whether a value of a settings file is what applies already.
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param string               $name   The setting.
     * @param mixed                $value  The value of the file, in its stored form.
     *
     * @return bool True if it is stored so, or, while nothing is stored, if it is the default for every
     *              area or pool it names.
     */
    private static function sameAsStored(array $stored, string $name, mixed $value): bool
    {
        $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name);
        $current = $stored[$name] ?? null;
        if ($setting === null || $current === $value) {
            return \true;
        }
        if ($setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION) {
            return \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name) === ($value ?? $setting->default);
        }
        return $current === null && is_array($value) && array_filter($value, static fn(mixed $entry): bool => $entry !== $setting->default) === [];
    }
    /**
     * Hands changed settings on.
     *
     * @param array<string, mixed>   $changes The changed settings in their stored form.
     * @param ServerRequestInterface $request The submission.
     * @param string                 $target  The settings page.
     *
     * @return ResponseInterface The answer of the submission, after the page checked its own protection
     *                           value; nothing to hand on is a redirect with the message that the
     *                           settings were saved.
     */
    private function handOn(array $changes, ServerRequestInterface $request, string $target): ResponseInterface
    {
        if ($changes === []) {
            return $this->responses->withMessage($target, UserMessage::SettingsSaved);
        }
        // No entry of its own: the check of changes logs what became of them (saved, refused, a renewed
        // sign-in or an approval asked for), so the log never claims a change that was not stored
        // (ANF-KERN-119).
        return ($this->submit)($request, $changes, $target);
    }
    /**
     * Builds the changed settings in their stored form.
     *
     * @param array<string, mixed>  $entered The entered values of the scope by name; for the default role
     *                                       a map from pool to role or null.
     * @param string|null           $area    The area of the form, or null for the installation.
     * @param list<AccountPoolInfo> $pools   The pools that can get new accounts.
     *
     * @return array<string, mixed> Only the settings whose value for this scope changed.
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    private function changes(array $entered, ?string $area, array $pools): array
    {
        $stored = $this->settings->snapshot();
        $changes = [];
        foreach ($entered as $name => $value) {
            $setting = \TuurioId\Core\Settings\Api\SettingsCatalog::find($name);
            if ($setting === null) {
                continue;
            }
            if ($setting->byEntry) {
                if ($area === null || !is_array($value)) {
                    continue;
                }
                // Only the entries of this area change; those of other areas stay as stored (ANF-KERN-615).
                $map = self::asMap($stored[$name] ?? null, $setting, []);
                $changed = \false;
                foreach ($value as $entry => $new) {
                    $key = $area . '|' . $entry;
                    if ($new === \TuurioId\Core\Settings\Api\CoreSettings::entryValueIn($stored, $name, $area, (string) $entry)) {
                        continue;
                    }
                    $changed = \true;
                    if ($new === null) {
                        unset($map[$key]);
                    } else {
                        $map[$key] = $new;
                    }
                }
                if ($changed) {
                    $changes[$name] = $map === [] ? null : $map;
                }
                continue;
            }
            if ($area === null) {
                if (($value ?? $setting->default) !== \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name)) {
                    $changes[$name] = $value;
                }
                continue;
            }
            $map = self::asMap($stored[$name] ?? null, $setting, $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? array_map(static fn(AccountPoolInfo $pool): string => $pool->pool, $pools) : $this->areaIds());
            $changed = \false;
            foreach ($setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE && is_array($value) ? $value : [$area => $value] as $key => $new) {
                $key = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? $area . '|' . $key : (string) $key;
                $old = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? \TuurioId\Core\Settings\Api\CoreSettings::defaultRoleIn($stored, $area, explode('|', $key, 2)[1]) : \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name, $area);
                if (($new ?? $setting->default) === $old) {
                    continue;
                }
                $changed = \true;
                if ($new === null) {
                    unset($map[$key]);
                } else {
                    $map[$key] = $new;
                }
            }
            if ($changed) {
                $changes[$name] = $map === [] ? null : $map;
            }
        }
        return $changes;
    }
    /**
     * Turns a stored value of a setting of the area into its map form.
     *
     * @param mixed             $stored  The value as stored.
     * @param SettingDefinition $setting The setting.
     * @param list<string>      $keys    The keys a single value applies to: the areas, or for the default
     *                                   role the pools.
     *
     * @return array<string, mixed> The map; a single value becomes one entry per key (an area
     *                              added later then starts with the default).
     */
    private static function asMap(mixed $stored, \TuurioId\Core\Settings\Api\SettingDefinition $setting, array $keys): array
    {
        if (is_array($stored) && $setting->acceptsStored($stored)) {
            $map = [];
            foreach ($stored as $key => $value) {
                $map[(string) $key] = $value;
            }
            return $map;
        }
        if ($stored === null || is_array($stored) || !$setting->accepts($stored)) {
            return [];
        }
        return array_fill_keys($keys, $stored);
    }
    /**
     * Reads the entered values of one scope from the form.
     *
     * @param array<string, string> $fields The form's fields.
     * @param string|null           $area   The area of the form, or null for the installation.
     * @param list<AccountPoolInfo> $pools  The pools that can get new accounts.
     *
     * @return array{array<string, mixed>, array<string, UserMessage>} The values by name, and the message
     *                                                                 of each refused field.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function entered(array $fields, ?string $area, array $pools): array
    {
        $values = [];
        $errors = [];
        $roles = $this->roles($pools);
        foreach (self::formSettings($area) as $setting) {
            if ($setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE) {
                $chosen = [];
                foreach ($pools as $index => $pool) {
                    $raw = trim($fields[self::roleField($index)] ?? '');
                    $offered = array_map(static fn(RoleInfo $role): string => $role->role, $roles[$pool->pool] ?? []);
                    if ($raw !== '' && !in_array($raw, $offered, \true)) {
                        $errors[$setting->name] = UserMessage::FieldInvalid;
                    }
                    $chosen[$pool->pool] = $raw === '' ? null : $raw;
                }
                $values[$setting->name] = $chosen;
                continue;
            }
            $raw = trim($fields[self::fieldName($setting->name)] ?? '');
            $value = match ($setting->type) {
                \TuurioId\Core\Settings\Api\SettingDefinition::BOOL => $raw === self::ON,
                \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT => $raw === '' ? null : (preg_match('/^\d{1,9}$/D', $raw) === 1 ? (int) $raw : \false),
                \TuurioId\Core\Settings\Api\SettingDefinition::IP_LIST => $raw === '' ? [] : preg_split('/[\s,]+/', $raw, -1, \PREG_SPLIT_NO_EMPTY),
                \TuurioId\Core\Settings\Api\SettingDefinition::IMAGE => $raw === '' ? null : (preg_match('/^\d{1,18}$/D', $raw) === 1 ? (int) $raw : \false),
                \TuurioId\Core\Settings\Api\SettingDefinition::COLOR => $raw === '' ? null : strtolower($raw),
                default => $raw === '' ? null : $raw,
            };
            if ($value === \false && $setting->type !== \TuurioId\Core\Settings\Api\SettingDefinition::BOOL || !$setting->accepts($value)) {
                $errors[$setting->name] = UserMessage::FieldInvalid;
                continue;
            }
            $values[$setting->name] = $value;
        }
        return [$values, $errors];
    }
    /**
     * Reads a settings file.
     *
     * @param string $text The file's text.
     *
     * @return array<string, mixed>|null The settings by name in their stored form, or null if the file
     *                                   is refused.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function fromFile(string $text): ?array
    {
        try {
            $file = StrictJson::decodeObject($text);
        } catch (InvalidInput) {
            return null;
        }
        $settings = $file['settings'] ?? null;
        if (($file['format'] ?? null) !== self::FILE_FORMAT || !is_array($settings) || array_diff(array_keys($file), ['format', 'settings']) !== []) {
            return null;
        }
        $areas = $this->areaIds();
        $pools = $this->newAccountPools();
        $roles = $this->roles($pools);
        $values = [];
        foreach ($settings as $name => $value) {
            $setting = is_string($name) ? \TuurioId\Core\Settings\Api\SettingsCatalog::find($name) : null;
            if ($setting !== null && $setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::AREA && (is_array($value) || $value instanceof \stdClass)) {
                // The map of the areas `0` and `1` arrives as an object; a list is no map of areas.
                try {
                    $value = StrictJson::optionalObject($settings, $name);
                } catch (InvalidInput) {
                    return null;
                }
            }
            if ($setting === null || !$setting->acceptsStored($value)) {
                return null;
            }
            if ($setting->byEntry && is_array($value)) {
                $known = [];
                foreach ($this->entries() as $point) {
                    $known[$point->id] = $point;
                }
                $entryRoles = $this->entryRoles(array_values($known));
                foreach ($value as $key => $entry) {
                    [$area, $id] = explode('|', (string) $key, 2);
                    // Only areas and entry points of this installation, and for the role only one offered there.
                    if (!in_array($area, $areas, \true) || !isset($known[$id]) || $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE && !in_array($entry, array_map(static fn(RoleInfo $role): string => $role->role, $entryRoles[$id] ?? []), \true)) {
                        return null;
                    }
                }
            } elseif ($setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::AREA && is_array($value)) {
                foreach ($value as $key => $entry) {
                    [$area, $pool] = str_contains((string) $key, '|') ? explode('|', (string) $key, 2) : [(string) $key, null];
                    if ($setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE) {
                        $pool ??= $area;
                        $offered = array_map(static fn(RoleInfo $role): string => $role->role, $roles[$pool] ?? []);
                        if (str_contains((string) $key, '|') && !in_array($area, $areas, \true) || !in_array($entry, $offered, \true)) {
                            return null;
                        }
                    } elseif (!in_array($area, $areas, \true)) {
                        return null;
                    }
                }
            }
            $values[(string) $name] = $value;
        }
        return $values;
    }
    /**
     * Lists the settings one form shows as fields of their own.
     *
     * The settings of an entry point are not among them; they are shown per entry point
     * ({@see SettingsForm::$entries}, ANF-KERN-144).
     *
     * @param string|null $area The area of the form, or null for the installation.
     *
     * @return list<SettingDefinition> The settings of the scope without those of the entry points.
     */
    private static function formSettings(?string $area): array
    {
        return array_values(array_filter(\TuurioId\Core\Settings\Api\SettingsCatalog::ofScope($area === null ? \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION : \TuurioId\Core\Settings\Api\SettingDefinition::AREA), static fn(\TuurioId\Core\Settings\Api\SettingDefinition $setting): bool => !$setting->byEntry));
    }
    /**
     * Lists the entry points the binding reports, each identifier once.
     *
     * @return list<EntryPointInfo> The entry points; empty for a binding without them.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function entries(): array
    {
        if ($this->entryPoints === null) {
            return [];
        }
        $seen = [];
        foreach ($this->entryPoints->entryPoints() as $entry) {
            $seen[$entry->id] ??= $entry;
        }
        return array_values($seen);
    }
    /**
     * Lists the roles that can be chosen for each entry point.
     *
     * @param list<EntryPointInfo> $entries The entry points.
     *
     * @return array<string, list<RoleInfo>> The roles without backend access of the pool of each entry
     *                                       point whose accounts the core creates, by identifier; none for
     *                                       an entry point whose accounts another extension creates.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function entryRoles(array $entries): array
    {
        $roles = [];
        foreach ($entries as $entry) {
            $roles[$entry->id] = $entry->roleByExtension ? [] : array_values(array_filter($this->pools->roles($entry->pool), static fn(RoleInfo $role): bool => !$role->backendAccess));
        }
        return $roles;
    }
    /**
     * Reads the entered settings of the entry points of an area.
     *
     * @param array<string, string> $fields  The form's fields.
     * @param list<EntryPointInfo>  $entries The entry points, in the order of their fields.
     *
     * @return array{array<string, array<string, bool|string|null>>, array<string, UserMessage>} The values
     *         of {@see CoreSettings::ENTRY_AUTO_CREATE} and {@see CoreSettings::ENTRY_DEFAULT_ROLE} by
     *         entry point, null for "like the area", and the message of each refused setting.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function enteredForEntries(array $fields, array $entries): array
    {
        if ($entries === []) {
            return [[], []];
        }
        $roles = $this->entryRoles($entries);
        $values = [\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE => [], \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE => []];
        $errors = [];
        foreach ($entries as $index => $entry) {
            $admit = trim($fields[self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, $index)] ?? '');
            if (!in_array($admit, ['', self::ON, self::OFF], \true)) {
                $errors[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE] = UserMessage::FieldInvalid;
            }
            $values[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE][$entry->id] = $admit === '' ? null : $admit === self::ON;
            $role = trim($fields[self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE, $index)] ?? '');
            $offered = array_map(static fn(RoleInfo $info): string => $info->role, $roles[$entry->id] ?? []);
            if ($role !== '' && !in_array($role, $offered, \true)) {
                $errors[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] = UserMessage::FieldInvalid;
            }
            $values[\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE][$entry->id] = $role === '' ? null : $role;
        }
        return [$errors === [] ? $values : [], $errors];
    }
    /**
     * Lists the pools that can get new accounts.
     *
     * @return list<AccountPoolInfo> The pools without permanent backend access.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function newAccountPools(): array
    {
        return array_values(array_filter($this->pools->pools(), static fn(AccountPoolInfo $pool): bool => !$pool->alwaysBackendAccess));
    }
    /**
     * Lists the roles that can be the default role, by pool.
     *
     * @param list<AccountPoolInfo> $pools The pools that can get new accounts.
     *
     * @return array<string, list<RoleInfo>> The roles without backend access of each pool
     *                                       (ANF-KERN-607 (2)).
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function roles(array $pools): array
    {
        $roles = [];
        foreach ($pools as $pool) {
            $roles[$pool->pool] = array_values(array_filter($this->pools->roles($pool->pool), static fn(RoleInfo $role): bool => !$role->backendAccess));
        }
        return $roles;
    }
    /**
     * Lists the identifiers of the areas.
     *
     * @return list<string> The areas.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function areaIds(): array
    {
        $ids = [];
        foreach ($this->areas->areas() as $area) {
            if (preg_match(\TuurioId\Core\Settings\Api\SettingsCatalog::AREA_PATTERN, $area->area) === 1) {
                $ids[] = $area->area;
            }
        }
        return $ids;
    }
    /**
     * Reads a form submission of an administrator of the installation.
     *
     * @param ServerRequestInterface     $request The submission.
     * @param string                     $purpose The purpose the form must have.
     * @param list<string>               $names   The form's fields.
     * @param array<string, string>|null $fields  Receives the fields read.
     *
     * @param-out array<string, string> $fields
     *
     * @return HostSession|null The session, or null if the form is refused.
     *
     * @throws \RuntimeException If the store or the binding fail.
     */
    private function redeemed(ServerRequestInterface $request, string $purpose, array $names, ?array &$fields): ?HostSession
    {
        $fields = [];
        try {
            $fields = FormFields::fromPost($request, $names, self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            // Not a form post, or not of the form's shape: refused and logged like a wrong value (ANF-KERN-433).
            $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'not a valid form submission']);
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->administrator();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'form refused or no administrator']);
            return null;
        }
        return $current;
    }
    /**
     * Returns the session of an administrator of the installation, read fresh.
     *
     * @return HostSession|null The session, or null.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function administrator(): ?HostSession
    {
        $current = $this->sessions->current();
        return $current !== null && $this->accounts->status($current->account)->administersInstallation() ? $current : null;
    }
    /**
     * Takes the messages of refused fields, once.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return array<string, UserMessage> The messages by setting name.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function takeErrors(string $sessionId): array
    {
        $stored = $this->store->take(self::errorsKey($sessionId));
        if ($stored === null) {
            return [];
        }
        try {
            $decoded = StrictJson::decodeObject($stored);
        } catch (InvalidInput) {
            return [];
        }
        $errors = [];
        foreach ($decoded as $name => $value) {
            $message = is_string($value) ? UserMessage::tryFrom($value) : null;
            if (is_string($name) && $message !== null) {
                $errors[$name] = $message;
            }
        }
        return $errors;
    }
    /**
     * Returns the store key of a session's refused fields.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return string The key; it holds only a digest of the identifier.
     */
    private static function errorsKey(string $sessionId): string
    {
        return 'tuurio-id:settings:errors:' . hash('sha256', $sessionId);
    }
    /**
     * Returns the page an answer leads to.
     *
     * @param string $page The page the binding named.
     *
     * @return string The page if it belongs to this website; otherwise the start page (ANF-KERN-312).
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Logs an unexpected failure and redirects with the message that nothing could be saved.
     *
     * @param string     $target     The page.
     * @param \Throwable $unexpected The failure; only its class is logged.
     *
     * @return ResponseInterface The redirect.
     */
    private function unexpected(string $target, \Throwable $unexpected): ResponseInterface
    {
        $this->logger->error('tuurio-id.settings.unexpected-error', ['error' => $unexpected::class]);
        return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
    }
}

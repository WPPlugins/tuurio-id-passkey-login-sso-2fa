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
use TuurioId\Core\Settings\Internal\SettingsFile;
use TuurioId\Core\Settings\Internal\SiteChoices;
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
     * Separates the session from the part of the form in the data of the protection value.
     */
    private const PART_SEPARATOR = "\n";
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
     * The areas, pools, roles and entry points the settings can name.
     */
    private readonly SiteChoices $choices;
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
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, AccountPools $pools, private readonly SiteAreas $areas, private readonly AccountLinks $links, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly CoreResponses $responses, LoggerInterface $logger, private readonly \Closure $submit, private readonly ?EntryPoints $entryPoints = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->choices = new SiteChoices($pools, $areas, $entryPoints);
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
     * A form with a part ({@see SettingsPart}) shows only the settings and entry points of the part, and
     * its protection value carries the part, so that saving it changes nothing outside the part
     * (ANF-KERN-615 (2)).
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param string|null            $area    The area whose settings to show, or null for those of the
     *                                        installation; an unknown area shows nothing.
     * @param SettingsPart|null      $part    The part of the settings the form holds, or null for all of
     *                                        the scope and every entry point.
     *
     * @return SettingsForm The page state.
     *
     * @throws \RuntimeException If the binding or the store fails.
     */
    public function page(ServerRequestInterface $request, ?string $area = null, ?\TuurioId\Core\Settings\Api\SettingsPart $part = null): \TuurioId\Core\Settings\Api\SettingsForm
    {
        $current = $this->administrator();
        if ($current === null || $area !== null && !in_array($area, $this->choices->areaIds(), \true)) {
            return new \TuurioId\Core\Settings\Api\SettingsForm(\false);
        }
        $stored = $this->settings->snapshot();
        $scope = self::formSettings($area, $part);
        $pools = $area === null ? [] : $this->choices->newAccountPools();
        $entries = $area === null ? [] : $this->choices->entries($part);
        $values = [];
        foreach ($entries === [] ? [] : [\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, \TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE] as $name) {
            foreach ($entries as $entry) {
                $values[$name][$entry->id] = \TuurioId\Core\Settings\Api\CoreSettings::entryValueIn($stored, $name, (string) $area, $entry->id);
            }
        }
        foreach ($scope as $setting) {
            $values[$setting->name] = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? array_combine(array_map(static fn(AccountPoolInfo $pool): string => $pool->pool, $pools), array_map(static fn(AccountPoolInfo $pool): ?string => \TuurioId\Core\Settings\Api\CoreSettings::defaultRoleIn($stored, (string) $area, $pool->pool), $pools)) : \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $setting->name, $area);
        }
        $form = $this->formTokens->issue($request, self::PURPOSE, self::issuedFor($current->id, $part), self::FORM_SECONDS);
        [$cookie, $value] = explode('=', explode(';', $form->bindingCookie, 2)[0], 2) + ['', ''];
        $sameBrowser = $request->withCookieParams([$cookie => $value] + $request->getCookieParams());
        return new \TuurioId\Core\Settings\Api\SettingsForm(
            \true,
            $area,
            $scope,
            $values,
            $pools,
            $area === null ? [] : $this->choices->roles($pools),
            $this->areas->areas(),
            $this->takeErrors($current->id),
            $area === null && \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, \TuurioId\Core\Settings\Api\CoreSettings::FOUR_EYES) !== \true && $this->links->anotherAdministratorCanApprove(),
            // Before the change of the tenant domain is offered, the warning about passkeys (ANF-KERN-135).
            $area === null && \TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($stored) === \TuurioId\Core\Settings\Api\SetupState::Connected ? [UserMessage::TenantChangePasskeyWarning, UserMessage::SettingsTenantChangeOffer] : [],
            $form,
            $this->formTokens->issue($sameBrowser, self::PURPOSE_IMPORT, $current->id, self::FORM_SECONDS),
            $entries,
            $this->choices->entryRoles($entries)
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
            $pools = $this->choices->newAccountPools();
            $names = [FormTokens::FIELD, self::AREA_FIELD];
            foreach (\TuurioId\Core\Settings\Api\SettingsCatalog::all() as $setting) {
                $names[] = self::fieldName($setting->name);
            }
            foreach (array_keys($pools) as $index) {
                $names[] = self::roleField($index);
            }
            foreach (array_keys($this->choices->entries()) as $index) {
                $names[] = self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, $index);
                $names[] = self::entryField(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE, $index);
            }
            $current = $this->redeemed($request, self::PURPOSE, $names, $fields, $part);
            if ($current === null) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            $area = ($fields[self::AREA_FIELD] ?? '') === '' ? null : $fields[self::AREA_FIELD];
            if ($area !== null && !in_array($area, $this->choices->areaIds(), \true)) {
                return $this->responses->withMessage($target, UserMessage::SetupExpired);
            }
            // Only the fields of the form's part count; a tick box outside it is not "off" (ANF-KERN-615 (2)).
            $entries = $this->choices->entries($part);
            [$entered, $errors] = $this->entered($fields, $area, $pools, $part);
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
            return $this->handOn($this->changes($entered, $area), $request, $target);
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
        $pools = $this->choices->newAccountPools();
        $areas = $this->choices->areaIds();
        $values = [];
        foreach (\TuurioId\Core\Settings\Api\SettingsCatalog::all() as $setting) {
            if ($setting->scope === \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION) {
                $values[$setting->name] = \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $setting->name);
                continue;
            }
            $map = [];
            if ($setting->byEntry) {
                // The values of the entry points as stored, for the areas of this installation
                // (ANF-KERN-144); nothing of the default role of the pools belongs here. An entry
                // point of the system itself has no setting of its own (ANF-KERN-607), so a file
                // never carries a value the import would refuse.
                $system = $this->entryPoints?->systemEntryPoints() ?? [];
                $entries = $stored[$setting->name] ?? null;
                foreach (is_array($entries) ? $entries : [] as $key => $value) {
                    [$area, $entry] = array_pad(explode('|', (string) $key, 2), 2, '');
                    if (in_array($area, $areas, \true) && !in_array($entry, $system, \true) && $setting->accepts($value)) {
                        $map[(string) $key] = $value;
                    }
                }
                $values[$setting->name] = (object) array_filter($map, static fn(mixed $value): bool => $value !== null);
                continue;
            }
            foreach ($areas as $area) {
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
            $values = SettingsFile::read($this->choices, $fields[self::FILE_FIELD] ?? '');
            if ($values === null) {
                $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'settings file refused', 'account' => $current->account->id, 'pool' => $current->account->pool]);
                return $this->responses->withMessage($target, UserMessage::SettingsImportInvalid);
            }
            $stored = $this->settings->snapshot();
            $keys = [$this->choices->areaIds(), array_map(static fn(AccountPoolInfo $pool): string => $pool->pool, $this->choices->newAccountPools())];
            $changes = [];
            foreach ($values as $name => $value) {
                if (SettingsFile::sameAsStored($stored, $name, $value)) {
                    continue;
                }
                $change = SettingsFile::entriesOf($stored, $name, $value, $this->entryPoints?->systemEntryPoints() ?? [], $keys);
                // A map that names every entry as stored, in another order, changes nothing.
                if ($change !== [] || $value === []) {
                    $changes[$name] = $change;
                }
            }
            return $this->handOn($changes, $request, $target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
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
     * @param array<string, mixed> $entered The entered values of the scope by name; for the default role
     *                                      a map from pool to role or null.
     * @param string|null          $area    The area of the form, or null for the installation.
     *
     * @return array<string, mixed> Only the settings whose value for this scope changed; for a setting of
     *                              the area only the changed entries, `null` removing one, also while it
     *                              is stored as one value for every area: the write path reads that value
     *                              as a map at the moment of writing ({@see SettingsCatalog::merged()}).
     *
     * @throws \RuntimeException If the settings cannot be read.
     */
    private function changes(array $entered, ?string $area): array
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
                // Only the entries of this area change: they alone are handed on, and the write path puts
                // them into the map as stored then, so those of other areas stay (ANF-KERN-615).
                $entries = [];
                foreach ($value as $entry => $new) {
                    if ($new !== \TuurioId\Core\Settings\Api\CoreSettings::entryValueIn($stored, $name, $area, (string) $entry)) {
                        $entries[$area . '|' . $entry] = $new;
                    }
                }
                if ($entries !== []) {
                    $changes[$name] = $entries;
                }
                continue;
            }
            if ($area === null) {
                if (($value ?? $setting->default) !== \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name)) {
                    $changes[$name] = $value;
                }
                continue;
            }
            $entries = [];
            foreach ($setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE && is_array($value) ? $value : [$area => $value] as $key => $new) {
                $key = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? $area . '|' . $key : (string) $key;
                $old = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ROLE ? \TuurioId\Core\Settings\Api\CoreSettings::defaultRoleIn($stored, $area, explode('|', $key, 2)[1]) : \TuurioId\Core\Settings\Api\CoreSettings::valueIn($stored, $name, $area);
                if (($new ?? $setting->default) !== $old) {
                    $entries[$key] = $new;
                }
            }
            if ($entries !== []) {
                // Only the changed entries go on; the write path merges them with the map as stored then,
                // and reads one value for every area as its map at that moment (ANF-KERN-615 (1)).
                $changes[$name] = $entries;
            }
        }
        return $changes;
    }
    /**
     * Reads the entered values of one scope from the form.
     *
     * @param array<string, string> $fields The form's fields.
     * @param string|null           $area   The area of the form, or null for the installation.
     * @param list<AccountPoolInfo> $pools  The pools that can get new accounts.
     * @param SettingsPart|null     $part   The part of the settings the form holds, or null for all.
     *
     * @return array{array<string, mixed>, array<string, UserMessage>} The values by name, and the message
     *                                                                 of each refused field.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function entered(array $fields, ?string $area, array $pools, ?\TuurioId\Core\Settings\Api\SettingsPart $part): array
    {
        $values = [];
        $errors = [];
        $roles = $this->choices->roles($pools);
        foreach (self::formSettings($area, $part) as $setting) {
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
            $raw = $fields[self::fieldName($setting->name)] ?? '';
            // Sender details keep their line breaks, in the one form of a line feed (ANF-KERN-616 (10)).
            $raw = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::SENDER ? trim(str_replace(["\r\n", "\r"], "\n", $raw)) : trim($raw);
            // An address of an imprint entered without a scheme is read with `https://` in front, as the
            // setup reads it (ANF-KERN-616 (3)).
            $raw = $setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ADDRESS ? \TuurioId\Core\Settings\Api\CoreSettings::imprintAddress($raw) : $raw;
            $value = match ($setting->type) {
                \TuurioId\Core\Settings\Api\SettingDefinition::BOOL => $raw === self::ON,
                \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT => $raw === '' ? null : (preg_match('/^\d{1,9}$/D', $raw) === 1 ? (int) $raw : \false),
                \TuurioId\Core\Settings\Api\SettingDefinition::IP_LIST => $raw === '' ? [] : preg_split('/[\s,]+/', $raw, -1, \PREG_SPLIT_NO_EMPTY),
                \TuurioId\Core\Settings\Api\SettingDefinition::IMAGE => $raw === '' ? null : (preg_match('/^\d{1,18}$/D', $raw) === 1 ? (int) $raw : \false),
                \TuurioId\Core\Settings\Api\SettingDefinition::COLOR => $raw === '' ? null : strtolower($raw),
                default => $raw === '' ? null : $raw,
            };
            // An address of an imprint must be a page of the website of this area over HTTPS
            // (ANF-KERN-616 (3), ANF-KERN-742 (e), (12)); the message names the address it starts with.
            if ($setting->type === \TuurioId\Core\Settings\Api\SettingDefinition::ADDRESS && $value !== null && (!$setting->accepts($value) || !is_string($value) || !$this->choices->fitsArea($value, $area))) {
                $errors[$setting->name] = UserMessage::ImprintNotOwnSite;
                continue;
            }
            if ($value === \false && $setting->type !== \TuurioId\Core\Settings\Api\SettingDefinition::BOOL || !$setting->accepts($value)) {
                $errors[$setting->name] = UserMessage::FieldInvalid;
                continue;
            }
            $values[$setting->name] = $value;
        }
        return [$values, $errors];
    }
    /**
     * Lists the settings one form shows as fields of their own.
     *
     * The settings of an entry point are not among them; they are shown per entry point
     * ({@see SettingsForm::$entries}, ANF-KERN-144).
     *
     * @param string|null       $area The area of the form, or null for the installation.
     * @param SettingsPart|null $part The part of the settings the form holds, or null for all.
     *
     * @return list<SettingDefinition> The settings of the scope without those of the entry points, only
     *                                 those of the part.
     */
    private static function formSettings(?string $area, ?\TuurioId\Core\Settings\Api\SettingsPart $part = null): array
    {
        return array_values(array_filter(\TuurioId\Core\Settings\Api\SettingsCatalog::ofScope($area === null ? \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION : \TuurioId\Core\Settings\Api\SettingDefinition::AREA), static fn(\TuurioId\Core\Settings\Api\SettingDefinition $setting): bool => !$setting->byEntry && ($part === null || $part->holds($setting))));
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
        $roles = $this->choices->entryRoles($entries);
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
     * Reads a form submission of an administrator of the installation.
     *
     * The protection value names the session it was issued for and, for a form of a part, the part
     * ({@see self::issuedFor()}); the part comes from there, never from the submission (ANF-KERN-615 (2)).
     *
     * @param ServerRequestInterface     $request The submission.
     * @param string                     $purpose The purpose the form must have.
     * @param list<string>               $names   The form's fields.
     * @param array<string, string>|null $fields  Receives the fields read.
     * @param SettingsPart|null          $part    Receives the part of the form, or null for a form of
     *                                            every setting.
     *
     * @param-out array<string, string> $fields
     *
     * @return HostSession|null The session, or null if the form is refused.
     *
     * @throws \RuntimeException If the store or the binding fail.
     */
    private function redeemed(ServerRequestInterface $request, string $purpose, array $names, ?array &$fields, ?\TuurioId\Core\Settings\Api\SettingsPart &$part = null): ?HostSession
    {
        $fields = [];
        $part = null;
        try {
            $fields = FormFields::fromPost($request, $names, self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            // Not a form post, or not of the form's shape: refused and logged like a wrong value (ANF-KERN-433).
            $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'not a valid form submission']);
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->administrator();
        [$session, $key] = explode(self::PART_SEPARATOR, $issuedFor ?? '', 2) + ['', null];
        $part = $key === null ? null : \TuurioId\Core\Settings\Api\SettingsPart::fromKey($key);
        if ($issuedFor === null || $current === null || !hash_equals($session, $current->id) || $key !== null && $part === null) {
            $this->logger->notice('tuurio-id.settings.refused', ['reason' => 'form refused or no administrator']);
            return null;
        }
        return $current;
    }
    /**
     * Returns what the protection value of the settings form is issued for: the session, and the part of
     * a form of a part.
     *
     * @param string            $session The identifier of the session.
     * @param SettingsPart|null $part    The part of the form, or null for every setting.
     *
     * @return string The data of the protection value.
     */
    private static function issuedFor(string $session, ?\TuurioId\Core\Settings\Api\SettingsPart $part): string
    {
        return $part === null ? $session : $session . self::PART_SEPARATOR . $part->key();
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

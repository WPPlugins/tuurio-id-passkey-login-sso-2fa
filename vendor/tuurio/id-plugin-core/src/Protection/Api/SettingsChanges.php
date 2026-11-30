<?php

/**
 * Changes of the plugin's settings: safe ones at once, weakening ones only after the core's checks.
 *
 * Use case UC-02, steps 1 to 3, error F2. Requirements ANF-KERN-608 (a weakening change needs a renewed
 * sign-in, with the four-eyes approval switched on the approval of a second administrator, and is
 * reported to every administrator afterwards; changes in the safe direction take effect at once; every
 * change is logged with person, time, old and new value), ANF-KERN-404 (the own password sign-in is
 * switched off only by an administrator whose own account is linked), ANF-KERN-140 (2) (settings of the
 * installation only by administrators of the whole installation), ANF-KERN-615 (one write path: read
 * fresh, write only the fields of the change) and ANF-KERN-609 (an import counts as a change).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\HostSettings;
use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The entrance of the settings page for every change of the settings, and the handler of
 * {@see CriticalOperation::WeakenSettings}.
 *
 * The settings page checks its form and hands the changed fields to {@see self::submit()}. Changes in the
 * safe direction are written at once through the one write path; the weakening ones
 * ({@see SettingsChangeRules::weakens()}) go as one request to {@see CriticalOperations}, and this class,
 * registered as the handler of {@see CriticalOperation::WeakenSettings}, writes them only after the
 * renewed sign-in and, where switched on, the approval. The write compares, inside the write path, the
 * values the request relied on with the stored ones, so a setting someone changed in between is not
 * overwritten (ANF-KERN-615); then every administrator gets a mail. Every written field is logged with
 * person, time, old and new value; the approver, where there is one, is named too.
 *
 * Module description: see {@see ProtectionModule}.
 */
final class SettingsChanges implements \TuurioId\Core\Protection\Api\CriticalOperationHandler
{
    /**
     * Name of the payload field that carries the changes.
     */
    private const PAYLOAD = 'changes';
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the entrance.
     *
     * @param CriticalOperations $critical          The entrance for critical operations.
     * @param SettingsWriter     $writer            The one write path of the settings.
     * @param SettingsSource     $source            The stored settings.
     * @param AccountDirectory   $accounts          The website's accounts.
     * @param AccountLinks       $links             Lookup of account links.
     * @param HostSessions       $sessions          The host's sessions.
     * @param AdministratorMail  $administratorMail The one definition of the recipients of mails to
     *                                              administrators.
     * @param AuditLog           $audit             The log store.
     * @param SiteContext        $site              The website and the current request.
     * @param CoreResponses      $responses         Builder of redirects.
     * @param Clock              $clock             The clock.
     * @param LoggerInterface    $logger            The log.
     * @param HostSettings|null  $hostSettings      The settings the binding registered: a change in the
     *                                              direction their registration names as weakening
     *                                              goes the way of the weakening ones (ANF-KERN-734);
     *                                              null for a binding without settings of its own.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperations $critical, private readonly SettingsWriter $writer, private readonly SettingsSource $source, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly HostSessions $sessions, private readonly AdministratorMail $administratorMail, private readonly AuditLog $audit, private readonly SiteContext $site, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, private readonly ?HostSettings $hostSettings = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Creates the entrance and registers it as the handler of {@see CriticalOperation::WeakenSettings}.
     *
     * The way a binding builds this class: the core registers the handlers of the operations it runs
     * itself, so no binding can leave this one out (ANF-KERN-422). Called once while the binding builds
     * the core's services.
     *
     * @param CriticalOperationRegistry $registry          The register of critical operations.
     * @param CriticalOperations        $critical          The entrance for critical operations.
     * @param SettingsWriter            $writer            The one write path of the settings.
     * @param SettingsSource            $source            The stored settings.
     * @param AccountDirectory          $accounts          The website's accounts.
     * @param AccountLinks              $links             Lookup of account links.
     * @param HostSessions              $sessions          The host's sessions.
     * @param AdministratorMail         $administratorMail The one definition of the recipients of mails
     *                                                     to administrators.
     * @param AuditLog                  $audit             The log store.
     * @param SiteContext               $site              The website and the current request.
     * @param CoreResponses             $responses         Builder of redirects.
     * @param Clock                     $clock             The clock.
     * @param LoggerInterface           $logger            The log.
     * @param HostSettings|null         $hostSettings      The settings the binding registered, or null.
     *
     * @return self The entrance of the settings page.
     *
     * @throws \LogicException If the operation has a handler already.
     */
    public static function register(\TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, \TuurioId\Core\Protection\Api\CriticalOperations $critical, SettingsWriter $writer, SettingsSource $source, AccountDirectory $accounts, AccountLinks $links, HostSessions $sessions, AdministratorMail $administratorMail, AuditLog $audit, SiteContext $site, \TuurioId\Core\Protection\Api\CoreResponses $responses, Clock $clock, LoggerInterface $logger, ?HostSettings $hostSettings = null): self
    {
        $changes = new self($critical, $writer, $source, $accounts, $links, $sessions, $administratorMail, $audit, $site, $responses, $clock, $logger, $hostSettings);
        $registry->registerCore(\TuurioId\Core\Protection\Api\CriticalOperation::WeakenSettings, $changes);
        return $changes;
    }
    /**
     * Applies the changes of the settings page.
     *
     * @param ServerRequestInterface $browser      The request of the browser, after the settings page
     *                                             checked its form.
     * @param array<string, mixed>   $changes      The changed fields with their new values.
     * @param string                 $settingsPage The settings page.
     *
     * @return ResponseInterface The redirect to the settings page with {@see UserMessage::SettingsSaved};
     *                           or, if a change weakens the protection, the answer of
     *                           {@see CriticalOperations::begin()} for those changes, after the safe ones
     *                           were written.
     */
    public function submit(ServerRequestInterface $browser, array $changes, string $settingsPage): ResponseInterface
    {
        $site = $this->site->currentSite();
        $target = $site->contains($settingsPage) ? $settingsPage : $site->homeUrl;
        try {
            $current = $this->sessions->current();
            if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
                return $this->refused($target, UserMessage::CriticalOperationNotAllowed, 'acting account is no administrator of the whole installation');
            }
            $actor = $current->account;
            if (($changes[CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED] ?? null) === \false && !$this->links->isUsableLinkedBackendAccount($actor)) {
                return $this->refused($target, UserMessage::SettingsOwnAccountNotLinked, 'own account not linked; switching off the password sign-in would lock the administrator out');
            }
            // The safe changes are written on the state they were classified on; a change that weakens
            // the state found there goes the way of the weakening ones.
            $stored = [];
            $weakening = $this->writeSafe($changes, $actor, $stored);
            $areas = [];
            foreach ($weakening as $name => $value) {
                $host = $this->hostSettings;
                $areas = array_merge($areas, match (\true) {
                    $host !== null && $host->find($name) !== null => $host->weakerAreas($name, $stored, $value),
                    in_array($name, \TuurioId\Core\Protection\Api\SettingsChangeRules::AREA_SETTINGS, \true) => \TuurioId\Core\Protection\Api\SettingsChangeRules::weakerAreas($name, $stored, $value),
                    default => [\TuurioId\Core\Protection\Api\SettingsChangeRules::OTHER_AREAS],
                });
            }
            // A change that weakens exactly one named area concerns that area (ANF-KERN-140); every
            // other weakening change concerns the whole installation.
            $areas = array_values(array_unique($areas));
            $area = count($areas) === 1 && $areas[0] !== \TuurioId\Core\Protection\Api\SettingsChangeRules::OTHER_AREAS ? $areas[0] : null;
            if ($weakening === []) {
                return $this->responses->withMessage($target, UserMessage::SettingsSaved);
            }
            return $this->critical->begin($browser, new \TuurioId\Core\Protection\Api\OperationRequest(\TuurioId\Core\Protection\Api\CriticalOperation::WeakenSettings->value, 'settings', [self::PAYLOAD => StrictJson::encode($weakening)], UserMessage::SettingsWeakenSummary, [SettingsCatalog::describe($weakening, $this->hostSettings)], $area), $target);
        } catch (InvalidInput $invalid) {
            return $this->refused($target, UserMessage::SettingsInvalid, $invalid->getMessage());
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.settings.unexpected-error', ['error' => $unexpected::class]);
            return $this->responses->withMessage($target, UserMessage::CriticalOperationFailed);
        }
    }
    /**
     * {@inheritDoc}
     */
    public function state(\TuurioId\Core\Protection\Api\OperationRequest $request): string
    {
        return self::fingerprint($this->source->read(), array_keys(self::changesOf($request)));
    }
    /**
     * {@inheritDoc}
     */
    public function execute(\TuurioId\Core\Protection\Api\OperationRequest $request, \TuurioId\Core\Protection\Api\OperationActors $actors, string $expectedState): bool
    {
        $changes = self::changesOf($request);
        $written = $this->write($changes, $expectedState, $actors->requester, $actors->approver);
        if ($written === null) {
            return \false;
        }
        try {
            // The e-mail names who weakened which setting and leads to the security rules (ANF-KERN-130).
            $home = $this->site->currentSite()->homeUrl;
            $this->administratorMail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::SettingsWeakenedSubject, UserMessage::SettingsWeakenedBody, [MessageValues::host($home), $this->administratorMail->accountName($actors->requester), $home, SettingsCatalog::describe($written, $this->hostSettings), $this->administratorMail->pageAddress(AdminPage::SettingsSecurity) ?: $home]);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.settings.mail-failed', ['error' => $failure::class]);
        }
        return \true;
    }
    /**
     * Writes the changes that do not weaken the protection and returns the others (ANF-KERN-608).
     *
     * The classification happens inside the one write path, on the settings as stored at the moment of
     * writing (ANF-KERN-615): a value that was safe against an earlier read but weakens a setting that
     * another administrator tightened meanwhile is not written here, but returned for the critical
     * operation (ANF-KERN-136).
     *
     * @param array<string, mixed> $changes The changed fields with their new values.
     * @param AccountRef           $actor   Who asked for them.
     * @param array<string, mixed> $stored  Receives the settings the classification relied on.
     *
     * @return array<string, mixed> The changes that weaken the protection, not written.
     *
     * @throws InvalidInput      If a field is not writable with its value; nothing is written then.
     * @throws \RuntimeException If the settings cannot be stored.
     */
    private function writeSafe(array $changes, AccountRef $actor, array &$stored): array
    {
        $weakening = [];
        $hostSettings = $this->hostSettings;
        $written = $this->writer->change(static function (array $current) use ($changes, $hostSettings, &$stored, &$weakening): array {
            $stored = $current;
            $weakening = [];
            $safe = [];
            foreach ($changes as $name => $value) {
                if (\TuurioId\Core\Protection\Api\SettingsChangeRules::weakens($name, $current, $value) || ($hostSettings?->weakens($name, $current, $value) ?? \false)) {
                    $weakening[$name] = $value;
                } else {
                    $safe[$name] = $value;
                }
            }
            return $safe;
        });
        $this->logChanges($written, $stored, $actor, null);
        return $weakening;
    }
    /**
     * Writes changes through the one write path and logs each field.
     *
     * @param array<string, mixed> $changes       The fields and their new values.
     * @param string|null          $expectedState The state the changes rely on, compared inside the
     *                                            write; null to write without comparing.
     * @param AccountRef           $actor         Who asked for them.
     * @param AccountRef|null      $approver      Who approved them, if anyone.
     *
     * @return array<string, mixed>|null The written fields, or null if the state differed and nothing
     *                                   was written.
     *
     * @throws InvalidInput      If a field is not writable with its value; nothing is written then.
     * @throws \RuntimeException If the settings cannot be stored.
     */
    private function write(array $changes, ?string $expectedState, AccountRef $actor, ?AccountRef $approver): ?array
    {
        $before = [];
        $matches = \true;
        $this->writer->change(static function (array $stored) use ($changes, $expectedState, &$before, &$matches): array {
            if ($expectedState !== null && !hash_equals($expectedState, self::fingerprint($stored, array_keys($changes)))) {
                $matches = \false;
                return [];
            }
            $before = $stored;
            return $changes;
        });
        if (!$matches) {
            return null;
        }
        $this->logChanges($changes, $before, $actor, $approver);
        return $changes;
    }
    /**
     * Logs each written field with its previous and new value (ANF-KERN-631).
     *
     * @param array<string, mixed> $changes  The written fields and their new values.
     * @param array<string, mixed> $before   The settings before the write.
     * @param AccountRef           $actor    Who asked for them.
     * @param AccountRef|null      $approver Who approved them, if anyone.
     */
    private function logChanges(array $changes, array $before, AccountRef $actor, ?AccountRef $approver): void
    {
        foreach ($changes as $name => $value) {
            $details = ['setting' => $name, 'previous' => self::text($before[$name] ?? null), 'value' => self::text($value)];
            if ($approver !== null) {
                $details['approver'] = $approver->pool . '|' . $approver->id;
            }
            try {
                $this->audit->append(new AuditEntry($this->clock->now(), 'settings.changed', $actor, null, null, null, null, $details));
            } catch (\Throwable $failure) {
                $this->logger->error('tuurio-id.settings.audit-failed', ['error' => $failure::class]);
            }
        }
    }
    /**
     * Reads the changes of a request.
     *
     * @param OperationRequest $request The request.
     *
     * @return array<string, mixed> The fields and their new values.
     *
     * @throws InvalidInput If the payload is unreadable.
     */
    private static function changesOf(\TuurioId\Core\Protection\Api\OperationRequest $request): array
    {
        $changes = [];
        foreach (StrictJson::decodeObject($request->payload[self::PAYLOAD] ?? '') as $name => $value) {
            $changes[(string) $name] = $value;
        }
        return $changes;
    }
    /**
     * Describes the stored values of some settings.
     *
     * @param array<string, mixed> $stored The stored settings.
     * @param list<string>         $names  The settings.
     *
     * @return string A hash of their values; a setting that is not stored counts as absent.
     */
    private static function fingerprint(array $stored, array $names): string
    {
        $values = [];
        foreach ($names as $name) {
            $values[$name] = array_key_exists($name, $stored) ? ['v' => $stored[$name]] : [];
        }
        ksort($values);
        return hash('sha256', StrictJson::encode($values));
    }
    /**
     * Writes a value for the log.
     *
     * @param mixed $value The value.
     *
     * @return string Its JSON, or `null` for a setting that was not stored; never longer than 1000
     *                bytes.
     */
    private static function text(mixed $value): string
    {
        $text = json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE);
        return substr(is_string($text) ? $text : 'null', 0, 1000);
    }
    /**
     * Logs a refusal and redirects with its message; nothing was written.
     *
     * @param string      $target  The settings page.
     * @param UserMessage $message The message.
     * @param string      $reason  Why, for the log.
     *
     * @return ResponseInterface The redirect.
     */
    private function refused(string $target, UserMessage $message, string $reason): ResponseInterface
    {
        $this->logger->notice('tuurio-id.settings.refused', ['reason' => $reason]);
        return $this->responses->withMessage($target, $message);
    }
}

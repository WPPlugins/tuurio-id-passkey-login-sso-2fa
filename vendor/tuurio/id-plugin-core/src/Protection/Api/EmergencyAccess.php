<?php

/**
 * The emergency access that opens only with access to the server.
 *
 * Use case UC-24, steps 5 to 7, errors F2 to F6; UC-25 F8 (no four-eyes approval). Requirements
 * ANF-KERN-406 (a page only while an acceptable code is set and not expired; code and user name or
 * e-mail address of an account with backend access sign in to that account; once, for 60 minutes from
 * the first recognition, closed after 5 failed attempts until the value changes; works without Tuurio),
 * ANF-KERN-407 (every use and every failed attempt logged and mailed to every account with backend
 * access; a warning while the value is set; the session ends with the period), ANF-KERN-426 (the
 * checklist appears again), ANF-KERN-137 (only a check value of the code is kept, without reference to
 * a person, until the value changes), ANF-KERN-428, ANF-KERN-429, ANF-KERN-430 (address of the visitor
 * for the log) and ANF-KERN-432; "Fristen Block 4a".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\ClientAddressSource;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Binding\Api\ServerConfiguration;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Diagnostics\Api\EmergencyAccessCheck;
use TuurioId\Core\Diagnostics\Api\LogIpAddress;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Opens the emergency access page, signs in through it, and reports its state.
 *
 * The system binding offers the page at an address of its own outside the backend and calls
 * {@see self::page()} to show it and {@see self::submit()} for its form. It shows
 * {@see self::notices()} in the backend and the diagnosis and runs this class as a periodic task. Nothing
 * here asks Tuurio: the emergency access works while Tuurio is unreachable and after a failed update of
 * the plugin, because it needs only the server's configuration, the durable store and the host's
 * sessions (ANF-KERN-406 (4)).
 *
 * The core keeps per code one entry in the durable store, under the code's check value
 * ({@see EmergencyAccessCode::checkValue()}): when it first recognised the value, how many attempts
 * failed and whether it was used. The entry carries no account and no address, and it stays while the
 * same value is configured, so a used, expired or closed code stays closed across clean-ups and
 * restarts; a new value starts a new entry, and the entries of earlier values are deleted
 * (ANF-KERN-137). Changes of the entry go through compare-and-replace, so of two attempts at the same
 * time only one uses the code, and no failed attempt is lost. The code is marked as
 * used before the session starts: if the host fails afterwards, the code is gone and the operator sets
 * a new one, but it never opens twice.
 *
 * Wrong code, unknown account, an account without backend access, a locked account and an ambiguous
 * e-mail address count alike as a failed attempt and get the same answer.
 *
 * Module description: see {@see ProtectionModule}.
 */
final class EmergencyAccess implements PeriodicTask, EmergencyAccessCheck
{
    /**
     * Collection of the durable store with one entry per code.
     */
    public const COLLECTION = 'emergency-access';
    /**
     * Period of the code from its first recognition: 60 minutes ("Fristen Block 4a").
     */
    public const VALIDITY_SECONDS = 3600;
    /**
     * Failed attempts that close the emergency access until the value changes ("Fristen Block 4a").
     */
    public const MAX_FAILURES = 5;
    /**
     * Purpose of the form's protection value.
     */
    public const PURPOSE = 'emergency_access';
    /**
     * Name of the code field.
     */
    public const CODE_FIELD = 'tuurio-id-emergency-code';
    /**
     * Name of the field with the user name or e-mail address.
     */
    public const ACCOUNT_FIELD = 'tuurio-id-emergency-account';
    /**
     * Validity of the form's protection value: 30 minutes.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Name of the periodic task.
     */
    public const TASK_NAME = 'emergency-access';
    /**
     * Largest number of entries one clean-up reads.
     */
    private const PAGE = 100;
    /**
     * Version of the stored entry.
     */
    private const FORMAT = 1;
    /**
     * Rounds of compare-and-replace before an attempt gives up.
     */
    private const ROUNDS = 5;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the emergency access.
     *
     * @param ServerConfiguration $configuration     The server's configuration with the code.
     * @param DurableStore        $durable           Holds the entry per code.
     * @param AccountDirectory    $accounts          The website's accounts.
     * @param AccountProfile      $profiles          Finds an account by its user name.
     * @param HostSessions        $sessions          The host's sessions.
     * @param FormTokens          $formTokens        Protection values of the core's forms.
     * @param AdministratorMail   $administratorMail The one definition of the recipients of mails to
     *                                               administrators.
     * @param AuditLog            $audit             The log store.
     * @param HardeningChecklist  $hardening         The checklist, reopened after a use.
     * @param SiteContext         $site              The website and the current request.
     * @param CoreSettings             $settings          The settings, for the trusted proxies.
     * @param CoreResponses            $responses         Builder of redirects.
     * @param Clock                    $clock             The clock.
     * @param LoggerInterface          $logger            The log.
     * @param ClientAddressSource|null $addresses         The host's own resolution of the visitor's
     *                                                    address, if the binding offers one; it then
     *                                                    counts alone ({@see ClientIp}).
     */
    public function __construct(private readonly ServerConfiguration $configuration, private readonly DurableStore $durable, private readonly AccountDirectory $accounts, private readonly AccountProfile $profiles, private readonly HostSessions $sessions, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly AdministratorMail $administratorMail, private readonly AuditLog $audit, private readonly \TuurioId\Core\Protection\Api\HardeningChecklist $hardening, private readonly SiteContext $site, private readonly CoreSettings $settings, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger, private readonly ?ClientAddressSource $addresses = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reports the state of the emergency access; the first call that sees a new value starts its
     * period.
     *
     * @return EmergencyAccessState The state; {@see EmergencyAccessState::Locked} as well if the
     *                              durable store holds an unreadable entry.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function state(): \TuurioId\Core\Protection\Api\EmergencyAccessState
    {
        return $this->current()['state'];
    }
    /**
     * Tells the diagnosis whether a code of the emergency access is set (check D6).
     *
     * Every set value counts, whether it is usable, used, expired, locked or unacceptable, because each
     * is a door the operator should close (ANF-KERN-407). Like {@see self::state()}, the first call that
     * sees a new value starts its period.
     *
     * @return bool True while a value is set in the server's configuration.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function isOpen(): bool
    {
        return $this->state()->isSet();
    }
    /**
     * Tells since when the configured code counts: the moment the core first recognised the value.
     *
     * For the diagnosis (ANF-KERN-407, ANF-KERN-621): together with {@see self::state()} it says whether
     * the emergency access is open or usable and since when; the period ends
     * {@see self::VALIDITY_SECONDS} later. The first call that sees a new value starts its period, as
     * {@see self::state()} does.
     *
     * @return int|null Unix time of the first recognition, or null without a value, for a value that may
     *                  not open the emergency access, or for an unreadable entry.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function recognisedAt(): ?int
    {
        return $this->current()['first'];
    }
    /**
     * Returns the notices for the backend and the diagnosis.
     *
     * Read from the server's configuration alone, so that they appear even while the durable store
     * fails.
     *
     * @return list<UserMessage> {@see UserMessage::EmergencyAccessWarning} while a value is set, and
     *                           {@see UserMessage::EmergencyAccessUnacceptable} as well if it may not
     *                           open the emergency access; empty without a value.
     *
     * @phpstan-impure
     */
    public function notices(): array
    {
        $code = $this->configuredCode();
        if ($code === null) {
            return [];
        }
        return \TuurioId\Core\Protection\Api\EmergencyAccessCode::isAcceptable($code) ? [UserMessage::EmergencyAccessWarning] : [UserMessage::EmergencyAccessWarning, UserMessage::EmergencyAccessUnacceptable];
    }
    /**
     * Tells the emergency access page what to show.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return EmergencyAccessPage The form while the emergency access is open; otherwise no page, also
     *                             if the durable store fails.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\EmergencyAccessPage
    {
        try {
            $current = $this->current();
            if ($current['state'] !== \TuurioId\Core\Protection\Api\EmergencyAccessState::Open || $current['checkValue'] === null) {
                return \TuurioId\Core\Protection\Api\EmergencyAccessPage::closed();
            }
            return \TuurioId\Core\Protection\Api\EmergencyAccessPage::open($this->formTokens->issue($request, self::PURPOSE, $current['checkValue'], self::FORM_SECONDS));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-access.unexpected-error', ['error' => $failure::class]);
            return \TuurioId\Core\Protection\Api\EmergencyAccessPage::closed();
        }
    }
    /**
     * Signs in through the emergency access.
     *
     * @param ServerRequestInterface $request       The submission of the form.
     * @param string                 $emergencyPage The emergency access page; refusals return there.
     * @param string                 $backendPage   The page of the backend the session starts on,
     *                                              usually the plugin's settings page.
     *
     * @return ResponseInterface The redirect to the backend page with
     *                           {@see UserMessage::EmergencyAccessSignedIn}, or to the emergency access
     *                           page with a fixed message.
     */
    public function submit(ServerRequestInterface $request, string $emergencyPage, string $backendPage): ResponseInterface
    {
        $site = $this->site->currentSite();
        $refusalPage = $site->contains($emergencyPage) ? $emergencyPage : $site->homeUrl;
        try {
            // Inside the last error handling: a failing source of the address refuses like any error.
            $ip = \TuurioId\Core\Protection\Api\ClientIp::resolve($request, $this->settings->trustedProxies(), $this->addresses);
            try {
                $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::CODE_FIELD, self::ACCOUNT_FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput) {
                return $this->closed($refusalPage, 'form malformed');
            }
            $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
            $current = $this->current();
            if ($current['state'] !== \TuurioId\Core\Protection\Api\EmergencyAccessState::Open || $current['checkValue'] === null || $current['entry'] === null) {
                return $this->closed($refusalPage, 'emergency access is ' . $current['state']->value);
            }
            if ($issuedFor === null || !hash_equals($current['checkValue'], $issuedFor)) {
                return $this->closed($refusalPage, 'protection value missing, used, expired, from another browser or for another code');
            }
            $codeMatches = \TuurioId\Core\Protection\Api\EmergencyAccessCode::matches($current['checkValue'], \TuurioId\Core\Protection\Api\EmergencyAccessCode::normalise($fields[self::CODE_FIELD] ?? ''));
            $account = $this->account(trim($fields[self::ACCOUNT_FIELD] ?? ''));
            if (!$codeMatches || $account === null) {
                return $this->failed($refusalPage, $current['checkValue'], $codeMatches ? 'account' : 'code', $account, $ip);
            }
            return $this->open($current['checkValue'], $current['entry'], $account, $site->contains($backendPage) ? $backendPage : $site->homeUrl, $refusalPage, $ip);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-access.unexpected-error', ['error' => $failure::class]);
            return $this->responses->withMessage($refusalPage, UserMessage::EmergencyAccessClosed);
        }
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return self::TASK_NAME;
    }
    /**
     * {@inheritDoc}
     */
    public function intervalSeconds(): int
    {
        return 900;
    }
    /**
     * Recognises a new value, so that its period starts even if nobody opens the page, and deletes the
     * entries of earlier values; without a value it deletes every entry (ANF-KERN-137).
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function run(): void
    {
        $keep = $this->current()['checkValue'];
        $this->forgetOthers($keep);
    }
    /**
     * Reads the configured code and its entry.
     *
     * @return array{state: EmergencyAccessState, checkValue: string|null, entry: string|null, first: int|null}
     *         The state, the check value of an acceptable code, its stored entry as read and the moment
     *         the value was first recognised.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function current(): array
    {
        $code = $this->configuredCode();
        if ($code === null) {
            return ['state' => \TuurioId\Core\Protection\Api\EmergencyAccessState::NotSet, 'checkValue' => null, 'entry' => null, 'first' => null];
        }
        if (!\TuurioId\Core\Protection\Api\EmergencyAccessCode::isAcceptable($code)) {
            return ['state' => \TuurioId\Core\Protection\Api\EmergencyAccessState::Unacceptable, 'checkValue' => null, 'entry' => null, 'first' => null];
        }
        $checkValue = \TuurioId\Core\Protection\Api\EmergencyAccessCode::checkValue($code);
        $stored = $this->durable->get(self::COLLECTION, $checkValue);
        if ($stored === null) {
            $fresh = self::encode($this->clock->now(), 0, \false);
            if ($this->durable->add(self::COLLECTION, $checkValue, $fresh, null)) {
                $this->logger->notice('tuurio-id.emergency-access.recognised', []);
                $this->forgetOthers($checkValue);
            }
            $stored = $this->durable->get(self::COLLECTION, $checkValue);
        }
        $entry = $stored?->value;
        $decoded = $entry === null ? null : self::decode($entry);
        if ($decoded === null) {
            return ['state' => \TuurioId\Core\Protection\Api\EmergencyAccessState::Locked, 'checkValue' => $checkValue, 'entry' => null, 'first' => null];
        }
        $state = match (\true) {
            $decoded['used'] => \TuurioId\Core\Protection\Api\EmergencyAccessState::Used,
            $decoded['failures'] >= self::MAX_FAILURES => \TuurioId\Core\Protection\Api\EmergencyAccessState::Locked,
            $this->clock->now() >= $decoded['first'] + self::VALIDITY_SECONDS => \TuurioId\Core\Protection\Api\EmergencyAccessState::Expired,
            default => \TuurioId\Core\Protection\Api\EmergencyAccessState::Open,
        };
        return ['state' => $state, 'checkValue' => $checkValue, 'entry' => $entry, 'first' => $decoded['first']];
    }
    /**
     * Uses the code and opens the session.
     *
     * @param string      $checkValue  The code's check value.
     * @param string      $entry       Its entry as read for this attempt.
     * @param AccountRef  $account     The account to sign in to.
     * @param string      $backendPage Where the session starts.
     * @param string      $refusalPage The emergency access page.
     * @param string|null $ip          The visitor's address.
     *
     * @return ResponseInterface The redirect.
     *
     * @throws \RuntimeException If the durable store fails before the code is used.
     */
    private function open(string $checkValue, string $entry, AccountRef $account, string $backendPage, string $refusalPage, ?string $ip): ResponseInterface
    {
        $decoded = self::decode($entry);
        if ($decoded === null || !$this->durable->replace(self::COLLECTION, $checkValue, $entry, self::encode($decoded['first'], $decoded['failures'], \true), null)) {
            return $this->closed($refusalPage, 'entry changed by another attempt');
        }
        try {
            $this->sessions->start($account, (new \TuurioId\Core\Protection\Api\EmergencySession($decoded['first'] + self::VALIDITY_SECONDS, $this->clock->now()))->encode(), []);
        } catch (\Throwable $failure) {
            $this->record('emergency_access.session_failed', $account, $ip, ['error' => $failure::class]);
            return $this->responses->withMessage($refusalPage, UserMessage::EmergencyAccessFailed);
        }
        $this->record('emergency_access.used', $account, $ip, []);
        try {
            $this->hardening->reopen();
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.emergency-access.reopen-failed', ['error' => $failure::class]);
        }
        try {
            $name = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
        } catch (\Throwable) {
            $name = $account->id;
        }
        // The e-mail names the account and leads to it and to the handbook (ANF-KERN-407).
        $home = $this->site->currentSite()->homeUrl;
        $this->mail(UserMessage::EmergencyAccessUsedSubject, UserMessage::EmergencyAccessUsedBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Link, $this->administratorMail->accountAddress($account) ?: $home)->with(MessagePlaceholder::Link, $this->administratorMail->handbookAddress() ?: $home));
        return $this->responses->withMessage($backendPage, UserMessage::EmergencyAccessSignedIn);
    }
    /**
     * Counts a failed attempt, logs it and reports it.
     *
     * @param string          $refusalPage The emergency access page.
     * @param string          $checkValue  The code's check value.
     * @param string          $what        What did not fit: `code` or `account`.
     * @param AccountRef|null $account     The account found, if any.
     * @param string|null     $ip          The visitor's address.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::EmergencyAccessRefused}.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function failed(string $refusalPage, string $checkValue, string $what, ?AccountRef $account, ?string $ip): ResponseInterface
    {
        $failures = null;
        for ($round = 0; $round < self::ROUNDS && $failures === null; $round++) {
            $stored = $this->durable->get(self::COLLECTION, $checkValue);
            $decoded = $stored === null ? null : self::decode($stored->value);
            if ($stored === null || $decoded === null) {
                break;
            }
            $next = $decoded['failures'] + 1;
            if ($this->durable->replace(self::COLLECTION, $checkValue, $stored->value, self::encode($decoded['first'], $next, $decoded['used']), null)) {
                $failures = $next;
            }
        }
        $this->record('emergency_access.failed', $account, $ip, ['reason' => $what, 'failures' => (string) ($failures ?? 'not counted')]);
        // The e-mail counts the attempts where they were counted (ANF-KERN-407).
        $home = $this->site->currentSite()->homeUrl;
        $attempts = $failures === null ? '' : MessageValues::sentence(UserMessage::EmergencyAccessAttempts, [(string) $failures, (string) self::MAX_FAILURES]);
        $this->mail(UserMessage::EmergencyAccessFailedSubject, UserMessage::EmergencyAccessFailedBody, MailValues::website($home)->with(MessagePlaceholder::Number, (string) self::MAX_FAILURES)->with(MessagePlaceholder::Sentence, $attempts)->with(MessagePlaceholder::Link, $this->administratorMail->handbookAddress() ?: $home));
        return $this->responses->withMessage($refusalPage, UserMessage::EmergencyAccessRefused);
    }
    /**
     * Finds the account of a user name or an e-mail address.
     *
     * @param string $entered What the person entered.
     *
     * @return AccountRef|null The one existing, unlocked account with backend access of the current
     *                         pool; null if there is none or more than one.
     */
    private function account(string $entered): ?AccountRef
    {
        if ($entered === '' || strlen($entered) > 254) {
            return null;
        }
        $pool = $this->site->accountPool();
        $byName = $this->profiles->findByLoginName($entered, $pool);
        $candidates = $byName !== null ? [$byName] : $this->accounts->findByEmail($entered, $pool);
        $usable = [];
        foreach ($candidates as $candidate) {
            $status = $this->accounts->status($candidate);
            if ($status->isUsable() && $status->backendAccess) {
                $usable[] = $candidate;
            }
        }
        return count($usable) === 1 ? $usable[0] : null;
    }
    /**
     * Deletes the entries of every code except one, reading the collection to its end.
     *
     * @param string|null $keep The check value to keep, or null to delete all.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function forgetOthers(?string $keep): void
    {
        $after = null;
        do {
            $entries = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($entries as $entry) {
                if ($entry->key !== $keep) {
                    $this->durable->delete(self::COLLECTION, $entry->key);
                }
                $after = $entry->key;
            }
            // A page shorter than the limit need not be the last; only an empty page ends the list.
        } while ($entries !== []);
    }
    /**
     * Reads the configured code.
     *
     * @return string|null The normalised code, or null if no value or an empty one is set.
     */
    private function configuredCode(): ?string
    {
        $value = $this->configuration->value(ServerConfiguration::EMERGENCY_ACCESS_CODE);
        $code = $value === null ? '' : \TuurioId\Core\Protection\Api\EmergencyAccessCode::normalise($value);
        return $code === '' ? null : $code;
    }
    /**
     * Writes an entry to the log store; a failing store is logged and changes nothing else.
     *
     * The visitor's address is kept only in its shortened form (ANF-KERN-631, {@see LogIpAddress}).
     *
     * @param string                $action  The operation.
     * @param AccountRef|null       $account The account concerned.
     * @param string|null           $ip      The visitor's address.
     * @param array<string, string> $details Further fields.
     */
    private function record(string $action, ?AccountRef $account, ?string $ip, array $details): void
    {
        // The one entry of the event (ANF-KERN-119): not to the PSR-3 log as well, which the system
        // bindings write to the same store.
        try {
            $this->audit->append(new AuditEntry($this->clock->now(), $action, null, $account, null, null, $ip === null ? null : LogIpAddress::shorten($ip), $details));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-access.audit-failed', ['error' => $failure::class, 'action' => $action]);
        }
    }
    /**
     * Mails every usable account with backend access; a failure is logged.
     *
     * @param UserMessage $subject The subject.
     * @param UserMessage $body    The text.
     * @param MailValues  $values  The values of both texts, named by what they hold.
     */
    private function mail(UserMessage $subject, UserMessage $body, MailValues $values): void
    {
        try {
            $this->administratorMail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, $subject, $body, $values);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.emergency-access.mail-failed', ['error' => $failure::class]);
        }
    }
    /**
     * Logs a refusal that counts no attempt and redirects with the closed message.
     *
     * @param string $refusalPage The emergency access page.
     * @param string $reason      Why, for the log.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::EmergencyAccessClosed}.
     */
    private function closed(string $refusalPage, string $reason): ResponseInterface
    {
        $this->logger->notice('tuurio-id.emergency-access.refused', ['reason' => $reason]);
        return $this->responses->withMessage($refusalPage, UserMessage::EmergencyAccessClosed);
    }
    /**
     * Encodes an entry.
     *
     * @param int  $first    When the value was first recognised.
     * @param int  $failures Failed attempts so far.
     * @param bool $used     True once the code opened a session.
     *
     * @return string Compact JSON.
     */
    private static function encode(int $first, int $failures, bool $used): string
    {
        return StrictJson::encode(['f' => self::FORMAT, 'first' => $first, 'failures' => $failures, 'used' => $used]);
    }
    /**
     * Decodes an entry.
     *
     * @param string $entry The stored entry.
     *
     * @return array{first: int, failures: int, used: bool}|null The fields, or null if unreadable.
     */
    private static function decode(string $entry): ?array
    {
        try {
            $fields = StrictJson::decodeObject($entry);
            $used = StrictJson::optionalBool($fields, 'used');
            if (StrictJson::requiredInt($fields, 'f') !== self::FORMAT || $used === null) {
                return null;
            }
            return ['first' => StrictJson::requiredInt($fields, 'first'), 'failures' => StrictJson::requiredInt($fields, 'failures'), 'used' => $used];
        } catch (InvalidInput) {
            return null;
        }
    }
}

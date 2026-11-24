<?php

/**
 * The checklist an administrator ticks to secure the access to the website.
 *
 * Use case UC-08, steps 6 and 7, error F5. Requirements ANF-KERN-426 (the list after the first
 * administrator linked the own account; ticked points stored; open points visible in the settings
 * and the diagnosis), ANF-KERN-427 (the list says openly what the plugin cannot check),
 * ANF-KERN-429 (ticking is a form with a protection value), ANF-KERN-140 (only an administrator of
 * the whole installation changes the installation's settings), ANF-KERN-615 (written through the one
 * write path) and ANF-KERN-631 (refused actions are logged). Use case UC-24, step 7:
 * after each use of the emergency access every point counts as open again (ANF-KERN-426, ANF-KERN-408).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reports the four points with their state and lets an administrator tick one.
 *
 * The system binding shows the points on the plugin's settings page with the texts
 * {@see HardeningItem::message()} and {@see self::limits()}, the links {@see HardeningItem::links()}
 * and, for each open point, a button in a form sent with `POST` to the binding's address that calls
 * {@see self::tick()}: hidden field {@see FormTokens::FIELD} with the value of {@see self::form()},
 * field {@see self::ITEM_FIELD} with the point. Skipping the list changes nothing; the open points stay
 * in the settings and in the diagnosis (UC-08 F5). A point once ticked keeps its first time.
 *
 * After each use of the emergency access the list appears again ({@see self::reopen()}): a point ticked
 * at or before that moment counts as open until it is ticked again, so the administrator who was locked
 * out checks every point anew (UC-24, step 7). The moment is kept in the durable store, not in the
 * settings, so that it needs no field of the settings' write path; without a durable store (a binding
 * that has no emergency access) nothing is reopened.
 *
 * With a {@see SecondAdministrator} the point (d) is not ticked: it is done while the chosen person
 * administers the installation, is linked and has accepted the office, read fresh at each call, and
 * a submission that ticks it is refused (ANF-KERN-426 (d)). A binding without the guided setup of a
 * second administrator hands in none; there the point is ticked like the others.
 *
 * Module description: see {@see ProtectionModule}.
 */
final class HardeningChecklist
{
    /**
     * Purpose of the form's protection value.
     */
    public const PURPOSE = 'hardening';
    /**
     * Name of the field that names the point.
     */
    public const ITEM_FIELD = 'tuurio-id-hardening-item';
    /**
     * Validity of the form's protection value: 30 minutes, as long as a flow to Tuurio.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Collection of the durable store that holds the moment of the last reopening.
     */
    public const REOPEN_COLLECTION = 'hardening';
    /**
     * Key of that moment.
     */
    public const REOPEN_KEY = 'reopened-at';
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the checklist.
     *
     * @param CoreSettings     $settings   The settings.
     * @param SettingsWriter   $writer     The one write path of the settings.
     * @param FormTokens       $formTokens Protection values of the core's forms.
     * @param HostSessions     $sessions   The host's sessions, for the acting account.
     * @param AccountDirectory $accounts   The website's accounts.
     * @param Clock            $clock      The clock.
     * @param LoggerInterface  $logger     The log.
     * @param DurableStore|null $durable   Holds the moment of the last reopening; null if the binding
     *                                     offers no emergency access.
     * @param SecondAdministrator|null $second The guided setup of a second administrator; null if
     *                                         the binding offers none.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly SettingsWriter $writer, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly Clock $clock, LoggerInterface $logger, private readonly ?DurableStore $durable = null, private readonly ?\TuurioId\Core\Protection\Api\SecondAdministrator $second = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Returns the points with their state.
     *
     * @return list<HardeningPoint> The four points in the order (a) to (d).
     *
     * @throws \RuntimeException If the binding's stores fail while the state of the second
     *                           administrator is read.
     */
    public function points(): array
    {
        $reopenedAt = $this->reopenedAt();
        return array_map(function (\TuurioId\Core\Protection\Api\HardeningItem $item) use ($reopenedAt): \TuurioId\Core\Protection\Api\HardeningPoint {
            if ($item === \TuurioId\Core\Protection\Api\HardeningItem::SecondAdmin && $this->second !== null) {
                $state = $this->second->state();
                return new \TuurioId\Core\Protection\Api\HardeningPoint($item, $state->isDone() ? $state->acceptedAt : null);
            }
            $tickedAt = $this->settings->hardeningTickedAt($item->setting());
            return new \TuurioId\Core\Protection\Api\HardeningPoint($item, $tickedAt !== null && $tickedAt > $reopenedAt ? $tickedAt : null);
        }, \TuurioId\Core\Protection\Api\HardeningItem::cases());
    }
    /**
     * Returns the points nobody ticked yet.
     *
     * @return list<HardeningItem> The open points in the order (a) to (d).
     */
    public function openItems(): array
    {
        $open = [];
        foreach ($this->points() as $point) {
            if ($point->isOpen()) {
                $open[] = $point->item;
            }
        }
        return $open;
    }
    /**
     * Returns the sentence that says what the plugin cannot check.
     *
     * @return UserMessage The fixed message, shown with the list; `%1$s` is the name of the sign-in
     *                     service (ANF-KERN-427).
     */
    public function limits(): UserMessage
    {
        return UserMessage::HardeningLimits;
    }
    /**
     * Issues the protection value of the list's form.
     *
     * @param ServerRequestInterface $request The request of the settings page.
     *
     * @return FormToken The value and the binding cookie the page sends.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function form(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\FormToken
    {
        return $this->formTokens->issue($request, self::PURPOSE, self::PURPOSE, self::FORM_SECONDS);
    }
    /**
     * Ticks a point.
     *
     * @param ServerRequestInterface $request The form submission.
     *
     * @return bool True if the point is ticked now or was already; false if the form is malformed, its
     *              protection value is missing, used, expired or from another browser, the point is
     *              unknown or is the second administrator of a binding with the guided setup, or the acting account is no usable administrator of the whole installation.
     *
     * @throws \RuntimeException If the settings cannot be stored.
     */
    public function tick(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::ITEM_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage());
        }
        if ($this->formTokens->redeem($request, self::PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '') === null) {
            return $this->refused('protection value missing, used, expired or from another browser');
        }
        $item = \TuurioId\Core\Protection\Api\HardeningItem::tryFrom($fields[self::ITEM_FIELD] ?? '');
        if ($item === null) {
            return $this->refused('unknown point');
        }
        if ($item === \TuurioId\Core\Protection\Api\HardeningItem::SecondAdmin && $this->second !== null) {
            return $this->refused('the second administrator is not ticked: the chosen person links the account and accepts the office');
        }
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return $this->refused('acting account is no administrator of the installation');
        }
        $setting = $item->setting();
        $reopenedAt = $this->reopenedAt();
        $now = max($this->clock->now(), $reopenedAt + 1);
        $written = $this->writer->change(static fn(array $stored): array => is_int($stored[$setting] ?? null) && $stored[$setting] > $reopenedAt ? [] : [$setting => $now]);
        $this->logger->info('tuurio-id.hardening.ticked', ['item' => $item->value, 'account' => $current->account->id, 'pool' => $current->account->pool, 'already' => $written === []]);
        return \true;
    }
    /**
     * Counts every point as open again, after a use of the emergency access.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function reopen(): void
    {
        if ($this->durable === null) {
            return;
        }
        $this->durable->put(self::REOPEN_COLLECTION, self::REOPEN_KEY, (string) $this->clock->now(), null);
        $this->logger->info('tuurio-id.hardening.reopened', []);
    }
    /**
     * Reads the moment of the last reopening.
     *
     * @return int Its Unix time, or 0 if there was none or it is unreadable or the store fails; a point
     *             ticked at or before it counts as open.
     */
    private function reopenedAt(): int
    {
        if ($this->durable === null) {
            return 0;
        }
        try {
            $entry = $this->durable->get(self::REOPEN_COLLECTION, self::REOPEN_KEY);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.hardening.reopen-unreadable', ['error' => $failure::class]);
            return 0;
        }
        return $entry !== null && preg_match('/^[1-9][0-9]{0,18}$/D', $entry->value) === 1 ? (int) $entry->value : 0;
    }
    /**
     * Logs a refused submission.
     *
     * @param string $reason Why, for the log.
     *
     * @return bool Always false.
     */
    private function refused(string $reason): bool
    {
        $this->logger->notice('tuurio-id.hardening.refused', ['reason' => $reason]);
        return \false;
    }
}

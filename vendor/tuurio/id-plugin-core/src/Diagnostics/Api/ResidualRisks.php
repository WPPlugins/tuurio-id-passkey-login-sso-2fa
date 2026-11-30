<?php

/**
 * The limits and residual risks of the plugin: shown at the end of the setup until an administrator
 * confirms them, shown again once when an update adds an entry, and mailed once per case when the
 * plugin notices one.
 *
 * Use cases UC-01 (end of the setup), UC-03 (diagnosis), UC-04 (update), UC-05 (switching off) and UC-40.
 * Requirements ANF-KERN-634 (criteria 1, 3 and 4), ANF-KERN-631 (the confirmation and refusals are
 * logged) and ANF-KERN-429 (every form carries a protection value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps which entries an administrator has confirmed as read, and which cases were mailed.
 *
 * The binding passes the entries for its system: {@see self::coreEntries()} and its own
 * ({@see ResidualRisk}). The entries shown at the end of the setup ({@see ResidualRisk::AT_SETUP_END})
 * are pending until confirmed; the binding shows the page of {@see self::pending()} on every visit of the
 * plugin's administration while it is not empty, and the page with {@see self::entries()} stays reachable
 * there afterwards. An update that brings a new entry makes exactly that entry pending again, so it is
 * shown once. The confirmed identifiers are one value of the durable store; a confirmation adds the
 * entries shown on its page through one indivisible replace, so a confirmation sent from an older page
 * never marks an entry its page did not show.
 *
 * When the plugin notices a case in operation, the diagnosis or the switching off calls
 * {@see self::occurred()}: the administrators get one e-mail per entry until {@see self::ended()} reports
 * the case over, and the diagnosis shows the entry ({@see self::entry()}).
 *
 * Example:
 *
 * ```php
 * $risks = new ResidualRisks([...ResidualRisks::coreEntries(), ...$bindingEntries], $durable, $formTokens, $sessions, $accounts, $mail, $clock, $logger);
 * if ($risks->pending() !== []) {
 *     // show the page with $risks->pending() and the form $risks->form($request)
 * }
 * ```
 */
final class ResidualRisks
{
    /**
     * The collection of the durable store.
     */
    public const COLLECTION = 'residual-risks';
    /**
     * The purpose of the confirmation's protection value.
     */
    public const PURPOSE = 'residual-risks';
    /**
     * The hidden field that names the entries the page showed, separated by commas.
     */
    public const SHOWN_FIELD = 'tuurio-id-residual-risks';
    /**
     * How long the confirmation's form stays valid, in seconds.
     */
    public const FORM_SECONDS = 1800;
    /**
     * The largest body of the confirmation's form, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * The key of the confirmed identifiers.
     */
    private const CONFIRMED = 'confirmed';
    /**
     * The prefix of the key that marks a mailed case.
     */
    private const MAILED = 'mailed:';
    /**
     * How often a confirmation retries when another one changed the value meanwhile.
     */
    private const ATTEMPTS = 3;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * The entries by identifier.
     *
     * @var array<string, ResidualRisk>
     */
    private readonly array $entries;
    /**
     * Creates the service.
     *
     * @param list<ResidualRisk> $entries    The entries for the binding's system.
     * @param DurableStore       $durable    The binding's durable store.
     * @param FormTokens         $formTokens The protection values of forms.
     * @param HostSessions       $sessions   The binding's sessions, for the account that confirms.
     * @param AccountDirectory   $accounts   The binding's accounts, for its rights.
     * @param AdministratorMail  $mail       The e-mail to the administrators.
     * @param Clock              $clock      The binding's clock.
     * @param LoggerInterface    $logger     The core's log.
     *
     * @throws \InvalidArgumentException If two entries have the same identifier.
     */
    public function __construct(array $entries, private readonly DurableStore $durable, private readonly FormTokens $formTokens, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly AdministratorMail $mail, private readonly Clock $clock, LoggerInterface $logger)
    {
        $byId = [];
        foreach ($entries as $entry) {
            if (isset($byId[$entry->id])) {
                throw new \InvalidArgumentException('Two residual risks have the same identifier');
            }
            $byId[$entry->id] = $entry;
        }
        ksort($byId);
        $this->entries = $byId;
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Returns the entries that hold for every system, in the wording of the core.
     *
     * The entries `GR-02`, `GR-06`, `GR-11` and `GR-12` of the baseline name a host system; their
     * bindings add them with their own sentences.
     *
     * @return list<ResidualRisk> The entries `GR-01`, `GR-03`, `GR-04`, `GR-05`, `GR-07`, `GR-08`,
     *                            `GR-09` and `GR-10`.
     */
    public static function coreEntries(): array
    {
        $e = \TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SETUP_END;
        $d = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_DIAGNOSIS;
        $a = \TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SWITCH_OFF;
        $h = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_HANDBOOK;
        $p = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_REPORT;
        return [new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-01', [$e, $a, $h, $p], UserMessage::RiskSwitchOffOpensPasswords, UserMessage::RiskSwitchOffOpensPasswordsRemedy, title: UserMessage::RiskSwitchOffOpensPasswordsTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-03', [$e, $h], UserMessage::RiskCodeRemovedPastThePlugin, UserMessage::RiskCodeRemovedPastThePluginRemedy, title: UserMessage::RiskCodeRemovedPastThePluginTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-04', [$e, $d, $h], UserMessage::RiskNoScheduler, UserMessage::RiskNoSchedulerRemedy, title: UserMessage::RiskNoSchedulerTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-05', [$e, $d, $h], UserMessage::RiskOtherSignInPaths, UserMessage::RiskOtherSignInPathsRemedy, title: UserMessage::RiskOtherSignInPathsTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-07', [$e, $h], UserMessage::RiskNewAccountShowsAddress, UserMessage::RiskNewAccountShowsAddressRemedy, title: UserMessage::RiskNewAccountShowsAddressTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-08', [$h], UserMessage::RiskOpenTabAfterSignOut, title: UserMessage::RiskOpenTabAfterSignOutTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-09', [$h], UserMessage::RiskTenantChange, UserMessage::RiskTenantChangeRemedy, title: UserMessage::RiskTenantChangeTitle), new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-10', [$e, $h, $p], UserMessage::RiskTenantAdministrator, UserMessage::RiskTenantAdministratorRemedy, title: UserMessage::RiskTenantAdministratorTitle)];
    }
    /**
     * Returns every entry, for the page that stays reachable, the documentation and the report.
     *
     * @return list<ResidualRisk> The entries in the order of their identifiers.
     */
    public function entries(): array
    {
        return array_values($this->entries);
    }
    /**
     * Returns one entry, for the diagnosis that shows a case.
     *
     * @param string $id The identifier.
     *
     * @return ResidualRisk|null The entry, or null if the system has no such entry.
     */
    public function entry(string $id): ?\TuurioId\Core\Diagnostics\Api\ResidualRisk
    {
        return $this->entries[$id] ?? null;
    }
    /**
     * Returns the entries of the end of the setup that no administrator has confirmed yet.
     *
     * @return list<ResidualRisk> The entries; empty when everything is confirmed.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function pending(): array
    {
        $confirmed = $this->confirmed()[1];
        return array_values(array_filter($this->entries, static fn(\TuurioId\Core\Diagnostics\Api\ResidualRisk $entry): bool => $entry->isShownAt(\TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SETUP_END) && !in_array($entry->id, $confirmed, \true)));
    }
    /**
     * Issues the protection value of the confirmation's form.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken The value for the hidden field {@see FormTokens::FIELD} and the cookie that binds
     *                   it to the browser; the form also names the shown entries in
     *                   {@see self::SHOWN_FIELD}.
     */
    public function form(ServerRequestInterface $request): FormToken
    {
        return $this->formTokens->issue($request, self::PURPOSE, self::PURPOSE, self::FORM_SECONDS);
    }
    /**
     * Marks the entries a page showed as read.
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the entries are confirmed; false if the protection value, the entries or the
     *              rights did not fit, or another confirmation kept changing the value; the refusal is
     *              logged.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function confirm(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::SHOWN_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        if ($this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '') === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return $this->refused('acting account is no administrator of the installation', $current?->account);
        }
        $shown = explode(',', $fields[self::SHOWN_FIELD] ?? '');
        if (array_diff($shown, array_keys($this->entries)) !== []) {
            return $this->refused('the page named an entry of another system or version', $current->account);
        }
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            [$stored, $confirmed] = $this->confirmed();
            $all = array_values(array_unique([...$confirmed, ...$shown]));
            sort($all);
            $value = StrictJson::encode(['ids' => $all]);
            $written = $stored === null ? $this->durable->add(self::COLLECTION, self::CONFIRMED, $value, null) : $this->durable->replace(self::COLLECTION, self::CONFIRMED, $stored, $value, null);
            if ($written) {
                $this->logger->info('tuurio-id.residual-risks.confirmed', ['entries' => implode(',', $shown), 'account' => $current->account->id, 'pool' => $current->account->pool]);
                return \true;
            }
        }
        return $this->refused('another confirmation changed the value meanwhile', $current->account);
    }
    /**
     * Reports a case the plugin noticed; the administrators get one e-mail per entry while it lasts.
     *
     * @param string $id             The entry's identifier.
     * @param string $websiteAddress The website's address for the e-mail.
     *
     * @return bool True if the e-mail went out now; false if it went out for this case before, the system
     *              has no such entry, the entry is not one the plugin notices, or no administrator got
     *              it, in which case the next report of the case tries again.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function occurred(string $id, string $websiteAddress): bool
    {
        $entry = $this->entry($id);
        if ($entry === null || !$entry->isShownAt(\TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_DIAGNOSIS) && !$entry->isShownAt(\TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SWITCH_OFF)) {
            return \false;
        }
        if (!$this->durable->add(self::COLLECTION, self::MAILED . $id, (string) $this->clock->now(), null)) {
            return \false;
        }
        $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::RiskMailSubject, UserMessage::RiskMailBody, $this->mailValues($entry, $websiteAddress));
        $this->logger->notice('tuurio-id.residual-risks.occurred', ['entry' => $id, 'sent' => $result['sent'], 'failed' => $result['failed']]);
        if ($result['sent'] === 0) {
            // No administrator got it: the next notice of the case tries again.
            $this->durable->delete(self::COLLECTION, self::MAILED . $id);
            return \false;
        }
        return \true;
    }
    /**
     * Returns the values of the e-mail about a case: the entry's own title, risk and remedy, so that
     * the e-mail names the case, and the pages of the limits and of the diagnosis (ANF-KERN-634 (3)).
     *
     * An entry without a text of the core, one a binding added with its own sentences, is named in
     * general words and leads to the limits.
     *
     * @param ResidualRisk $entry          The entry.
     * @param string       $websiteAddress The website's address.
     *
     * @return list<string> The values in the order of the texts' placeholders.
     */
    private function mailValues(\TuurioId\Core\Diagnostics\Api\ResidualRisk $entry, string $websiteAddress): array
    {
        $sentence = static function (?UserMessage $text, UserMessage $fallback): string {
            $text ??= $fallback;
            $values = [];
            foreach ($text->placeholders() as $placeholder) {
                if ($placeholder->fixedValue() === null) {
                    // A risk of the core names the sign-in service; to administrators it is the provider.
                    $values[] = $placeholder === MessagePlaceholder::ServiceName ? MessageValues::provider() : '';
                }
            }
            return MessageValues::sentence($text, $values);
        };
        $known = $entry->risk !== null;
        return [MessageValues::host($websiteAddress), $sentence($known ? $entry->title : null, UserMessage::RiskMailUnnamed), $websiteAddress, $sentence($entry->risk, UserMessage::RiskMailReadMore), $known ? $sentence($entry->remedy, UserMessage::RiskMailReadMore) : '', $this->mail->pageAddress(AdminPage::Limits) ?: $websiteAddress, $this->mail->pageAddress(AdminPage::Diagnosis) ?: $websiteAddress];
    }
    /**
     * Reports that a case is over, so that a new occurrence mails again.
     *
     * @param string $id The entry's identifier.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function ended(string $id): void
    {
        $this->durable->delete(self::COLLECTION, self::MAILED . $id);
    }
    /**
     * Reads the confirmed identifiers.
     *
     * @return array{string|null, list<string>} The stored value, or null if there is none, and the
     *                                          identifiers; a damaged value counts as none confirmed.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    private function confirmed(): array
    {
        $stored = $this->durable->get(self::COLLECTION, self::CONFIRMED)?->value;
        if ($stored === null) {
            return [null, []];
        }
        try {
            $ids = StrictJson::decodeObject($stored)['ids'] ?? null;
        } catch (\Throwable) {
            return [$stored, []];
        }
        return [$stored, is_array($ids) ? array_values(array_filter($ids, static fn(mixed $id): bool => is_string($id) && preg_match(\TuurioId\Core\Diagnostics\Api\ResidualRisk::ID_PATTERN, $id) === 1)) : []];
    }
    /**
     * Logs a refused confirmation.
     *
     * @param string          $reason  Why.
     * @param AccountRef|null $account The account that tried, if known.
     *
     * @return false Always.
     */
    private function refused(string $reason, ?AccountRef $account): bool
    {
        $this->logger->notice('tuurio-id.residual-risks.refused', ['reason' => $reason, 'account' => $account?->id, 'pool' => $account?->pool]);
        return \false;
    }
}

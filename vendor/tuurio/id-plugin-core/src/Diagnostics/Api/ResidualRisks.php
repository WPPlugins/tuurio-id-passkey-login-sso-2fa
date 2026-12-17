<?php

/**
 * The limits and residual risks of the plugin: shown at the end of the setup until an administrator
 * confirms them, shown again once when an update adds an entry, and mailed once per case when the
 * plugin notices one.
 *
 * Use cases UC-01 (end of the setup), UC-03 (diagnosis), UC-04 (update), UC-05 (switching off) and UC-40.
 * Requirements ANF-KERN-634 (criteria 1 and 3 to 6), ANF-KERN-631 (the confirmation and refusals are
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
use TuurioId\Core\Shared\Api\MailLayout;
use TuurioId\Core\Shared\Api\MailValues;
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
 * {@see self::occurred()}: the administrators get one e-mail per case, and the diagnosis shows the entry
 * ({@see self::entry()}). A case is over only when the plugin has not noticed it for
 * {@see self::CASE_ENDS_AFTER} seconds; only a notice after that is a new case with a new e-mail
 * (ANF-KERN-634 (3)). A report that the case is not noticed ({@see self::ended()}) does not end it,
 * because on a website with few visitors the regular checks run on time and late in turns, and the
 * e-mail would come back after every quiet hour.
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
     * The prefix of the value of a mark: the moment the case was noticed last follows it. A mark of an
     * earlier version holds the moment of its e-mail without this prefix.
     */
    private const NOTICED = 'noticed:';
    /**
     * Seconds a mark may lie in the future and still count, for the clocks of several servers of one
     * installation; a mark further ahead is damaged.
     */
    private const CLOCK_TOLERANCE = 300;
    /**
     * Seconds without a notice after which a case is over: seven days (ANF-KERN-634 (3)).
     */
    public const CASE_ENDS_AFTER = 604800;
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
     *                            `GR-09`, `GR-10`, `GR-22`, `GR-23` and `GR-24`. The case of `GR-22` is the approval
     *                            switching itself off; its own e-mail and the warning of the settings
     *                            tell it (`Protection\Api\FourEyesApproval::ensureEffective()`), so it
     *                            is not reported here a second time.
     */
    public static function coreEntries(): array
    {
        $e = \TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SETUP_END;
        $d = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_DIAGNOSIS;
        $a = \TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SWITCH_OFF;
        $h = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_HANDBOOK;
        $p = \TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_REPORT;
        return [
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-01', [$e, $a, $h, $p], UserMessage::RiskSwitchOffOpensPasswords, UserMessage::RiskSwitchOffOpensPasswordsRemedy, title: UserMessage::RiskSwitchOffOpensPasswordsTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-03', [$e, $h], UserMessage::RiskCodeRemovedPastThePlugin, UserMessage::RiskCodeRemovedPastThePluginRemedy, title: UserMessage::RiskCodeRemovedPastThePluginTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-04', [$e, $d, $h], UserMessage::RiskNoScheduler, UserMessage::RiskNoSchedulerRemedy, title: UserMessage::RiskNoSchedulerTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-05', [$e, $d, $h], UserMessage::RiskOtherSignInPaths, UserMessage::RiskOtherSignInPathsRemedy, title: UserMessage::RiskOtherSignInPathsTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-07', [$e, $h], UserMessage::RiskNewAccountShowsAddress, UserMessage::RiskNewAccountShowsAddressRemedy, title: UserMessage::RiskNewAccountShowsAddressTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-08', [$h], UserMessage::RiskOpenTabAfterSignOut, title: UserMessage::RiskOpenTabAfterSignOutTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-09', [$h], UserMessage::RiskTenantChange, UserMessage::RiskTenantChangeRemedy, title: UserMessage::RiskTenantChangeTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-10', [$e, $h, $p], UserMessage::RiskTenantAdministrator, UserMessage::RiskTenantAdministratorRemedy, title: UserMessage::RiskTenantAdministratorTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-22', [$e, $d, $h], UserMessage::RiskApproverRightsTaken, UserMessage::RiskApproverRightsTakenRemedy, title: UserMessage::RiskApproverRightsTakenTitle),
            // Both arise only after a change to a new client the administrator started on purpose; the
            // page of that change names them before its start (ANF-KERN-749).
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-23', [$h], UserMessage::RiskPreviousClient, UserMessage::RiskPreviousClientRemedy, title: UserMessage::RiskPreviousClientTitle),
            new \TuurioId\Core\Diagnostics\Api\ResidualRisk('GR-24', [$h], UserMessage::RiskProbeSignIn, UserMessage::RiskProbeSignInRemedy, title: UserMessage::RiskProbeSignInTitle),
        ];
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
     * Reports a case the plugin noticed; the administrators get one e-mail per case.
     *
     * The mark of a mailed case holds the moment the plugin noticed it last. A notice of a case that is
     * not over moves that moment on, never back, and sends nothing; a notice after
     * {@see self::CASE_ENDS_AFTER} seconds without one starts a new case. The mark is changed only from
     * the value just read, so of two requests that notice a new case at the same moment only one sends
     * the e-mail (ANF-KERN-136). A mark written by an earlier version stands for a case that was still
     * going on, because that version removed the mark when a case ended; its first notice takes it over
     * as a notice now and sends nothing, however old it is, so an update sends no additional e-mail
     * (ANF-KERN-634 (6)). A damaged mark counts as over, so that the case is mailed rather than kept
     * silent; a moment more than {@see self::CLOCK_TOLERANCE} seconds ahead counts as damaged in both
     * forms.
     *
     * @param string       $id             The entry's identifier.
     * @param string       $websiteAddress The website's address for the e-mail.
     * @param list<string> $names          The names of the other extensions the case is about, as the
     *                                     system shows them; the e-mail lists them, one per line.
     *
     * @return bool True if the e-mail went out now; false if the case was mailed before and is not over,
     *              the system has no such entry, the entry is not one the plugin notices, or no
     *              administrator got it, in which case the next report of the case tries again.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function occurred(string $id, string $websiteAddress, array $names = []): bool
    {
        $entry = $this->entry($id);
        if ($entry === null || !$entry->isShownAt(\TuurioId\Core\Diagnostics\Api\ResidualRisk::IN_DIAGNOSIS) && !$entry->isShownAt(\TuurioId\Core\Diagnostics\Api\ResidualRisk::AT_SWITCH_OFF)) {
            return \false;
        }
        $key = self::MAILED . $id;
        $now = $this->clock->now();
        $mark = self::NOTICED . $now;
        if (!$this->durable->add(self::COLLECTION, $key, $mark, null)) {
            $stored = $this->durable->get(self::COLLECTION, $key)?->value;
            if ($stored === null) {
                // Removed in between by a failed e-mail: the next notice tries again.
                return \false;
            }
            if (preg_match('/^\d{1,10}$/D', $stored) === 1 && (int) $stored <= $now + self::CLOCK_TOLERANCE) {
                // The mark of an earlier version: a case still going on, taken over without an e-mail.
                $this->durable->replace(self::COLLECTION, $key, $stored, $mark, null);
                return \false;
            }
            $noticed = $this->noticedAt($stored, $now);
            if ($noticed !== null && $now - $noticed < self::CASE_ENDS_AFTER) {
                // The same case: its end moves on, never back. A request that changed the mark meanwhile
                // noticed it as well.
                if ($noticed < $now) {
                    $this->durable->replace(self::COLLECTION, $key, $stored, $mark, null);
                }
                return \false;
            }
            if (!$this->durable->replace(self::COLLECTION, $key, $stored, $mark, null)) {
                // Another request started the new case and sends its e-mail.
                return \false;
            }
        }
        $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::RiskMailSubject, UserMessage::RiskMailBody, $this->mailValues($entry, $websiteAddress, $names));
        $this->logger->notice('tuurio-id.residual-risks.occurred', ['entry' => $id, 'sent' => $result['sent'], 'failed' => $result['failed']]);
        if ($result['sent'] === 0) {
            // No administrator got it: the next notice of the case tries again.
            $this->durable->delete(self::COLLECTION, $key);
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
     * @param list<string> $names          The names of the other extensions the case is about.
     *
     * @return MailValues The values, named by what they hold.
     */
    private function mailValues(\TuurioId\Core\Diagnostics\Api\ResidualRisk $entry, string $websiteAddress, array $names): MailValues
    {
        $sentence = static function (?UserMessage $text, UserMessage $fallback): string {
            $text ??= $fallback;
            $values = [];
            foreach ($text->placeholders() as $placeholder) {
                if ($placeholder->fixedValue() === null) {
                    // A risk of the core names the sign-in service; an e-mail to administrators names it
                    // "Tuurio ID" in every case (ANF-KERN-610).
                    $values[] = $placeholder === MessagePlaceholder::ServiceName ? (string) MessagePlaceholder::ProductName->fixedValue() : '';
                }
            }
            return MessageValues::sentence($text, $values);
        };
        $known = $entry->risk !== null;
        return MailValues::website($websiteAddress)->with(MessagePlaceholder::Sentence, $sentence($known ? $entry->title : null, UserMessage::RiskMailUnnamed))->with(MessagePlaceholder::Sentence, $sentence($entry->risk, UserMessage::RiskMailReadMore))->with(MessagePlaceholder::Sentence, $known ? $sentence($entry->remedy, UserMessage::RiskMailReadMore) : '')->with(MessagePlaceholder::Link, $this->mail->pageAddress(AdminPage::Limits) ?: $websiteAddress)->with(MessagePlaceholder::Link, $this->mail->pageAddress(AdminPage::Diagnosis) ?: $websiteAddress)->with(MessagePlaceholder::ExtensionName, MailLayout::listOf($names));
    }
    /**
     * Reports that the plugin did not notice a case this time; changes nothing.
     *
     * The end of a case follows only from the time since its last notice ({@see self::CASE_ENDS_AFTER},
     * {@see self::occurred()}), so that a case which comes and goes with the visits of a quiet website is
     * mailed once (ANF-KERN-634 (3)). The mark is not removed here: removing it could undo the mark of a
     * new case another request has just written, and that case would be mailed twice. A binding still
     * reports both outcomes, so that the place stays where a later rule needs it.
     *
     * @param string $id The entry's identifier.
     */
    public function ended(string $id): void
    {
        unset($id);
    }
    /**
     * Reads the moment a case was noticed last from its mark.
     *
     * Ten digits at most keep the number far below the largest integer of PHP, so that no value wraps
     * around; a moment more than {@see self::CLOCK_TOLERANCE} seconds in the future would keep a case
     * open for good. Both count as damaged.
     *
     * @param string $stored The mark as stored.
     * @param int    $now    The current time, as a Unix timestamp.
     *
     * @return int|null The moment, as a Unix timestamp; null if the mark is damaged.
     */
    private function noticedAt(string $stored, int $now): ?int
    {
        if (preg_match('/^' . self::NOTICED . '(\d{1,10})$/D', $stored, $match) !== 1) {
            return null;
        }
        $noticed = (int) $match[1];
        return $noticed <= $now + self::CLOCK_TOLERANCE ? $noticed : null;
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

<?php

/**
 * The accounts that administer the installation and are linked, read fresh, and what follows from
 * their number.
 *
 * Use case UC-08, step 6, with UC-09 (a) for the link of a further administrator. Requirement
 * ANF-KERN-426 (d): point (d) of the checklist is fulfilled while at least two accounts administer the
 * installation, are usable and linked; the core reads that at every call from the accounts and their
 * links, and there is no office that is chosen, accepted, ended or given back (criteria (4) to (6),
 * (11)). An administrator who did not sign in for longer than the period is marked, and the linked
 * administrators are told exactly once per account and exceedance (criterion (8)); without a further
 * account an administrator may confirm to administer alone (criterion (9)). With ANF-KERN-425 (the
 * four-eyes approval works only while another account can approve), ANF-KERN-105 (nothing here links,
 * creates or promotes an account), ANF-KERN-429 (the confirmation is a form with a protection value),
 * ANF-KERN-140 (only an account that administers the whole installation counts and confirms) and
 * ANF-KERN-631 (every change and every refusal is logged).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads who administers the installation and is linked; keeps nothing about a person but two notes.
 *
 * Why no stored entry. A stored "second administrator" can say something the accounts no longer do:
 * the person lost the rights, was locked, deleted or unlinked, and the entry still names it. So the
 * state is never stored. {@see self::administrators()} lists, at every call, the accounts with access
 * to the administration that administer the whole installation and are usable and linked now: the one
 * definition the checklist, the page of the linked accounts, the start page, the diagnosis and the
 * four-eyes approval use.
 *
 * What is stored, in the collection {@see self::COLLECTION}: the confirmation "I administer alone"
 * ({@see self::confirmAlone()}), which ends as soon as a further account counts; per account a note
 * that the administrators were told about its long absence, written before the e-mail goes, so that
 * two runs at once send it once; and the list of the accounts last seen, so that the periodic task can
 * log who joined and who left for the start page.
 *
 * "Not signed in for long" changes nothing but the display: the account keeps its rights, its link and
 * the right to approve, and nothing is locked. Whether the Tuurio account behind a link still exists
 * cannot be asked (ANF-TID-407); the last sign-in stands in for it.
 *
 * Errors: `\RuntimeException` of the binding passes through the reading methods. Side effects: the
 * entries named above; the e-mail {@see UserMessage::FurtherAdminUnseenBody}; log entries
 * `tuurio-id.further-administrators.joined`, `.left`, `.long-unseen`, `.notice-failed`,
 * `.alone-confirmed`, `.alone-ended` and `.refused`.
 *
 * Example:
 *
 * ```php
 * $further = new FurtherAdministrators($accounts, $links, $sessions, $durable, $formTokens, $administratorMail, $profiles, $site, $clock, $logger);
 * if ($further->state()->isOpen()) { $token = $further->aloneForm($request); }
 * ```
 */
final class FurtherAdministrators implements PeriodicTask
{
    /**
     * The period after which a linked administrator counts as "not signed in for long": 30 days
     * (table "Fristen" block 1a).
     */
    public const LONG_UNSEEN_SECONDS = 2592000;
    /**
     * The collection of the durable store.
     */
    public const COLLECTION = 'further-administrators';
    /**
     * Key of the confirmation "I administer alone".
     */
    public const ALONE_KEY = 'alone';
    /**
     * Key of the list of the accounts last seen.
     */
    public const KNOWN_KEY = 'known';
    /**
     * Prefix of the keys of the notes "told about the long absence".
     */
    public const UNSEEN_PREFIX = 'unseen-';
    /**
     * Purpose of the protection value of the confirmation.
     */
    public const ALONE_PURPOSE = 'further-administrators-alone';
    /**
     * Name of the field that carries the confirmation.
     */
    public const ALONE_FIELD = 'tuurio-id-administer-alone';
    /**
     * Value of that field.
     */
    public const ALONE_YES = 'yes';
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
    public const TASK_NAME = 'further-administrators';
    /**
     * Interval of the periodic task: 60 minutes.
     */
    public const INTERVAL_SECONDS = 3600;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param AccountDirectory  $accounts          The website's accounts, for their rights.
     * @param AccountLinks      $links             The lookup of links.
     * @param HostSessions      $sessions          The binding's sessions, for the acting account.
     * @param DurableStore      $durable           The binding's durable store.
     * @param FormTokens        $formTokens        The protection values of forms.
     * @param AdministratorMail $administratorMail The one definition of the recipients of mails to
     *                                             administrators.
     * @param AccountProfile    $profiles          The names of the accounts, for the notification.
     * @param SiteContext       $site              The website's address.
     * @param Clock             $clock             The clock.
     * @param LoggerInterface   $logger            The core's log.
     */
    public function __construct(private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly HostSessions $sessions, private readonly DurableStore $durable, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly AdministratorMail $administratorMail, private readonly AccountProfile $profiles, private readonly SiteContext $site, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Lists the accounts that administer the whole installation and are usable and linked, read now.
     *
     * An account that administers only an area does not count (ANF-KERN-140, criterion (11)).
     *
     * @return list<FurtherAdministrator> The accounts in the order of their links, the earliest first;
     *                                    accounts whose link has no stored time follow in the order of
     *                                    the host's list.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function administrators(): array
    {
        $current = $this->sessions->current()?->account;
        $now = $this->clock->now();
        $rows = [];
        foreach ($this->links->usableLinkedInstallationAdministrators() as $account) {
            $times = $this->links->linkTimes($account) ?? ['linkedAt' => null, 'lastSignIn' => null];
            // An account that never signed in counts from the time of its link; without either time
            // nothing can be said, so it is not marked.
            $seen = $times['lastSignIn'] ?? $times['linkedAt'];
            $rows[] = new \TuurioId\Core\Protection\Api\FurtherAdministrator($account, $times['linkedAt'], $times['lastSignIn'], $seen !== null && $now - $seen > self::LONG_UNSEEN_SECONDS, $current !== null && $current->equals($account));
        }
        $order = array_keys($rows);
        usort($order, static fn(int $a, int $b): int => [$rows[$a]->linkedAt ?? \PHP_INT_MAX, $a] <=> [$rows[$b]->linkedAt ?? \PHP_INT_MAX, $b]);
        return array_map(static fn(int $index): \TuurioId\Core\Protection\Api\FurtherAdministrator => $rows[$index], $order);
    }
    /**
     * Lists the usable accounts that administer the whole installation and are not linked, for the page
     * of the linked accounts, which names them with the next step (criterion (7)).
     *
     * @return list<AccountRef> The accounts, possibly none.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function notLinked(): array
    {
        $found = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            $status = $this->accounts->status($account);
            if ($status->isUsable() && $status->administersInstallation() && $this->links->tuurioAccountFor($account) === null) {
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Reports the state of point (d), read now.
     *
     * A confirmation "I administer alone" no longer holds once a further account counts: it is removed
     * here, so that the point is open again when that account goes (criterion (9)).
     *
     * @return FurtherAdministratorsState Fulfilled, open, attention or decided.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function state(): \TuurioId\Core\Protection\Api\FurtherAdministratorsState
    {
        $administrators = $this->administrators();
        if (count($administrators) >= 2) {
            $this->endAlone();
            foreach ($administrators as $administrator) {
                if ($administrator->longUnseen) {
                    return \TuurioId\Core\Protection\Api\FurtherAdministratorsState::Attention;
                }
            }
            return \TuurioId\Core\Protection\Api\FurtherAdministratorsState::Fulfilled;
        }
        return $this->aloneConfirmedAt() !== null ? \TuurioId\Core\Protection\Api\FurtherAdministratorsState::Decided : \TuurioId\Core\Protection\Api\FurtherAdministratorsState::Open;
    }
    /**
     * Tells whether a critical operation of the installation asked for by one linked administrator can
     * be approved by another one: the one definition of "another account can approve" (ANF-KERN-425).
     *
     * The answer is {@see AccountLinks::anotherAdministratorCanApprove()}, which the settings page uses
     * as well for its suggestion to switch the approval on (ANF-KERN-607).
     *
     * @return bool True if the linked administrators of the installation have at least two different
     *              Tuurio accounts.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function anotherCanApprove(): bool
    {
        return $this->links->anotherAdministratorCanApprove();
    }
    /**
     * Tells when an administrator confirmed to administer alone.
     *
     * @return int|null The time (UTC seconds), or null if nobody confirmed or the entry cannot be read.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function aloneConfirmedAt(): ?int
    {
        $entry = $this->durable->get(self::COLLECTION, self::ALONE_KEY);
        $decoded = $entry === null ? null : json_decode($entry->value, \true);
        return is_array($decoded) && is_int($decoded['at'] ?? null) && $decoded['at'] > 0 ? $decoded['at'] : null;
    }
    /**
     * Issues the protection value of the form "I administer alone".
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value and the cookie that binds it to the browser; null if the
     *                        signed-in account does not administer the installation or a further
     *                        administrator is linked, so there is nothing to confirm.
     *
     * @throws \RuntimeException If the binding or a store fails.
     *
     * @phpstan-impure
     */
    public function aloneForm(ServerRequestInterface $request): ?\TuurioId\Core\Protection\Api\FormToken
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation() || count($this->administrators()) >= 2) {
            return null;
        }
        return $this->formTokens->issue($request, self::ALONE_PURPOSE, $current->id, self::FORM_SECONDS);
    }
    /**
     * Stores the confirmation that one person administers the website alone and knows the emergency
     * access (criterion (9)).
     *
     * @param ServerRequestInterface $request The form submission.
     *
     * @return bool True if the confirmation is stored now; false if the form is malformed or does not
     *              carry the confirmation, its protection value is missing, used, expired, from another
     *              browser or of another session, the acting account does not administer the
     *              installation, or a further administrator is linked.
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function confirmAlone(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::ALONE_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage());
        }
        $issuedFor = $this->formTokens->redeem($request, self::ALONE_PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return $this->refused('protection value missing, used, expired, from another browser or of another session');
        }
        if (($fields[self::ALONE_FIELD] ?? '') !== self::ALONE_YES) {
            return $this->refused('the confirmation was not given');
        }
        if (!$this->accounts->status($current->account)->administersInstallation()) {
            return $this->refused('acting account is no administrator of the installation');
        }
        if (count($this->administrators()) >= 2) {
            return $this->refused('a further administrator is linked; there is nothing to decide');
        }
        // Only the time is kept: who confirmed stands in the log, which the privacy tools cover
        // (ANF-KERN-633); a stored account here would be personal data no privacy request reaches.
        $this->durable->put(self::COLLECTION, self::ALONE_KEY, StrictJson::encode(['at' => $this->clock->now()], \true), null);
        $this->logger->notice('tuurio-id.further-administrators.alone-confirmed', ['account' => $current->account->id, 'pool' => $current->account->pool]);
        return \true;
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
        return self::INTERVAL_SECONDS;
    }
    /**
     * Logs who joined and who left since the last run, and tells the linked administrators once about
     * each administrator who did not sign in for longer than the period (criteria (6), (8)).
     *
     * @throws \RuntimeException If the binding or the durable store fails; the run is tried again at its
     *                           next interval.
     */
    public function run(): void
    {
        $administrators = $this->administrators();
        if (count($administrators) >= 2) {
            $this->endAlone();
        }
        $this->logChanges($administrators);
        $unseen = [];
        foreach ($administrators as $administrator) {
            $key = self::unseenKey($administrator->account);
            if (!$administrator->longUnseen) {
                // Signed in again: the next exceedance is told anew.
                $this->durable->delete(self::COLLECTION, $key);
                continue;
            }
            $unseen[$key] = \true;
            $seen = (string) ($administrator->lastSignIn ?? $administrator->linkedAt ?? 0);
            $noted = $this->durable->get(self::COLLECTION, $key);
            if ($noted !== null && $noted->value === $seen) {
                continue;
            }
            // The note is written before the e-mail goes, in one step of the store, so that two runs
            // at the same moment send it once.
            $reserved = $noted === null ? $this->durable->add(self::COLLECTION, $key, $seen, null) : $this->durable->replace(self::COLLECTION, $key, $noted->value, $seen, null);
            if ($reserved && !$this->tellAbout($administrator->account, (int) $seen)) {
                // Nobody got the e-mail: the note goes back, so that the next run tries again.
                try {
                    $noted === null ? $this->durable->delete(self::COLLECTION, $key) : $this->durable->replace(self::COLLECTION, $key, $seen, $noted->value, null);
                } catch (\Throwable $failure) {
                    $this->logger->error('tuurio-id.further-administrators.notice-failed', ['account' => $administrator->account->id, 'pool' => $administrator->account->pool, 'error' => $failure::class]);
                }
            }
        }
        $this->forgetNotesExcept($unseen);
    }
    /**
     * Removes the notes of accounts that no longer administer the installation or are no longer linked.
     *
     * @param array<string, true> $kept The keys of the notes that still belong to a listed account.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function forgetNotesExcept(array $kept): void
    {
        $after = null;
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, 200);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (str_starts_with($entry->key, self::UNSEEN_PREFIX) && !isset($kept[$entry->key])) {
                    $this->durable->delete(self::COLLECTION, $entry->key);
                }
            }
        } while ($page !== []);
    }
    /**
     * Compares the listed accounts with the ones last seen and logs who joined and who left.
     *
     * The first run only notes the list: without an earlier one nobody joined or left.
     *
     * @param list<FurtherAdministrator> $administrators The accounts as listed now.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function logChanges(array $administrators): void
    {
        $now = array_map(static fn(\TuurioId\Core\Protection\Api\FurtherAdministrator $administrator): string => $administrator->account->pool . '|' . $administrator->account->id, $administrators);
        sort($now);
        $entry = $this->durable->get(self::COLLECTION, self::KNOWN_KEY);
        $before = $entry === null ? null : json_decode($entry->value, \true);
        $encoded = StrictJson::encode($now, \true);
        if ($entry !== null && $entry->value === $encoded) {
            return;
        }
        $this->durable->put(self::COLLECTION, self::KNOWN_KEY, $encoded, null);
        if (!is_array($before)) {
            return;
        }
        $before = array_values(array_filter($before, is_string(...)));
        $changes = ['tuurio-id.further-administrators.joined' => array_diff($now, $before), 'tuurio-id.further-administrators.left' => array_diff($before, $now)];
        foreach ($changes as $event => $keys) {
            foreach ($keys as $key) {
                [$pool, $id] = explode('|', $key, 2) + ['', ''];
                $this->logger->notice($event, ['account' => $id, 'pool' => $pool, 'linked_administrators' => count($now)]);
            }
        }
    }
    /**
     * Tells the linked administrators that an administrator did not sign in for long.
     *
     * @param AccountRef $account The account.
     * @param int        $seen    When it last signed in, or was connected if it never signed in.
     *
     * @return bool True if at least one administrator got the e-mail.
     */
    private function tellAbout(AccountRef $account, int $seen): bool
    {
        try {
            $name = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
            $home = $this->site->currentSite()->homeUrl;
            $result = $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::FurtherAdminUnseenSubject, UserMessage::FurtherAdminUnseenBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Date, gmdate('Y-m-d', $seen))->with(MessagePlaceholder::Link, $this->administratorMail->entryAddress(AdminPage::LinkedAdministrators, EntryAnchor::account($account)) ?: $home));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.further-administrators.notice-failed', ['account' => $account->id, 'pool' => $account->pool, 'error' => $failure::class]);
            return \false;
        }
        $this->logger->notice('tuurio-id.further-administrators.long-unseen', ['account' => $account->id, 'pool' => $account->pool, 'sent' => $result['sent'], 'failed' => $result['failed']]);
        return $result['sent'] > 0;
    }
    /**
     * Lists what the module keeps about an account for a request for information (ANF-KERN-633): its
     * place in the list of administrators last seen, and the note that it did not sign in for long.
     *
     * @param AccountRef $account The account.
     *
     * @return list<PersonalDataItem> The items; none if nothing is kept.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function personalDataOf(AccountRef $account): array
    {
        $items = [];
        if (in_array($account->pool . '|' . $account->id, $this->known(), \true)) {
            $items[] = new PersonalDataItem('further_administrator', ['account' => $account->id, 'pool' => $account->pool]);
        }
        $note = $this->durable->get(self::COLLECTION, self::unseenKey($account));
        if ($note !== null) {
            $items[] = new PersonalDataItem('further_administrator_unseen', ['account' => $account->id, 'pool' => $account->pool, 'last_seen' => gmdate('Y-m-d\TH:i:s\Z', (int) $note->value)]);
        }
        return $items;
    }
    /**
     * Deletes what the module keeps about an account for a request for deletion (ANF-KERN-633): it
     * leaves the list of administrators last seen, and its note goes. An account that still administers
     * the installation is listed again by the next run, without a log entry naming it as new.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function erasePersonalDataOf(AccountRef $account): void
    {
        $this->durable->delete(self::COLLECTION, self::unseenKey($account));
        $entry = $this->durable->get(self::COLLECTION, self::KNOWN_KEY);
        if ($entry === null) {
            return;
        }
        $key = $account->pool . '|' . $account->id;
        $known = $this->known();
        if (in_array($key, $known, \true)) {
            $this->durable->replace(self::COLLECTION, self::KNOWN_KEY, $entry->value, StrictJson::encode(array_values(array_diff($known, [$key])), \true), null);
        }
    }
    /**
     * Returns the accounts in the list of administrators last seen.
     *
     * @return list<string> The accounts as pool|identifier.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function known(): array
    {
        $entry = $this->durable->get(self::COLLECTION, self::KNOWN_KEY);
        $list = $entry === null ? null : json_decode($entry->value, \true);
        return is_array($list) ? array_values(array_filter($list, is_string(...))) : [];
    }
    /**
     * Returns the key of the note that an account did not sign in for long.
     *
     * @param AccountRef $account The account.
     *
     * @return string The key.
     */
    private static function unseenKey(AccountRef $account): string
    {
        return self::UNSEEN_PREFIX . hash('sha256', $account->pool . '|' . $account->id);
    }
    /**
     * Removes the confirmation "I administer alone", because a further administrator counts now.
     *
     * A failing store leaves it; the state is read from the accounts first, so it shows nothing wrong.
     */
    private function endAlone(): void
    {
        try {
            if ($this->durable->get(self::COLLECTION, self::ALONE_KEY) === null) {
                return;
            }
            $this->durable->delete(self::COLLECTION, self::ALONE_KEY);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.further-administrators.refused', ['reason' => 'the confirmation could not be removed: ' . $failure::class]);
            return;
        }
        $this->logger->notice('tuurio-id.further-administrators.alone-ended', []);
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
        $this->logger->notice('tuurio-id.further-administrators.refused', ['reason' => $reason]);
        return \false;
    }
}

<?php

/**
 * The log's answer to requests for information and deletion about a person.
 *
 * Use cases UC-20 and UC-26. Requirements ANF-KERN-633 (all log entries about a person are listed; what
 * the core must keep is named with its reason; with very many entries the information shows visibly that
 * it goes on) and ANF-KERN-631 (log entries stay until their period ends).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\PersonalDataContinues;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\PersonalDataSource;
use TuurioId\Core\Binding\Api\PersonQuery;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Finds the entries about a person pass by pass and reports them; a deletion keeps them with reason.
 *
 * The passes, in this order: for each website account of the person, the entries that name it as acting
 * or affected account; for each Tuurio account of the person, the entries about it; the entries with the
 * e-mail address. The accounts are those of the identity {@see PersonalDataRequests} resolved before any
 * source answered ({@see PersonQuery::accounts()}, {@see PersonQuery::$tuurioAccounts}), so the entries
 * of a link's Tuurio account are found although an earlier source removed the link; only a request
 * without a resolved identity reads the link of the website account here. An entry found in an earlier
 * pass is not listed again in a later one. Each pass reads page after page until the log
 * answers with an empty page: the log promises at most the asked number per page, so a shorter page is
 * not the end ({@see AuditLog::find()}). One call stops at the end of the page of up to 500 entries in
 * which it reaches {@see self::MAX_ENTRIES} and throws {@see PersonalDataContinues} with the part read and
 * a marker `<pass>:<identifier of the last entry>` (passes `account-<n>`, `tuurio-<n>`, `email`), so a request with many entries ends visibly unfinished
 * and goes on when asked again, instead of running past the time a request of the host may take.
 *
 * Why a deletion keeps the entries: they are the proof of what happened to the account and are deleted
 * with every other entry after their period (ANF-KERN-631, table "Fristen Block 6b"); ANF-KERN-633 names
 * them as data the core keeps with reason. The reason is the key of a translatable text,
 * {@see UserMessage::PersonalDataKeptLog}.
 *
 * Example:
 *
 * ```php
 * $requests = new PersonalDataRequests([new AuditPersonalData($auditLog, $links), ...], $logger);
 * ```
 */
final class AuditPersonalData implements PersonalDataSource
{
    /**
     * The source's name.
     */
    public const NAME = 'audit_log';
    /**
     * The kind of a listed entry.
     */
    public const KIND_ENTRY = 'log_entry';
    /**
     * The kind of the summary of kept entries.
     */
    public const KIND_KEPT = 'log_entries';
    /**
     * The number of entries after which one call stops at the end of its page.
     */
    public const MAX_ENTRIES = 2000;
    /**
     * Entries read per page.
     */
    private const PAGE = 500;
    /**
     * Creates the source.
     *
     * @param AuditLog  $log   The binding's log storage.
     * @param LinkStore $links The binding's links, for the Tuurio account of a website account.
     */
    public function __construct(private readonly AuditLog $log, private readonly LinkStore $links)
    {
    }
    /**
     * Returns the source's name.
     *
     * @return string {@see self::NAME}.
     */
    public function name(): string
    {
        return self::NAME;
    }
    /**
     * Lists every log entry about the person.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<PersonalDataItem> One item per entry, kind {@see self::KIND_ENTRY}.
     *
     * @throws PersonalDataContinues If more entries remain than one call reads.
     * @throws \RuntimeException     If the binding's storage fails.
     */
    public function export(PersonQuery $person): array
    {
        return array_map(self::item(...), $this->entries($person, static fn(array $entries): array => array_map(self::item(...), $entries)));
    }
    /**
     * Keeps the log entries about the person and names them with the reason.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<PersonalDataItem> One summary of kind {@see self::KIND_KEPT} with the number of
     *                                entries and the oldest and newest time, or empty if there are none.
     *
     * @throws PersonalDataContinues If more entries remain than one call reads; its items hold the
     *                               summary of the part read.
     * @throws \RuntimeException     If the binding's storage fails.
     */
    public function erase(PersonQuery $person): array
    {
        return self::kept($this->entries($person, static fn(array $entries): array => self::kept($entries)));
    }
    /**
     * Reads the entries about a person, from the marker of an earlier call on.
     *
     * @param PersonQuery                                         $person  The person.
     * @param \Closure(list<AuditEntry>): list<PersonalDataItem> $partial Turns the part read into the
     *                                                                     items of a continuation.
     *
     * @return list<AuditEntry> The entries.
     *
     * @throws PersonalDataContinues If more entries remain.
     * @throws \RuntimeException     If the binding's storage fails or the marker is unknown.
     */
    private function entries(PersonQuery $person, \Closure $partial): array
    {
        $passes = $this->passes($person);
        [$start, $afterId] = self::marker($person->resumeAfterFor(self::NAME), array_column($passes, 'name'));
        $found = [];
        foreach ($passes as $index => $pass) {
            if ($index < $start) {
                continue;
            }
            $earlier = array_slice($passes, 0, $index);
            while (\true) {
                $page = $this->log->find(new AuditQuery(account: $pass['account'], email: $pass['email'], tuurioAccount: $pass['tuurio'], afterId: $afterId, limit: self::PAGE));
                if ($page === []) {
                    break;
                }
                foreach ($page as $entry) {
                    if (!self::matchesAny($earlier, $entry)) {
                        $found[] = $entry;
                    }
                    $afterId = $entry->id;
                }
                if (count($found) >= self::MAX_ENTRIES) {
                    throw new PersonalDataContinues($partial($found), $pass['name'] . ':' . $afterId);
                }
            }
            $afterId = null;
        }
        return $found;
    }
    /**
     * Returns the passes for the person in their order.
     *
     * @param PersonQuery $person The person with the identity the requests resolved.
     *
     * @return list<array{name: string, account: AccountRef|null, email: string|null, tuurio: TuurioAccountId|null}>
     *         One pass per website account, per Tuurio account and for the address, each with its filter.
     */
    private function passes(PersonQuery $person): array
    {
        $tuurioAccounts = $person->tuurioAccounts;
        if ($tuurioAccounts === [] && $person->account !== null) {
            $linked = $this->links->findByAccount($person->account);
            $tuurioAccounts = $linked === null ? [] : [$linked];
        }
        $passes = [];
        foreach ($person->accounts() as $index => $account) {
            $passes[] = ['name' => 'account-' . $index, 'account' => $account, 'email' => null, 'tuurio' => null];
        }
        foreach ($tuurioAccounts as $index => $tuurio) {
            $passes[] = ['name' => 'tuurio-' . $index, 'account' => null, 'email' => null, 'tuurio' => $tuurio];
        }
        if ($person->email !== null) {
            $passes[] = ['name' => 'email', 'account' => null, 'email' => $person->email, 'tuurio' => null];
        }
        return $passes;
    }
    /**
     * Reads the marker of an earlier call.
     *
     * @param string|null  $marker The marker, or null for a new request.
     * @param list<string> $names  The names of the passes for this person.
     *
     * @return array{int, string|null} The position of the pass and the identifier of the last entry read.
     *
     * @throws \RuntimeException If the marker is not one this source wrote for these passes.
     */
    private static function marker(?string $marker, array $names): array
    {
        if ($marker === null) {
            return [0, null];
        }
        $parts = explode(':', $marker, 2);
        $index = array_search($parts[0], $names, \true);
        if (count($parts) !== 2 || $index === \false || $parts[1] === '') {
            throw new \RuntimeException('The continuation marker of the log is not one it wrote');
        }
        return [$index, $parts[1]];
    }
    /**
     * Tells whether one of the given passes lists an entry already.
     *
     * @param list<array{name: string, account: AccountRef|null, email: string|null, tuurio: TuurioAccountId|null}> $passes The earlier passes.
     * @param AuditEntry                                                                                             $entry  The entry.
     *
     * @return bool True if the entry matches the filter of one of them.
     */
    private static function matchesAny(array $passes, AuditEntry $entry): bool
    {
        foreach ($passes as $pass) {
            $matches = match (\true) {
                $pass['account'] !== null => $entry->actor !== null && $entry->actor->equals($pass['account']) || $entry->account !== null && $entry->account->equals($pass['account']),
                $pass['tuurio'] !== null => $entry->tuurioAccount !== null && $entry->tuurioAccount->equals($pass['tuurio']),
                default => $entry->email !== null && $pass['email'] !== null && strcasecmp($entry->email, $pass['email']) === 0,
            };
            if ($matches) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Describes an entry as an item.
     *
     * @param AuditEntry $entry The entry.
     *
     * @return PersonalDataItem The item with every field of the entry.
     */
    private static function item(AuditEntry $entry): PersonalDataItem
    {
        $values = ['id' => (string) $entry->id, 'time' => gmdate('Y-m-d\TH:i:s\Z', $entry->at), 'action' => $entry->action, 'actor' => $entry->actor === null ? null : $entry->actor->pool . '|' . $entry->actor->id, 'account' => $entry->account === null ? null : $entry->account->pool . '|' . $entry->account->id, 'tuurio_account' => $entry->tuurioAccount === null ? null : $entry->tuurioAccount->issuer->value . '|' . $entry->tuurioAccount->subject, 'email' => $entry->email, 'ip' => $entry->ip];
        foreach ($entry->details as $name => $value) {
            $values['detail.' . $name] = $value;
        }
        return new PersonalDataItem(self::KIND_ENTRY, array_filter($values, static fn(?string $value): bool => $value !== null));
    }
    /**
     * Summarises kept entries.
     *
     * @param list<AuditEntry> $entries The entries.
     *
     * @return list<PersonalDataItem> One summary, or empty if there are no entries.
     */
    private static function kept(array $entries): array
    {
        if ($entries === []) {
            return [];
        }
        $times = array_map(static fn(AuditEntry $entry): int => $entry->at, $entries);
        return [new PersonalDataItem(self::KIND_KEPT, ['count' => (string) count($entries), 'oldest' => gmdate('Y-m-d\TH:i:s\Z', min($times)), 'newest' => gmdate('Y-m-d\TH:i:s\Z', max($times))], UserMessage::PersonalDataKeptLog->value)];
    }
}

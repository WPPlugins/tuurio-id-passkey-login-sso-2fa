<?php

/**
 * Information about, and deletion of, the account module's own data on one person.
 *
 * Use cases UC-26 step 7 and F4, UC-20. Requirements ANF-KERN-633 (the link with the details from
 * Tuurio, the waiting room, open operations and the address states, found by the website account or by
 * an e-mail address, given out completely and deleted on request; also for a person who only waits),
 * ANF-KERN-137 (refusals are data of the waiting room), ANF-KERN-101 (the address finds the data
 * only for this request; it never decides about a link) and ANF-KERN-122 (an account stays "address
 * unchecked" until an administrator has checked its address; a deletion keeps that block with its
 * reason, as ANF-KERN-633 allows for what must stay).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\LinkRequest;
use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\AccountLink\Internal\UnlinkEffects;
use TuurioId\Core\AccountLink\Internal\WaitingEntry;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\PersonalDataIdentity;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\PersonQuery;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Session\Api\AccountSessionEnd;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * One source per group of the account module's data: links, waiting room, confirmation links.
 *
 * {@see AccountServices::personalDataSources()} returns the three; the binding passes them to
 * {@see \TuurioId\Core\Binding\Api\PersonalDataRequests} with the other modules' sources. A deletion
 * keeps nothing: removing a link also ends the sessions that began through it, and the person signs in
 * again as a person without a link. Every record is found in full; the groups are small enough that no
 * request needs to continue (the waiting room holds at most its hourly limit per hour for 30 days).
 *
 * The links decide who the person is: the link of the website account asked for, or the links whose
 * last address from Tuurio is the address asked for. {@see self::identify()} adds their accounts and
 * Tuurio accounts to the request; every source of the core then finds its records with that identity,
 * also after the links source has removed a link, and {@see \TuurioId\Core\Binding\Api\PersonalDataRequests}
 * deletes with these sources last (ANF-KERN-633).
 *
 * Example:
 *
 * ```php
 * $report = (new PersonalDataRequests($services->personalDataSources(), $logger))->export(new PersonQuery($account, null));
 * ```
 */
final class AccountPersonalData implements PersonalDataIdentity
{
    /**
     * Source of links, their details from Tuurio and the address states.
     */
    public const LINKS = 'account_links';
    /**
     * Source of waiting-room entries and refusals.
     */
    public const WAITING_ROOM = 'waiting_room';
    /**
     * Source of open confirmation links and their daily count.
     */
    public const LINK_REQUESTS = 'link_requests';
    /**
     * Lifetime of that lock, long enough for one removal.
     */
    private const UNLINK_LOCK_SECONDS = 30;
    /**
     * Creates one source; {@see AccountServices} builds the three.
     *
     * @param string          $source     One of the constants of this class.
     * @param LinkStore       $links      The binding's link store.
     * @param DurableStore    $store      The durable store.
     * @param HostSessions    $sessions   The host's sessions.
     * @param AddressStates   $states     The address states, for the block a deleted link leaves.
     * @param AuditTrail      $audit      The log of events.
     * @param ShortLivedStore $shortLived Holds the lock per account while a link is removed.
     *
     * @throws \InvalidArgumentException If the source is unknown.
     */
    public function __construct(private readonly string $source, private readonly LinkStore $links, private readonly DurableStore $store, private readonly HostSessions $sessions, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly AuditTrail $audit, private readonly ShortLivedStore $shortLived)
    {
        if (!in_array($source, [self::LINKS, self::WAITING_ROOM, self::LINK_REQUESTS], \true)) {
            throw new \InvalidArgumentException('Unknown source of the account module');
        }
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return $this->source;
    }
    /**
     * {@inheritDoc}
     *
     * The same for each of the three sources: the website accounts and Tuurio accounts of the person's
     * links as they are stored now.
     */
    public function identify(PersonQuery $person): PersonQuery
    {
        $links = $this->linksOf($person);
        return $person->withIdentity(array_map(static fn(LinkRecord $link): AccountRef => $link->account, $links), array_map(static fn(LinkRecord $link): TuurioAccountId => $link->tuurioAccount, $links));
    }
    /**
     * {@inheritDoc}
     */
    public function export(PersonQuery $person): array
    {
        return array_map(static fn(array $found): PersonalDataItem => $found['item'], $this->find($person));
    }
    /**
     * {@inheritDoc}
     *
     * Only the block "address unchecked" is kept, reduced to the account and the time, with the reason
     * {@see UserMessage::PersonalDataKeptAddressBlock}: without it the website's own password sign-in and
     * "forgot password" would accept the account through an address nobody has checked (ANF-KERN-122).
     */
    public function erase(PersonQuery $person): array
    {
        $kept = [];
        foreach ($this->find($person) as $found) {
            $found['erase']();
            if (isset($found['kept'])) {
                $kept[] = $found['kept'];
            }
        }
        $this->audit->record('tuurio-id.personal-data.erased', null, $person->account, null, ['source' => $this->source]);
        return $kept;
    }
    /**
     * Finds the person's records of this source, each with the way to delete it.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<array{item: PersonalDataItem, erase: \Closure(): void, kept?: PersonalDataItem}> The records
     *         and what stays of them.
     */
    private function find(PersonQuery $person): array
    {
        // Joining the identity again changes nothing after PersonalDataRequests resolved it, and lets
        // a source called on its own find the same records.
        $person = $this->identify($person);
        return match ($this->source) {
            self::LINKS => $this->findLinks($person),
            self::WAITING_ROOM => $this->findWaiting($person, $person->tuurioAccounts),
            default => $this->findRequests($person, $person->tuurioAccounts),
        };
    }
    /**
     * Finds the link of the person's account, or the links whose last address from Tuurio is the
     * person's, with the address states.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<array{item: PersonalDataItem, erase: \Closure(): void, kept?: PersonalDataItem}> The records
     *         and what stays of them.
     */
    private function findLinks(PersonQuery $person): array
    {
        $found = [];
        foreach ($this->linksOf($person) as $link) {
            $account = $link->account;
            $details = LinkDetails::decode($link->details);
            $record = ['item' => new PersonalDataItem('account_link', array_filter(['account' => $account->id, 'pool' => $account->pool, 'issuer' => $link->tuurioAccount->issuer->value, 'subject' => $link->tuurioAccount->subject, 'last_email' => $details->email, 'last_sign_in' => $details->lastSignIn === null ? null : gmdate('Y-m-d\TH:i:s\Z', $details->lastSignIn), 'address_taken_over' => $details->takenOver === null ? null : gmdate('Y-m-d\TH:i:s\Z', $details->takenOver)], static fn(?string $value): bool => $value !== null)), 'erase' => function () use ($link, $person): void {
                // The records found through the link's Tuurio account go while the link still names
                // it, so that the order of the sources and a repeated request find them all. Deleting
                // the link counts as unlinking: the account is "address unchecked" before the link
                // goes, and the sessions end before it, so that a failure leaves the link to find
                // them again and the password sign-in closed (ANF-KERN-633, ANF-KERN-122,
                // ANF-KERN-142).
                foreach ([...$this->findWaiting($person, [$link->tuurioAccount]), ...$this->findRequests($person, [$link->tuurioAccount])] as $record) {
                    $record['erase']();
                }
                // Under the same lock per account as an unlinking, so that an unlinking whose rollback
                // restores what it saw before cannot bring back the link or withdraw the block of
                // this deletion while it runs; a deletion that finds the lock taken changes nothing
                // and fails, so the request counts as incomplete and is asked again.
                $lock = UnlinkEffects::LOCK_PREFIX . AccountKeys::account($link->account);
                if (!$this->shortLived->add($lock, '1', self::UNLINK_LOCK_SECONDS)) {
                    throw new \RuntimeException('Another removal of this account is running');
                }
                try {
                    $this->states->markUnverified($link->account, null);
                    AccountSessionEnd::endAll($this->sessions, $link->account);
                    $this->links->removeLink($link->account, $link->tuurioAccount);
                } finally {
                    try {
                        $this->shortLived->delete($lock);
                    } catch (\RuntimeException) {
                        // The lock ends with its lifetime.
                    }
                }
            }];
            if ($this->store->get(AccountKeys::UNVERIFIED, AccountKeys::account($account)) === null) {
                // Named once: an existing block is named by the address states below.
                $record['kept'] = new PersonalDataItem('address_unverified', ['account' => $account->id, 'pool' => $account->pool], UserMessage::PersonalDataKeptAddressBlock->value);
            }
            $found[] = $record;
        }
        foreach ($person->accounts() as $account) {
            $key = AccountKeys::account($account);
            foreach ([AccountKeys::UNVERIFIED => 'address_unverified', AccountKeys::CONFLICT => 'address_conflict', AccountKeys::PENDING_EMAIL => 'address_pending', AccountKeys::REJECTED_EMAIL => 'address_rejected'] as $collection => $kind) {
                $stored = $this->store->get($collection, $key);
                if ($stored === null) {
                    continue;
                }
                $values = ['account' => $account->id, 'pool' => $account->pool];
                $email = self::field($stored->value, 'email');
                if ($email !== null) {
                    $values['email'] = $email;
                }
                if ($collection === AccountKeys::UNVERIFIED) {
                    // The block stays until an administrator has checked the address (ANF-KERN-122);
                    // it keeps only what it needs: the account and the time.
                    $found[] = ['item' => new PersonalDataItem($kind, $values), 'erase' => fn() => $this->store->put(AccountKeys::UNVERIFIED, $key, StrictJson::encode(self::blockOnly($stored->value, $account)), null), 'kept' => new PersonalDataItem($kind, ['account' => $account->id, 'pool' => $account->pool], UserMessage::PersonalDataKeptAddressBlock->value)];
                    continue;
                }
                $found[] = ['item' => new PersonalDataItem($kind, $values), 'erase' => fn() => $this->store->delete($collection, $key)];
            }
        }
        return $found;
    }
    /**
     * Finds waiting-room entries and refusals of the person's address or Tuurio account.
     *
     * @param PersonQuery           $person         The person.
     * @param list<TuurioAccountId> $tuurioAccounts The Tuurio accounts of the person's identity.
     *
     * @return list<array{item: PersonalDataItem, erase: \Closure(): void, kept?: PersonalDataItem}> The records
     *         and what stays of them.
     */
    private function findWaiting(PersonQuery $person, array $tuurioAccounts): array
    {
        $found = [];
        foreach ([AccountKeys::WAITING => 'waiting_room_entry', AccountKeys::REFUSED => 'waiting_room_refusal'] as $collection => $kind) {
            foreach ($this->entries($collection) as $key => $value) {
                try {
                    $entry = WaitingEntry::decode($value);
                } catch (InvalidInput) {
                    continue;
                }
                if (!self::sameAddress($entry->email, $person->email) && !self::contains($tuurioAccounts, $entry->tuurioAccount)) {
                    continue;
                }
                $found[] = ['item' => new PersonalDataItem($kind, array_filter(['issuer' => $entry->tuurioAccount->issuer->value, 'subject' => $entry->tuurioAccount->subject, 'email' => $entry->email, 'at' => gmdate('Y-m-d\TH:i:s\Z', $entry->at), 'reason' => $entry->reason->value, 'pool' => $entry->pool, 'area' => $entry->area], static fn(?string $value): bool => $value !== null)), 'erase' => fn() => $this->store->delete($collection, $key)];
            }
        }
        return $found;
    }
    /**
     * Finds open confirmation links of the person's account, address or Tuurio account, and the daily
     * count.
     *
     * @param PersonQuery           $person         The person.
     * @param list<TuurioAccountId> $tuurioAccounts The Tuurio accounts of the person's identity.
     *
     * @return list<array{item: PersonalDataItem, erase: \Closure(): void, kept?: PersonalDataItem}> The records
     *         and what stays of them.
     */
    private function findRequests(PersonQuery $person, array $tuurioAccounts): array
    {
        $found = [];
        foreach ($this->entries(AccountKeys::REQUESTS) as $key => $value) {
            try {
                $request = LinkRequest::decode($value);
            } catch (InvalidInput) {
                continue;
            }
            $mine = self::containsAccount($person->accounts(), $request->account) || self::sameAddress($request->accountEmail, $person->email) || self::sameAddress($request->tuurioEmail, $person->email) || self::contains($tuurioAccounts, $request->tuurioAccount);
            if (!$mine) {
                continue;
            }
            $found[] = ['item' => new PersonalDataItem('confirmation_link', array_filter(['account' => $request->account->id, 'pool' => $request->account->pool, 'issuer' => $request->tuurioAccount->issuer->value, 'subject' => $request->tuurioAccount->subject, 'email_at_tuurio' => $request->tuurioEmail, 'email_of_account' => $request->accountEmail, 'sent' => gmdate('Y-m-d\TH:i:s\Z', $request->createdAt), 'valid_until' => gmdate('Y-m-d\TH:i:s\Z', $request->validUntil)], static fn(?string $value): bool => $value !== null)), 'erase' => fn() => $this->store->delete(AccountKeys::REQUESTS, $key)];
        }
        foreach ($person->accounts() as $account) {
            $key = AccountKeys::account($account);
            if ($this->store->get(AccountKeys::MAILS, $key) !== null) {
                $found[] = ['item' => new PersonalDataItem('confirmation_link_count', ['account' => $account->id, 'pool' => $account->pool]), 'erase' => fn() => $this->store->delete(AccountKeys::MAILS, $key)];
            }
        }
        return $found;
    }
    /**
     * Reduces a stored "address unchecked" to what the block needs.
     *
     * @param string     $stored  The stored text.
     * @param AccountRef $account The account.
     *
     * @return array<string, int|string> The account, its pool and, where readable, the time the state
     *                                   began.
     */
    private static function blockOnly(string $stored, AccountRef $account): array
    {
        try {
            $at = StrictJson::optionalInt(StrictJson::decodeObject($stored), 'at');
        } catch (InvalidInput) {
            $at = null;
        }
        $record = ['pool' => $account->pool, 'account' => $account->id];
        return $at === null ? $record : ['at' => $at] + $record;
    }
    /**
     * Returns the links of the person: that of the account, or those whose last address is the person's.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<LinkRecord> The links.
     */
    private function linksOf(PersonQuery $person): array
    {
        if ($person->account !== null) {
            $link = $this->links->findLink($person->account);
            return $link === null ? [] : [$link];
        }
        $found = [];
        foreach (Pages::links($this->links) as $link) {
            if (self::sameAddress(LinkDetails::decode($link->details)->email, $person->email)) {
                $found[] = $link;
            }
        }
        return $found;
    }
    /**
     * Reads every entry of a collection.
     *
     * @param string $collection The collection.
     *
     * @return array<string, string> The values by key.
     */
    private function entries(string $collection): array
    {
        $found = [];
        foreach (Pages::entries($this->store, $collection) as $entry) {
            $found[$entry->key] = $entry->value;
        }
        return $found;
    }
    /**
     * Compares two addresses without regard to letter case.
     *
     * @param string|null $stored The stored address.
     * @param string|null $asked  The address of the request.
     *
     * @return bool True if both are given and equal.
     */
    private static function sameAddress(?string $stored, ?string $asked): bool
    {
        return $stored !== null && $asked !== null && strcasecmp($stored, $asked) === 0;
    }
    /**
     * Tells whether a list names a Tuurio account.
     *
     * @param list<TuurioAccountId> $list    The list.
     * @param TuurioAccountId       $account The Tuurio account.
     *
     * @return bool True if it is in the list.
     */
    private static function contains(array $list, TuurioAccountId $account): bool
    {
        foreach ($list as $listed) {
            if ($listed->equals($account)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether a list names a website account.
     *
     * @param list<AccountRef> $list    The list.
     * @param AccountRef       $account The account.
     *
     * @return bool True if it is in the list.
     */
    private static function containsAccount(array $list, AccountRef $account): bool
    {
        foreach ($list as $listed) {
            if ($listed->equals($account)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Reads one text field of a stored record.
     *
     * @param string $stored The record.
     * @param string $name   The field.
     *
     * @return string|null The value, or null.
     */
    private static function field(string $stored, string $name): ?string
    {
        try {
            return StrictJson::optionalString(StrictJson::decodeObject($stored), $name);
        } catch (InvalidInput) {
            return null;
        }
    }
}

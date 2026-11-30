<?php

/**
 * The two states of a website account's address that the core keeps: "address unchecked" and
 * "address reconciliation open".
 *
 * Use cases UC-21 step 6 and F2, UC-22 F1 and F2, UC-11 step 3 (d). Requirements ANF-KERN-122 (after
 * unlinking an account is "address unchecked" until an administrator confirms its stored address;
 * meanwhile no confirmation link, no password sign-in, no "forgot password"), ANF-KERN-127 (an address
 * held by another account is not taken over; the account is "address reconciliation open" until the
 * takeover succeeds or an administrator has checked the stored address), ANF-KERN-129 (both states are
 * shown), ANF-KERN-401, ANF-KERN-402, ANF-KERN-628 (1) (the switch-off locks the accounts in either
 * state); one definition of each state.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\Binding\Api\DurableEntry;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Keeps each state as one entry of the durable store per account, without deadline; the entry names its
 * account, because the key is a digest that cannot be read back.
 *
 * Every rule that depends on a state reads it here: the sign-in page
 * ({@see \TuurioId\Core\Session\Api\SignInPaths}), the confirmation link, the waiting room and the
 * overview of links. A failing store when reading counts as the state being set, so a rule fails
 * closed (ANF-KERN-502).
 *
 * Example:
 *
 * ```php
 * if ($states->isUnverified($account)) { ... }
 * $toLock = $states->accounts();
 * ```
 */
final class AddressStates
{
    /**
     * Creates the states.
     *
     * @param DurableStore $store The binding's durable store.
     * @param Clock        $clock The clock.
     */
    public function __construct(private readonly DurableStore $store, private readonly Clock $clock)
    {
    }
    /**
     * Tells whether an account is "address unchecked".
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if set, or if the store cannot be read.
     *
     * @phpstan-impure
     */
    public function isUnverified(AccountRef $account): bool
    {
        return $this->isSet(AccountKeys::UNVERIFIED, $account);
    }
    /**
     * Tells whether an account is "address reconciliation open".
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if set, or if the store cannot be read.
     *
     * @phpstan-impure
     */
    public function isConflict(AccountRef $account): bool
    {
        return $this->isSet(AccountKeys::CONFLICT, $account);
    }
    /**
     * Tells whether an account is "link pending" (ANF-KERN-145).
     *
     * Every own sign-in of the website refuses such an account like one "address unchecked"
     * (ANF-KERN-402); a link from the waiting room makes it usable through Tuurio, and every own sign-in
     * of a linked account is refused anyway.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True if set, or if the store cannot be read.
     *
     * @phpstan-impure
     */
    public function isLinkPending(AccountRef $account): bool
    {
        return $this->isSet(AccountKeys::LINK_PENDING, $account);
    }
    /**
     * Marks an account "link pending" (ANF-KERN-145).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function markLinkPending(AccountRef $account): void
    {
        $this->store->put(AccountKeys::LINK_PENDING, AccountKeys::account($account), StrictJson::encode(['at' => $this->clock->now(), 'pool' => $account->pool, 'account' => $account->id]), null);
    }
    /**
     * Ends "link pending" for an account that was linked (ANF-KERN-145).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails; the account then stays refused for every own
     *                           sign-in, which is the safe side.
     */
    public function clearLinkPending(AccountRef $account): void
    {
        $this->store->delete(AccountKeys::LINK_PENDING, AccountKeys::account($account));
    }
    /**
     * Marks an account "address unchecked", keeping when its address was last taken over from Tuurio.
     *
     * @param AccountRef $account       The account.
     * @param int|null   $lastTakenOver When the address was last taken over from Tuurio, or null.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function markUnverified(AccountRef $account, ?int $lastTakenOver): void
    {
        $record = ['at' => $this->clock->now(), 'pool' => $account->pool, 'account' => $account->id];
        if ($lastTakenOver !== null) {
            $record['taken_over'] = $lastTakenOver;
        }
        $this->store->put(AccountKeys::UNVERIFIED, AccountKeys::account($account), StrictJson::encode($record), null);
    }
    /**
     * Marks an account "address reconciliation open".
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function markConflict(AccountRef $account): void
    {
        $this->store->put(AccountKeys::CONFLICT, AccountKeys::account($account), StrictJson::encode(['at' => $this->clock->now(), 'pool' => $account->pool, 'account' => $account->id]), null);
    }
    /**
     * Returns every account that is "address unchecked", "address reconciliation open" or "link pending".
     *
     * Only reads. The switch-off locks these accounts, because their stored address is not checked and
     * "forgot password" must not bring them back (ANF-KERN-628 (1)). The store is read to its end
     * ({@see Pages}); an account in both states is returned once.
     *
     * @return list<AccountRef> The accounts, in no particular order.
     *
     * @throws \RuntimeException If the store fails, or an entry does not name the account of its key; a
     *                           list with a gap would leave an account unlocked.
     *
     * @phpstan-impure
     */
    public function accounts(): array
    {
        $accounts = [];
        foreach ([AccountKeys::UNVERIFIED, AccountKeys::CONFLICT, AccountKeys::LINK_PENDING] as $collection) {
            foreach (Pages::entries($this->store, $collection) as $entry) {
                $accounts[$entry->key] = self::accountOf($entry);
            }
        }
        return array_values($accounts);
    }
    /**
     * Returns when the address of an "address unchecked" account was last taken over from Tuurio.
     *
     * @param AccountRef $account The account.
     *
     * @return int|null The time (UTC seconds), or null if unknown or the state is not set.
     *
     * @phpstan-impure
     */
    public function lastTakenOver(AccountRef $account): ?int
    {
        $entry = $this->store->get(AccountKeys::UNVERIFIED, AccountKeys::account($account));
        if ($entry === null) {
            return null;
        }
        return StrictJson::optionalInt(StrictJson::decodeObject($entry->value), 'taken_over');
    }
    /**
     * Withdraws "address unchecked" that an operation set and then undid (ANF-KERN-142).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function withdrawUnverified(AccountRef $account): void
    {
        $this->store->delete(AccountKeys::UNVERIFIED, AccountKeys::account($account));
    }
    /**
     * Ends "address reconciliation open" after a successful takeover.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function clearConflict(AccountRef $account): void
    {
        $this->store->delete(AccountKeys::CONFLICT, AccountKeys::account($account));
    }
    /**
     * Ends both states, because an administrator has checked the stored address.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function addressChecked(AccountRef $account): void
    {
        $this->store->delete(AccountKeys::UNVERIFIED, AccountKeys::account($account));
        $this->store->delete(AccountKeys::CONFLICT, AccountKeys::account($account));
    }
    /**
     * Removes every state of a deleted account: "address unchecked", "address reconciliation open" and
     * "link pending" (ANF-KERN-130, ANF-KERN-145).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function forget(AccountRef $account): void
    {
        $this->addressChecked($account);
        $this->store->delete(AccountKeys::PENDING_EMAIL, AccountKeys::account($account));
        $this->store->delete(AccountKeys::REJECTED_EMAIL, AccountKeys::account($account));
        $this->clearLinkPending($account);
    }
    /**
     * Reads the account an entry names and checks it against the entry's key.
     *
     * @param DurableEntry $entry The entry.
     *
     * @return AccountRef The account.
     *
     * @throws \RuntimeException If the entry names no account or another one than its key.
     */
    private static function accountOf(DurableEntry $entry): AccountRef
    {
        try {
            $record = StrictJson::decodeObject($entry->value);
            $account = new AccountRef(StrictJson::requiredString($record, 'account'), StrictJson::requiredString($record, 'pool'));
        } catch (InvalidInput $unreadable) {
            throw new \RuntimeException('An address state does not name its account', 0, $unreadable);
        }
        if (!hash_equals($entry->key, AccountKeys::account($account))) {
            throw new \RuntimeException('An address state names another account than its key');
        }
        return $account;
    }
    /**
     * Tells whether a state is set.
     *
     * @param string     $collection The state's collection.
     * @param AccountRef $account    The account.
     *
     * @return bool True if set or unreadable.
     */
    private function isSet(string $collection, AccountRef $account): bool
    {
        try {
            return $this->store->get($collection, AccountKeys::account($account)) !== null;
        } catch (\Throwable) {
            return \true;
        }
    }
}

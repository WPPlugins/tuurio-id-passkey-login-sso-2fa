<?php

/**
 * The accounts locked at switching off, as a source for information and deletion about a person.
 *
 * Use cases UC-26 and UC-05 (F2). Requirements ANF-KERN-633 (every piece of data about a person listed;
 * a deletion names what must stay, with its reason) and ANF-KERN-630 (1) (the accounts locked at
 * switching off stay locked and are listed until an administrator lifts the lock).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountPools;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\PersonalDataSource;
use TuurioId\Core\Binding\Api\PersonQuery;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Answers for the collection {@see Lifecycle::LOCKED_COLLECTION}: one entry per account locked at
 * switching off, holding its pool and identifier.
 *
 * The person is named by website account or by e-mail address; the source answers for every account of
 * the person's identity ({@see PersonQuery::accounts()}) and for every account with that address in
 * every pool. A deletion keeps an entry while the account is still locked: the entry is
 * what shows the administrators which accounts to check before lifting their lock, and deleting it would
 * leave the lock in place with nobody pointed at it (ANF-KERN-630 (1)); it is named with the reason
 * {@see UserMessage::PersonalDataKeptLock}. An entry whose account is no longer locked, or no longer
 * exists, serves no purpose any more and is deleted.
 */
final class LockedAccountsPersonalData implements PersonalDataSource
{
    /**
     * The source's name, which stays the same across versions.
     */
    public const NAME = 'locked_at_off';
    /**
     * The kind of the listed entries.
     */
    public const KIND = 'locked_at_switch_off';
    /**
     * Creates the source.
     *
     * @param DurableStore     $durable  The durable store with the collection.
     * @param AccountDirectory $accounts The website's accounts.
     * @param AccountPools     $pools    The pools, to find the accounts of an address.
     */
    public function __construct(private readonly DurableStore $durable, private readonly AccountDirectory $accounts, private readonly AccountPools $pools)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return self::NAME;
    }
    /**
     * {@inheritDoc}
     *
     * @return list<PersonalDataItem> One entry per account of the person that was locked at switching
     *                                off and is still recorded, with pool, account and whether it is
     *                                still locked.
     */
    public function export(PersonQuery $person): array
    {
        $items = [];
        foreach ($this->recorded($person) as $account) {
            $items[] = new PersonalDataItem(self::KIND, ['pool' => $account->pool, 'account' => $account->id, 'locked' => $this->accounts->status($account)->locked ? 'yes' : 'no']);
        }
        return $items;
    }
    /**
     * {@inheritDoc}
     *
     * @return list<PersonalDataItem> The entries kept because their account is still locked, each with
     *                                the reason {@see UserMessage::PersonalDataKeptLock}.
     */
    public function erase(PersonQuery $person): array
    {
        $kept = [];
        foreach ($this->recorded($person) as $account) {
            if ($this->accounts->status($account)->locked) {
                $kept[] = new PersonalDataItem(self::KIND, ['pool' => $account->pool, 'account' => $account->id], UserMessage::PersonalDataKeptLock->value);
                continue;
            }
            $this->durable->delete(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, \TuurioId\Core\Settings\Api\SwitchOff::lockKey($account));
        }
        return $kept;
    }
    /**
     * Lists the person's accounts that have an entry in the collection.
     *
     * @param PersonQuery $person The person.
     *
     * @return list<AccountRef> The accounts, each once.
     *
     * @throws \RuntimeException If the store or the binding fail.
     */
    private function recorded(PersonQuery $person): array
    {
        $candidates = $person->accounts();
        if ($person->email !== null) {
            foreach ($this->pools->pools() as $pool) {
                $candidates = [...$candidates, ...$this->accounts->findByEmail($person->email, $pool->pool)];
            }
        }
        $found = [];
        foreach ($candidates as $account) {
            $key = \TuurioId\Core\Settings\Api\SwitchOff::lockKey($account);
            if (!isset($found[$key]) && $this->durable->get(\TuurioId\Core\Settings\Api\Lifecycle::LOCKED_COLLECTION, $key) !== null) {
                $found[$key] = $account;
            }
        }
        return array_values($found);
    }
}

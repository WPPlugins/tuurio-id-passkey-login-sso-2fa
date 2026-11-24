<?php

/**
 * The person a request for information or deletion is about.
 *
 * Use case UC-26. Requirement ANF-KERN-633: a person is given by the website account or by an e-mail
 * address; every source finds the person's data by the same identity, whatever another source deleted
 * before.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Names the website account, the e-mail address, or both, where each source goes on when an earlier
 * answer had to be continued, and the identity the core resolved for the request.
 *
 * The binding gives the account, the address and the markers. {@see PersonalDataRequests} adds the
 * identity before it asks any source ({@see PersonalDataIdentity}): the website accounts linked to the
 * person and their Tuurio accounts. Every source uses that identity instead of reading the links again,
 * so a source that runs later finds what belongs to a link an earlier one has already removed. A
 * continuation carries that identity among its markers ({@see PersonalDataRequests::IDENTITY}), so it
 * stays the same for every call of one request.
 */
final class PersonQuery
{
    /**
     * Creates the query.
     *
     * @param AccountRef|null        $account        The website account, if known.
     * @param string|null            $email          The e-mail address, if known; compared without
     *                                               regard to letter case.
     * @param array<string, string>  $resumeAfter    By source name, the marker where that source goes
     *                                               on, from {@see PersonalDataReport::$resumeAfter} of
     *                                               the previous answer; empty for a new request
     *                                               (ANF-KERN-633 (3)).
     * @param list<AccountRef>       $linkedAccounts The website accounts whose link belongs to the
     *                                               person, as resolved by the core; empty before.
     * @param list<TuurioAccountId>  $tuurioAccounts The Tuurio accounts of those links, as resolved by
     *                                               the core; empty before.
     *
     * @throws InvalidInput If neither account nor address is given, or the address is empty.
     */
    public function __construct(public readonly ?AccountRef $account, public readonly ?string $email, public readonly array $resumeAfter = [], public readonly array $linkedAccounts = [], public readonly array $tuurioAccounts = [])
    {
        if ($account === null && $email === null || $email === '') {
            throw new InvalidInput('A request about a person needs an account or an address');
        }
    }
    /**
     * Returns the marker where a source goes on.
     *
     * @param string $source The source's name.
     *
     * @return string|null The marker, or null if the source starts at the beginning.
     */
    public function resumeAfterFor(string $source): ?string
    {
        return $this->resumeAfter[$source] ?? null;
    }
    /**
     * Returns the query with further parts of the identity; what it names already stays.
     *
     * @param list<AccountRef>      $linkedAccounts Website accounts whose link belongs to the person.
     * @param list<TuurioAccountId> $tuurioAccounts The Tuurio accounts of those links.
     *
     * @return self The same request with the joined identity, each account once.
     */
    public function withIdentity(array $linkedAccounts, array $tuurioAccounts): self
    {
        $accounts = $this->linkedAccounts;
        foreach ($linkedAccounts as $account) {
            if (!self::namesAccount($accounts, $account)) {
                $accounts[] = $account;
            }
        }
        $tuurio = $this->tuurioAccounts;
        foreach ($tuurioAccounts as $tuurioAccount) {
            if (!self::namesTuurioAccount($tuurio, $tuurioAccount)) {
                $tuurio[] = $tuurioAccount;
            }
        }
        return new self($this->account, $this->email, $this->resumeAfter, $accounts, $tuurio);
    }
    /**
     * Returns every website account of the person: the one asked for and the linked ones.
     *
     * @return list<AccountRef> The accounts, each once; empty for a request by address without links.
     */
    public function accounts(): array
    {
        $accounts = $this->account === null ? [] : [$this->account];
        foreach ($this->linkedAccounts as $account) {
            if (!self::namesAccount($accounts, $account)) {
                $accounts[] = $account;
            }
        }
        return $accounts;
    }
    /**
     * Tells whether a list names a website account.
     *
     * @param list<AccountRef> $list    The list.
     * @param AccountRef       $account The account.
     *
     * @return bool True if it is in the list.
     */
    private static function namesAccount(array $list, AccountRef $account): bool
    {
        foreach ($list as $listed) {
            if ($listed->equals($account)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether a list names a Tuurio account.
     *
     * @param list<TuurioAccountId> $list    The list.
     * @param TuurioAccountId       $account The Tuurio account.
     *
     * @return bool True if it is in the list.
     */
    private static function namesTuurioAccount(array $list, TuurioAccountId $account): bool
    {
        foreach ($list as $listed) {
            if ($listed->equals($account)) {
                return \true;
            }
        }
        return \false;
    }
}

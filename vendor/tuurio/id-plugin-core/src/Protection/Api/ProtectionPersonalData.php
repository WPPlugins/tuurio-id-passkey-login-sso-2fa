<?php

/**
 * The personal data of the Protection module for requests for information and deletion.
 *
 * Use case UC-26. Requirement ANF-KERN-633 (open operations are listed completely and deleted on
 * request); ANF-KERN-137.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Binding\Api\PersonalDataSource;
use TuurioId\Core\Binding\Api\PersonQuery;
/**
 * Lists and deletes what the module keeps about an account: open four-eyes requests and confirmation
 * links it asked for, the critical operation kept during its renewed sign-in, and its place in the list
 * of administrators last seen with the note that it did not sign in for long.
 *
 * The emergency access keeps only a check value of the code without reference to a person, and the
 * moment the checklist was reopened carries no person either; neither is listed. Entries in the log
 * store are listed by the source of the log. The module keeps no address: it answers for every website
 * account of the person's identity ({@see PersonQuery::accounts()}), so a request by address finds the
 * accounts whose link belongs to it. Deleting keeps nothing and writes no new entry naming the person.
 */
final class ProtectionPersonalData implements PersonalDataSource
{
    /**
     * Name of the source.
     */
    public const NAME = 'protection';
    /**
     * Creates the source.
     *
     * @param CriticalOperations $critical The entrance of critical operations, with the kept ones.
     * @param FourEyesApproval   $fourEyes The four-eyes approval, with requests and links.
     * @param FurtherAdministrators|null $further The further administrators, with their notes; null
     *                                            for a binding without them.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperations $critical, private readonly \TuurioId\Core\Protection\Api\FourEyesApproval $fourEyes, private readonly ?\TuurioId\Core\Protection\Api\FurtherAdministrators $further = null)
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
     */
    public function export(PersonQuery $person): array
    {
        $items = [];
        foreach ($person->accounts() as $account) {
            $items = [...$items, ...$this->fourEyes->personalDataOf($account), ...$this->critical->personalDataOf($account), ...$this->further?->personalDataOf($account) ?? []];
        }
        return $items;
    }
    /**
     * {@inheritDoc}
     */
    public function erase(PersonQuery $person): array
    {
        foreach ($person->accounts() as $account) {
            $this->fourEyes->erasePersonalDataOf($account);
            $this->critical->erasePersonalDataOf($account);
            $this->further?->erasePersonalDataOf($account);
        }
        return [];
    }
}

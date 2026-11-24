<?php

/**
 * What the core looks for in its log.
 *
 * Use cases UC-26, UC-33 and UC-34. Requirements ANF-KERN-625 (an extract of the log for the audit
 * report), ANF-KERN-631 (only administrators read the log) and ANF-KERN-633 (all entries about a person,
 * given by the website account or an e-mail address).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Names the filters of a search; every filter given must match, a filter left null matches all.
 */
final class AuditQuery
{
    /**
     * Creates the query after checking it.
     *
     * @param int|null             $since         Only entries at or after this time (UTC seconds).
     * @param int|null             $until         Only entries before this time (UTC seconds).
     * @param AccountRef|null      $account       Only entries that name this website account as actor
     *                                            or as account affected.
     * @param string|null          $email         Only entries with this e-mail address, compared
     *                                            without regard to letter case.
     * @param TuurioAccountId|null $tuurioAccount Only entries about this Tuurio account.
     * @param string|null          $afterId       Only entries that follow the entry with this
     *                                            identifier in the order of the query, for the next
     *                                            page; the entry itself need not exist any more
     *                                            ({@see AuditLog::find()}).
     * @param int                  $limit         The largest number of entries, 1 to 500.
     * @param bool                 $newestFirst   True for the newest entries first, as the log page of
     *                                            the administration shows them; then the next page
     *                                            holds the entries appended before $afterId. False
     *                                            for the order of appending, as an extract is read.
     *
     * @throws InvalidInput If the limit is outside 1 to 500.
     */
    public function __construct(public readonly ?int $since = null, public readonly ?int $until = null, public readonly ?AccountRef $account = null, public readonly ?string $email = null, public readonly ?TuurioAccountId $tuurioAccount = null, public readonly ?string $afterId = null, public readonly int $limit = 100, public readonly bool $newestFirst = \false)
    {
        if ($limit < 1 || $limit > 500) {
            throw new InvalidInput('A log query returns 1 to 500 entries');
        }
    }
}

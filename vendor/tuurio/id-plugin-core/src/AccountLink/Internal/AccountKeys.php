<?php

/**
 * The keys under which the account module keeps its records in the durable store.
 *
 * Use cases UC-10, UC-11, UC-20, UC-21, UC-22. Requirements ANF-KERN-101 (records are found by the
 * Tuurio account identifier or the website account, never by an e-mail address), ANF-KERN-106 (one
 * open request per pair of website account and Tuurio account), ANF-KERN-112 (one waiting-room entry per
 * Tuurio account and pool) and ANF-KERN-141 (every key names the pool).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Builds every key of the module in one place, as SHA-256 digests of the named parts.
 *
 * The names of the collections begin with `tuurio_id.`, so they are never taken for message names of
 * the log, which begin with `tuurio-id.`.
 *
 * A digest has 64 printable characters, so every key fits the store's limit of 128, and no part needs
 * escaping. Parts are joined with a separator that no part may contain (control character), so two
 * different combinations never give the same text.
 */
final class AccountKeys
{
    /**
     * Waiting-room entries (ANF-KERN-112).
     */
    public const WAITING = 'tuurio_id.waiting_room';
    /**
     * Remembered refusals of the waiting room (ANF-KERN-115).
     */
    public const REFUSED = 'tuurio_id.waiting_refused';
    /**
     * Open confirmation links (ANF-KERN-106).
     */
    public const REQUESTS = 'tuurio_id.link_requests';
    /**
     * Confirmation e-mails sent per website account in the last day (table "Fristen").
     */
    public const MAILS = 'tuurio_id.link_mails';
    /**
     * Accounts whose stored address is unchecked after unlinking (ANF-KERN-122).
     */
    public const UNVERIFIED = 'tuurio_id.address_unverified';
    /**
     * Accounts whose address could not be taken over because another account holds it (ANF-KERN-127).
     */
    public const CONFLICT = 'tuurio_id.address_conflict';
    /**
     * Collection of the accounts "link pending": created by the registration form of another extension
     * after a sign-in with Tuurio and not linked yet (ANF-KERN-145).
     */
    public const LINK_PENDING = 'tuurio_id.link_pending';
    /**
     * New addresses of accounts with backend access that wait for their owner (ANF-KERN-126).
     */
    public const PENDING_EMAIL = 'tuurio_id.address_pending';
    /**
     * The address the owner of an account with backend access rejected, as a digest only: the same
     * address reported again is no new deviation and starts no new request or warning (ANF-KERN-126).
     */
    public const REJECTED_EMAIL = 'tuurio_id.address_rejected';
    /**
     * Prevents instances; the class offers its keys only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the key of a Tuurio account within a pool and an area.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string          $pool          The account pool.
     * @param string          $area          The area.
     *
     * @return string The key.
     */
    public static function person(TuurioAccountId $tuurioAccount, string $pool, string $area): string
    {
        return self::digest('person', $tuurioAccount->issuer->value, $tuurioAccount->subject, $pool, $area);
    }
    /**
     * Returns the key of a pair of website account and Tuurio account.
     *
     * @param AccountRef      $account       The website account.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return string The key.
     */
    public static function pair(AccountRef $account, TuurioAccountId $tuurioAccount): string
    {
        return self::digest('pair', $account->pool, $account->id, $tuurioAccount->issuer->value, $tuurioAccount->subject);
    }
    /**
     * Returns the key of a website account.
     *
     * @param AccountRef $account The website account.
     *
     * @return string The key.
     */
    public static function account(AccountRef $account): string
    {
        return self::digest('account', $account->pool, $account->id);
    }
    /**
     * Tells whether a text has the form of a key of this class.
     *
     * @param string $key The text.
     *
     * @return bool True for 64 lower-case hexadecimal digits.
     */
    public static function isKey(string $key): bool
    {
        return preg_match('/^[0-9a-f]{64}$/D', $key) === 1;
    }
    /**
     * Joins the parts and returns their digest.
     *
     * @param string ...$parts The parts.
     *
     * @return string The digest in hexadecimal.
     */
    private static function digest(string ...$parts): string
    {
        return hash('sha256', implode("\x1f", $parts));
    }
}

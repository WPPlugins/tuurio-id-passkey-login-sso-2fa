<?php

/**
 * The account links in a table of their own.
 *
 * Use cases UC-08 and UC-12. Requirements ANF-WP-113 (own table; the database enforces both
 * directions of a link), ANF-KERN-101 (links only through `iss` and `sub`), ANF-KERN-102 (of two
 * colliding links exactly one is stored), ANF-KERN-142 (an operation removes only its own link) and
 * ANF-KERN-117. Use cases UC-06, UC-21, UC-22 and UC-26 with
 * ANF-KERN-112 and ANF-KERN-129 (details per link), ANF-KERN-131 (links to missing accounts are
 * listed), ANF-KERN-134 and ANF-KERN-141 (6) (all links move to a new issuer or none) and
 * ANF-KERN-629 and ANF-KERN-633 (every link can be listed).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\LinkRecord;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Stores each link as one row with unique keys on the website account and on the Tuurio account
 * within a pool.
 *
 * A link is created by one statement that stores nothing when either unique key is taken, so two
 * concurrent links decide in the database, not in a check before the insert. Every query reads the
 * table itself, never a cache. Identifiers are binary columns and compared byte for byte, so the
 * listing's order by pool and account is the byte order the core expects.
 */
final class LinkTable implements LinkStore
{
    /**
     * Largest length of a link's details in bytes, as the core's interface allows.
     */
    public const MAX_DETAILS = 8192;
    /**
     * Creates the store.
     *
     * @param Clock $clock Clock for the time a link was created.
     */
    public function __construct(private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     *
     * @param TuurioAccountId $tuurio_account Tenant domain and `sub`.
     * @param string          $pool           The account pool.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function findByTuurioAccount(TuurioAccountId $tuurio_account, string $pool): ?AccountRef
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $account_id = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT account_id FROM %i WHERE issuer = %s AND subject = %s AND account_pool = %s', \TuurioId\WordPress\Schema::table('links'), $tuurio_account->issuer->value, $tuurio_account->subject, $pool));
        return is_string($account_id) ? new AccountRef($account_id, $pool) : null;
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef $account The website account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function findByAccount(AccountRef $account): ?TuurioAccountId
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $row = \TuurioId\WordPress\Database::row($wpdb->prepare('SELECT issuer, subject FROM %i WHERE account_pool = %s AND account_id = %s', \TuurioId\WordPress\Schema::table('links'), $account->pool, $account->id));
        if (null === $row || !is_string($row['issuer'] ?? null) || !is_string($row['subject'] ?? null)) {
            return null;
        }
        return new TuurioAccountId(Issuer::fromString($row['issuer']), $row['subject']);
    }
    /**
     * {@inheritDoc}
     *
     * The insert names no value to change on a duplicate key, so a taken account or Tuurio account
     * leaves the stored row as it is and reports no changed row.
     *
     * Every way of linking stores its link here, so this is the one place where a new link of an
     * account of WordPress takes effect (ANF-WP-308, ANF-WP-205, ANF-WP-505). The other sessions of
     * WordPress of the account are ended by the core, which wraps this store
     * ({@see \TuurioId\Core\Session\Api\SessionEndingLinks} with {@see AccountSessions}; the session of
     * the current request stays if it belongs to the same account, the owner linking themselves), so no
     * session of an earlier password sign-in goes on; if that fails, the core removes the row again and
     * reports the failure (ANF-KERN-729). Here the application passwords and the keys other plugins gave
     * the account are revoked ({@see PasswordGuard::account_linked()}, which never throws), and
     * {@see PasswordGuard::LINKED_ACTION} fires for other plugins. A callback of another plugin that
     * throws there is logged and changes nothing: the method still answers that the link was stored,
     * so the core checks the stored result after writing (ANF-KERN-142).
     *
     * @param AccountRef      $account        The website account.
     * @param TuurioAccountId $tuurio_account Tenant domain and `sub`.
     *
     * @throws \RuntimeException If the database reports an error or the sign-in is locked by a second step of another plugin
     *                           ({@see SecondStepLock}, ANF-WP-210); then no link was stored.
     */
    public function createLink(AccountRef $account, TuurioAccountId $tuurio_account): bool
    {
        global $wpdb;
        if ((new \TuurioId\WordPress\SecondStepLock())->blocked()) {
            // While another plugin has a second step of its own on, no account is linked, whichever way
            // asked for it (ANF-WP-210).
            throw new \RuntimeException('No account is linked while the sign-in is locked by a second step of another plugin');
        }
        // The session of an owner who links the own account is marked before the link exists, so that no
        // request of that session meets a linked account with an unmarked session (ANF-WP-214).
        $user = \TuurioId\WordPress\Accounts::user($account);
        $kept = null !== $user && \TuurioId\WordPress\SessionsPast::keep_current($user->ID);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the unique keys decide in one statement (ANF-WP-113, ANF-KERN-102).
        $changed = $wpdb->query($wpdb->prepare('INSERT INTO %i (account_id, account_pool, issuer, subject, created_at) VALUES (%s, %s, %s, %s, %d) ON DUPLICATE KEY UPDATE id = id', \TuurioId\WordPress\Schema::table('links'), $account->id, $account->pool, $tuurio_account->issuer->value, $tuurio_account->subject, $this->clock->now()));
        if (1 !== $changed && $kept) {
            \TuurioId\WordPress\SessionsPast::forget_kept($user->ID);
        }
        if (\false === $changed) {
            throw new \RuntimeException('The account link could not be stored');
        }
        if (1 !== $changed) {
            return \false;
        }
        if (null !== $user) {
            \TuurioId\WordPress\PasswordGuard::account_linked($account);
            try {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- The constant holds the prefixed name `tuurio_id_account_linked`.
                do_action(\TuurioId\WordPress\PasswordGuard::LINKED_ACTION, $account);
            } catch (\Throwable $failure) {
                self::log_hook_failure($account, $failure);
            }
        }
        return \true;
    }
    /**
     * Logs that a callback of another plugin on {@see PasswordGuard::LINKED_ACTION} threw; a failing log
     * changes nothing.
     *
     * @param AccountRef $account The linked account.
     * @param \Throwable $failure What the callback threw; only its class is logged.
     */
    private static function log_hook_failure(AccountRef $account, \Throwable $failure): void
    {
        try {
            \TuurioId\WordPress\CoreServices::instance()->log->warning('tuurio-id.wp.link-hook-failed', array('account' => $account->id, 'pool' => $account->pool, 'error' => $failure::class));
        } catch (\Throwable) {
            // The log is a record; the link does not depend on it.
            return;
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef      $account        The website account.
     * @param TuurioAccountId $tuurio_account The Tuurio account the link must name.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function removeLink(AccountRef $account, TuurioAccountId $tuurio_account): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the condition names the whole link (ANF-KERN-142).
        $removed = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE account_pool = %s AND account_id = %s AND issuer = %s AND subject = %s', \TuurioId\WordPress\Schema::table('links'), $account->pool, $account->id, $tuurio_account->issuer->value, $tuurio_account->subject));
        if (\false === $removed) {
            throw new \RuntimeException('The account link could not be removed');
        }
        if (1 === $removed) {
            // A removed link needs no kept session: the mark set before linking goes with it, also when
            // the core takes a new link back because the other sessions could not end (ANF-KERN-729).
            $user = \TuurioId\WordPress\Accounts::user($account);
            if (null !== $user) {
                \TuurioId\WordPress\SessionsPast::forget_kept($user->ID);
            }
        }
        return 1 === $removed;
    }
    /**
     * {@inheritDoc}
     *
     * Reads one page with a key-set condition on pool and account, so pages stay stable while links
     * are added or removed between them.
     *
     * @param AccountRef|null $after The account of the last link of the previous page, or null.
     * @param positive-int    $limit The largest number of links to return.
     *
     * @return list<LinkRecord> The next links.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function listLinks(?AccountRef $after, int $limit): array
    {
        global $wpdb;
        if (null === $after) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT account_id, account_pool, issuer, subject, details, created_at FROM %i ORDER BY account_pool, account_id LIMIT %d', \TuurioId\WordPress\Schema::table('links'), $limit));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT account_id, account_pool, issuer, subject, details, created_at FROM %i WHERE account_pool > %s OR ( account_pool = %s AND account_id > %s ) ORDER BY account_pool, account_id LIMIT %d', \TuurioId\WordPress\Schema::table('links'), $after->pool, $after->pool, $after->id, $limit));
        }
        $links = array();
        foreach ($rows as $row) {
            $link = self::record($row);
            if (null !== $link) {
                $links[] = $link;
            }
        }
        return $links;
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef $account The website account.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function findLink(AccountRef $account): ?LinkRecord
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $row = \TuurioId\WordPress\Database::row($wpdb->prepare('SELECT account_id, account_pool, issuer, subject, details, created_at FROM %i WHERE account_pool = %s AND account_id = %s', \TuurioId\WordPress\Schema::table('links'), $account->pool, $account->id));
        return is_array($row) ? self::record($row) : null;
    }
    /**
     * {@inheritDoc}
     *
     * The condition names the whole link, so details never land on a link another operation stored
     * meanwhile (ANF-KERN-142). MySQL reports an unchanged row as not changed, so whether the link
     * exists is asked with the same condition first; details equal to the stored ones count as
     * replaced.
     *
     * @param AccountRef      $account        The website account.
     * @param TuurioAccountId $tuurio_account The Tuurio account the link must name.
     * @param string          $details        The core's text, at most {@see self::MAX_DETAILS} bytes.
     *
     * @throws \RuntimeException If the details are too long or the database reports an error; then
     *                           the details are unchanged.
     */
    public function updateDetails(AccountRef $account, TuurioAccountId $tuurio_account, string $details): bool
    {
        global $wpdb;
        if (strlen($details) > self::MAX_DETAILS) {
            throw new \RuntimeException('The details of the account link are too long');
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the condition names the whole link (ANF-KERN-142).
        $changed = $wpdb->query($wpdb->prepare('UPDATE %i SET details = %s WHERE account_pool = %s AND account_id = %s AND issuer = %s AND subject = %s', \TuurioId\WordPress\Schema::table('links'), $details, $account->pool, $account->id, $tuurio_account->issuer->value, $tuurio_account->subject));
        if (\false === $changed) {
            throw new \RuntimeException('The details of the account link could not be stored');
        }
        if ($changed > 0) {
            return \true;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
        $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT 1 FROM %i WHERE account_pool = %s AND account_id = %s AND issuer = %s AND subject = %s AND details = %s', \TuurioId\WordPress\Schema::table('links'), $account->pool, $account->id, $tuurio_account->issuer->value, $tuurio_account->subject, $details));
        return null !== $found;
    }
    /**
     * {@inheritDoc}
     *
     * One statement changes every row of the old issuer. InnoDB undoes a statement as a whole when
     * one of its rows violates a unique key, so a collision with a link already stored for the new
     * issuer leaves every link as it was (ANF-KERN-134, ANF-KERN-141 (6), ANF-KERN-102).
     *
     * @param Issuer $from The issuer the links name now.
     * @param Issuer $to   The issuer they are to name.
     *
     * @throws \RuntimeException If a link would collide or the database fails; then no link changed.
     */
    public function moveIssuer(Issuer $from, Issuer $to): int
    {
        global $wpdb;
        if ($from->value === $to->value) {
            return 0;
        }
        $suppressed = $wpdb->suppress_errors(\true);
        try {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; one statement, all rows or none (ANF-WP-113).
            $moved = $wpdb->query($wpdb->prepare('UPDATE %i SET issuer = %s WHERE issuer = %s', \TuurioId\WordPress\Schema::table('links'), $to->value, $from->value));
        } finally {
            $wpdb->suppress_errors($suppressed);
        }
        if (\false === $moved) {
            throw new \RuntimeException('The account links could not be moved to the new issuer');
        }
        return (int) $moved;
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function hasLinks(): bool
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $found = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT 1 FROM %i LIMIT 1', \TuurioId\WordPress\Schema::table('links')));
        return null !== $found;
    }
    /**
     * Builds a link record from a row of the table.
     *
     * @param array<mixed> $row The row, with account, pool, issuer, subject, details and the time the
     *                          link was created.
     *
     * @return LinkRecord|null The record, or null for a row that cannot be read.
     */
    private static function record(array $row): ?LinkRecord
    {
        if (!is_string($row['account_id'] ?? null) || !is_string($row['account_pool'] ?? null) || !is_string($row['issuer'] ?? null) || !is_string($row['subject'] ?? null)) {
            return null;
        }
        $details = $row['details'] ?? null;
        // The time of the link orders the administrators on the page of the connected accounts and
        // starts the period "not signed in for a long time" for an account that never signed in
        // (ANF-KERN-426 (d)).
        $created = $row['created_at'] ?? null;
        $created = is_numeric($created) ? (int) $created : 0;
        return new LinkRecord(new AccountRef($row['account_id'], $row['account_pool']), new TuurioAccountId(Issuer::fromString($row['issuer']), $row['subject']), is_string($details) ? $details : null, $created > 0 ? $created : null);
    }
}

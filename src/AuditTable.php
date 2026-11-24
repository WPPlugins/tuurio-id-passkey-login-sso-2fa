<?php

/**
 * The core's log in a table of its own, one column per field.
 *
 * Use cases UC-26, UC-33 and UC-34. Requirements ANF-WP-113 and ANF-WP-414 (the log in a table of
 * its own; times in UTC; deleted after the period), ANF-KERN-631 (fields kept apart, so that
 * injected characters create no false entries; no way to change an entry; entries deleted after the
 * period and e-mail addresses made unrecognisable earlier), ANF-KERN-625 (an extract by period),
 * ANF-KERN-629 (removing the plugin deletes the log), ANF-KERN-633 (all entries about a person can
 * be found) and ANF-KERN-708 (the core's contract test runs against this store).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Stores every field of an entry in a column of its own and the details as JSON.
 *
 * No value is ever joined with another into one text: the time, the operation, both accounts, the
 * Tuurio account, the e-mail address and the IP address are columns, and JSON writes line breaks and
 * other control characters of a detail as escapes. So no value can make one entry look like two or
 * pass for another field (ANF-KERN-631). The time is the core's, in seconds since 1970, which is
 * UTC by definition (ANF-WP-414 (4)). The identifier is the row's ascending number, so later entries
 * order after earlier ones; a query for the newest first reads the rows in descending order and
 * continues below the identifier it names. Who may read the log is checked by the core before it calls
 * {@see self::find()}; this class offers no way to change an entry, only the deletions of the
 * interface.
 */
final class AuditTable implements AuditLog
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's AuditEntry and AuditQuery keep the core's names.
    /**
     * Options of the JSON of the details: readable text, and an invalid byte sequence written as a
     * replacement character instead of losing the whole entry.
     */
    private const JSON_FLAGS = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE;
    /**
     * {@inheritDoc}
     *
     * @param AuditEntry $entry The entry; its identifier is ignored.
     *
     * @throws \RuntimeException If the database reports an error; then nothing was stored.
     */
    public function append(AuditEntry $entry): string
    {
        global $wpdb;
        $details = wp_json_encode((object) $entry->details, self::JSON_FLAGS);
        if (!is_string($details)) {
            throw new \RuntimeException('The details of the log entry could not be encoded');
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table (ANF-WP-113, ANF-WP-414).
        $stored = $wpdb->insert(\TuurioId\WordPress\Schema::table('audit_log'), array('logged_at' => $entry->at, 'action' => $entry->action, 'actor_pool' => $entry->actor?->pool, 'actor_id' => $entry->actor?->id, 'account_pool' => $entry->account?->pool, 'account_id' => $entry->account?->id, 'tuurio_issuer' => $entry->tuurioAccount?->issuer->value, 'tuurio_subject' => $entry->tuurioAccount?->subject, 'email' => $entry->email, 'email_key' => null === $entry->email ? null : strtolower($entry->email), 'ip' => $entry->ip, 'details' => $details), array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'));
        if (1 !== $stored) {
            throw new \RuntimeException('The log entry could not be stored');
        }
        return (string) $wpdb->insert_id;
    }
    /**
     * {@inheritDoc}
     *
     * One statement with every filter; a filter left out is switched off by its flag, so the
     * statement is the same for every query. E-mail addresses are compared in lower case, as the
     * column `email_key` holds them.
     *
     * @param AuditQuery $query The filters.
     *
     * @return list<AuditEntry> The matching entries in the order they were appended, or newest first
     *                          for a query that asks for it.
     *
     * @throws \RuntimeException If the identifier to continue after is not one of this log, a row
     *                           cannot be read or the database reports an error.
     */
    public function find(AuditQuery $query): array
    {
        global $wpdb;
        if (null !== $query->afterId && 1 !== preg_match('/^[0-9]{1,20}$/D', $query->afterId)) {
            throw new \RuntimeException('Not an identifier of an entry of this log');
        }
        $account = $query->account;
        $tuurio = $query->tuurioAccount;
        // The direction cannot be a placeholder, so each order has its own statement.
        if ($query->newestFirst) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT * FROM %i WHERE ( %d = 0 OR logged_at >= %d ) AND ( %d = 0 OR logged_at < %d ) AND ( %d = 0 OR ( actor_pool = %s AND actor_id = %s ) OR ( account_pool = %s AND account_id = %s ) ) AND ( %d = 0 OR email_key = %s ) AND ( %d = 0 OR ( tuurio_issuer = %s AND tuurio_subject = %s ) ) AND ( %d = 0 OR id < %d ) ORDER BY id DESC LIMIT %d', \TuurioId\WordPress\Schema::table('audit_log'), null === $query->since ? 0 : 1, $query->since ?? 0, null === $query->until ? 0 : 1, $query->until ?? 0, null === $account ? 0 : 1, $account->pool ?? '', $account->id ?? '', $account->pool ?? '', $account->id ?? '', null === $query->email ? 0 : 1, strtolower($query->email ?? ''), null === $tuurio ? 0 : 1, $tuurio->issuer->value ?? '', $tuurio->subject ?? '', null === $query->afterId ? 0 : 1, $query->afterId ?? '0', $query->limit));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT * FROM %i WHERE ( %d = 0 OR logged_at >= %d ) AND ( %d = 0 OR logged_at < %d ) AND ( %d = 0 OR ( actor_pool = %s AND actor_id = %s ) OR ( account_pool = %s AND account_id = %s ) ) AND ( %d = 0 OR email_key = %s ) AND ( %d = 0 OR ( tuurio_issuer = %s AND tuurio_subject = %s ) ) AND ( %d = 0 OR id > %d ) ORDER BY id LIMIT %d', \TuurioId\WordPress\Schema::table('audit_log'), null === $query->since ? 0 : 1, $query->since ?? 0, null === $query->until ? 0 : 1, $query->until ?? 0, null === $account ? 0 : 1, $account->pool ?? '', $account->id ?? '', $account->pool ?? '', $account->id ?? '', null === $query->email ? 0 : 1, strtolower($query->email ?? ''), null === $tuurio ? 0 : 1, $tuurio->issuer->value ?? '', $tuurio->subject ?? '', null === $query->afterId ? 0 : 1, $query->afterId ?? '0', $query->limit));
        }
        $entries = array();
        foreach ($rows as $row) {
            $entries[] = self::entry($row);
        }
        return $entries;
    }
    // phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
    /**
     * {@inheritDoc}
     *
     * @param int $before The time in seconds since 1970 (UTC); entries at this time stay.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function deleteBefore(int $before): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-414, ANF-KERN-631).
        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE logged_at < %d', \TuurioId\WordPress\Schema::table('audit_log'), $before));
        if (\false === $deleted) {
            throw new \RuntimeException('Old log entries could not be deleted');
        }
        return (int) $deleted;
    }
    /**
     * {@inheritDoc}
     *
     * Both the address as written and its lower-case search form are removed.
     *
     * @param int $before The time in seconds since 1970 (UTC); entries at this time keep theirs.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function forgetEmailsBefore(int $before): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-KERN-631).
        $changed = $wpdb->query($wpdb->prepare('UPDATE %i SET email = NULL, email_key = NULL WHERE logged_at < %d AND email IS NOT NULL', \TuurioId\WordPress\Schema::table('audit_log'), $before));
        if (\false === $changed) {
            throw new \RuntimeException('E-mail addresses in old log entries could not be removed');
        }
        return (int) $changed;
    }
    /**
     * Builds an entry from a row of the table.
     *
     * A row that does not make a valid entry is an error, not a silent gap: the log is never shown
     * incomplete without notice (ANF-KERN-633).
     *
     * @param array<mixed> $row The row.
     *
     * @return AuditEntry The entry with its identifier.
     *
     * @throws \RuntimeException If the row does not make a valid entry.
     */
    private static function entry(array $row): AuditEntry
    {
        $details = is_string($row['details'] ?? null) ? json_decode($row['details'], \true) : null;
        if (!is_numeric($row['id'] ?? null) || !is_numeric($row['logged_at'] ?? null) || !is_string($row['action'] ?? null) || !is_array($details)) {
            throw new \RuntimeException('A log entry could not be read');
        }
        $values = array();
        foreach ($details as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw new \RuntimeException('A log entry could not be read');
            }
            $values[$name] = $value;
        }
        try {
            return new AuditEntry((int) $row['logged_at'], $row['action'], self::account($row['actor_pool'] ?? null, $row['actor_id'] ?? null), self::account($row['account_pool'] ?? null, $row['account_id'] ?? null), is_string($row['tuurio_issuer'] ?? null) && is_string($row['tuurio_subject'] ?? null) ? new TuurioAccountId(Issuer::fromString($row['tuurio_issuer']), $row['tuurio_subject']) : null, is_string($row['email'] ?? null) ? $row['email'] : null, is_string($row['ip'] ?? null) ? $row['ip'] : null, $values, (string) $row['id']);
        } catch (InvalidInput|\InvalidArgumentException $invalid) {
            // A fixed message; the previous exception is an object kept for the trace, not text that is shown.
            $failure = new \RuntimeException('A log entry could not be read', 0, $invalid);
            throw $failure;
        }
    }
    /**
     * Builds an account reference from its two columns.
     *
     * @param mixed $pool The pool column.
     * @param mixed $id   The identifier column.
     *
     * @return AccountRef|null The account, or null if the entry names none.
     */
    private static function account(mixed $pool, mixed $id): ?AccountRef
    {
        return is_string($pool) && is_string($id) ? new AccountRef($id, $pool) : null;
    }
}

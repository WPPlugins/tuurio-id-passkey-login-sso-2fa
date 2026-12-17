<?php

/**
 * Durable entries in a table of their own: waiting room, refusals, states of accounts, open requests.
 *
 * Use cases UC-10, UC-11, UC-15, UC-21, UC-22, UC-24, UC-25, UC-26, UC-30 and UC-05. Requirements
 * ANF-WP-113 (own table, never options or user meta; one indivisible step decides), ANF-KERN-112
 * (one entry per key, listed), ANF-KERN-115 (a refusal lasts for its period), ANF-KERN-136 (one
 * indivisible step decides), ANF-KERN-137 (expired entries are gone and removed), ANF-KERN-629 and
 * ANF-KERN-633 (everything can be listed and deleted) and ANF-KERN-708 (the core's contract test
 * runs against this store).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\DurableEntry;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Keeps each entry as one row under collection and key, with an optional deadline; every operation
 * is one statement.
 *
 * The deadline is compared with the core's clock in every statement, so an expired row exists for
 * no operation even before {@see self::removeExpired()} removes it; a row without a deadline lives
 * until it is deleted. A revision counter changes with every write, so a replacement that keeps
 * value and deadline still counts as one changed row and is reported as done. Collections, keys and
 * values are binary columns and compared byte for byte, which also gives the listing the byte order
 * of the keys.
 */
final class DurableTable implements DurableStore
{
    /**
     * Pattern of a key: 1 to 128 printable ASCII characters.
     */
    private const KEY_PATTERN = '/^[\x21-\x7E]{1,128}$/D';
    /**
     * Largest length of a value in bytes (64 KiB).
     */
    private const MAX_VALUE = 65536;
    /**
     * Preparation before an attempt to claim a due task, only during the scheduler's call.
     *
     * @var (\Closure(): void)|null
     */
    private ?\Closure $before_task = null;
    /**
     * Creates the store.
     *
     * @param Clock $clock The core's clock; deadlines are compared with it.
     */
    public function __construct(private readonly Clock $clock)
    {
    }
    /**
     * Lets the binding enter the main site before recording the first due task (ANF-KERN-737).
     *
     * The core claims a start by adding or replacing it in its public task collection. Preparing
     * before that statement leaves the task due if a switch fails. Reads and the minute marker
     * need no change of site. A nested call restores the outer preparation on return.
     *
     * @param \Closure $prepare Prepares the site for an attempt to claim a task.
     * @param \Closure $run     Calls the scheduler or its request hook.
     * @phpstan-param \Closure(): void $prepare
     * @phpstan-param \Closure(): void $run
     */
    public function during_tasks(\Closure $prepare, \Closure $run): void
    {
        $previous = $this->before_task;
        $this->before_task = $prepare;
        try {
            $run();
        } finally {
            $this->before_task = $previous;
        }
    }
    /**
     * Prepares the site only when the core has acquired the marker of a due task.
     *
     * @param string $collection The collection about to be written.
     */
    private function prepare_task(string $collection): void
    {
        if (null !== $this->before_task && \TuurioId\Core\Binding\Api\PeriodicTasks::COLLECTION === $collection) {
            ($this->before_task)();
        }
    }
    /**
     * {@inheritDoc}
     *
     * One statement: a live row stays as it is and counts as no change; an expired row is overwritten
     * and counts as changed. The deadline is assigned last, because MySQL evaluates the assignments
     * of `ON DUPLICATE KEY UPDATE` from left to right and the conditions read the old deadline.
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $value      The value.
     * @param int|null $expires_at The deadline, or null for none.
     *
     * @throws \InvalidArgumentException If collection, key or value have another form.
     * @throws \RuntimeException         If the database reports an error.
     */
    public function add(string $collection, string $key, string $value, ?int $expires_at): bool
    {
        global $wpdb;
        if (!self::is_valid($collection, $key, $value)) {
            throw new \InvalidArgumentException('Collection, key or value of a durable entry of another form');
        }
        $this->prepare_task($collection);
        $now = $this->clock->now();
        $none = null === $expires_at ? 1 : 0;
        $expires = $expires_at ?? 0;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; one statement decides (ANF-WP-113, ANF-KERN-136).
        $changed = $wpdb->query($wpdb->prepare('INSERT INTO %i (collection, entry_key, entry_value, expires_at, revision) VALUES (%s, %s, %s, IF(%d, NULL, %d), 0) ON DUPLICATE KEY UPDATE entry_value = IF(expires_at <= %d, %s, entry_value), revision = IF(expires_at <= %d, revision + 1, revision), expires_at = IF(expires_at <= %d, IF(%d, NULL, %d), expires_at)', \TuurioId\WordPress\Schema::table('durable'), $collection, $key, $value, $none, $expires, $now, $value, $now, $now, $none, $expires));
        if (\false === $changed) {
            throw new \RuntimeException('The durable entry could not be stored');
        }
        return is_int($changed) && $changed > 0;
    }
    /**
     * {@inheritDoc}
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $value      The value.
     * @param int|null $expires_at The deadline, or null for none.
     *
     * @throws \InvalidArgumentException If collection, key or value have another form.
     * @throws \RuntimeException         If the database reports an error.
     */
    public function put(string $collection, string $key, string $value, ?int $expires_at): void
    {
        global $wpdb;
        if (!self::is_valid($collection, $key, $value)) {
            throw new \InvalidArgumentException('Collection, key or value of a durable entry of another form');
        }
        $none = null === $expires_at ? 1 : 0;
        $expires = $expires_at ?? 0;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        $changed = $wpdb->query($wpdb->prepare('INSERT INTO %i (collection, entry_key, entry_value, expires_at, revision) VALUES (%s, %s, %s, IF(%d, NULL, %d), 0) ON DUPLICATE KEY UPDATE entry_value = %s, expires_at = IF(%d, NULL, %d), revision = revision + 1', \TuurioId\WordPress\Schema::table('durable'), $collection, $key, $value, $none, $expires, $value, $none, $expires));
        if (\false === $changed) {
            throw new \RuntimeException('The durable entry could not be stored');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function get(string $collection, string $key): ?DurableEntry
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $row = \TuurioId\WordPress\Database::row($wpdb->prepare('SELECT entry_key, entry_value, expires_at FROM %i WHERE collection = %s AND entry_key = %s AND ( expires_at IS NULL OR expires_at > %d )', \TuurioId\WordPress\Schema::table('durable'), $collection, $key, $this->clock->now()));
        return is_array($row) ? self::entry($row) : null;
    }
    /**
     * {@inheritDoc}
     *
     * One statement names collection, key, the expected value and a live deadline.
     *
     * @param string   $collection The collection.
     * @param string   $key        The key.
     * @param string   $expected   The value the key must still hold, compared byte for byte.
     * @param string   $value      The new value.
     * @param int|null $expires_at The new deadline, or null for none.
     *
     * @throws \InvalidArgumentException If collection, key or value have another form.
     * @throws \RuntimeException         If the database reports an error.
     */
    public function replace(string $collection, string $key, string $expected, string $value, ?int $expires_at): bool
    {
        global $wpdb;
        if (!self::is_valid($collection, $key, $value)) {
            throw new \InvalidArgumentException('Collection, key or value of a durable entry of another form');
        }
        $this->prepare_task($collection);
        $none = null === $expires_at ? 1 : 0;
        $expires = $expires_at ?? 0;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; one statement decides (ANF-WP-113, ANF-KERN-136).
        $changed = $wpdb->query($wpdb->prepare('UPDATE %i SET entry_value = %s, expires_at = IF(%d, NULL, %d), revision = revision + 1 WHERE collection = %s AND entry_key = %s AND entry_value = %s AND ( expires_at IS NULL OR expires_at > %d )', \TuurioId\WordPress\Schema::table('durable'), $value, $none, $expires, $collection, $key, $expected, $this->clock->now()));
        if (\false === $changed) {
            throw new \RuntimeException('The durable entry could not be replaced');
        }
        return 1 === $changed;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function delete(string $collection, string $key): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE collection = %s AND entry_key = %s', \TuurioId\WordPress\Schema::table('durable'), $collection, $key))) {
            throw new \RuntimeException('The durable entry could not be removed');
        }
    }
    /**
     * {@inheritDoc}
     *
     * Reads one page with a key-set condition, so pages stay stable while entries are added or
     * removed between them.
     *
     * @param string       $collection The collection.
     * @param string|null  $after_key  The key of the last entry of the previous page, or null.
     * @param positive-int $limit      The largest number of entries to return.
     *
     * @return list<DurableEntry> The next live entries.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function entries(string $collection, ?string $after_key, int $limit): array
    {
        global $wpdb;
        $now = $this->clock->now();
        if (null === $after_key) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT entry_key, entry_value, expires_at FROM %i WHERE collection = %s AND ( expires_at IS NULL OR expires_at > %d ) ORDER BY entry_key LIMIT %d', \TuurioId\WordPress\Schema::table('durable'), $collection, $now, $limit));
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT entry_key, entry_value, expires_at FROM %i WHERE collection = %s AND entry_key > %s AND ( expires_at IS NULL OR expires_at > %d ) ORDER BY entry_key LIMIT %d', \TuurioId\WordPress\Schema::table('durable'), $collection, $after_key, $now, $limit));
        }
        $entries = array();
        foreach ($rows as $row) {
            $entry = self::entry($row);
            if (null !== $entry) {
                $entries[] = $entry;
            }
        }
        return $entries;
    }
    /**
     * {@inheritDoc}
     *
     * @param positive-int $limit The largest number of entries to remove in this call.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function removeExpired(int $limit): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113, ANF-KERN-137).
        $removed = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE expires_at IS NOT NULL AND expires_at <= %d ORDER BY expires_at LIMIT %d', \TuurioId\WordPress\Schema::table('durable'), $this->clock->now(), $limit));
        if (\false === $removed) {
            throw new \RuntimeException('Expired durable entries could not be removed');
        }
        return (int) $removed;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $collection The collection.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function clear(string $collection): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113, ANF-KERN-629).
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE collection = %s', \TuurioId\WordPress\Schema::table('durable'), $collection))) {
            throw new \RuntimeException('The durable entries could not be removed');
        }
    }
    /**
     * Tells whether collection, key and value have the form the interface allows.
     *
     * The columns would take longer values silently cut or refused by the database depending on its
     * mode; checking here makes the outcome the same on every server.
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     * @param string $value      The value.
     *
     * @return bool True if all three have the allowed form.
     */
    private static function is_valid(string $collection, string $key, string $value): bool
    {
        return 1 === preg_match(self::COLLECTION_PATTERN, $collection) && 1 === preg_match(self::KEY_PATTERN, $key) && strlen($value) <= self::MAX_VALUE;
    }
    /**
     * Builds an entry from a row of the table.
     *
     * @param array<mixed> $row The row, with key, value and deadline.
     *
     * @return DurableEntry|null The entry, or null for a row that cannot be read.
     */
    private static function entry(array $row): ?DurableEntry
    {
        if (!is_string($row['entry_key'] ?? null) || !is_string($row['entry_value'] ?? null)) {
            return null;
        }
        $expires = $row['expires_at'] ?? null;
        return new DurableEntry($row['entry_key'], $row['entry_value'], is_numeric($expires) ? (int) $expires : null);
    }
}

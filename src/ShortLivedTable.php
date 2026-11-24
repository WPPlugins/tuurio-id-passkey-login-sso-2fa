<?php

/**
 * Short-lived entries in a table of their own.
 *
 * Use cases UC-08, UC-12, UC-13 and UC-14. Requirements ANF-WP-113 (own table, never transients or
 * the object cache), ANF-KERN-302 (values valid once and until a deadline), ANF-KERN-136 (one
 * indivisible step decides), ANF-KERN-403 (counters) and ANF-KERN-708 (the core's contract test runs
 * against this store).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Keeps each entry as one row with its deadline; every operation is one statement or one
 * transaction with a row lock.
 *
 * The deadline is compared with the core's clock in every statement, so an expired row exists for
 * no operation even before {@see self::purge_expired()} removes it. A revision counter changes with
 * every write, so a replacement that keeps value and deadline still counts as one changed row and
 * is reported as done. Keys and values are binary columns and compared byte for byte.
 */
final class ShortLivedTable implements ShortLivedStore
{
    /**
     * Creates the store.
     *
     * @param Clock $clock The core's clock; deadlines are measured with it.
     */
    public function __construct(private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     *
     * One statement: a live row stays as it is and counts as no change; an expired row is overwritten
     * and counts as changed.
     *
     * @param string       $key         The key.
     * @param string       $value       The value.
     * @param positive-int $ttl_seconds Seconds until the entry expires.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function add(string $key, string $value, int $ttl_seconds): bool
    {
        global $wpdb;
        $now = $this->clock->now();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; one statement decides (ANF-WP-113, ANF-KERN-136).
        $changed = $wpdb->query($wpdb->prepare('INSERT INTO %i (entry_key, entry_value, expires_at, revision) VALUES (%s, %s, %d, 0) ON DUPLICATE KEY UPDATE entry_value = IF(expires_at <= %d, %s, entry_value), revision = IF(expires_at <= %d, revision + 1, revision), expires_at = IF(expires_at <= %d, %d, expires_at)', \TuurioId\WordPress\Schema::table('short_lived'), $key, $value, $now + $ttl_seconds, $now, $value, $now, $now, $now + $ttl_seconds));
        if (\false === $changed) {
            throw new \RuntimeException('The short-lived entry could not be stored');
        }
        return is_int($changed) && $changed > 0;
    }
    /**
     * {@inheritDoc}
     *
     * @param string       $key         The key.
     * @param string       $value       The value.
     * @param positive-int $ttl_seconds Seconds until the entry expires.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function put(string $key, string $value, int $ttl_seconds): void
    {
        global $wpdb;
        $expires = $this->clock->now() + $ttl_seconds;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        $changed = $wpdb->query($wpdb->prepare('INSERT INTO %i (entry_key, entry_value, expires_at, revision) VALUES (%s, %s, %d, 0) ON DUPLICATE KEY UPDATE entry_value = %s, expires_at = %d, revision = revision + 1', \TuurioId\WordPress\Schema::table('short_lived'), $key, $value, $expires, $value, $expires));
        if (\false === $changed) {
            throw new \RuntimeException('The short-lived entry could not be stored');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key The key.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function get(string $key): ?string
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, read without a cache (ANF-WP-113).
        $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT entry_value FROM %i WHERE entry_key = %s AND expires_at > %d', \TuurioId\WordPress\Schema::table('short_lived'), $key, $this->clock->now()));
        return is_string($value) ? $value : null;
    }
    /**
     * {@inheritDoc}
     *
     * The row is read with a lock and deleted in the same transaction; a second call waits for the
     * first and then finds no row.
     *
     * @param string $key The key.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function take(string $key): ?string
    {
        return \TuurioId\WordPress\Database::transaction(function () use ($key): ?string {
            global $wpdb;
            $table = \TuurioId\WordPress\Schema::table('short_lived');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the row lock decides (ANF-WP-113, ANF-KERN-136).
            $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT entry_value FROM %i WHERE entry_key = %s AND expires_at > %d FOR UPDATE', $table, $key, $this->clock->now()));
            if (!is_string($value)) {
                return null;
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            if (1 !== $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE entry_key = %s', $table, $key))) {
                throw new \RuntimeException('The short-lived entry could not be removed');
            }
            return $value;
        });
    }
    /**
     * {@inheritDoc}
     *
     * One statement names the key, the expected value and an unexpired deadline.
     *
     * @param string       $key         The key.
     * @param string       $expected    The value the key must still hold, compared byte for byte.
     * @param string       $value       The new value.
     * @param positive-int $ttl_seconds Seconds until the new entry expires.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function replace(string $key, string $expected, string $value, int $ttl_seconds): bool
    {
        global $wpdb;
        $now = $this->clock->now();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; one statement decides (ANF-WP-113, ANF-KERN-136).
        $changed = $wpdb->query($wpdb->prepare('UPDATE %i SET entry_value = %s, expires_at = %d, revision = revision + 1 WHERE entry_key = %s AND entry_value = %s AND expires_at > %d', \TuurioId\WordPress\Schema::table('short_lived'), $value, $now + $ttl_seconds, $key, $expected, $now));
        if (\false === $changed) {
            throw new \RuntimeException('The short-lived entry could not be replaced');
        }
        return 1 === $changed;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $key The key.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function delete(string $key): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE entry_key = %s', \TuurioId\WordPress\Schema::table('short_lived'), $key))) {
            throw new \RuntimeException('The short-lived entry could not be removed');
        }
    }
    /**
     * {@inheritDoc}
     *
     * The raise and the read run in one transaction: the raise locks the row, so the value read is
     * the one this call produced.
     *
     * @param string       $key         The key.
     * @param positive-int $ttl_seconds Lifetime of a new counter in seconds.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function increment(string $key, int $ttl_seconds): int
    {
        return \TuurioId\WordPress\Database::transaction(function () use ($key, $ttl_seconds): int {
            global $wpdb;
            $table = \TuurioId\WordPress\Schema::table('short_lived');
            $now = $this->clock->now();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; the raise locks the row (ANF-WP-113, ANF-KERN-403).
            $changed = $wpdb->query($wpdb->prepare("INSERT INTO %i (entry_key, entry_value, expires_at, revision) VALUES (%s, '1', %d, 0) ON DUPLICATE KEY UPDATE entry_value = IF(expires_at <= %d, '1', CAST(CAST(entry_value AS UNSIGNED) + 1 AS CHAR)), revision = revision + 1, expires_at = IF(expires_at <= %d, %d, expires_at)", $table, $key, $now + $ttl_seconds, $now, $now, $now + $ttl_seconds));
            if (\false === $changed) {
                throw new \RuntimeException('The counter could not be raised');
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $value = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT entry_value FROM %i WHERE entry_key = %s', $table, $key));
            if (!is_string($value) || !ctype_digit($value)) {
                throw new \RuntimeException('The counter could not be read');
            }
            return (int) $value;
        });
    }
    /**
     * Removes every expired entry; run by the regular clean-up.
     *
     * @return int The number of removed entries.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function purge_expired(): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table (ANF-WP-113).
        $removed = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE expires_at <= %d', \TuurioId\WordPress\Schema::table('short_lived'), $this->clock->now()));
        if (\false === $removed) {
            throw new \RuntimeException('Expired short-lived entries could not be removed');
        }
        return (int) $removed;
    }
}

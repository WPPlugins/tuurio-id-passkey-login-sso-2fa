<?php

/**
 * Transactions and checked reads on the WordPress database connection.
 *
 * Use cases UC-08, UC-12, UC-13 and UC-14. Requirements ANF-WP-113 (the core's indivisible checks
 * run in a transaction or with a lock on the rows concerned) and ANF-KERN-136.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Runs a piece of work in one transaction of the connection WordPress uses, and is the one way the
 * plugin reads the database.
 *
 * The stores read and write through `$wpdb`, so everything they do between the start and the commit
 * belongs to the same transaction, including writes of WordPress functions they call in between.
 * MySQL commits an open transaction when a new one starts; the stores therefore never nest a
 * transaction in another one.
 *
 * Every direct read of the plugin goes through {@see self::value()}, {@see self::row()},
 * {@see self::column()} or {@see self::rows()}, which count a read only if it ran. Each call passes
 * the query as `$wpdb->prepare( ... )` directly, so that every value in it is escaped where the
 * query is written. A test of the plugin's sources keeps both so.
 *
 * Example: `$id = Database::value( $wpdb->prepare( 'SELECT ID FROM %i WHERE ID = %d', $wpdb->users, 1 ) );`
 */
final class Database
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Runs the work in a transaction: commits when it returns, rolls back when it throws.
     *
     * @template T
     *
     * @param callable(): T $work The work; it reads and writes through `$wpdb`.
     *
     * @return T What the work returned.
     *
     * @throws \RuntimeException If the database cannot start or commit the transaction; then nothing
     *                           of the work is stored.
     * @throws \Throwable        What the work threw, after the rollback.
     */
    public static function transaction(callable $work): mixed
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A transaction exists only on the connection itself (ANF-WP-113).
        if (\false === $wpdb->query('START TRANSACTION')) {
            throw new \RuntimeException('The database could not start a transaction');
        }
        try {
            $result = $work();
        } catch (\Throwable $failure) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $wpdb->query('ROLLBACK');
            throw $failure;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
        if (\false === $wpdb->query('COMMIT')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- See above.
            $wpdb->query('ROLLBACK');
            throw new \RuntimeException('The database could not commit a transaction');
        }
        return $result;
    }
    /**
     * Reads the first column of the first row of a query.
     *
     * The value is read as `$wpdb->get_var()` reads it, from the result of this query only
     * ({@see self::row()}).
     *
     * @param string $sql The prepared query.
     *
     * @return string|null The value; null if there is no row, or the value is SQL NULL or empty.
     *
     * @throws \RuntimeException If the query did not run or reported an error.
     */
    public static function value(string $sql): ?string
    {
        $row = self::row($sql);
        $value = null === $row ? null : array_values($row)[0] ?? null;
        return is_scalar($value) && '' !== $value ? (string) $value : null;
    }
    /**
     * Reads the first row of a query, its columns by name.
     *
     * @param string $sql The prepared query.
     *
     * @return array<string, mixed>|null The row; null if there is none.
     *
     * @throws \RuntimeException If the query did not run or reported an error.
     */
    public static function row(string $sql): ?array
    {
        global $wpdb;
        self::run_read($sql);
        $row = is_array($wpdb->last_result) ? $wpdb->last_result[0] ?? null : null;
        return is_object($row) ? get_object_vars($row) : null;
    }
    /**
     * Reads the first column of every row of a query.
     *
     * @param string $sql The prepared query.
     *
     * @return list<mixed> The values in the order of the rows; empty if there is no row.
     *
     * @throws \RuntimeException If the query did not run or reported an error.
     */
    public static function column(string $sql): array
    {
        $values = array();
        foreach (self::rows($sql) as $row) {
            $values[] = reset($row);
        }
        return $values;
    }
    /**
     * Reads every row of a query, the columns of each by name.
     *
     * @param string $sql The prepared query.
     *
     * @return list<array<string, mixed>> The rows; empty if there is none.
     *
     * @throws \RuntimeException If the query did not run or reported an error.
     */
    public static function rows(string $sql): array
    {
        global $wpdb;
        self::run_read($sql);
        $rows = array();
        foreach (is_array($wpdb->last_result) ? $wpdb->last_result : array() as $row) {
            if (is_object($row)) {
                $rows[] = get_object_vars($row);
            }
        }
        return $rows;
    }
    /**
     * Runs a read and throws unless it ran and the database answered it.
     *
     * `$wpdb` answers a read that did not run like an empty one and keeps the result of the query
     * before: a hook on `query` may turn the query into an empty string, and a connection that is not
     * ready runs nothing, and neither reports an error. `$wpdb->get_var()` and its siblings then return
     * the old result or nothing. A read counts here only if `$wpdb->query()` ran it, which empties the
     * result of the query before, and the database reported no error; then the result `$wpdb` holds is
     * the result of this query. So a store that cannot be read is never taken for "not found", "not
     * locked" or for another query's answer. A hook that replaces the query
     * with a different one that runs is not detected: such code can change the data directly as well.
     *
     * @param string $sql The prepared query.
     *
     * @throws \RuntimeException If the query did not run or reported an error.
     */
    private static function run_read(string $sql): void
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Every caller passes $wpdb->prepare( ... ) directly, which a test of the plugin's sources enforces; a read of the database itself, past every cache.
        $ran = $wpdb->query($sql);
        if (\false === $ran || '' !== $wpdb->last_error) {
            throw new \RuntimeException('The database did not answer the read');
        }
    }
    /**
     * Throws if a write through a WordPress function reported a database error.
     *
     * For a write whose WordPress function returns nothing to check; the effect of such a write is
     * checked by reading it back where it matters ({@see self::value()}).
     *
     * @throws \RuntimeException If the last query reported an error.
     */
    public static function fail_on_error(): void
    {
        global $wpdb;
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('The database reported an error');
        }
    }
}

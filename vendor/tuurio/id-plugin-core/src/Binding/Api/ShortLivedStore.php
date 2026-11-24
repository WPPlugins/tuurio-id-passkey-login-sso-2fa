<?php

/**
 * Short-lived entries on the server: flows in progress, markers, counters and cached Tuurio data.
 *
 * Use cases UC-12, UC-13, UC-14 and UC-08. Requirements ANF-KERN-302 (values valid once and until a
 * deadline, bound to the browser), ANF-KERN-136 (one indivisible step decides), ANF-KERN-309 and
 * ANF-KERN-504 (cached discovery and key set), ANF-KERN-403 (counters) and ANF-KERN-708 (a contract
 * test every system binding runs).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, for example as a database table with an expiry column.
 *
 * Keys are at most 128 printable ASCII characters, values at most 64 KiB of text. Every operation is
 * indivisible: of two concurrent {@see self::take()} calls for the same key, exactly one receives the
 * value; of two concurrent {@see self::add()} calls, exactly one succeeds; of two concurrent
 * {@see self::replace()} calls that expect the same value and write another one, at most one
 * succeeds. Values are compared byte for byte. An entry past its deadline no longer exists for any
 * operation, even before the binding removes it. The core's tests hold these guarantees as a
 * contract (`ShortLivedStoreContract`); every system binding runs it against its own store.
 */
interface ShortLivedStore
{
    /**
     * Stores a value only if the key holds none.
     *
     * @param string       $key        The key.
     * @param string       $value      The value.
     * @param positive-int $ttlSeconds Seconds until the entry expires.
     *
     * @return bool True if stored, false if the key already holds a value.
     */
    public function add(string $key, string $value, int $ttlSeconds): bool;
    /**
     * Stores a value, replacing any value under the key.
     *
     * @param string       $key        The key.
     * @param string       $value      The value.
     * @param positive-int $ttlSeconds Seconds until the entry expires.
     */
    public function put(string $key, string $value, int $ttlSeconds): void;
    /**
     * Reads a value without removing it.
     *
     * @param string $key The key.
     *
     * @return string|null The value, or null if there is none.
     *
     * @phpstan-impure
     */
    public function get(string $key): ?string;
    /**
     * Reads and removes a value in one indivisible step.
     *
     * @param string $key The key.
     *
     * @return string|null The value, or null if there is none or a concurrent call took it.
     */
    public function take(string $key): ?string;
    /**
     * Replaces a value only if the key still holds exactly the expected value, in one indivisible step.
     *
     * Lets a value change only from a state the caller has read, without a lock: a caller that read
     * a value and writes after another caller changed it fails instead of overwriting the newer value
     * (ANF-KERN-136). A store in a database can do this with one update statement
     * that names the key, the expected value and an unexpired deadline, and the number of rows it
     * changed. The new entry lives `$ttlSeconds` from now.
     *
     * @param string       $key        The key.
     * @param string       $expected   The value the key must still hold, compared byte for byte.
     * @param string       $value      The new value.
     * @param positive-int $ttlSeconds Seconds until the new entry expires.
     *
     * @return bool True if replaced; false if the key holds another value or none, an expired entry
     *              included.
     */
    public function replace(string $key, string $expected, string $value, int $ttlSeconds): bool;
    /**
     * Removes a value; removing a missing value is not an error.
     *
     * @param string $key The key.
     */
    public function delete(string $key): void;
    /**
     * Raises a counter by one in one indivisible step.
     *
     * A missing counter starts at 0 with the given lifetime; raising it does not extend the lifetime.
     *
     * @param string       $key        The key.
     * @param positive-int $ttlSeconds Lifetime of a new counter in seconds.
     *
     * @return int The counter after raising it.
     */
    public function increment(string $key, int $ttlSeconds): int;
}

<?php

/**
 * One entry of the durable store, as a listing returns it.
 *
 * Use cases UC-10, UC-11, UC-15, UC-24 and UC-26. Requirements ANF-KERN-112 (the waiting room lists its
 * entries), ANF-KERN-137 (completed operations are deleted, open ones after their deadline) and
 * ANF-KERN-633 (everything the core keeps about a person can be listed).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names key, value and deadline of an entry.
 */
final class DurableEntry
{
    /**
     * Creates the entry.
     *
     * @param string   $key       The key within its collection.
     * @param string   $value     The stored value.
     * @param int|null $expiresAt The deadline in seconds since 1970 (UTC), or null for none.
     */
    public function __construct(public readonly string $key, public readonly string $value, public readonly ?int $expiresAt)
    {
    }
}

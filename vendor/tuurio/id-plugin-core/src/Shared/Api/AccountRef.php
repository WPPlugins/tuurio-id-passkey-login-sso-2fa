<?php

/**
 * A website account as the core knows it: an opaque identifier and the account pool it belongs to.
 *
 * Use cases UC-12, UC-14 and UC-08. Requirements ANF-KERN-101, ANF-KERN-141 (account pools) and
 * ANF-KERN-703 (no host terms); identifiers that are not numbers stay text.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Names one website account in one account pool.
 *
 * Both values come from the system binding and stay text: a number, a UUID or any other identifier is
 * used without conversion or shortening. A pool is the set of accounts within which the core knows a
 * person only once, for example the visitor accounts or the backend accounts of an installation.
 */
final class AccountRef
{
    /**
     * Creates the reference.
     *
     * @param string $id   The account's identifier in the website: 1 to 255 bytes of UTF-8 without
     *                     control characters.
     * @param string $pool The account pool: 1 to 255 bytes of UTF-8 without control characters.
     *
     * @throws InvalidInput If either value is empty, too long or contains control characters.
     */
    public function __construct(public readonly string $id, public readonly string $pool)
    {
        foreach ([$id, $pool] as $value) {
            if (strlen($value) > 255 || preg_match('/^[^\x00-\x1F\x7F]+$/Du', $value) !== 1) {
                throw new \TuurioId\Core\Shared\Api\InvalidInput('Account reference is empty, too long or contains control characters');
            }
        }
    }
    /**
     * Tells whether another reference names the same account.
     *
     * @param self $other The other reference.
     *
     * @return bool True if identifier and pool are identical.
     */
    public function equals(self $other): bool
    {
        return $other->id === $this->id && $other->pool === $this->pool;
    }
}

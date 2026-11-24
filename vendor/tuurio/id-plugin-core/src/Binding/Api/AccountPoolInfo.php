<?php

/**
 * One account pool of the installation, as the system binding reports it.
 *
 * Use cases UC-10, UC-12 and UC-20. Requirement ANF-KERN-141 (3): accounts of a kind that, as the binding
 * reports, always have backend access are treated as accounts with backend access everywhere: never
 * linked automatically, never created by the core.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names a pool and says whether its accounts always have backend access.
 */
final class AccountPoolInfo
{
    /**
     * Creates the pool description.
     *
     * @param string $pool                The pool's identifier, as in {@see \TuurioId\Core\Shared\Api\AccountRef::$pool}.
     * @param string $name                The name the host shows for this kind of account.
     * @param bool   $alwaysBackendAccess True if every account of the pool has backend access, for
     *                                    example a pool of backend users; the core then never creates
     *                                    an account in it and never links one automatically.
     */
    public function __construct(public readonly string $pool, public readonly string $name, public readonly bool $alwaysBackendAccess)
    {
    }
}

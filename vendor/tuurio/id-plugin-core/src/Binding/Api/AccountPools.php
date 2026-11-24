<?php

/**
 * The kinds of accounts of the installation and the roles in each.
 *
 * Use cases UC-02, UC-10, UC-12 and UC-20. Requirements ANF-KERN-105, ANF-KERN-116 and ANF-KERN-139 (3)
 * (whether the default role gives backend access), ANF-KERN-141 (3) (pools whose accounts always have
 * backend access) and ANF-KERN-607 (2) (the roles offered as default role), and the services "tell
 * whether a role has backend access" and "list the account pools of the installation" of the baseline's list
 * of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding.
 *
 * Every answer is read fresh from the host, because another plugin may give a role backend access at
 * any time. The contract test `AccountPoolsContract` holds the guarantees; every
 * binding runs it against its own host.
 */
interface AccountPools
{
    /**
     * Lists every account pool of the installation.
     *
     * A system with one kind of account reports exactly one pool.
     *
     * @return non-empty-list<AccountPoolInfo> The pools, each once.
     *
     * @phpstan-impure
     */
    public function pools(): array;
    /**
     * Lists the roles an account of a pool can have.
     *
     * @param string $pool The pool's identifier.
     *
     * @return list<RoleInfo> The roles, each once; empty for an unknown pool.
     *
     * @phpstan-impure
     */
    public function roles(string $pool): array;
}

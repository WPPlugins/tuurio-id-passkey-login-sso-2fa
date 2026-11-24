<?php

/**
 * One role of an account pool, as the system binding reports it.
 *
 * Use cases UC-02 (F1), UC-10 and UC-20. Requirements ANF-KERN-105 and ANF-KERN-116 (the default role
 * gives no backend access; if it does meanwhile, nothing is created), ANF-KERN-139 (3) (the default role
 * of an area) and ANF-KERN-607 (2) (only roles without backend access can be chosen as default role).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Names a role and says whether it gives backend access, at the moment the binding answered.
 */
final class RoleInfo
{
    /**
     * Creates the role description.
     *
     * @param string $role          The host's identifier of the role.
     * @param string $name          The name the host shows for the role.
     * @param bool   $backendAccess True if an account with this role may enter the website's backend
     *                              (term "backend access" of the baseline), in any area.
     */
    public function __construct(public readonly string $role, public readonly string $name, public readonly bool $backendAccess)
    {
    }
}

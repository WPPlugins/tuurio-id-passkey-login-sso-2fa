<?php

/**
 * The places at Tuurio a link of the plugin may lead to.
 *
 * Use cases UC-08 step 6, UC-16 step 2, UC-03 step 5 and UC-01 step 9, error F8. Requirement
 * ANF-KERN-748 (every link to the account at Tuurio and to the tenant's administration is formed at one
 * place, from the stored tenant domain and a fixed path; exactly these targets exist).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Names each target with its fixed path below the tenant domain.
 *
 * The value of a case is its path, so that a path Tuurio changes is corrected in one line and a further
 * target is one further case. A link to a setting at Tuurio names the target at which exactly this
 * setting can be changed; the start page of the administration is the target of every link to the
 * administration that has no target of its own. The addresses are built by {@see TuurioLinks} only.
 */
enum TuurioTarget : string
{
    /**
     * (a) The account page of every person (ANF-KERN-611).
     */
    case Account = '/';
    /**
     * (b) The security of the own account: passkeys, recovery code, second e-mail address.
     */
    case AccountSecurity = '/dashboard/security/mfa';
    /**
     * (c) The settings of the tenant: passkey requirement and "passkey only". `%s` is the tenant's
     * identifier (ANF-KERN-747); without it the target is the start page of the administration.
     */
    case TenantSettings = '/admin/tenants/%s/edit';
    /**
     * (d) The users of the tenant: where the tenant gets a second manager.
     */
    case Users = '/admin/users';
    /**
     * (e) The roles: two-factor authentication per role.
     */
    case Roles = '/admin/roles';
    /**
     * (f) The clients: the client secret, the website's entry after the removal, a former client.
     */
    case Clients = '/admin/clients';
    /**
     * (g) The audit log of the tenant: the way the report for the support names (UC-03 step 4).
     */
    case AuditLog = '/admin/audit';
    /**
     * The start page of the tenant's administration.
     */
    case Administration = '/admin';
    /**
     * Returns the path of the target below the tenant domain.
     *
     * @param string|null $tenantId The tenant's identifier at Tuurio, or null if none is kept.
     *
     * @return string The path with a leading slash; for {@see self::TenantSettings} without an
     *                identifier the path of {@see self::Administration} (ANF-KERN-748, criterion 2).
     */
    public function path(?string $tenantId = null): string
    {
        if ($this !== self::TenantSettings) {
            return $this->value;
        }
        return $tenantId === null || $tenantId === '' ? self::Administration->value : sprintf($this->value, rawurlencode($tenantId));
    }
}

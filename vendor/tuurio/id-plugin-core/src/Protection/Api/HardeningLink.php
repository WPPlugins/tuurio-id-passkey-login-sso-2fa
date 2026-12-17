<?php

/**
 * Where a point of the checklist to secure the access leads.
 *
 * Use case UC-08, step 6. Requirements ANF-KERN-426 (each point links to the matching place at Tuurio
 * or in the handbook) and ANF-KERN-748 (a link to a setting at Tuurio leads to the target at which
 * exactly this setting can be changed; the addresses at Tuurio are formed at one place).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Settings\Api\TuurioLinks;
use TuurioId\Core\Settings\Api\TuurioTarget;
use TuurioId\Core\Shared\Api\Issuer;
/**
 * Names the target of a link; {@see TuurioLinks} builds the addresses at Tuurio, the system binding
 * the addresses on the website.
 */
enum HardeningLink : string
{
    /**
     * The security of the own account at Tuurio: where the person adds a passkey and sets up the
     * recovery (points (a) and (b)).
     */
    case AccountSecurity = 'account_security';
    /**
     * The settings of the tenant at Tuurio: passkey requirement and "passkey only" (point (a)).
     */
    case TenantSettings = 'tenant_settings';
    /**
     * The roles at Tuurio: two-factor authentication for the own role (point (a)).
     */
    case Roles = 'roles';
    /**
     * The users of the tenant at Tuurio: where the tenant gets a second manager (ANF-KERN-426 (d)).
     */
    case Users = 'users';
    /**
     * The start page of the tenant's administration at Tuurio, for a link to the administration that
     * has no target of its own. No point of the checklist leads here.
     */
    case TuurioAdministration = 'tuurio_administration';
    /**
     * The handbook page about the emergency access through the server (UC-24); its address is the
     * system binding's.
     */
    case Handbook = 'handbook';
    /**
     * The plugin's page of the linked accounts, which marks the accounts that administer the
     * installation and names the next step for those that are not linked (ANF-KERN-426 (d)); its
     * address is the system binding's.
     */
    case LinkedAccounts = 'linked_accounts';
    /**
     * Returns the target at Tuurio.
     *
     * @return TuurioTarget|null The target whose address {@see TuurioLinks} builds; null for a target
     *                           on the website, whose address the system binding supplies.
     */
    public function target(): ?TuurioTarget
    {
        return match ($this) {
            self::AccountSecurity => TuurioTarget::AccountSecurity,
            self::TenantSettings => TuurioTarget::TenantSettings,
            self::Roles => TuurioTarget::Roles,
            self::Users => TuurioTarget::Users,
            self::TuurioAdministration => TuurioTarget::Administration,
            self::Handbook, self::LinkedAccounts => null,
        };
    }
    /**
     * Returns the address at Tuurio below a given tenant domain.
     *
     * @deprecated Use {@see TuurioLinks::url()} with {@see self::target()}: it forms no link at a
     *             website that is not connected and knows the tenant's identifier.
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return string|null The address below the tenant domain, the settings of the tenant as the start
     *                     page of the administration; null for a target on the website.
     */
    public function tuurioUrl(Issuer $issuer): ?string
    {
        $target = $this->target();
        return $target === null ? null : TuurioLinks::below($issuer, $target);
    }
}

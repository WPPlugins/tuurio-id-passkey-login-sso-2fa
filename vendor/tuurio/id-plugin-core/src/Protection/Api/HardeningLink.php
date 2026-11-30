<?php

/**
 * Where a point of the checklist to secure the access leads.
 *
 * Use case UC-08, step 6. Requirement ANF-KERN-426 (each point links to the matching place at Tuurio
 * or in the handbook); TUU-064 (on the tenant's address `/` is the account page of every person,
 * `/admin` the tenant's administration).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\Issuer;
/**
 * Names the target of a link; the core builds the addresses at Tuurio, the system binding the
 * addresses on the website.
 */
enum HardeningLink : string
{
    /**
     * The person's account page at the tenant: passkeys, password, recovery.
     */
    case TuurioAccount = 'tuurio_account';
    /**
     * The tenant's administration at Tuurio: passkey requirement, "passkey only", two-factor
     * authentication per role; for point (d) the place where the tenant gets a second manager
     * (ANF-KERN-426 (d)).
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
     * Returns the address at Tuurio.
     *
     * @param Issuer $issuer The configured tenant domain.
     *
     * @return string|null The account page or the administration below the tenant domain; null for a
     *                     target on the website, whose address the system binding supplies.
     */
    public function tuurioUrl(Issuer $issuer): ?string
    {
        return match ($this) {
            self::TuurioAccount => rtrim($issuer->value, '/') . '/',
            self::TuurioAdministration => rtrim($issuer->value, '/') . '/admin',
            self::Handbook, self::LinkedAccounts => null,
        };
    }
}

<?php

/**
 * The one place that forms the links to the account at Tuurio and to the tenant's administration.
 *
 * Use cases UC-08 step 6, UC-16 step 2, UC-03 step 5 and UC-01 step 9, error F8. Requirements
 * ANF-KERN-748 (one place, the stored tenant domain and a fixed path; no link at a website that is not
 * connected) and ANF-KERN-505 (a website that is not connected names the administration without a
 * link).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\Issuer;
/**
 * Builds the address of a {@see TuurioTarget} from the stored tenant domain.
 *
 * A link is formed only to a tenant domain a check of the connection passed for: access data are
 * stored and the website was connected once ({@see CoreSettings::tenantFixedIn()}). While new access
 * data of a connected website wait for their check, the links therefore stay; before the first passed
 * check there is none, because the entered tenant domain is not confirmed yet. Nothing is fetched and
 * nothing is derived from an address Tuurio sent: the administration lies below the tenant domain, also
 * when the tenant uses a domain of its own.
 *
 * Example:
 *
 * ```php
 * $clients = (new TuurioLinks($settings))->url(TuurioTarget::Clients);
 * echo $clients ?? 'no link: the website is not connected';
 * ```
 */
final class TuurioLinks
{
    /**
     * Creates the links.
     *
     * @param CoreSettings $settings The settings.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings)
    {
    }
    /**
     * Returns the address of a target for the settings as stored now.
     *
     * @param TuurioTarget $target The target.
     *
     * @return string|null The `https://` address, or null if the website is not connected
     *                     ({@see self::in()}).
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @phpstan-impure
     */
    public function url(\TuurioId\Core\Settings\Api\TuurioTarget $target): ?string
    {
        return self::in($this->settings->snapshot(), $target);
    }
    /**
     * Returns the address of a target for given stored settings.
     *
     * For a decision that rests on one reading of the settings, and for the link after the removal,
     * which is formed from the settings as they were before the tenant domain is deleted
     * (ANF-KERN-629).
     *
     * @param array<string, mixed> $stored The settings as stored.
     * @param TuurioTarget         $target The target.
     *
     * @return string|null The `https://` address, or null if the website is not connected
     *                     (ANF-KERN-748, criterion 5).
     */
    public static function in(array $stored, \TuurioId\Core\Settings\Api\TuurioTarget $target): ?string
    {
        $issuer = \TuurioId\Core\Settings\Api\CoreSettings::tenantFixedIn($stored) ? \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($stored)?->issuer : null;
        return $issuer === null ? null : self::below($issuer, $target, \TuurioId\Core\Settings\Api\CoreSettings::tenantIdIn($stored));
    }
    /**
     * Joins a tenant domain and the path of a target; the only place an address at Tuurio is written.
     *
     * @param Issuer       $issuer   The tenant domain.
     * @param TuurioTarget $target   The target.
     * @param string|null  $tenantId The tenant's identifier at Tuurio, or null if none is kept.
     *
     * @return string The address.
     */
    public static function below(Issuer $issuer, \TuurioId\Core\Settings\Api\TuurioTarget $target, ?string $tenantId = null): string
    {
        return rtrim($issuer->value, '/') . $target->path($tenantId);
    }
}

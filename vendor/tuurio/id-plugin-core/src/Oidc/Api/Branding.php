<?php

/**
 * The tenant's branding as its discovery reports it.
 *
 * Use case UC-12, step 1. Requirement ANF-KERN-610 (button and name of the sign-in service from
 * `tuurio_branding` of the discovery) and ANF-TID-501.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Holds the fields `effective_mode`, `show_provider` and `display_name`.
 */
final class Branding
{
    /**
     * Mode in which the name Tuurio is shown.
     */
    public const STANDARD = 'STANDARD';
    /**
     * Mode in which only the tenant's name is shown.
     */
    public const WHITE_LABEL = 'WHITE_LABEL';
    /**
     * Creates the branding.
     *
     * @param string $mode         {@see self::STANDARD} or {@see self::WHITE_LABEL}.
     * @param bool   $showProvider Whether the name Tuurio may be shown.
     * @param string $displayName  The tenant's display name: 1 to 100 characters without control
     *                             characters; the system binding encodes it for output (ANF-KERN-433).
     */
    public function __construct(public readonly string $mode, public readonly bool $showProvider, public readonly string $displayName)
    {
    }
}

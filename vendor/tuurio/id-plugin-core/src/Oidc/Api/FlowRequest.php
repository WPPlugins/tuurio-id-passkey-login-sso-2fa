<?php

/**
 * What a caller asks for when a flow to Tuurio begins.
 *
 * Use case UC-12, steps 0 and 1, and UC-08, step 2. Requirements ANF-KERN-311 (`login_hint`),
 * ANF-KERN-613 (`ui_locales`), ANF-KERN-207 (`prompt=none`), ANF-KERN-206 (a fresh sign-in when the
 * Tuurio sign-in is older than the session limit) and ANF-KERN-421 (renewed sign-in), both with
 * `prompt=login` and `max_age`, ANF-KERN-312, ANF-KERN-141 and ANF-KERN-301 (the one restart without
 * `profile`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Purpose, website address, target and the optional hints of a new flow.
 */
final class FlowRequest
{
    /**
     * Creates the request.
     *
     * @param FlowPurpose          $purpose   What the flow is for.
     * @param SiteAddress          $site      The website address on which the flow begins; its
     *                                        return address becomes `redirect_uri` (ANF-KERN-138).
     * @param string|null          $target    Page to return to; replaced by the start page if it is no
     *                                        page of this website (ANF-KERN-312).
     * @param string               $pool      Account pool of the place where the flow begins.
     * @param string|null          $loginHint E-mail address entered on the sign-in page, if any.
     * @param string|null          $language  Language of the page, sent as `ui_locales`.
     * @param bool                 $silent    True for a check without any input (`prompt=none`).
     * @param array<string,string> $values    Purpose-specific values returned with the flow.
     * @param positive-int|null    $maxAge    Seconds for a renewed sign-in: Tuurio asks the person
     *                                        to sign in again even with a running Tuurio session
     *                                        (`prompt=login`, `max_age`); null for none. Ignored
     *                                        for a silent check.
     * @param bool                 $promptLogin True to ask Tuurio for a new sign-in (`prompt=login`)
     *                                          without `max_age`, for example to sign in with
     *                                          another account (ANF-KERN-315); ignored for a silent
     *                                          check and with `$maxAge`.
     * @param bool                 $withoutProfile True only for the one restart after Tuurio refused
     *                                             `profile` (ANF-KERN-301); every other flow asks for
     *                                             `openid email profile`, whatever happened before.
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FlowPurpose $purpose, public readonly SiteAddress $site, public readonly ?string $target, public readonly string $pool, public readonly ?string $loginHint = null, public readonly ?string $language = null, public readonly bool $silent = \false, public readonly array $values = [], public readonly ?int $maxAge = null, public readonly bool $promptLogin = \false, public readonly bool $withoutProfile = \false)
    {
    }
}

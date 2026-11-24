<?php

/**
 * What a flow recorded when it began, handed back on its return.
 *
 * Use case UC-12. Requirements ANF-KERN-136 (a flow records its purpose and the state it relies on),
 * ANF-KERN-141 (the account pool is fixed at the start, never taken from the return),
 * ANF-KERN-138 (1) (the area the sign-in began on, with its return address, is remembered too),
 * ANF-KERN-613 (the language of the page the sign-in began on) and ANF-KERN-312 (the target is
 * remembered on the server before the sign-in) and ANF-KERN-301 (whether the flow asked for
 * `profile`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Purpose, target, account pool, start time, purpose-specific values, area and language of one flow.
 *
 * Everything that follows the return of a flow, a fresh sign-in or a message on the sign-in page
 * included, uses the area recorded here and never the area of the request the return arrived on
 * (ANF-KERN-138 (1)).
 */
final class FlowContext
{
    /**
     * Creates the context.
     *
     * @param FlowPurpose          $purpose   What the flow is for.
     * @param string               $target    Page of the own website to return to; checked at the start.
     * @param string               $pool      Account pool fixed at the start (ANF-KERN-141).
     * @param int                  $startedAt Unix time of the start.
     * @param array<string,string> $values    Purpose-specific values, for example the session a check
     *                                        belongs to.
     * @param SiteAddress          $site      The area of the website the flow began on, with its return
     *                                        address and sign-in page.
     * @param string|null          $language  The language of the page the flow began on, as sent to
     *                                        Tuurio, or null if the page named none.
     * @param bool                 $withoutProfile True if the flow is the restart without `profile`
     *                                             after Tuurio refused it (ANF-KERN-301); a sign-in of
     *                                             such a flow shows that `profile` is still missing.
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FlowPurpose $purpose, public readonly string $target, public readonly string $pool, public readonly int $startedAt, public readonly array $values, public readonly SiteAddress $site, public readonly ?string $language = null, public readonly bool $withoutProfile = \false)
    {
    }
}

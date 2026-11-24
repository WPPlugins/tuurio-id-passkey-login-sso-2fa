<?php

/**
 * The response headers of every page and redirect the core delivers itself.
 *
 * Use cases UC-12 and UC-13. Requirements ANF-KERN-313 (return page: `Referrer-Policy: no-referrer`,
 * `Cache-Control: no-store`), ANF-KERN-428 (`frame-ancestors 'none'`), ANF-KERN-432 (content
 * security policy limited to the own website, `nosniff`) and ANF-KERN-205 (the answer with which the
 * website session ends in the browser sends `Clear-Site-Data: "cache"`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * One definition of the headers, used by every response the core builds.
 *
 * Pages that the host renders inside its own administration set these headers through the system
 * binding, as far as the host allows it (ANF-KERN-432).
 */
final class PageHeaders
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the headers of a page or redirect of the core.
     *
     * @return array<string, string> Header values by name.
     */
    public static function forCorePage(): array
    {
        return ['Content-Security-Policy' => "default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'", 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store'];
    }
    /**
     * Returns the headers of the answer with which a website session ends in the browser.
     *
     * The browser then drops the cached pages of the website, so "Back" shows no page with personal
     * details; a tab that was already open keeps its content until it is reloaded, the residual risk
     * of ANF-KERN-205.
     *
     * @return array<string, string> The page headers and `Clear-Site-Data: "cache"`.
     */
    public static function forSignOut(): array
    {
        return self::forCorePage() + ['Clear-Site-Data' => '"cache"'];
    }
}

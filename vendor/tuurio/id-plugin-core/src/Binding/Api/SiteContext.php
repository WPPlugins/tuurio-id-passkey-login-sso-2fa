<?php

/**
 * Facts about the website and the current request that only the host knows.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-KERN-138 (the return goes to the website
 * address on which the sign-in began), ANF-KERN-430 (addresses come from the configuration, never
 * from request headers), ANF-KERN-613 (`ui_locales` from the language of the page) and ANF-KERN-141
 * (the account pool follows from the place of the sign-in); use cases UC-10 and UC-15 with
 * ANF-KERN-107 and ANF-KERN-425 (the page of a confirmation link).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Implemented by the system binding.
 *
 * The binding determines the current website address from its own configuration of areas, for
 * example the configured address of the current site of a multi-site installation; it never builds
 * it from the `Host` header of the request.
 */
interface SiteContext
{
    /**
     * Returns the configured address of the website (area) the current request belongs to.
     *
     * @return SiteAddress The address with the core's fixed addresses below it.
     */
    public function currentSite(): SiteAddress;
    /**
     * Returns the account pool for a sign-in that starts on the current page.
     *
     * @return string For example the pool of visitor accounts on a front-end page, or the pool of
     *                backend accounts on the backend's sign-in page.
     */
    public function accountPool(): string;
    /**
     * Returns the address of the page on which the binding shows the core's confirmation of a link.
     *
     * A link in an e-mail leads there: the confirmation of a link to a Tuurio account (ANF-KERN-107)
     * and of a critical operation when only one administrator is linked (ANF-KERN-425). The page is a
     * page of {@see self::currentSite()}, is reached without being signed in, and shows only what the
     * core returns for it; opening it changes nothing before the person confirms (ANF-KERN-107 (1)).
     *
     * @return string The absolute address, without query.
     */
    public function confirmationPage(): string;
    /**
     * Returns the language of the current page.
     *
     * @return string|null A language tag such as `de` or `de-DE`, or null if the host names none.
     */
    public function pageLanguage(): ?string;
}

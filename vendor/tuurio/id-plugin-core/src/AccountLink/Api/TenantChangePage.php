<?php

/**
 * What the page for changing the tenant domain shows.
 *
 * Use case UC-06 steps 1 and 2. Requirements ANF-KERN-135 (the warning that activating the own domain at
 * Tuurio deletes every passkey of the tenant, shown before the operator activates it and confirmed before
 * the links move), ANF-KERN-140 (only administrators of the installation) and ANF-KERN-429.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the current tenant domain, the texts in their order and the protection value of the form.
 */
final class TenantChangePage
{
    /**
     * Creates the page.
     *
     * @param string            $currentDomain The tenant domain the website is connected to.
     * @param list<UserMessage> $texts         The texts in the order to show; the warning of
     *                                         ANF-KERN-135 comes first.
     * @param FormToken         $formToken     The protection value.
     */
    public function __construct(
        public readonly string $currentDomain,
        /** @var list<UserMessage> The texts in the order to show; the warning of ANF-KERN-135 comes first. */
        public readonly array $texts,
        public readonly FormToken $formToken
    )
    {
    }
    /**
     * Returns the cookies the page sets.
     *
     * @return list<string> The `Set-Cookie` values.
     */
    public function setCookies(): array
    {
        return [$this->formToken->bindingCookie];
    }
    /**
     * Returns the headers of the answer that shows the page.
     *
     * @return array<string, string> The core's page headers ({@see PageHeaders::forCorePage()}).
     */
    public function headers(): array
    {
        return PageHeaders::forCorePage();
    }
}

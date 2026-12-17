<?php

/**
 * Label of the sign-in button and name of the sign-in service in texts.
 *
 * Use case UC-12, step 1. Requirement ANF-KERN-610: in every mode the button reads "Log in with" and
 * the tenant's display name in quotes; without the detail the button reads "Log in" and texts name no
 * service.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\ServiceNames;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Chooses the label from the branding.
 */
final class SignInButton
{
    /**
     * Creates the label.
     *
     * @param UserMessage $message        The label text; {@see UserMessage::ButtonTenant} contains `%1$s`.
     * @param string|null $displayName    The tenant's display name for `%1$s`, or null.
     * @param string|null $signInPageName The tenant's display name in every mode, or null if the
     *                                    discovery names no branding. It is a value of its own beside
     *                                    the name of the service, because a text of the administration
     *                                    names the product and may add it (ANF-KERN-610).
     */
    public function __construct(public readonly UserMessage $message, public readonly ?string $displayName, public readonly ?string $signInPageName = null)
    {
    }
    /**
     * Chooses the label for a branding: the tenant's display name in quotes in every mode, so visitors
     * never read a fixed provider name (ANF-KERN-610, amended 14.12.2026); neutral without a branding.
     *
     * @param Branding|null $branding The tenant's branding, or null if the discovery names none.
     *
     * @return self The label.
     */
    public static function forBranding(?\TuurioId\Core\Oidc\Api\Branding $branding): self
    {
        if ($branding === null) {
            return new self(UserMessage::ButtonNeutral, null);
        }
        return new self(UserMessage::ButtonTenant, $branding->displayName, $branding->displayName);
    }
    /**
     * Returns the name of the sign-in service in texts that visitors read (ANF-KERN-610).
     *
     * @return string|null The tenant's display name in every mode, or null when the discovery names no
     *                     branding; then texts name no service and use
     *                     {@see UserMessage::ServiceNeutral}.
     */
    public function serviceName(): ?string
    {
        return match ($this->message) {
            UserMessage::ButtonTenant => $this->displayName,
            default => null,
        };
    }
    /**
     * Returns the names of the service by the readers of a text (ANF-KERN-610).
     *
     * @return ServiceNames The name for visitors as {@see self::serviceName()} gives it, and the
     *                      tenant's display name as a value of its own for the administration.
     */
    public function names(): ServiceNames
    {
        return new ServiceNames($this->serviceName(), $this->signInPageName);
    }
}

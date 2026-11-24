<?php

/**
 * Label of the sign-in button and name of the sign-in service in texts.
 *
 * Use case UC-12, step 1. Requirement ANF-KERN-610: mode `STANDARD` gives "Sign in with Tuurio"; mode
 * `WHITE_LABEL` or `show_provider` false gives "Sign in with" and the tenant's display name; without
 * the detail the button reads "Sign in" and texts name no service.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Chooses the label from the branding.
 */
final class SignInButton
{
    /**
     * Creates the label.
     *
     * @param UserMessage $message     The label text; {@see UserMessage::ButtonTenant} contains `%1$s`.
     * @param string|null $displayName The tenant's display name for `%1$s`, or null.
     */
    public function __construct(public readonly UserMessage $message, public readonly ?string $displayName)
    {
    }
    /**
     * Chooses the label for a branding.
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
        if ($branding->mode === \TuurioId\Core\Oidc\Api\Branding::STANDARD && $branding->showProvider) {
            return new self(UserMessage::ButtonTuurio, null);
        }
        return new self(UserMessage::ButtonTenant, $branding->displayName);
    }
    /**
     * Returns the name of the sign-in service that every text uses (ANF-KERN-610).
     *
     * @return string|null `Tuurio` in the mode `STANDARD`, the tenant's display name otherwise, or null
     *                     when the discovery names no branding; then texts name no service and use
     *                     {@see UserMessage::ServiceNeutral}.
     */
    public function serviceName(): ?string
    {
        return match ($this->message) {
            UserMessage::ButtonTuurio => 'Tuurio',
            UserMessage::ButtonTenant => $this->displayName,
            default => null,
        };
    }
}

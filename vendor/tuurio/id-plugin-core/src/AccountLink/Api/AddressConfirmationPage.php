<?php

/**
 * The question to the owner of an account with backend access whether a new address from Tuurio is
 * theirs.
 *
 * Use case UC-22 step 2. Requirements ANF-KERN-126 (the owner confirms or rejects after a fresh
 * sign-in) and ANF-KERN-429 (the form carries a protection value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
/**
 * Holds the new address and the protection value of the form.
 */
final class AddressConfirmationPage
{
    /**
     * Creates the page.
     *
     * @param string    $newEmail  The address Tuurio reports now.
     * @param FormToken $formToken The protection value.
     */
    public function __construct(public readonly string $newEmail, public readonly FormToken $formToken)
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
}

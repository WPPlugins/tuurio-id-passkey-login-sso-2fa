<?php

/**
 * A protection value issued for one form of the core.
 *
 * Use cases UC-13 and UC-08. Requirements ANF-KERN-429 (every action through a page of the core is a
 * form with a protection value bound to the browser) and ANF-KERN-209 (the binding cookie).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Holds the value for the hidden field {@see FormTokens::FIELD} and the cookie that binds it.
 */
final class FormToken
{
    /**
     * Creates the token.
     *
     * @param string $value         The protection value: 256 random bits in Base64url.
     * @param string $bindingCookie The `Set-Cookie` header value of the browser binding, sent with the
     *                              page that shows the form.
     */
    public function __construct(public readonly string $value, public readonly string $bindingCookie)
    {
    }
}

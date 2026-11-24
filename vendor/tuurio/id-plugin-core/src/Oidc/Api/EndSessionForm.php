<?php

/**
 * The form that signs the person out of Tuurio.
 *
 * Use case UC-13, step 4b. Requirements ANF-KERN-205 (the sign-out at Tuurio is sent as a form with
 * `POST`, with the ID token as `id_token_hint` and the registered return page as
 * `post_logout_redirect_uri`) and ANF-KERN-432 (the form carries the ID token, but the core never
 * stores it in the browser).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Holds the address and the fields; the system binding renders the form in the host's markup and
 * lets it submit itself once.
 *
 * The address is the tenant's logout endpoint from the checked discovery. The fields go into hidden
 * inputs and are sent in the body, never in the address bar; the page that carries them is answered
 * with the core's page headers, `Cache-Control: no-store` included.
 */
final class EndSessionForm
{
    /**
     * The method the form is sent with: `POST`, so the ID token never appears in the address bar or a
     * log of addresses (ANF-KERN-205, ANF-KERN-432).
     */
    public const METHOD = 'POST';
    /**
     * Creates the form.
     *
     * @param string               $action The `https://` address of the tenant's logout endpoint.
     * @param array<string,string> $fields The fields by name: `id_token_hint`,
     *                                     `post_logout_redirect_uri` and, if the page names a
     *                                     language, `ui_locales`.
     */
    public function __construct(public readonly string $action, public readonly array $fields)
    {
    }
}

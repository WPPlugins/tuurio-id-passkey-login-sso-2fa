<?php

/**
 * Result of the answer to the question about the sign-out at Tuurio.
 *
 * Use case UC-13, steps 4a and 4b, error F1. Requirements ANF-KERN-205 (only after "Yes" the form to
 * Tuurio, which submits itself) and ANF-KERN-432 (the form carries the ID token but does not store
 * it in the browser).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Oidc\Api\EndSessionForm;
use TuurioId\Core\Protection\Api\PageHeaders;
/**
 * Tells the system binding how to continue after {@see SignOut::answer()}.
 *
 * {@see self::STATE_REDIRECT}: the binding sends {@see self::$response}. {@see self::STATE_TO_TUURIO}:
 * the binding answers with a page in the host's markup that holds {@see self::$form} as a form with
 * `POST` and hidden fields and submits it once; because the page headers allow no inline script,
 * the script that submits it is a file of the website, and a button submits it if scripts are off.
 * The page sends {@see self::headers()}.
 */
final class SignOutAnswer
{
    /**
     * The binding sends the redirect.
     */
    public const STATE_REDIRECT = 'redirect';
    /**
     * The binding sends the form to Tuurio.
     */
    public const STATE_TO_TUURIO = 'to_tuurio';
    /**
     * Creates the result.
     *
     * @param string                 $state    One of the `STATE_` constants.
     * @param ResponseInterface|null $response The redirect for {@see self::STATE_REDIRECT}.
     * @param EndSessionForm|null    $form     The form for {@see self::STATE_TO_TUURIO}.
     * @param list<string>           $cookies  The `Set-Cookie` headers of the page with the form: the
     *                                         binding of the return proof to this browser.
     */
    private function __construct(public readonly string $state, public readonly ?ResponseInterface $response = null, public readonly ?EndSessionForm $form = null, public readonly array $cookies = [])
    {
    }
    /**
     * The binding sends a redirect.
     *
     * @param ResponseInterface $response The redirect.
     *
     * @return self The result.
     */
    public static function redirect(ResponseInterface $response): self
    {
        return new self(self::STATE_REDIRECT, $response);
    }
    /**
     * The binding sends the form to Tuurio.
     *
     * @param EndSessionForm $form    The form.
     * @param list<string>   $cookies The `Set-Cookie` headers the page sends.
     *
     * @return self The result.
     */
    public static function toTuurio(EndSessionForm $form, array $cookies = []): self
    {
        return new self(self::STATE_TO_TUURIO, null, $form, $cookies);
    }
    /**
     * Returns the headers of the page with the form.
     *
     * @return array<string, string> The core's page headers, `Cache-Control: no-store` included.
     */
    public function headers(): array
    {
        return PageHeaders::forCorePage();
    }
}

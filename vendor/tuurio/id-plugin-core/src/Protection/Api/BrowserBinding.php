<?php

/**
 * Binding of the core's flows to the browser in which they began.
 *
 * Use cases UC-12, UC-13 and UC-08. Requirements ANF-KERN-302 (`state`, `nonce` and the PKCE verifier
 * are bound to this browser) and ANF-KERN-209 (the core's own cookies carry `Secure`, `HttpOnly`,
 * the prefix `__Host-` and `SameSite=Lax`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\RandomSource;
/**
 * Gives each browser one random value in a cookie and checks it on the return.
 *
 * A flow stores only the SHA-256 fingerprint of the value. On the return the browser must present the
 * value again; a flow started in another browser, or one whose cookie expired, fails. One value serves all
 * flows of the same browser, so two sign-ins in two tabs stay valid
 * side by side and each keeps its own target. `SameSite=Lax` is needed because Tuurio
 * sends the browser back with a plain redirect; with `Strict` the cookie would not come along.
 */
final class BrowserBinding
{
    /**
     * Name of the cookie; the prefix `__Host-` binds it to this host and the path `/`.
     */
    public const COOKIE = '__Host-tuurio-id-binding';
    /**
     * Lifetime of the cookie in seconds: two hours, the longest validity of a form it binds (the
     * setup's forms). A flow to Tuurio still ends after its own 30 minutes ("Fristen Block 3",
     * {@see \TuurioId\Core\Oidc\Api\AuthorizationFlows::FLOW_SECONDS}); the cookie only has to
     * outlast it.
     */
    public const LIFETIME_SECONDS = 7200;
    /**
     * Creates the binding.
     *
     * @param RandomSource $random Source of the 256-bit value.
     */
    public function __construct(private readonly RandomSource $random)
    {
    }
    /**
     * Returns the binding value of the browser that sent the request, creating one if it has none.
     *
     * @param ServerRequestInterface $request The browser's request.
     *
     * @return string The value in the browser's valid cookie, or a new random value.
     */
    public function valueFor(ServerRequestInterface $request): string
    {
        return self::fromRequest($request) ?? Base64Url::encode($this->random->bytes(32));
    }
    /**
     * Builds the `Set-Cookie` header that (re)sends the value with the full lifetime.
     *
     * @param string $value A value from {@see self::valueFor()}.
     *
     * @return string The header value.
     */
    public static function cookieHeader(string $value): string
    {
        return self::COOKIE . '=' . $value . '; Path=/; Max-Age=' . self::LIFETIME_SECONDS . '; Secure; HttpOnly; SameSite=Lax';
    }
    /**
     * Reads the binding value from a request.
     *
     * @param ServerRequestInterface $request The browser's request.
     *
     * @return string|null The value if the cookie is present and well-formed, otherwise null.
     */
    public static function fromRequest(ServerRequestInterface $request): ?string
    {
        $value = $request->getCookieParams()[self::COOKIE] ?? null;
        return is_string($value) && preg_match('/^[A-Za-z0-9_-]{43}$/D', $value) === 1 ? $value : null;
    }
    /**
     * Returns the fingerprint a flow stores instead of the value.
     *
     * @param string $value The binding value.
     *
     * @return string The SHA-256 digest in hexadecimal.
     */
    public static function fingerprint(string $value): string
    {
        return hash('sha256', $value);
    }
    /**
     * Tells whether the browser that sent a request holds the value of a fingerprint.
     *
     * @param ServerRequestInterface $request     The browser's request.
     * @param string                 $fingerprint The fingerprint stored with the flow.
     *
     * @return bool True if the cookie is present and matches; compared in constant time.
     */
    public static function matches(ServerRequestInterface $request, string $fingerprint): bool
    {
        $value = self::fromRequest($request);
        return $value !== null && hash_equals($fingerprint, self::fingerprint($value));
    }
}

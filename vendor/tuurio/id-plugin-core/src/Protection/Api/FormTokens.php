<?php

/**
 * Protection values for the forms of the core's pages.
 *
 * Use cases UC-13 and UC-08. Requirements ANF-KERN-429 (an action is sent as a form with a protection
 * value bound to the browser; a mere call of an address changes nothing), ANF-KERN-209 (the binding
 * cookie), ANF-KERN-433 (secret values compared in constant time) and ANF-KERN-137 (a used or expired
 * value is gone); what may act only once is decided by one indivisible step.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Issues a value per form and redeems it once.
 *
 * A value is 256 random bits. The server keeps, under the SHA-256 digest of the value, the purpose of
 * the form, the fingerprint of the browser binding ({@see BrowserBinding}) and the data the action
 * needs, for example the ID token of a sign-out. Redeeming takes the entry in one indivisible step,
 * so of two submissions of the same form only one receives the data; the entry is
 * gone afterwards, whether purpose and browser matched or not. A value from another browser, for
 * another purpose, used or expired, yields nothing. Only {@see self::redeem()} hands out the data, and
 * the caller reads the value from a form sent with `POST` only, so a link never acts.
 */
final class FormTokens
{
    /**
     * Name of the hidden field that carries the value.
     */
    public const FIELD = 'tuurio-id-form-token';
    /**
     * Version of the stored entry's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the tokens.
     *
     * @param ShortLivedStore $store   Holds the entries.
     * @param RandomSource    $random  Secure random bytes.
     * @param BrowserBinding  $binding Binding of the value to the browser.
     */
    public function __construct(private readonly ShortLivedStore $store, private readonly RandomSource $random, private readonly \TuurioId\Core\Protection\Api\BrowserBinding $binding)
    {
    }
    /**
     * Issues a value for one form.
     *
     * @param ServerRequestInterface $browser    The request of the page that shows the form.
     * @param string                 $purpose    What the form is for, for example `sign_out`.
     * @param string                 $data       The data the action needs, kept on the server only.
     * @param positive-int           $ttlSeconds Seconds until the value expires.
     *
     * @return FormToken The value and the binding cookie.
     *
     * @throws InvalidInput      If the entry cannot be encoded.
     * @throws \RuntimeException If the store refuses the entry.
     */
    public function issue(
        ServerRequestInterface $browser,
        string $purpose,
        #[\SensitiveParameter]
        string $data,
        int $ttlSeconds
    ): \TuurioId\Core\Protection\Api\FormToken
    {
        $bindingValue = $this->binding->valueFor($browser);
        $value = Base64Url::encode($this->random->bytes(32));
        $entry = StrictJson::encode(['f' => self::FORMAT, 'purpose' => $purpose, 'binding' => \TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue), 'data' => $data]);
        if (!$this->store->add(self::key($value), $entry, $ttlSeconds)) {
            throw new \RuntimeException('Form token could not be stored');
        }
        return new \TuurioId\Core\Protection\Api\FormToken($value, \TuurioId\Core\Protection\Api\BrowserBinding::cookieHeader($bindingValue));
    }
    /**
     * Redeems a submitted value once.
     *
     * @param ServerRequestInterface $request   The form submission.
     * @param string                 $purpose   The purpose the form must have.
     * @param string                 $submitted The value of the field {@see self::FIELD}.
     *
     * @return string|null The data of the action, or null if the value is malformed, unknown, used,
     *                     expired, of another purpose or from another browser.
     */
    public function redeem(ServerRequestInterface $request, string $purpose, string $submitted): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]{43}$/D', $submitted) !== 1) {
            return null;
        }
        $stored = $this->store->take(self::key($submitted));
        if ($stored === null) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($entry, 'f') !== self::FORMAT || StrictJson::requiredString($entry, 'purpose') !== $purpose || !\TuurioId\Core\Protection\Api\BrowserBinding::matches($request, StrictJson::requiredString($entry, 'binding'))) {
                return null;
            }
            return StrictJson::requiredString($entry, 'data');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Redeems a value once, but only from the browser and for the purpose it was issued for.
     *
     * Unlike {@see self::redeem()} a value from another browser or for another purpose is not spent:
     * it stays for the browser it belongs to. The value is taken in one indivisible step only after
     * the checks, so that of two requests with it at most one gets its data. Used where a value may
     * reach another browser in an address, for example as `state` of the return from Tuurio's
     * sign-out (ANF-KERN-205).
     *
     * @param ServerRequestInterface      $request   The request.
     * @param string                      $purpose   The purpose the value must have.
     * @param string                      $submitted The value.
     * @param \Closure(string): bool|null $accepts   Checks the data before the value is spent; a value
     *                                               whose data it refuses stays, for example a return to
     *                                               another return page.
     *
     * @return string|null The data, or null if the value is malformed, unknown, used, expired, of
     *                     another purpose, from another browser or refused by `$accepts`.
     */
    public function redeemFromItsBrowser(ServerRequestInterface $request, string $purpose, string $submitted, ?\Closure $accepts = null): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]{43}$/D', $submitted) !== 1) {
            return null;
        }
        $key = self::key($submitted);
        $stored = $this->store->get($key);
        if ($stored === null) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($entry, 'f') !== self::FORMAT || StrictJson::requiredString($entry, 'purpose') !== $purpose || !\TuurioId\Core\Protection\Api\BrowserBinding::matches($request, StrictJson::requiredString($entry, 'binding'))) {
                return null;
            }
            $data = StrictJson::requiredString($entry, 'data');
        } catch (InvalidInput) {
            return null;
        }
        if ($accepts !== null && !$accepts($data)) {
            return null;
        }
        return $this->store->take($key) === $stored ? $data : null;
    }
    /**
     * Returns the store key of a value.
     *
     * @param string $value The value.
     *
     * @return string The key; it contains only a SHA-256 digest of the value.
     */
    private static function key(string $value): string
    {
        return 'tuurio-id:form-token:' . hash('sha256', $value);
    }
}

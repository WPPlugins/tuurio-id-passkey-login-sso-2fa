<?php

/**
 * The server-side record of a flow to Tuurio.
 *
 * Use case UC-12, steps 1 to 4. Requirements ANF-KERN-302 (`state`, `nonce` and the PKCE verifier
 * bound to the browser, used once, valid for 30 minutes), ANF-KERN-136 (the flow records its purpose
 * and the state it relies on), ANF-KERN-138 (1) (the area the flow began on), ANF-KERN-312 and
 * ANF-KERN-301 (the hints of the start, so that the one restart without
 * `profile` asks Tuurio exactly as the start did).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Oidc\Api\FlowContext;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds everything the return needs, stored under the digest of `state`.
 *
 * The record carries a format version; a record in another format is not valid.
 * It stores the fingerprint of the browser binding, never the binding value itself. The hints of the
 * start (`login_hint` and how Tuurio was asked to sign in) are optional fields: a record written
 * before they existed reads as a start without hints.
 */
final class FlowRecord
{
    /**
     * Version of the record's format; 2 since the record keeps the area the flow began on, and with
     * it the language of its page, absent if the page named none.
     */
    private const FORMAT = 2;
    /**
     * Creates the record.
     *
     * @param FlowContext $context     Purpose, target, pool, start time, purpose values and area.
     * @param string      $binding     Fingerprint of the browser binding.
     * @param string      $issuer      The tenant domain at the start (ANF-KERN-136).
     * @param string      $clientId    The client ID at the start.
     * @param string      $nonce       The nonce sent to Tuurio.
     * @param string      $verifier    The PKCE verifier.
     * @param string      $redirectUri The redirect address sent to Tuurio.
     * @param string|null $loginHint   The `login_hint` sent to Tuurio, or null for none.
     * @param bool        $silent      True if the start asked with `prompt=none`.
     * @param int|null    $maxAge      The `max_age` sent to Tuurio, or null for none.
     * @param bool        $promptLogin True if the start asked with `prompt=login` without `max_age`.
     */
    public function __construct(public readonly FlowContext $context, public readonly string $binding, public readonly string $issuer, public readonly string $clientId, public readonly string $nonce, public readonly string $verifier, public readonly string $redirectUri, public readonly ?string $loginHint = null, public readonly bool $silent = \false, public readonly ?int $maxAge = null, public readonly bool $promptLogin = \false)
    {
    }
    /**
     * Returns the key under which the record of a `state` is stored.
     *
     * @param string $state The state.
     *
     * @return string The key; it contains only the SHA-256 digest of the state.
     */
    public static function key(string $state): string
    {
        return 'tuurio-id:flow:' . hash('sha256', $state);
    }
    /**
     * Encodes the record.
     *
     * @return string The JSON text.
     *
     * @throws InvalidInput If a value cannot be encoded.
     */
    public function encode(): string
    {
        $optional = array_filter(['language' => $this->context->language, 'withoutProfile' => $this->context->withoutProfile ? \true : null, 'loginHint' => $this->loginHint, 'silent' => $this->silent ? \true : null, 'maxAge' => $this->maxAge, 'promptLogin' => $this->promptLogin ? \true : null], static fn(mixed $value): bool => $value !== null);
        return StrictJson::encode($optional + ['f' => self::FORMAT, 'purpose' => $this->context->purpose->value, 'target' => $this->context->target, 'pool' => $this->context->pool, 'startedAt' => $this->context->startedAt, 'values' => (object) $this->context->values, 'site' => ['base' => $this->context->site->baseUrl, 'home' => $this->context->site->homeUrl, 'signInPage' => $this->context->site->signInPageUrl, 'callback' => $this->context->site->callbackUrl, 'postLogout' => $this->context->site->postLogoutUrl, 'backChannelLogout' => $this->context->site->backChannelLogoutUrl], 'binding' => $this->binding, 'issuer' => $this->issuer, 'clientId' => $this->clientId, 'nonce' => $this->nonce, 'verifier' => $this->verifier, 'redirectUri' => $this->redirectUri]);
    }
    /**
     * Decodes a stored record.
     *
     * @param string $json The stored text.
     *
     * @return self The record.
     *
     * @throws InvalidInput If the text is not a record of the current format, or its area is not a valid
     *                      set of website addresses.
     */
    public static function decode(string $json): self
    {
        $record = StrictJson::decodeObject($json);
        if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
            throw new InvalidInput('Flow record has another format');
        }
        $purpose = FlowPurpose::tryFrom(StrictJson::requiredString($record, 'purpose')) ?? throw new InvalidInput('Flow record has an unknown purpose');
        $values = [];
        foreach (StrictJson::optionalObject($record, 'values') ?? [] as $name => $value) {
            if (!is_string($value)) {
                throw new InvalidInput('Flow record value is not a string');
            }
            $values[(string) $name] = $value;
        }
        $site = StrictJson::optionalObject($record, 'site') ?? throw new InvalidInput('Flow record has no area');
        return new self(new FlowContext($purpose, StrictJson::requiredString($record, 'target'), StrictJson::requiredString($record, 'pool'), StrictJson::requiredInt($record, 'startedAt'), $values, new SiteAddress(StrictJson::requiredString($site, 'base'), StrictJson::requiredString($site, 'home'), StrictJson::requiredString($site, 'signInPage'), StrictJson::requiredString($site, 'callback'), StrictJson::requiredString($site, 'postLogout'), StrictJson::requiredString($site, 'backChannelLogout')), StrictJson::optionalString($record, 'language'), StrictJson::optionalBool($record, 'withoutProfile') ?? \false), StrictJson::requiredString($record, 'binding'), StrictJson::requiredString($record, 'issuer'), StrictJson::requiredString($record, 'clientId'), StrictJson::requiredString($record, 'nonce'), StrictJson::requiredString($record, 'verifier'), StrictJson::requiredString($record, 'redirectUri'), StrictJson::optionalString($record, 'loginHint'), StrictJson::optionalBool($record, 'silent') ?? \false, StrictJson::optionalInt($record, 'maxAge'), StrictJson::optionalBool($record, 'promptLogin') ?? \false);
    }
}

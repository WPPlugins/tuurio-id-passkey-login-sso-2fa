<?php

/**
 * An open request for the approval of a second administrator, or for the confirmation by link.
 *
 * Use case UC-25, steps 2 to 6, errors F1 to F6. Requirements ANF-KERN-423 (what exactly, which
 * effect, who, when, until when; executed exactly as requested), ANF-KERN-424 (one open request per
 * subject; the deadline), ANF-KERN-425 and ANF-KERN-106 (the confirmation link: only a check value of
 * its value, bound to the requester's browser), ANF-KERN-136 (the state it relies on) and ANF-KERN-433
 * (fixed fields when read back).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * One request as the durable store keeps it.
 *
 * A request for a second administrator has no link value; a request confirmed by link (only one
 * administrator, ANF-KERN-425) has the check value of the link and the fingerprint of the browser that
 * may confirm it without a new sign-in. Neither holds a secret in plain text.
 */
final class FourEyesRequest
{
    /**
     * Version of the stored form.
     */
    private const FORMAT = 1;
    /**
     * Creates the request.
     *
     * @param string           $id              Random identifier, 32 hexadecimal characters.
     * @param OperationRequest $request         The operation exactly as asked for.
     * @param string           $state           The state it relies on.
     * @param AccountRef       $requester       Who asked for it.
     * @param TuurioAccountId  $requesterTuurio The Tuurio account of the requester's renewed sign-in.
     * @param int              $createdAt       When it was asked for.
     * @param int              $expiresAt       When it expires.
     * @param string|null      $linkCheck       Check value of the confirmation link, or null.
     * @param string|null      $browser         Fingerprint of the browser that may confirm without a
     *                                          new sign-in, or null.
     * @param bool             $taken           True once an approval or confirmation took it.
     */
    public function __construct(public readonly string $id, public readonly \TuurioId\Core\Protection\Api\OperationRequest $request, public readonly string $state, public readonly AccountRef $requester, public readonly TuurioAccountId $requesterTuurio, public readonly int $createdAt, public readonly int $expiresAt, public readonly ?string $linkCheck = null, public readonly ?string $browser = null, public readonly bool $taken = \false)
    {
    }
    /**
     * Returns the same request, taken by an approval or a confirmation.
     *
     * @return self The taken request.
     */
    public function asTaken(): self
    {
        return new self($this->id, $this->request, $this->state, $this->requester, $this->requesterTuurio, $this->createdAt, $this->expiresAt, $this->linkCheck, $this->browser, \true);
    }
    /**
     * Returns the same request, bound to another browser after a renewed sign-in there (ANF-KERN-108).
     *
     * @param string $browser The fingerprint of that browser.
     *
     * @return self The request.
     */
    public function withBrowser(string $browser): self
    {
        return new self($this->id, $this->request, $this->state, $this->requester, $this->requesterTuurio, $this->createdAt, $this->expiresAt, $this->linkCheck, $browser, $this->taken);
    }
    /**
     * Tells whether the request has expired.
     *
     * @param int $now The current time.
     *
     * @return bool True at or after {@see self::$expiresAt}.
     */
    public function isExpired(int $now): bool
    {
        return $now >= $this->expiresAt;
    }
    /**
     * Encodes the request for the durable store.
     *
     * @return string Compact JSON.
     */
    public function encode(): string
    {
        $fields = ['f' => self::FORMAT, 'id' => $this->id, 'request' => $this->request->encode(), 'state' => $this->state, 'account' => $this->requester->id, 'pool' => $this->requester->pool, 'iss' => $this->requesterTuurio->issuer->value, 'sub' => $this->requesterTuurio->subject, 'created' => $this->createdAt, 'expires' => $this->expiresAt, 'taken' => $this->taken];
        if ($this->linkCheck !== null) {
            $fields['link'] = $this->linkCheck;
        }
        if ($this->browser !== null) {
            $fields['browser'] = $this->browser;
        }
        return StrictJson::encode($fields);
    }
    /**
     * Reads a stored request.
     *
     * @param string $stored The stored JSON.
     *
     * @return self The request.
     *
     * @throws InvalidInput If it is unreadable or of another form.
     */
    public static function decode(string $stored): self
    {
        $fields = StrictJson::decodeObject($stored);
        $taken = StrictJson::optionalBool($fields, 'taken');
        if (StrictJson::requiredInt($fields, 'f') !== self::FORMAT || $taken === null) {
            throw new InvalidInput('A stored four-eyes request has another form');
        }
        $id = StrictJson::requiredString($fields, 'id');
        if (preg_match('/^[0-9a-f]{32}$/D', $id) !== 1) {
            throw new InvalidInput('A stored four-eyes request has a malformed identifier');
        }
        return new self($id, \TuurioId\Core\Protection\Api\OperationRequest::fromFields(StrictJson::decodeObject(StrictJson::requiredString($fields, 'request'))), StrictJson::requiredString($fields, 'state'), new AccountRef(StrictJson::requiredString($fields, 'account'), StrictJson::requiredString($fields, 'pool')), new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($fields, 'iss')), StrictJson::requiredString($fields, 'sub')), StrictJson::requiredInt($fields, 'created'), StrictJson::requiredInt($fields, 'expires'), StrictJson::optionalString($fields, 'link'), StrictJson::optionalString($fields, 'browser'), $taken);
    }
}

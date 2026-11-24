<?php

/**
 * One open confirmation link as it is stored.
 *
 * Use case UC-11 steps 4 to 6, F1, F7. Requirements ANF-KERN-106 (only the digest of the random value,
 * bound to one pair, valid once and until its deadline, one open request per pair), ANF-KERN-108 (the
 * browser in which the sign-in began), ANF-KERN-110 (the state it relies on: stored address, backend
 * access, issuer and the setting to link automatically) and ANF-KERN-137 (deleted 24 hours after it was created).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the request and turns it into the stored text and back.
 *
 * The value of the link itself is never stored, only its SHA-256 digest.
 */
final class LinkRequest
{
    /**
     * Version of the record's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the request.
     *
     * @param AccountRef      $account          The website account.
     * @param TuurioAccountId $tuurioAccount    The Tuurio account.
     * @param string          $tokenDigest      SHA-256 digest of the link's value, hexadecimal.
     * @param string|null     $tuurioEmail      The address Tuurio reported, shown on the page.
     * @param string          $area             The area of the sign-in.
     * @param string          $browser          Fingerprint of the binding cookie of the sign-in's browser.
     * @param int             $createdAt        When the link was sent (UTC seconds).
     * @param int             $validUntil       When the link stops working (UTC seconds).
     * @param string|null     $accountEmail     The address the website stored for the account when the
     *                                          link was sent (ANF-KERN-110).
     * @param bool            $backendAccess    Backend access of the account then.
     * @param bool            $autoLink         The setting to link automatically then.
     */
    public function __construct(public readonly AccountRef $account, public readonly TuurioAccountId $tuurioAccount, public readonly string $tokenDigest, public readonly ?string $tuurioEmail, public readonly string $area, public readonly string $browser, public readonly int $createdAt, public readonly int $validUntil, public readonly ?string $accountEmail, public readonly bool $backendAccess, public readonly bool $autoLink)
    {
    }
    /**
     * Returns the request's key.
     *
     * @return string The key in {@see AccountKeys::REQUESTS}.
     */
    public function key(): string
    {
        return \TuurioId\Core\AccountLink\Internal\AccountKeys::pair($this->account, $this->tuurioAccount);
    }
    /**
     * Returns the stored text.
     *
     * @return string JSON.
     */
    public function encode(): string
    {
        return StrictJson::encode(array_filter(['f' => self::FORMAT, 'account' => $this->account->id, 'pool' => $this->account->pool, 'iss' => $this->tuurioAccount->issuer->value, 'sub' => $this->tuurioAccount->subject, 'token' => $this->tokenDigest, 'tuurio_email' => $this->tuurioEmail, 'area' => $this->area, 'browser' => $this->browser, 'created' => $this->createdAt, 'until' => $this->validUntil, 'account_email' => $this->accountEmail, 'backend' => $this->backendAccess, 'auto_link' => $this->autoLink], static fn(mixed $value): bool => $value !== null));
    }
    /**
     * Reads a stored text.
     *
     * @param string $stored The text.
     *
     * @return self The request.
     *
     * @throws InvalidInput If the text is no request of this format.
     */
    public static function decode(string $stored): self
    {
        $record = StrictJson::decodeObject($stored);
        if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
            throw new InvalidInput('Link request of another format');
        }
        return new self(new AccountRef(StrictJson::requiredString($record, 'account'), StrictJson::requiredString($record, 'pool')), new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($record, 'iss')), StrictJson::requiredString($record, 'sub')), StrictJson::requiredString($record, 'token'), StrictJson::optionalString($record, 'tuurio_email'), StrictJson::requiredString($record, 'area'), StrictJson::requiredString($record, 'browser'), StrictJson::requiredInt($record, 'created'), StrictJson::requiredInt($record, 'until'), StrictJson::optionalString($record, 'account_email'), StrictJson::optionalBool($record, 'backend') ?? \true, StrictJson::optionalBool($record, 'auto_link') ?? \false);
    }
}

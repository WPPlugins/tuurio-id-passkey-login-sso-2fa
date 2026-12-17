<?php

/**
 * The data of a pending confirmation to link the own administrator account.
 *
 * Use case UC-08, steps 2 to 4. Requirements ANF-KERN-136 (the flow records the state it relies on:
 * session, account, connection and the Tuurio sign-in, with its Tuurio session and the issue time of
 * its ID token, so that a logout from Tuurio makes it ineffective), ANF-KERN-421 (the sign-in it rests
 * on), ANF-KERN-141 (the account pool fixed at the start) and ANF-KERN-749 (a) (the tenant's
 * identifier of the sign-in goes with the new link, so that the change to a new client is offered to
 * the account at once).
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
 * Holds what the confirmation needs, kept on the server under the digest of the session identifier.
 *
 * The record carries a format version; a record in another format is not valid.
 * It holds no token and no secret, only the checked claims the confirmation and the details of the new
 * link need. An e-mail address, Tuurio session or tenant identifier that Tuurio did not name is left
 * out of the stored text, not stored as `null`, so the record reads back as it was written. A record
 * written before the confirmation of the address and the identifier were kept reads back without them.
 */
final class OwnAdminLinkFlow
{
    /**
     * Version of the record's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the record.
     *
     * @param AccountRef      $account       The administrator's website account.
     * @param string          $sessionId     The session's identifier after the renewed sign-in.
     * @param TuurioAccountId $tuurioAccount The Tuurio account that signed in.
     * @param string|null     $email         Its e-mail address at Tuurio, shown on the confirmation.
     * @param int             $authTime      Unix time of the Tuurio sign-in (`auth_time`).
     * @param string          $clientId      The client ID of the connection the sign-in ran with.
     * @param string          $target        The settings page to return to.
     * @param string|null     $sid           The Tuurio session of the sign-in (`sid`), if named.
     * @param int             $tokenIssuedAt Unix time Tuurio issued the ID token (`iat`).
     * @param bool            $relink        True for the new link of an account after the emergency
     *                                       access (ANF-KERN-408), false for the first link (UC-08).
     * @param bool            $emailVerified True only if Tuurio confirmed the e-mail address
     *                                       (`email_verified`); only then is it stored with the link.
     * @param string|null     $tenantId      The tenant's identifier Tuurio named (`tenant_id`), if any.
     */
    public function __construct(public readonly AccountRef $account, public readonly string $sessionId, public readonly TuurioAccountId $tuurioAccount, public readonly ?string $email, public readonly int $authTime, public readonly string $clientId, public readonly string $target, public readonly ?string $sid, public readonly int $tokenIssuedAt, public readonly bool $relink = \false, public readonly bool $emailVerified = \false, public readonly ?string $tenantId = null)
    {
    }
    /**
     * Returns the key under which the pending confirmation of a session is stored.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return string The key; it contains only the SHA-256 digest of the identifier.
     */
    public static function key(string $sessionId): string
    {
        return 'tuurio-id:own-admin-link:' . hash('sha256', $sessionId);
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
        $record = ['f' => self::FORMAT, 'account' => $this->account->id, 'pool' => $this->account->pool, 'session' => $this->sessionId, 'iss' => $this->tuurioAccount->issuer->value, 'sub' => $this->tuurioAccount->subject, 'authTime' => $this->authTime, 'clientId' => $this->clientId, 'target' => $this->target, 'iat' => $this->tokenIssuedAt];
        if ($this->email !== null) {
            $record['email'] = $this->email;
        }
        if ($this->sid !== null) {
            $record['sid'] = $this->sid;
        }
        if ($this->relink) {
            $record['relink'] = \true;
        }
        if ($this->emailVerified) {
            $record['emailVerified'] = \true;
        }
        if ($this->tenantId !== null) {
            $record['tenant'] = $this->tenantId;
        }
        return StrictJson::encode($record);
    }
    /**
     * Decodes a stored record.
     *
     * @param string $json The stored text.
     *
     * @return self The record.
     *
     * @throws InvalidInput If the text is not a record of the current format.
     */
    public static function decode(string $json): self
    {
        $record = StrictJson::decodeObject($json);
        if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
            throw new InvalidInput('Pending link has another format');
        }
        return new self(new AccountRef(StrictJson::requiredString($record, 'account'), StrictJson::requiredString($record, 'pool')), StrictJson::requiredString($record, 'session'), new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($record, 'iss')), StrictJson::requiredString($record, 'sub')), StrictJson::optionalString($record, 'email'), StrictJson::requiredInt($record, 'authTime'), StrictJson::requiredString($record, 'clientId'), StrictJson::requiredString($record, 'target'), StrictJson::optionalString($record, 'sid'), StrictJson::requiredInt($record, 'iat'), StrictJson::optionalBool($record, 'relink') === \true, StrictJson::optionalBool($record, 'emailVerified') === \true, StrictJson::optionalString($record, 'tenant'));
    }
}

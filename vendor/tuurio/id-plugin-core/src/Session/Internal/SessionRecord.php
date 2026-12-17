<?php

/**
 * The core's record of a website session that began through Tuurio.
 *
 * Use cases UC-12, UC-13 and UC-14. Requirements ANF-KERN-202 (website account, tenant domain, `sub`,
 * `sid`, `auth_time`, start and last activity are kept on the server), ANF-KERN-206, ANF-KERN-207,
 * ANF-KERN-208 (the ID token only as the logout hint, never in the browser) and ANF-KERN-132 (the
 * sessions of a website account can be found again).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the session's Tuurio details and times; stored by the binding with the host's session.
 *
 * The website account itself is the session's account in the host. The record carries a format
 * version; a record of another format is not valid, and the session it belongs to ends. `auth_time` never
 * changes for the life of the session, so a check at Tuurio does not extend
 * the maximum duration (ANF-KERN-207). The issue time of the latest ID token tells a mark whether the
 * mark covers the session, and the lineage, a fixed key of the session that stays the same across
 * renewals, lets an end find the session whatever identifier it carries by then.
 *
 * The record also names the access data the session was last confirmed with at Tuurio, by their
 * identifier ({@see CoreSettings::SETUP_ID}). Once the core takes over new access data, the stored
 * identifier differs, and the check at Tuurio is due at once (ANF-KERN-207 (6)). The state counts,
 * not a time: a check in the same second as the takeover still leaves the check due. A record of
 * a version without the value is read with none; its check is due, and it carries the value after.
 */
final class SessionRecord
{
    /**
     * Version of the record's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the record.
     *
     * @param TuurioAccountId $tuurioAccount  Tenant domain and `sub`.
     * @param string|null     $sid            The Tuurio session, if Tuurio named one.
     * @param int             $authTime       Unix time of the Tuurio sign-in that began the session.
     * @param int             $startedAt      Unix time the website session began.
     * @param int             $lastActivity   Unix time of the last request in the session.
     * @param int             $lastCheck      Unix time of the last successful check at Tuurio, or of
     *                                        the sign-in.
     * @param int|null        $checkStartedAt Unix time a check at Tuurio began without returning yet.
     * @param string          $idToken        The ID token, as logout hint (ANF-KERN-205, 208).
     * @param int             $tokenIssuedAt  Unix time Tuurio issued that ID token (`iat`).
     * @param string          $lineage        Fixed key of the session: the SHA-256 digest of the ID
     *                                        token of the sign-in that began it; kept by every renewal.
     * @param string|null     $setupId        The identifier of the access data the session was last
     *                                        confirmed with at Tuurio, or null if none is known
     *                                        (ANF-KERN-207 (6)).
     */
    public function __construct(public readonly TuurioAccountId $tuurioAccount, public readonly ?string $sid, public readonly int $authTime, public readonly int $startedAt, public readonly int $lastActivity, public readonly int $lastCheck, public readonly ?int $checkStartedAt, public readonly string $idToken, public readonly int $tokenIssuedAt, public readonly string $lineage, public readonly ?string $setupId = null)
    {
    }
    /**
     * Creates the record of a new session.
     *
     * The session begins with the access data stored when it begins, not with those stored when the
     * sign-in began: the sign-in itself is Tuurio's confirmation of the person, and if the connection
     * changed meanwhile, the sign-in ends the session it just began (ANF-KERN-207 (6), ANF-KERN-136).
     *
     * @param IdentityClaims $identity The checked claims of the sign-in.
     * @param int            $now      The current time.
     * @param string|null    $setupId  The identifier of the access data stored when the session begins,
     *                                 or null if none is stored.
     *
     * @return self The record.
     */
    public static function begin(IdentityClaims $identity, int $now, ?string $setupId = null): self
    {
        return new self($identity->tuurioAccount, $identity->sessionId, $identity->authTime, $now, $now, $now, null, $identity->idToken, $identity->issuedAt, hash('sha256', $identity->idToken), $setupId);
    }
    /**
     * Returns the record after a successful check at Tuurio.
     *
     * @param IdentityClaims $identity The checked claims of the check.
     * @param int            $now      The current time.
     * @param string|null    $setupId  The identifier of the access data stored when the check began, or
     *                                 null if it is not known; a check counts only for the access data
     *                                 it began with.
     *
     * @return self The record with the new Tuurio session and ID token; `auth_time` and start stay.
     */
    public function checked(IdentityClaims $identity, int $now, ?string $setupId = null): self
    {
        return new self($this->tuurioAccount, $identity->sessionId, $this->authTime, $this->startedAt, $now, $now, null, $identity->idToken, $identity->issuedAt, $this->lineage, $setupId);
    }
    /**
     * Returns the record with a new last activity.
     *
     * @param int $now The current time.
     *
     * @return self The changed record.
     */
    public function touched(int $now): self
    {
        return new self($this->tuurioAccount, $this->sid, $this->authTime, $this->startedAt, $now, $this->lastCheck, $this->checkStartedAt, $this->idToken, $this->tokenIssuedAt, $this->lineage, $this->setupId);
    }
    /**
     * Returns the record noting that a check at Tuurio began.
     *
     * @param int $now The current time.
     *
     * @return self The changed record.
     */
    public function checkStarted(int $now): self
    {
        return new self($this->tuurioAccount, $this->sid, $this->authTime, $this->startedAt, $now, $this->lastCheck, $now, $this->idToken, $this->tokenIssuedAt, $this->lineage, $this->setupId);
    }
    /**
     * Returns the keys under which the binding finds the session again.
     *
     * @param AccountRef $account The session's website account.
     *
     * @return list<string> One key for the Tuurio account, one for the website account, one for the
     *                      website session itself and, if known, one for the Tuurio session; all
     *                      contain only SHA-256 digests.
     */
    public function lookupKeys(AccountRef $account): array
    {
        $keys = [self::accountKey($this->tuurioAccount), self::websiteAccountKey($account), self::lineageKey($this->lineage)];
        if ($this->sid !== null) {
            $keys[] = self::sessionKey($this->tuurioAccount->issuer, $this->sid);
        }
        return $keys;
    }
    /**
     * Returns the lookup key of all sessions of a Tuurio account.
     *
     * @param TuurioAccountId $tuurioAccount Tenant domain and `sub`.
     *
     * @return string The key.
     */
    public static function accountKey(TuurioAccountId $tuurioAccount): string
    {
        return 'tuurio-id:sub:' . hash('sha256', $tuurioAccount->issuer->value . "\n" . $tuurioAccount->subject);
    }
    /**
     * Returns the lookup key of all sessions of a website account (ANF-KERN-132).
     *
     * @param AccountRef $account The website account, by pool and identifier.
     *
     * @return string The key.
     */
    public static function websiteAccountKey(AccountRef $account): string
    {
        return 'tuurio-id:account:' . hash('sha256', $account->pool . "\n" . $account->id);
    }
    /**
     * Returns the lookup key of one website session, the same across its renewals.
     *
     * @param string $lineage The session's lineage ({@see self::$lineage}).
     *
     * @return string The key.
     */
    public static function lineageKey(string $lineage): string
    {
        return 'tuurio-id:line:' . $lineage;
    }
    /**
     * Returns the lookup key of the sessions of a Tuurio session.
     *
     * @param Issuer $issuer The tenant domain.
     * @param string $sid    The Tuurio session.
     *
     * @return string The key.
     */
    public static function sessionKey(Issuer $issuer, string $sid): string
    {
        return 'tuurio-id:sid:' . hash('sha256', $issuer->value . "\n" . $sid);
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
        return StrictJson::encode(['f' => self::FORMAT, 'iss' => $this->tuurioAccount->issuer->value, 'sub' => $this->tuurioAccount->subject, 'sid' => $this->sid, 'authTime' => $this->authTime, 'startedAt' => $this->startedAt, 'lastActivity' => $this->lastActivity, 'lastCheck' => $this->lastCheck, 'checkStartedAt' => $this->checkStartedAt, 'idToken' => $this->idToken, 'tokenIssuedAt' => $this->tokenIssuedAt, 'lineage' => $this->lineage, 'setupId' => $this->setupId]);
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
            throw new InvalidInput('Session record has another format');
        }
        $sid = $record['sid'] ?? null;
        $checkStartedAt = $record['checkStartedAt'] ?? null;
        // Absent in records of a version before ANF-KERN-207 (6): such a record is read with none.
        $setupId = $record['setupId'] ?? null;
        if ($sid !== null && !is_string($sid) || $checkStartedAt !== null && !is_int($checkStartedAt) || $setupId !== null && (!is_string($setupId) || preg_match(CoreSettings::SETUP_ID_PATTERN, $setupId) !== 1)) {
            throw new InvalidInput('Session record has a value of the wrong type');
        }
        return new self(new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($record, 'iss')), StrictJson::requiredString($record, 'sub')), $sid, StrictJson::requiredInt($record, 'authTime'), StrictJson::requiredInt($record, 'startedAt'), StrictJson::requiredInt($record, 'lastActivity'), StrictJson::requiredInt($record, 'lastCheck'), $checkStartedAt, StrictJson::requiredString($record, 'idToken'), StrictJson::requiredInt($record, 'tokenIssuedAt'), StrictJson::requiredString($record, 'lineage'), $setupId);
    }
}

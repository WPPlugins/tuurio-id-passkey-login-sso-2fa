<?php

/**
 * One entry of the waiting room as it is stored.
 *
 * Use cases UC-10 step 5b, UC-11 step 3, UC-20 step 1. Requirements ANF-KERN-112 (one entry per Tuurio
 * account and pool, storing only issuer, subject, address at Tuurio, time and reason, scoped by pool
 * and area), ANF-KERN-139 (2) (an entry of an area), ANF-KERN-141 (2) (the pool).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\WaitingReason;
use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the entry and turns it into the stored text and back.
 *
 * Pool and area are the scope of the entry, not data about the person: the key is built from them
 * ({@see AccountKeys::person()}) and a decision needs them. A record in another format is
 * not valid.
 */
final class WaitingEntry
{
    /**
     * Version of the record's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the entry.
     *
     * @param TuurioAccountId $tuurioAccount The waiting Tuurio account.
     * @param string|null     $email         The address Tuurio reported as verified, or null.
     * @param int             $at            The time of the sign-in (UTC seconds).
     * @param WaitingReason   $reason        Why the sign-in waits.
     * @param string          $pool          The account pool of the sign-in.
     * @param string          $area          The area of the sign-in.
     * @param string|null     $entry         The entry point the sign-in began at, or null; a decision
     *                                       creates the account with its settings (ANF-KERN-144).
     */
    public function __construct(public readonly TuurioAccountId $tuurioAccount, public readonly ?string $email, public readonly int $at, public readonly WaitingReason $reason, public readonly string $pool, public readonly string $area, public readonly ?string $entry = null)
    {
    }
    /**
     * Returns the entry's key.
     *
     * @return string The key in {@see AccountKeys::WAITING}.
     */
    public function key(): string
    {
        return \TuurioId\Core\AccountLink\Internal\AccountKeys::person($this->tuurioAccount, $this->pool, $this->area);
    }
    /**
     * Returns the stored text.
     *
     * @return string JSON with exactly the fields the requirement allows.
     */
    public function encode(): string
    {
        $record = ['f' => self::FORMAT, 'iss' => $this->tuurioAccount->issuer->value, 'sub' => $this->tuurioAccount->subject, 'at' => $this->at, 'reason' => $this->reason->value, 'pool' => $this->pool, 'area' => $this->area];
        if ($this->email !== null) {
            $record['email'] = $this->email;
        }
        if ($this->entry !== null) {
            $record['entry'] = $this->entry;
        }
        return StrictJson::encode($record);
    }
    /**
     * Reads a stored text.
     *
     * @param string $stored The text.
     *
     * @return self The entry.
     *
     * An entry whose area has no form of an area identifier ({@see SettingsCatalog::AREA_PATTERN})
     * is no entry: the system binding names every area in that form, so such a record cannot come
     * from a sign-in, and a decision about it could not become a critical operation. It is skipped
     * like any unreadable record, as unreadable requests of the critical operations are.
     *
     * @throws InvalidInput If the text is no entry of this format.
     */
    public static function decode(string $stored): self
    {
        $record = StrictJson::decodeObject($stored);
        if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
            throw new InvalidInput('Waiting-room entry of another format');
        }
        if (preg_match(SettingsCatalog::AREA_PATTERN, StrictJson::requiredString($record, 'area')) !== 1) {
            throw new InvalidInput('Waiting-room entry without a valid area');
        }
        $reason = WaitingReason::tryFrom(StrictJson::requiredString($record, 'reason')) ?? throw new InvalidInput('Waiting-room entry with an unknown reason');
        // Entries written before entry points existed carry none and follow the area.
        $entry = StrictJson::optionalString($record, 'entry');
        if ($entry !== null && preg_match(EntryPointInfo::ID_PATTERN, $entry) !== 1) {
            throw new InvalidInput('Waiting-room entry with an invalid entry point');
        }
        return new self(new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($record, 'iss')), StrictJson::requiredString($record, 'sub')), StrictJson::optionalString($record, 'email'), StrictJson::requiredInt($record, 'at'), $reason, StrictJson::requiredString($record, 'pool'), StrictJson::requiredString($record, 'area'), $entry);
    }
}

<?php

/**
 * One entry of the core's log.
 *
 * Use cases UC-08, UC-10, UC-21, UC-22, UC-24, UC-26, UC-33 and UC-34. Requirements ANF-KERN-631 (time in
 * UTC, acting person, operation and account affected; no secrets or tokens; e-mail addresses only where
 * the operation needs them; IP addresses shortened; stored so that injected characters create no false
 * entries), ANF-KERN-119 (link events), ANF-KERN-128 (the previous address only for its period),
 * ANF-KERN-625 (an extract for the audit report) and ANF-KERN-633 (entries about a person can be found).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Holds the fields of an entry separately, so that no value can be read as another field or entry.
 *
 * The values are checked only for their form; what may go into them (no secrets, shortened IP
 * addresses) is the duty of the core that writes the entry.
 */
final class AuditEntry
{
    /**
     * Pattern of the name of an operation and of a detail.
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_.]{0,63}$/D';
    /**
     * Creates the entry after checking its form.
     *
     * @param int                   $at            The time in seconds since 1970 (UTC).
     * @param string                $action        The operation, for example `link.created`.
     * @param AccountRef|null       $actor         The acting website account, or null for the core
     *                                             itself or an unknown person.
     * @param AccountRef|null       $account       The website account affected, if any.
     * @param TuurioAccountId|null  $tuurioAccount The Tuurio account affected, if any.
     * @param string|null           $email         An e-mail address, only where the operation needs it.
     * @param string|null           $ip            The shortened IP address, if any.
     * @param array<string, string> $details       Further values by name, each at most 1,000 bytes;
     *                                             at most 32.
     * @param string|null           $id            The store's identifier; null for a new entry.
     *
     * @throws InvalidInput If a name does not match {@see self::NAME_PATTERN}, a value is too long or
     *                      there are too many details.
     */
    public function __construct(public readonly int $at, public readonly string $action, public readonly ?AccountRef $actor = null, public readonly ?AccountRef $account = null, public readonly ?TuurioAccountId $tuurioAccount = null, public readonly ?string $email = null, public readonly ?string $ip = null, public readonly array $details = [], public readonly ?string $id = null)
    {
        if (preg_match(self::NAME_PATTERN, $action) !== 1 || count($details) > 32) {
            throw new InvalidInput('The operation of a log entry is not a name, or it has too many details');
        }
        foreach ($details as $name => $value) {
            if (preg_match(self::NAME_PATTERN, $name) !== 1 || strlen($value) > 1000) {
                throw new InvalidInput('A detail of a log entry has no name or a value that is too long');
            }
        }
        if ($email !== null && strlen($email) > 254 || $ip !== null && strlen($ip) > 45) {
            throw new InvalidInput('The address of a log entry is too long');
        }
    }
    /**
     * Returns the same entry with the identifier the store gave it.
     *
     * @param string $id The identifier.
     *
     * @return self The entry.
     */
    public function withId(string $id): self
    {
        return new self($this->at, $this->action, $this->actor, $this->account, $this->tuurioAccount, $this->email, $this->ip, $this->details, $id);
    }
    /**
     * Returns the same entry without its e-mail address.
     *
     * @return self The entry.
     */
    public function withoutEmail(): self
    {
        return new self($this->at, $this->action, $this->actor, $this->account, $this->tuurioAccount, null, $this->ip, $this->details, $this->id);
    }
}

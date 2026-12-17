<?php

/**
 * What a change to a new client of the same tenant rests on, and what it holds back until the proof.
 *
 * Use case UC-01 error F8. Requirement ANF-KERN-749: (c) the run records at its start tenant domain,
 * identifier of the tenant, client ID and proof of the registration, and the takeover compares them
 * again under its lock; (d) the new access data stay only protected in the run until they are proven;
 * (e) the probe sign-in is redeemed once; the acting administrator stays the same website account
 * with the same account at Tuurio from the start to the takeover.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
/**
 * Part of a {@see GuidedRun} on a connected website; immutable.
 *
 * The basis is the state of the access data the change began on: tenant domain, identifier of the
 * tenant, client ID, the client ID of the proof of the registration and the identifier of the access
 * data (`setup_id`). Every takeover of access data, by hand or guided, writes a new identifier
 * (PG-05), so a change by hand while the run is open always shows. The held part names the new
 * client, its secret only in the form the binding protected it, Tuurio's proof of its registration,
 * and the `state` of the probe sign-in once it began.
 */
final class ClientChange
{
    /**
     * Creates the record.
     *
     * @param string               $issuer          The stored tenant domain at the start.
     * @param string               $tenantId        The kept identifier of the tenant (ANF-KERN-747).
     * @param string               $clientId        The client ID the website used at the start.
     * @param string|null          $registeredId    The client ID of the stored proof of the registration.
     * @param string               $setupId         The identifier of the access data at the start.
     * @param string               $pool            The pool of the acting administrator's account.
     * @param string               $account         The identifier of that account in its pool.
     * @param string               $tuurioSubject   The `sub` of the account at Tuurio it is linked with.
     * @param string               $target          The setup page the change goes on at.
     * @param string|null          $newClientId     The client ID of the new client, once created.
     * @param string|null          $protectedSecret Its secret in the form the binding protected it.
     * @param array<string, mixed> $registration    Tuurio's proof of the new client's registration, as
     *                                              {@see CoreSettings::REGISTRATION_FIELDS}.
     * @param string|null          $probeState      The `state` of the probe sign-in, once it began.
     */
    public function __construct(
        public readonly string $issuer,
        public readonly string $tenantId,
        public readonly string $clientId,
        public readonly ?string $registeredId,
        public readonly string $setupId,
        public readonly string $pool,
        public readonly string $account,
        public readonly string $tuurioSubject,
        public readonly string $target,
        public readonly ?string $newClientId = null,
        #[\SensitiveParameter]
        public readonly ?string $protectedSecret = null,
        public readonly array $registration = [],
        public readonly ?string $probeState = null
    )
    {
    }
    /**
     * Records the basis from the settings as stored.
     *
     * @param array<string, mixed> $stored        The settings as stored.
     * @param AccountRef           $account       The acting administrator's account.
     * @param string               $tuurioSubject The `sub` of the account at Tuurio it is linked with.
     * @param string               $target        The setup page the change goes on at.
     *
     * @return self|null The record, or null if the website is not connected with access data and a kept
     *                   identifier of the tenant.
     */
    public static function begin(array $stored, AccountRef $account, string $tuurioSubject, string $target): ?self
    {
        $connection = CoreSettings::connectionIn($stored);
        $tenantId = CoreSettings::tenantIdIn($stored);
        $setupId = CoreSettings::setupIdIn($stored);
        if ($connection === null || $tenantId === null || $setupId === null) {
            return null;
        }
        $registered = $stored[CoreSettings::REGISTERED_CLIENT_ID] ?? null;
        return new self($connection->issuer->value, $tenantId, $connection->clientId, is_string($registered) ? $registered : null, $setupId, $account->pool, $account->id, $tuurioSubject, $target);
    }
    /**
     * Tells whether the stored settings are still the basis of the change.
     *
     * The one comparison of "nothing changed meanwhile" for the takeover (ANF-KERN-749 (c),
     * ANF-KERN-136): tenant domain, identifier of the tenant, client ID, proof of the registration and
     * identifier of the access data.
     *
     * @param array<string, mixed> $stored The settings as stored now.
     *
     * @return bool True if all are the same.
     */
    public function stillBasisOf(array $stored): bool
    {
        $connection = CoreSettings::connectionIn($stored);
        $registered = $stored[CoreSettings::REGISTERED_CLIENT_ID] ?? null;
        return $connection !== null && CoreSettings::sameTenantIn($stored, $this->tenantId, Issuer::fromString($this->issuer)) && hash_equals($this->clientId, $connection->clientId) && (is_string($registered) ? $registered : null) === $this->registeredId && CoreSettings::setupIdIn($stored) === $this->setupId;
    }
    /**
     * Tells whether an account is the acting administrator of the change.
     *
     * @param AccountRef $account The account.
     *
     * @return bool True for the same pool and identifier.
     */
    public function actedBy(AccountRef $account): bool
    {
        return $account->pool === $this->pool && $account->id === $this->account;
    }
    /**
     * Returns the record with the created client held back.
     *
     * @param string               $clientId        The new client ID.
     * @param string               $protectedSecret Its secret, protected by the binding.
     * @param array<string, mixed> $registration    Tuurio's proof of its registration.
     *
     * @return self The record.
     */
    public function holding(
        string $clientId,
        #[\SensitiveParameter]
        string $protectedSecret,
        array $registration
    ): self
    {
        return new self($this->issuer, $this->tenantId, $this->clientId, $this->registeredId, $this->setupId, $this->pool, $this->account, $this->tuurioSubject, $this->target, $clientId, $protectedSecret, $registration, null);
    }
    /**
     * Returns the record with the `state` of the probe sign-in that began.
     *
     * @param string $state The `state` of the flow.
     *
     * @return self The record.
     */
    public function probing(string $state): self
    {
        return new self($this->issuer, $this->tenantId, $this->clientId, $this->registeredId, $this->setupId, $this->pool, $this->account, $this->tuurioSubject, $this->target, $this->newClientId, $this->protectedSecret, $this->registration, $state);
    }
    /**
     * Returns the record as values for the run's JSON.
     *
     * @return array<string, mixed> The values.
     */
    public function toArray(): array
    {
        return ['issuer' => $this->issuer, 'tenantId' => $this->tenantId, 'clientId' => $this->clientId, 'registeredId' => $this->registeredId, 'setupId' => $this->setupId, 'pool' => $this->pool, 'account' => $this->account, 'tuurioSubject' => $this->tuurioSubject, 'target' => $this->target, 'newClientId' => $this->newClientId, 'protectedSecret' => $this->protectedSecret, 'registration' => $this->registration, 'probeState' => $this->probeState];
    }
    /**
     * Reads the record from the run's JSON.
     *
     * @param mixed $values The values {@see self::toArray()} wrote.
     *
     * @return self The record.
     *
     * @throws InvalidInput If a value is missing or of the wrong type.
     */
    public static function fromArray(mixed $values): self
    {
        if (!is_array($values)) {
            throw new InvalidInput('change');
        }
        $text = static fn(string $name): string => is_string($values[$name] ?? null) && $values[$name] !== '' ? $values[$name] : throw new InvalidInput('A value of the change is missing');
        $maybe = static fn(string $name): ?string => is_string($values[$name] ?? null) && $values[$name] !== '' ? $values[$name] : null;
        $registration = $values['registration'] ?? [];
        if (!is_array($registration) || $registration !== [] && array_is_list($registration)) {
            throw new InvalidInput('registration');
        }
        /** @var array<string, mixed> $registration */
        return new self($text('issuer'), $text('tenantId'), $text('clientId'), $maybe('registeredId'), $text('setupId'), $text('pool'), $text('account'), $text('tuurioSubject'), $text('target'), $maybe('newClientId'), $maybe('protectedSecret'), $registration, $maybe('probeState'));
    }
}

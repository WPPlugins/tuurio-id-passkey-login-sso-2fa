<?php

/**
 * A run of the guided setup as the core keeps it on the server.
 *
 * Use case UC-01, step 3, error F5. Requirements ANF-KERN-602 (c) (the provisioning session and its
 * identifiers only briefly and only on the server), (d) (one fixed key per attempt), (f), (i) and
 * ANF-KERN-136 (every step belongs to exactly one run).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds what Tuurio named for one run and how far it is; immutable, every step stores a new one.
 *
 * It lives only in the short-lived store under {@see self::KEY}, for at most {@see self::SECONDS}
 * after its last step, and never reaches the browser, the log or a report. A damaged or older entry
 * reads as no run.
 */
final class GuidedRun
{
    /**
     * Store key of the one run of the installation.
     */
    public const KEY = 'tuurio-id:setup:guided';
    /**
     * How long a run waits for its next step: 30 minutes, Tuurio's time for a resumption
     * (`config/ProvisioningCliProperties.kt`).
     */
    public const SECONDS = 1800;
    /**
     * Version of the stored entry's format.
     */
    private const FORMAT = 1;
    /**
     * Creates a run.
     *
     * @param string      $handoffId       Tuurio's identifier of the run.
     * @param string      $deviceCode      The run's device code.
     * @param string      $browserUrl      The address Tuurio named for the confirmation in the browser.
     * @param positive-int $interval       Seconds Tuurio asks to wait between two polls.
     * @param string      $fingerprint     The fingerprint of the approved addresses.
     * @param string      $key             The fixed key of this attempt against double execution.
     * @param string      $projectName     The website's name sent with the creation.
     * @param string|null $session         The provisioning session once Tuurio gave it.
     * @param string|null $issuer          The tenant domain Tuurio named with the session.
     * @param string|null $adminUrl        The address of the tenant's administration Tuurio named.
     * @param string|null $plan            The name of the tenant's plan Tuurio named.
     * @param string|null $commandId       The write command awaiting confirmation, if any.
     * @param string|null $confirmationUrl The address of its confirmation on the tenant.
     * @param string|null $approval        The proof of the confirmed write, once Tuurio named it.
     * @param int|null    $validUntil      Until when the current step of the run holds, as Unix time:
     *                                     the earlier of Tuurio's deadline for it and the end of the
     *                                     run in the store; null for a run stored without it.
     * @param string|null $tenantId        The identifier of the tenant Tuurio named with the session
     *                                     (ANF-KERN-747); null before the session or if Tuurio named
     *                                     none of its form.
     * @param ClientChange|null $change    On a connected website: what the change to a new client of
     *                                     the same tenant rests on and holds back (ANF-KERN-749); null
     *                                     for the first setup.
     */
    public function __construct(public readonly string $handoffId, public readonly string $deviceCode, public readonly string $browserUrl, public readonly int $interval, public readonly string $fingerprint, public readonly string $key, public readonly string $projectName, public readonly ?string $session = null, public readonly ?string $issuer = null, public readonly ?string $adminUrl = null, public readonly ?string $plan = null, public readonly ?string $commandId = null, public readonly ?string $confirmationUrl = null, public readonly ?string $approval = null, public readonly ?int $validUntil = null, public readonly ?string $tenantId = null, public readonly ?\TuurioId\Core\Settings\Internal\ClientChange $change = null)
    {
    }
    /**
     * Returns the run with the provisioning session Tuurio gave.
     *
     * @param string      $session  The provisioning session.
     * @param string      $issuer   The tenant domain.
     * @param string|null $adminUrl The address of the tenant's administration, if usable.
     * @param string|null $plan     The plan's name, if usable.
     * @param string|null $tenantId The identifier of the tenant, if usable.
     *
     * @return self The new run.
     */
    public function withSession(
        #[\SensitiveParameter]
        string $session,
        string $issuer,
        ?string $adminUrl,
        ?string $plan,
        ?string $tenantId = null
    ): self
    {
        return new self($this->handoffId, $this->deviceCode, $this->browserUrl, $this->interval, $this->fingerprint, $this->key, $this->projectName, $session, $issuer, $adminUrl, $plan, null, null, null, $this->validUntil, $tenantId, $this->change);
    }
    /**
     * Returns the run waiting for the confirmation of a write.
     *
     * @param string $commandId       The write command.
     * @param string $confirmationUrl The address of its confirmation.
     *
     * @return self The new run.
     */
    public function awaitingConfirmation(string $commandId, string $confirmationUrl): self
    {
        return new self($this->handoffId, $this->deviceCode, $this->browserUrl, $this->interval, $this->fingerprint, $this->key, $this->projectName, $this->session, $this->issuer, $this->adminUrl, $this->plan, $commandId, $confirmationUrl, null, $this->validUntil, $this->tenantId, $this->change);
    }
    /**
     * Returns the run with the proof of the confirmed write.
     *
     * @param string $approval The proof.
     *
     * @return self The new run.
     */
    public function withApproval(
        #[\SensitiveParameter]
        string $approval
    ): self
    {
        return new self($this->handoffId, $this->deviceCode, $this->browserUrl, $this->interval, $this->fingerprint, $this->key, $this->projectName, $this->session, $this->issuer, $this->adminUrl, $this->plan, $this->commandId, $this->confirmationUrl, $approval, $this->validUntil, $this->tenantId, $this->change);
    }
    /**
     * Returns the run with a new end of its current step.
     *
     * @param int $validUntil Until when the step holds, as Unix time.
     *
     * @return self The run.
     */
    public function until(int $validUntil): self
    {
        return new self($this->handoffId, $this->deviceCode, $this->browserUrl, $this->interval, $this->fingerprint, $this->key, $this->projectName, $this->session, $this->issuer, $this->adminUrl, $this->plan, $this->commandId, $this->confirmationUrl, $this->approval, $validUntil, $this->tenantId, $this->change);
    }
    /**
     * Returns the run with another record of the change to a new client.
     *
     * @param ClientChange $change The record (ANF-KERN-749).
     *
     * @return self The changed run.
     */
    public function withChange(\TuurioId\Core\Settings\Internal\ClientChange $change): self
    {
        return new self($this->handoffId, $this->deviceCode, $this->browserUrl, $this->interval, $this->fingerprint, $this->key, $this->projectName, $this->session, $this->issuer, $this->adminUrl, $this->plan, $this->commandId, $this->confirmationUrl, $this->approval, $this->validUntil, $this->tenantId, $change);
    }
    /**
     * Encodes the run for the store.
     *
     * @return string The JSON text.
     */
    public function encode(): string
    {
        return StrictJson::encode(['format' => self::FORMAT, 'handoffId' => $this->handoffId, 'deviceCode' => $this->deviceCode, 'browserUrl' => $this->browserUrl, 'interval' => $this->interval, 'fingerprint' => $this->fingerprint, 'key' => $this->key, 'projectName' => $this->projectName, 'session' => $this->session, 'issuer' => $this->issuer, 'adminUrl' => $this->adminUrl, 'plan' => $this->plan, 'commandId' => $this->commandId, 'confirmationUrl' => $this->confirmationUrl, 'approval' => $this->approval, 'validUntil' => $this->validUntil, 'tenantId' => $this->tenantId, 'change' => $this->change?->toArray()]);
    }
    /**
     * Decodes a stored run.
     *
     * @param string $stored The stored text.
     *
     * @return self|null The run, or null if the entry is damaged or of another format.
     */
    public static function decode(string $stored): ?self
    {
        try {
            $record = StrictJson::decodeObject($stored);
            if (($record['format'] ?? null) !== self::FORMAT) {
                return null;
            }
            $text = static fn(string $name): string => is_string($record[$name] ?? null) && $record[$name] !== '' ? $record[$name] : throw new InvalidInput($name);
            $maybe = static fn(string $name): ?string => is_string($record[$name] ?? null) && $record[$name] !== '' ? $record[$name] : null;
            $interval = $record['interval'] ?? null;
            $validUntil = $record['validUntil'] ?? null;
            if (!is_int($interval) || $interval < 1 || $validUntil !== null && !is_int($validUntil)) {
                return null;
            }
            return new self($text('handoffId'), $text('deviceCode'), $text('browserUrl'), $interval, $text('fingerprint'), $text('key'), $text('projectName'), $maybe('session'), $maybe('issuer'), $maybe('adminUrl'), $maybe('plan'), $maybe('commandId'), $maybe('confirmationUrl'), $maybe('approval'), $validUntil, $maybe('tenantId'), ($record['change'] ?? null) === null ? null : \TuurioId\Core\Settings\Internal\ClientChange::fromArray($record['change']));
        } catch (InvalidInput) {
            return null;
        }
    }
}

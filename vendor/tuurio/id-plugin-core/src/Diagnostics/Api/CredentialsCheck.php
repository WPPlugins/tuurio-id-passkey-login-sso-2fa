<?php

/**
 * Check D12 of the diagnosis: Tuurio accepts the website's access data.
 *
 * Use cases UC-03 (D12, step 5) and UC-06 (scope). Requirements ANF-KERN-621 D12, ANF-KERN-623 (once a
 * day without the diagnosis; accepted, rejected or not checked with the error code, checked again at
 * the next interval; a stored secret that cannot be decrypted is shown as its own reason without a
 * request, with the next step "enter the secret again") and ANF-KERN-505 (rejected access data are a
 * disruption).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\CredentialProbe;
use TuurioId\Core\Oidc\Api\CredentialProbeResult;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Asks Tuurio only from {@see self::probeNow()}, which the periodic check calls once a day; the
 * diagnosis shows the stored outcome of that probe, because every probe stands in Tuurio's audit log.
 * Whether the stored secret can be decrypted is read on every run and needs no request.
 */
final class CredentialsCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D12';
    /**
     * Collection and key of the durable store with the last outcome.
     */
    public const COLLECTION = 'diagnosis';
    /**
     * Key of the last outcome in {@see self::COLLECTION}.
     */
    public const KEY = 'credentials';
    /**
     * Creates the check.
     *
     * @param CoreSettings       $settings The connection.
     * @param ClientSecretSource $secrets  The stored secret.
     * @param CredentialProbe    $probe    The probe at Tuurio.
     * @param SiteContext        $site     The website's return address.
     * @param DurableStore       $durable  Holds the last outcome.
     * @param Clock              $clock    The current time.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly ClientSecretSource $secrets, private readonly CredentialProbe $probe, private readonly SiteContext $site, private readonly DurableStore $durable, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::CHECK];
    }
    /**
     * {@inheritDoc}
     */
    public function results(): array
    {
        $now = $this->clock->now();
        $connection = $this->settings->connection();
        if ($connection === null || !$this->settings->clientSecretStored()) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisNotConnected, [], $now, 'settings of the website')];
        }
        try {
            $this->secrets->clientSecret();
        } catch (\RuntimeException) {
            return [self::result(new CredentialProbeResult(CredentialProbeResult::SECRET_UNREADABLE, null), $now)];
        }
        $stored = $this->stored();
        if ($stored === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisCredentialsNotChecked, ['checked' => 'not yet'], $now, 'check at the token endpoint')];
        }
        return [self::result($stored[0], $stored[1])];
    }
    /**
     * Probes the access data at Tuurio now and stores the outcome.
     *
     * @return DiagnosisResult|null The result, or null if the website is not connected or holds no
     *                              secret, so that nothing was checked.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function probeNow(): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $connection = $this->settings->connection();
        if ($connection === null) {
            return null;
        }
        $outcome = $this->probe->probe($connection, $this->site->currentSite()->callbackUrl);
        if ($outcome->outcome === CredentialProbeResult::NO_SECRET) {
            return null;
        }
        $now = $this->clock->now();
        $record = ['outcome' => $outcome->outcome, 'at' => $now];
        if ($outcome->error !== null) {
            $record['error'] = $outcome->error;
        }
        $this->durable->put(self::COLLECTION, self::KEY, StrictJson::encode($record), null);
        return self::result($outcome, $now);
    }
    /**
     * Probes the access data at Tuurio once, while D12 has never stored a result.
     *
     * Use case UC-01 step 9 (ANF-KERN-637 (c)): the short check at the end of the setup shows whether
     * the connection works; without a first probe a website set up a minute ago would show "could not
     * be checked" until the first periodic run. A stored result is never replaced here.
     *
     * @return DiagnosisResult|null The result of the probe, or null if a result was already stored or
     *                              nothing was checked ({@see self::probeNow()}).
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function probeIfNeverChecked(): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        return $this->stored() === null ? $this->probeNow() : null;
    }
    /**
     * Tells which disruption a result of D12 shows.
     *
     * @param DiagnosisResult $result The result of D12.
     *
     * @return Incident|null Rejected access data, an unreadable secret, or null.
     */
    public static function incidentOf(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $result): ?\TuurioId\Core\Diagnostics\Api\Incident
    {
        return match ($result->message) {
            UserMessage::DiagnosisCredentialsRejected => \TuurioId\Core\Diagnostics\Api\Incident::CredentialsRejected,
            UserMessage::DiagnosisSecretUnreadable => \TuurioId\Core\Diagnostics\Api\Incident::SecretUnreadable,
            default => null,
        };
    }
    /**
     * Reads the last stored outcome.
     *
     * @return array{CredentialProbeResult, int}|null The outcome and its time, or null if none is
     *                                                stored or it cannot be read.
     */
    private function stored(): ?array
    {
        $entry = $this->durable->get(self::COLLECTION, self::KEY);
        if ($entry === null) {
            return null;
        }
        try {
            $value = StrictJson::decodeObject($entry->value);
            return [new CredentialProbeResult(StrictJson::requiredString($value, 'outcome'), StrictJson::optionalString($value, 'error')), StrictJson::requiredInt($value, 'at')];
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Turns an outcome into the result of D12.
     *
     * @param CredentialProbeResult $outcome The outcome.
     * @param int                   $at      When it was found.
     *
     * @return DiagnosisResult The result.
     */
    private static function result(CredentialProbeResult $outcome, int $at): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        [$status, $message] = match ($outcome->outcome) {
            CredentialProbeResult::ACCEPTED => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisCredentialsAccepted],
            CredentialProbeResult::REJECTED => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisCredentialsRejected],
            CredentialProbeResult::SECRET_UNREADABLE => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisSecretUnreadable],
            default => [\TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisCredentialsNotChecked],
        };
        $details = ['outcome' => $outcome->outcome];
        if ($outcome->error !== null) {
            $details['error_code'] = $outcome->error;
        }
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, $status, $message, $details, $at, $outcome->outcome === CredentialProbeResult::SECRET_UNREADABLE ? 'stored secret of the website' : 'check at the token endpoint');
    }
}

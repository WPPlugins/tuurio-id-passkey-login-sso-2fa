<?php

/**
 * Checks D1 and D2 of the diagnosis: the tenant's discovery with its issuer, and its key set.
 *
 * Use case UC-03 (D1, D2, error F1) and UC-30 (step 2). Requirements ANF-KERN-621 D1 and D2 and
 * ANF-KERN-623 (they also run without the diagnosis); the same check as the setup's
 * and every sign-in's.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Loads discovery and key set afresh with the check of the connection the setup uses
 * ({@see ProviderDirectory::check()}), so the diagnosis judges them by the rules of every sign-in.
 *
 * If Tuurio cannot be reached, D1 says so as its result (UC-03, F1) and D2 is not checked.
 */
final class ConnectionChecks implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check of the discovery.
     */
    public const DISCOVERY = 'D1';
    /**
     * Identifier of the check of the key set.
     */
    public const KEY_SET = 'D2';
    /**
     * Creates the checks.
     *
     * @param CoreSettings      $settings The configured connection.
     * @param ProviderDirectory $provider The check of the connection.
     * @param Clock             $clock    The current time.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly ProviderDirectory $provider, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::DISCOVERY, self::KEY_SET];
    }
    /**
     * {@inheritDoc}
     *
     * @return array{DiagnosisResult, DiagnosisResult} D1 and D2.
     */
    public function results(): array
    {
        $now = $this->clock->now();
        $connection = $this->settings->connection();
        if ($connection === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::DISCOVERY, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisNotConnected, [], $now, 'settings of the website'), new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::KEY_SET, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisNotConnected, [], $now, 'settings of the website')];
        }
        $check = $this->provider->check($connection->issuer);
        $source = $connection->issuer->value . '/.well-known/openid-configuration';
        $kind = $check->failureKind->value ?? '';
        $discovery = $check->reachable && $check->tenantMatches === \true ? new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::DISCOVERY, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisDiscoveryOk, ['tenant_domain' => $connection->issuer->value], $now, $source) : new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::DISCOVERY, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisDiscoveryFailed, ['tenant_domain' => $connection->issuer->value, 'failure' => (string) $check->failure?->value, 'kind' => $kind], $now, $source);
        $keys = match ($check->signingKey) {
            \true => new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::KEY_SET, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisKeysOk, [], $now, 'key set of the tenant'),
            \false => new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::KEY_SET, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisKeysFailed, ['kind' => $kind], $now, 'key set of the tenant'),
            null => new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::KEY_SET, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisKeysNotChecked, [], $now, 'key set of the tenant'),
        };
        return [$discovery, $keys];
    }
    /**
     * Tells which disruption a failed D1 shows.
     *
     * @param DiagnosisResult $discovery The result of D1.
     *
     * @return Incident|null Tuurio unreachable, the discovery unusable, or null if D1 passed or the
     *                       website is not connected.
     */
    public static function incidentOf(\TuurioId\Core\Diagnostics\Api\DiagnosisResult $discovery): ?\TuurioId\Core\Diagnostics\Api\Incident
    {
        if ($discovery->status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error || $discovery->message !== UserMessage::DiagnosisDiscoveryFailed) {
            return null;
        }
        return ($discovery->details['kind'] ?? null) === FailureKind::Unreachable->value ? \TuurioId\Core\Diagnostics\Api\Incident::TuurioUnreachable : \TuurioId\Core\Diagnostics\Api\Incident::DiscoveryUnusable;
    }
}

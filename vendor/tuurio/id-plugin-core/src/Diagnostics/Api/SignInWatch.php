<?php

/**
 * Watches the log of the sign-in: counts refusals by reason and reports the disruptions they show.
 *
 * Use cases UC-12 (errors F1 to F10), UC-31 (steps 1 to 3), UC-32 (step 4, error F1) and UC-03
 * (trigger, D7). Requirements ANF-KERN-510 (refused sign-ins counted per reason; an accumulation of a
 * reason that concerns every user falls under ANF-KERN-505), ANF-KERN-506 (`access_denied` informs the
 * administrators), ANF-KERN-509 (a key that keeps not fitting after the reload informs them) and
 * ANF-KERN-505 (`invalid_client` and an unreachable Tuurio are disruptions; a completed sign-in shows
 * that those of the sign-in have ended).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\AbstractLogger;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * A PSR-3 log that the system binding gives to the sign-in modules in place of its own log.
 *
 * Every entry goes on to the binding's log unchanged. The watch reads only the entries the sign-in
 * writes for a failed flow (`tuurio-id.sign-in.failed`), a refused verified sign-in
 * (`tuurio-id.sign-in.refused`) and a completed one (`tuurio-id.sign-in.completed`); these names and
 * their fields are part of the documented log (ANF-KERN-631), so the watch needs no hook in the
 * sign-in itself. Whatever goes wrong while it counts or reports is dropped: the sign-in never depends
 * on it.
 *
 * Example, where the binding wires the core:
 *
 * ```php
 * $watch = new SignInWatch($logger, new RefusalCounts($shortLivedStore), $incidentNotices);
 * $signIn = new SignIn($settings, $flows, $websiteSessions, $links, ..., $clock, $watch, $ownAdminLink);
 * ```
 */
final class SignInWatch extends AbstractLogger
{
    /**
     * Reasons of a failed flow that mean the key of an ID token does not fit the key set, after the
     * reload the key set allows (ANF-KERN-509).
     */
    public const KEY_MISMATCH_REASONS = ['Token names a key ID the key set does not contain', 'Token algorithm differs from the algorithm of its key'];
    /**
     * Reasons of a refused verified sign-in, by the words they begin with, and the counted reason.
     */
    private const REFUSALS = ['Tuurio account is not linked' => 'not_linked', 'website account missing or locked' => 'account_unusable', 'connection changed' => 'connection_changed'];
    /**
     * The binding's log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $inner;
    /**
     * Creates the watch.
     *
     * @param LoggerInterface $inner     The binding's log.
     * @param RefusalCounts   $counts    The counters of refusals.
     * @param IncidentNotices $incidents The notices of disruptions; they log to the binding's log, not
     *                                   to this watch.
     */
    public function __construct(LoggerInterface $inner, private readonly \TuurioId\Core\Diagnostics\Api\RefusalCounts $counts, private readonly \TuurioId\Core\Diagnostics\Api\IncidentNotices $incidents)
    {
        $this->inner = GuardedLogger::around($inner);
    }
    /**
     * Passes an entry on and reads it.
     *
     * @param mixed                   $level   The level.
     * @param string|\Stringable      $message The message.
     * @param array<array-key, mixed> $context The context.
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->inner->log($level, $message, $context);
        try {
            match ((string) $message) {
                'tuurio-id.sign-in.failed' => $this->failed($context),
                'tuurio-id.sign-in.refused' => $this->counts->count(self::refusal($context['reason'] ?? null)),
                'tuurio-id.sign-in.completed' => $this->completed(),
                default => null,
            };
        } catch (\Throwable $failure) {
            $this->inner->warning('tuurio-id.sign-in-watch.failed', ['failure' => $failure::class]);
        }
    }
    /**
     * Counts a failed flow and reports what it shows.
     *
     * @param array<array-key, mixed> $context The entry's context: `kind`, `reason`, `error`.
     */
    private function failed(array $context): void
    {
        $kind = is_string($context['kind'] ?? null) ? $context['kind'] : 'other';
        $error = $context['error'] ?? null;
        $reason = $context['reason'] ?? null;
        if ($kind === 'misconfigured' && $error === OidcFailure::SCOPE_REFUSED) {
            $this->counts->count('misconfigured');
            $this->inner->warning('tuurio-id.sign-in.scope-refused', ['next_step' => 'check the permissions openid, email and profile of the client of this website in the administration of the tenant at Tuurio']);
            $this->incidents->report(\TuurioId\Core\Diagnostics\Api\Incident::ScopeRefused);
            return;
        }
        if ($kind === 'misconfigured' && $error === 'invalid_client') {
            $this->counts->count('credentials_rejected');
            $this->incidents->report(\TuurioId\Core\Diagnostics\Api\Incident::CredentialsRejected);
            return;
        }
        if ($kind === 'rejected' && in_array($reason, self::KEY_MISMATCH_REASONS, \true)) {
            $this->counts->count('rejected');
            if ($this->counts->count('key_mismatch') >= \TuurioId\Core\Diagnostics\Api\RefusalCounts::KEY_MISMATCH_REPEATS) {
                $this->incidents->report(\TuurioId\Core\Diagnostics\Api\Incident::KeyMismatch);
            }
            return;
        }
        $count = $this->counts->count($kind);
        if ($kind === 'access_denied') {
            $this->incidents->report(\TuurioId\Core\Diagnostics\Api\Incident::UserLimit);
        } elseif ($kind === 'unreachable' && $count >= \TuurioId\Core\Diagnostics\Api\RefusalCounts::ACCUMULATION) {
            $this->incidents->report(\TuurioId\Core\Diagnostics\Api\Incident::TuurioUnreachable);
        }
    }
    /**
     * Ends the disruptions a completed sign-in proves to be over: Tuurio answered, accepted the access
     * data, the scopes and the code, and the key fitted. The user limit is not among them, because a person
     * Tuurio already counts still signs in while the limit stops new ones
     * ({@see IncidentNotices::resolveUnseen()}).
     */
    private function completed(): void
    {
        foreach ([\TuurioId\Core\Diagnostics\Api\Incident::TuurioUnreachable, \TuurioId\Core\Diagnostics\Api\Incident::CredentialsRejected, \TuurioId\Core\Diagnostics\Api\Incident::KeyMismatch, \TuurioId\Core\Diagnostics\Api\Incident::ScopeRefused] as $incident) {
            $this->incidents->resolve($incident);
        }
    }
    /**
     * Returns the counted reason of a refused verified sign-in.
     *
     * @param mixed $reason The logged reason.
     *
     * @return string A reason of {@see RefusalCounts::REASONS}.
     */
    private static function refusal(mixed $reason): string
    {
        if (is_string($reason)) {
            foreach (self::REFUSALS as $begin => $counted) {
                if (str_starts_with($reason, $begin)) {
                    return $counted;
                }
            }
        }
        return 'other';
    }
}

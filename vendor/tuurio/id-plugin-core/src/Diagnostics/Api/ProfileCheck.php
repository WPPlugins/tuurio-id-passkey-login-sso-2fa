<?php

/**
 * The diagnosis's view of whether Tuurio refuses `profile`.
 *
 * Use cases UC-03 (step 3) and UC-10 (step 5a). Requirement ANF-KERN-143 (3) (a hint in the diagnosis
 * with the instruction to switch on `profile` for the client of this website at Tuurio, until a
 * sign-in with `profile` succeeds).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the state of {@see ProfileNotices}: none is in order, an open one is a hint, because
 * sign-ins work and only the names of new accounts are missing.
 */
final class ProfileCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'profile';
    /**
     * Creates the check.
     *
     * @param ProfileNotices $profile The state of `profile`.
     * @param Clock          $clock   The clock.
     */
    public function __construct(private readonly \TuurioId\Core\Diagnostics\Api\ProfileNotices $profile, private readonly Clock $clock)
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
     *
     * @return non-empty-list<DiagnosisResult> The one result: in order, or a hint since when.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function results(): array
    {
        $state = $this->profile->missing();
        if ($state === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisProfileOk, [], $this->clock->now(), 'refusals of the permission profile')];
        }
        $details = ['missing_since' => gmdate('Y-m-d\TH:i:s\Z', $state->since)];
        if ($state->mailedAt !== null) {
            $details['last_mail'] = gmdate('Y-m-d\TH:i:s\Z', $state->mailedAt);
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisProfileMissing, $details, $this->clock->now(), 'refusals of the permission profile')];
    }
}

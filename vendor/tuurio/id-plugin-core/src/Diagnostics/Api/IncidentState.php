<?php

/**
 * What is stored about an open disruption.
 *
 * Use cases UC-30 (step 4) and UC-03 (step 5). Requirement ANF-KERN-505 (one e-mail per disruption,
 * at most one reminder, an all-clear after it ends; if the website cannot send e-mails, the
 * diagnosis shows the disruption).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds since when a disruption lasts and which e-mails about it were sent.
 */
final class IncidentState
{
    /**
     * Version of the stored form.
     */
    private const FORMAT = 1;
    /**
     * Creates the state.
     *
     * @param Incident $incident   The disruption.
     * @param int      $since      Unix time it was first found.
     * @param int|null $mailedAt   Unix time the first e-mail reached at least one administrator; null
     *                             if none did yet.
     * @param bool     $reminded   True once the reminder was sent.
     * @param bool     $mailFailed True if the last attempt to send the first e-mail reached nobody.
     * @param int      $attemptAt  Unix time of the last attempt to send the first e-mail.
     */
    public function __construct(public readonly \TuurioId\Core\Diagnostics\Api\Incident $incident, public readonly int $since, public readonly ?int $mailedAt, public readonly bool $reminded, public readonly bool $mailFailed, public readonly int $attemptAt)
    {
    }
    /**
     * Reads a stored state.
     *
     * @param Incident $incident The disruption the entry belongs to.
     * @param string   $stored   The stored value.
     *
     * @return self The state.
     *
     * @throws InvalidInput If the value is not a state of this form.
     */
    public static function decode(\TuurioId\Core\Diagnostics\Api\Incident $incident, string $stored): self
    {
        $value = StrictJson::decodeObject($stored);
        if (StrictJson::requiredInt($value, 'f') !== self::FORMAT) {
            throw new InvalidInput('The stored disruption has another format');
        }
        return new self($incident, StrictJson::requiredInt($value, 'since'), StrictJson::optionalInt($value, 'mailedAt'), StrictJson::optionalBool($value, 'reminded') ?? \false, StrictJson::optionalBool($value, 'mailFailed') ?? \false, StrictJson::requiredInt($value, 'attemptAt'));
    }
    /**
     * Returns the value to store.
     *
     * @return string The state as a JSON object.
     */
    public function encode(): string
    {
        $record = ['f' => self::FORMAT, 'since' => $this->since, 'reminded' => $this->reminded, 'mailFailed' => $this->mailFailed, 'attemptAt' => $this->attemptAt];
        if ($this->mailedAt !== null) {
            $record['mailedAt'] = $this->mailedAt;
        }
        return StrictJson::encode($record);
    }
    /**
     * Returns the state after an attempt to send the first e-mail.
     *
     * @param int  $at      Unix time of the attempt.
     * @param bool $reached True if the e-mail reached at least one administrator.
     *
     * @return self The new state.
     */
    public function afterFirstMail(int $at, bool $reached): self
    {
        return new self($this->incident, $this->since, $reached ? $at : null, $this->reminded, !$reached, $at);
    }
    /**
     * Returns the state with the reminder noted.
     *
     * @return self The new state.
     */
    public function withReminder(): self
    {
        return new self($this->incident, $this->since, $this->mailedAt, \true, $this->mailFailed, $this->attemptAt);
    }
}

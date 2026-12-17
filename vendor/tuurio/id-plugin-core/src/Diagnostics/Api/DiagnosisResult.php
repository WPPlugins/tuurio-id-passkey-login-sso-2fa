<?php

/**
 * The result of one check of the diagnosis.
 *
 * Use case UC-03, steps 2 and 3. Requirements ANF-KERN-621 (per check a state and one sentence on
 * cause and next step; details with measured value, time and source can be opened), ANF-KERN-638 (a)
 * (which result is an urgent point; every check says itself whether its hint is urgent) and
 * ANF-KERN-703 (a sentence about the host system is the binding's own).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds what the system binding shows for one check.
 *
 * The sentence is either the core's ({@see self::$message}) or, for a check of the binding
 * ({@see HostDiagnosisCheck}), the key of the binding's own translated sentence
 * ({@see self::$hostMessageKey}), never both. The binding's page shows the one that is set.
 *
 * Whether the result is an urgent point is decided here and nowhere else ({@see self::urgent()}): the
 * state decides it for an error and for a check that could not run, and the check that creates a hint
 * says for that hint whether it is urgent ({@see self::$urgentHint}). No list elsewhere names urgent
 * hints, so a page, the start page and the notices cannot disagree about one.
 *
 * Whether the result is open is decided here too ({@see self::open()}): a check that runs only when
 * the operator switches it on, and is not switched on, is not open. It is still no result "in order".
 */
final class DiagnosisResult
{
    /**
     * Pattern of the identifier of a check of the binding, for example `WP-202`: capital letters
     * and digits around a hyphen, so it never equals an identifier of the core (`D1`, `clock`).
     */
    public const HOST_CHECK_PATTERN = '/^[A-Z][A-Z0-9]{0,15}-[A-Z0-9][A-Z0-9-]{0,31}$/D';
    /**
     * The checks that prove the connection to Tuurio: reachable tenant (D1), its keys (D2), its
     * certificate (D3), the registered addresses (D11) and the access data (D12). One of them that
     * could not run is an urgent point, because nobody then knows whether the sign-in works
     * (ANF-KERN-638 (a)).
     */
    public const CONNECTION = ['D1', 'D2', 'D3', 'D11', 'D12'];
    /**
     * Creates the result.
     *
     * @param string                                $check          The check's identifier, for
     *                                                              example `D5` or `WP-202`.
     * @param DiagnosisStatus                       $status         The state.
     * @param UserMessage|null                      $message        The core's sentence on cause and
     *                                                              next step; null for a check of
     *                                                              the binding.
     * @param array<string,int|string|list<string>> $details        Measured values by name; never a
     *                                                              secret or a person's address.
     * @param int                                   $checkedAt      Unix time of the check.
     * @param string                                $source         Where the values come from.
     * @param list<string>                          $values         Values of the placeholders of the
     *                                                              message that have no fixed value,
     *                                                              in their order; for a sentence of
     *                                                              the binding all its values.
     * @param string|null                           $hostMessageKey For a check of the binding: the key
     *                                                              of its translated sentence, of the
     *                                                              form of {@see ResidualRisk::HOST_KEY_PATTERN}.
     * @param bool                                  $urgentHint     For a hint: whether its check marks
     *                                                              it as urgent, that is, without
     *                                                              action the sign-in fails soon or a
     *                                                              protection of the sign-in no longer
     *                                                              holds. False for every other state.
     * @param bool                                  $notSwitchedOn  For a check that could not run:
     *                                                              whether it runs only when the
     *                                                              operator switches it on and is not
     *                                                              switched on. False for every other
     *                                                              state.
     *
     * @throws InvalidInput If the result has no sentence, or one of the core and one of the binding,
     *                      or the key or the identifier of a check of the binding has another form,
     *                      or a result that is no hint is marked as an urgent hint, or a result of a
     *                      check that ran is marked as not switched on.
     */
    public function __construct(public readonly string $check, public readonly \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status, public readonly ?UserMessage $message, public readonly array $details, public readonly int $checkedAt, public readonly string $source, public readonly array $values = [], public readonly ?string $hostMessageKey = null, public readonly bool $urgentHint = \false, public readonly bool $notSwitchedOn = \false)
    {
        if (($message === null) === ($hostMessageKey === null)) {
            throw new InvalidInput('A result of the diagnosis has its sentence either from the core or from the binding');
        }
        if ($hostMessageKey !== null && (preg_match(\TuurioId\Core\Diagnostics\Api\ResidualRisk::HOST_KEY_PATTERN, $hostMessageKey) !== 1 || preg_match(self::HOST_CHECK_PATTERN, $check) !== 1)) {
            throw new InvalidInput('A result of a check of the binding has a key or an identifier of another form');
        }
        if ($urgentHint && $status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint) {
            throw new InvalidInput('Only a hint can be marked as an urgent hint; the state decides for every other result');
        }
        if ($notSwitchedOn && $status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked) {
            throw new InvalidInput('Only a check that could not run can be marked as not switched on');
        }
    }
    /**
     * Tells whether the result is open, that is, belongs to what the start page lists and keeps the
     * pages from saying that everything is in order (ANF-KERN-638 (b), ANF-KERN-746 (f)).
     *
     * A result in order is not open. A check that runs only when the operator switches it on, and is
     * not switched on, is not open either: the diagnosis shows it with its reason. Every other result
     * is open, a check that could not run included.
     *
     * @return bool True if the result is open.
     */
    public function open(): bool
    {
        return $this->status !== \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok && !$this->notSwitchedOn;
    }
    /**
     * Tells whether the result is an urgent point (ANF-KERN-638 (a)).
     *
     * An error always is. A hint is if its check marked it. A check that could not run is if it is
     * one of {@see self::CONNECTION}; any other check that could not run is open but not urgent, and
     * neither counts as in order. A result in order never is.
     *
     * @return bool True if the result belongs to the points that need the administrator now.
     */
    public function urgent(): bool
    {
        return match ($this->status) {
            \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok => \false,
            \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint => $this->urgentHint,
            \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error => \true,
            \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked => in_array($this->check, self::CONNECTION, \true),
        };
    }
    /**
     * Returns the values of all placeholders of the message, in their order.
     *
     * Placeholders with a fixed value ({@see \TuurioId\Core\Shared\Api\MessagePlaceholder::fixedValue()})
     * get it; the others take the given values in their order. The name of the sign-in service has no
     * fixed value: a message with it and without given values returns an empty list, and the binding
     * fills it as on every page. A sentence of the binding gets exactly the given values.
     *
     * @return list<string> The values.
     */
    public function parameters(): array
    {
        if ($this->message === null) {
            return $this->values;
        }
        $values = $this->values;
        $parameters = [];
        foreach ($this->message->placeholders() as $placeholder) {
            $fixed = $placeholder->fixedValue();
            if ($fixed === null && $values === []) {
                return [];
            }
            $parameters[] = $fixed ?? (string) array_shift($values);
        }
        return $parameters;
    }
    /**
     * Returns the key of the sentence, the core's or the binding's.
     *
     * @return string The value of {@see self::$message}, or {@see self::$hostMessageKey}.
     */
    public function messageKey(): string
    {
        return $this->message->value ?? (string) $this->hostMessageKey;
    }
}

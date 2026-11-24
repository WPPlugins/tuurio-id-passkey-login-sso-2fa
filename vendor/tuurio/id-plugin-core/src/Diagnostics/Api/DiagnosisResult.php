<?php

/**
 * The result of one check of the diagnosis.
 *
 * Use case UC-03, steps 2 and 3. Requirements ANF-KERN-621 (per check a state and one sentence on
 * cause and next step; details with measured value, time and source can be opened) and ANF-KERN-703
 * (a sentence about the host system is the binding's own).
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
 */
final class DiagnosisResult
{
    /**
     * Pattern of the identifier of a check of the binding, for example `WP-202`: capital letters
     * and digits around a hyphen, so it never equals an identifier of the core (`D1`, `clock`).
     */
    public const HOST_CHECK_PATTERN = '/^[A-Z][A-Z0-9]{0,15}-[A-Z0-9][A-Z0-9-]{0,31}$/D';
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
     *
     * @throws InvalidInput If the result has no sentence, or one of the core and one of the binding,
     *                      or the key or the identifier of a check of the binding has another form.
     */
    public function __construct(public readonly string $check, public readonly \TuurioId\Core\Diagnostics\Api\DiagnosisStatus $status, public readonly ?UserMessage $message, public readonly array $details, public readonly int $checkedAt, public readonly string $source, public readonly array $values = [], public readonly ?string $hostMessageKey = null)
    {
        if (($message === null) === ($hostMessageKey === null)) {
            throw new InvalidInput('A result of the diagnosis has its sentence either from the core or from the binding');
        }
        if ($hostMessageKey !== null && (preg_match(\TuurioId\Core\Diagnostics\Api\ResidualRisk::HOST_KEY_PATTERN, $hostMessageKey) !== 1 || preg_match(self::HOST_CHECK_PATTERN, $check) !== 1)) {
            throw new InvalidInput('A result of a check of the binding has a key or an identifier of another form');
        }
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

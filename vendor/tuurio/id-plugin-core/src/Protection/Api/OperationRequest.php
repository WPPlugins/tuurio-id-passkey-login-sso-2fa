<?php

/**
 * What a critical operation is asked to do.
 *
 * Use cases UC-15 and UC-25, step 2. Requirements ANF-KERN-421 (the core keeps the operation while it
 * asks for a renewed sign-in), ANF-KERN-423 (a request says what exactly, with which effect, who, when
 * and until when; it is executed exactly as requested), ANF-KERN-424 (one open request per subject),
 * ANF-KERN-136 (purpose and the state it relies on are kept) and ANF-KERN-140 (the area concerned);
 * ANF-KERN-433 (fixed fields when read back).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Settings\Api\SettingsCatalog;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The operation, its subject, the data its handler needs and the sentence that describes it.
 *
 * The module that offers the operation builds the request; {@see CriticalOperations} keeps it unchanged
 * through the renewed sign-in and, where needed, the four-eyes approval, and hands exactly this request
 * to the handler. The subject names the thing the operation changes, for example `settings` or an
 * account; two requests with the same subject are the same thing for the rule "one open request per
 * subject" (ANF-KERN-424).
 */
final class OperationRequest
{
    /**
     * Pattern of an operation name and of a subject; the area has the form of an area identifier
     * instead ({@see SettingsCatalog::AREA_PATTERN}).
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_.:|-]{0,127}$/D';
    /**
     * Pattern of the names of the payload.
     */
    public const FIELD_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/D';
    /**
     * Most fields of the payload.
     */
    public const MAX_FIELDS = 32;
    /**
     * Longest value of the payload and of a parameter of the summary, in bytes.
     */
    public const MAX_VALUE_BYTES = 1000;
    /**
     * Creates the request.
     *
     * @param string                $operation         The operation's name: a value of
     *                                                 {@see CriticalOperation} or a name an extension
     *                                                 registered.
     * @param string                $subject           What the operation changes.
     * @param array<string, string> $payload           The data the handler needs to execute it.
     * @param UserMessage           $summary           One sentence: what exactly happens, with which
     *                                                 effect; shown to the approver and in the mails.
     * @param list<string>          $summaryParameters The values of the summary's placeholders, one for
     *                                                 each placeholder without a fixed value. A request
     *                                                 stored under an older wording with another number
     *                                                 of values is no request any more: it cannot be
     *                                                 shown, so it is refused when read back and lapses
     *                                                 like every unreadable request.
     * @param string|null           $area              The area concerned, or null for the whole
     *                                                 installation (ANF-KERN-140). It has the form of
     *                                                 every area identifier of the core,
     *                                                 {@see SettingsCatalog::AREA_PATTERN}: a system
     *                                                 names its areas as it likes, a number included,
     *                                                 so the pattern of names does not apply to it.
     *
     * @throws InvalidInput If a name, a field or a value does not fit the patterns and limits.
     */
    public function __construct(public readonly string $operation, public readonly string $subject, public readonly array $payload, public readonly UserMessage $summary, public readonly array $summaryParameters = [], public readonly ?string $area = null)
    {
        if (preg_match(self::NAME_PATTERN, $operation) !== 1 || preg_match(self::NAME_PATTERN, $subject) !== 1 || $area !== null && preg_match(SettingsCatalog::AREA_PATTERN, $area) !== 1 || count($payload) > self::MAX_FIELDS || count($summaryParameters) > 8) {
            throw new InvalidInput('An operation request has a malformed name, subject or area, or too many values');
        }
        $needed = count(array_filter($summary->placeholders(), static fn(MessagePlaceholder $placeholder): bool => $placeholder->fixedValue() === null));
        if (count($summaryParameters) !== $needed) {
            throw new InvalidInput('The summary of an operation request does not get exactly its values');
        }
        foreach ($payload as $name => $value) {
            if (preg_match(self::FIELD_PATTERN, $name) !== 1 || strlen($value) > self::MAX_VALUE_BYTES || preg_match('//u', $value) !== 1) {
                throw new InvalidInput('A field of an operation request has no name or an invalid value');
            }
        }
        foreach ($summaryParameters as $value) {
            if (strlen($value) > self::MAX_VALUE_BYTES || preg_match('//u', $value) !== 1) {
                throw new InvalidInput('A parameter of an operation request is invalid');
            }
        }
    }
    /**
     * Encodes the request for a store.
     *
     * @return string Compact JSON.
     */
    public function encode(): string
    {
        $fields = ['operation' => $this->operation, 'subject' => $this->subject, 'payload' => (object) $this->payload, 'summary' => $this->summary->value, 'parameters' => $this->summaryParameters];
        return StrictJson::encode($this->area === null ? $fields : $fields + ['area' => $this->area]);
    }
    /**
     * Reads a request back.
     *
     * @param array<array-key, mixed> $fields The decoded object of {@see self::encode()}.
     *
     * @return self The request.
     *
     * @throws InvalidInput If a field is missing, has the wrong type or breaks a rule.
     */
    public static function fromFields(array $fields): self
    {
        $payload = StrictJson::optionalObject($fields, 'payload') ?? [];
        $strings = [];
        foreach ($payload as $name => $value) {
            if (!is_string($value)) {
                throw new InvalidInput('A field of a stored operation request is no text');
            }
            $strings[(string) $name] = $value;
        }
        $parameters = $fields['parameters'] ?? null;
        if (!is_array($parameters) || !array_is_list($parameters)) {
            throw new InvalidInput('The parameters of a stored operation request are no list');
        }
        $texts = [];
        foreach ($parameters as $value) {
            if (!is_string($value)) {
                throw new InvalidInput('A parameter of a stored operation request is no text');
            }
            $texts[] = $value;
        }
        $summary = UserMessage::tryFrom(StrictJson::requiredString($fields, 'summary'));
        if ($summary === null) {
            throw new InvalidInput('The summary of a stored operation request is unknown');
        }
        return new self(StrictJson::requiredString($fields, 'operation'), StrictJson::requiredString($fields, 'subject'), $strings, $summary, $texts, StrictJson::optionalString($fields, 'area'));
    }
}

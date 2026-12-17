<?php

/**
 * How the last change to a new client of the same tenant ended, with the values the page names.
 *
 * Use case UC-01 error F8. Requirement ANF-KERN-749 (b), (e), (f), (g): a message names both compared
 * values, and every end without a takeover after the new client was created names its client ID, so
 * that the administrator can delete it at Tuurio.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Immutable; kept for a day in the store and read by the setup page.
 *
 * Why apart from the message: the message list carries fixed texts with fixed placeholders only, so
 * the values compared — tenant domains, identifiers of the tenant, accounts at Tuurio — and the client
 * IDs travel beside it and the page shows them under it.
 */
final class ClientRenewalOutcome
{
    /**
     * Creates the outcome.
     *
     * @param UserMessage $message          What happened.
     * @param string|null $expected         The value stored at the website, where two were compared.
     * @param string|null $found            The value Tuurio reported, where two were compared.
     * @param string|null $newClientId      The client ID of the new client that was created and not
     *                                      taken over, or that was taken over.
     * @param string|null $previousClientId After a takeover: the client ID of the client it replaced.
     */
    public function __construct(public readonly UserMessage $message, public readonly ?string $expected = null, public readonly ?string $found = null, public readonly ?string $newClientId = null, public readonly ?string $previousClientId = null)
    {
    }
    /**
     * Returns the outcome as JSON for the store.
     *
     * @return string The JSON.
     *
     * @throws InvalidInput If a value is not valid UTF-8.
     */
    public function encode(): string
    {
        return StrictJson::encode(['message' => $this->message->value, 'expected' => $this->expected, 'found' => $this->found, 'newClientId' => $this->newClientId, 'previousClientId' => $this->previousClientId]);
    }
    /**
     * Reads an outcome from the store.
     *
     * @param string $stored The JSON {@see self::encode()} wrote.
     *
     * @return self|null The outcome, or null if it is unreadable or names an unknown message.
     */
    public static function decode(string $stored): ?self
    {
        try {
            $record = StrictJson::decodeObject($stored);
        } catch (InvalidInput) {
            return null;
        }
        $message = is_string($record['message'] ?? null) ? UserMessage::tryFrom($record['message']) : null;
        if ($message === null) {
            return null;
        }
        $maybe = static fn(string $name): ?string => is_string($record[$name] ?? null) && $record[$name] !== '' ? $record[$name] : null;
        return new self($message, $maybe('expected'), $maybe('found'), $maybe('newClientId'), $maybe('previousClientId'));
    }
}

<?php

/**
 * What a refused form of the setup leaves for the next view of the page.
 *
 * Use case UC-01, steps 1 and 4. Requirements ANF-KERN-612 (errors at the field and as text),
 * ANF-KERN-431 (the client secret is never kept or shown again) and ANF-KERN-501.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the fixed message of each refused field and the entered tenant domain and client ID, never
 * the client secret.
 *
 * The setup keeps it for a few minutes in the short-lived store under the digest of the session, and
 * the next view of the page takes it once, so the administrator sees each error at its field and need
 * not type the other entries again.
 */
final class SetupFormState
{
    /**
     * How long the state waits for the next view of the page.
     */
    public const SECONDS = 600;
    /**
     * Version of the stored entry's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the state.
     *
     * @param array<string, UserMessage> $errors       The message of each refused field, by field name.
     * @param string|null                $tenantDomain The tenant domain as entered, if any.
     * @param string|null                $clientId     The client ID as entered, if any.
     */
    public function __construct(public readonly array $errors, public readonly ?string $tenantDomain = null, public readonly ?string $clientId = null)
    {
    }
    /**
     * Returns the store key of a session's state.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return string The key; it contains only a SHA-256 digest of the identifier.
     */
    public static function key(string $sessionId): string
    {
        return 'tuurio-id:setup:form:' . hash('sha256', $sessionId);
    }
    /**
     * Encodes the state for the store.
     *
     * @return string The entry.
     *
     * @throws InvalidInput If it cannot be encoded.
     */
    public function encode(): string
    {
        $entry = ['f' => self::FORMAT, 'errors' => array_map(static fn(UserMessage $message): string => $message->value, $this->errors)];
        if ($this->tenantDomain !== null) {
            $entry['tenantDomain'] = $this->tenantDomain;
        }
        if ($this->clientId !== null) {
            $entry['clientId'] = $this->clientId;
        }
        return StrictJson::encode($entry);
    }
    /**
     * Decodes a stored state.
     *
     * @param string $stored The entry.
     *
     * @return self|null The state, or null if the entry is unreadable, of another format or names an
     *                   unknown message.
     */
    public static function decode(string $stored): ?self
    {
        try {
            $entry = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($entry, 'f') !== self::FORMAT) {
                return null;
            }
            $errors = [];
            foreach (StrictJson::optionalObject($entry, 'errors') ?? [] as $field => $key) {
                $message = is_string($key) ? UserMessage::tryFrom($key) : null;
                if ($message === null) {
                    return null;
                }
                $errors[(string) $field] = $message;
            }
            return new self($errors, StrictJson::optionalString($entry, 'tenantDomain'), StrictJson::optionalString($entry, 'clientId'));
        } catch (InvalidInput) {
            return null;
        }
    }
}

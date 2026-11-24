<?php

/**
 * The core's details of one link: last address Tuurio reported, last sign-in, last takeover of the
 * address and the last known backend access.
 *
 * Use cases UC-20 step 1, UC-21 step 1, UC-22, UC-23 step 4, UC-09 (c). Requirements ANF-KERN-112 (the
 * waiting room shows the last sign-in through Tuurio), ANF-KERN-122 (when the address was last taken
 * over), ANF-KERN-124 (a raise of rights is found at the latest at the next sign-in), ANF-KERN-129,
 * ANF-KERN-133 (4) (the tenant the Tuurio account belongs to, compared when the tenant domain changes).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Holds the details and turns them into the text the link store keeps with the link.
 *
 * An unreadable or missing text gives empty details, so old data never stops a sign-in.
 */
final class LinkDetails
{
    /**
     * Version of the text's format.
     */
    private const FORMAT = 1;
    /**
     * Creates the details.
     *
     * @param string|null $email         The address Tuurio last reported, or null.
     * @param int|null    $lastSignIn    The time of the last sign-in through Tuurio (UTC seconds).
     * @param int|null    $takenOver     When the address was last taken over from Tuurio.
     * @param bool|null   $backendAccess The backend access the core last saw, or null if unknown.
     * @param string|null $tenantId      The tenant identifier Tuurio last reported, or null.
     */
    public function __construct(public readonly ?string $email = null, public readonly ?int $lastSignIn = null, public readonly ?int $takenOver = null, public readonly ?bool $backendAccess = null, public readonly ?string $tenantId = null)
    {
    }
    /**
     * Reads the details of a link.
     *
     * @param string|null $stored The text, or null for a link without details.
     *
     * @return self The details; empty if the text is missing or unreadable.
     */
    public static function decode(?string $stored): self
    {
        if ($stored === null) {
            return new self();
        }
        try {
            $record = StrictJson::decodeObject($stored);
            if (StrictJson::requiredInt($record, 'f') !== self::FORMAT) {
                return new self();
            }
            return new self(StrictJson::optionalString($record, 'email'), StrictJson::optionalInt($record, 'last'), StrictJson::optionalInt($record, 'taken_over'), StrictJson::optionalBool($record, 'backend'), StrictJson::optionalString($record, 'tenant'));
        } catch (InvalidInput) {
            return new self();
        }
    }
    /**
     * Returns the text to store.
     *
     * @return string JSON without empty fields.
     */
    public function encode(): string
    {
        return StrictJson::encode(array_filter(['f' => self::FORMAT, 'email' => $this->email, 'last' => $this->lastSignIn, 'taken_over' => $this->takenOver, 'backend' => $this->backendAccess, 'tenant' => $this->tenantId], static fn(mixed $value): bool => $value !== null));
    }
}

<?php

/**
 * The state "profile is missing since … / last reminded …".
 *
 * Use cases UC-10 (step 5a) and UC-12. Requirement ANF-KERN-143 (the core keeps only this state while
 * Tuurio refuses `profile`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Since when Tuurio refuses `profile` for the client of this website, and when the last e-mail about
 * it went out.
 *
 * The stored form carries a format version; a stored value of another format is not valid and is
 * read as a state that begins now.
 */
final class ProfileState
{
    /**
     * Version of the stored form.
     */
    private const FORMAT = 1;
    /**
     * Creates the state.
     *
     * @param int      $since    Unix time of the first refusal of this state.
     * @param int|null $mailedAt Unix time of the last e-mail that reached somebody, or null for none.
     */
    public function __construct(public readonly int $since, public readonly ?int $mailedAt)
    {
    }
    /**
     * Reads a stored state.
     *
     * @param string $stored The stored form.
     *
     * @return self The state.
     *
     * @throws InvalidInput If the stored form is not valid or of another format.
     */
    public static function decode(string $stored): self
    {
        $value = StrictJson::decodeObject($stored);
        if (StrictJson::requiredInt($value, 'f') !== self::FORMAT) {
            throw new InvalidInput('The stored state of profile has another format');
        }
        return new self(StrictJson::requiredInt($value, 'since'), StrictJson::optionalInt($value, 'mailedAt'));
    }
    /**
     * Returns the stored form.
     *
     * @return string The JSON text.
     *
     * @throws InvalidInput If the state cannot be encoded.
     */
    public function encode(): string
    {
        $record = ['f' => self::FORMAT, 'since' => $this->since];
        if ($this->mailedAt !== null) {
            $record['mailedAt'] = $this->mailedAt;
        }
        return StrictJson::encode($record);
    }
    /**
     * Returns the state after an e-mail reached somebody.
     *
     * @param int $at Unix time of the e-mail.
     *
     * @return self The state with the time of the e-mail.
     */
    public function mailed(int $at): self
    {
        return new self($this->since, $at);
    }
}

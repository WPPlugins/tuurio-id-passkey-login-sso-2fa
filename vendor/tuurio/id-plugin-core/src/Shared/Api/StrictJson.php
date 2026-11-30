<?php

/**
 * Strict decoding of the JSON the core receives from Tuurio and stores itself.
 *
 * Use cases UC-12 and UC-14. Requirement ANF-KERN-433: JSON in tokens and in Tuurio's responses is
 * decoded as UTF-8 only, other encodings and invalid UTF-8 are rejected, fields are read against a
 * fixed list with type and format, and comparisons are type-strict.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Decodes a JSON object and reads its fields with exact types.
 *
 * Decoding uses PHP's `json_decode()` with `JSON_THROW_ON_ERROR`, a depth of {@see self::MAX_DEPTH},
 * and none of the flags that tolerate invalid UTF-8. The text is checked as UTF-8 before, so a
 * byte-order mark, UTF-16 or broken sequences fail. Of duplicate member names the last one counts, as
 * RFC 7515 section 5.2 allows. The readers below never convert: a number in a string is not a number,
 * `"true"` is not `true`, and a float is not an integer.
 *
 * The JSON types survive decoding. Objects become PHP arrays, except an object whose member names are
 * exactly 0 to n-1: as an array it would pass for a list, so it stays a `\stdClass`, which no reader
 * takes for a list, while {@see self::optionalObject()} still reads it as an object. A number beyond
 * PHP's integer range becomes a float, which no reader accepts; it never becomes a string.
 */
final class StrictJson
{
    /**
     * Deepest nesting the core accepts; its own records and Tuurio's documents need far less.
     */
    public const MAX_DEPTH = 16;
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Decodes a JSON text whose top level is an object.
     *
     * @param string $json The JSON text.
     *
     * @return array<array-key, mixed> The members of the object.
     *
     * @throws InvalidInput If the text is not valid UTF-8, not well-formed, nested too deeply, not an
     *                      object or an object whose member names are those of a list.
     */
    public static function decodeObject(string $json): array
    {
        if (preg_match('//u', $json) !== 1) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON is not valid UTF-8');
        }
        if (!str_starts_with(ltrim($json, " \t\r\n"), '{')) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON top level is not an object');
        }
        try {
            $value = self::withArrays(json_decode($json, \false, self::MAX_DEPTH, \JSON_THROW_ON_ERROR));
        } catch (\JsonException) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON is malformed or nested too deeply');
        }
        if (!is_array($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON top level is not an object');
        }
        return $value;
    }
    /**
     * Turns decoded JSON objects into PHP arrays, except objects that would pass for lists.
     *
     * An object whose member names are exactly 0 to n-1 would become a PHP list; it stays the
     * `\stdClass` it was decoded as, so no reader accepts it for a list, while
     * {@see self::optionalObject()} still reads it as an object. The empty object becomes the empty
     * array; {@see self::isObjectAt()} tells the two apart where that matters.
     *
     * @param mixed $value A value decoded with objects as `\stdClass`.
     *
     * @return mixed The value with its objects as arrays.
     */
    private static function withArrays(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::withArrays(...), $value);
        }
        if (!$value instanceof \stdClass) {
            return $value;
        }
        $members = [];
        foreach (get_object_vars($value) as $name => $member) {
            $members[$name] = self::withArrays($member);
        }
        return $members !== [] && array_is_list($members) ? $value : $members;
    }
    /**
     * Tells whether the value at a path of member names in a JSON text is a JSON object.
     *
     * The other readers decode objects as PHP arrays, in which the empty object `{}` and the empty list
     * `[]` look the same. Where the type of an empty value matters, for example the logout event that
     * must be a JSON object (STD-104 section 2.4), this reader keeps the JSON types apart; it applies the
     * same checks of UTF-8, form and depth as {@see self::decodeObject()}.
     *
     * @param string $json    A JSON text whose top level is an object.
     * @param string ...$path Member names from the top level down.
     *
     * @return bool True if every member on the path exists and the last one is a JSON object.
     *
     * @throws InvalidInput If the text is not valid UTF-8, not well-formed or nested too deeply.
     */
    public static function isObjectAt(string $json, string ...$path): bool
    {
        if (preg_match('//u', $json) !== 1) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON is not valid UTF-8');
        }
        try {
            $value = json_decode($json, \false, self::MAX_DEPTH, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('JSON is malformed or nested too deeply');
        }
        foreach ($path as $name) {
            if (!$value instanceof \stdClass || !property_exists($value, $name)) {
                return \false;
            }
            $value = $value->{$name};
        }
        return $value instanceof \stdClass;
    }
    /**
     * Encodes a record of the core's own as JSON.
     *
     * Slashes are written as they are. Characters beyond ASCII become `\u` escapes, unless
     * `$keepCharacters` asks to write them as they are: some records were always stored in that form,
     * and one of them is compared as text with the value written before, so its form must not change.
     * A list becomes a JSON array.
     *
     * @param array<array-key, mixed> $record         The record or list.
     * @param bool                    $keepCharacters True to write characters beyond ASCII as they are.
     *
     * @return string The JSON text.
     *
     * @throws InvalidInput If the record cannot be encoded, for example because of invalid UTF-8.
     */
    public static function encode(array $record, bool $keepCharacters = \false): string
    {
        try {
            return json_encode($record, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | ($keepCharacters ? \JSON_UNESCAPED_UNICODE : 0));
        } catch (\JsonException) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Record cannot be encoded as JSON');
        }
    }
    /**
     * Reads an optional string member.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return string|null The value, or null if the member is absent.
     *
     * @throws InvalidInput If the member is present with another type.
     */
    public static function optionalString(array $object, string $name): ?string
    {
        if (!array_key_exists($name, $object)) {
            return null;
        }
        $value = $object[$name];
        if (!is_string($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is not a string');
        }
        return $value;
    }
    /**
     * Reads a required string member.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return string The value.
     *
     * @throws InvalidInput If the member is absent or has another type.
     */
    public static function requiredString(array $object, string $name): string
    {
        return self::optionalString($object, $name) ?? throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is missing');
    }
    /**
     * Reads an optional integer member.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return int|null The value, or null if the member is absent.
     *
     * @throws InvalidInput If the member is present with another type, including a float or a number
     *                      too large for PHP's integer.
     */
    public static function optionalInt(array $object, string $name): ?int
    {
        if (!array_key_exists($name, $object)) {
            return null;
        }
        $value = $object[$name];
        if (!is_int($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is not an integer');
        }
        return $value;
    }
    /**
     * Reads a required integer member.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return int The value.
     *
     * @throws InvalidInput If the member is absent or has another type.
     */
    public static function requiredInt(array $object, string $name): int
    {
        return self::optionalInt($object, $name) ?? throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is missing');
    }
    /**
     * Reads an optional boolean member.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return bool|null The value, or null if the member is absent.
     *
     * @throws InvalidInput If the member is present with another type, for example the string
     *                      `"true"`.
     */
    public static function optionalBool(array $object, string $name): ?bool
    {
        if (!array_key_exists($name, $object)) {
            return null;
        }
        $value = $object[$name];
        if (!is_bool($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is not a boolean');
        }
        return $value;
    }
    /**
     * Reads an optional member that is itself an object.
     *
     * @param array<array-key, mixed> $object The decoded object.
     * @param string                  $name   The member name.
     *
     * @return array<array-key, mixed>|null The nested object, or null if the member is absent.
     *
     * @throws InvalidInput If the member is present and not an object.
     */
    public static function optionalObject(array $object, string $name): ?array
    {
        if (!array_key_exists($name, $object)) {
            return null;
        }
        $value = $object[$name];
        if ($value instanceof \stdClass) {
            // An object whose member names are those of a list ({@see self::withArrays()}).
            return array_map(self::withArrays(...), get_object_vars($value));
        }
        if (!is_array($value) || $value !== [] && array_is_list($value)) {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Member "' . $name . '" is not an object');
        }
        return $value;
    }
}

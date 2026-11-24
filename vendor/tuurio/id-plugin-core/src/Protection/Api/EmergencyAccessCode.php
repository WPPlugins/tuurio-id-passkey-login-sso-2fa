<?php

/**
 * The rules for the emergency access code in the server's configuration.
 *
 * Use case UC-24, step 5, errors F2 and F4. Requirements ANF-KERN-406 (at least 32 characters, no
 * recognisably non-random code, a code with at least 128 bits of randomness created by a ready command
 * from the handbook, compared in constant time) and ANF-KERN-137 (only a check value of the code is
 * kept, without reference to a person); "Fristen Block 4a".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Decides whether a code may open the emergency access and derives its check value.
 *
 * The core never stores the code itself, only {@see self::checkValue()}; a submitted code is compared
 * by comparing the two check values with `hash_equals()`, which takes the same time for every
 * difference. "Recognisably not random" is fixed here once: fewer than
 * {@see self::MIN_DISTINCT} different characters, a run of {@see self::MAX_RUN} or more equal
 * characters or characters that rise or fall by one (`aaaaaaaaaaaaaaaa`, `abcdefghijklmnop`), or a
 * code that repeats a shorter block (`abcabcabc…`).
 *
 * The thresholds are chosen so that a code made by {@see self::GENERATE_COMMAND} (64 hexadecimal
 * characters, 256 bits) is rejected practically never: a run of 16 needs 15 matching steps in a row, each
 * with a chance of at most 1/16, so with at most 49 starting points and three kinds of run the chance is
 * below 3 · 49 · 16^-15 ≈ 1.3 · 10^-16 per code; fewer than 8 different characters among 64 has a
 * chance below 10^-18, and a repeated block below 10^-36. A run threshold of 8 would reject about
 * two codes in ten million (`…dddddddd…`), which is too often for a code a person creates once in an
 * emergency. Shorter runs stay allowed; the length of at least 32 characters and the 128 bits of the
 * command carry the strength, these rules only catch values a person typed or copied.
 */
final class EmergencyAccessCode
{
    /**
     * Fewest characters of a code (ANF-KERN-406; "Fristen Block 4a").
     */
    public const MIN_LENGTH = 32;
    /**
     * Fewest different characters of a code.
     */
    public const MIN_DISTINCT = 8;
    /**
     * Length of a run of equal or rising or falling characters that marks a code as not random
     * (reason in the class description).
     */
    public const MAX_RUN = 16;
    /**
     * Longest code read, in bytes; longer values count as not set up correctly.
     */
    public const MAX_LENGTH = 512;
    /**
     * The command of the handbook that creates a code: 32 random bytes from PHP's cryptographically
     * secure generator, written as 64 hexadecimal characters (256 bits, ANF-KERN-406 (5)).
     */
    public const GENERATE_COMMAND = 'php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"';
    /**
     * Prefix of the hashed text, so that the check value cannot be confused with any other hash of the
     * core.
     */
    private const DOMAIN = 'tuurio-id:emergency-access-code:';
    /**
     * Prevents instances; the class offers static rules only.
     */
    private function __construct()
    {
    }
    /**
     * Normalises a code as the operator wrote it or the person typed it.
     *
     * @param string $code The value from the configuration or the form.
     *
     * @return string The code without surrounding spaces, tabs and line breaks; a configuration file or
     *                a copied value often carries a line break at the end.
     */
    public static function normalise(string $code): string
    {
        return trim($code, " \t\n\r\x00\v");
    }
    /**
     * Tells whether a code may open the emergency access.
     *
     * @param string $code The normalised code.
     *
     * @return bool False for a code shorter than {@see self::MIN_LENGTH} or longer than
     *              {@see self::MAX_LENGTH}, with control characters, or recognisably not random.
     */
    public static function isAcceptable(string $code): bool
    {
        $length = strlen($code);
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH || preg_match('/[\x00-\x20\x7F]/', $code) === 1) {
            return \false;
        }
        if (count(array_unique(str_split($code))) < self::MIN_DISTINCT) {
            return \false;
        }
        return !self::hasRun($code) && !self::repeatsABlock($code);
    }
    /**
     * Returns the check value the core keeps instead of the code.
     *
     * @param string $code The normalised code.
     *
     * @return string 64 hexadecimal characters (SHA-256).
     */
    public static function checkValue(
        #[\SensitiveParameter]
        string $code
    ): string
    {
        return hash('sha256', self::DOMAIN . $code);
    }
    /**
     * Compares a submitted code with a check value in constant time.
     *
     * @param string $checkValue The check value of the configured code.
     * @param string $submitted  The normalised submitted code.
     *
     * @return bool True if the submitted code is the configured one.
     */
    public static function matches(
        string $checkValue,
        #[\SensitiveParameter]
        string $submitted
    ): bool
    {
        return hash_equals($checkValue, self::checkValue($submitted));
    }
    /**
     * Looks for a run of equal characters or of characters that rise or fall by one.
     *
     * @param string $code The code.
     *
     * @return bool True if such a run has {@see self::MAX_RUN} or more characters.
     */
    private static function hasRun(string $code): bool
    {
        $length = strlen($code);
        foreach ([0, 1, -1] as $step) {
            $run = 1;
            for ($i = 1; $i < $length; $i++) {
                $run = ord($code[$i]) - ord($code[$i - 1]) === $step ? $run + 1 : 1;
                if ($run >= self::MAX_RUN) {
                    return \true;
                }
            }
        }
        return \false;
    }
    /**
     * Looks for a code that repeats a shorter block from its start to its end.
     *
     * @param string $code The code.
     *
     * @return bool True if a block of at most half the length, repeated, gives the code.
     */
    private static function repeatsABlock(string $code): bool
    {
        $length = strlen($code);
        for ($period = 1; $period <= intdiv($length, 2); $period++) {
            if (substr($code, $period) === substr($code, 0, $length - $period)) {
                return \true;
            }
        }
        return \false;
    }
}

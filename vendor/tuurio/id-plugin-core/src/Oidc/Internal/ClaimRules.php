<?php

/**
 * The claim checks that the ID token and the logout token share.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-305 (4) and ANF-KERN-310 (`iss` and `aud` are
 * checked in the same way for both kinds of token) and ANF-KERN-433 (fixed formats, type-strict
 * comparisons); one definition, used by every check that relies on it.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioId\Core\Settings\Api\CoreSettings;
/**
 * One definition of "addressed only to this website" and of the format of opaque identifiers.
 */
final class ClaimRules
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether `aud` names this website and no other recipient.
     *
     * @param mixed  $audience The `aud` claim.
     * @param string $clientId The website's client ID.
     *
     * @return bool True for the client ID as a string, or a non-empty list that contains only it.
     */
    public static function audienceIsOnly(mixed $audience, string $clientId): bool
    {
        if (is_string($audience)) {
            return $audience === $clientId;
        }
        if (!is_array($audience) || $audience === [] || !array_is_list($audience)) {
            return \false;
        }
        foreach ($audience as $entry) {
            if ($entry !== $clientId) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Returns the one other client ID an `aud` claim names, if it names exactly one and that is not the
     * website's (ANF-KERN-635).
     *
     * A string, or a list with that one string, counts; the value must have the form of a client ID the
     * setup takes ({@see CoreSettings::CLIENT_ID_PATTERN}), so that no other text reaches the log
     * through it. The website's own ID, several names, an empty or malformed claim give null.
     *
     * @param mixed  $audience The `aud` claim.
     * @param string $clientId The website's client ID.
     *
     * @return string|null The other client ID, or null.
     */
    public static function otherSingleAudience(mixed $audience, string $clientId): ?string
    {
        if (is_array($audience) && array_is_list($audience) && count($audience) === 1) {
            $audience = $audience[0];
        }
        if (!is_string($audience) || $audience === $clientId || preg_match(CoreSettings::CLIENT_ID_PATTERN, $audience) !== 1) {
            return null;
        }
        return $audience;
    }
    /**
     * Tells whether a value is a well-formed opaque identifier, such as `sid` or `jti`.
     *
     * @param string $value The value.
     *
     * @return bool True for 1 to 255 visible ASCII characters.
     */
    public static function isOpaqueId(string $value): bool
    {
        return preg_match('/^[\x21-\x7E]{1,255}$/D', $value) === 1;
    }
}

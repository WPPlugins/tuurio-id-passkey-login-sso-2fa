<?php

/**
 * Base64url without padding, as JSON Web Tokens and PKCE use it.
 *
 * Use cases UC-12 and UC-14. Requirements ANF-KERN-301 (PKCE challenge), ANF-KERN-305 and
 * ANF-KERN-433 (strict decoding of token parts).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Encodes and strictly decodes Base64url (RFC 4648 section 5) without padding.
 *
 * Decoding accepts only the canonical form: the alphabet `A-Z a-z 0-9 - _`, no padding, no white
 * space, and no unused bits set. Two different strings therefore never decode to the same bytes, so
 * a token cannot be altered in its encoding without its signature failing.
 */
final class Base64Url
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Encodes bytes.
     *
     * @param string $bytes Any bytes.
     *
     * @return string The Base64url text without padding.
     */
    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
    /**
     * Decodes text in canonical Base64url.
     *
     * @param string $text The encoded text.
     *
     * @return string|null The bytes, or null if the text is not canonical Base64url.
     */
    public static function decode(string $text): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]*$/D', $text) !== 1 || strlen($text) % 4 === 1) {
            return null;
        }
        $bytes = base64_decode(strtr($text, '-_', '+/'), \true);
        if ($bytes === \false || self::encode($bytes) !== $text) {
            return null;
        }
        return $bytes;
    }
}

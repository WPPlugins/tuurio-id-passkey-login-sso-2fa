<?php

/**
 * The theme's inline styles on the plugin's own pages, allowed one by one through their hashes.
 *
 * Use cases UC-02, UC-11 and UC-13. Requirements ANF-KERN-432 (the policy of the core's pages keeps
 * `default-src 'self'`) and ANF-WP-402 (the plugin sets the headers of its own pages last).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Adds to the policy of a page the SHA-256 hashes of the inline styles the page carries.
 *
 * The plugin's own pages appear inside the theme, and a theme writes most of its design as inline
 * `style` elements and `style` attributes. `default-src 'self'` blocks every one of them (STD-019,
 * the fallback of `style-src-elem` and `style-src-attr` to `default-src`), so the pages showed
 * without the theme's design. Instead of allowing any inline style (`'unsafe-inline'`), the policy
 * gets a `style-src` with `'self'` and the hash of exactly each style the finished document holds;
 * `'unsafe-hashes'` lets the hashes cover `style` attributes too. Scripts, frames and everything else
 * stay at `default-src 'self'`.
 *
 * The hashes make the header longer. The answer that shows the question when signing out carries
 * the deferred deletions of cookies as well and must stay within the header buffers of common
 * servers (ANF-WP-305, {@see \TuurioId\WordPress\SignOutHeaders::BUDGET}), so the hashes are added
 * only while the policy fits the room the caller names and {@see self::MAX_POLICY_BYTES}; otherwise
 * the policy stays as it is, and the page shows without the theme's inline styles, as before.
 */
final class StyleHashes
{
    /**
     * Longest policy with hashes, in bytes (about 35 hashes of 52 bytes).
     */
    public const MAX_POLICY_BYTES = 2048;
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the policy with the hashes of the document's inline styles.
     *
     * @param string $policy   The page's `Content-Security-Policy`.
     * @param string $document The finished document.
     * @param int    $room     The most bytes the policy may take in the answer's headers.
     *
     * @return string The policy with a `style-src` of `'self'`, `'unsafe-hashes'` and the hashes; the
     *                policy as it came in if it has a `style-src` already, the document has no
     *                inline style, or the result would exceed `$room` or {@see self::MAX_POLICY_BYTES}.
     */
    public static function policy(string $policy, string $document, int $room = self::MAX_POLICY_BYTES): string
    {
        if (1 === preg_match('/(?:^|;)\s*style-src(?:-elem|-attr)?\s/i', $policy)) {
            return $policy;
        }
        $hashes = self::hashes($document);
        if (array() === $hashes) {
            return $policy;
        }
        $directive = "style-src 'self' 'unsafe-hashes' " . implode(' ', $hashes);
        $result = rtrim($policy, "; \t") . '; ' . $directive;
        return strlen($result) > min($room, self::MAX_POLICY_BYTES) ? $policy : $result;
    }
    /**
     * Returns the hash sources of every inline style of a document, each once.
     *
     * A `style` element is hashed over its text as written; a `style` attribute over its value as
     * the browser reads it, with character references decoded (STD-019, "Does a source list match an
     * element's inline content").
     *
     * @param string $document The document.
     *
     * @return list<string> Sources of the form `'sha256-…'`, in the order of their first appearance.
     */
    public static function hashes(string $document): array
    {
        // The browser reads every line break as LF before anything else (HTML, preprocessing the input
        // stream); the hashes must be over the text as it reads it.
        $document = str_replace(array("\r\n", "\r"), "\n", $document);
        $contents = array();
        if (\false !== preg_match_all('/<style\b[^>]*>(.*?)<\/style\s*>/is', $document, $elements)) {
            $contents = $elements[1];
        }
        if (\false !== preg_match_all('/<[a-z][^>]*?\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/is', $document, $attributes, \PREG_SET_ORDER)) {
            foreach ($attributes as $attribute) {
                $double = $attribute[1] ?? '';
                $contents[] = html_entity_decode('' !== $double ? $double : $attribute[2] ?? '', \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
            }
        }
        $sources = array();
        foreach ($contents as $content) {
            if ('' === trim($content)) {
                continue;
            }
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The hash source of a policy is the Base64 of the digest (STD-019).
            $sources["'sha256-" . base64_encode(hash('sha256', $content, \true)) . "'"] = \true;
        }
        return array_keys($sources);
    }
}

<?php

/**
 * The language of the page as `ui_locales` for Tuurio.
 *
 * Use cases UC-12 and UC-13. Requirements ANF-KERN-613 (the core tells Tuurio the language of the
 * page) and ANF-KERN-433 (a value from the host is sent only in a fixed format); one definition for the
 * sign-in and the sign-out at Tuurio.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

/**
 * Accepts a language tag in the form of BCP 47 (letters, then parts of letters and digits joined by
 * `-`), at most 35 characters, and nothing else.
 */
final class LanguageTags
{
    /**
     * Prevents instances; the class offers a static helper only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the value for `ui_locales`.
     *
     * @param string|null $language The language of the page as the host names it, for example `de-DE`.
     *
     * @return string|null The tag unchanged, or null if there is none or it has another form.
     */
    public static function forUiLocales(?string $language): ?string
    {
        if ($language === null || strlen($language) > 35 || preg_match('/^[A-Za-z]{1,8}(?:-[A-Za-z0-9]{1,8})*$/D', $language) !== 1) {
            return null;
        }
        return $language;
    }
}

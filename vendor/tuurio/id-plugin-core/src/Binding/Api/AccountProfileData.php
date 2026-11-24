<?php

/**
 * The stored address and names of a website account, as the system binding reports them.
 *
 * Use cases UC-10, UC-11, UC-22 and UC-25. Requirements ANF-KERN-104 (f) (no stored address), ANF-KERN-107
 * (3) (the confirmation page names both accounts), ANF-KERN-110 (the state a link was sent for),
 * ANF-KERN-112 (the waiting room shows the matching account), ANF-KERN-125 (the address is compared with
 * Tuurio's), ANF-KERN-406 (emergency access by user name) and ANF-KERN-628 (identifier and name in the
 * e-mail after switching off); ANF-KERN-124 and UC-25 step 4 (texts name the account so the reader
 * knows whom a change concerns).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Holds address, display name and sign-in name at the moment the binding answered.
 *
 * The values hold only for that moment.
 */
final class AccountProfileData
{
    /**
     * The largest number of characters kept of each part of {@see self::label()}.
     */
    public const LABEL_PART_CHARACTERS = 100;
    /**
     * Creates the profile.
     *
     * @param string|null $email       The stored e-mail address, or null if the account has none.
     * @param string      $displayName The name the website shows for the account; may be empty.
     * @param string      $loginName   The name the website's own sign-in accepts, for example a user
     *                                 name; empty if the host has none.
     */
    public function __construct(public readonly ?string $email, public readonly string $displayName, public readonly string $loginName)
    {
    }
    /**
     * Returns the name by which texts name the account: its display name, followed by its sign-in name
     * in brackets when the two differ, for example `Jane Smith (jsmith)`.
     *
     * The one definition of an account's name in e-mails and on pages. The display
     * name tells the reader whom the account belongs to, which a generated sign-in name such as
     * `tuurio-id-815435361741` does not; the sign-in name stays beside it because a display name is
     * chosen freely and may look like another person's. Control and format characters (for example a
     * change of the writing direction) and runs of white space become one space, so no name can start
     * a new line or reorder the text around it; each part keeps at most
     * {@see self::LABEL_PART_CHARACTERS} characters.
     *
     * @param string $fallback The name for an account without either name, usually its identifier.
     *
     * @return string The name, never empty unless the fallback is.
     */
    public function label(string $fallback): string
    {
        $display = self::part($this->displayName);
        $login = self::part($this->loginName);
        if ($display === '' || $display === $login) {
            return $login !== '' ? $login : ($display !== '' ? $display : $fallback);
        }
        return $login === '' ? $display : $display . ' (' . $login . ')';
    }
    /**
     * Cleans one part of a label.
     *
     * @param string $name The display or sign-in name as the binding gave it.
     *
     * @return string The part on one line, trimmed and shortened; empty for a name that is not valid
     *                UTF-8.
     */
    private static function part(string $name): string
    {
        $clean = preg_replace('/[\p{C}\p{Z}\s]+/u', ' ', $name);
        if (!is_string($clean)) {
            return '';
        }
        $clean = trim($clean);
        if (preg_match('/^.{0,' . self::LABEL_PART_CHARACTERS . '}/su', $clean, $kept) !== 1) {
            return '';
        }
        return $kept[0] === $clean ? $clean : rtrim($kept[0]) . '…';
    }
}

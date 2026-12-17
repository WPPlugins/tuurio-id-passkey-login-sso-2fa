<?php

/**
 * The values a sign-in flow begins with.
 *
 * Use case UC-01. Requirements ANF-KERN-312 (a sign-in without a target of its own), ANF-KERN-315
 * (the address entered, sent as `login_hint` and compared after the return) and ANF-KERN-144 (the
 * entry point a sign-in began at).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Builds the values of a new flow and reads addresses the way the comparison after the return does.
 *
 * Example:
 *
 * ```php
 * $values = SignInStart::values($site, $target, $loginHint);
 * ```
 */
final class SignInStart
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the values a sign-in flow begins with: the mark of a sign-in without a target of its own
     * (ANF-KERN-312) and the address sent as `login_hint`, normalised (ANF-KERN-315).
     *
     * @param SiteAddress $site      The area the flow begins on.
     * @param string|null $target    The target, or null.
     * @param string|null $loginHint The address entered, or null.
     * @param string|null $entry     The entry point, or null; kept only in the form of an identifier
     *                               (ANF-KERN-144).
     *
     * @return array<string, string> The values.
     */
    public static function values(SiteAddress $site, ?string $target, ?string $loginHint, ?string $entry = null): array
    {
        $values = $target === null || !$site->contains($target) ? [SignIn::LANDING => '1'] : [];
        if ($entry !== null && preg_match(EntryPointInfo::ID_PATTERN, $entry) === 1) {
            $values[EntryPointInfo::FLOW_VALUE] = $entry;
        }
        $hint = self::normalised($loginHint ?? '');
        if ($hint !== '' && strlen($hint) <= 254 && preg_match('/^[^\x00-\x20\x7F]+$/Du', $hint) === 1) {
            $values[SignIn::HINT] = $hint;
        }
        return $values;
    }
    /**
     * Returns an address as the comparison reads it: without spaces at the edges and in lower case.
     *
     * @param string $email The address.
     *
     * @return string The normalised address.
     */
    public static function normalised(string $email): string
    {
        return strtolower(trim($email));
    }
}

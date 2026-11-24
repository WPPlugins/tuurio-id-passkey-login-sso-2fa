<?php

/**
 * The permanent identifier of a Tuurio account: tenant domain and `sub` together.
 *
 * Use cases UC-12, UC-14 and UC-08. Requirement ANF-KERN-101: a website account is linked to a Tuurio
 * account only through `iss` and `sub`; the e-mail address, user name or name never serve as the
 * identifier (STD-101 section 5.7).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Pairs the issuer with the subject.
 *
 * This is the single definition of "the same Tuurio account" in the core: two
 * identifiers are equal only if issuer and subject are equal byte for byte. The subject is kept as
 * text without any conversion.
 */
final class TuurioAccountId
{
    /**
     * Creates the identifier.
     *
     * @param Issuer $issuer  The tenant domain that issued the subject.
     * @param string $subject The `sub` claim: 1 to 255 printable ASCII characters (STD-101 section
     *                        2), not only spaces.
     *
     * @throws InvalidInput If the subject is empty or not printable ASCII.
     */
    public function __construct(public readonly \TuurioId\Core\Shared\Api\Issuer $issuer, public readonly string $subject)
    {
        if (preg_match('/^[\x20-\x7E]{1,255}$/D', $subject) !== 1 || trim($subject) === '') {
            throw new \TuurioId\Core\Shared\Api\InvalidInput('Subject is empty or not printable ASCII');
        }
    }
    /**
     * Tells whether another identifier names the same Tuurio account.
     *
     * @param self $other The other identifier.
     *
     * @return bool True if issuer and subject are identical.
     */
    public function equals(self $other): bool
    {
        return $other->issuer->equals($this->issuer->value) && $other->subject === $this->subject;
    }
}

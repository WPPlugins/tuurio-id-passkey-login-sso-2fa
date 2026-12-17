<?php

/**
 * The client secret of a new client that is held back, not stored.
 *
 * Use case UC-01 error F8. Requirement ANF-KERN-749 (d): until the proof, the new access data stay
 * only protected in the run (ANF-KERN-602 (c), ANF-KERN-431); the check with Tuurio and the probe
 * sign-in use exactly them.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\ClientSecretProtection;
use TuurioId\Core\Binding\Api\ClientSecretSource;
/**
 * Reads the held secret back through the binding's protection, each time it is needed.
 *
 * The plain secret is never kept in a property: the run holds it only in the form the binding
 * protected it, and the token request reads it at the moment it is sent. The only user is
 * {@see \TuurioId\Core\Settings\Api\ClientRenewal}, which hands this source only to the check of the
 * access data and to the token exchange of the probe sign-in. A failure to read it back is remembered,
 * so that the change ends as without a key (ANF-KERN-749, ANF-KERN-431).
 */
final class HeldSecret implements ClientSecretSource
{
    /**
     * True once the binding could not read the secret back.
     */
    private bool $failed = \false;
    /**
     * Creates the source.
     *
     * @param ClientSecretProtection $protection The binding's protection of the client secret.
     * @param string                 $protected  The secret in the form the binding protected it.
     */
    public function __construct(
        private readonly ClientSecretProtection $protection,
        #[\SensitiveParameter]
        private readonly string $protected
    )
    {
    }
    /**
     * Returns the held secret.
     *
     * @return string The plain secret.
     *
     * @throws \RuntimeException If the binding cannot read it back; the binding's message is not
     *                           passed on.
     */
    public function clientSecret(): string
    {
        try {
            return $this->protection->reveal($this->protected);
        } catch (\RuntimeException) {
            $this->failed = \true;
            throw new \RuntimeException('The held client secret cannot be read back');
        }
    }
    /**
     * Tells whether reading the secret back failed.
     *
     * @return bool True after a failed {@see self::clientSecret()}.
     */
    public function failed(): bool
    {
        return $this->failed;
    }
}

<?php

/**
 * The protection of the website's client secret before the core stores it.
 *
 * Use case UC-01, steps 4 and 6. Requirements ANF-KERN-431 (the secret is stored outside the code,
 * readable only for the plugin, and never shown again in plain text) and ANF-KERN-602 (supplement N2:
 * new access data replace the previous ones in the same step).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, which owns the key: the core never sees it.
 *
 * The core hands the secret as entered to {@see self::protect()} and stores the result, together
 * with tenant domain, client ID and the identifier of the access data, in one write of the settings
 * (`client_secret`; {@see SettingsSource::write()}). Everything of the access data is thus stored at
 * once or not at all, in every system. {@see ClientSecretSource::clientSecret()} reads the stored
 * form back. The contract test `ClientSecretContract` of the core's tests checks both directions
 * against the binding's real storage.
 */
interface ClientSecretProtection
{
    /**
     * Tells whether a key is available to protect a secret.
     *
     * @return bool True if {@see self::protect()} can work; if not, the setup asks the administrator
     *              to provide a key in the host's configuration and stores nothing.
     */
    public function canProtect(): bool;
    /**
     * Protects a secret for storing.
     *
     * @param string $secret The client secret as entered.
     *
     * @return string The protected form: 1 to 4096 visible ASCII characters that contain the secret
     *                neither in plain text nor in a reversible encoding without the key; two
     *                protections of the same secret differ.
     *
     * @throws \RuntimeException If no key is available.
     */
    public function protect(
        #[\SensitiveParameter]
        string $secret
    ): string;
}

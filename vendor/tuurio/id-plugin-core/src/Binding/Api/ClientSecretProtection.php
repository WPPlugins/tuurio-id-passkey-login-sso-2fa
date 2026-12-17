<?php

/**
 * The protection of the website's client secret before the core stores it.
 *
 * Use case UC-01, steps 4 and 6, and error F8. Requirements ANF-KERN-431 (the secret is stored outside
 * the code, readable only for the plugin, and never shown again in plain text), ANF-KERN-602
 * (supplement N2: new access data replace the previous ones in the same step; (c): access data that
 * are not taken over yet are held only protected) and ANF-KERN-749 (d) (the access data of a new client
 * are proven before the takeover).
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
 *
 * {@see self::reveal()} reads a protected form the core holds before a takeover, for example the
 * secret of a new client during its proof (ANF-KERN-749 (d)). The plain secret exists then only for the
 * request to Tuurio; the core never stores, logs or shows it.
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
    /**
     * Reads a protected form back.
     *
     * Why it exists: before the core takes the access data of a new client over, it proves them with
     * Tuurio and with a probe sign-in of the acting administrator (ANF-KERN-749 (d), (e)); until then
     * the secret is held only in this protected form (ANF-KERN-602 (c), ANF-KERN-431). The one caller in
     * the core is the source of the held secret of that change, and the plain secret goes only into the
     * request to Tuurio's token endpoint; it is never logged, stored, shown or put into an exception.
     *
     * Not for the stored secret: {@see ClientSecretSource::clientSecret()} reads that one from where the
     * binding stores it. If this function fails, the change ends without a takeover, as without a key;
     * there is no fallback in plain text.
     *
     * @param string $protected A form {@see self::protect()} of this binding returned.
     *
     * @return string The secret as entered.
     *
     * @throws \RuntimeException If the form is not one of this binding or cannot be decrypted, for
     *                           example because the key changed.
     */
    public function reveal(
        #[\SensitiveParameter]
        string $protected
    ): string;
}

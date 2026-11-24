<?php

/**
 * The website's client secret at Tuurio.
 *
 * Use cases UC-12 and UC-01. Requirements ANF-KERN-304 (the code is redeemed with the website's
 * credentials), ANF-KERN-431 (the secret is stored outside the code, readable only for the plugin, and
 * never shown again in plain text) and ANF-KERN-602 (supplement N2: the access data are stored in one
 * step).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by the system binding, which also protects the stored secret (ANF-KERN-431).
 *
 * The setup stores the secret in the form {@see ClientSecretProtection::protect()} returned, in the
 * setting `client_secret` of the one write of the access data; the binding reads that setting and
 * turns it back into the secret. The core reads the secret only to authenticate at Tuurio's token
 * endpoint and never writes it to a log, a page or a report.
 */
interface ClientSecretSource
{
    /**
     * Returns the client secret.
     *
     * @return string The secret; empty if the setting `client_secret` holds none.
     *
     * @throws \RuntimeException If the stored secret cannot be decrypted.
     */
    public function clientSecret(): string;
}

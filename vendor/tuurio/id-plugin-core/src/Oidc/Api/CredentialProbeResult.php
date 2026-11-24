<?php

/**
 * The outcome of the probe of the website's access data.
 *
 * Use case UC-03 (D12). Requirement ANF-KERN-623.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

/**
 * Holds what Tuurio's answer proves.
 */
final class CredentialProbeResult
{
    /**
     * Tuurio checked the access data and refused only the code (`invalid_grant`).
     */
    public const ACCEPTED = 'accepted';
    /**
     * Tuurio refused the access data (`invalid_client`).
     */
    public const REJECTED = 'rejected';
    /**
     * Another answer, a server error or no answer: no proof either way.
     */
    public const NOT_CHECKED = 'not_checked';
    /**
     * The stored secret cannot be decrypted; nothing was sent.
     */
    public const SECRET_UNREADABLE = 'secret_unreadable';
    /**
     * No secret is stored; nothing was sent.
     */
    public const NO_SECRET = 'no_secret';
    /**
     * Creates the outcome.
     *
     * @param string      $outcome One of the constants of this class.
     * @param string|null $error   Tuurio's error code, if it sent a valid one.
     */
    public function __construct(public readonly string $outcome, public readonly ?string $error)
    {
    }
}

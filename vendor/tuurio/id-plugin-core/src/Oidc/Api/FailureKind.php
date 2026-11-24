<?php

/**
 * The kinds of failure of a flow to Tuurio.
 *
 * Use case UC-12, errors F1 to F9. Requirement ANF-KERN-501: one fixed message per kind of error.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Classifies a failure and names the message a person sees for it.
 */
enum FailureKind : string
{
    /**
     * The person cancelled at Tuurio, or Tuurio answered the authorization with an error (F1).
     */
    case Cancelled = 'cancelled';
    /**
     * The flow is unknown, used, expired or not bound to this browser; or Tuurio no longer accepts
     * the code (F2, F3).
     */
    case Expired = 'expired';
    /**
     * A check of Tuurio's answer failed (F2, F4, F5, F6).
     */
    case Rejected = 'rejected';
    /**
     * Tuurio could not be reached or answered with a server error (F9).
     */
    case Unreachable = 'unreachable';
    /**
     * Tuurio refused the code with `access_denied`, possibly because of the user limit (F8,
     * ANF-KERN-506).
     */
    case AccessDenied = 'access_denied';
    /**
     * The website is not connected to Tuurio.
     */
    case NotConfigured = 'not_configured';
    /**
     * The tenant's discovery or Tuurio's answer does not fit the configured connection, for example
     * another issuer or rejected client credentials.
     */
    case Misconfigured = 'misconfigured';
    /**
     * The system binding reports that the sign-in through Tuurio must not be used now
     * ({@see \TuurioId\Core\Binding\Api\SignInBlock}), for example while another extension of the
     * system has a second step of its own switched on. The person sees the neutral message of a
     * sign-in that is not possible at the moment; the binding tells the administrators why.
     */
    case Blocked = 'blocked';
    /**
     * Returns the message a person sees.
     *
     * @return UserMessage The fixed message of this kind.
     */
    public function userMessage(): UserMessage
    {
        return match ($this) {
            self::Cancelled => UserMessage::SignInCancelled,
            self::Expired => UserMessage::SignInExpired,
            self::Rejected, self::Misconfigured => UserMessage::SignInFailed,
            self::Unreachable => UserMessage::TuurioUnreachable,
            self::AccessDenied, self::Blocked => UserMessage::UserLimitReached,
            self::NotConfigured => UserMessage::SignInUnavailable,
        };
    }
}

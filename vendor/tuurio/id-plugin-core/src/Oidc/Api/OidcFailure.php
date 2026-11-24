<?php

/**
 * Failure of a flow to Tuurio.
 *
 * Use case UC-12, errors F1 to F9. Requirements ANF-KERN-501 (details go to the log, people see a
 * fixed message; of Tuurio's answers only error code, status, content type and length are kept) and
 * ANF-KERN-502 (a failure never signs anyone in).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Carries the kind of failure, a reason for the log and, if known, the flow it belongs to.
 *
 * The reason names the failed check only. It never contains a token, a code, a secret or a free text
 * from Tuurio such as `error_description` (ANF-KERN-501).
 */
final class OidcFailure extends \RuntimeException
{
    /**
     * The error code with which Tuurio refuses a scope the client of the website does not have.
     */
    public const SCOPE_REFUSED = 'invalid_scope';
    /**
     * The reason of a logout token that passed every check but was meant for exactly one other client
     * ID (ANF-KERN-635); the diagnosis looks for it in the log (D15).
     */
    public const OTHER_CLIENT = 'Logout token is for another client ID';
    /**
     * Creates the failure.
     *
     * @param FailureKind      $kind             The kind of failure.
     * @param string           $reason           The failed check, for the log.
     * @param FlowContext|null $context          The flow, if the failure happened after it was found.
     * @param string|null      $providerError    Tuurio's error code (`error`), if it sent a valid one.
     * @param string|null      $discoveredIssuer The `issuer` a tenant's discovery names when it differs
     *                                           from the configured one, so that setup and diagnosis
     *                                           can show Tuurio's spelling.
     * @param string|null      $otherClientId    The one other client ID a logout token was meant for,
     *                                           once every other check of the token passed
     *                                           (ANF-KERN-635); null otherwise.
     */
    public function __construct(public readonly \TuurioId\Core\Oidc\Api\FailureKind $kind, string $reason, public readonly ?\TuurioId\Core\Oidc\Api\FlowContext $context = null, public readonly ?string $providerError = null, public readonly ?string $discoveredIssuer = null, public readonly ?string $otherClientId = null)
    {
        parent::__construct($reason);
    }
    /**
     * Returns the same failure attached to its flow.
     *
     * @param FlowContext $context The flow.
     *
     * @return self A copy with the context.
     */
    public function withContext(\TuurioId\Core\Oidc\Api\FlowContext $context): self
    {
        return new self($this->kind, $this->getMessage(), $context, $this->providerError, $this->discoveredIssuer);
    }
    /**
     * Returns the message for the person.
     *
     * A scope Tuurio refuses is an error of the setup that the person cannot mend: the message says that
     * the sign-in is not fully set up and asks to tell the operator, without naming the cause
     * (ANF-KERN-505); the administrators learn the cause by e-mail and in the diagnosis.
     *
     * @return UserMessage The message of the kind, or {@see UserMessage::SignInNotSetUp}.
     */
    public function userMessage(): UserMessage
    {
        return $this->providerError === self::SCOPE_REFUSED ? UserMessage::SignInNotSetUp : $this->kind->userMessage();
    }
}

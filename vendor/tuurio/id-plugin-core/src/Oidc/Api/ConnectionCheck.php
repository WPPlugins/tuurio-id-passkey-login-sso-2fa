<?php

/**
 * The result of the check of the connection to a tenant.
 *
 * Use case UC-01, step 5, error F3. Requirements ANF-KERN-603 (the discovery of the tenant domain can
 * be loaded, its `issuer` is exactly that domain and not the main domain, and the key set holds a key
 * of an algorithm after E-09; only then is the website connected) and ANF-KERN-501 (one fixed message
 * per kind of error, details only in the log).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the three lines of the check and the message of the first line that failed.
 *
 * The lines follow one another: a line after a failed one is not checked and holds null. The system
 * binding shows {@see self::lines()} in their order, each with its result, and {@see self::$failure}
 * below them. The main domain never reaches the check, because no {@see \TuurioId\Core\Shared\Api\Issuer}
 * can name it.
 */
final class ConnectionCheck
{
    /**
     * Creates the result.
     *
     * @param bool             $reachable     True if a valid discovery document answered at the
     *                                        tenant domain.
     * @param bool|null        $tenantMatches True if its `issuer` is exactly the tenant domain; null
     *                                        if not checked.
     * @param bool|null        $signingKey    True if the key set holds an accepted key; null if not
     *                                        checked.
     * @param UserMessage|null $failure       The message of the failed line; null if all passed.
     * @param FailureKind|null $failureKind   The kind of the failure, for the log; null if all passed
     *                                        or not known.
     */
    private function __construct(public readonly bool $reachable, public readonly ?bool $tenantMatches, public readonly ?bool $signingKey, public readonly ?UserMessage $failure, public readonly ?\TuurioId\Core\Oidc\Api\FailureKind $failureKind)
    {
    }
    /**
     * Every line is in order.
     *
     * @return self The result.
     */
    public static function success(): self
    {
        return new self(\true, \true, \true, null, null);
    }
    /**
     * No tenant answers at the address: no answer, no JSON document, or a document that is
     * incomplete, names no valid issuer or names endpoints that are not `https://`.
     *
     * @param FailureKind|null $kind The kind of the failure, if known.
     *
     * @return self The result with {@see UserMessage::CheckNoTenant}.
     */
    public static function noTenant(?\TuurioId\Core\Oidc\Api\FailureKind $kind): self
    {
        return new self(\false, null, null, UserMessage::CheckNoTenant, $kind);
    }
    /**
     * A tenant answers, but its `issuer` is another address.
     *
     * @return self The result with {@see UserMessage::CheckIssuerMismatch}.
     */
    public static function otherIssuer(): self
    {
        return new self(\true, \false, null, UserMessage::CheckIssuerMismatch, \TuurioId\Core\Oidc\Api\FailureKind::Misconfigured);
    }
    /**
     * The tenant answers, but its key set cannot be loaded or holds no key of an algorithm after E-09.
     *
     * @param FailureKind|null $kind The kind of the failure, if known.
     *
     * @return self The result with {@see UserMessage::CheckNoKey}.
     */
    public static function noSigningKey(?\TuurioId\Core\Oidc\Api\FailureKind $kind): self
    {
        return new self(\true, \true, \false, UserMessage::CheckNoKey, $kind);
    }
    /**
     * Rebuilds a result from the message it carried, for example after it was kept between two
     * requests.
     *
     * @param UserMessage|null $failure The message of the failed line, or null if all passed.
     *
     * @return self The result, without the kind of the failure.
     *
     * @throws InvalidInput If the message is none of the check.
     */
    public static function fromFailure(?UserMessage $failure): self
    {
        return match ($failure) {
            null => self::success(),
            UserMessage::CheckNoTenant => self::noTenant(null),
            UserMessage::CheckIssuerMismatch => self::otherIssuer(),
            UserMessage::CheckNoKey => self::noSigningKey(null),
            default => throw new InvalidInput('The message is no result of the check of the connection'),
        };
    }
    /**
     * Tells whether every line is in order.
     *
     * @return bool True if the website may count as connected (ANF-KERN-603).
     */
    public function passed(): bool
    {
        return $this->failure === null;
    }
    /**
     * Returns the lines in the order the page shows them.
     *
     * @return list<array{UserMessage, bool|null}> Each line's label and its result: true in order,
     *                                             false failed, null not checked.
     */
    public function lines(): array
    {
        return [[UserMessage::CheckReachable, $this->reachable], [UserMessage::CheckTenant, $this->tenantMatches], [UserMessage::CheckSigningKey, $this->signingKey]];
    }
    /**
     * Returns the details for the log.
     *
     * @return array<string, bool|string|null> The three results, the failed line's message key and
     *                                         the kind of the failure; nothing of Tuurio's answer.
     */
    public function logDetails(): array
    {
        return ['reachable' => $this->reachable, 'tenant' => $this->tenantMatches, 'signing_key' => $this->signingKey, 'failure' => $this->failure?->value, 'kind' => $this->failureKind?->value];
    }
}

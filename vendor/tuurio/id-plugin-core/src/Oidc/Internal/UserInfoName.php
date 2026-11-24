<?php

/**
 * Reads the person's name from Tuurio's UserInfo endpoint, once, right after the sign-in.
 *
 * Use cases UC-10 (step 5a) and UC-12. Requirements ANF-KERN-143 (the display name of a new account from
 * the name Tuurio delivers through UserInfo; without one the default name; a failed request never
 * fails the sign-in), ANF-KERN-301 (the scope `profile` only for this), ANF-KERN-208 (the access token is
 * used for this one request and then discarded, never stored), ANF-KERN-433 (only the checked fields
 * `sub` and `name`, `given_name`, `family_name`), ANF-KERN-501 (of a failed answer only status, content
 * type and length go to the log) and STD-101 section 5.3.2 (the `sub` of the answer must be the `sub`
 * of the ID token, otherwise the answer is not used).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Oidc\Api\ProviderMetadata;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Asks UserInfo with the access token of the sign-in and returns the name, or null.
 *
 * The name is only shown, never used to find an account or to give rights (ANF-KERN-101). It is
 * trimmed, control characters become spaces, and a name longer than {@see self::MAX_CHARACTERS}
 * characters or one that is not valid UTF-8 counts as none. Tuurio names `name`; `given_name` and
 * `family_name` together count only if `name` is missing.
 */
final class UserInfoName
{
    /**
     * Longest name taken over, in characters; the limit of a new account's name.
     */
    public const MAX_CHARACTERS = 200;
    /**
     * Creates the reader.
     *
     * @param HttpFetcher     $fetcher The HTTP access.
     * @param LoggerInterface $logger  The log.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Internal\HttpFetcher $fetcher, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Returns the person's name as UserInfo names it.
     *
     * @param ProviderMetadata $metadata      The tenant's checked metadata.
     * @param string           $accessToken   The access token of the sign-in.
     * @param string           $tuurioSubject The `sub` of the checked ID token.
     *
     * @return string|null The name, or null if the discovery names no UserInfo endpoint, the request
     *                     fails, the answer is not a JSON object of the same `sub`, or it holds no
     *                     usable name.
     */
    public function name(
        ProviderMetadata $metadata,
        #[\SensitiveParameter]
        string $accessToken,
        string $tuurioSubject
    ): ?string
    {
        if ($metadata->userinfoEndpoint === null || $accessToken === '') {
            return null;
        }
        try {
            $result = $this->fetcher->get($metadata->userinfoEndpoint, 'application/json', 'Bearer ' . $accessToken);
        } catch (\Throwable) {
            // The lookup is optional: whatever keeps the request from being sent, an unreachable
            // service or an access token that is no valid header value, leaves the default name and
            // the sign-in goes on (ANF-KERN-143); only the message name is logged, never the token.
            $this->logger->notice('tuurio-id.userinfo.unreachable');
            return null;
        }
        if ($result->status !== 200 || $result->contentType !== 'application/json') {
            $this->logger->notice('tuurio-id.userinfo.refused', $result->logDetails());
            return null;
        }
        try {
            $claims = $result->json();
            if (StrictJson::requiredString($claims, 'sub') !== $tuurioSubject) {
                $this->logger->warning('tuurio-id.userinfo.other-subject', $result->logDetails());
                return null;
            }
            $name = StrictJson::optionalString($claims, 'name');
            if ($name === null || trim($name) === '') {
                $name = trim((StrictJson::optionalString($claims, 'given_name') ?? '') . ' ' . (StrictJson::optionalString($claims, 'family_name') ?? ''));
            }
        } catch (InvalidInput) {
            $this->logger->notice('tuurio-id.userinfo.refused', $result->logDetails());
            return null;
        }
        return self::clean($name);
    }
    /**
     * Returns a name fit to be shown, or null.
     *
     * @param string $name The name as delivered.
     *
     * @return string|null The name without control characters and surrounding spaces, or null if it is
     *                     empty, longer than {@see self::MAX_CHARACTERS} characters or not valid UTF-8.
     */
    public static function clean(string $name): ?string
    {
        if (preg_match('//u', $name) !== 1) {
            return null;
        }
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $name));
        return preg_match('/^.{1,' . self::MAX_CHARACTERS . '}$/Dsu', $name) === 1 ? $name : null;
    }
}

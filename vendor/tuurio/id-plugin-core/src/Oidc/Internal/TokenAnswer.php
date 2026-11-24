<?php

/**
 * What the token endpoint answered: the ID token, and the access token for one request to UserInfo.
 *
 * Use cases UC-10 (step 5a) and UC-12 (step 4). Requirements ANF-KERN-208 (the access token is used only
 * for the request to UserInfo in the same call and never stored) and ANF-KERN-143.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Internal;

/**
 * Holds both tokens for the rest of one completion of a flow; nothing keeps the object.
 */
final class TokenAnswer
{
    /**
     * Creates the answer.
     *
     * @param string      $idToken     The ID token, not yet checked.
     * @param string|null $accessToken The access token, or null if the answer named none.
     */
    public function __construct(
        public readonly string $idToken,
        #[\SensitiveParameter]
        public readonly ?string $accessToken
    )
    {
    }
}

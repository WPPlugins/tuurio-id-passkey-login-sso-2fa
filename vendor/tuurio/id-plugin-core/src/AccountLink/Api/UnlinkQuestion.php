<?php

/**
 * The question before a link is removed.
 *
 * Use case UC-21 steps 1 and 2, F1. Requirements ANF-KERN-121 (the question says what follows; for an
 * account with backend access also that a lock at Tuurio does not take its rights on the website),
 * ANF-KERN-123 (refused without another access path to the backend; otherwise a clear warning with the
 * emergency access) and ANF-KERN-429.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the texts to show, whether removing is possible, and the form's protection value.
 */
final class UnlinkQuestion
{
    /**
     * Creates the question.
     *
     * @param AccountRef        $account             The linked account.
     * @param bool              $allowed             False if removing would leave no access path to the
     *                                               backend; then the page shows no form.
     * @param list<UserMessage> $texts               The texts, in the order to show.
     * @param bool              $renewedSignInNeeded True if the account has backend access, so the
     *                                               administrator signs in again first.
     * @param FormToken|null    $formToken           The protection value; null if not allowed.
     */
    public function __construct(
        public readonly AccountRef $account,
        public readonly bool $allowed,
        /** @var list<UserMessage> The texts, in the order to show. */
        public readonly array $texts,
        public readonly bool $renewedSignInNeeded,
        public readonly ?FormToken $formToken
    )
    {
    }
    /**
     * Returns the cookies the page sets.
     *
     * @return list<string> The `Set-Cookie` values; empty without a form.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}

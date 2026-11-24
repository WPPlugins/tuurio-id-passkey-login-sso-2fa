<?php

/**
 * What the confirmation page of a link shows.
 *
 * Use case UC-11 step 5, F5. Requirements ANF-KERN-107 (opening links nothing; the page names the
 * Tuurio account with its address at Tuurio and the website account; confirming is a request of its
 * own; declining is possible), ANF-KERN-108 (in another browser a renewed sign-in comes first) and
 * ANF-KERN-429 (the form carries a protection value), ANF-KERN-432 (3) and ANF-KERN-428 (the page sends no
 * origin, loads nothing from elsewhere and cannot be embedded).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds one of three states: the link is not valid, a renewed sign-in is needed, or the question with
 * both accounts. It never holds the value of the link.
 */
final class ConfirmationPage
{
    /**
     * The link is not valid (any more); only the message is shown.
     */
    public const INVALID = 'invalid';
    /**
     * The link was opened in another browser; a renewed sign-in with the same Tuurio account is needed.
     */
    public const RENEWED_SIGN_IN = 'renewed_sign_in';
    /**
     * Both accounts and the form to confirm or decline.
     */
    public const CONFIRM = 'confirm';
    /**
     * Creates the page; use the named constructors.
     *
     * @param string               $state         One of the constants of this class.
     * @param UserMessage          $message       The main text.
     * @param FormToken|null       $formToken     The protection value, only for {@see self::CONFIRM}.
     * @param TuurioAccountId|null $tuurioAccount The Tuurio account.
     * @param string|null          $tuurioEmail   Its address at Tuurio.
     * @param AccountRef|null      $account       The website account.
     * @param string|null          $accountName   Its display name.
     * @param string|null          $accountEmail  Its stored address.
     */
    private function __construct(public readonly string $state, public readonly UserMessage $message, public readonly ?FormToken $formToken = null, public readonly ?TuurioAccountId $tuurioAccount = null, public readonly ?string $tuurioEmail = null, public readonly ?AccountRef $account = null, public readonly ?string $accountName = null, public readonly ?string $accountEmail = null)
    {
    }
    /**
     * Returns the page of a link that is not valid.
     *
     * @return self The page with {@see UserMessage::LinkRequestInvalid}.
     */
    public static function invalid(): self
    {
        return new self(self::INVALID, UserMessage::LinkRequestInvalid);
    }
    /**
     * Returns the page that asks for a renewed sign-in.
     *
     * @return self The page with {@see UserMessage::LinkRenewedSignInNeeded}.
     */
    public static function renewedSignIn(): self
    {
        return new self(self::RENEWED_SIGN_IN, UserMessage::LinkRenewedSignInNeeded);
    }
    /**
     * Returns the question with both accounts.
     *
     * @param FormToken       $formToken     The protection value.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string|null     $tuurioEmail   Its address at Tuurio.
     * @param AccountRef      $account       The website account.
     * @param string          $accountName   Its display name.
     * @param string|null     $accountEmail  Its stored address.
     *
     * @return self The page with {@see UserMessage::LinkConfirmQuestion}.
     */
    public static function confirm(FormToken $formToken, TuurioAccountId $tuurioAccount, ?string $tuurioEmail, AccountRef $account, string $accountName, ?string $accountEmail): self
    {
        return new self(self::CONFIRM, UserMessage::LinkConfirmQuestion, $formToken, $tuurioAccount, $tuurioEmail, $account, $accountName, $accountEmail);
    }
    /**
     * Returns the headers the answer that shows the page must carry, in every state.
     *
     * @return array<string, string> No origin, nothing loaded from elsewhere, no embedding, not cached
     *                               ({@see PageHeaders::forCorePage()}, ANF-KERN-428, ANF-KERN-432 (3)).
     */
    public function headers(): array
    {
        return PageHeaders::forCorePage();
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

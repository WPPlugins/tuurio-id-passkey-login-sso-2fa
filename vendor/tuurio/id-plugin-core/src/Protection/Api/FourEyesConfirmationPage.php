<?php

/**
 * What the confirmation page shows for a link opened in this browser.
 *
 * Use case UC-25 F6; UC-09 F1, F2; UC-21 F3. Requirements ANF-KERN-425 (only the confirmation runs the
 * operation), ANF-KERN-107 (opening runs nothing; the page shows what happens and asks for an explicit
 * confirmation sent as a request of its own), ANF-KERN-108 (in another browser a renewed sign-in with
 * the same Tuurio account first), ANF-KERN-428, ANF-KERN-429 and ANF-KERN-432 (headers, form with a
 * protection value, nothing from other sites).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The question, the form that signs in again first, or nothing.
 *
 * With {@see self::STATE_CONFIRM} the system binding shows {@see self::question()}, the summary and a
 * form sent with `POST` to its address that calls {@see FourEyesApproval::confirm()}: hidden field
 * {@see FormTokens::FIELD} with {@see self::$formToken} and buttons with
 * {@see FourEyesApproval::CHOICE_FIELD} set to {@see FourEyesApproval::CHOICE_CONFIRM} or
 * {@see FourEyesApproval::CHOICE_REJECT}. With {@see self::STATE_SIGN_IN} it shows
 * {@see UserMessage::FourEyesConfirmSignInFirst} and the button {@see FourEyesApproval::CHOICE_SIGN_IN}
 * (and the reject button). With {@see self::STATE_NONE} it shows only
 * {@see UserMessage::FourEyesLinkInvalid}. The answer always carries {@see self::headers()}.
 */
final class FourEyesConfirmationPage
{
    /**
     * The link may be confirmed in this browser.
     */
    public const STATE_CONFIRM = 'confirm';
    /**
     * Another browser: sign in again first.
     */
    public const STATE_SIGN_IN = 'sign_in';
    /**
     * No link is open in this browser.
     */
    public const STATE_NONE = 'none';
    /**
     * Creates the page.
     *
     * @param string                $state     One of the states.
     * @param FormToken|null        $formToken The protection value of the form.
     * @param OperationRequest|null $request   The operation to confirm.
     * @param AccountRef|null       $requester Who asked for it.
     */
    private function __construct(public readonly string $state, public readonly ?\TuurioId\Core\Protection\Api\FormToken $formToken, public readonly ?\TuurioId\Core\Protection\Api\OperationRequest $request, public readonly ?AccountRef $requester)
    {
    }
    /**
     * The question in the requester's browser.
     *
     * @param FormToken        $formToken The protection value.
     * @param OperationRequest $request   The operation.
     * @param AccountRef       $requester Who asked for it.
     *
     * @return self The page.
     */
    public static function confirm(\TuurioId\Core\Protection\Api\FormToken $formToken, \TuurioId\Core\Protection\Api\OperationRequest $request, AccountRef $requester): self
    {
        return new self(self::STATE_CONFIRM, $formToken, $request, $requester);
    }
    /**
     * The form that starts the renewed sign-in in another browser.
     *
     * @param FormToken        $formToken The protection value.
     * @param OperationRequest $request   The operation.
     * @param AccountRef       $requester Who asked for it.
     *
     * @return self The page.
     */
    public static function signInFirst(\TuurioId\Core\Protection\Api\FormToken $formToken, \TuurioId\Core\Protection\Api\OperationRequest $request, AccountRef $requester): self
    {
        return new self(self::STATE_SIGN_IN, $formToken, $request, $requester);
    }
    /**
     * No open link.
     *
     * @return self The page.
     */
    public static function none(): self
    {
        return new self(self::STATE_NONE, null, null, null);
    }
    /**
     * Returns the question.
     *
     * @return UserMessage {@see UserMessage::FourEyesConfirmQuestion}.
     */
    public function question(): UserMessage
    {
        return UserMessage::FourEyesConfirmQuestion;
    }
    /**
     * Returns the headers of the answer.
     *
     * @return array<string, string> The headers of every page the core delivers ({@see PageHeaders}).
     */
    public function headers(): array
    {
        return \TuurioId\Core\Protection\Api\PageHeaders::forCorePage();
    }
    /**
     * Returns the cookies the answer sets.
     *
     * @return list<string> The binding cookie of the protection value, if there is a form.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}

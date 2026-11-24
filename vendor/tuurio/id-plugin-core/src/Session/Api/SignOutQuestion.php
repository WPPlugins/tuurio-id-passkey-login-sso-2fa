<?php

/**
 * Result of signing out of the website: whether and how to ask about the sign-out at Tuurio.
 *
 * Use case UC-13, steps 2 and 3. Requirements ANF-KERN-205 (the website session ends at once; then
 * the question with the sentence about its consequence; the answer that ends the session sends
 * `Clear-Site-Data: "cache"`), ANF-KERN-428, ANF-KERN-429, ANF-KERN-432 and ANF-KERN-610.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\PageHeaders;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Tells the system binding what to show after {@see SignOut::signOut()}.
 *
 * {@see self::STATE_ASK}: the binding shows the question page in the host's markup with the texts
 * {@see UserMessage::SignOutQuestion}, {@see UserMessage::SignOutConsequence} and, next to "Yes",
 * {@see UserMessage::SignOutConfirmationNote}; `%1$s` is {@see self::$serviceName}, or the text of
 * {@see UserMessage::ServiceNeutral} if it is null. The form is sent with `POST` to the binding's
 * address that calls {@see SignOut::answer()}, with the hidden field {@see FormTokens::FIELD} set to
 * the form token's value and a button for each value of {@see SignOut::CHOICE_FIELD}.
 * {@see self::STATE_SIGNED_OUT}: the website session ended, but no question can be asked; the
 * binding shows {@see self::$message}. In both states the binding sends {@see self::headers()} and
 * {@see self::setCookies()} with the page. {@see self::STATE_NONE} and
 * {@see self::STATE_NOT_THROUGH_TUURIO}: the core did nothing; the binding signs out as the host does.
 */
final class SignOutQuestion
{
    /**
     * The request belongs to no session.
     */
    public const STATE_NONE = 'none';
    /**
     * The session did not begin through Tuurio; the core leaves it to the host.
     */
    public const STATE_NOT_THROUGH_TUURIO = 'not_through_tuurio';
    /**
     * The website session ended; the binding asks about the sign-out at Tuurio.
     */
    public const STATE_ASK = 'ask';
    /**
     * The website session ended; no question can be asked.
     */
    public const STATE_SIGNED_OUT = 'signed_out';
    /**
     * The texts of the question in the order the binding shows them: the question, the sentence about
     * its consequence, the "Yes" button with the note that the sign-out is confirmed only on the return
     * directly after it, so the note is read before the form is sent (ANF-KERN-205 (5)), and the "No"
     * button.
     */
    public const ASK_TEXTS = [UserMessage::SignOutQuestion, UserMessage::SignOutConsequence, UserMessage::SignOutYes, UserMessage::SignOutConfirmationNote, UserMessage::SignOutNo];
    /**
     * Creates the result.
     *
     * @param string           $state       One of the `STATE_` constants.
     * @param FormToken|null   $formToken   The protection value of the question's form, for
     *                                      {@see self::STATE_ASK}.
     * @param string|null      $serviceName The name of the sign-in service for `%1$s`, or null for
     *                                      the neutral wording (ANF-KERN-610).
     * @param UserMessage|null $message     The message for {@see self::STATE_SIGNED_OUT}.
     */
    private function __construct(public readonly string $state, public readonly ?FormToken $formToken = null, public readonly ?string $serviceName = null, public readonly ?UserMessage $message = null)
    {
    }
    /**
     * The request belongs to no session.
     *
     * @return self The result.
     */
    public static function none(): self
    {
        return new self(self::STATE_NONE);
    }
    /**
     * The session did not begin through Tuurio.
     *
     * @return self The result.
     */
    public static function notThroughTuurio(): self
    {
        return new self(self::STATE_NOT_THROUGH_TUURIO);
    }
    /**
     * The website session ended; ask about the sign-out at Tuurio.
     *
     * @param FormToken   $formToken   The protection value of the form.
     * @param string|null $serviceName The name of the sign-in service, or null.
     *
     * @return self The result.
     */
    public static function ask(FormToken $formToken, ?string $serviceName): self
    {
        return new self(self::STATE_ASK, $formToken, $serviceName);
    }
    /**
     * The website session ended without a question.
     *
     * @param UserMessage $message The message to show.
     *
     * @return self The result.
     */
    public static function signedOut(UserMessage $message): self
    {
        return new self(self::STATE_SIGNED_OUT, null, null, $message);
    }
    /**
     * Returns the headers the page sends.
     *
     * @return array<string, string> The page headers with `Clear-Site-Data: "cache"` once the website
     *                               session ended; empty if the core did nothing.
     */
    public function headers(): array
    {
        return $this->state === self::STATE_ASK || $this->state === self::STATE_SIGNED_OUT ? PageHeaders::forSignOut() : [];
    }
    /**
     * Returns the texts the binding shows, in their order.
     *
     * @return list<UserMessage> {@see self::ASK_TEXTS} while asking, the one message after a sign-out
     *                           without question, and nothing otherwise.
     */
    public function texts(): array
    {
        return match ($this->state) {
            self::STATE_ASK => self::ASK_TEXTS,
            self::STATE_SIGNED_OUT => $this->message === null ? [] : [$this->message],
            default => [],
        };
    }
    /**
     * Returns the cookies the page sends.
     *
     * @return list<string> The binding cookie of the question's form, if there is a form.
     */
    public function setCookies(): array
    {
        return $this->formToken === null ? [] : [$this->formToken->bindingCookie];
    }
}

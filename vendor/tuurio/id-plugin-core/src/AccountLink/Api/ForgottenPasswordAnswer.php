<?php

/**
 * The core's answer to "forgot password" when the host's own e-mail carries the hint.
 *
 * Use cases UC-17 F1, UC-21 F2, UC-22 F2. Requirements ANF-KERN-402 (for a linked account no link to set
 * a password, only the hint to the recovery at Tuurio) and ANF-KERN-613 (texts through the host's
 * translation); ANF-T3-206 (the binding replaces the host's e-mail with the hint, so the person gets one
 * e-mail, not two).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Holds the decision and, for a linked account, the texts of the hint.
 *
 * Only {@see ForgottenPassword::HOST_SENDS_HINT} carries texts. The binding translates subject and body
 * like every {@see UserMessage}, puts the parameters in for `%1$s`, `%2$s` and so on, encodes them for
 * the e-mail and sends the result in place of the host's e-mail: the host's link to set a password must
 * not be part of it.
 *
 * Example:
 *
 * ```php
 * $answer = $forgotten->handleForHostMail($account);
 * if ($answer->result === ForgottenPassword::HOST_SENDS_HINT) {
 *     // replace subject and text of the host's e-mail with $answer->subject and $answer->body
 * }
 * ```
 */
final class ForgottenPasswordAnswer
{
    /**
     * Values for `%1$s`, `%2$s` and so on in both texts, in the order of their numbers.
     *
     * @var list<string>
     */
    public readonly array $parameters;
    /**
     * Creates the answer; use the named constructors.
     *
     * @param string           $result  One of {@see ForgottenPassword::HOST_MAY_SEND},
     *                                  {@see ForgottenPassword::HOST_SENDS_HINT} and
     *                                  {@see ForgottenPassword::REFUSED}.
     * @param UserMessage|null $subject The subject of the hint, only for a linked account.
     * @param UserMessage|null $body    The text of the hint, only for a linked account.
     * @param MailValues       $values  The values of both texts, named by what they hold; empty
     *                                  without texts.
     *
     * @throws \LogicException If the values do not fit the texts.
     */
    private function __construct(public readonly string $result, public readonly ?UserMessage $subject, public readonly ?UserMessage $body, public readonly MailValues $values)
    {
        $this->parameters = $subject === null || $body === null ? [] : $values->parametersFor($subject, $body);
    }
    /**
     * Returns the answer that lets the host send its own e-mail unchanged.
     *
     * @return self The answer {@see ForgottenPassword::HOST_MAY_SEND} without texts.
     */
    public static function hostMaySend(): self
    {
        return new self(\TuurioId\Core\AccountLink\Api\ForgottenPassword::HOST_MAY_SEND, null, null, MailValues::none());
    }
    /**
     * Returns the answer that lets the host send nothing.
     *
     * @return self The answer {@see ForgottenPassword::REFUSED} without texts.
     */
    public static function refused(): self
    {
        return new self(\TuurioId\Core\AccountLink\Api\ForgottenPassword::REFUSED, null, null, MailValues::none());
    }
    /**
     * Returns the answer for a linked account: the host sends the hint instead of its own text.
     *
     * @param UserMessage $subject The subject of the hint.
     * @param UserMessage $body    The text of the hint; it contains no link to set a password.
     * @param MailValues  $values  The values of both texts, named by what they hold.
     *
     * @return self The answer {@see ForgottenPassword::HOST_SENDS_HINT} with the texts.
     *
     * @throws \LogicException If the values do not fit the texts.
     */
    public static function hostSendsHint(UserMessage $subject, UserMessage $body, MailValues $values): self
    {
        return new self(\TuurioId\Core\AccountLink\Api\ForgottenPassword::HOST_SENDS_HINT, $subject, $body, $values);
    }
}

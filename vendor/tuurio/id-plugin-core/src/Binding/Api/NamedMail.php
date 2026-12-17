<?php

/**
 * Sending an e-mail of the core with named values.
 *
 * Use cases UC-08, UC-22 and every other use case that sends an e-mail. Requirements ANF-KERN-616
 * (the core builds the parts of an e-mail), ANF-KERN-613 (each placeholder of a text declares what it
 * holds) and ANF-KERN-703 (modules work together through declared interfaces).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Hands an e-mail with named values to the {@see Mailer} of the system binding.
 *
 * Why: the modules of the core name the data of an occasion ({@see MailValues}); the texts decide
 * where each value stands. This is the one place of the core that turns the named values into the
 * list the binding takes, so no module builds that list by hand. Recipient, sending and its failure
 * stay as the {@see Mailer} defines them; a set of values that does not fit the texts throws before
 * anything is sent.
 *
 * Example:
 *
 * ```php
 * $sent = NamedMail::toAccount($mailer, $account, UserMessage::UnlinkNoticeSubject, UserMessage::UnlinkNoticeBody,
 *     MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $issuer));
 * ```
 */
final class NamedMail
{
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Sends an e-mail to the address the website stores for an account.
     *
     * @param Mailer      $mailer  The binding's mailer.
     * @param AccountRef  $account The account.
     * @param UserMessage $subject The subject line.
     * @param UserMessage $body    The text of the e-mail.
     * @param MailValues  $values  The values of both texts, named by what they hold.
     *
     * @return bool The answer of {@see Mailer::sendToAccount()}.
     *
     * @throws \LogicException If the values do not fit the texts ({@see MailValues::parametersFor()}).
     */
    public static function toAccount(\TuurioId\Core\Binding\Api\Mailer $mailer, AccountRef $account, UserMessage $subject, UserMessage $body, MailValues $values): bool
    {
        return $mailer->sendToAccount($account, $subject, $body, $values->parametersFor($subject, $body));
    }
    /**
     * Sends an e-mail to an address the account had before (ANF-KERN-126 and ANF-KERN-128).
     *
     * @param Mailer      $mailer  The binding's mailer.
     * @param string      $address The previous address.
     * @param AccountRef  $account The account that had it.
     * @param UserMessage $subject The subject line.
     * @param UserMessage $body    The text of the e-mail.
     * @param MailValues  $values  The values of both texts, named by what they hold.
     *
     * @return bool The answer of {@see Mailer::sendToAddress()}.
     *
     * @throws \LogicException If the values do not fit the texts ({@see MailValues::parametersFor()}).
     */
    public static function toAddress(\TuurioId\Core\Binding\Api\Mailer $mailer, string $address, AccountRef $account, UserMessage $subject, UserMessage $body, MailValues $values): bool
    {
        return $mailer->sendToAddress($address, $account, $subject, $body, $values->parametersFor($subject, $body));
    }
}

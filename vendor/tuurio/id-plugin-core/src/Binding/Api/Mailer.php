<?php

/**
 * E-mail to the stored address of a website account.
 *
 * Use case UC-08, step 5. Requirements ANF-KERN-111 (after every link a notification goes through the
 * plugin to the address of the linked website account) and ANF-KERN-613 (texts through the host's
 * translation); an e-mail after the effective write may fail without undoing it.
 * Use case UC-22 with ANF-KERN-126 (warn the address stored when a change is detected)
 * and ANF-KERN-128 (after an address was taken over, the previous address is told
 * too, without the new one).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Implemented by the system binding on top of the host's e-mail function.
 *
 * The core names the account and the texts; the binding looks up the address the website stores for
 * the account, never an address from Tuurio, translates the texts and sends the e-mail in the host's
 * way. It reports a failure instead of throwing, so the core can log it. Only for a change of address
 * does the core name an address itself: the one the website stored before for the same account
 * ({@see self::sendToAddress()}). The contract test `MailerContract` holds what can be checked without
 * reading a mailbox.
 *
 * The area of an e-mail (ANF-KERN-737): the core sends every e-mail in the request of its occasion, so
 * the binding takes sender, language and template from the area of that request
 * ({@see SiteAreas::currentArea()}). An e-mail sent without a request, from the regular run, belongs to
 * the main area, the first of {@see SiteAreas::areas()}.
 */
interface Mailer
{
    /**
     * Sends an e-mail to the address the website stores for an account.
     *
     * @param AccountRef   $account    The account.
     * @param UserMessage  $subject    The subject line.
     * @param UserMessage  $body       The text of the e-mail.
     * @param list<string> $parameters Values for `%1$s`, `%2$s` and so on in both texts; the binding
     *                                 encodes them for the e-mail.
     *
     * @return bool True if the host accepted the e-mail for sending; false if the account has no
     *              stored address or sending failed.
     */
    public function sendToAccount(AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool;
    /**
     * Sends an e-mail to an address the account had before, in the language and with the name of that
     * account.
     *
     * The core uses it only for the previous address when it detects a pending change (ANF-KERN-126)
     * or has taken over a new one (ANF-KERN-128). A concurrent confirmation must not redirect a warning.
     *
     * @param string       $address    The previous address.
     * @param AccountRef   $account    The account that had it.
     * @param UserMessage  $subject    The subject line.
     * @param UserMessage  $body       The text of the e-mail.
     * @param list<string> $parameters Values for `%1$s`, `%2$s` and so on in both texts.
     *
     * @return bool True if the host accepted the e-mail for sending; false if the address is no e-mail
     *              address or sending failed.
     */
    public function sendToAddress(string $address, AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool;
}

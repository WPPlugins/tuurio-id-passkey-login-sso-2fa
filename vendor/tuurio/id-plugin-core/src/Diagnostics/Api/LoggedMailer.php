<?php

/**
 * Every e-mail the host accepted stands in the log, with its kind and recipient account.
 *
 * Use cases UC-10, UC-21, UC-24, UC-25 and UC-30. Requirement ANF-KERN-631 (the log shows what the
 * plugin did; no content of a mail and no address in it); one write path for the
 * entry of a sent mail, whichever module sends it.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Wraps the binding's mailer and logs each e-mail the host accepted as `mail.sent`.
 *
 * The system binding hands this wrapper, not its own mailer, to every service of the core, so each
 * e-mail of the plugin is logged once, at one place: the administrators' e-mails, the notices to an
 * account and the confirmation links alike. The entry names the kind of the e-mail (the key of its
 * subject) and the recipient account; never the text, the values or the address. A failed e-mail is
 * logged by the module that sent it, which knows what the failure means. A failing log changes no
 * dispatch (the guarded logger).
 *
 * Example:
 *
 * ```php
 * $mailer = new LoggedMailer($bindingMailer, $log);
 * NamedMail::toAccount($mailer, $account, UserMessage::TestMailSubject, UserMessage::TestMailBody, MailValues::website($home)->with(MessagePlaceholder::Link, $diagnosis));
 * ```
 */
final class LoggedMailer implements Mailer
{
    /**
     * The log, guarded so that a failing log changes no dispatch.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the wrapper.
     *
     * @param Mailer          $mailer The binding's mailer.
     * @param LoggerInterface $logger The binding's log.
     */
    public function __construct(private readonly Mailer $mailer, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param AccountRef   $account    The account.
     * @param UserMessage  $subject    The subject line.
     * @param UserMessage  $body       The text of the e-mail.
     * @param list<string> $parameters Values for the placeholders of both texts.
     */
    public function sendToAccount(AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        return $this->logged($this->mailer->sendToAccount($account, $subject, $body, $parameters), $account, $subject);
    }
    /**
     * {@inheritDoc}
     *
     * @param string       $address    The previous address; it is not logged.
     * @param AccountRef   $account    The account that had it.
     * @param UserMessage  $subject    The subject line.
     * @param UserMessage  $body       The text of the e-mail.
     * @param list<string> $parameters Values for the placeholders of both texts.
     */
    public function sendToAddress(string $address, AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        return $this->logged($this->mailer->sendToAddress($address, $account, $subject, $body, $parameters), $account, $subject);
    }
    /**
     * Logs an accepted e-mail.
     *
     * @param bool        $accepted True if the host accepted the e-mail.
     * @param AccountRef  $account  The recipient account.
     * @param UserMessage $subject  The subject, whose key names the kind of the e-mail.
     *
     * @return bool The answer of the binding, unchanged.
     */
    private function logged(bool $accepted, AccountRef $account, UserMessage $subject): bool
    {
        if ($accepted) {
            $this->logger->info('tuurio-id.mail.sent', ['account' => $account->id, 'pool' => $account->pool, 'message' => $subject->value]);
        }
        return $accepted;
    }
}

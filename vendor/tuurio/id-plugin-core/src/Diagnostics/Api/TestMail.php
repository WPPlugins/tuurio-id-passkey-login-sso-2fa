<?php

/**
 * Check D13 of the diagnosis: on request, a test e-mail to the own address of the signed-in
 * administrator.
 *
 * Use case UC-03 (D13). Requirements ANF-KERN-621 D13 and (4) (the e-mail goes only to the address of
 * the signed-in administrator, to no other, and the result of sending it is shown) and ANF-KERN-505
 * (2) (a website that cannot send e-mails shows it in the diagnosis); one definition
 * of an administrator, {@see Diagnosis::administrator()}.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Sends the e-mail to the account of the current session through {@see Mailer::sendToAccount()}, so
 * no address from a form or a setting can be the recipient.
 *
 * The binding calls {@see self::send()} only for a form `POST` with a valid protection value
 * (ANF-KERN-429), as for every action.
 */
final class TestMail
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D13';
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the check.
     *
     * @param HostSessions     $sessions The current session.
     * @param AccountDirectory $accounts The rights of its account.
     * @param Mailer           $mailer   The binding's e-mail.
     * @param SiteContext      $site     The website's address, named in the e-mail.
     * @param Clock            $clock    The current time.
     * @param LoggerInterface  $logger   The binding's log.
     * @param AdministratorMail|null $pages The pages an e-mail leads to; without it the e-mail leads
     *                                      to the website.
     */
    public function __construct(private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly Clock $clock, LoggerInterface $logger, private readonly ?AdministratorMail $pages = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Sends the test e-mail.
     *
     * @return DiagnosisResult|null The result, or null if the person is no administrator of the
     *                              installation, so that nothing was sent.
     */
    public function send(): ?\TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        $account = \TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts);
        if ($account === null) {
            $this->logger->notice('tuurio-id.diagnosis.test-mail.refused', ['reason' => 'no administrator of the installation']);
            return null;
        }
        $address = $this->site->currentSite()->baseUrl;
        try {
            $sent = NamedMail::toAccount($this->mailer, $account, UserMessage::TestMailSubject, UserMessage::TestMailBody, MailValues::website($address)->with(MessagePlaceholder::Link, $this->pages?->pageAddress(AdminPage::Diagnosis) ?? '' ?: $address));
        } catch (\Throwable) {
            $sent = \false;
        }
        $this->logger->info('tuurio-id.diagnosis.test-mail', ['account' => $account->id, 'pool' => $account->pool, 'sent' => $sent]);
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, $sent ? \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok : \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, $sent ? UserMessage::DiagnosisTestMailSent : UserMessage::DiagnosisTestMailFailed, ['sent' => $sent ? 'yes' : 'no'], $this->clock->now(), 'e-mail of the website');
    }
}

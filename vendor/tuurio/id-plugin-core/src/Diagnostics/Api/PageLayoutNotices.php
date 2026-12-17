<?php

/**
 * The e-mail to the administrators when a page of the plugin could not use the page template of the theme.
 *
 * Use cases UC-11 and UC-13. Requirements of the system bindings that show the plugin's pages in the
 * theme's template and fall back to a simple layout, for example ANF-WP-413, with ANF-KERN-631 (the
 * notice is logged) and ANF-KERN-703 (the core holds no term of a host system: the binding names the
 * cause, the e-mail speaks of extensions, the theme and its template).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Mails every account with access to the administration once per cause, and forgets a cause the
 * binding reports as ended, so that its next occurrence is mailed anew.
 *
 * Errors: `\RuntimeException` of the binding's store passes through {@see self::report()}. Side
 * effects: an entry of {@see AdministratorMail::CASES}, e-mails, log entries.
 *
 * Example:
 *
 * ```php
 * $notices->report('template:theme//page', 'https://shop.example');
 * $notices->ended('template:theme//page');
 * ```
 */
final class PageLayoutNotices
{
    /**
     * The prefix of the cases in the administrator mail.
     */
    private const CASE_PREFIX = 'page-layout:';
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param AdministratorMail $mail           The e-mail to the administrators.
     * @param LoggerInterface   $logger         The core's log.
     * @param string|null       $supportAddress The support address of the plugin (ANF-KERN-711); null
     *                                          names the provider's general support.
     */
    public function __construct(private readonly AdministratorMail $mail, LoggerInterface $logger, private readonly ?string $supportAddress = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Mails the administrators about a cause, once while it lasts.
     *
     * @param string $cause          The binding's identifier of the cause, for example the template.
     * @param string $websiteAddress The website's address for the e-mail.
     *
     * @return bool True if the e-mail went out now; false if it went out before or reached nobody, in
     *              which case the next occurrence tries again.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function report(string $cause, string $websiteAddress): bool
    {
        $result = $this->mail->sendOnce(self::CASE_PREFIX . $cause, 'reported', AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::PageLayoutMailSubject, UserMessage::PageLayoutMailBody, MailValues::website($websiteAddress)->with(MessagePlaceholder::Link, $this->mail->pageAddress(AdminPage::Diagnosis) ?: $websiteAddress)->with(MessagePlaceholder::Link, \TuurioId\Core\Diagnostics\Api\Incident::supportAddress($this->supportAddress)));
        if ($result === null) {
            return \false;
        }
        $this->logger->warning('tuurio-id.page-layout.reported', ['sent' => $result['sent'], 'failed' => $result['failed']]);
        return $result['sent'] > 0;
    }
    /**
     * Ends a cause: its next occurrence is mailed again.
     *
     * @param string $cause The binding's identifier of the cause, as given to {@see self::report()}.
     */
    public function ended(string $cause): void
    {
        $this->mail->endCase(self::CASE_PREFIX . $cause);
    }
}

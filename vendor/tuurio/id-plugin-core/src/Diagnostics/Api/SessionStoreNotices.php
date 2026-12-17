<?php

/**
 * The e-mail to the administrators when another extension keeps the sign-in sessions in place of the host system.
 *
 * Use cases UC-03 and UC-12. Requirements of the system bindings whose sessions another extension can
 * move into a store of its own, for example ANF-WP-301: the binding then deactivates the plugin, and the
 * administrators learn which extension it was and what their options are. With ANF-KERN-631 (the notice is logged),
 * ANF-KERN-711 (the support address of the plugin) and ANF-KERN-703 (the core holds no term of a host
 * system: the binding detects the case, the e-mail speaks of extensions, the theme and the system).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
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
 * $notices->report('replaced', 'https://shop.example', 'Example sessions 1.2.0');
 * $notices->ended('replaced');
 * ```
 */
final class SessionStoreNotices
{
    /**
     * The prefix of the cases in the administrator mail.
     */
    private const CASE_PREFIX = 'session-store:';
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
     * @param string $cause          The binding's identifier of the cause.
     * @param string $websiteAddress The website's address for the e-mail.
     * @param string $extensions     The names of the extensions that keep the sessions, as the binding
     *                               found them, or its words for an extension it could not name.
     *
     * @return bool True if the e-mail went out now; false if it went out before or reached nobody, in
     *              which case the next occurrence tries again.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function report(string $cause, string $websiteAddress, string $extensions): bool
    {
        $result = $this->mail->sendOnce(self::CASE_PREFIX . $cause, 'reported', AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::SessionStoreMailSubject, UserMessage::SessionStoreMailBody, MailValues::website($websiteAddress)->with(MessagePlaceholder::ExtensionName, $extensions)->with(MessagePlaceholder::Link, \TuurioId\Core\Diagnostics\Api\Incident::supportAddress($this->supportAddress)));
        if ($result === null) {
            return \false;
        }
        $this->logger->warning('tuurio-id.session-store.reported', ['sent' => $result['sent'], 'failed' => $result['failed']]);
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

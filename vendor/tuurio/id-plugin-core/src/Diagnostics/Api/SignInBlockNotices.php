<?php

/**
 * The e-mail to the administrators when the system binding begins to block the sign-in through Tuurio.
 *
 * Use case UC-03, step 2. Requirements of the system bindings that lock the sign-in through Tuurio in
 * a state of their system and mail the administrators once per occasion, for example ANF-WP-210, with
 * ANF-KERN-631 (the notice is logged) and ANF-KERN-703 (the core holds no term of a host system: what
 * blocks and how to end it, the binding says).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Mails every account with access to the administration once per cause of a block, and forgets a
 * cause that has gone, so that the next occasion is mailed anew.
 *
 * The binding reports the causes that block the sign-in now ({@see \TuurioId\Core\Binding\Api\SignInBlock}),
 * whenever it looks: when its system tells it of a change, and at its periodic run. A cause reported
 * for the first time is mailed, several of one report in one e-mail; a cause that is reported again
 * is not. The store's `add()` writes only if the entry is not there yet, so two requests that report
 * the same cause at the same moment send one e-mail. If the e-mail reaches nobody, the cause is
 * forgotten again and the next report tries once more.
 *
 * Errors: `\RuntimeException` of the binding's store passes through. Side effects: entries in the
 * collection handed in, e-mails, log entries.
 *
 * Example:
 *
 * ```php
 * $notices = new SignInBlockNotices($durable, $administratorMail, $clock, $logger);
 * $notices->report(['second-step' => 'The extension Second Step has its second step on; switch it off.'], 'https://shop.example', 'https://shop.example/admin/extensions');
 * ```
 */
final class SignInBlockNotices
{
    /**
     * The collection of the durable store: one entry per cause that was mailed, its identifier as key.
     */
    public const COLLECTION = 'sign-in-block-notices';
    /**
     * How many entries one page of the collection holds.
     */
    private const PAGE = 100;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param DurableStore      $durable The binding's durable store.
     * @param AdministratorMail $mail    The e-mail to the administrators.
     * @param Clock             $clock   The binding's clock.
     * @param LoggerInterface   $logger  The core's log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly AdministratorMail $mail, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Takes the causes that block the sign-in now and mails those reported for the first time.
     *
     * Each new cause gets an e-mail of its own, which names the other extension with its version,
     * says what the block means and what to do, and leads to the extension's page.
     *
     * @param array<int|string, array{name: string, version: string}> $causes By the binding's
     *                                                  identifier of a cause, an extension whose
     *                                                  second step is on (PHP keeps one made of digits
     *                                                  as a number): its name and installed version
     *                                                  (an empty text if it cannot be read). All
     *                                                  causes of now, not only the new ones; none if
     *                                                  nothing blocks.
     * @param string                    $websiteAddress The website's address for the e-mail.
     * @param string                    $listAddress    The address of the binding's page that shows the
     *                                                  causes.
     *
     * @return int How many causes were mailed now; 0 if none is new or no administrator got an e-mail,
     *             in which case the next report tries again for the cause concerned.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    public function report(array $causes, string $websiteAddress, string $listAddress): int
    {
        $this->forgetAllBut($causes);
        $mailed = 0;
        foreach ($causes as $id => $cause) {
            $id = (string) $id;
            if (!$this->durable->add(self::COLLECTION, $id, (string) $this->clock->now(), null)) {
                continue;
            }
            $result = $this->mail->send(AdministratorMail::ALL_BACKEND_ACCOUNTS, null, null, UserMessage::SignInBlockMailSubject, UserMessage::SignInBlockMailBody, MailValues::website($websiteAddress)->with(MessagePlaceholder::ExtensionName, \TuurioId\Core\Diagnostics\Api\ExtensionNotices::named($cause))->with(MessagePlaceholder::ExtensionName, $cause['name'])->with(MessagePlaceholder::Link, $this->mail->extensionAddress($id) ?: $listAddress)->with(MessagePlaceholder::Link, $this->mail->pageAddress(AdminPage::YourAccess) ?: $websiteAddress));
            $this->logger->warning('tuurio-id.sign-in-block.reported', ['causes' => $id, 'sent' => $result['sent'], 'failed' => $result['failed']]);
            if ($result['sent'] === 0) {
                // No administrator got it: the next report tries again.
                $this->durable->delete(self::COLLECTION, $id);
                continue;
            }
            $mailed++;
        }
        return $mailed;
    }
    /**
     * Forgets every cause that no longer blocks.
     *
     * @param array<int|string, mixed> $causes The causes of now, by identifier.
     *
     * @throws \RuntimeException If the binding's store fails.
     */
    private function forgetAllBut(array $causes): void
    {
        $after = null;
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (!isset($causes[$entry->key])) {
                    $this->durable->delete(self::COLLECTION, $entry->key);
                    $this->logger->info('tuurio-id.sign-in-block.ended', ['cause' => $entry->key]);
                }
            }
        } while (count($page) === self::PAGE);
    }
}

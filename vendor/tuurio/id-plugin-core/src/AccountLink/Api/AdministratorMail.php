<?php

/**
 * E-mail to the administrators responsible for a matter: the one definition of who they are.
 *
 * Use cases UC-10, UC-15, UC-21, UC-24, UC-30 and UC-05. Requirements ANF-KERN-114 (3) and ANF-KERN-124
 * (the linked administrators; the others than the one concerned), ANF-KERN-115, ANF-KERN-116 and
 * ANF-KERN-127 (the administrators are told), ANF-KERN-140 (for a matter of an area: the administrators
 * of that area and of the whole installation), ANF-KERN-407, ANF-KERN-408 and ANF-KERN-505 (every
 * account with backend access), ANF-KERN-423 (all other linked administrators), ANF-KERN-628 (the
 * administrators after switching off), ANF-KERN-634 (3) and ANF-KERN-631 (a failed mail is logged with
 * its kind and recipient; a sent one by {@see \TuurioId\Core\Diagnostics\Api\LoggedMailer}); one definition,
 * used everywhere.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Finds the recipients fresh and sends each one e-mail to the address the website stores.
 *
 * Two groups exist, because the requirements name two: every usable account with backend access, and
 * the usable linked accounts with backend access ({@see AccountLinks::usableLinkedBackendAccounts()}).
 * For a matter of an area, either group is narrowed to the administrators of that area and of the
 * whole installation (ANF-KERN-140). An account can be left out, for example the one that acted. A
 * failed e-mail is logged with its kind (the key of its subject) and its recipient account, never its
 * content, and counted; it never undoes what the e-mail reports. A sent e-mail is
 * logged by the mailer the binding hands in ({@see \TuurioId\Core\Diagnostics\Api\LoggedMailer}).
 *
 * Example:
 *
 * ```php
 * $result = $mail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, $actingAccount, $subject, $body, []);
 * ```
 */
final class AdministratorMail
{
    /**
     * Every usable account with backend access (ANF-KERN-407, ANF-KERN-505).
     */
    public const ALL_BACKEND_ACCOUNTS = 'all_backend_accounts';
    /**
     * Every usable linked account with backend access (ANF-KERN-114 (3), ANF-KERN-124, ANF-KERN-423).
     */
    public const LINKED_ADMINISTRATORS = 'linked_administrators';
    /**
     * The log, guarded so that a failing log changes no dispatch.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param AccountDirectory $accounts The website's accounts.
     * @param AccountLinks     $links    The lookup of links.
     * @param AreaMembership   $areas    The administrators of the areas.
     * @param Mailer           $mailer   The binding's mailer.
     * @param LoggerInterface  $logger   The binding's log.
     */
    public function __construct(private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AreaMembership $areas, private readonly Mailer $mailer, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Lists the recipients of a group, read fresh.
     *
     * @param string          $group  {@see self::ALL_BACKEND_ACCOUNTS} or {@see self::LINKED_ADMINISTRATORS}.
     * @param string|null     $area   The area of the matter, or null for a matter of the installation.
     * @param AccountRef|null $except An account to leave out, or null.
     *
     * @return list<AccountRef> The recipients, each once.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     */
    public function recipients(string $group, ?string $area, ?AccountRef $except): array
    {
        $candidates = match ($group) {
            self::ALL_BACKEND_ACCOUNTS => $this->usableBackendAccounts(),
            self::LINKED_ADMINISTRATORS => $this->links->usableLinkedBackendAccounts(),
            default => throw new \InvalidArgumentException('Unknown group of administrators'),
        };
        $responsible = $area === null ? null : $this->areas->administrators($area);
        $found = [];
        foreach ($candidates as $account) {
            $name = $account->pool . '|' . $account->id;
            if (isset($found[$name]) || $except !== null && $except->equals($account)) {
                continue;
            }
            if ($responsible !== null && !$this->accounts->status($account)->administersInstallation() && !self::contains($responsible, $account)) {
                continue;
            }
            $found[$name] = $account;
        }
        return array_values($found);
    }
    /**
     * Sends one e-mail to every recipient of a group.
     *
     * @param string          $group      {@see self::ALL_BACKEND_ACCOUNTS} or {@see self::LINKED_ADMINISTRATORS}.
     * @param string|null     $area       The area of the matter, or null for the installation.
     * @param AccountRef|null $except     An account to leave out, or null.
     * @param UserMessage     $subject    The subject line.
     * @param UserMessage     $body       The text.
     * @param list<string>    $parameters Values for the placeholders of both texts.
     *
     * @return array{sent: int, failed: int} How many e-mails the host accepted and how many failed.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     */
    public function send(string $group, ?string $area, ?AccountRef $except, UserMessage $subject, UserMessage $body, array $parameters): array
    {
        $sent = 0;
        $failed = 0;
        foreach ($this->recipients($group, $area, $except) as $account) {
            try {
                $accepted = $this->mailer->sendToAccount($account, $subject, $body, $parameters);
            } catch (\Throwable) {
                $accepted = \false;
            }
            if ($accepted) {
                $sent++;
            } else {
                $failed++;
                $this->logger->warning('tuurio-id.administrator-mail.failed', ['account' => $account->id, 'pool' => $account->pool, 'message' => $subject->value]);
            }
        }
        return ['sent' => $sent, 'failed' => $failed];
    }
    /**
     * Lists every account with backend access that is usable now.
     *
     * @return list<AccountRef> The accounts.
     */
    private function usableBackendAccounts(): array
    {
        $found = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            $status = $this->accounts->status($account);
            if ($status->isUsable() && $status->backendAccess) {
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Tells whether a list names an account.
     *
     * @param list<AccountRef> $accounts The list.
     * @param AccountRef       $account  The account.
     *
     * @return bool True if it is in the list.
     */
    private static function contains(array $accounts, AccountRef $account): bool
    {
        foreach ($accounts as $listed) {
            if ($listed->equals($account)) {
                return \true;
            }
        }
        return \false;
    }
}

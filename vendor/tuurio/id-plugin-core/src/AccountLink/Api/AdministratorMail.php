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
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\PluginPages;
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
     * The collection of the cases {@see self::sendOnce()} mailed: per case the digest of its state.
     */
    public const CASES = 'administrator-mail-cases';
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
     * @param DurableStore|null $durable The binding's durable store, for {@see self::sendOnce()}; null
     *                                   sends every occurrence.
     * @param PluginPages|null  $pages    The pages an e-mail leads to; null gives no addresses.
     * @param AccountProfile|null $profiles The names of the accounts an e-mail names; null names them
     *                                      by their identifiers.
     */
    public function __construct(private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AreaMembership $areas, private readonly Mailer $mailer, LoggerInterface $logger, private readonly ?DurableStore $durable = null, private readonly ?PluginPages $pages = null, private readonly ?AccountProfile $profiles = null)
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
     * Sends the e-mail of a case once while the case lasts: one e-mail per case (ANF-KERN-116,
     * ANF-KERN-634 (3)).
     *
     * A case is named by the caller, for example the default role of an area that gives backend access,
     * and carries its state, for example the name of that role. The e-mail goes out when the case is
     * new or its state changed, and not again for the same state until {@see self::endCase()} ends it.
     * The mark is written before the e-mail, so two requests at once send it once; if nobody got it,
     * the mark is taken back and the next occurrence tries again. Without a durable store every
     * occurrence sends, as {@see self::send()} does.
     *
     * @param string          $case       What the case is about; stored only as a digest.
     * @param string          $state      Its state now; another state is a new case.
     * @param string          $group      {@see self::ALL_BACKEND_ACCOUNTS} or {@see self::LINKED_ADMINISTRATORS}.
     * @param string|null     $area       The area of the matter, or null for the installation.
     * @param AccountRef|null $except     An account to leave out, or null.
     * @param UserMessage     $subject    The subject line.
     * @param UserMessage     $body       The text.
     * @param list<string>    $parameters Values for the placeholders of both texts.
     *
     * @return array{sent: int, failed: int}|null How many e-mails the host accepted and how many failed;
     *                                            null if the e-mail of this case and state went out before.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     * @throws \RuntimeException         If the durable store fails.
     */
    public function sendOnce(string $case, string $state, string $group, ?string $area, ?AccountRef $except, UserMessage $subject, UserMessage $body, array $parameters): ?array
    {
        if ($this->durable === null) {
            return $this->send($group, $area, $except, $subject, $body, $parameters);
        }
        $key = hash('sha256', $case);
        $mark = hash('sha256', $state);
        $entry = $this->durable->get(self::CASES, $key);
        if ($entry !== null && hash_equals($entry->value, $mark)) {
            return null;
        }
        $written = $entry === null ? $this->durable->add(self::CASES, $key, $mark, null) : $this->durable->replace(self::CASES, $key, $entry->value, $mark, null);
        if (!$written) {
            // Another request marked the case at this moment and sends the e-mail.
            return null;
        }
        try {
            $result = $this->send($group, $area, $except, $subject, $body, $parameters);
        } catch (\Throwable $failure) {
            // Nobody got it, for example because the accounts could not be read: the next occurrence
            // tries again.
            $this->durable->delete(self::CASES, $key);
            throw $failure;
        }
        if ($result['sent'] === 0) {
            $this->durable->delete(self::CASES, $key);
        }
        return $result;
    }
    /**
     * Returns the address of a page of the plugin for an e-mail, so that the recipient can go straight
     * to the place of the next step (ANF-KERN-616, ANF-WP-211).
     *
     * @param AdminPage $page The page.
     *
     * @return string The address; empty for a binding that hands in no pages.
     */
    public function pageAddress(AdminPage $page): string
    {
        return $this->pages?->adminPage($page) ?? '';
    }
    /**
     * Returns the address of the page of one other extension for an e-mail.
     *
     * @param string $id The binding's identifier of the extension.
     *
     * @return string The address; empty for a binding that hands in no pages.
     */
    public function extensionAddress(string $id): string
    {
        return $this->pages?->extensionPage($id) ?? '';
    }
    /**
     * Returns the address of the public handbook page on the emergency access for an e-mail
     * (ANF-KERN-405, ANF-KERN-407).
     *
     * @return string The address; empty for a binding that hands in no pages.
     */
    public function handbookAddress(): string
    {
        return $this->pages?->handbookPage() ?? '';
    }
    /**
     * Returns the address of the host's page of an account for an e-mail.
     *
     * @param AccountRef $account The account.
     *
     * @return string The address; empty for a binding that hands in no pages.
     */
    public function accountAddress(AccountRef $account): string
    {
        return $this->pages?->accountPage($account) ?? '';
    }
    /**
     * Returns the name of an account for an e-mail: its display name with its user name, so that the
     * recipient knows which account the case is about (ANF-KERN-616).
     *
     * @param AccountRef $account The account.
     *
     * @return string Its label; its identifier without a profile.
     */
    public function accountName(AccountRef $account): string
    {
        try {
            return $this->profiles?->profile($account)?->label($account->id) ?? $account->id;
        } catch (\Throwable) {
            return $account->id;
        }
    }
    /**
     * Ends a case of {@see self::sendOnce()}: the next occurrence is a new case and is mailed.
     *
     * A failure of the store is logged and changes nothing else; the caller's step goes on.
     *
     * @param string $case What the case is about, as given to {@see self::sendOnce()}.
     */
    public function endCase(string $case): void
    {
        if ($this->durable === null) {
            return;
        }
        try {
            $this->durable->delete(self::CASES, hash('sha256', $case));
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.administrator-mail.case-not-ended', ['error' => $failure::class]);
        }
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

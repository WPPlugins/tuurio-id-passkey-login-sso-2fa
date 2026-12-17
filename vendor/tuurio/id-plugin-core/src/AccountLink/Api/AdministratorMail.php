<?php

/**
 * E-mail to the administrators responsible for a matter: the one definition of who they are.
 *
 * Use cases UC-10, UC-15, UC-21, UC-24, UC-30 and UC-05. Requirements ANF-KERN-114 (3) and ANF-KERN-124
 * (the linked administrators; the others than the one concerned), ANF-KERN-115, ANF-KERN-116 and
 * ANF-KERN-127 (the administrators are told), ANF-KERN-140 (for a matter of an area: the administrators
 * of that area and of the whole installation), ANF-KERN-407, ANF-KERN-408 and ANF-KERN-505 (every
 * account with backend access; with several areas their administrators only), ANF-KERN-423 (all other linked administrators), ANF-KERN-628 (the
 * administrators after switching off), ANF-KERN-634 (3) and ANF-KERN-631 (a failed mail is logged with
 * its kind and recipient; a sent one by {@see \TuurioId\Core\Diagnostics\Api\LoggedMailer}); one definition,
 * used everywhere.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\PluginPages;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\MailValues;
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
 * $result = $mail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, $actingAccount, $subject, $body, MailValues::website($home));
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
     * @param SiteAreas|null    $siteAreas The areas of the installation: with several areas a matter of
     *                                     the whole installation reaches only its administrators
     *                                     (ANF-KERN-140); null treats the installation as one area.
     */
    public function __construct(private readonly AccountDirectory $accounts, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AreaMembership $areas, private readonly Mailer $mailer, LoggerInterface $logger, private readonly ?DurableStore $durable = null, private readonly ?PluginPages $pages = null, private readonly ?AccountProfile $profiles = null, private readonly ?SiteAreas $siteAreas = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether an installation has more than one area: the one definition, which
     * {@see \TuurioId\Core\AccountLink\Internal\AreaScope::severalAreas()} asks as well.
     *
     * @param SiteAreas $areas The areas of the installation.
     *
     * @return bool True for two or more areas, and for a system divided into areas
     *              ({@see DividedInstallation}) also while it has one; then a matter of the installation
     *              is for its administrators only, and so is the last access path to the backend
     *              (ANF-KERN-140).
     *
     * @phpstan-impure
     */
    public static function severalAreas(SiteAreas $areas): bool
    {
        return $areas instanceof DividedInstallation && $areas->dividedIntoAreas() || count($areas->areas()) > 1;
    }
    /**
     * Lists the recipients of a group, read fresh.
     *
     * In an installation of several areas only administrators are told, never other accounts with
     * backend access (ANF-KERN-140): a matter of an area reaches the
     * administrators of that area and of the installation; a matter of the installation reaches the
     * administrators of the installation, and for {@see self::ALL_BACKEND_ACCOUNTS}, the state of the
     * sign-in that every area shares, the administrators of every area as well. A list of accounts in
     * such an e-mail is narrowed per recipient with {@see self::concerns()}.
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
        // A matter of the whole installation of several areas is for administrators only: those of the
        // installation, and for the shared state of the sign-in those of every area (ANF-KERN-140).
        $installationOnly = $area === null && $this->siteAreas !== null && self::severalAreas($this->siteAreas);
        if ($installationOnly && $group === self::ALL_BACKEND_ACCOUNTS) {
            $responsible = $this->administratorsOfEveryArea();
        }
        $found = [];
        foreach ($candidates as $account) {
            $name = $account->pool . '|' . $account->id;
            if (isset($found[$name]) || $except !== null && $except->equals($account)) {
                continue;
            }
            if ($responsible !== null && !$this->accounts->status($account)->administersInstallation() && !self::contains($responsible, $account)) {
                continue;
            }
            if ($installationOnly && $responsible === null && !$this->accounts->status($account)->administersInstallation()) {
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
     * @param MailValues      $values     The values of both texts, named by what they hold.
     *
     * @return array{sent: int, failed: int} How many e-mails the host accepted and how many failed.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     * @throws \LogicException           If the values do not fit the texts; checked before any e-mail
     *                                   goes out ({@see MailValues::parametersFor()}).
     */
    public function send(string $group, ?string $area, ?AccountRef $except, UserMessage $subject, UserMessage $body, MailValues $values): array
    {
        $values->parametersFor($subject, $body);
        return $this->sendEach($group, $area, $except, $subject, $body, static fn(): MailValues => $values);
    }
    /**
     * Sends one e-mail to every recipient of a group, with values made for each recipient.
     *
     * For an e-mail whose list of accounts is narrowed to the accounts that concern the recipient
     * ({@see self::concerns()}), for example the one after switching off (ANF-KERN-628).
     *
     * @param string                          $group   {@see self::ALL_BACKEND_ACCOUNTS} or {@see self::LINKED_ADMINISTRATORS}.
     * @param string|null                     $area    The area of the matter, or null for the installation.
     * @param AccountRef|null                 $except  An account to leave out, or null.
     * @param UserMessage                     $subject The subject line.
     * @param UserMessage                     $body    The text.
     * @param \Closure(AccountRef): MailValues $values  The values of both texts for a recipient.
     *
     * @return array{sent: int, failed: int} How many e-mails the host accepted and how many failed.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     */
    public function sendEach(string $group, ?string $area, ?AccountRef $except, UserMessage $subject, UserMessage $body, \Closure $values): array
    {
        $sent = 0;
        $failed = 0;
        foreach ($this->recipients($group, $area, $except) as $account) {
            // Making the values reads the store for this recipient; a failure there is this recipient's
            // failure and never keeps the e-mail from the others.
            try {
                $valuesOf = $values($account);
                $valuesOf->parametersFor($subject, $body);
                $accepted = NamedMail::toAccount($this->mailer, $account, $subject, $body, $valuesOf);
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
     * @param MailValues      $values     The values of both texts, named by what they hold.
     *
     * @return array{sent: int, failed: int}|null How many e-mails the host accepted and how many failed;
     *                                            null if the e-mail of this case and state went out before.
     *
     * @throws \InvalidArgumentException If the group is unknown.
     * @throws \RuntimeException         If the durable store fails.
     * @throws \LogicException           If the values do not fit the texts.
     */
    public function sendOnce(string $case, string $state, string $group, ?string $area, ?AccountRef $except, UserMessage $subject, UserMessage $body, MailValues $values): ?array
    {
        if ($this->durable === null) {
            return $this->send($group, $area, $except, $subject, $body, $values);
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
            $result = $this->send($group, $area, $except, $subject, $body, $values);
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
     * Returns the address of one entry on a page of the plugin for an e-mail, so that the recipient
     * lands on the entry the e-mail is about rather than on the top of the list (ANF-KERN-616,
     * ANF-WP-211).
     *
     * The mark comes from {@see EntryAnchor}, which the page uses for the `id` of the entry. An entry
     * that is no longer on the page, for example a request decided meanwhile, leaves the browser on the
     * top of the page; the link still leads to the right page.
     *
     * @param AdminPage $page   The page that lists the entry.
     * @param string    $anchor The mark of the entry from {@see EntryAnchor}.
     *
     * @return string The address with the mark; without it for a mark of another form; empty for a
     *                binding that hands in no pages.
     */
    public function entryAddress(AdminPage $page, string $anchor): string
    {
        $address = $this->pageAddress($page);
        if ($address === '' || preg_match('/^tuurio-id-[a-z]+-[0-9a-f]+$/D', $anchor) !== 1 || str_contains($address, '#')) {
            // A mark that does not come from EntryAnchor, or a page address that already has a fragment,
            // gets no mark: the link then leads to the page as it is.
            return $address;
        }
        return $address . '#' . $anchor;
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
     * Tells whether an account concerns a recipient: whether its name may stand in the recipient's
     * e-mail.
     *
     * With one area every account concerns every recipient. With several, an account concerns the
     * administrators of the installation and the administrators of an area the account is a member of;
     * an administrator of one site never reads the accounts of another (ANF-KERN-140).
     *
     * @param AccountRef $recipient The recipient of the e-mail.
     * @param AccountRef $account   The account the e-mail would name.
     *
     * @return bool True if the e-mail may name it to this recipient.
     *
     * @phpstan-impure
     */
    public function concerns(AccountRef $recipient, AccountRef $account): bool
    {
        return $this->audience()($recipient)($account);
    }
    /**
     * Reads once what {@see self::concerns()} needs for one e-mail to many recipients about many
     * accounts.
     *
     * The areas and their administrators are read when this is called, once; each recipient's areas
     * once per recipient; per account only its membership in those areas. Call it per e-mail, so that
     * every e-mail reads them fresh.
     *
     * @return \Closure(AccountRef): (\Closure(AccountRef): bool) For a recipient, whether an account
     *                                                           concerns them.
     *
     * @throws \RuntimeException If the host fails.
     */
    public function audience(): \Closure
    {
        if ($this->siteAreas === null || !self::severalAreas($this->siteAreas)) {
            return static fn(): \Closure => static fn(): bool => \true;
        }
        $administrators = [];
        foreach ($this->areaIds() as $area) {
            $administrators[$area] = $this->areas->administrators($area);
        }
        return function (AccountRef $recipient) use ($administrators): \Closure {
            if ($this->accounts->status($recipient)->administersInstallation()) {
                return static fn(): bool => \true;
            }
            $own = array_keys(array_filter($administrators, static fn(array $listed): bool => self::contains($listed, $recipient)));
            return function (AccountRef $account) use ($own): bool {
                foreach ($own as $area) {
                    if ($this->areas->isMember($account, (string) $area)) {
                        return \true;
                    }
                }
                return \false;
            };
        };
    }
    /**
     * Returns the area of a matter as {@see self::send()} takes it.
     *
     * A matter that concerns one named area is a matter of that area where the installation is divided
     * into areas; with one area it is a matter of the installation, so that its group stays the same
     * as before areas were told apart (ANF-KERN-140).
     *
     * @param string|null $area The area the matter concerns, or null.
     *
     * @return string|null The area for {@see self::send()}.
     *
     * @throws \RuntimeException If the host fails.
     */
    public function matterArea(?string $area): ?string
    {
        return $area !== null && $this->siteAreas !== null && self::severalAreas($this->siteAreas) ? $area : null;
    }
    /**
     * Includes active areas whose address cannot currently be used for a return.
     *
     * @return list<string> The area identifiers.
     */
    private function areaIds(): array
    {
        $areas = $this->siteAreas;
        if ($areas === null) {
            return [];
        }
        if ($areas instanceof DividedInstallation && $areas instanceof \IteratorAggregate && $areas->dividedIntoAreas()) {
            $ids = [];
            foreach (SiteArea::active($areas) as $id => $bases) {
                $ids[] = $id;
            }
            return $ids;
        }
        return array_map(static fn(SiteArea $area): string => $area->area, $areas->areas());
    }
    /**
     * Lists the administrators of every area, each once.
     *
     * @return list<AccountRef> The accounts.
     */
    private function administratorsOfEveryArea(): array
    {
        $found = [];
        foreach ($this->areaIds() as $area) {
            foreach ($this->areas->administrators($area) as $account) {
                $found[$account->pool . '|' . $account->id] = $account;
            }
        }
        return array_values($found);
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

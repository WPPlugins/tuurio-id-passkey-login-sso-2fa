<?php

/**
 * The e-mails after an account stopped being a linked administrator and only one is left.
 *
 * Use cases UC-21 F3, UC-26 F1 and UC-09 (b) F2. Requirements ANF-KERN-123 (if after removing a link,
 * deleting an account or withdrawing rights only one usable linked account administers the
 * installation, the affected account and the remaining linked administrators are told by e-mail what
 * happened, who did it and what applies now) and ANF-KERN-130 (when a linked administrator is deleted,
 * both are told before the account's data go).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Used by the removal of a link and by the reports of the host, which each know when the account goes.
 *
 * The question "is one administrator left?" has one definition,
 * {@see AccountLinks::soleAdministratorWithout()}; it is asked before the account goes, because
 * afterwards nothing tells that the account counted. The e-mails go to the account that went and to
 * the one that stays. A failing e-mail is logged and changes nothing else.
 */
final class SoleAdministratorNotice
{
    /**
     * The link of the account was removed in the plugin.
     */
    public const CAUSE_UNLINKED = 'unlinked';
    /**
     * The account is being deleted in the host.
     */
    public const CAUSE_DELETED = 'deleted';
    /**
     * The account lost the rights of an administrator in the host.
     */
    public const CAUSE_RIGHTS = 'rights';
    /**
     * Creates the service.
     *
     * @param AccountLinks        $links    The one definition of a linked administrator.
     * @param Mailer              $mailer   Sends the e-mails.
     * @param SiteContext         $site     The website, for its address.
     * @param AuditTrail          $audit    The log of events.
     * @param AccountProfile|null $profiles The names of the accounts; without it the e-mails name their
     *                                      identifiers.
     * @param AdministratorMail|null $administrators The pages the e-mail leads to; without it the
     *                                      e-mail leads to the website.
     */
    public function __construct(private readonly AccountLinks $links, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly \TuurioId\Core\AccountLink\Internal\AuditTrail $audit, private readonly ?AccountProfile $profiles = null, private readonly ?AdministratorMail $administrators = null)
    {
    }
    /**
     * Tells which account would be the only linked administrator once an account no longer counts.
     *
     * @param AccountRef $leaving The account about to lose its link, its rights or its existence.
     *
     * @return AccountRef|null The one account that stays; null if the account does not count now, or
     *                         none or more than one stay.
     *
     * @throws \RuntimeException If the binding fails.
     */
    public function remainingWithout(AccountRef $leaving): ?AccountRef
    {
        return $this->links->soleAdministratorWithout($leaving);
    }
    /**
     * Tells the affected account and the remaining administrator, and logs it.
     *
     * @param AccountRef      $affected  The account that no longer counts.
     * @param AccountRef      $remaining The only linked administrator left.
     * @param AccountRef|null $actor     The account that acted, or null if none is known (for example a
     *                                   program of the host).
     * @param string          $cause     One of the `CAUSE_` constants.
     */
    public function tell(AccountRef $affected, AccountRef $remaining, ?AccountRef $actor, string $cause): void
    {
        try {
            $home = $this->site->currentSite()->homeUrl;
            // The e-mail leads to the task "further administrator" and to the connected accounts.
            $values = MailValues::website($home)->with(MessagePlaceholder::AccountName, $this->name($affected))->with(MessagePlaceholder::Link, $this->administrators?->pageAddress(AdminPage::YourAccess) ?? '' ?: $home)->with(MessagePlaceholder::Link, $this->administrators?->pageAddress(AdminPage::LinkedAccounts) ?? '' ?: $home);
            if ($actor === null) {
                $body = UserMessage::SoleAdminLeftBody;
            } else {
                $body = match ($cause) {
                    self::CAUSE_DELETED => UserMessage::SoleAdminLeftDeletedBody,
                    self::CAUSE_RIGHTS => UserMessage::SoleAdminLeftRightsBody,
                    default => UserMessage::SoleAdminLeftUnlinkedBody,
                };
                $values = $values->with(MessagePlaceholder::AccountName, $this->name($actor));
            }
        } catch (\Throwable $failure) {
            $this->audit->record('tuurio-id.administrators.sole-notice-failed', $actor, $affected, null, ['cause' => $cause, 'error' => $failure::class]);
            return;
        }
        $this->audit->record('tuurio-id.administrators.sole-left', $actor, $affected, null, ['cause' => $cause, 'remaining' => $remaining->pool . '|' . $remaining->id]);
        foreach ($affected->equals($remaining) ? [$affected] : [$affected, $remaining] as $recipient) {
            try {
                $sent = NamedMail::toAccount($this->mailer, $recipient, UserMessage::SoleAdminLeftSubject, $body, $values);
            } catch (\Throwable) {
                $sent = \false;
            }
            if (!$sent) {
                $this->audit->record('tuurio-id.administrators.sole-notice-failed', $actor, $recipient, null, ['cause' => $cause]);
            }
        }
    }
    /**
     * Returns the name of an account for an e-mail.
     *
     * @param AccountRef $account The account.
     *
     * @return string Its label, or its identifier without a profile.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function name(AccountRef $account): string
    {
        return $this->profiles?->profile($account)?->label($account->id) ?? $account->id;
    }
}

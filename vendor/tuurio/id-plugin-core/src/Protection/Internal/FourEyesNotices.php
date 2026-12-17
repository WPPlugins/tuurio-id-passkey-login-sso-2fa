<?php

/**
 * The e-mails and log entries of the four-eyes approval.
 *
 * Use case UC-25 steps 3, 4 and 6. Requirements ANF-KERN-423 (the other linked administrators notified;
 * both notified; everything logged), ANF-KERN-424 (the requester told why a request lapsed),
 * ANF-KERN-425 (the administrators and the account that went told of the switch-off), ANF-KERN-119 and
 * ANF-KERN-631.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesRequest;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Sends every e-mail about a request in the recipient's language and writes the one log entry of each
 * event; a failing mail or log store never changes the outcome of a decision.
 *
 * Example:
 *
 * ```php
 * $notices->mail($record->requester, UserMessage::FourEyesDoneSubject, UserMessage::FourEyesDoneBody, $record, $approver);
 * ```
 */
final class FourEyesNotices
{
    /**
     * Creates the notices.
     *
     * @param SiteContext       $site              The website.
     * @param AdministratorMail $administratorMail The one definition of responsible administrators.
     * @param Mailer            $mailer            Mail to the requester and the approver.
     * @param AuditLog          $audit             The log store.
     * @param Clock             $clock             The clock.
     * @param LoggerInterface   $logger            The log, already guarded so that a failing log
     *                                             changes nothing.
     */
    public function __construct(private readonly SiteContext $site, private readonly AdministratorMail $administratorMail, private readonly Mailer $mailer, private readonly AuditLog $audit, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Returns the values of a mail's text, by the kind of each placeholder.
     *
     * Every mail about a request names the change with its summary (UC-25 steps 3, 4 and 6), which the
     * binding writes in the recipient's language ({@see MessageValues::fill()}), in its form without the
     * address at Tuurio ({@see MessageValues::changeForMail()}): the pages of the administration show
     * the address to whoever decides, the mails do not carry it into mailboxes.
     *
     * The subject names the website without its scheme; the name of an account is the administrator
     * the e-mail is about (who asked, approved or rejected); the link leads to the approvals; a
     * sentence says why a request lapsed.
     *
     * @param UserMessage      $body   The text.
     * @param FourEyesRequest  $record The request.
     * @param AccountRef|null  $person The administrator the e-mail names; null names who asked.
     * @param UserMessage|null $why    Why the request lapsed, or null.
     *
     * @return MailValues The values of the placeholders the text declares, named by what they hold.
     */
    private function mailValues(UserMessage $body, FourEyesRequest $record, ?AccountRef $person = null, ?UserMessage $why = null): MailValues
    {
        $home = $this->site->currentSite()->homeUrl;
        $values = MailValues::none();
        foreach ($body->placeholders() as $placeholder) {
            $values = $values->with($placeholder, match ($placeholder) {
                MessagePlaceholder::ChangeSummary => MessageValues::changeForMail($record->request->summary, $record->request->summaryParameters),
                MessagePlaceholder::WebsiteHost => MessageValues::host($home),
                MessagePlaceholder::AccountName => $this->administratorMail->accountName($person ?? $record->requester),
                MessagePlaceholder::Link => $this->administratorMail->entryAddress(AdminPage::Approvals, EntryAnchor::approval($record->id)) ?: $home,
                MessagePlaceholder::Sentence => MessageValues::sentence($why),
                default => $home,
            });
        }
        return $values;
    }
    /**
     * Mails the other responsible administrators about a new request.
     *
     * @param FourEyesRequest $record The request.
     */
    public function mailOthers(FourEyesRequest $record): void
    {
        try {
            $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester, UserMessage::FourEyesRequestSubject, UserMessage::FourEyesRequestBody, $this->mailValues(UserMessage::FourEyesRequestBody, $record));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.mail-failed', ['error' => $failure::class]);
        }
    }
    /**
     * Mails one account; a failure is logged.
     *
     * @param AccountRef      $account The account.
     * @param UserMessage     $subject The subject.
     * @param UserMessage     $body    The text.
     * @param FourEyesRequest $record  The request the mail is about.
     * @param AccountRef|null $person  The administrator who decided, or null.
     * @param UserMessage|null $why    Why the request lapsed, or null.
     *
     * @return bool True if the binding accepted the mail.
     */
    public function mail(AccountRef $account, UserMessage $subject, UserMessage $body, FourEyesRequest $record, ?AccountRef $person = null, ?UserMessage $why = null): bool
    {
        $values = $this->mailValues($body, $record, $person, $why);
        try {
            $sent = NamedMail::toAccount($this->mailer, $account, $subject, $body, $values);
        } catch (\Throwable) {
            $sent = \false;
        }
        // A failed mail is logged with its kind and recipient, never its content; a sent one by the
        // mailer the binding hands in (LoggedMailer, ANF-KERN-631).
        if (!$sent) {
            $this->logger->warning('tuurio-id.four-eyes.mail-failed', ['account' => $account->id, 'pool' => $account->pool, 'message' => $subject->value]);
        }
        return $sent;
    }
    /**
     * Writes an entry to the log store with both persons; a failing store is logged.
     *
     * The one entry of the event (ANF-KERN-119): not to the PSR-3 log as well, which the system
     * bindings write to the same store.
     *
     * @param string                $action   The operation.
     * @param FourEyesRequest       $record   The request.
     * @param AccountRef|null       $approver The approver, if any.
     * @param array<string, string> $extra    Further details, for example the reason of a lapse.
     */
    public function record(string $action, FourEyesRequest $record, ?AccountRef $approver, array $extra = []): void
    {
        $details = ['operation' => $record->request->operation, 'subject' => $record->request->subject, 'request' => $record->id] + $extra;
        if ($approver !== null) {
            $details['approver'] = $approver->pool . '|' . $approver->id;
        }
        try {
            $this->audit->append(new AuditEntry($this->clock->now(), $action, $record->requester, null, $record->requesterTuurio, null, null, $details));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.audit-failed', ['error' => $failure::class, 'action' => $action]);
        }
    }
    /**
     * Writes to the log store that the approval switched itself off; a failing store is logged.
     *
     * @param int             $now  The time of the switch-off.
     * @param AccountRef|null $gone The account whose loss caused it, or null.
     */
    public function recordSwitchedOff(int $now, ?AccountRef $gone): void
    {
        try {
            $this->audit->append(new AuditEntry($now, 'four_eyes.switched_off', null, $gone, null, null, null, ['reason' => 'no other account can approve', 'setting' => FourEyesApproval::SETTING, 'previous' => 'true', 'value' => 'false']));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.audit-failed', ['error' => $failure::class, 'action' => 'four_eyes.switched_off']);
        }
    }
    /**
     * Tells the linked administrators and the account that went that the approval switched itself
     * off (ANF-KERN-425); a failing mail is logged.
     *
     * @param AccountRef|null $gone The account whose loss caused it, or null.
     */
    public function tellSwitchedOff(?AccountRef $gone): void
    {
        $home = $this->site->currentSite()->homeUrl;
        $told = [];
        $values = null;
        try {
            // The e-mail names the account whose loss caused it and leads to the setting and to the
            // task "further administrator" (ANF-KERN-425).
            $values = MailValues::website($home)->with(MessagePlaceholder::Link, $this->administratorMail->pageAddress(AdminPage::SettingsSecurity) ?: $home)->with(MessagePlaceholder::Sentence, $gone === null ? '' : MessageValues::sentence(UserMessage::FourEyesGoneAccount, [$this->administratorMail->accountName($gone)]))->with(MessagePlaceholder::Link, $this->administratorMail->pageAddress(AdminPage::YourAccess) ?: $home);
            $told = $this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, null, null);
            $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::FourEyesSwitchedOffSubject, UserMessage::FourEyesSwitchedOffBody, $values);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.mail-failed', ['error' => $failure::class]);
        }
        $alreadyTold = $gone !== null && array_filter($told, static fn(AccountRef $account): bool => $account->equals($gone)) !== [];
        if ($gone !== null && !$alreadyTold) {
            try {
                if ($values === null || !NamedMail::toAccount($this->mailer, $gone, UserMessage::FourEyesSwitchedOffSubject, UserMessage::FourEyesSwitchedOffBody, $values)) {
                    $this->logger->warning('tuurio-id.four-eyes.mail-failed', ['account' => $gone->id, 'pool' => $gone->pool, 'message' => UserMessage::FourEyesSwitchedOffSubject->value]);
                }
            } catch (\Throwable $failure) {
                $this->logger->warning('tuurio-id.four-eyes.mail-failed', ['account' => $gone->id, 'pool' => $gone->pool, 'message' => UserMessage::FourEyesSwitchedOffSubject->value]);
            }
        }
    }
}

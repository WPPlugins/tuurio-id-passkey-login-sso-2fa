<?php

/**
 * The guided setup of a second administrator.
 *
 * Use case UC-08, step 6, with UC-09 (a) for the link of further administrators. Requirement
 * ANF-KERN-426 (d): an administrator whose own account is linked chooses another account that
 * administers the installation and is linked already (UC-09 (a) and ANF-KERN-114 come first); the
 * person accepts the office expressly (criteria (8a), (8b)). The chosen person gets one notification with the next steps, the choosing administrator
 * sees whether it went and may send it again within the limits, and hears once when the point is
 * done (criteria (6) to (6e)). Every linked administrator sees who is chosen, by whom and when, and
 * whether the person's sign-in waits in the waiting room; an administrator ends the office without
 * choosing anew, confirming it expressly, the chosen person gives it back, and the other side hears it
 * (criteria (7) to (7g)). With ANF-KERN-105 (nothing here links, creates or promotes an
 * account), ANF-KERN-429 (every step is a form with a protection value), ANF-KERN-140 (only an
 * administrator of the whole installation chooses, and only a linked one) and ANF-KERN-631 (every
 * step and every refusal is logged).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Binding\Api\PluginPages;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps who was chosen as the second administrator, whether that person was told and whether the
 * person accepted the office.
 *
 * The core gives no rights and makes no link: the system gives an account the access to the
 * administration with its own means, and the account is linked on the way for further administrators
 * (UC-09 (a)), both before it can be chosen here ({@see self::candidates()} lists only accounts that
 * administer the installation and are linked). Only an administrator whose own account is linked
 * chooses, sends again and ends ({@see self::decides()}): an administrator who still signs in with a
 * password does not decide about the person who keeps the website reachable. {@see self::state()}
 * reads rights and link fresh at each call, so the point of the checklist opens again when the person
 * loses the rights or the link.
 *
 * Choosing another person replaces the entry and its acceptance and tells the new person; choosing
 * the same person again changes nothing and tells nobody. Ending the office ({@see self::end()}) and
 * giving it back ({@see self::giveBack()}) leave no chosen person; they change neither the rights of
 * the account in the system nor its link with the sign-in service, so they need no four-eyes approval
 * (that is UC-09 (b)), and the point of the checklist is open again. The notification carries no value that
 * unlocks anything, only the addresses of the sign-in page and of the page of the own account: the
 * acceptance needs the person's own sign-in anyway. The point is done with the acceptance; it can
 * also become done when a link the person lost comes back, so the core checks after each acceptance
 * and as a periodic task ({@see self::run()}), and the waiting room needs to know nothing of the
 * second administrator. Each notification is reserved in the entry before it is sent, so two
 * requests at once send it at most once.
 *
 * Errors: `\RuntimeException` of the binding's stores passes through; a failed dispatch is recorded
 * and logged, never thrown. Side effects: one entry in the collection {@see self::COLLECTION}; the
 * e-mails {@see UserMessage::SecondAdminChosenBody}, {@see UserMessage::SecondAdminDoneBody},
 * {@see UserMessage::SecondAdminEndedBody} and {@see UserMessage::SecondAdminReturnedBody}; log
 * entries `tuurio-id.second-administrator.chosen`, `.accepted`, `.notice-sent`, `.notice-failed`,
 * `.done-noticed`, `.done-notice-failed`, `.ended`, `.returned` and `.refused`.
 *
 * Example:
 *
 * ```php
 * $second = new SecondAdministrator($durable, $formTokens, $sessions, $accounts, $links, $mailer, $profiles, $site, $pages, $clock, $logger);
 * if (!$second->state()->isDone()) { $token = $second->chooseForm($request); }
 * ```
 */
final class SecondAdministrator implements PeriodicTask
{
    /**
     * The collection of the durable store with the chosen account.
     */
    public const COLLECTION = 'second-administrator';
    /**
     * The key of the entry in the collection.
     */
    public const KEY = 'chosen';
    /**
     * The purpose of the protection value of the form that chooses.
     */
    public const CHOOSE_PURPOSE = 'second-administrator-choose';
    /**
     * The purpose of the protection value of the form that accepts.
     */
    public const ACCEPT_PURPOSE = 'second-administrator-accept';
    /**
     * The purpose of the protection value of the form that sends the notification again.
     */
    public const NOTIFY_PURPOSE = 'second-administrator-notify';
    /**
     * The purpose of the protection value of the form that ends the office.
     */
    public const END_PURPOSE = 'second-administrator-end';
    /**
     * The purpose of the protection value of the form with which the chosen person gives the office
     * back.
     */
    public const GIVE_BACK_PURPOSE = 'second-administrator-give-back';
    /**
     * The field with the identifier of the chosen account.
     */
    public const ACCOUNT_FIELD = 'tuurio-id-second-account';
    /**
     * The field with the pool of the chosen account.
     */
    public const POOL_FIELD = 'tuurio-id-second-pool';
    /**
     * The field that confirms with the value `1` that the person accepts the office.
     */
    public const ACCEPT_FIELD = 'tuurio-id-second-accepted';
    /**
     * The field that confirms with the value `1` that an administrator ends the office (criterion
     * (7g)).
     */
    public const END_FIELD = 'tuurio-id-second-ended';
    /**
     * How long a form stays valid, in seconds.
     */
    public const FORM_SECONDS = 1800;
    /**
     * The largest body of a form, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * The shortest time between two notifications to the chosen person, in seconds (table "Fristen"
     * block 1a).
     */
    public const NOTICE_PAUSE_SECONDS = 300;
    /**
     * How often a day the notification may be sent again to the chosen person (table "Fristen" block
     * 1a); the day is the calendar day in UTC.
     */
    public const NOTICES_AGAIN_PER_DAY = 3;
    /**
     * How often the periodic task looks whether the point became done, in seconds.
     */
    public const INTERVAL_SECONDS = 3600;
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param DurableStore     $durable    The binding's durable store.
     * @param FormTokens       $formTokens The protection values of forms.
     * @param HostSessions     $sessions   The binding's sessions, for the acting account.
     * @param AccountDirectory $accounts   The website's accounts, for their rights.
     * @param AccountLinks     $links      The lookup of links.
     * @param Mailer           $mailer     E-mail to the stored address of an account.
     * @param AccountProfile   $profiles   The names of the accounts, for the notifications.
     * @param SiteContext      $site       The website's address.
     * @param PluginPages      $pages      The sign-in page and the page of the own account.
     * @param Clock            $clock      The clock.
     * @param LoggerInterface  $logger     The core's log.
     */
    public function __construct(private readonly DurableStore $durable, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly Mailer $mailer, private readonly AccountProfile $profiles, private readonly SiteContext $site, private readonly PluginPages $pages, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Lists the accounts an administrator can choose: every account that administers the whole
     * installation now and is linked usably, without the acting one (criterion (8b)).
     *
     * @return list<AccountRef> The accounts, possibly none.
     */
    public function candidates(): array
    {
        $current = $this->sessions->current()?->account;
        $found = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            if (($current === null || !$current->equals($account)) && $this->administersLinked($account)) {
                $found[] = $account;
            }
        }
        return $found;
    }
    /**
     * Tells whether the signed-in account may choose, send the notification again and end the office.
     *
     * The pages show these actions only to such an account; the core checks it again on each of them
     * (criterion (8a)), so a page that shows too much changes nothing.
     *
     * @return bool True if an account is signed in that administers the whole installation and is
     *              linked usably now.
     */
    public function decides(): bool
    {
        $current = $this->sessions->current();
        return $current !== null && $this->administersLinked($current->account);
    }
    /**
     * Reports how far the second administrator is set up, read fresh.
     *
     * @return SecondAdministratorState The chosen account with its rights, its link, its acceptance,
     *                                  its notification and who chose it when; without an account
     *                                  while nobody is chosen or the entry cannot be read.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function state(): \TuurioId\Core\Protection\Api\SecondAdministratorState
    {
        $entry = $this->read();
        if ($entry === null) {
            return new \TuurioId\Core\Protection\Api\SecondAdministratorState(null, \false, \false, null);
        }
        $administrator = $this->accounts->status($entry['account'])->administersInstallation();
        $linked = $this->links->isUsableLinkedBackendAccount($entry['account']);
        $done = $administrator && $linked && $entry['acceptedAt'] !== null;
        return new \TuurioId\Core\Protection\Api\SecondAdministratorState($entry['account'], $administrator, $linked, $entry['acceptedAt'], $entry['noticeAt'], $entry['failedAt'], $done || !$administrator ? null : $this->againFrom($entry), $entry['by'], $entry['chosenAt']);
    }
    /**
     * Issues the protection value of the form that chooses.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken The value and the cookie that binds it to the browser.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function chooseForm(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\FormToken
    {
        return $this->formTokens->issue($request, self::CHOOSE_PURPOSE, self::CHOOSE_PURPOSE, self::FORM_SECONDS);
    }
    /**
     * Issues the protection value of the form that accepts, bound to the entry shown.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value and its cookie; null while nobody is chosen.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function acceptForm(ServerRequestInterface $request): ?\TuurioId\Core\Protection\Api\FormToken
    {
        $entry = $this->read();
        return $entry === null ? null : $this->formTokens->issue($request, self::ACCEPT_PURPOSE, self::subject($entry['account']), self::FORM_SECONDS);
    }
    /**
     * Issues the protection value of the form that sends the notification again, bound to the entry
     * shown.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value and its cookie; null while nobody is chosen.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function notifyForm(ServerRequestInterface $request): ?\TuurioId\Core\Protection\Api\FormToken
    {
        $entry = $this->read();
        return $entry === null ? null : $this->formTokens->issue($request, self::NOTIFY_PURPOSE, self::subject($entry['account']), self::FORM_SECONDS);
    }
    /**
     * Issues the protection value of the form that ends the office, bound to the entry shown.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value and its cookie; null while nobody is chosen.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function endForm(ServerRequestInterface $request): ?\TuurioId\Core\Protection\Api\FormToken
    {
        $entry = $this->read();
        return $entry === null ? null : $this->formTokens->issue($request, self::END_PURPOSE, self::subject($entry['account']), self::FORM_SECONDS);
    }
    /**
     * Issues the protection value of the form with which the chosen person gives the office back,
     * bound to the entry shown.
     *
     * @param ServerRequestInterface $request The request of the page.
     *
     * @return FormToken|null The value and its cookie; null while nobody is chosen.
     *
     * @throws \RuntimeException If the value cannot be stored.
     */
    public function giveBackForm(ServerRequestInterface $request): ?\TuurioId\Core\Protection\Api\FormToken
    {
        $entry = $this->read();
        return $entry === null ? null : $this->formTokens->issue($request, self::GIVE_BACK_PURPOSE, self::subject($entry['account']), self::FORM_SECONDS);
    }
    /**
     * Takes the account an administrator chose and tells the person.
     *
     * The acting account administers the whole installation and is linked (criterion (8a)); the chosen
     * account is another one that does so too (criterion (8b)). Choosing the account already chosen keeps the entry as it is and sends nothing
     * (criterion (6b)); another account replaces the entry, the new person has to accept and gets the
     * notification (criterion (6)). A failed dispatch leaves the choice in place; the page shows it
     * (criterion (6c)).
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the account is chosen now; false if the form, its protection value, the
     *              rights of the acting account or the chosen account did not fit; the refusal is
     *              logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function choose(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::ACCOUNT_FIELD, self::POOL_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        if ($this->formTokens->redeem($request, self::CHOOSE_PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '') === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        if ($current === null || !$this->administersLinked($current->account)) {
            return $this->refused('acting account is no linked administrator of the installation', $current?->account);
        }
        try {
            $chosen = new AccountRef($fields[self::ACCOUNT_FIELD] ?? '', $fields[self::POOL_FIELD] ?? '');
        } catch (InvalidInput) {
            return $this->refused('the form named no account', $current->account);
        }
        if ($chosen->equals($current->account)) {
            return $this->refused('the acting account cannot be its own second administrator', $current->account);
        }
        if (!$this->accounts->status($chosen)->administersInstallation()) {
            return $this->refused('the chosen account does not administer the installation', $current->account);
        }
        if (!$this->links->isUsableLinkedBackendAccount($chosen)) {
            return $this->refused('the chosen account is not linked', $current->account);
        }
        $logContext = ['chosen' => $chosen->id, 'chosen_pool' => $chosen->pool, 'account' => $current->account->id, 'pool' => $current->account->pool];
        $before = $this->read();
        if ($before !== null && $before['account']->equals($chosen)) {
            $this->logger->notice('tuurio-id.second-administrator.chosen', $logContext + ['same' => \true]);
            return \true;
        }
        $entry = self::fresh($chosen, $current->account, $this->clock->now());
        $this->durable->put(self::COLLECTION, self::KEY, self::encode($entry), null);
        $this->logger->notice('tuurio-id.second-administrator.chosen', $logContext);
        $this->notify(self::encode($entry), $entry, \false);
        return \true;
    }
    /**
     * Sends the notification to the chosen person again, on the request of an administrator.
     *
     * Only a linked administrator of the installation sends (criterion (8a)), for the entry the form
     * was shown for, while
     * the point is not done, and within the limits: at the earliest {@see self::NOTICE_PAUSE_SECONDS}
     * after the last notification and at most {@see self::NOTICES_AGAIN_PER_DAY} times a day
     * (criterion (6d)).
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the notification was handed to the website's mail; false if the form, the
     *              rights, the entry or the limits did not fit, or the dispatch failed; each case is
     *              logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function notifyAgain(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        $subject = $this->formTokens->redeem($request, self::NOTIFY_PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
        if ($subject === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        if ($current === null || !$this->administersLinked($current->account)) {
            return $this->refused('acting account is no linked administrator of the installation', $current?->account);
        }
        $stored = $this->durable->get(self::COLLECTION, self::KEY);
        $entry = $stored === null ? null : self::decode($stored->value);
        if ($stored === null || $entry === null || !hash_equals($subject, self::subject($entry['account']))) {
            return $this->refused('the entry changed meanwhile', $current->account);
        }
        $from = $this->state()->notifyAgainFrom;
        if ($from === null || $from > $this->clock->now()) {
            return $this->refused('the notification may not be sent again now', $current->account);
        }
        return $this->notify($stored->value, $entry, \true);
    }
    /**
     * Takes the acceptance of the office by the chosen person.
     *
     * Only the chosen account accepts, signed in itself, with {@see self::ACCEPT_FIELD} set to `1`,
     * and only while it administers the installation. The acceptance is written only if the entry is
     * still the one the form was shown for. If the person is linked already, the point is done now and
     * the choosing administrator hears it (criterion (6e)).
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the office is accepted now or was already; false if the form, its
     *              protection value, the acting account or the confirmation did not fit, or the
     *              entry changed meanwhile; the refusal is logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function accept(ServerRequestInterface $request): bool
    {
        try {
            $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::ACCEPT_FIELD], self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            return $this->refused($invalid->getMessage(), null);
        }
        $subject = $this->formTokens->redeem($request, self::ACCEPT_PURPOSE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
        if ($subject === null) {
            return $this->refused('protection value missing, used, expired or from another browser', null);
        }
        $current = $this->sessions->current();
        $stored = $this->durable->get(self::COLLECTION, self::KEY);
        $entry = $stored === null ? null : self::decode($stored->value);
        if ($current === null || $stored === null || $entry === null || !$entry['account']->equals($current->account) || !hash_equals($subject, self::subject($entry['account']))) {
            return $this->refused('the acting account is not the chosen one', $current?->account);
        }
        if (!$this->accounts->status($current->account)->administersInstallation()) {
            return $this->refused('the chosen account does not administer the installation', $current->account);
        }
        if (($fields[self::ACCEPT_FIELD] ?? '') !== '1') {
            return $this->refused('the office was not confirmed', $current->account);
        }
        if ($entry['acceptedAt'] !== null) {
            return \true;
        }
        $entry['acceptedAt'] = $this->clock->now();
        if (!$this->durable->replace(self::COLLECTION, self::KEY, $stored->value, self::encode($entry), null)) {
            return $this->refused('the entry changed meanwhile', $current->account);
        }
        $this->logger->notice('tuurio-id.second-administrator.accepted', ['account' => $current->account->id, 'pool' => $current->account->pool]);
        $this->settle();
        return \true;
    }
    /**
     * Ends the office on the request of an administrator, without choosing anew.
     *
     * Only a linked administrator of the installation ends it (criteria (7d), (8a)), for the entry the form was
     * shown for and with {@see self::END_FIELD} set to `1` (criterion (7g)); the chosen person uses
     * {@see self::giveBack()} instead. Afterwards nobody is chosen
     * and the point of the checklist is open; rights and link of the account stay as they are. The
     * former second administrator hears it (criterion (7b)); a failed dispatch is logged and changes
     * nothing.
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the office is ended now; false if the form, the confirmation, the rights or
     *              the entry did not fit; the refusal is logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function end(ServerRequestInterface $request): bool
    {
        $read = $this->redeemed($request, self::END_PURPOSE, [self::END_FIELD]);
        if ($read === null) {
            return \false;
        }
        [$current, $stored, $entry, $fields] = $read;
        if ($entry['account']->equals($current)) {
            return $this->refused('the chosen person gives the office back instead', $current);
        }
        if (!$this->administersLinked($current)) {
            return $this->refused('acting account is no linked administrator of the installation', $current);
        }
        if (($fields[self::END_FIELD] ?? '') !== '1') {
            return $this->refused('ending the office was not confirmed', $current);
        }
        if (!$this->clear($stored, $current)) {
            return \false;
        }
        $sent = $this->send($entry['account'], UserMessage::SecondAdminEndedSubject, UserMessage::SecondAdminEndedBody, [$this->site->currentSite()->homeUrl, $this->shownName($current)]);
        $this->logger->notice('tuurio-id.second-administrator.ended', ['account' => $current->id, 'pool' => $current->pool, 'chosen' => $entry['account']->id, 'chosen_pool' => $entry['account']->pool, 'notified' => $sent]);
        return \true;
    }
    /**
     * Takes the office back from the chosen person, on that person's own request.
     *
     * Only the chosen account gives it back, signed in itself, for the entry the form was shown for
     * (criterion (7d)), whether it accepted already or not. Afterwards nobody is chosen; rights and
     * link stay. The administrator who chose hears it (criterion (7c)).
     *
     * @param ServerRequestInterface $request The form's request.
     *
     * @return bool True if the office is given back now; false if the form, the acting account or the
     *              entry did not fit; the refusal is logged.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function giveBack(ServerRequestInterface $request): bool
    {
        $read = $this->redeemed($request, self::GIVE_BACK_PURPOSE);
        if ($read === null) {
            return \false;
        }
        [$current, $stored, $entry] = $read;
        if (!$entry['account']->equals($current)) {
            return $this->refused('the acting account is not the chosen one', $current);
        }
        if (!$this->clear($stored, $current)) {
            return \false;
        }
        $sent = $this->send($entry['by'], UserMessage::SecondAdminReturnedSubject, UserMessage::SecondAdminReturnedBody, [$this->site->currentSite()->homeUrl, $this->shownName($current)]);
        $this->logger->notice('tuurio-id.second-administrator.returned', ['account' => $current->id, 'pool' => $current->pool, 'by' => $entry['by']->id, 'by_pool' => $entry['by']->pool, 'notified' => $sent]);
        return \true;
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'second-administrator';
    }
    /**
     * {@inheritDoc}
     */
    public function intervalSeconds(): int
    {
        return self::INTERVAL_SECONDS;
    }
    /**
     * Tells the choosing administrator once that the point is done, when a link the person had lost
     * came back after the acceptance (criterion (6e)).
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function run(): void
    {
        $this->settle();
    }
    /**
     * Sends the notification "point done" to the choosing administrator, exactly once.
     *
     * The entry records it before the dispatch, so a second request at the same time finds it
     * recorded and sends nothing.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function settle(): void
    {
        $stored = $this->durable->get(self::COLLECTION, self::KEY);
        $entry = $stored === null ? null : self::decode($stored->value);
        if ($stored === null || $entry === null || $entry['doneAt'] !== null || !$this->state()->isDone()) {
            return;
        }
        $by = $entry['by'];
        $entry['doneAt'] = $this->clock->now();
        if (!$this->durable->replace(self::COLLECTION, self::KEY, $stored->value, self::encode($entry), null)) {
            return;
        }
        $sent = $this->send($by, UserMessage::SecondAdminDoneSubject, UserMessage::SecondAdminDoneBody, [$this->site->currentSite()->homeUrl, $this->shownName($entry['account'])]);
        $this->logger->notice($sent ? 'tuurio-id.second-administrator.done-noticed' : 'tuurio-id.second-administrator.done-notice-failed', ['account' => $by->id, 'pool' => $by->pool, 'chosen' => $entry['account']->id, 'chosen_pool' => $entry['account']->pool]);
    }
    /**
     * Sends the notification to the chosen person and records the outcome in the entry.
     *
     * The attempt is recorded before the dispatch (and, when sent again, counted), so that requests
     * at the same time stay within the limits; the outcome is written afterwards and lost only if the
     * entry changed meanwhile.
     *
     * @param string                                                                                                                                                               $stored The value the entry was read or written with.
     * @param array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int} $entry  The entry, with the administrator to name.
     * @param bool                                                                                                                                                                 $again  True if an administrator sends it again.
     *
     * @return bool True if the website's mail took the notification.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function notify(string $stored, array $entry, bool $again): bool
    {
        $now = $this->clock->now();
        $day = intdiv($now, 86400);
        $tried = $entry;
        $tried['triedAt'] = $now;
        if ($again) {
            $tried['again'] = ($entry['day'] === $day ? $entry['again'] : 0) + 1;
            $tried['day'] = $day;
        }
        if (!$this->durable->replace(self::COLLECTION, self::KEY, $stored, self::encode($tried), null)) {
            return $this->refused('the entry changed meanwhile', $entry['by']);
        }
        $sent = $this->send($entry['account'], UserMessage::SecondAdminChosenSubject, UserMessage::SecondAdminChosenBody, [$this->site->currentSite()->homeUrl, $this->shownName($entry['by']), MessagePlaceholder::ProviderName->fixedValue() ?? '', $this->pages->signInPage(), $this->pages->ownAccountPage()]);
        $outcome = $tried;
        if ($sent) {
            $outcome['noticeAt'] = $now;
            $outcome['failedAt'] = null;
        } else {
            $outcome['failedAt'] = $now;
        }
        $this->durable->replace(self::COLLECTION, self::KEY, self::encode($tried), self::encode($outcome), null);
        $this->logger->notice($sent ? 'tuurio-id.second-administrator.notice-sent' : 'tuurio-id.second-administrator.notice-failed', ['chosen' => $entry['account']->id, 'chosen_pool' => $entry['account']->pool, 'again' => $again]);
        return $sent;
    }
    /**
     * Tells whether an account administers the whole installation and is linked usably, both read now.
     *
     * The one definition of who decides about the second administrator and who can be chosen
     * (criteria (8a), (8b)).
     *
     * @param AccountRef $account The account.
     *
     * @return bool True for a linked administrator of the installation.
     */
    private function administersLinked(AccountRef $account): bool
    {
        return $this->accounts->status($account)->administersInstallation() && $this->links->isUsableLinkedBackendAccount($account);
    }
    /**
     * Hands one e-mail to the website's mail.
     *
     * @param AccountRef   $account    The recipient.
     * @param UserMessage  $subject    The subject.
     * @param UserMessage  $body       The text.
     * @param list<string> $parameters The values of the placeholders.
     *
     * @return bool True if the mail took it; false for a failure or an exception of the binding.
     */
    private function send(AccountRef $account, UserMessage $subject, UserMessage $body, array $parameters): bool
    {
        try {
            return $this->mailer->sendToAccount($account, $subject, $body, $parameters);
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * Returns the earliest time an administrator may send the notification again.
     *
     * @param array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int} $entry The entry.
     *
     * @return int|null Unix time; null while the limit of the day is used up.
     */
    private function againFrom(array $entry): ?int
    {
        $now = $this->clock->now();
        if ($entry['day'] === intdiv($now, 86400) && $entry['again'] >= self::NOTICES_AGAIN_PER_DAY) {
            return null;
        }
        return $entry['triedAt'] === null ? $now : max($now, $entry['triedAt'] + self::NOTICE_PAUSE_SECONDS);
    }
    /**
     * Returns the name the website shows for an account, for the notifications.
     *
     * @param AccountRef $account The account.
     *
     * @return string The display name, else the login name, else the identifier.
     */
    private function shownName(AccountRef $account): string
    {
        try {
            $profile = $this->profiles->profile($account);
        } catch (\Throwable) {
            $profile = null;
        }
        if ($profile !== null && trim($profile->displayName) !== '') {
            return $profile->displayName;
        }
        if ($profile !== null && trim($profile->loginName) !== '') {
            return $profile->loginName;
        }
        return $account->id;
    }
    /**
     * Reads a form for the entry it was shown for, with the acting account.
     *
     * @param ServerRequestInterface $request The form's request.
     * @param string                 $purpose The purpose of the form's protection value.
     * @param list<string>           $names   The fields to read besides the protection value.
     *
     * @return array{0: AccountRef, 1: string, 2: array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int}, 3: array<string, string>}|null The acting account, the stored value, the entry and the fields read; null after a logged refusal.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function redeemed(ServerRequestInterface $request, string $purpose, array $names = []): ?array
    {
        try {
            $fields = FormFields::fromPost($request, array_merge([\TuurioId\Core\Protection\Api\FormTokens::FIELD], $names), self::MAX_BODY_BYTES);
        } catch (InvalidInput $invalid) {
            $this->refused($invalid->getMessage(), null);
            return null;
        }
        $subject = $this->formTokens->redeem($request, $purpose, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
        if ($subject === null) {
            $this->refused('protection value missing, used, expired or from another browser', null);
            return null;
        }
        $current = $this->sessions->current();
        if ($current === null) {
            $this->refused('nobody is signed in', null);
            return null;
        }
        $stored = $this->durable->get(self::COLLECTION, self::KEY);
        $entry = $stored === null ? null : self::decode($stored->value);
        if ($stored === null || $entry === null || !hash_equals($subject, self::subject($entry['account']))) {
            $this->refused('the entry changed meanwhile', $current->account);
            return null;
        }
        return [$current->account, $stored->value, $entry, $fields];
    }
    /**
     * Leaves no chosen person, if the entry is still the one read.
     *
     * The entry is replaced by a value that names nobody, compared with the one read, so a choice made
     * meanwhile stays.
     *
     * @param string     $stored  The value the entry was read with.
     * @param AccountRef $current The acting account, for the log.
     *
     * @return bool True if nobody is chosen now; false after a logged refusal.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function clear(string $stored, AccountRef $current): bool
    {
        $none = json_encode(['ended_at' => $this->clock->now()], \JSON_THROW_ON_ERROR);
        if (!$this->durable->replace(self::COLLECTION, self::KEY, $stored, $none, null)) {
            return $this->refused('the entry changed meanwhile', $current);
        }
        return \true;
    }
    /**
     * Reads the entry.
     *
     * @return array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int}|null The entry; null without an entry or for one that cannot be read.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    private function read(): ?array
    {
        $stored = $this->durable->get(self::COLLECTION, self::KEY);
        return $stored === null ? null : self::decode($stored->value);
    }
    /**
     * Returns a new entry for a chosen account.
     *
     * @param AccountRef $account The chosen account.
     * @param AccountRef $by      The administrator who chose.
     * @param int        $now     Unix time of the choice.
     *
     * @return array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int} The entry.
     */
    private static function fresh(AccountRef $account, AccountRef $by, int $now): array
    {
        return ['account' => $account, 'acceptedAt' => null, 'by' => $by, 'noticeAt' => null, 'failedAt' => null, 'triedAt' => null, 'day' => 0, 'again' => 0, 'doneAt' => null, 'chosenAt' => $now];
    }
    /**
     * Decodes a stored entry.
     *
     * An entry names the chosen account, the administrator who chose and the time of the choice. A
     * value without one of them, as left by ending or giving back the office, reads as no entry; no
     * released version wrote entries of another form.
     *
     * @param string $value The stored value.
     *
     * @return array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int}|null The entry; null for a value that cannot be read.
     */
    private static function decode(string $value): ?array
    {
        $read = json_decode($value, \true);
        if (!is_array($read) || !is_string($read['id'] ?? null) || !is_string($read['pool'] ?? null)) {
            return null;
        }
        try {
            $account = new AccountRef($read['id'], $read['pool']);
        } catch (InvalidInput) {
            return null;
        }
        $chosenAt = self::time($read['chosen_at'] ?? null);
        if ($chosenAt === null || !is_string($read['by_id'] ?? null) || !is_string($read['by_pool'] ?? null)) {
            return null;
        }
        try {
            $by = new AccountRef($read['by_id'], $read['by_pool']);
        } catch (InvalidInput) {
            return null;
        }
        $day = $read['again_day'] ?? 0;
        $again = $read['again'] ?? 0;
        return ['account' => $account, 'acceptedAt' => self::time($read['accepted_at'] ?? null), 'by' => $by, 'noticeAt' => self::time($read['notice_at'] ?? null), 'failedAt' => self::time($read['notice_failed_at'] ?? null), 'triedAt' => self::time($read['notice_tried_at'] ?? null), 'day' => is_int($day) && $day > 0 ? $day : 0, 'again' => is_int($again) && $again > 0 ? $again : 0, 'doneAt' => self::time($read['done_notice_at'] ?? null), 'chosenAt' => $chosenAt];
    }
    /**
     * Reads a stored time.
     *
     * @param mixed $value The stored value.
     *
     * @return int|null The Unix time; null for anything that is no positive whole number.
     */
    private static function time(mixed $value): ?int
    {
        return is_int($value) && $value > 0 ? $value : null;
    }
    /**
     * Encodes an entry for the store.
     *
     * @param array{account: AccountRef, acceptedAt: int|null, by: AccountRef, noticeAt: int|null, failedAt: int|null, triedAt: int|null, day: int, again: int, doneAt: int|null, chosenAt: int} $entry The entry.
     *
     * @return string The stored value.
     */
    private static function encode(array $entry): string
    {
        return json_encode(['id' => $entry['account']->id, 'pool' => $entry['account']->pool, 'accepted_at' => $entry['acceptedAt'], 'by_id' => $entry['by']->id, 'by_pool' => $entry['by']->pool, 'notice_at' => $entry['noticeAt'], 'notice_failed_at' => $entry['failedAt'], 'notice_tried_at' => $entry['triedAt'], 'again_day' => $entry['day'], 'again' => $entry['again'], 'done_notice_at' => $entry['doneAt'], 'chosen_at' => $entry['chosenAt']], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }
    /**
     * Returns the subject the forms of an entry are bound to.
     *
     * @param AccountRef $account The chosen account.
     *
     * @return string A hash of the account.
     */
    private static function subject(AccountRef $account): string
    {
        return hash('sha256', $account->pool . "\n" . $account->id);
    }
    /**
     * Logs a refusal.
     *
     * @param string          $reason  Why the step was refused.
     * @param AccountRef|null $account The acting account, if known.
     *
     * @return bool Always false.
     */
    private function refused(string $reason, ?AccountRef $account): bool
    {
        $this->logger->notice('tuurio-id.second-administrator.refused', ['reason' => $reason, 'account' => $account?->id, 'pool' => $account?->pool]);
        return \false;
    }
}

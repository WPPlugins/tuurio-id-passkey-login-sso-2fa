<?php

/**
 * The approval of a critical operation by another linked administrator.
 *
 * Use case UC-25, steps 2 to 6, errors F1 to F6 and F8; UC-09 F1 and F2; UC-21 F3; UC-02 step 2.
 * Requirements ANF-KERN-423 (a request instead of the operation; the other linked administrators
 * notified; only another account with backend access and another Tuurio account approves, after a
 * renewed sign-in; with several approvers the first decision counts; subject, rights and settings
 * checked before the operation runs exactly as requested; both notified; everything logged; what the
 * settings page says at the switch), ANF-KERN-424 (expiry after 48 hours, withdrawal, loss of backend
 * access or link, no account left that can approve; the requester notified and shown a hint in the
 * plugin; no approval by oneself, also not through a second account with the same Tuurio account; one
 * open request per subject; no way round), ANF-KERN-425 (the approval works only while another account
 * can approve; otherwise the core switches the setting off, logs it, tells the administrators and the
 * account that went, and warns; it never switches on again by itself), ANF-KERN-140 (the
 * administrators of the area and of the whole installation decide; the administrators of the
 * installation count for every area), ANF-KERN-137 (finished requests and their hints deleted at the
 * latest after 24 hours), ANF-KERN-428, ANF-KERN-429 and ANF-KERN-432 (pages and forms); "Fristen Block
 * 4b".
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\AccountLink\Api\AdministratorMail;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountEventListener;
use TuurioId\Core\Binding\Api\AccountStateListener;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Diagnostics\Api\OpenApprovals;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps requests for approval, lets the right administrators decide, and runs the approved operation.
 *
 * {@see CriticalOperations} hands every operation that needs the four-eyes approval to
 * {@see self::request()} while the approval is switched on and effective. The core stores a request
 * under its subject (one per subject, through an indivisible add), mails the other linked
 * administrators and answers "waiting for approval". If several accounts can approve, the first
 * approval or rejection counts: it takes the request through compare-and-replace, and the second
 * decision finds none (ANF-KERN-423).
 *
 * The approval works only while another account can approve the installation's operations
 * ({@see FurtherAdministrators::anotherCanApprove()}). If none can any more, the core switches the
 * setting off through the one write path of the settings, logs it, tells the linked administrators and
 * the account whose loss caused it, lets every open request lapse and warns on the settings page
 * ({@see self::ensureEffective()}, ANF-KERN-425). It checks that when the settings page is read
 * ({@see self::page()}), before every critical operation ({@see self::applies()}), when the host
 * reports a deleted or locked account, and at every run of the periodic task, which also catches rights
 * taken away without a report. The setting never switches on again by itself. There is no way round a
 * missing approver: the confirmation link of earlier versions is gone; a critical operation then needs
 * the renewed sign-in alone (ANF-KERN-421).
 *
 * The system binding shows {@see self::page()} in the plugin's settings and sends its forms to
 * {@see self::decide()}. Renewed sign-ins return through {@see CriticalOperations::complete()}. The
 * binding runs this class as a periodic task, which lets expired requests, requests whose requester
 * lost backend access or link and requests nobody can approve any more lapse and tells the requester.
 * After a lapse the requester also sees a hint in the plugin for {@see self::KEEP_SECONDS}: nothing was
 * carried out, the change is to be asked for again (ANF-KERN-424). When the host reports a deleted or
 * locked account, its open requests are removed at once (ANF-KERN-130); the binding registers this
 * class with {@see \TuurioId\Core\Binding\Api\HostEvents} for that.
 *
 * Who may approve is decided in one place ({@see self::mayApprove()}): another account than the
 * requester, existing, unlocked, with backend access, responsible for the area (ANF-KERN-140), for the
 * installation's operations an administrator of the whole installation, linked to a Tuurio account
 * other than the requester's, and the one that signed in again. Who may ask is decided in one place as
 * well ({@see CriticalOperationRegistry::requesterFailure()}). Right before an operation runs, the rights
 * of both persons are read again for exactly this operation: the approver's through
 * {@see self::mayApprove()}, the requester's through that rule and the link it had when asking. An
 * approval takes the request once through compare-and-replace, so two approvals at the same time run
 * the operation once; the operation then runs through {@see OperationRunner}, which compares the state
 * again.
 *
 * Module description: see {@see ProtectionModule}.
 */
final class FourEyesApproval implements PeriodicTask, AccountEventListener, AccountStateListener, OpenApprovals
{
    /**
     * The setting that switches the four-eyes approval on (ANF-KERN-607; field of the settings).
     */
    public const SETTING = 'four_eyes_approval';
    /**
     * Collection of open requests for a second administrator, one per subject.
     */
    public const COLLECTION = 'four-eyes';
    /**
     * Collection of the confirmation links of earlier versions. Nothing is written there any more; what
     * an earlier version left is removed when the plugin is updated or switched on again
     * ({@see self::voidAll()}, ANF-KERN-425, ANF-KERN-627).
     */
    public const LINK_COLLECTION = 'four-eyes-link';
    /**
     * Collection of the hints "your request lapsed", one per lapsed request, kept for
     * {@see self::KEEP_SECONDS} (ANF-KERN-424, ANF-KERN-137).
     */
    public const LAPSED_COLLECTION = 'four-eyes-lapsed';
    /**
     * Collection of the note that the approval switched itself off (ANF-KERN-425).
     */
    public const OFF_COLLECTION = 'four-eyes-off';
    /**
     * Key of that note.
     */
    public const OFF_KEY = 'switched-off';
    /**
     * Deadline of a request for a second administrator: 48 hours ("Fristen Block 4b").
     */
    public const REQUEST_SECONDS = 172800;
    /**
     * Time a lapsed request stays in the store for the periodic task to tell the requester; within
     * 24 hours (ANF-KERN-137).
     */
    public const KEEP_SECONDS = 86400;
    /**
     * Purpose of the protection value of a decision.
     */
    public const PURPOSE_DECIDE = 'four_eyes_decide';
    /**
     * Name of the field that carries the decision or the confirmation.
     */
    public const CHOICE_FIELD = 'tuurio-id-four-eyes-choice';
    /**
     * Decision: approve.
     */
    public const CHOICE_APPROVE = 'approve';
    /**
     * Decision: reject.
     */
    public const CHOICE_REJECT = 'reject';
    /**
     * Decision of the requester: withdraw.
     */
    public const CHOICE_WITHDRAW = 'withdraw';
    /**
     * Step of a renewed sign-in that approves a request.
     */
    public const STEP_APPROVE = 'four_eyes_approve';
    /**
     * Validity of a form's protection value: 30 minutes.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Name of the periodic task.
     */
    public const TASK_NAME = 'four-eyes';
    /**
     * Prefix of short-lived keys.
     */
    private const KEY_PREFIX = 'tuurio-id:four-eyes:';
    /**
     * Largest number of requests read at once.
     */
    private const PAGE = 100;
    /**
     * Reason in the log when a request lapses because its requester may no longer ask for it.
     */
    private const REQUESTER_LAPSED = 'requester lost the rights for the operation or the link';
    /**
     * Reason in the log when a request lapses because no account can approve it any more.
     */
    private const NO_APPROVER = 'no account can approve the request any more';
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the approval.
     *
     * @param CriticalOperationRegistry $registry          The register, for the rule of the installation.
     * @param OperationRunner           $runner            Runs an approved operation.
     * @param RenewedSignIn             $renewed           The renewed sign-in.
     * @param DurableStore              $durable           Holds the requests.
     * @param ShortLivedStore           $store             Holds approvals during a renewed sign-in and
     *                                                     opened links.
     * @param SettingsSource            $settings          The settings, for the switch.
     * @param AccountDirectory          $accounts          The website's accounts.
     * @param AccountLinks              $links             Lookup of account links.
     * @param AdministratorMail         $administratorMail The one definition of responsible administrators.
     * @param Mailer                    $mailer            Mail to the requester and the approver.
     * @param HostSessions              $sessions          The host's sessions.
     * @param FormTokens                $formTokens        Protection values of the core's forms.
     * @param SiteContext               $site              The website and the current request.
     * @param CoreResponses             $responses         Builder of redirects.
     * @param RandomSource              $random            Source of identifiers.
     * @param AuditLog                  $audit             The log store.
     * @param Clock                     $clock             The clock.
     * @param LoggerInterface           $logger            The log.
     * @param SettingsWriter            $writer            The one write path of the settings, for
     *                                                     switching the approval off (ANF-KERN-425).
     * @param FurtherAdministrators     $further           Tells whether another account can approve.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, private readonly \TuurioId\Core\Protection\Api\OperationRunner $runner, private readonly \TuurioId\Core\Protection\Api\RenewedSignIn $renewed, private readonly DurableStore $durable, private readonly ShortLivedStore $store, private readonly SettingsSource $settings, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly AdministratorMail $administratorMail, private readonly Mailer $mailer, private readonly HostSessions $sessions, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly SiteContext $site, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, private readonly RandomSource $random, private readonly AuditLog $audit, private readonly Clock $clock, LoggerInterface $logger, private readonly SettingsWriter $writer, private readonly \TuurioId\Core\Protection\Api\FurtherAdministrators $further)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether an operation waits for approval now.
     *
     * Before it answers, it checks that the approval still works ({@see self::ensureEffective()}): a
     * critical operation never waits for an approval nobody can give (ANF-KERN-425).
     *
     * @param string $operation The operation's name.
     *
     * @return bool True if the operation needs the four-eyes approval, the setting is switched on and
     *              another account can approve.
     *
     * @throws \RuntimeException If the settings or the accounts cannot be read, or the setting cannot be
     *                           switched off.
     *
     * @phpstan-impure
     */
    public function applies(string $operation): bool
    {
        return $this->ensureEffective() && $this->registry->needsFourEyes($operation);
    }
    /**
     * Switches the approval off if it is switched on and no other account can approve any more.
     *
     * Use cases UC-02, UC-09 F1 and F2, UC-21 F3, UC-25 F6 (ANF-KERN-425). The decision and the write
     * are one step of the settings' write path: the stored setting is read under its lock, the accounts
     * are read fresh, and only then "off" is written, so two requests at once switch it off once. What
     * follows happens once as well: the note for the warning, the entry in the log, the lapse of every
     * open request (ANF-KERN-424), and the e-mails to the linked administrators and to the account whose
     * loss caused it. The setting is never switched on here.
     *
     * @param AccountRef|null $gone The account the host reported as deleted or locked, if that report
     *                              is the occasion; it is told as well.
     *
     * @return bool True if the approval is switched on and works; false if it is off, also when this
     *              call switched it off.
     *
     * @throws \RuntimeException If the settings or the accounts cannot be read or the setting cannot
     *                           be written; then nothing changed.
     */
    public function ensureEffective(?AccountRef $gone = null): bool
    {
        if (($this->settings->read()[self::SETTING] ?? \false) !== \true) {
            return \false;
        }
        $further = $this->further;
        $effective = \true;
        $written = $this->writer->change(static function (array $stored) use ($further, &$effective): array {
            if (($stored[self::SETTING] ?? \false) !== \true) {
                $effective = \false;
                return [];
            }
            if ($further->anotherCanApprove()) {
                return [];
            }
            $effective = \false;
            return [self::SETTING => \false];
        });
        if ($written === []) {
            return $effective;
        }
        $now = $this->clock->now();
        try {
            $this->durable->put(self::OFF_COLLECTION, self::OFF_KEY, (string) $now, null);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
        }
        try {
            $this->audit->append(new AuditEntry($now, 'four_eyes.switched_off', null, $gone, null, null, null, ['reason' => 'no other account can approve', 'setting' => self::SETTING, 'previous' => 'true', 'value' => 'false']));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.audit-failed', ['error' => $failure::class, 'action' => 'four_eyes.switched_off']);
        }
        try {
            $this->lapseAll('no other account can approve');
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.unexpected-error', ['error' => $failure::class]);
        }
        $home = $this->site->currentSite()->homeUrl;
        $told = [];
        $values = [];
        try {
            // The e-mail names the account whose loss caused it and leads to the setting and to the
            // task "further administrator" (ANF-KERN-425).
            $values = [MessageValues::host($home), $home, $this->administratorMail->pageAddress(AdminPage::SettingsSecurity) ?: $home, $gone === null ? '' : MessageValues::sentence(UserMessage::FourEyesGoneAccount, [$this->administratorMail->accountName($gone)]), $this->administratorMail->pageAddress(AdminPage::YourAccess) ?: $home];
            $told = $this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, null, null);
            $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::FourEyesSwitchedOffSubject, UserMessage::FourEyesSwitchedOffBody, $values);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.mail-failed', ['error' => $failure::class]);
        }
        $alreadyTold = $gone !== null && array_filter($told, static fn(AccountRef $account): bool => $account->equals($gone)) !== [];
        if ($gone !== null && !$alreadyTold) {
            try {
                if ($values === [] || !$this->mailer->sendToAccount($gone, UserMessage::FourEyesSwitchedOffSubject, UserMessage::FourEyesSwitchedOffBody, $values)) {
                    $this->logger->warning('tuurio-id.four-eyes.mail-failed', ['account' => $gone->id, 'pool' => $gone->pool, 'message' => UserMessage::FourEyesSwitchedOffSubject->value]);
                }
            } catch (\Throwable $failure) {
                $this->logger->warning('tuurio-id.four-eyes.mail-failed', ['account' => $gone->id, 'pool' => $gone->pool, 'message' => UserMessage::FourEyesSwitchedOffSubject->value]);
            }
        }
        return \false;
    }
    /**
     * Returns the warning for the settings page.
     *
     * @return UserMessage|null {@see UserMessage::FourEyesSwitchedOff} from the moment the approval
     *                          switched itself off until an administrator switches it on again; null
     *                          otherwise (ANF-KERN-425).
     *
     * @throws \RuntimeException If the settings or the durable store cannot be read.
     *
     * @phpstan-impure
     */
    public function notice(): ?UserMessage
    {
        if ($this->durable->get(self::OFF_COLLECTION, self::OFF_KEY) === null) {
            return null;
        }
        if (($this->settings->read()[self::SETTING] ?? \false) === \true) {
            // An administrator switched it on again: the warning has done its work.
            $this->forget(self::OFF_COLLECTION, self::OFF_KEY);
            return null;
        }
        return UserMessage::FourEyesSwitchedOff;
    }
    /**
     * Lists what the settings page says at the switch of the approval (ANF-KERN-423, criterion (5)).
     *
     * @return list<UserMessage> Five sentences in their order: the operations; the accounts that can
     *                           approve a request of the current account
     *                           ({@see UserMessage::FourEyesFactApprovers}, whose values are the number
     *                           and the names of {@see self::approversOfCurrent()}) or that none can;
     *                           that the first decision counts; that the approval switches itself off;
     *                           the warning for exactly two accounts.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function facts(): array
    {
        return [UserMessage::FourEyesFactOperations, $this->approversOfCurrent() === [] ? UserMessage::FourEyesFactNoApprover : UserMessage::FourEyesFactApprovers, UserMessage::FourEyesFactFirstDecision, UserMessage::FourEyesFactSwitchesOff, UserMessage::FourEyesFactTwoAccounts];
    }
    /**
     * Lists the accounts that can approve an operation of the installation the current account asks
     * for: the other linked administrators of the installation with another Tuurio account.
     *
     * @return list<AccountRef> The accounts; empty without a signed-in account or if none can approve.
     *
     * @throws \RuntimeException If the binding fails.
     *
     * @phpstan-impure
     */
    public function approversOfCurrent(): array
    {
        $current = $this->sessions->current()?->account;
        $own = $current === null ? null : $this->links->tuurioAccountFor($current);
        if ($current === null) {
            return [];
        }
        $approvers = [];
        foreach ($this->further->administrators() as $administrator) {
            $link = $this->links->tuurioAccountFor($administrator->account);
            if (!$administrator->own && $link !== null && ($own === null || !$link->equals($own))) {
                $approvers[] = $administrator->account;
            }
        }
        return $approvers;
    }
    /**
     * Asks another linked administrator instead of running the operation.
     *
     * @param ServerRequestInterface $browser         The request of the requester's browser.
     * @param OperationRequest       $request         The operation.
     * @param string                 $state           The state it relies on.
     * @param AccountRef             $requester       The requester.
     * @param TuurioAccountId        $requesterTuurio The Tuurio account of the requester's renewed sign-in.
     * @param string                 $target          The return page.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::FourEyesWaiting}, or why nothing
     *                           was asked: an open request about the same subject, or no account that
     *                           may approve exactly this request; there is no other way (ANF-KERN-424).
     *
     * @throws \RuntimeException If a store fails.
     */
    public function request(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\OperationRequest $request, string $state, AccountRef $requester, TuurioAccountId $requesterTuurio, string $target): ResponseInterface
    {
        $now = $this->clock->now();
        $record = new \TuurioId\Core\Protection\Api\FourEyesRequest($this->newId(), $request, $state, $requester, $requesterTuurio, $now, $now + self::REQUEST_SECONDS);
        if ($this->approvers($record) === []) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'no account may approve this request', $record);
        }
        if (!$this->durable->add(self::COLLECTION, self::key($request->subject), $record->encode(), $record->expiresAt + self::KEEP_SECONDS) && !$this->replaceUnreadable(self::key($request->subject), $record)) {
            return $this->withMessage($target, UserMessage::FourEyesRequestOpen, 'an open request has the same subject', $record);
        }
        $this->record('four_eyes.requested', $record, null);
        $this->mailOthers($record);
        return $this->responses->withMessage($target, UserMessage::FourEyesWaiting);
    }
    /**
     * Puts a new request in the place of a stored one that can no longer be read.
     *
     * A request stored under an earlier rule, for example with another number of values for its
     * summary, is no request any more: no page shows it and nobody can approve it, so it must not keep
     * a new request about the same subject out until the store forgets it. The
     * replacement compares the stored value, so a readable request written meanwhile stays.
     *
     * @param string          $key    The key of the subject.
     * @param FourEyesRequest $record The new request.
     *
     * @return bool True if the unreadable request was replaced; false if the place holds a readable
     *              request or changed meanwhile.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function replaceUnreadable(string $key, \TuurioId\Core\Protection\Api\FourEyesRequest $record): bool
    {
        $stored = $this->durable->get(self::COLLECTION, $key);
        if ($stored === null) {
            return \false;
        }
        try {
            \TuurioId\Core\Protection\Api\FourEyesRequest::decode($stored->value);
            return \false;
        } catch (InvalidInput) {
        }
        if (!$this->durable->replace(self::COLLECTION, $key, $stored->value, $record->encode(), $record->expiresAt + self::KEEP_SECONDS)) {
            return \false;
        }
        $this->logger->warning('tuurio-id.four-eyes.unreadable-replaced', ['operation' => $record->request->operation]);
        return \true;
    }
    /**
     * Tells until when a request about a subject is open and waits for another administrator (UC-25
     * step 3).
     *
     * Only the store is read; a taken, expired or unreadable request counts as none.
     *
     * @param string $subject The subject of the request.
     *
     * @return int|null The end of the open request (UTC seconds), or null if none is open.
     *
     * @throws \RuntimeException If the durable store fails.
     *
     * @phpstan-impure
     */
    public function openUntil(string $subject): ?int
    {
        $entry = $this->durable->get(self::COLLECTION, self::key($subject));
        try {
            $record = $entry === null ? null : \TuurioId\Core\Protection\Api\FourEyesRequest::decode($entry->value);
        } catch (InvalidInput) {
            $record = null;
        }
        return $record !== null && !$record->taken && !$record->isExpired($this->clock->now()) ? $record->expiresAt : null;
    }
    /**
     * Counts the open requests of the whole installation, for the start page (ANF-KERN-638 (b)).
     *
     * It issues no protection value and changes nothing; who may decide a request is shown by
     * {@see self::page()}.
     *
     * @return int The number of requests that are neither decided nor expired.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function openCount(): int
    {
        return count($this->openRequests());
    }
    /**
     * Lists the open requests the current account may see.
     *
     * @param ServerRequestInterface $request The request of the settings page.
     *
     * @return FourEyesPage The requests the account may approve or withdraw, each with the protection
     *                      value of its form; the warning after the approval switched itself off; the
     *                      hints about lapsed requests of the account; what the page says at the switch
     *                      and who can approve.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\FourEyesPage
    {
        // Reading the settings page is one of the moments the core checks whether the approval still
        // works (ANF-KERN-425).
        $this->ensureEffective();
        $current = $this->sessions->current();
        $items = [];
        $cookies = [];
        if ($current !== null) {
            foreach ($this->openRequests() as $record) {
                $mayWithdraw = $record->requester->equals($current->account);
                $mayApprove = !$mayWithdraw && $this->mayApprove($record, $current->account, null);
                if (!$mayWithdraw && !$mayApprove) {
                    continue;
                }
                $token = $this->formTokens->issue($request, self::PURPOSE_DECIDE, $current->id . '|' . $record->id, self::FORM_SECONDS);
                $cookies[$token->bindingCookie] = \true;
                $items[] = new \TuurioId\Core\Protection\Api\FourEyesItem($record->id, $record->request->summary, $record->request->summaryParameters, $record->requester, $record->createdAt, $record->expiresAt, $mayApprove, $mayWithdraw, $token);
            }
        }
        return new \TuurioId\Core\Protection\Api\FourEyesPage($items, $this->notice(), array_keys($cookies), $current === null ? [] : $this->lapsedOf($current->account), $this->facts(), $this->approversOfCurrent());
    }
    /**
     * Acts on a decision: approve, reject or withdraw.
     *
     * @param ServerRequestInterface $request    The submission of the form.
     * @param string                 $returnPage The settings page.
     *
     * @return ResponseInterface The redirect to Tuurio for the approver's renewed sign-in, or to the
     *                           settings page with the outcome.
     */
    public function decide(ServerRequestInterface $request, string $returnPage): ResponseInterface
    {
        $target = $this->target($returnPage);
        try {
            try {
                $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::CHOICE_FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput) {
                return $this->withMessage($target, UserMessage::FourEyesExpired, 'form malformed', null);
            }
            $issuedFor = $this->formTokens->redeem($request, self::PURPOSE_DECIDE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
            $current = $this->sessions->current();
            $parts = explode('|', $issuedFor ?? '', 2);
            if ($current === null || count($parts) !== 2 || !hash_equals($parts[0], $current->id)) {
                return $this->withMessage($target, UserMessage::FourEyesExpired, 'protection value missing, used, expired, from another browser or another session', null);
            }
            $found = $this->find($parts[1]);
            if ($found === null) {
                return $this->withMessage($target, UserMessage::FourEyesExpired, 'request unknown or decided', null);
            }
            [$record, $stored] = $found;
            return match ($fields[self::CHOICE_FIELD] ?? '') {
                self::CHOICE_WITHDRAW => $this->withdraw($record, $stored, $current->account, $target),
                self::CHOICE_REJECT => $this->reject($record, $stored, $current->account, $target),
                self::CHOICE_APPROVE => $this->beginApproval($request, $record, $current, $target),
                default => $this->withMessage($target, UserMessage::FourEyesExpired, 'unknown decision', $record),
            };
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Continues a renewed sign-in that returned for an approval.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return ResponseInterface The redirect with the outcome.
     */
    public function complete(VerifiedSignIn $verified): ResponseInterface
    {
        $context = $verified->context;
        try {
            $pending = $this->store->take(self::KEY_PREFIX . 'approve:' . ($context->values['pending'] ?? ''));
            $current = $this->sessions->current();
            $parts = explode('|', $pending ?? '', 4);
            if (count($parts) !== 4 || $current === null || $current->id !== $parts[0] || $current->account->id !== $parts[1] || $current->account->pool !== $parts[2]) {
                return $this->withMessage($context->target, UserMessage::CriticalOperationExpired, 'approval unknown or expired, or session changed since the start', null);
            }
            $result = $this->renewed->check($verified, $current->account, \false);
            if ($result !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
                return $this->withMessage($context->target, \TuurioId\Core\Protection\Api\RenewedSignIn::refusal($result), 'renewed sign-in of the approver not accepted: ' . $result->value, null);
            }
            $this->sessions->rotate($current->id);
            return $this->approve($parts[3], $current->account, $verified->identity->tuurioAccount, $context->target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($context->target, $unexpected);
        }
    }
    /**
     * Answers a renewed sign-in of an approval that failed at Tuurio.
     *
     * @param OidcFailure $failure The failure.
     *
     * @return ResponseInterface The redirect with a fixed message; nothing changed.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        return $this->withMessage($failure->context->target ?? $this->site->currentSite()->homeUrl, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'renewed sign-in failed at Tuurio: ' . $failure->kind->value, null);
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return self::TASK_NAME;
    }
    /**
     * {@inheritDoc}
     */
    public function intervalSeconds(): int
    {
        return 900;
    }
    /**
     * Checks that the approval still works, and lets requests lapse that expired, whose requester lost
     * the rights for the operation or the link, or that no account can approve any more; the requester
     * is told (ANF-KERN-424, ANF-KERN-425).
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function run(): void
    {
        $this->ensureEffective();
        foreach ($this->entries(self::COLLECTION) as [$record, $stored]) {
            if ($record->taken) {
                continue;
            }
            $reason = match (\true) {
                $record->isExpired($this->clock->now()) => 'expired',
                !$this->requesterValid($record) => self::REQUESTER_LAPSED,
                $this->approvers($record) === [] => self::NO_APPROVER,
                default => null,
            };
            if ($reason !== null && $this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->lapse($record, $reason);
            }
        }
    }
    /**
     * Lets every open request lapse and tells each requester.
     *
     * @param string $reason Why, for the log.
     *
     * @return int The number of requests that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests that lapsed before stay
     *                           lapsed.
     */
    private function lapseAll(string $reason): int
    {
        $count = 0;
        foreach ($this->entries(self::COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->lapse($record, $reason);
                $count++;
            }
        }
        return $count;
    }
    /**
     * Lets every open request lapse, after the plugin was switched on again (ANF-KERN-630 (1)), and
     * removes the confirmation links an earlier version left (ANF-KERN-425, ANF-KERN-627).
     *
     * Nothing asked for before the switch-off may take effect afterwards. Each open request lapses as on
     * expiry: it is removed, logged, and its requester is told. A confirmation link of an earlier
     * version can no longer be redeemed anyway; it is removed and logged, and its requester is not
     * mailed. A request an approval has taken at this moment is left to that approval.
     *
     * @return int The number of requests and links that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests and links removed before stay
     *                           removed.
     */
    public function voidAll(): int
    {
        return $this->lapseAll('plugin switched on again') + $this->voidLegacyLinks('plugin switched on again');
    }
    /**
     * Removes the confirmation links of earlier versions and logs each one.
     *
     * A link that cannot be deleted is not swallowed: the failure reaches the caller, so an update that
     * removes the links is not reported as done and runs again (ANF-KERN-627, ANF-KERN-142).
     *
     * @param string $reason Why, for the log.
     *
     * @return int The number of links removed.
     *
     * @throws \RuntimeException If the durable store fails; the links removed before stay removed.
     */
    public function voidLegacyLinks(string $reason): int
    {
        $count = 0;
        foreach ($this->entries(self::LINK_COLLECTION) as [$record]) {
            $this->durable->delete(self::LINK_COLLECTION, self::key($record->request->subject));
            $this->record('four_eyes.lapsed', $record, null, ['reason' => $reason]);
            $count++;
        }
        return $count;
    }
    /**
     * Lets the open requests of a Tuurio account lapse after its logout from Tuurio
     * (ANF-KERN-136, UC-14).
     *
     * A logout from Tuurio makes every running operation of the account void: what its renewed
     * sign-in asked for before must not take effect through another administrator's approval
     * afterwards. Each open request of that Tuurio account lapses as on expiry: removed, logged, its
     * requester told. A request an approval has taken at this moment is left to it, as in
     * {@see self::voidAll()}.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account the logout names.
     *
     * @return int The number of requests that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests removed before stay removed.
     */
    public function signedOutAtTuurio(TuurioAccountId $tuurioAccount): int
    {
        $count = 0;
        foreach ($this->entries(self::COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $record->requesterTuurio->equals($tuurioAccount) && $this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->lapse($record, 'requester signed out at Tuurio');
                $count++;
            }
        }
        return $count;
    }
    /**
     * Removes the open requests of a deleted account (ANF-KERN-130) and switches the approval off if
     * no other account can approve any more (ANF-KERN-425).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function accountDeleted(AccountRef $account): void
    {
        $this->removeRequestsOf($account, 'requester deleted', \true);
        $this->ensureEffective($account);
    }
    /**
     * Removes the open requests of a locked account, which can neither ask nor approve (ANF-KERN-424
     * F4), and switches the approval off if no other account can approve any more (ANF-KERN-425).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function accountLocked(AccountRef $account): void
    {
        $this->removeRequestsOf($account, 'requester locked', \true);
        $this->ensureEffective($account);
    }
    /**
     * Switches the approval off at once if, without the rights of this account, no other account can
     * approve any more (ANF-KERN-425): the warning before the change says so, and the requests that can
     * no longer be approved lapse now, not at the next periodic run.
     *
     * @param AccountRef $account The account that lost the rights of an administrator.
     *
     * @throws \RuntimeException If the binding or the durable store fails.
     */
    public function administratorRightsLost(AccountRef $account): void
    {
        $this->ensureEffective($account);
    }
    /**
     * Does nothing: a change of the pool changes no open request.
     *
     * @param AccountRef $before The account before.
     * @param AccountRef $after  The account after.
     */
    public function accountPoolChanged(AccountRef $before, AccountRef $after): void
    {
    }
    /**
     * Does nothing: an account usable again changes no open request.
     *
     * @param AccountRef $account The account.
     */
    public function accountReactivated(AccountRef $account): void
    {
    }
    /**
     * Does nothing: an unlocked account changes no open request.
     *
     * @param AccountRef $account The account.
     */
    public function accountUnlocked(AccountRef $account): void
    {
    }
    /**
     * Does nothing: raised rights change no open request.
     *
     * @param AccountRef $account The account.
     */
    public function rightsRaised(AccountRef $account): void
    {
    }
    /**
     * Adds no warning before a change of an account.
     *
     * @param AccountRef $account The account.
     * @param string     $change  The change the host is about to make.
     *
     * @return list<UserMessage> Always empty; a lost right lets open requests lapse at the next run.
     */
    public function beforeAccountChange(AccountRef $account, string $change): array
    {
        return [];
    }
    /**
     * Lists the open requests and links of an account, for a request for information (ANF-KERN-633).
     *
     * @param AccountRef $account The account.
     *
     * @return list<PersonalDataItem> One item per request or link, without the link's check value.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function personalDataOf(AccountRef $account): array
    {
        $items = [];
        foreach ([self::COLLECTION, self::LINK_COLLECTION] as $collection) {
            foreach ($this->entries($collection) as [$record]) {
                if ($record->requester->equals($account)) {
                    $items[] = new PersonalDataItem($collection === self::COLLECTION ? 'four_eyes_request' : 'four_eyes_link', ['id' => $record->id, 'operation' => $record->request->operation, 'subject' => $record->request->subject, 'tuurio_account' => $record->requesterTuurio->issuer->value . '|' . $record->requesterTuurio->subject, 'created' => gmdate('Y-m-d\TH:i:s\Z', $record->createdAt), 'expires' => gmdate('Y-m-d\TH:i:s\Z', $record->expiresAt)]);
                }
            }
        }
        foreach ($this->lapsedOf($account) as $lapsed) {
            $items[] = new PersonalDataItem('four_eyes_lapsed', ['summary' => $lapsed->summary->value, 'lapsed' => gmdate('Y-m-d\TH:i:s\Z', $lapsed->lapsedAt)]);
        }
        return $items;
    }
    /**
     * Deletes the open requests and links of an account, for a request for deletion (ANF-KERN-633);
     * nothing is kept, and no new entry naming the person is written.
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function erasePersonalDataOf(AccountRef $account): void
    {
        $this->removeRequestsOf($account, 'deletion of personal data', \false);
    }
    /**
     * Removes every open request and link an account asked for.
     *
     * @param AccountRef $account The account.
     * @param string     $reason  Why, for the log.
     * @param bool       $record  True to write the lapse to the log store.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function removeRequestsOf(AccountRef $account, string $reason, bool $record): void
    {
        foreach ([self::COLLECTION, self::LINK_COLLECTION] as $collection) {
            foreach ($this->entries($collection) as [$found]) {
                if (!$found->requester->equals($account)) {
                    continue;
                }
                $this->durable->delete($collection, self::key($found->request->subject));
                if ($record) {
                    $this->record('four_eyes.lapsed', $found, null, ['reason' => $reason]);
                } else {
                    $this->logger->notice('tuurio-id.four-eyes.removed', ['reason' => $reason, 'operation' => $found->request->operation]);
                }
            }
        }
        // The hints of the account go with it: nobody is left to read them.
        $prefix = self::lapsedPrefix($account);
        foreach ($this->lapsedEntries($prefix) as $key) {
            $this->durable->delete(self::LAPSED_COLLECTION, $key);
        }
    }
    /**
     * Lists the hints about lapsed requests of an account, the newest first (ANF-KERN-424).
     *
     * @param AccountRef $account The requester.
     *
     * @return list<FourEyesLapsed> The hints that are not older than {@see self::KEEP_SECONDS}.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function lapsedOf(AccountRef $account): array
    {
        $found = [];
        foreach ($this->lapsedEntries(self::lapsedPrefix($account)) as $key) {
            $entry = $this->durable->get(self::LAPSED_COLLECTION, $key);
            $decoded = $entry === null ? null : json_decode($entry->value, \true);
            if (!is_array($decoded)) {
                continue;
            }
            $summary = is_string($decoded['summary'] ?? null) ? UserMessage::tryFrom($decoded['summary']) : null;
            $parameters = is_array($decoded['parameters'] ?? null) ? array_values(array_filter($decoded['parameters'], is_string(...))) : [];
            if ($summary !== null && is_int($decoded['at'] ?? null)) {
                $found[] = new \TuurioId\Core\Protection\Api\FourEyesLapsed($summary, $parameters, $decoded['at']);
            }
        }
        usort($found, static fn(\TuurioId\Core\Protection\Api\FourEyesLapsed $a, \TuurioId\Core\Protection\Api\FourEyesLapsed $b): int => $b->lapsedAt <=> $a->lapsedAt);
        return $found;
    }
    /**
     * Lists the keys of the hints that begin with a prefix.
     *
     * @param string $prefix The prefix of an account.
     *
     * @return list<string> The keys.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function lapsedEntries(string $prefix): array
    {
        $keys = [];
        $after = null;
        do {
            $page = $this->durable->entries(self::LAPSED_COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (str_starts_with($entry->key, $prefix)) {
                    $keys[] = $entry->key;
                }
            }
        } while ($page !== []);
        return $keys;
    }
    /**
     * Returns the prefix of the keys of an account's hints.
     *
     * @param AccountRef $account The requester.
     *
     * @return string 64 hexadecimal characters and a hyphen.
     */
    private static function lapsedPrefix(AccountRef $account): string
    {
        return hash('sha256', 'tuurio-id:four-eyes-lapsed:' . $account->pool . '|' . $account->id) . '-';
    }
    /**
     * Starts or completes an approval.
     *
     * @param ServerRequestInterface $browser The request of the approver's browser.
     * @param FourEyesRequest        $record  The request.
     * @param HostSession            $current The approver's session.
     * @param string                 $target  The settings page.
     *
     * @return ResponseInterface The redirect to Tuurio, or with the outcome.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function beginApproval(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\FourEyesRequest $record, HostSession $current, string $target): ResponseInterface
    {
        $approver = $current->account;
        if (!$this->mayApprove($record, $approver, null)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not approve this request', $record);
        }
        $link = $this->links->tuurioAccountFor($approver);
        if ($link !== null && !$this->renewed->isNeeded($current, \true, \false)) {
            return $this->approve($record->id, $approver, $link, $target);
        }
        $pending = $this->newId();
        $this->store->put(self::KEY_PREFIX . 'approve:' . $pending, $current->id . '|' . $approver->id . '|' . $approver->pool . '|' . $record->id, \TuurioId\Core\Protection\Api\CriticalOperations::PENDING_SECONDS);
        try {
            $start = $this->renewed->start($browser, $approver, $target, ['step' => self::STEP_APPROVE, 'pending' => $pending]);
        } catch (OidcFailure $failure) {
            return $this->withMessage($target, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'flow to Tuurio could not start', $record);
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Approves a request after the approver's renewed sign-in and runs the operation.
     *
     * @param string          $id             The request's identifier.
     * @param AccountRef      $approver       The approver.
     * @param TuurioAccountId $approverTuurio The Tuurio account of the approver's renewed sign-in.
     * @param string          $target         The settings page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function approve(string $id, AccountRef $approver, TuurioAccountId $approverTuurio, string $target): ResponseInterface
    {
        $found = $this->find($id);
        if ($found === null) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request unknown or decided', null);
        }
        [$record, $stored] = $found;
        if (!$this->mayApprove($record, $approver, $approverTuurio)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not approve this request', $record);
        }
        $key = self::key($record->request->subject);
        if (!$this->durable->replace(self::COLLECTION, $key, $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        if ($record->isExpired($this->clock->now()) || !$this->requesterValid($record)) {
            $this->lapse($record, $record->isExpired($this->clock->now()) ? 'expired' : self::REQUESTER_LAPSED);
            return $this->responses->withMessage($target, UserMessage::FourEyesExpired);
        }
        $outcome = $this->runner->run($record->request, $record->state, new \TuurioId\Core\Protection\Api\OperationActors($record->requester, $record->requesterTuurio, $approver, $approverTuurio));
        $this->forget(self::COLLECTION, $key);
        $this->record('four_eyes.approved', $record, $approver);
        [$subject, $body] = $outcome === UserMessage::CriticalOperationDone ? [UserMessage::FourEyesDoneSubject, UserMessage::FourEyesDoneBody] : [UserMessage::FourEyesNotDoneSubject, UserMessage::FourEyesNotDoneBody];
        $this->mail($record->requester, $subject, $body, $record, $approver);
        $this->mail($approver, $subject, $body, $record, $approver);
        // The operation may have taken away the only other account that can approve, for example by
        // removing its connection: the approval switches itself off at once (ANF-KERN-425).
        try {
            $this->ensureEffective();
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.four-eyes.unexpected-error', ['error' => $failure::class]);
        }
        return $this->responses->withMessage($target, $outcome);
    }
    /**
     * Withdraws a request of the current account.
     *
     * @param FourEyesRequest $record The request.
     * @param string          $stored The request as stored.
     * @param AccountRef      $actor  The current account.
     * @param string          $target The settings page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function withdraw(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $stored, AccountRef $actor, string $target): ResponseInterface
    {
        if (!$record->requester->equals($actor)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'only the requester withdraws', $record);
        }
        if (!$this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        $this->lapse($record, 'withdrawn');
        return $this->responses->withMessage($target, UserMessage::FourEyesWithdrawn);
    }
    /**
     * Rejects a request; the approver need not sign in again, because rejecting changes nothing.
     *
     * @param FourEyesRequest $record The request.
     * @param string          $stored The request as stored.
     * @param AccountRef      $actor  The current account.
     * @param string          $target The settings page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function reject(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $stored, AccountRef $actor, string $target): ResponseInterface
    {
        if (!$this->mayApprove($record, $actor, null)) {
            return $this->withMessage($target, UserMessage::FourEyesNotAllowed, 'account may not decide on this request', $record);
        }
        $key = self::key($record->request->subject);
        if (!$this->durable->replace(self::COLLECTION, $key, $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
            return $this->withMessage($target, UserMessage::FourEyesExpired, 'request changed by another decision', $record);
        }
        $this->forget(self::COLLECTION, $key);
        $this->record('four_eyes.rejected', $record, $actor);
        $this->mail($record->requester, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesRejectedBody, $record, $actor);
        $this->mail($actor, UserMessage::FourEyesRejectedSubject, UserMessage::FourEyesRejectedBody, $record, $actor);
        return $this->responses->withMessage($target, UserMessage::FourEyesRejected);
    }
    /**
     * Decides whether an account may approve or reject a request: the one definition.
     *
     * @param FourEyesRequest      $record         The request.
     * @param AccountRef           $candidate      The account.
     * @param TuurioAccountId|null $signedInTuurio The Tuurio account of its renewed sign-in, if checked.
     *
     * @return bool True if it is another usable account with backend access, responsible for the area,
     *              an administrator of the whole installation where the operation needs one, linked to
     *              a Tuurio account other than the requester's, and, if given, linked to the one that
     *              signed in.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function mayApprove(\TuurioId\Core\Protection\Api\FourEyesRequest $record, AccountRef $candidate, ?TuurioAccountId $signedInTuurio): bool
    {
        if ($candidate->equals($record->requester)) {
            return \false;
        }
        $status = $this->accounts->status($candidate);
        if (!$status->isUsable() || !$status->backendAccess || \TuurioId\Core\Protection\Api\CriticalOperationRegistry::forInstallationAdministrators($record->request->operation, $record->request->area) && !$status->administersInstallation()) {
            return \false;
        }
        $link = $this->links->tuurioAccountFor($candidate);
        if ($link === null || $link->equals($record->requesterTuurio) || $signedInTuurio !== null && !$link->equals($signedInTuurio)) {
            return \false;
        }
        foreach ($this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester) as $responsible) {
            if ($responsible->equals($candidate)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Lists the accounts that may approve a request.
     *
     * @param FourEyesRequest $record The request.
     *
     * @return list<AccountRef> The accounts; empty if only the requester is linked.
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function approvers(\TuurioId\Core\Protection\Api\FourEyesRequest $record): array
    {
        $approvers = [];
        foreach ($this->administratorMail->recipients(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester) as $candidate) {
            if ($this->mayApprove($record, $candidate, null)) {
                $approvers[] = $candidate;
            }
        }
        return $approvers;
    }
    /**
     * Tells whether the requester may still ask for exactly this operation and has the link it had when
     * asking.
     *
     * The rights are read now and checked with the one rule for asking
     * ({@see CriticalOperationRegistry::requesterFailure()}), right before the operation runs: an
     * administrator of the whole installation who lost that right, but kept backend access, gets no
     * operation of the installation done (ANF-KERN-140, ANF-KERN-423). The state the operation relies on
     * holds no rights, so it cannot catch this.
     *
     * @param FourEyesRequest $record The request.
     *
     * @return bool True if so (ANF-KERN-424 F4).
     *
     * @throws \RuntimeException If the binding fails.
     */
    private function requesterValid(\TuurioId\Core\Protection\Api\FourEyesRequest $record): bool
    {
        if (\TuurioId\Core\Protection\Api\CriticalOperationRegistry::requesterFailure($this->accounts->status($record->requester), $record->request) !== null) {
            return \false;
        }
        $link = $this->links->tuurioAccountFor($record->requester);
        return $link !== null && $link->equals($record->requesterTuurio);
    }
    /**
     * Ends a request that lapsed, tells the requester by e-mail and leaves the hint for the plugin
     * (ANF-KERN-424).
     *
     * @param FourEyesRequest $record The request, already taken.
     * @param string          $reason Why, for the log.
     */
    private function lapse(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $reason): void
    {
        $this->forget(self::COLLECTION, self::key($record->request->subject));
        $this->record('four_eyes.lapsed', $record, null, ['reason' => $reason]);
        // The hint in the plugin: nothing was carried out, the change is to be asked for again. A
        // withdrawn request needs none, the requester did it.
        if ($reason !== 'withdrawn') {
            try {
                $now = $this->clock->now();
                $this->durable->put(self::LAPSED_COLLECTION, self::lapsedPrefix($record->requester) . $record->id, StrictJson::encode(['summary' => $record->request->summary->value, 'parameters' => $record->request->summaryParameters, 'at' => $now], \true), $now + self::KEEP_SECONDS);
            } catch (\Throwable $failure) {
                $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
            }
        }
        // The e-mail says why the request lapsed, in words of the recipient (ANF-KERN-424).
        $why = match ($reason) {
            'expired' => UserMessage::FourEyesLapsedExpired,
            'withdrawn' => UserMessage::FourEyesLapsedWithdrawn,
            'no other account can approve', 'plugin switched on again' => UserMessage::FourEyesLapsedSwitchedOff,
            default => UserMessage::FourEyesLapsedAccess,
        };
        $this->mail($record->requester, UserMessage::FourEyesLapsedSubject, UserMessage::FourEyesLapsedBody, $record, null, $why);
    }
    /**
     * Finds an open request by its identifier.
     *
     * @param string $id The identifier.
     *
     * @return array{FourEyesRequest, string}|null The request and its stored form, or null if it is
     *                                             unknown, taken or unreadable.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function find(string $id): ?array
    {
        foreach ($this->entries(self::COLLECTION) as $entry) {
            if (!$entry[0]->taken && hash_equals($entry[0]->id, $id)) {
                return $entry;
            }
        }
        return null;
    }
    /**
     * Lists the readable requests of a collection, read to its end.
     *
     * Page by page until the store returns an empty page: a page shorter than the limit need not be the
     * last one ({@see \TuurioId\Core\Binding\Api\DurableStore::entries()}), so the list is never cut
     * short.
     *
     * @param string $collection The collection.
     *
     * @return list<array{FourEyesRequest, string}> Each request with its stored form.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function entries(string $collection): array
    {
        $found = [];
        $after = null;
        do {
            $page = $this->durable->entries($collection, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                try {
                    $found[] = [\TuurioId\Core\Protection\Api\FourEyesRequest::decode($entry->value), $entry->value];
                } catch (InvalidInput) {
                    $this->logger->warning('tuurio-id.four-eyes.unreadable', []);
                }
            }
        } while ($page !== []);
        return $found;
    }
    /**
     * Lists the open requests.
     *
     * @return list<FourEyesRequest> The requests that are neither taken nor expired.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function openRequests(): array
    {
        $open = [];
        foreach ($this->entries(self::COLLECTION) as [$record]) {
            if (!$record->taken && !$record->isExpired($this->clock->now())) {
                $open[] = $record;
            }
        }
        return $open;
    }
    /**
     * Deletes a finished request; a failing store leaves it to its deadline (ANF-KERN-137).
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     */
    private function forget(string $collection, string $key): void
    {
        try {
            $this->durable->delete($collection, $key);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
        }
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
     * @return list<string> The values in the order of the text's placeholders.
     */
    private function mailValues(UserMessage $body, \TuurioId\Core\Protection\Api\FourEyesRequest $record, ?AccountRef $person = null, ?UserMessage $why = null): array
    {
        $home = $this->site->currentSite()->homeUrl;
        $values = [];
        foreach ($body->placeholders() as $placeholder) {
            $values[] = match ($placeholder) {
                MessagePlaceholder::ChangeSummary => MessageValues::changeForMail($record->request->summary, $record->request->summaryParameters),
                MessagePlaceholder::WebsiteHost => MessageValues::host($home),
                MessagePlaceholder::AccountName => $this->administratorMail->accountName($person ?? $record->requester),
                MessagePlaceholder::Link => $this->administratorMail->pageAddress(AdminPage::Approvals) ?: $home,
                MessagePlaceholder::Sentence => MessageValues::sentence($why),
                default => $home,
            };
        }
        return $values;
    }
    /**
     * Mails the other responsible administrators about a new request.
     *
     * @param FourEyesRequest $record The request.
     */
    private function mailOthers(\TuurioId\Core\Protection\Api\FourEyesRequest $record): void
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
    private function mail(AccountRef $account, UserMessage $subject, UserMessage $body, \TuurioId\Core\Protection\Api\FourEyesRequest $record, ?AccountRef $person = null, ?UserMessage $why = null): bool
    {
        $parameters = $this->mailValues($body, $record, $person, $why);
        try {
            $sent = $this->mailer->sendToAccount($account, $subject, $body, $parameters);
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
    private function record(string $action, \TuurioId\Core\Protection\Api\FourEyesRequest $record, ?AccountRef $approver, array $extra = []): void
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
     * Returns a new random identifier.
     *
     * @return string 32 hexadecimal characters.
     */
    private function newId(): string
    {
        return bin2hex($this->random->bytes(16));
    }
    /**
     * Returns the key of a subject in the durable store.
     *
     * @param string $subject The subject.
     *
     * @return string 64 hexadecimal characters.
     */
    private static function key(string $subject): string
    {
        return hash('sha256', 'tuurio-id:four-eyes-subject:' . $subject);
    }
    /**
     * Returns a page of the current website to return to.
     *
     * @param string $page The page the binding names.
     *
     * @return string The page, or the start page if it is no page of this website.
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Logs a refusal or a lapse and redirects with its message.
     *
     * @param string               $target  The page.
     * @param UserMessage          $message The message.
     * @param string               $reason  Why, for the log.
     * @param FourEyesRequest|null $record  The request concerned, if known.
     *
     * @return ResponseInterface The redirect.
     */
    private function withMessage(string $target, UserMessage $message, string $reason, ?\TuurioId\Core\Protection\Api\FourEyesRequest $record): ResponseInterface
    {
        $this->logger->notice('tuurio-id.four-eyes.refused', ['reason' => $reason, 'operation' => $record?->request->operation ?? '']);
        return $this->responses->withMessage($target, $message);
    }
    /**
     * Answers an unexpected failure: no operation ran through this call, and the log says what failed.
     *
     * @param string     $target     The page.
     * @param \Throwable $unexpected The failure.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::CriticalOperationFailed}.
     */
    private function unexpected(string $target, \Throwable $unexpected): ResponseInterface
    {
        $this->logger->error('tuurio-id.four-eyes.unexpected-error', ['error' => $unexpected::class]);
        return $this->responses->withMessage($target, UserMessage::CriticalOperationFailed);
    }
}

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
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\DurableStore;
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
use TuurioId\Core\Protection\Internal\FourEyesDecisions;
use TuurioId\Core\Protection\Internal\FourEyesEligibility;
use TuurioId\Core\Protection\Internal\FourEyesNotices;
use TuurioId\Core\Protection\Internal\FourEyesRecords;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\RandomSource;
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
final class FourEyesApproval implements PeriodicTask, AccountEventListener, AccountStateListener, OpenApprovals, \TuurioId\Core\Protection\Api\FourEyesNames
{
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * The stored requests and the hints about lapsed ones.
     */
    private readonly FourEyesRecords $records;
    /**
     * The e-mails and log entries about requests.
     */
    private readonly FourEyesNotices $notices;
    /**
     * Who may approve or withdraw a request.
     */
    private readonly FourEyesEligibility $eligibility;
    /**
     * The decisions on requests and their lapse.
     */
    private readonly FourEyesDecisions $decisions;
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
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, \TuurioId\Core\Protection\Api\OperationRunner $runner, private readonly \TuurioId\Core\Protection\Api\RenewedSignIn $renewed, private readonly DurableStore $durable, private readonly ShortLivedStore $store, private readonly SettingsSource $settings, AccountDirectory $accounts, AccountLinks $links, AdministratorMail $administratorMail, Mailer $mailer, private readonly HostSessions $sessions, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly SiteContext $site, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, RandomSource $random, AuditLog $audit, private readonly Clock $clock, LoggerInterface $logger, private readonly SettingsWriter $writer, private readonly \TuurioId\Core\Protection\Api\FurtherAdministrators $further)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->records = new FourEyesRecords($durable, $clock, $random, $this->logger);
        $this->notices = new FourEyesNotices($site, $administratorMail, $mailer, $audit, $clock, $this->logger);
        $this->eligibility = new FourEyesEligibility($accounts, $links, $administratorMail, $this->records, $sessions, $further);
        $this->decisions = new FourEyesDecisions($this->records, $this->notices, $this->eligibility, $links, $renewed, $runner, $store, $durable, $sessions, $responses, $clock, $this->logger, fn(): bool => $this->ensureEffective());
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
        $this->decisions->switchedOff($gone);
        return \false;
    }
    /**
     * Tells whether the approval switched itself off and nobody has switched it on again, for the
     * start page (ANF-KERN-425, ANF-KERN-638 (a)).
     *
     * It only reads: the start page changes nothing, so the stored mark stays until
     * {@see self::notice()} clears it.
     *
     * @return bool True from the moment the approval switched itself off until an administrator
     *              switches it on again.
     *
     * @throws \RuntimeException If the settings or the durable store cannot be read.
     *
     * @phpstan-impure
     */
    public function switchedOffItself(): bool
    {
        return $this->durable->get(self::OFF_COLLECTION, self::OFF_KEY) !== null && ($this->settings->read()[self::SETTING] ?? \false) !== \true;
    }
    /**
     * Returns the warning for the settings page.
     *
     * Unlike {@see self::switchedOffItself()} it also clears the stored mark once an administrator
     * has switched the approval on again.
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
            $this->records->forget(self::OFF_COLLECTION, self::OFF_KEY);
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
        return $this->eligibility->approversOfCurrent();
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
        $record = new \TuurioId\Core\Protection\Api\FourEyesRequest($this->records->newId(), $request, $state, $requester, $requesterTuurio, $now, $now + self::REQUEST_SECONDS);
        if ($this->eligibility->approvers($record) === []) {
            return $this->decisions->withMessage($target, UserMessage::FourEyesNotAllowed, 'no account may approve this request', $record);
        }
        if (!$this->durable->add(self::COLLECTION, FourEyesRecords::key($request->subject), $record->encode(), $record->expiresAt + self::KEEP_SECONDS) && !$this->records->replaceUnreadable(FourEyesRecords::key($request->subject), $record)) {
            return $this->decisions->withMessage($target, UserMessage::FourEyesRequestOpen, 'an open request has the same subject', $record);
        }
        $this->notices->record('four_eyes.requested', $record, null);
        $this->notices->mailOthers($record);
        return $this->responses->withMessage($target, UserMessage::FourEyesWaiting);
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
        $entry = $this->durable->get(self::COLLECTION, FourEyesRecords::key($subject));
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
        return count($this->records->openRequests());
    }
    /**
     * Counts the open requests the current account may approve or withdraw, for the counter at the
     * menu and the notice that leads to the page of approvals (ANF-WP-516 (b), ANF-KERN-424).
     *
     * The requests counted are exactly those {@see self::page()} lists for the same account: both use
     * {@see self::openRequestsOf()}, so the number and the page cannot differ. A request about an area
     * the account does not administer is not counted, although it is open in the installation; for
     * all open requests, as on the start page, use {@see self::openCount()}. It issues no protection
     * value and changes nothing.
     *
     * @return int The number; 0 without a session of the plugin.
     *
     * @throws \RuntimeException If a store fails.
     *
     * @phpstan-impure
     */
    public function openCountOfCurrent(): int
    {
        $current = $this->sessions->current();
        return $current === null ? 0 : count($this->eligibility->openRequestsOf($current->account));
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
            foreach ($this->eligibility->openRequestsOf($current->account) as [$record, $mayApprove, $mayWithdraw]) {
                $token = $this->formTokens->issue($request, self::PURPOSE_DECIDE, $current->id . '|' . $record->id, self::FORM_SECONDS);
                $cookies[$token->bindingCookie] = \true;
                $items[] = new \TuurioId\Core\Protection\Api\FourEyesItem($record->id, $record->request->summary, $record->request->summaryParameters, $record->requester, $record->createdAt, $record->expiresAt, $mayApprove, $mayWithdraw, $token);
            }
        }
        return new \TuurioId\Core\Protection\Api\FourEyesPage($items, $this->notice(), array_keys($cookies), $current === null ? [] : $this->records->lapsedOf($current->account), $this->facts(), $this->approversOfCurrent());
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
                return $this->decisions->withMessage($target, UserMessage::FourEyesExpired, 'form malformed', null);
            }
            $issuedFor = $this->formTokens->redeem($request, self::PURPOSE_DECIDE, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '');
            $current = $this->sessions->current();
            $parts = explode('|', $issuedFor ?? '', 2);
            if ($current === null || count($parts) !== 2 || !hash_equals($parts[0], $current->id)) {
                return $this->decisions->withMessage($target, UserMessage::FourEyesExpired, 'protection value missing, used, expired, from another browser or another session', null);
            }
            $found = $this->records->find($parts[1]);
            if ($found === null) {
                return $this->decisions->withMessage($target, UserMessage::FourEyesExpired, 'request unknown or decided', null);
            }
            [$record, $stored] = $found;
            return match ($fields[self::CHOICE_FIELD] ?? '') {
                self::CHOICE_WITHDRAW => $this->decisions->withdraw($record, $stored, $current->account, $target),
                self::CHOICE_REJECT => $this->decisions->reject($record, $stored, $current->account, $target),
                self::CHOICE_APPROVE => $this->decisions->beginApproval($request, $record, $current, $target),
                default => $this->decisions->withMessage($target, UserMessage::FourEyesExpired, 'unknown decision', $record),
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
            $pending = $this->store->take(FourEyesDecisions::KEY_PREFIX . 'approve:' . ($context->values['pending'] ?? ''));
            $current = $this->sessions->current();
            $parts = explode('|', $pending ?? '', 4);
            if (count($parts) !== 4 || $current === null || $current->id !== $parts[0] || $current->account->id !== $parts[1] || $current->account->pool !== $parts[2]) {
                return $this->decisions->withMessage($context->target, UserMessage::CriticalOperationExpired, 'approval unknown or expired, or session changed since the start', null);
            }
            $result = $this->renewed->check($verified, $current->account, \false);
            if ($result !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
                return $this->decisions->withMessage($context->target, \TuurioId\Core\Protection\Api\RenewedSignIn::refusal($result), 'renewed sign-in of the approver not accepted: ' . $result->value, null);
            }
            $sessionId = $this->sessions->rotate($current->id);
            $after = $this->renewed->check($verified, $current->account, \false);
            if ($after !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
                return $this->decisions->withMessage($context->target, \TuurioId\Core\Protection\Api\RenewedSignIn::refusal($after), 'approval sign-in no longer valid after rotation', null);
            }
            return $this->decisions->approve($parts[3], $current->account, $verified->identity->tuurioAccount, $context->target, $sessionId, $verified);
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
        return $this->decisions->withMessage($failure->context->target ?? $this->site->currentSite()->homeUrl, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'renewed sign-in failed at Tuurio: ' . $failure->kind->value, null);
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
        $this->decisions->lapseDue();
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
        return $this->decisions->lapseAll('plugin switched on again') + $this->voidLegacyLinks('plugin switched on again');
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
        foreach ($this->records->entries(self::LINK_COLLECTION) as [$record]) {
            $this->durable->delete(self::LINK_COLLECTION, FourEyesRecords::key($record->request->subject));
            $this->notices->record('four_eyes.lapsed', $record, null, ['reason' => $reason]);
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
        return $this->decisions->lapseOf($tuurioAccount);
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
        $this->decisions->removeRequestsOf($account, 'requester deleted', \true);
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
        $this->decisions->removeRequestsOf($account, 'requester locked', \true);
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
        return $this->records->personalDataOf($account);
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
        $this->decisions->removeRequestsOf($account, 'deletion of personal data', \false);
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

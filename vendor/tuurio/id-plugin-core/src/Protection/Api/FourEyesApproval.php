<?php

/**
 * The approval of a critical operation by a second administrator, and the confirmation by link while
 * only one administrator is linked.
 *
 * Use case UC-25, steps 2 to 6, errors F1 to F6 and F8; UC-09 F1 and F2; UC-21 F3; UC-02 step 2.
 * Requirements ANF-KERN-423 (a request instead of the operation; the other linked administrators
 * notified; only another account with backend access and another Tuurio account approves, after a
 * renewed sign-in; subject, rights and settings checked before the operation runs exactly as
 * requested; both notified; everything logged), ANF-KERN-424 (expiry after 48 hours, withdrawal, loss
 * of backend access or link; the requester notified; no approval by oneself, also not through a second
 * account with the same Tuurio account; one open request per subject), ANF-KERN-425 (only one
 * administrator: renewed sign-in, then a confirmation link with the properties of ANF-KERN-106 to 108,
 * bound to subject and state; only the confirmation runs the operation; the notice on the settings
 * page), ANF-KERN-140 (the administrators of the area and of the whole installation decide; the
 * administrators of the installation count for every area), ANF-KERN-137 (finished requests deleted at
 * the latest after 24 hours), ANF-KERN-428, ANF-KERN-429 and ANF-KERN-432 (pages, forms, the value of
 * the link out of the address bar); "Fristen Block 4b".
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
use TuurioId\Core\Diagnostics\Api\OpenApprovals;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps requests for approval, lets the right administrators decide, and runs the approved operation.
 *
 * {@see CriticalOperations} hands every operation that needs the four-eyes approval to
 * {@see self::request()} while the approval is switched on. If another administrator may approve, the
 * core stores a request under its subject (one per subject, through an indivisible add), mails the other
 * linked administrators and answers "waiting for approval". If none may, because only one administrator
 * is linked, it mails a confirmation link to the requester instead (ANF-KERN-425).
 *
 * The system binding shows {@see self::page()} in the plugin's settings and sends its forms to
 * {@see self::decide()}; the link opens the binding's confirmation page
 * ({@see \TuurioId\Core\Binding\Api\SiteContext::confirmationPage()}) with the parameter
 * {@see self::LINK_PARAMETER}, which the binding hands to {@see self::openLink()}; the page itself shows
 * {@see self::confirmationPage()} and sends its forms to {@see self::confirm()}. Renewed sign-ins return
 * through {@see CriticalOperations::complete()}. The binding runs this class as a periodic task, which
 * lets expired requests and requests whose requester lost backend access or link lapse and tells the
 * requester.
 *
 * A confirmation link is meant for the case that nobody else can approve; it lapses as soon as a second
 * administrator could approve, and the requester asks again (ANF-KERN-136 (2)). When the host reports a
 * deleted or locked account, its open requests and links are removed at once (ANF-KERN-130); the
 * binding registers this class with {@see \TuurioId\Core\Binding\Api\HostEvents} for that.
 *
 * Who may approve is decided in one place ({@see self::mayApprove()}): another account than the
 * requester, existing, unlocked, with backend access, responsible for the area (ANF-KERN-140), for the
 * installation's operations an administrator of the whole installation, linked to a Tuurio account
 * other than the requester's, and the one that signed in again. Who may ask is decided in one place as
 * well ({@see CriticalOperationRegistry::requesterFailure()}). Right before an operation runs, the rights
 * of both persons are read again for exactly this operation: the approver's through
 * {@see self::mayApprove()}, the requester's through that rule and the link it had when asking. An
 * approval or confirmation takes the request once through compare-and-replace, so two approvals at the
 * same time run the operation once; the operation then runs through {@see OperationRunner}, which
 * compares the state again.
 *
 * An opened confirmation link is remembered for the browser together with the request it belongs to.
 * The confirmation page and its form accept it only for exactly that request, and confirming or
 * rejecting uses it up; a later link for the same subject needs its own mail (ANF-KERN-106,
 * ANF-KERN-425).
 *
 * Module description: see {@see ProtectionModule}.
 */
final class FourEyesApproval implements PeriodicTask, AccountEventListener, OpenApprovals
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
     * Collection of open confirmations by link, one per subject.
     */
    public const LINK_COLLECTION = 'four-eyes-link';
    /**
     * Deadline of a request for a second administrator: 48 hours ("Fristen Block 4b").
     */
    public const REQUEST_SECONDS = 172800;
    /**
     * Deadline of a confirmation link: 60 minutes ("Fristen Block 4b", as in Block 1a).
     */
    public const LINK_SECONDS = 3600;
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
     * Purpose of the protection value of the confirmation page.
     */
    public const PURPOSE_CONFIRM = 'four_eyes_confirm';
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
     * Answer on the confirmation page: confirm.
     */
    public const CHOICE_CONFIRM = 'confirm';
    /**
     * Answer on the confirmation page of another browser: sign in again first.
     */
    public const CHOICE_SIGN_IN = 'sign_in';
    /**
     * Parameter of the confirmation link.
     */
    public const LINK_PARAMETER = 'tuurio-id-four-eyes';
    /**
     * Step of a renewed sign-in that approves a request.
     */
    public const STEP_APPROVE = 'four_eyes_approve';
    /**
     * Step of a renewed sign-in that lets another browser confirm.
     */
    public const STEP_CONFIRM = 'four_eyes_confirm';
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
     * @param BrowserBinding            $binding           Binding of the confirmation to a browser.
     * @param SiteContext               $site              The website and the current request.
     * @param CoreResponses             $responses         Builder of redirects.
     * @param RandomSource              $random            Source of identifiers and link values.
     * @param AuditLog                  $audit             The log store.
     * @param Clock                     $clock             The clock.
     * @param LoggerInterface           $logger            The log.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, private readonly \TuurioId\Core\Protection\Api\OperationRunner $runner, private readonly \TuurioId\Core\Protection\Api\RenewedSignIn $renewed, private readonly DurableStore $durable, private readonly ShortLivedStore $store, private readonly SettingsSource $settings, private readonly AccountDirectory $accounts, private readonly AccountLinks $links, private readonly AdministratorMail $administratorMail, private readonly Mailer $mailer, private readonly HostSessions $sessions, private readonly \TuurioId\Core\Protection\Api\FormTokens $formTokens, private readonly \TuurioId\Core\Protection\Api\BrowserBinding $binding, private readonly SiteContext $site, private readonly \TuurioId\Core\Protection\Api\CoreResponses $responses, private readonly RandomSource $random, private readonly AuditLog $audit, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Tells whether an operation waits for approval now.
     *
     * @param string $operation The operation's name.
     *
     * @return bool True if the operation needs the four-eyes approval and the setting is switched on.
     *
     * @throws \RuntimeException If the settings cannot be read.
     *
     * @phpstan-impure
     */
    public function applies(string $operation): bool
    {
        return $this->registry->needsFourEyes($operation) && ($this->settings->read()[self::SETTING] ?? \false) === \true;
    }
    /**
     * Returns the notice for the settings page.
     *
     * @return UserMessage|null {@see UserMessage::FourEyesOnlyOneAdmin} while the approval is switched
     *                          on and fewer than two usable administrators are linked; null otherwise
     *                          (ANF-KERN-425).
     *
     * @throws \RuntimeException If the settings or the links cannot be read.
     *
     * @phpstan-impure
     */
    public function notice(): ?UserMessage
    {
        return ($this->settings->read()[self::SETTING] ?? \false) === \true && count($this->links->usableLinkedBackendAccounts()) < 2 ? UserMessage::FourEyesOnlyOneAdmin : null;
    }
    /**
     * Asks a second administrator, or the requester's mailbox, instead of running the operation.
     *
     * @param ServerRequestInterface $browser         The request of the requester's browser.
     * @param OperationRequest       $request         The operation.
     * @param string                 $state           The state it relies on.
     * @param AccountRef             $requester       The requester.
     * @param TuurioAccountId        $requesterTuurio The Tuurio account of the requester's renewed sign-in.
     * @param string                 $target          The return page.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::FourEyesWaiting},
     *                           {@see UserMessage::FourEyesConfirmationSent} or why neither.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function request(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\OperationRequest $request, string $state, AccountRef $requester, TuurioAccountId $requesterTuurio, string $target): ResponseInterface
    {
        $now = $this->clock->now();
        $record = new \TuurioId\Core\Protection\Api\FourEyesRequest($this->newId(), $request, $state, $requester, $requesterTuurio, $now, $now + self::REQUEST_SECONDS);
        if ($this->approvers($record) === []) {
            return $this->sendLink($browser, $record, $target);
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
     * Tells until when a request about a subject is open: one that waits for a second administrator, or
     * one whose confirmation link was sent (UC-25 steps 3 and F6).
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
        $now = $this->clock->now();
        foreach ([self::COLLECTION, self::LINK_COLLECTION] as $collection) {
            $entry = $this->durable->get($collection, self::key($subject));
            try {
                $record = $entry === null ? null : \TuurioId\Core\Protection\Api\FourEyesRequest::decode($entry->value);
            } catch (InvalidInput) {
                $record = null;
            }
            if ($record !== null && !$record->taken && !$record->isExpired($now)) {
                return $record->expiresAt;
            }
        }
        return null;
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
     *                      value of its form, and the notice for a single administrator.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\FourEyesPage
    {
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
        return new \TuurioId\Core\Protection\Api\FourEyesPage($items, $this->notice(), array_keys($cookies));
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
     * Continues a renewed sign-in that returned for an approval or a confirmation in another browser.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return ResponseInterface The redirect with the outcome.
     */
    public function complete(VerifiedSignIn $verified): ResponseInterface
    {
        $context = $verified->context;
        try {
            if (($context->values['step'] ?? null) === self::STEP_CONFIRM) {
                return $this->completeConfirmation($verified);
            }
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
     * Answers a renewed sign-in of an approval or a confirmation that failed at Tuurio.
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
     * Takes the value of an opened confirmation link out of the address and binds it to the browser.
     *
     * The value never stays in the address bar: the answer is a redirect to the confirmation page
     * without it, and the browser is remembered on the server for the opened link and the one request it
     * belongs to (ANF-KERN-432 (3), ANF-KERN-106). Opening changes nothing else (ANF-KERN-107).
     *
     * @param ServerRequestInterface $request The request of the confirmation page with the parameter.
     *
     * @return ResponseInterface The redirect to the confirmation page, with the binding cookie; with
     *                           {@see UserMessage::FourEyesLinkInvalid} if the link is unknown, used or
     *                           expired.
     */
    public function openLink(ServerRequestInterface $request): ResponseInterface
    {
        $page = $this->site->confirmationPage();
        try {
            try {
                $value = FormFields::read($request->getUri()->getQuery(), [self::LINK_PARAMETER])[self::LINK_PARAMETER] ?? '';
            } catch (InvalidInput) {
                $value = '';
            }
            $parts = explode('.', $value, 2);
            $found = count($parts) === 2 && preg_match('/^[0-9a-f]{64}$/D', $parts[0]) === 1 ? $this->findLink($parts[0]) : null;
            if ($found === null || $found[0]->linkCheck === null || !hash_equals($found[0]->linkCheck, self::linkCheck($parts[1]))) {
                return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'confirmation link unknown, used or expired', null);
            }
            $bindingValue = $this->binding->valueFor($request);
            $this->store->put(self::openedKey(\TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue)), $parts[0] . '|' . $found[0]->id, max(1, $found[0]->expiresAt - $this->clock->now()));
            return $this->responses->redirect($page, [\TuurioId\Core\Protection\Api\BrowserBinding::cookieHeader($bindingValue)]);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($page, $unexpected);
        }
    }
    /**
     * Tells the confirmation page what to show for the link opened in this browser.
     *
     * @param ServerRequestInterface $request The request of the confirmation page.
     *
     * @return FourEyesConfirmationPage The question with the form; in another browser than the
     *                                  requester's, the form that starts the renewed sign-in first; or
     *                                  nothing if no link is open in this browser, or if the open link of
     *                                  its subject belongs to another request than the one opened here.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function confirmationPage(ServerRequestInterface $request): \TuurioId\Core\Protection\Api\FourEyesConfirmationPage
    {
        $opened = $this->openedLink($request);
        if ($opened === null) {
            return \TuurioId\Core\Protection\Api\FourEyesConfirmationPage::none();
        }
        [$subjectKey, $openedId] = $opened;
        $found = $this->findLink($subjectKey);
        if ($found === null || !hash_equals($found[0]->id, $openedId)) {
            return \TuurioId\Core\Protection\Api\FourEyesConfirmationPage::none();
        }
        $record = $found[0];
        $sameBrowser = $record->browser !== null && \TuurioId\Core\Protection\Api\BrowserBinding::matches($request, $record->browser);
        $token = $this->formTokens->issue($request, self::PURPOSE_CONFIRM, $subjectKey . '|' . $record->id, self::FORM_SECONDS);
        return $sameBrowser ? \TuurioId\Core\Protection\Api\FourEyesConfirmationPage::confirm($token, $record->request, $record->requester) : \TuurioId\Core\Protection\Api\FourEyesConfirmationPage::signInFirst($token, $record->request, $record->requester);
    }
    /**
     * Acts on the confirmation page: confirm, reject, or sign in again first in another browser.
     *
     * @param ServerRequestInterface $request The submission of the confirmation page's form.
     *
     * @return ResponseInterface The redirect with the outcome, or to Tuurio for the renewed sign-in.
     */
    public function confirm(ServerRequestInterface $request): ResponseInterface
    {
        $page = $this->site->confirmationPage();
        try {
            try {
                $fields = FormFields::fromPost($request, [\TuurioId\Core\Protection\Api\FormTokens::FIELD, self::CHOICE_FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput) {
                return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'form malformed', null);
            }
            $parts = explode('|', $this->formTokens->redeem($request, self::PURPOSE_CONFIRM, $fields[\TuurioId\Core\Protection\Api\FormTokens::FIELD] ?? '') ?? '', 2);
            $found = count($parts) === 2 ? $this->findLink($parts[0]) : null;
            if ($found === null || $found[0]->id !== $parts[1] || $this->openedLink($request) !== $parts) {
                return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'protection value missing, used, expired or from another browser, or link gone or not opened here', null);
            }
            [$record, $stored] = $found;
            $sameBrowser = $record->browser !== null && \TuurioId\Core\Protection\Api\BrowserBinding::matches($request, $record->browser);
            $choice = $fields[self::CHOICE_FIELD] ?? '';
            if ($choice === self::CHOICE_CONFIRM && $sameBrowser || $choice === self::CHOICE_REJECT) {
                // Confirming or rejecting uses the opened link up, whatever the outcome.
                $this->forgetOpened($request);
            }
            return match ($choice) {
                self::CHOICE_CONFIRM => $sameBrowser ? $this->runConfirmed($record, $stored, $parts[0], $page) : $this->withMessage($page, UserMessage::FourEyesConfirmSignInFirst, 'confirmation from another browser without a renewed sign-in', $record),
                self::CHOICE_SIGN_IN => $this->startConfirmationSignIn($request, $record, $parts[0], $page),
                self::CHOICE_REJECT => $this->rejectLink($record, $stored, $parts[0], $page),
                default => $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'unknown answer', $record),
            };
        } catch (\Throwable $unexpected) {
            return $this->unexpected($page, $unexpected);
        }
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
     * Lets requests lapse that expired or whose requester lost the rights for the operation or the link,
     * and tells the requester (ANF-KERN-424); confirmation links lapse by their deadline alone.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function run(): void
    {
        foreach ($this->entries(self::COLLECTION) as [$record, $stored]) {
            if ($record->taken) {
                continue;
            }
            $reason = $record->isExpired($this->clock->now()) ? 'expired' : ($this->requesterValid($record) ? null : self::REQUESTER_LAPSED);
            if ($reason !== null && $this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->lapse($record, $reason);
            }
        }
    }
    /**
     * Lets every open request and confirmation link lapse, after the plugin was switched on again
     * (ANF-KERN-630 (1)).
     *
     * Nothing asked for before the switch-off may take effect afterwards. Each open request lapses as on
     * expiry: it is removed, logged, and its requester is told. Each open confirmation link is removed
     * and logged; its requester is not mailed, as for a link that lapses otherwise. A request or link an
     * approval or confirmation has taken at this moment is left to that approval.
     *
     * @return int The number of requests and links that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests and links removed before stay
     *                           removed.
     */
    public function voidAll(): int
    {
        $count = 0;
        foreach ($this->entries(self::COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $this->durable->replace(self::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->lapse($record, 'plugin switched on again');
                $count++;
            }
        }
        foreach ($this->entries(self::LINK_COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $this->durable->replace(self::LINK_COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->forget(self::LINK_COLLECTION, self::key($record->request->subject));
                $this->record('four_eyes.lapsed', $record, null, ['reason' => 'plugin switched on again']);
                $count++;
            }
        }
        return $count;
    }
    /**
     * Lets the open requests and links of a Tuurio account lapse after its logout from Tuurio
     * (ANF-KERN-136, UC-14).
     *
     * A logout from Tuurio makes every running operation of the account void: what its renewed
     * sign-in asked for before must not take effect through a second administrator's approval or a
     * confirmation link afterwards, also not from another browser. Each open request of that Tuurio
     * account lapses as on expiry — removed, logged, its requester told — and each open confirmation
     * link is removed and logged. A request or link an approval or confirmation has taken at this
     * moment is left to it, as in {@see self::voidAll()}.
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account the logout names.
     *
     * @return int The number of requests and links that lapsed.
     *
     * @throws \RuntimeException If the durable store fails; the requests and links removed before stay
     *                           removed.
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
        foreach ($this->entries(self::LINK_COLLECTION) as [$record, $stored]) {
            if (!$record->taken && $record->requesterTuurio->equals($tuurioAccount) && $this->durable->replace(self::LINK_COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
                $this->forget(self::LINK_COLLECTION, self::key($record->request->subject));
                $this->record('four_eyes.lapsed', $record, null, ['reason' => 'requester signed out at Tuurio']);
                $count++;
            }
        }
        return $count;
    }
    /**
     * Removes the open requests and links of a deleted account (ANF-KERN-130).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function accountDeleted(AccountRef $account): void
    {
        $this->removeRequestsOf($account, 'requester deleted', \true);
    }
    /**
     * Removes the open requests and links of a locked account; a locked account can neither be asked
     * nor approve (ANF-KERN-424 F4).
     *
     * @param AccountRef $account The account.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function accountLocked(AccountRef $account): void
    {
        $this->removeRequestsOf($account, 'requester locked', \true);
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
        $body = $outcome === UserMessage::CriticalOperationDone ? UserMessage::FourEyesDoneBody : UserMessage::FourEyesNotDoneBody;
        $this->mail($record->requester, UserMessage::FourEyesResultSubject, $body, $record);
        $this->mail($approver, UserMessage::FourEyesResultSubject, $body, $record);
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
        $this->mail($record->requester, UserMessage::FourEyesResultSubject, UserMessage::FourEyesRejectedBody, $record);
        $this->mail($actor, UserMessage::FourEyesResultSubject, UserMessage::FourEyesRejectedBody, $record);
        return $this->responses->withMessage($target, UserMessage::FourEyesRejected);
    }
    /**
     * Mails a confirmation link to the only administrator (ANF-KERN-425).
     *
     * @param ServerRequestInterface $browser The request of the requester's browser.
     * @param FourEyesRequest        $record  The request without a link.
     * @param string                 $target  The return page.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::FourEyesConfirmationSent}, with the
     *                           binding cookie of this browser.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function sendLink(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\FourEyesRequest $record, string $target): ResponseInterface
    {
        $value = Base64Url::encode($this->random->bytes(32));
        $bindingValue = $this->binding->valueFor($browser);
        $now = $this->clock->now();
        $subjectKey = self::key($record->request->subject);
        $linked = new \TuurioId\Core\Protection\Api\FourEyesRequest($record->id, $record->request, $record->state, $record->requester, $record->requesterTuurio, $now, $now + self::LINK_SECONDS, self::linkCheck($value), \TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue));
        // A new link for the same subject replaces the open one, so there is never more than one
        // (ANF-KERN-106).
        $this->durable->put(self::LINK_COLLECTION, $subjectKey, $linked->encode(), $linked->expiresAt + self::KEEP_SECONDS);
        $address = AddressQuery::append($this->site->confirmationPage(), [self::LINK_PARAMETER => $subjectKey . '.' . $value]);
        $sent = $this->mail($record->requester, UserMessage::FourEyesConfirmSubject, UserMessage::FourEyesConfirmBody, $record, $address);
        $this->record('four_eyes.link_sent', $linked, null);
        if (!$sent) {
            return $this->withMessage($target, UserMessage::CriticalOperationFailed, 'confirmation link could not be mailed', $linked);
        }
        return $this->responses->redirect(AddressQuery::append($target, [\TuurioId\Core\Protection\Api\CoreResponses::MESSAGE_PARAMETER => UserMessage::FourEyesConfirmationSent->value]), [\TuurioId\Core\Protection\Api\BrowserBinding::cookieHeader($bindingValue)]);
    }
    /**
     * Runs the operation of a confirmed link.
     *
     * @param FourEyesRequest $record     The request.
     * @param string          $stored     The request as stored.
     * @param string          $subjectKey Its key.
     * @param string          $page       The confirmation page.
     *
     * @return ResponseInterface The redirect with the outcome.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function runConfirmed(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $stored, string $subjectKey, string $page): ResponseInterface
    {
        if (!$this->durable->replace(self::LINK_COLLECTION, $subjectKey, $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
            return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'link used by another confirmation', $record);
        }
        if (!$this->requesterValid($record)) {
            $this->forget(self::LINK_COLLECTION, $subjectKey);
            $this->record('four_eyes.lapsed', $record, null);
            return $this->responses->withMessage($page, UserMessage::FourEyesExpired);
        }
        if ($this->approvers($record) !== []) {
            // The link stood in for a second administrator; now there is one, so the request goes to
            // the four-eyes approval instead (ANF-KERN-136 (2)).
            $this->forget(self::LINK_COLLECTION, $subjectKey);
            $this->record('four_eyes.lapsed', $record, null, ['reason' => 'a second administrator can approve now']);
            $this->mail($record->requester, UserMessage::FourEyesResultSubject, UserMessage::FourEyesSecondAdminBody, $record);
            return $this->responses->withMessage($page, UserMessage::FourEyesSecondAdmin);
        }
        $outcome = $this->runner->run($record->request, $record->state, new \TuurioId\Core\Protection\Api\OperationActors($record->requester, $record->requesterTuurio));
        $this->forget(self::LINK_COLLECTION, $subjectKey);
        $this->record('four_eyes.confirmed', $record, null);
        $this->mail($record->requester, UserMessage::FourEyesResultSubject, $outcome === UserMessage::CriticalOperationDone ? UserMessage::FourEyesDoneBody : UserMessage::FourEyesNotDoneBody, $record);
        return $this->responses->withMessage($page, $outcome);
    }
    /**
     * Rejects a confirmation link.
     *
     * @param FourEyesRequest $record     The request.
     * @param string          $stored     The request as stored.
     * @param string          $subjectKey Its key.
     * @param string          $page       The confirmation page.
     *
     * @return ResponseInterface The redirect with {@see UserMessage::FourEyesRejected}.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function rejectLink(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $stored, string $subjectKey, string $page): ResponseInterface
    {
        if ($this->durable->replace(self::LINK_COLLECTION, $subjectKey, $stored, $record->asTaken()->encode(), $this->clock->now() + self::KEEP_SECONDS)) {
            $this->forget(self::LINK_COLLECTION, $subjectKey);
            $this->record('four_eyes.rejected', $record, null);
        }
        return $this->responses->withMessage($page, UserMessage::FourEyesRejected);
    }
    /**
     * Starts the renewed sign-in that lets another browser confirm a link (ANF-KERN-108).
     *
     * @param ServerRequestInterface $browser    The request of this browser.
     * @param FourEyesRequest        $record     The request.
     * @param string                 $subjectKey Its key.
     * @param string                 $page       The confirmation page.
     *
     * @return ResponseInterface The redirect to Tuurio.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function startConfirmationSignIn(ServerRequestInterface $browser, \TuurioId\Core\Protection\Api\FourEyesRequest $record, string $subjectKey, string $page): ResponseInterface
    {
        $bindingValue = \TuurioId\Core\Protection\Api\BrowserBinding::fromRequest($browser);
        if ($bindingValue === null) {
            return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'browser without binding', $record);
        }
        try {
            $start = $this->renewed->start($browser, $record->requester, $page, ['step' => self::STEP_CONFIRM, 'subject' => $subjectKey, 'id' => $record->id, 'browser' => \TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue)]);
        } catch (OidcFailure $failure) {
            return $this->withMessage($page, \TuurioId\Core\Protection\Api\RenewedSignIn::failure($failure), 'flow to Tuurio could not start', $record);
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Binds a link to the browser of a renewed sign-in with the requester's Tuurio account.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return ResponseInterface The redirect to the confirmation page.
     *
     * @throws \RuntimeException If a store fails.
     */
    private function completeConfirmation(VerifiedSignIn $verified): ResponseInterface
    {
        $values = $verified->context->values;
        $page = $verified->context->target;
        $subjectKey = $values['subject'] ?? '';
        $browser = $values['browser'] ?? '';
        $found = $this->findLink($subjectKey);
        if ($found === null || $found[0]->id !== ($values['id'] ?? null) || preg_match('/^[0-9a-f]{64}$/D', $browser) !== 1) {
            return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'link gone during the renewed sign-in', null);
        }
        [$record, $stored] = $found;
        $identity = $verified->identity;
        if (!$identity->tuurioAccount->equals($record->requesterTuurio) || !\TuurioId\Core\Protection\Api\Reauthentication::isFresh($identity->authTime, $this->clock->now())) {
            return $this->withMessage($page, UserMessage::CriticalOperationOtherPerson, 'another Tuurio account or an old sign-in confirms the link', $record);
        }
        if (!$this->durable->replace(self::LINK_COLLECTION, $subjectKey, $stored, $record->withBrowser($browser)->encode(), $record->expiresAt + self::KEEP_SECONDS)) {
            return $this->withMessage($page, UserMessage::FourEyesLinkInvalid, 'link changed during the renewed sign-in', $record);
        }
        return $this->responses->redirect($page);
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
     * Ends a request that lapsed and tells the requester.
     *
     * @param FourEyesRequest $record The request, already taken.
     * @param string          $reason Why, for the log.
     */
    private function lapse(\TuurioId\Core\Protection\Api\FourEyesRequest $record, string $reason): void
    {
        $this->forget(self::COLLECTION, self::key($record->request->subject));
        $this->record('four_eyes.lapsed', $record, null, ['reason' => $reason]);
        $this->mail($record->requester, UserMessage::FourEyesResultSubject, UserMessage::FourEyesLapsedBody, $record);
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
     * Finds an open confirmation link by the key of its subject.
     *
     * @param string $subjectKey The key.
     *
     * @return array{FourEyesRequest, string}|null The request and its stored form, or null if it is
     *                                             unknown, taken, expired or unreadable.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function findLink(string $subjectKey): ?array
    {
        if (preg_match('/^[0-9a-f]{64}$/D', $subjectKey) !== 1) {
            return null;
        }
        $entry = $this->durable->get(self::LINK_COLLECTION, $subjectKey);
        if ($entry === null) {
            return null;
        }
        try {
            $record = \TuurioId\Core\Protection\Api\FourEyesRequest::decode($entry->value);
        } catch (InvalidInput) {
            return null;
        }
        return $record->taken || $record->isExpired($this->clock->now()) ? null : [$record, $entry->value];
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
     * Reads the link opened in this browser.
     *
     * @param ServerRequestInterface $request The request.
     *
     * @return array{string, string}|null The key of the link's subject and the identifier of its request,
     *                                    or null if this browser opened no link.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function openedLink(ServerRequestInterface $request): ?array
    {
        $bindingValue = \TuurioId\Core\Protection\Api\BrowserBinding::fromRequest($request);
        $opened = $bindingValue === null ? null : $this->store->get(self::openedKey(\TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue)));
        $parts = explode('|', $opened ?? '', 2);
        return count($parts) === 2 ? [$parts[0], $parts[1]] : null;
    }
    /**
     * Forgets the link opened in this browser.
     *
     * @param ServerRequestInterface $request The request.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function forgetOpened(ServerRequestInterface $request): void
    {
        $bindingValue = \TuurioId\Core\Protection\Api\BrowserBinding::fromRequest($request);
        if ($bindingValue !== null) {
            $this->store->delete(self::openedKey(\TuurioId\Core\Protection\Api\BrowserBinding::fingerprint($bindingValue)));
        }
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
     * @param UserMessage     $body   The text.
     * @param FourEyesRequest $record The request.
     * @param string|null     $link   The confirmation link, or null.
     *
     * @return list<string> The values in the order of the text's placeholders.
     */
    private function mailValues(UserMessage $body, \TuurioId\Core\Protection\Api\FourEyesRequest $record, ?string $link): array
    {
        $values = [];
        foreach ($body->placeholders() as $placeholder) {
            $values[] = match ($placeholder) {
                MessagePlaceholder::ChangeSummary => MessageValues::changeForMail($record->request->summary, $record->request->summaryParameters),
                MessagePlaceholder::Link, MessagePlaceholder::ConfirmationAddress => $link ?? '',
                default => $this->site->currentSite()->homeUrl,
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
            $this->administratorMail->send(AdministratorMail::LINKED_ADMINISTRATORS, $record->request->area, $record->requester, UserMessage::FourEyesRequestSubject, UserMessage::FourEyesRequestBody, $this->mailValues(UserMessage::FourEyesRequestBody, $record, null));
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
     * @param string|null     $link    The confirmation link, for {@see UserMessage::FourEyesConfirmBody}.
     *
     * @return bool True if the binding accepted the mail.
     */
    private function mail(AccountRef $account, UserMessage $subject, UserMessage $body, \TuurioId\Core\Protection\Api\FourEyesRequest $record, ?string $link = null): bool
    {
        $parameters = $this->mailValues($body, $record, $link);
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
     * Returns the check value of a link value; only it is stored (ANF-KERN-106).
     *
     * @param string $value The link value.
     *
     * @return string 64 hexadecimal characters.
     */
    private static function linkCheck(
        #[\SensitiveParameter]
        string $value
    ): string
    {
        return hash('sha256', 'tuurio-id:four-eyes-link:' . $value);
    }
    /**
     * Returns the short-lived key of a link opened in a browser.
     *
     * @param string $browser The fingerprint of the browser's binding.
     *
     * @return string The key.
     */
    private static function openedKey(string $browser): string
    {
        return self::KEY_PREFIX . 'opened:' . $browser;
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

<?php

/**
 * The waiting room: sign-ins the website must not assign by itself, and the administrators' decisions.
 *
 * Use cases UC-20, UC-10 step 5b and F5, UC-11 step 3, UC-09 (a). Requirements ANF-KERN-109 (the first
 * of two concurrent decisions holds, the second gets a notice; checks immediately before storing),
 * ANF-KERN-112 (one entry per Tuurio account and pool), ANF-KERN-113 (no "link" for an account linked
 * elsewhere), ANF-KERN-114 (link, create, reject; reject several at once; a target with backend access
 * is a critical operation with renewed sign-in and, where switched on, the four-eyes approval
 * (ANF-KERN-422, ANF-KERN-423); the linked administrators are told when an account with backend access
 * waits), ANF-KERN-115 (refusal period; taking a refusal back; limit of new
 * entries per hour with a notice to the administrators), ANF-KERN-119, ANF-KERN-136 (4), ANF-KERN-137
 * (unhandled entries go after 30 days, decided ones at once), ANF-KERN-139 (2), ANF-KERN-140 (1)
 * (administrators of the area and of the installation decide), ANF-KERN-141 (2), (3), (8) and
 * ANF-KERN-429.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AccountCreator;
use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\AreaScope;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\AccountLink\Internal\WaitingEntry;
use TuurioId\Core\AccountLink\Internal\WaitingRecords;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Keeps entries and refusals in the durable store and answers the forms of the waiting-room page.
 *
 * The system binding shows {@see self::page()} on its administration page and passes each form to
 * {@see self::decide()}, {@see self::rejectMany()} or {@see self::revokeRefusal()}. {@see self::decide()}
 * answers with a redirect: back to the page with the message, or, to link an account with backend
 * access, the start of the critical operation {@see CriticalOperation::LinkOrUnlinkBackendAccount}
 * through {@see CriticalOperations::begin()}, which asks for the renewed sign-in and, where switched on,
 * the four-eyes approval, and runs {@see self::executeOperation()} only after comparing
 * {@see self::operationState()} again.
 *
 * A person who may decide is a usable account with backend access that administers the whole
 * installation or the entry's area ({@see self::isResponsible()}, the one definition).
 *
 * Example:
 *
 * ```php
 * $page = $waitingRoom->page($request);
 * $message = $waitingRoom->decide($formSubmission);
 * ```
 */
final class WaitingRoom
{
    /**
     * Purpose of the page's protection value.
     */
    public const FORM_PURPOSE = 'waiting_room';
    /**
     * Kind of the critical operation that links a waiting entry with an account with backend access.
     */
    public const OPERATION_KIND = 'waiting_link';
    /**
     * Field with the entry's key.
     */
    public const ENTRY_FIELD = 'tuurio-id-entry';
    /**
     * Field with several entries' keys, separated by commas.
     */
    public const ENTRIES_FIELD = 'tuurio-id-entries';
    /**
     * Field with the decision.
     */
    public const DECISION_FIELD = 'tuurio-id-decision';
    /**
     * Field with the identifier of the target account of a link.
     */
    public const ACCOUNT_FIELD = 'tuurio-id-account';
    /**
     * Decision: link with an existing account.
     */
    public const LINK = 'link';
    /**
     * Decision: create a new account and link it.
     */
    public const CREATE = 'create';
    /**
     * Decision: reject.
     */
    public const REJECT = 'reject';
    /**
     * Lifetime of an unhandled entry and of a refusal (table "Fristen": 30 days).
     */
    public const ENTRY_SECONDS = 2592000;
    /**
     * Lifetime of the page's protection value.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Lifetime of the lock while one entry is decided.
     */
    public const LOCK_SECONDS = 30;
    /**
     * Prefix of the subject of a critical operation about an entry; the entry's key follows.
     */
    private const SUBJECT_PREFIX = 'waiting-room:';
    /**
     * Largest form body.
     */
    public const MAX_BODY_BYTES = 65536;
    /**
     * Creates the waiting room; the system binding gets it from {@see AccountServices}.
     *
     * @param DurableStore      $store          The binding's durable store.
     * @param ShortLivedStore   $shortLived     Locks and the hourly count.
     * @param AccountSettings   $settings       The account settings.
     * @param AccountDirectory  $accounts       The website's accounts.
     * @param AccountProfile    $profiles       Names of the accounts.
     * @param LinkStore         $links          The binding's link store.
     * @param AreaMembership    $membership     Administrators of the areas.
     * @param SiteAreas         $areas          The areas.
     * @param HostSessions      $sessions       The host's sessions.
     * @param FormTokens        $formTokens     Protection values of the forms.
     * @param CriticalOperations $critical      Critical operations: renewed sign-in, four-eyes approval.
     * @param CoreResponses     $responses      Builder of redirects.
     * @param AdministratorMail $administrators E-mails to the administrators.
     * @param SiteContext       $site           The website.
     * @param AccountCreator    $creator        Creates accounts.
     * @param LinkWriter        $writer         Stores links.
     * @param AuditTrail        $audit          The log of events.
     * @param Clock             $clock          The clock.
     */
    public function __construct(private readonly DurableStore $store, private readonly ShortLivedStore $shortLived, private readonly \TuurioId\Core\AccountLink\Api\AccountSettings $settings, private readonly AccountDirectory $accounts, private readonly AccountProfile $profiles, private readonly LinkStore $links, private readonly AreaMembership $membership, private readonly SiteAreas $areas, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly CriticalOperations $critical, private readonly CoreResponses $responses, private readonly \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators, private readonly SiteContext $site, private readonly AccountCreator $creator, private readonly LinkWriter $writer, private readonly AuditTrail $audit, private readonly Clock $clock)
    {
    }
    /**
     * Puts a sign-in into the waiting room, unless a refusal or the hourly limit prevents it.
     *
     * A Tuurio account that already waits in the pool and area keeps its one entry (ANF-KERN-112 (1)).
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     * @param string|null     $email         The address Tuurio reported as verified.
     * @param string          $pool          The account pool of the sign-in.
     * @param string          $area          The area of the sign-in.
     * @param WaitingReason   $reason        Why it waits.
     * @param string|null     $entry         The entry point the sign-in began at, or null; a decision
     *                                       creates the account with its settings (ANF-KERN-144).
     * @param AccountRef|null $account       The website account whose address the sign-in used, for
     *                                       {@see WaitingReason::BackendAccess}: the e-mail to the
     *                                       administrators names it (ANF-KERN-114 (3)).
     *
     * @return bool True if an entry exists now; false if a refusal or the limit kept it out.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function enter(TuurioAccountId $tuurioAccount, ?string $email, string $pool, string $area, \TuurioId\Core\AccountLink\Api\WaitingReason $reason, ?string $entry = null, ?AccountRef $account = null): bool
    {
        $entry = new WaitingEntry($tuurioAccount, $email, $this->clock->now(), $reason, $pool, $area, $entry);
        $key = $entry->key();
        if ($this->store->get(AccountKeys::REFUSED, $key) !== null) {
            $this->audit->record('tuurio-id.waiting.refused-again', null, null, $tuurioAccount, ['reason' => 'within the refusal period', 'pool' => $pool, 'area' => $area]);
            return \false;
        }
        if ($this->store->get(AccountKeys::WAITING, $key) !== null) {
            return \true;
        }
        $limit = $this->settings->waitingLimit();
        $count = $this->shortLived->increment('tuurio-id:waiting-room:hour:' . intdiv($this->clock->now(), 3600), 3600);
        if ($count > $limit) {
            if ($count === $limit + 1) {
                $this->audit->record('tuurio-id.waiting.limit-reached', null, null, null, ['limit' => (string) $limit]);
                $home = $this->site->currentSite()->homeUrl;
                $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::WaitingLimitSubject, UserMessage::WaitingLimitBody, MailValues::website($home)->with(MessagePlaceholder::Number, (string) $limit)->with(MessagePlaceholder::Link, $this->administrators->pageAddress(AdminPage::WaitingRoom) ?: $home));
            }
            return \false;
        }
        if (!$this->store->add(AccountKeys::WAITING, $key, $entry->encode(), $entry->at + self::ENTRY_SECONDS)) {
            return \true;
        }
        $this->audit->record('tuurio-id.waiting.entered', null, null, $tuurioAccount, ['reason' => $reason->value, 'pool' => $pool, 'area' => $area]);
        if ($reason === \TuurioId\Core\AccountLink\Api\WaitingReason::BackendAccess) {
            $home = $this->site->currentSite()->homeUrl;
            // The e-mail names the account and leads to the waiting room and to the account (ANF-KERN-114 (3)).
            $name = $account === null ? '' : $this->profiles->profile($account)?->label($account->id) ?? $account->id;
            $accountPage = $account === null ? '' : $this->administrators->accountAddress($account);
            $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, $area, null, UserMessage::WaitingBackendSubject, UserMessage::WaitingBackendBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Link, $this->administrators->entryAddress(AdminPage::WaitingRoom, EntryAnchor::waiting($key)) ?: $home)->with(MessagePlaceholder::Link, $accountPage ?: $home));
        }
        return \true;
    }
    /**
     * Builds the waiting room for the administrator of the current session.
     *
     * @param ServerRequestInterface $request The administrator's request.
     *
     * @return WaitingRoomPage The entries of the areas the administrator is responsible for; empty and
     *                         without form for anyone else.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\AccountLink\Api\WaitingRoomPage
    {
        $current = $this->sessions->current();
        // One rule for the page: the areas and their administrators are read once, not per entry.
        $scope = $this->scope();
        if ($current === null || !$this->mayDecideAnywhere($current->account, $scope)) {
            return new \TuurioId\Core\AccountLink\Api\WaitingRoomPage([], [], null);
        }
        $actor = $current->account;
        $items = [];
        foreach (WaitingRecords::all($this->store, AccountKeys::WAITING) as $entry) {
            if ($this->responsible($actor, $entry->area, $scope)) {
                $items[] = $this->item($entry, $actor, $scope);
            }
        }
        $refusals = [];
        foreach (WaitingRecords::all($this->store, AccountKeys::REFUSED) as $entry) {
            if ($this->responsible($actor, $entry->area, $scope)) {
                $refusals[] = new \TuurioId\Core\AccountLink\Api\WaitingItem($entry->key(), $entry->tuurioAccount, $entry->email, $entry->at, $entry->reason, $entry->pool, $entry->area, [], \false, []);
            }
        }
        return new \TuurioId\Core\AccountLink\Api\WaitingRoomPage($items, $refusals, $this->formTokens->issue($request, self::FORM_PURPOSE, $current->id, self::FORM_SECONDS));
    }
    /**
     * Carries out one decision about one entry.
     *
     * @param ServerRequestInterface $request    The form submission with the protection value, the entry,
     *                                           the decision and, for a link, the target account.
     * @param string                 $returnPage The page of this website to come back to.
     *
     * @return ResponseInterface The redirect to the page with the message, or the start of the critical
     *                           operation for an account with backend access.
     */
    public function decide(ServerRequestInterface $request, string $returnPage): ResponseInterface
    {
        $site = $this->site->currentSite();
        $target = $site->contains($returnPage) ? $returnPage : $site->homeUrl;
        $outcome = $this->decision($request);
        return $outcome instanceof OperationRequest ? $this->critical->begin($request, $outcome, $target) : $this->responses->withMessage($target, $outcome);
    }
    /**
     * Describes the state a link of an entry with an account with backend access relies on.
     *
     * Part of the handler of {@see CriticalOperation::LinkOrUnlinkBackendAccount}: the entry as stored, the
     * target account's existence, lock, backend access and link, and whether the Tuurio account is free in
     * the pool (ANF-KERN-109, ANF-KERN-423 (2)).
     *
     * @param OperationRequest $request The request with the entry and the target account.
     *
     * @return string A digest of that state.
     *
     * @phpstan-impure
     */
    public function operationState(OperationRequest $request): string
    {
        $key = $request->payload['entry'] ?? '';
        $stored = AccountKeys::isKey($key) ? $this->store->get(AccountKeys::WAITING, $key) : null;
        $entry = $stored === null ? null : WaitingRecords::one($this->store, AccountKeys::WAITING, $key);
        $parts = [$stored->value ?? ''];
        if ($entry !== null) {
            $target = new AccountRef($request->payload['account'] ?? '', $entry->pool);
            $status = $this->accounts->status($target);
            $parts[] = json_encode([$status->exists, $status->locked, $status->backendAccess, $status->installationAdmin, $this->writer->hasBackendAccess($target)]);
            $linked = $this->links->findByAccount($target);
            $holder = $this->links->findByTuurioAccount($entry->tuurioAccount, $entry->pool);
            $parts[] = ($linked === null ? '' : $linked->subject) . '|' . ($holder === null ? '' : $holder->id);
        }
        return hash('sha256', implode("\x1f", $parts));
    }
    /**
     * Links an entry with an account with backend access, after the checks of the critical operation.
     *
     * Part of the handler of {@see CriticalOperation::LinkOrUnlinkBackendAccount}. The requester and,
     * after a four-eyes approval, the approver must still be responsible for the entry's area
     * (ANF-KERN-140); the link is stored by the one writer of the ways, which
     * checks again immediately before and after storing (ANF-KERN-109, ANF-KERN-142).
     *
     * @param OperationRequest $request The request with the entry and the target account.
     * @param OperationActors  $actors  The requester and, after a four-eyes approval, the approver.
     *
     * @return bool True if linked; false if the entry, the account or the rights changed.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function executeOperation(OperationRequest $request, OperationActors $actors): bool
    {
        $key = $request->payload['entry'] ?? '';
        $lock = 'tuurio-id:waiting-room:lock:' . $key;
        if (!AccountKeys::isKey($key) || !$this->shortLived->add($lock, '1', self::LOCK_SECONDS)) {
            return \false;
        }
        try {
            $entry = WaitingRecords::one($this->store, AccountKeys::WAITING, $key);
            if ($entry === null) {
                return \false;
            }
            $target = new AccountRef($request->payload['account'] ?? '', $entry->pool);
            // Before and after writing, the whole basis of the approved request holds: one check,
            // read fresh each time (ANF-KERN-142, ANF-KERN-423).
            $stillAllowed = fn(): ?string => $this->operationBasis($request, $actors, $entry, $target);
            if ($stillAllowed() !== null) {
                return \false;
            }
            if (!$this->writer->hasBackendAccess($target) || $this->writer->link($target, $entry->tuurioAccount, LinkWriter::WAY_WAITING_ROOM, $actors->requester, \true, null, $stillAllowed) !== null) {
                return \false;
            }
            $this->store->delete(AccountKeys::WAITING, $key);
            $this->rememberAddress($target, $entry);
            $details = ['decision' => self::LINK];
            if ($actors->approver !== null) {
                $details['approver'] = $actors->approver->id;
                $details['approver_pool'] = $actors->approver->pool;
            }
            $this->audit->record('tuurio-id.waiting.decided', $actors->requester, $target, $entry->tuurioAccount, $details);
            return \true;
        } finally {
            $this->shortLived->delete($lock);
        }
    }
    /**
     * Checks one decision and carries it out, or names the critical operation it needs.
     *
     * @param ServerRequestInterface $request The form submission.
     *
     * @return UserMessage|OperationRequest The message, or the critical operation to begin once the
     *                                      entry's lock is released.
     */
    private function decision(ServerRequestInterface $request): UserMessage|OperationRequest
    {
        $fields = [];
        $current = $this->redeemed($request, [self::ENTRY_FIELD, self::DECISION_FIELD, self::ACCOUNT_FIELD], $fields);
        if ($current === null) {
            return UserMessage::WaitingExpired;
        }
        $key = $fields[self::ENTRY_FIELD] ?? '';
        $decision = $fields[self::DECISION_FIELD] ?? '';
        if (!AccountKeys::isKey($key) || !in_array($decision, [self::LINK, self::CREATE, self::REJECT], \true)) {
            return UserMessage::WaitingExpired;
        }
        $lock = 'tuurio-id:waiting-room:lock:' . $key;
        if (!$this->shortLived->add($lock, '1', self::LOCK_SECONDS)) {
            return UserMessage::WaitingAlreadyDecided;
        }
        try {
            $entry = WaitingRecords::one($this->store, AccountKeys::WAITING, $key);
            if ($entry === null) {
                return UserMessage::WaitingAlreadyDecided;
            }
            if (!$this->isResponsible($current->account, $entry->area)) {
                $this->audit->record('tuurio-id.waiting.decision-refused', $current->account, null, $entry->tuurioAccount, ['reason' => 'not responsible for the area']);
                return UserMessage::WaitingNotAllowed;
            }
            // While a decision about the entry waits for the approval of another administrator, a
            // further "link" or "create" would only ask again or decide past it: the open
            // request is named instead, before any renewed sign-in (ANF-KERN-424, one open request per
            // subject). Rejecting stays possible, as it gives nobody access; the waiting request then
            // finds its entry gone and is not carried out (operationState(), executeOperation()).
            if ($decision !== self::REJECT && $this->critical->openUntil(self::SUBJECT_PREFIX . $entry->key()) !== null) {
                return UserMessage::FourEyesRequestOpen;
            }
            return match ($decision) {
                self::REJECT => $this->reject($entry, $current->account),
                self::LINK => $this->linkExisting($entry, $current->account, $fields[self::ACCOUNT_FIELD] ?? ''),
                default => $this->createNew($entry, $current->account),
            };
        } finally {
            $this->shortLived->delete($lock);
        }
    }
    /**
     * Rejects several entries at once (UC-20 F5).
     *
     * @param ServerRequestInterface $request The form submission with the protection value and the keys.
     *
     * @return UserMessage The message to show.
     */
    public function rejectMany(ServerRequestInterface $request): UserMessage
    {
        $fields = [];
        $current = $this->redeemed($request, [self::ENTRIES_FIELD], $fields);
        if ($current === null) {
            return UserMessage::WaitingExpired;
        }
        $rejected = 0;
        foreach (array_unique(explode(',', $fields[self::ENTRIES_FIELD] ?? '')) as $key) {
            $lock = 'tuurio-id:waiting-room:lock:' . $key;
            if (!AccountKeys::isKey($key) || !$this->shortLived->add($lock, '1', self::LOCK_SECONDS)) {
                continue;
            }
            try {
                $entry = WaitingRecords::one($this->store, AccountKeys::WAITING, $key);
                if ($entry !== null && $this->isResponsible($current->account, $entry->area)) {
                    $this->reject($entry, $current->account);
                    $rejected++;
                }
            } finally {
                $this->shortLived->delete($lock);
            }
        }
        return $rejected > 0 ? UserMessage::WaitingRejected : UserMessage::WaitingAlreadyDecided;
    }
    /**
     * Takes a remembered refusal back, so the person may sign in again and wait (ANF-KERN-115).
     *
     * @param ServerRequestInterface $request The form submission with the protection value and the key.
     *
     * @return UserMessage The message to show.
     */
    public function revokeRefusal(ServerRequestInterface $request): UserMessage
    {
        $fields = [];
        $current = $this->redeemed($request, [self::ENTRY_FIELD], $fields);
        if ($current === null) {
            return UserMessage::WaitingExpired;
        }
        $key = $fields[self::ENTRY_FIELD] ?? '';
        $refusal = AccountKeys::isKey($key) ? WaitingRecords::one($this->store, AccountKeys::REFUSED, $key) : null;
        if ($refusal === null) {
            return UserMessage::WaitingAlreadyDecided;
        }
        if (!$this->isResponsible($current->account, $refusal->area)) {
            return UserMessage::WaitingNotAllowed;
        }
        $this->store->delete(AccountKeys::REFUSED, $key);
        $this->audit->record('tuurio-id.waiting.refusal-revoked', $current->account, null, $refusal->tuurioAccount);
        return UserMessage::WaitingRefusalRevoked;
    }
    /**
     * Counts the people who wait, for the diagnosis and the administrators' notices.
     *
     * Only reads; refusals are not counted, and entries past their deadline no longer exist
     * (ANF-KERN-137). The diagnosis shows the number without the entries (ANF-KERN-621).
     *
     * @param string|null $area The area to count, or null for every area.
     *
     * @return int The number of open entries.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function waitingCount(?string $area = null): int
    {
        $count = 0;
        foreach (WaitingRecords::all($this->store, AccountKeys::WAITING) as $entry) {
            if ($area === null || $entry->area === $area) {
                $count++;
            }
        }
        return $count;
    }
    /**
     * Removes the entries and refusals of a Tuurio account in every pool and area (ANF-KERN-130).
     *
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return int The number of records removed.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function forget(TuurioAccountId $tuurioAccount): int
    {
        $removed = 0;
        foreach ([AccountKeys::WAITING, AccountKeys::REFUSED] as $collection) {
            foreach (WaitingRecords::all($this->store, $collection) as $entry) {
                if ($entry->tuurioAccount->equals($tuurioAccount)) {
                    $this->store->delete($collection, $entry->key());
                    $removed++;
                }
            }
        }
        return $removed;
    }
    /**
     * Tells whether an account may decide about entries of an area.
     *
     * @param AccountRef $actor The account.
     * @param string     $area  The area.
     *
     * @return bool True for a usable account with backend access that administers the installation or
     *              the area (ANF-KERN-140 (1)).
     *
     * @phpstan-impure
     */
    public function isResponsible(AccountRef $actor, string $area): bool
    {
        return $this->responsible($actor, $area, $this->scope());
    }
    /**
     * Tells whether an account may decide about entries of an area, by a given rule of the areas.
     *
     * @param AccountRef $actor The account.
     * @param string     $area  The area.
     * @param AreaScope  $scope The rule; one rule for a whole page reads each area's administrators once.
     *
     * @return bool As {@see self::isResponsible()}.
     *
     * @phpstan-impure
     */
    private function responsible(AccountRef $actor, string $area, AreaScope $scope): bool
    {
        $status = $this->accounts->status($actor);
        if (!$status->isUsable() || !$status->backendAccess) {
            return \false;
        }
        return $status->installationAdmin || $scope->administers($actor, $area);
    }
    /**
     * Tells whether an administrator may link an existing account.
     *
     * @param AccountRef $actor  The deciding administrator.
     * @param AccountRef $target The account to link.
     * @param AreaScope|null $scope The rule of a whole page, or null to read it fresh, as every
     *                              decision does.
     *
     * @return bool With several areas true only for an administrator of the installation, or for the
     *              administrator of the one area the account is valid in (ANF-KERN-140, supplement of
     *              14.12.2026; {@see AreaScope::decides()}); the responsibility for the entry's area is
     *              checked apart.
     *
     * @phpstan-impure
     */
    private function mayLink(AccountRef $actor, AccountRef $target, ?AreaScope $scope = null): bool
    {
        $status = $this->accounts->status($actor);
        if ($status->installationAdmin) {
            return \true;
        }
        $scope ??= $this->scope();
        // With areas, the account is decided on by whoever decides on it elsewhere: the administrator of
        // its one area (AreaScope::decides), never the administrator of another area.
        return !$scope->severalAreas() || $scope->decides($actor, $status, $target);
    }
    /**
     * Tells why an approved request to link an account with backend access no longer stands.
     *
     * The one definition of the basis of the request, checked before the link is written and again
     * after it, when another extension may have changed rights, memberships or links meanwhile: the
     * account is still a matter of the area the request was approved for; both actors are still
     * linked to the Tuurio account they decided with, responsible for the entry and allowed to link
     * the account; and where the operation is one for administrators of the whole installation, both
     * still administer it ({@see CriticalOperationRegistry::forInstallationAdministrators()}). The
     * areas and their administrators are read once per check (ANF-KERN-140, ANF-KERN-142,
     * ANF-KERN-423).
     *
     * @param OperationRequest $request The approved request.
     * @param OperationActors  $actors  The requester and the approver.
     * @param WaitingEntry     $entry   The entry.
     * @param AccountRef       $target  The account to link.
     *
     * @return string|null Null if the request still stands; otherwise the reason for the log.
     */
    private function operationBasis(OperationRequest $request, OperationActors $actors, WaitingEntry $entry, AccountRef $target): ?string
    {
        $scope = $this->scope();
        $forInstallation = CriticalOperationRegistry::forInstallationAdministrators($request->operation, $request->area);
        $deciders = [[$actors->requester, $actors->requesterTuurio]];
        if ($actors->approver !== null) {
            $deciders[] = [$actors->approver, $actors->approverTuurio];
        }
        foreach ($deciders as [$actor, $signedInAs]) {
            if ($signedInAs !== null && $this->links->findByAccount($actor)?->equals($signedInAs) !== \true) {
                return 'link of the deciding administrator changed';
            }
            $reason = $this->stillAllowed($actor, $entry, $target, $scope);
            if ($reason !== null) {
                return $reason;
            }
            if ($forInstallation && !$this->accounts->status($actor)->administersInstallation()) {
                return 'operation is for administrators of the whole installation';
            }
        }
        return $this->approvalArea($entry, $target, $scope) === $request->area ? null : 'area of the approval changed';
    }
    /**
     * Checks again, after the link was stored, that an administrator may still take the decision.
     *
     * Another extension may change rights or memberships while the link is written; the result is
     * checked after writing and only the own link is undone (ANF-KERN-142, ANF-KERN-140).
     *
     * @param AccountRef     $actor  The deciding administrator.
     * @param WaitingEntry   $entry  The entry.
     * @param AccountRef     $target The linked account.
     * @param AreaScope|null $scope  The rule of the check; null reads it now.
     *
     * @return string|null Null if still allowed; otherwise the reason for the log.
     */
    private function stillAllowed(AccountRef $actor, WaitingEntry $entry, AccountRef $target, ?AreaScope $scope = null): ?string
    {
        $scope ??= $this->scope();
        return $this->responsible($actor, $entry->area, $scope) && $this->mayLink($actor, $target, $scope) ? null : 'responsibility changed';
    }
    /**
     * Returns the area whose administrators ask for and approve linking an account with backend access.
     *
     * @param WaitingEntry   $entry  The entry.
     * @param AccountRef     $target The account to link.
     * @param AreaScope|null $scope  The rule of the check; null reads it now.
     *
     * @return string|null The entry's area where the account belongs to that area alone, or where there
     *                     are no areas; otherwise null, the whole installation: an account of several
     *                     areas, or of another area than the entry's, is decided on only by its
     *                     administrators (ANF-KERN-140, supplement of 14.12.2026).
     */
    private function approvalArea(WaitingEntry $entry, AccountRef $target, ?AreaScope $scope = null): ?string
    {
        $scope ??= $this->scope();
        if (!$scope->severalAreas()) {
            return $entry->area;
        }
        return $scope->areasOf($target) === [$entry->area] ? $entry->area : null;
    }
    /**
     * Returns the rule of the areas, read fresh from the host.
     *
     * @return AreaScope The rule.
     */
    private function scope(): AreaScope
    {
        return new AreaScope($this->areas, $this->membership);
    }
    /**
     * Rejects an entry and remembers the refusal for the refusal period.
     *
     * @param WaitingEntry $entry The entry.
     * @param AccountRef   $actor The deciding administrator.
     *
     * @return UserMessage {@see UserMessage::WaitingRejected}.
     */
    private function reject(WaitingEntry $entry, AccountRef $actor): UserMessage
    {
        // The refusal keeps the time of the rejection, which the list of rejected sign-ins shows
        // (ANF-KERN-119); the key does not depend on it.
        $now = $this->clock->now();
        $refusal = new WaitingEntry($entry->tuurioAccount, $entry->email, $now, $entry->reason, $entry->pool, $entry->area, $entry->entry);
        $this->store->put(AccountKeys::REFUSED, $refusal->key(), $refusal->encode(), $now + self::ENTRY_SECONDS);
        $this->store->delete(AccountKeys::WAITING, $entry->key());
        $this->audit->record('tuurio-id.waiting.decided', $actor, null, $entry->tuurioAccount, ['decision' => self::REJECT, 'pool' => $entry->pool, 'area' => $entry->area]);
        return UserMessage::WaitingRejected;
    }
    /**
     * Links an entry with an existing account.
     *
     * @param WaitingEntry $entry The entry.
     * @param AccountRef   $actor The deciding administrator.
     * @param string       $id    The identifier of the target account.
     *
     * @return UserMessage|OperationRequest The message to show, or the critical operation for a target
     *                                      account with backend access (ANF-KERN-422).
     */
    private function linkExisting(WaitingEntry $entry, AccountRef $actor, string $id): UserMessage|OperationRequest
    {
        try {
            $target = new AccountRef($id, $entry->pool);
        } catch (InvalidInput) {
            return UserMessage::WaitingStateChanged;
        }
        if (!$this->mayLink($actor, $target)) {
            $this->audit->record('tuurio-id.waiting.decision-refused', $actor, $target, $entry->tuurioAccount, ['reason' => 'account of several areas']);
            return UserMessage::WaitingNotAllowed;
        }
        if ($this->writer->hasBackendAccess($target)) {
            if ($this->links->findByAccount($target) !== null) {
                return UserMessage::WaitingStateChanged;
            }
            // The summary names whom the link concerns, so whoever approves or confirms it sees the
            // account and the person (UC-25 step 4).
            $name = $this->profiles->profile($target)?->label($target->id) ?? $target->id;
            return new OperationRequest(CriticalOperation::LinkOrUnlinkBackendAccount->value, self::SUBJECT_PREFIX . $entry->key(), ['kind' => self::OPERATION_KIND, 'entry' => $entry->key(), 'account' => $target->id], UserMessage::CriticalLinkBackendSummary, [$name, $entry->email ?? '–'], $this->approvalArea($entry, $target));
        }
        $refusal = $this->writer->link($target, $entry->tuurioAccount, LinkWriter::WAY_WAITING_ROOM, $actor, \false, null, fn(): ?string => $this->stillAllowed($actor, $entry, $target));
        if ($refusal !== null) {
            return UserMessage::WaitingStateChanged;
        }
        $this->store->delete(AccountKeys::WAITING, $entry->key());
        $this->rememberAddress($target, $entry);
        $this->audit->record('tuurio-id.waiting.decided', $actor, $target, $entry->tuurioAccount, ['decision' => self::LINK]);
        return UserMessage::WaitingLinked;
    }
    /**
     * Creates a new account for an entry and links it.
     *
     * @param WaitingEntry $entry The entry.
     * @param AccountRef   $actor The deciding administrator.
     *
     * @return UserMessage The message to show.
     */
    private function createNew(WaitingEntry $entry, AccountRef $actor): UserMessage
    {
        if ($entry->email === null) {
            return UserMessage::WaitingStateChanged;
        }
        $result = $this->creator->create($entry->tuurioAccount, $entry->email, $entry->pool, $entry->area, $actor, LinkWriter::WAY_WAITING_ROOM, null, $entry->entry);
        if (!$result instanceof AccountRef) {
            $this->audit->record('tuurio-id.waiting.decision-failed', $actor, null, $entry->tuurioAccount, ['decision' => self::CREATE, 'reason' => $result instanceof \TuurioId\Core\AccountLink\Api\WaitingReason ? $result->value : $result]);
            return $result === \TuurioId\Core\AccountLink\Api\WaitingReason::PoolAlwaysBackend ? UserMessage::WaitingNotAllowed : UserMessage::WaitingStateChanged;
        }
        $this->store->delete(AccountKeys::WAITING, $entry->key());
        $this->rememberAddress($result, $entry);
        $this->audit->record('tuurio-id.waiting.decided', $actor, $result, $entry->tuurioAccount, ['decision' => self::CREATE]);
        return UserMessage::WaitingCreated;
    }
    /**
     * Builds the view of an entry.
     *
     * @param WaitingEntry $entry  The entry.
     * @param AccountRef   $viewer The administrator who sees it: an account of several areas is offered
     *                             for linking only to an administrator of the whole installation
     *                             (ANF-KERN-140, supplement of 14.12.2026).
     * @param AreaScope    $scope  The rule of the page.
     *
     * @return WaitingItem The view.
     */
    private function item(WaitingEntry $entry, AccountRef $viewer, AreaScope $scope): \TuurioId\Core\AccountLink\Api\WaitingItem
    {
        // A decision that waits for the approval of another administrator leaves no further way to
        // start one (UC-25 step 3): the entry offers only "reject" meanwhile.
        $pendingUntil = $this->critical->openUntil(self::SUBJECT_PREFIX . $entry->key());
        $candidates = [];
        $warnings = [];
        foreach ($entry->email === null ? [] : $this->accounts->findByEmail($entry->email, $entry->pool) as $account) {
            $status = $this->accounts->status($account);
            $link = $this->links->findLink($account);
            $candidates[] = new \TuurioId\Core\AccountLink\Api\WaitingCandidate($account, $this->profiles->profile($account)?->label($account->id) ?? $account->id, $this->writer->hasBackendAccess($account), $link !== null, $link === null ? null : LinkDetails::decode($link->details)->lastSignIn, $link === null && $status->isUsable() && $pendingUntil === null && $this->mayLink($viewer, $account, $scope));
            if ($link !== null && !$link->tuurioAccount->equals($entry->tuurioAccount)) {
                $warnings[UserMessage::WaitingWarningOtherPerson->value] = UserMessage::WaitingWarningOtherPerson;
            }
        }
        // A new account needs an address no account of the pool has: with one, the creation could only
        // fail (ANF-KERN-116, UC-11), so it is not offered.
        $canCreate = $entry->email !== null && $candidates === [] && $entry->reason !== \TuurioId\Core\AccountLink\Api\WaitingReason::PoolAlwaysBackend && $entry->reason !== \TuurioId\Core\AccountLink\Api\WaitingReason::NotMember && $pendingUntil === null;
        return new \TuurioId\Core\AccountLink\Api\WaitingItem($entry->key(), $entry->tuurioAccount, $entry->email, $entry->at, $entry->reason, $entry->pool, $entry->area, $candidates, $canCreate, array_values($warnings), $pendingUntil);
    }
    /**
     * Keeps the address at Tuurio of a linked entry with the link, as its first sign-in through Tuurio
     * would (the list of connected accounts shows it).
     *
     * A failing store loses only this detail, which the log notes: the link stands, and the next
     * sign-in sets it.
     *
     * @param AccountRef   $account The linked account.
     * @param WaitingEntry $entry   The entry it was linked from.
     */
    private function rememberAddress(AccountRef $account, WaitingEntry $entry): void
    {
        if ($entry->email === null) {
            return;
        }
        try {
            $this->links->updateDetails($account, $entry->tuurioAccount, (new LinkDetails($entry->email))->encode());
        } catch (\RuntimeException $failure) {
            $this->audit->record('tuurio-id.waiting.address-not-kept', null, $account, $entry->tuurioAccount, ['failure' => $failure::class]);
        }
    }
    /**
     * Tells whether an account may decide in at least one area.
     *
     * @param AccountRef $actor The account.
     * @param AreaScope  $scope The rule of the page.
     *
     * @return bool True if it is responsible for any area.
     */
    private function mayDecideAnywhere(AccountRef $actor, AreaScope $scope): bool
    {
        foreach ($scope->areaIds() as $area) {
            if ($this->responsible($actor, $area, $scope)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Redeems the page's protection value of a submission.
     *
     * @param ServerRequestInterface $request The submission.
     * @param list<string>           $names   The fields to read besides the protection value.
     * @param array<string, string>  $fields  Receives the fields read.
     *
     * @return HostSession|null The current session the value was issued for, or null.
     *
     * @param-out array<string, string> $fields
     */
    private function redeemed(ServerRequestInterface $request, array $names, array &$fields): ?HostSession
    {
        try {
            $fields = FormFields::fromPost($request, array_merge([FormTokens::FIELD], $names), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, self::FORM_PURPOSE, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return null;
        }
        return $current;
    }
}

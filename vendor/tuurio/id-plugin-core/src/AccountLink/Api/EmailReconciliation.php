<?php

/**
 * Keeps the address of a linked account the one Tuurio reports.
 *
 * Use cases UC-22, UC-12 step 8, UC-16 step 3, UC-09 (c). Requirements ANF-KERN-125 (a different
 * address that Tuurio reports as verified is taken over at every sign-in of an account without backend
 * access, also if it was changed in the website; an unverified one never), ANF-KERN-126 (for an account
 * with backend access never silently: the owner confirms, as the critical operation
 * {@see CriticalOperation::ConfirmBackendEmail} with a renewed sign-in and without the four-eyes approval
 * (ANF-KERN-422, ANF-KERN-423), or rejects; on detection
 * the other linked administrators and the previous address are warned without naming the new one; a
 * rejection is logged and reported), ANF-KERN-127 (an address another account of the pool holds is not
 * taken over; "address reconciliation open"; the administrators are told), ANF-KERN-128 (after a
 * takeover the new and the previous address are told, the previous one without the new; logged, the
 * previous address only in the field the log store forgets), ANF-KERN-124 (a raise of rights found at
 * the next sign-in is logged and reported), ANF-KERN-129 (address and last sign-in kept with the link),
 * ANF-KERN-207 (2) (also after a check during the session) and ANF-KERN-142 (details only on the link
 * of exactly this Tuurio account).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\EntryAnchor;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Compares the address after every sign-in and check, takes it over or asks the owner.
 *
 * A failure of the reconciliation never stops the sign-in it follows; it is logged and the next
 * sign-in tries again. The system binding shows {@see self::page()} to the owner of
 * an account with a pending address and sends the form to {@see self::answer()}, which answers with a
 * redirect; a confirmation begins the critical operation, whose handler this class is
 * ({@see self::state()}, {@see self::execute()}).
 *
 * Example:
 *
 * ```php
 * $email->reconcile($account, $verified->identity);
 * ```
 */
final class EmailReconciliation implements CriticalOperationHandler
{
    /**
     * Purpose of the form's protection value.
     */
    public const PURPOSE = 'address_confirmation';
    /**
     * Field with the answer.
     */
    public const CHOICE_FIELD = 'tuurio-id-choice';
    /**
     * Answer: the new address is mine.
     */
    public const CONFIRM = 'confirm';
    /**
     * Answer: the new address is not mine.
     */
    public const REJECT = 'reject';
    /**
     * Lifetime of the form's protection value.
     */
    public const FORM_SECONDS = 1800;
    /**
     * The PSR-3 log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param LinkStore         $store          The binding's link store.
     * @param AccountProfile    $profiles       Stored addresses.
     * @param AddressStates     $states         The address states.
     * @param DurableStore      $durable        Pending addresses of accounts with backend access.
     * @param LinkWriter        $writer         The one definition of backend access.
     * @param Mailer            $mailer         The binding's mailer.
     * @param AdministratorMail $administrators E-mails to the administrators.
     * @param SiteContext       $site           The website.
     * @param HostSessions      $sessions       The host's sessions.
     * @param FormTokens        $formTokens     Protection values of the form.
     * @param CriticalOperations $critical      Critical operations: renewed sign-in.
     * @param CoreResponses     $responses      Builder of redirects.
     * @param AuditTrail        $audit          The log of events.
     * @param Clock             $clock          The clock.
     * @param LoggerInterface   $logger         The binding's PSR-3 log.
     */
    public function __construct(private readonly LinkStore $store, private readonly AccountProfile $profiles, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly DurableStore $durable, private readonly LinkWriter $writer, private readonly Mailer $mailer, private readonly \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators, private readonly SiteContext $site, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly CriticalOperations $critical, private readonly CoreResponses $responses, private readonly AuditTrail $audit, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reconciles address, last sign-in and backend access after a sign-in or a check.
     *
     * @param AccountRef     $account  The linked account.
     * @param IdentityClaims $identity The checked claims of the sign-in.
     */
    public function reconcile(AccountRef $account, IdentityClaims $identity): void
    {
        try {
            $link = $this->store->findLink($account);
            if ($link === null || !$link->tuurioAccount->equals($identity->tuurioAccount)) {
                return;
            }
            $details = LinkDetails::decode($link->details);
            $backend = $this->writer->hasBackendAccess($account);
            $email = $identity->emailVerified ? $identity->email : null;
            $warningName = $backend && $email !== null ? $this->writer->mail->prepareName($identity->tuurioAccount->issuer) : static fn(): string => '';
            if ($details->backendAccess === \false && $backend) {
                // Found at the account's own sign-in, after the change: who made it is unknown here.
                $this->rightsRaised($account, $identity->tuurioAccount, null);
            }
            $takenOver = $details->takenOver;
            if ($email !== null) {
                $stored = $this->profiles->profile($account)?->email;
                if ($stored !== null && strcasecmp($stored, $email) === 0) {
                    $this->durable->delete(AccountKeys::PENDING_EMAIL, AccountKeys::account($account));
                    $this->states->clearConflict($account);
                } elseif ($backend) {
                    $this->pending($account, $stored, $email, $identity->tuurioAccount, $warningName);
                } else {
                    $takenOver = $this->takeOver($account, $stored, $email, $identity->tuurioAccount) ?? $takenOver;
                }
            }
            $updated = new LinkDetails($email ?? $details->email, $this->clock->now(), $takenOver, $backend, $identity->tenantId ?? $details->tenantId);
            $this->store->updateDetails($account, $identity->tuurioAccount, $updated->encode());
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.address.reconcile-failed', ['account' => $account->id, 'pool' => $account->pool, 'failure' => $failure::class]);
        }
    }
    /**
     * Reports that a linked account got backend access (ANF-KERN-124).
     *
     * The log names who raised the rights (ANF-KERN-119): the acting account, or, without one, the
     * system as `by="system"`, never the account that got the rights.
     *
     * @param AccountRef      $account       The account.
     * @param TuurioAccountId $tuurioAccount Its Tuurio account.
     * @param AccountRef|null $actor         The account that raised the rights, or null if the system
     *                                       did or it is unknown.
     */
    public function rightsRaised(AccountRef $account, TuurioAccountId $tuurioAccount, ?AccountRef $actor): void
    {
        $this->audit->record('tuurio-id.account.rights-raised', $actor, $account, $tuurioAccount, $actor === null ? ['by' => 'system'] : []);
        // The mail names the account, so the administrators know whose rights to check (ANF-KERN-124).
        $name = $this->profiles->profile($account)?->label($account->id) ?? $account->id;
        $home = $this->site->currentSite()->homeUrl;
        $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, $account, UserMessage::RightsRaisedSubject, UserMessage::RightsRaisedBody, MailValues::website($home)->with(MessagePlaceholder::AccountName, $name)->with(MessagePlaceholder::Link, $this->administrators->accountAddress($account) ?: $home));
    }
    /**
     * Builds the question about a pending address for the owner of the current session.
     *
     * The form is bound to the session and to the address it shows (ANF-KERN-136): if
     * another address waits by the time the owner answers, the answer does nothing.
     *
     * @param ServerRequestInterface $request The owner's request.
     *
     * @return AddressConfirmationPage|null The question, or null if no address waits for this account.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @phpstan-impure
     */
    public function page(ServerRequestInterface $request): ?\TuurioId\Core\AccountLink\Api\AddressConfirmationPage
    {
        $current = $this->sessions->current();
        $pending = $current === null ? null : $this->pendingEmail($current->account);
        if ($current === null || $pending === null) {
            return null;
        }
        return new \TuurioId\Core\AccountLink\Api\AddressConfirmationPage($pending, $this->formTokens->issue($request, self::PURPOSE, self::formData($current->id, $pending), self::FORM_SECONDS));
    }
    /**
     * Returns the data a form of the question is bound to: the session and a digest of the address it
     * shows.
     *
     * @param string $sessionId The owner's session.
     * @param string $pending   The address the form shows.
     *
     * @return string The data.
     */
    private static function formData(string $sessionId, string $pending): string
    {
        return $sessionId . '|' . hash('sha256', strtolower($pending));
    }
    /**
     * Carries out the owner's answer.
     *
     * @param ServerRequestInterface $request    The form submission.
     * @param string                 $returnPage The page of this website to come back to.
     *
     * @return ResponseInterface The redirect to the page with the message, or the start of the critical
     *                           operation for a confirmation.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function answer(ServerRequestInterface $request, string $returnPage): ResponseInterface
    {
        $site = $this->site->currentSite();
        $target = $site->contains($returnPage) ? $returnPage : $site->homeUrl;
        $outcome = $this->decision($request);
        return $outcome instanceof OperationRequest ? $this->critical->begin($request, $outcome, $target) : $this->responses->withMessage($target, $outcome);
    }
    /**
     * {@inheritDoc}
     *
     * The state of a confirmation is the pending address, the stored address and the link
     * (ANF-KERN-126).
     */
    public function state(OperationRequest $request): string
    {
        $account = self::accountOf($request);
        if ($account === null) {
            return hash('sha256', '');
        }
        $link = $this->store->findByAccount($account);
        return hash('sha256', (string) json_encode([$this->pendingEmail($account), $this->profiles->profile($account)?->email, $link === null ? null : $link->issuer->value . '|' . $link->subject]));
    }
    /**
     * {@inheritDoc}
     *
     * Only the owner confirms the own new address; the takeover tells both addresses and is logged
     * (ANF-KERN-126, ANF-KERN-128). An address another account holds meanwhile is not taken over and the
     * address stays pending (ANF-KERN-127).
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expectedState): bool
    {
        $account = self::accountOf($request);
        $pending = $account === null ? null : $this->pendingEmail($account);
        $tuurioAccount = $account === null ? null : $this->store->findByAccount($account);
        if ($account === null || $pending === null || $tuurioAccount === null || !$actors->requester->equals($account)) {
            return \false;
        }
        $takenOver = $this->takeOver($account, $this->profiles->profile($account)?->email, $pending, $tuurioAccount);
        if ($takenOver === null) {
            return \false;
        }
        $this->durable->delete(AccountKeys::PENDING_EMAIL, AccountKeys::account($account));
        $link = $this->store->findLink($account);
        if ($link !== null) {
            $details = LinkDetails::decode($link->details);
            $this->store->updateDetails($account, $tuurioAccount, (new LinkDetails($details->email, $details->lastSignIn, $takenOver, $details->backendAccess, $details->tenantId))->encode());
        }
        return \true;
    }
    /**
     * Checks the owner's answer, carries out a rejection, or names the critical operation of a
     * confirmation.
     *
     * @param ServerRequestInterface $request The form submission.
     *
     * @return UserMessage|OperationRequest The message, or the critical operation.
     */
    private function decision(ServerRequestInterface $request): UserMessage|OperationRequest
    {
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::CHOICE_FIELD], 4096);
        } catch (InvalidInput) {
            return UserMessage::EmailConfirmExpired;
        }
        $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null) {
            return UserMessage::EmailConfirmExpired;
        }
        $account = $current->account;
        $pending = $this->pendingEmail($account);
        $tuurioAccount = $this->store->findByAccount($account);
        // The answer holds only for the address the form showed: another one waiting meanwhile is not
        // confirmed or rejected unseen.
        if ($pending === null || $tuurioAccount === null || !hash_equals($issuedFor, self::formData($current->id, $pending))) {
            return UserMessage::EmailConfirmExpired;
        }
        $choice = $fields[self::CHOICE_FIELD] ?? '';
        if ($choice === self::REJECT) {
            $this->durable->delete(AccountKeys::PENDING_EMAIL, AccountKeys::account($account));
            // The rejected address is remembered as a digest: reported again, it starts nothing new.
            $this->durable->put(AccountKeys::REJECTED_EMAIL, AccountKeys::account($account), StrictJson::encode(['digest' => self::addressDigest($pending), 'at' => $this->clock->now()]), null);
            $this->audit->record('tuurio-id.address.rejected', $account, $account, $tuurioAccount);
            $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, $account, UserMessage::EmailRejectedAdminsSubject, UserMessage::EmailRejectedAdminsBody, $this->accountValues($account));
            return UserMessage::EmailRejected;
        }
        if ($choice !== self::CONFIRM) {
            return UserMessage::EmailConfirmExpired;
        }
        return new OperationRequest(CriticalOperation::ConfirmBackendEmail->value, 'email:' . AccountKeys::account($account), ['account' => $account->id, 'pool' => $account->pool], UserMessage::CriticalConfirmEmailSummary);
    }
    /**
     * Reads the account named by a request.
     *
     * @param OperationRequest $request The request.
     *
     * @return AccountRef|null The account, or null if the request names none.
     */
    private static function accountOf(OperationRequest $request): ?AccountRef
    {
        try {
            return new AccountRef($request->payload['account'] ?? '', $request->payload['pool'] ?? '');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns the address that waits for the owner of an account.
     *
     * @param AccountRef $account The account.
     *
     * @return string|null The address, or null if none waits.
     *
     * @phpstan-impure
     */
    public function pendingEmail(AccountRef $account): ?string
    {
        $stored = $this->durable->get(AccountKeys::PENDING_EMAIL, AccountKeys::account($account));
        if ($stored === null) {
            return null;
        }
        try {
            return StrictJson::requiredString(StrictJson::decodeObject($stored->value), 'email');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns the digest of the address the owner of an account rejected last.
     *
     * @param AccountRef $account The account.
     *
     * @return string|null The digest, or null if none was rejected or the entry cannot be read.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function rejected(AccountRef $account): ?string
    {
        $stored = $this->durable->get(AccountKeys::REJECTED_EMAIL, AccountKeys::account($account));
        if ($stored === null) {
            return null;
        }
        try {
            return StrictJson::requiredString(StrictJson::decodeObject($stored->value), 'digest');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns the digest of an address, the same for every spelling of its letters.
     *
     * @param string $email The address.
     *
     * @return string 64 hexadecimal digits.
     */
    private static function addressDigest(string $email): string
    {
        return hash('sha256', 'rejected-address|' . strtolower($email));
    }
    /**
     * Keeps a new address of an account with backend access for its owner and warns at once.
     *
     * @param AccountRef         $account       The account.
     * @param string|null        $previous      The website address when the deviation was detected.
     * @param string             $email         The new address.
     * @param TuurioAccountId    $tuurioAccount The Tuurio account.
     * @param \Closure(): string $warningName   The service name for the original connection.
     */
    private function pending(AccountRef $account, ?string $previous, string $email, TuurioAccountId $tuurioAccount, \Closure $warningName): void
    {
        $known = $this->pendingEmail($account);
        if ($known !== null && strcasecmp($known, $email) === 0) {
            return;
        }
        // The owner rejected exactly this address before: it is no new deviation, so neither a new
        // request nor a new warning (ANF-KERN-126; one e-mail per case). Another address starts anew.
        if ($this->rejected($account) === self::addressDigest($email)) {
            return;
        }
        $this->durable->put(AccountKeys::PENDING_EMAIL, AccountKeys::account($account), StrictJson::encode(['email' => $email, 'at' => $this->clock->now()]), null);
        $this->audit->record('tuurio-id.address.pending', null, $account, $tuurioAccount);
        $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, $account, UserMessage::EmailPendingAdminsSubject, UserMessage::EmailPendingAdminsBody, $this->accountValues($account));
        // The owner is led to the sign-in page, where the confirmation waits (ANF-KERN-126).
        // Never resolve the recipient again: another request may have confirmed the new address.
        if ($previous === null || $previous === '') {
            $this->logger->warning('tuurio-id.address.mail-failed', ['account' => $account->id, 'pool' => $account->pool, 'message' => UserMessage::EmailPendingOldSubject->value]);
            return;
        }
        $site = $this->site->currentSite();
        $values = MailValues::website($site->homeUrl)->with(MessagePlaceholder::AccountName, $this->accountName($account))->with(MessagePlaceholder::Link, $site->signInPageUrl)->with(MessagePlaceholder::ServiceName, $warningName());
        $this->mail($account, $previous, UserMessage::EmailPendingOldSubject, UserMessage::EmailPendingOldBody, $values);
    }
    /**
     * Takes a new address over, or marks the reconciliation open if another account holds it.
     *
     * @param AccountRef      $account       The account.
     * @param string|null     $previous      The address stored before.
     * @param string          $email         The new address.
     * @param TuurioAccountId $tuurioAccount The Tuurio account.
     *
     * @return int|null The time of the takeover, or null if it did not happen.
     *
     * @throws \RuntimeException If the host fails; then the address is unchanged.
     */
    private function takeOver(AccountRef $account, ?string $previous, string $email, TuurioAccountId $tuurioAccount): ?int
    {
        $result = $this->profiles->changeEmail($account, $email);
        if ($result === AccountProfile::EMAIL_TAKEN) {
            if (!$this->states->isConflict($account)) {
                $this->states->markConflict($account);
                $this->audit->record('tuurio-id.address.conflict', null, $account, $tuurioAccount);
                $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::EmailConflictAdminsSubject, UserMessage::EmailConflictAdminsBody, $this->accountValues($account));
            }
            return null;
        }
        if ($result !== AccountProfile::EMAIL_CHANGED) {
            return null;
        }
        $this->states->clearConflict($account);
        $this->audit->record('tuurio-id.address.taken-over', null, $account, $tuurioAccount, [], $previous);
        $home = $this->site->currentSite()->homeUrl;
        $this->mail($account, null, UserMessage::EmailTakenOverNewSubject, UserMessage::EmailTakenOverNewBody, MailValues::website($home));
        if ($previous !== null) {
            $this->mail($account, $previous, UserMessage::EmailTakenOverOldSubject, UserMessage::EmailTakenOverOldBody, MailValues::website($home));
        }
        return $this->clock->now();
    }
    /**
     * Returns the values of an e-mail to the administrators about the address of one account: the
     * website as the subject names it, the account, the website and the page of the connected
     * accounts, so that the e-mail names its case and leads to it (ANF-KERN-126, ANF-KERN-127).
     *
     * @param AccountRef $account The account.
     *
     * @return MailValues The values, named by what they hold.
     */
    private function accountValues(AccountRef $account): MailValues
    {
        $home = $this->site->currentSite()->homeUrl;
        return MailValues::website($home)->with(MessagePlaceholder::AccountName, $this->accountName($account))->with(MessagePlaceholder::Link, $this->administrators->entryAddress(AdminPage::LinkedAccounts, EntryAnchor::account($account)) ?: $home);
    }
    /**
     * Returns the name of an account for an e-mail.
     *
     * @param AccountRef $account The account.
     *
     * @return string Its label, or its identifier without a profile.
     */
    private function accountName(AccountRef $account): string
    {
        return $this->profiles->profile($account)?->label($account->id) ?? $account->id;
    }
    /**
     * Sends one e-mail and logs a failure.
     *
     * @param AccountRef   $account    The account.
     * @param string|null  $address    A previous address, or null for the stored one.
     * @param UserMessage  $subject    The subject line.
     * @param UserMessage  $body       The text.
     * @param MailValues   $values     The values of both texts, named by what they hold.
     */
    private function mail(AccountRef $account, ?string $address, UserMessage $subject, UserMessage $body, MailValues $values): void
    {
        try {
            $sent = $address === null ? NamedMail::toAccount($this->mailer, $account, $subject, $body, $values) : NamedMail::toAddress($this->mailer, $address, $account, $subject, $body, $values);
        } catch (\Throwable) {
            $sent = \false;
        }
        if (!$sent) {
            $this->logger->warning('tuurio-id.address.mail-failed', ['account' => $account->id, 'pool' => $account->pool, 'message' => $subject->value]);
        }
    }
}

<?php

/**
 * An administrator removes the link of a website account, and confirms a stored address afterwards.
 *
 * Use cases UC-21, UC-09 (b), UC-07 step 6. Requirements ANF-KERN-121 (question first; for an account
 * with backend access a critical operation with renewed sign-in and, where switched on, the four-eyes
 * approval, ANF-KERN-422, ANF-KERN-423; the sessions of the link end; the account's
 * address is told; logged), ANF-KERN-122 (afterwards "address unchecked" until an administrator confirms
 * the stored address; the page names when the address was last taken over), ANF-KERN-123 (no unlinking
 * that leaves no account with backend access an access path; a clear warning when one remains),
 * ANF-KERN-127 (an administrator's check ends "address reconciliation open"), ANF-KERN-136 (4)
 * (removing only the link of exactly this Tuurio account) and ANF-KERN-140 (administrators of the
 * installation count for every area).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AccountKeys;
use TuurioId\Core\AccountLink\Internal\AreaScope;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\UnlinkEffects;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountProfile;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Builds the question, removes the link and confirms stored addresses.
 *
 * The system binding shows {@see self::question()} where an administrator chooses "remove link" and
 * sends its form to {@see self::unlink()}, which answers with a redirect. For an account with backend
 * access it begins the critical operation {@see CriticalOperation::LinkOrUnlinkBackendAccount}; the
 * link goes only in {@see self::executeOperation()}, after the renewed sign-in, the four-eyes approval
 * where switched on, and a fresh comparison of {@see self::operationState()}.
 *
 * Example:
 *
 * ```php
 * $question = $unlinking->question($request, $account);
 * $message = $unlinking->unlink($formSubmission);
 * ```
 */
final class Unlinking
{
    /**
     * Purpose of the form's protection value.
     */
    public const PURPOSE = 'unlink';
    /**
     * Kind of the critical operation that removes the link of an account with backend access.
     */
    public const OPERATION_KIND = 'unlink';
    /**
     * Purpose of the form that confirms a stored address.
     */
    public const ADDRESS_PURPOSE = 'address_checked';
    /**
     * Field with the account's identifier.
     */
    public const ACCOUNT_FIELD = 'tuurio-id-account';
    /**
     * Field with the account's pool.
     */
    public const POOL_FIELD = 'tuurio-id-pool';
    /**
     * Field that says the warning was shown and accepted.
     */
    public const WARNED_FIELD = 'tuurio-id-warned';
    /**
     * Lifetime of the form's protection value.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param LinkStore        $store      The binding's link store.
     * @param AccountLinks     $links      The lookup of links.
     * @param AccountDirectory $accounts   The website's accounts.
     * @param AreaMembership   $membership Membership and administrators of the areas.
     * @param SiteAreas        $areas      The areas.
     * @param AddressStates    $states     The address states.
     * @param CoreSettings     $core       The setting of the own password sign-in.
     * @param LinkWriter       $writer     The one definition of backend access.
     * @param HostSessions     $sessions   The host's sessions.
     * @param SiteContext      $site       The website.
     * @param FormTokens       $formTokens Protection values of the forms.
     * @param CriticalOperations $critical Critical operations: renewed sign-in, four-eyes approval.
     * @param CoreResponses    $responses  Builder of redirects.
     * @param UnlinkEffects    $effects    Removes a link with its consequences.
     * @param AuditTrail       $audit      The log of events.
     * @param AccountProfile|null $profiles Names of the accounts, for the summary of a critical operation;
     *                                      without it the summary names the account's identifier.
     */
    public function __construct(private readonly LinkStore $store, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AccountDirectory $accounts, private readonly AreaMembership $membership, private readonly SiteAreas $areas, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly CoreSettings $core, private readonly LinkWriter $writer, private readonly HostSessions $sessions, private readonly SiteContext $site, private readonly FormTokens $formTokens, private readonly CriticalOperations $critical, private readonly CoreResponses $responses, private readonly UnlinkEffects $effects, private readonly AuditTrail $audit, private readonly ?AccountProfile $profiles = null)
    {
    }
    /**
     * Builds the question before removing the link of an account.
     *
     * @param ServerRequestInterface $request The administrator's request.
     * @param AccountRef             $account The linked account.
     *
     * @return UnlinkQuestion|null The question, or null if the viewer may not decide or the account is
     *                             not linked.
     *
     * @phpstan-impure
     */
    public function question(ServerRequestInterface $request, AccountRef $account): ?\TuurioId\Core\AccountLink\Api\UnlinkQuestion
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->isResponsible($current->account, $account) || $this->store->findByAccount($account) === null) {
            return null;
        }
        $backend = $this->writer->hasBackendAccess($account);
        $texts = [UserMessage::UnlinkConsequence];
        if ($backend) {
            $texts[] = UserMessage::UnlinkBackendWarning;
        }
        if ($this->links->isUsableLinkedBackendAccount($account)) {
            if (!$this->leavesAccessPath($account)) {
                return new \TuurioId\Core\AccountLink\Api\UnlinkQuestion($account, \false, [UserMessage::UnlinkRefusedLastPath], $backend, null);
            }
            // One linked administrator would be left: the warning says that itself (ANF-KERN-123).
            $texts[] = $this->links->soleAdministratorWithout($account) === null ? UserMessage::UnlinkLastPathWarning : UserMessage::UnlinkSoleAdminWarning;
        }
        return new \TuurioId\Core\AccountLink\Api\UnlinkQuestion($account, \true, $texts, $backend, $this->formTokens->issue($request, self::PURPOSE, $current->id, self::FORM_SECONDS));
    }
    /**
     * Removes the link after the question.
     *
     * @param ServerRequestInterface $request    The form submission.
     * @param string                 $returnPage The page of this website to come back to.
     *
     * @return ResponseInterface The redirect to the page with the message, or the start of the critical
     *                           operation for an account with backend access.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function unlink(ServerRequestInterface $request, string $returnPage): ResponseInterface
    {
        $site = $this->site->currentSite();
        $target = $site->contains($returnPage) ? $returnPage : $site->homeUrl;
        $outcome = $this->decision($request);
        return $outcome instanceof OperationRequest ? $this->critical->begin($request, $outcome, $target) : $this->responses->withMessage($target, $outcome);
    }
    /**
     * Describes the state the removal of the link of an account with backend access relies on.
     *
     * Part of the handler of {@see CriticalOperation::LinkOrUnlinkBackendAccount}: the link, the account's
     * existence, lock and backend access, and whether another access path remains (ANF-KERN-123,
     * ANF-KERN-423 (2)).
     *
     * @param OperationRequest $request The request with the account.
     *
     * @return string A digest of that state.
     *
     * @phpstan-impure
     */
    public function operationState(OperationRequest $request): string
    {
        $account = self::accountOf(['tuurio-id-account' => $request->payload['account'] ?? '', 'tuurio-id-pool' => $request->payload['pool'] ?? '']);
        if ($account === null) {
            return hash('sha256', '');
        }
        $link = $this->store->findByAccount($account);
        $status = $this->accounts->status($account);
        return hash('sha256', (string) json_encode([$link === null ? null : $link->issuer->value . '|' . $link->subject, $status->exists, $status->locked, $status->backendAccess, $this->writer->hasBackendAccess($account), $this->leavesAccessPath($account)]));
    }
    /**
     * Removes the link of an account with backend access, after the checks of the critical operation.
     *
     * Part of the handler of {@see CriticalOperation::LinkOrUnlinkBackendAccount}. The requester and,
     * after a four-eyes approval, the approver must still be responsible for the account (ANF-KERN-140),
     * and an access path to the backend must remain (ANF-KERN-123).
     *
     * @param OperationRequest $request The request with the account.
     * @param OperationActors  $actors  The requester and, after a four-eyes approval, the approver.
     *
     * @return bool True if the link was removed; false if anything changed.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function executeOperation(OperationRequest $request, OperationActors $actors): bool
    {
        $account = self::accountOf(['tuurio-id-account' => $request->payload['account'] ?? '', 'tuurio-id-pool' => $request->payload['pool'] ?? '']);
        $tuurioAccount = $account === null ? null : $this->store->findByAccount($account);
        if ($account === null || $tuurioAccount === null || !$this->isResponsible($actors->requester, $account) || $actors->approver !== null && !$this->isResponsible($actors->approver, $account)) {
            return \false;
        }
        if ($this->links->isUsableLinkedBackendAccount($account) && !$this->leavesAccessPath($account)) {
            $this->audit->record('tuurio-id.link.remove-refused', $actors->requester, $account, $tuurioAccount, ['reason' => 'no other access path to the backend would remain']);
            return \false;
        }
        $details = [];
        if ($actors->approver !== null) {
            $details = ['approver' => $actors->approver->id, 'approver_pool' => $actors->approver->pool];
        }
        return $this->effects->unlink($actors->requester, $account, $tuurioAccount, $details, $this->accessPathGuard($account));
    }
    /**
     * Returns the check that an access path to the backend remains, asked again under the lock of the
     * access path right before the link goes (ANF-KERN-123).
     *
     * @param AccountRef $account The account whose link would go.
     *
     * @return \Closure(): bool True if the removal may go ahead.
     */
    private function accessPathGuard(AccountRef $account): \Closure
    {
        return fn(): bool => !$this->links->isUsableLinkedBackendAccount($account) || $this->leavesAccessPath($account);
    }
    /**
     * Checks the removal and carries it out, or names the critical operation it needs.
     *
     * @param ServerRequestInterface $request The form submission.
     *
     * @return UserMessage|OperationRequest The message, or the critical operation for an account with
     *                                      backend access (ANF-KERN-422).
     */
    private function decision(ServerRequestInterface $request): UserMessage|OperationRequest
    {
        $fields = [];
        $current = $this->redeemed($request, self::PURPOSE, [self::ACCOUNT_FIELD, self::POOL_FIELD, self::WARNED_FIELD], $fields);
        $account = $current === null ? null : self::accountOf($fields);
        if ($current === null || $account === null) {
            return UserMessage::UnlinkExpired;
        }
        $actor = $current->account;
        if (!$this->isResponsible($actor, $account)) {
            return UserMessage::WaitingNotAllowed;
        }
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount === null) {
            return UserMessage::UnlinkStateChanged;
        }
        if ($this->links->isUsableLinkedBackendAccount($account)) {
            if (!$this->leavesAccessPath($account)) {
                $this->audit->record('tuurio-id.link.remove-refused', $actor, $account, $tuurioAccount, ['reason' => 'no other access path to the backend would remain']);
                return UserMessage::UnlinkRefusedLastPath;
            }
            if (($fields[self::WARNED_FIELD] ?? '') !== '1') {
                return $this->links->soleAdministratorWithout($account) === null ? UserMessage::UnlinkLastPathWarning : UserMessage::UnlinkSoleAdminWarning;
            }
        }
        if ($this->writer->hasBackendAccess($account)) {
            // The summary names the account, so whoever approves or confirms it sees whom it concerns
            // (UC-25 step 4).
            $name = $this->profiles?->profile($account)?->label($account->id) ?? $account->id;
            return new OperationRequest(CriticalOperation::LinkOrUnlinkBackendAccount->value, 'unlink:' . AccountKeys::account($account), ['kind' => self::OPERATION_KIND, 'account' => $account->id, 'pool' => $account->pool], UserMessage::CriticalUnlinkBackendSummary, [$name], $this->areaOfResponsibility($actor, $account));
        }
        return $this->effects->unlink($actor, $account, $tuurioAccount, [], $this->accessPathGuard($account)) ? UserMessage::Unlinked : UserMessage::UnlinkStateChanged;
    }
    /**
     * Issues the protection value for confirming the stored address of an account.
     *
     * @param ServerRequestInterface $request The administrator's request.
     *
     * @return FormToken|null The value, or null without a session.
     *
     * @phpstan-impure
     */
    public function addressForm(ServerRequestInterface $request): ?FormToken
    {
        $current = $this->sessions->current();
        return $current === null ? null : $this->formTokens->issue($request, self::ADDRESS_PURPOSE, $current->id, self::FORM_SECONDS);
    }
    /**
     * Confirms the stored address of an account, ending "address unchecked" and "address
     * reconciliation open" (ANF-KERN-122, ANF-KERN-127).
     *
     * @param ServerRequestInterface $request The form submission with the account.
     *
     * @return UserMessage The message to show.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function confirmAddress(ServerRequestInterface $request): UserMessage
    {
        $fields = [];
        $current = $this->redeemed($request, self::ADDRESS_PURPOSE, [self::ACCOUNT_FIELD, self::POOL_FIELD], $fields);
        $account = $current === null ? null : self::accountOf($fields);
        if ($current === null || $account === null) {
            return UserMessage::UnlinkExpired;
        }
        if (!$this->isResponsible($current->account, $account)) {
            return UserMessage::WaitingNotAllowed;
        }
        $this->states->addressChecked($account);
        $this->audit->record('tuurio-id.address.checked', $current->account, $account, null);
        return UserMessage::AddressConfirmed;
    }
    /**
     * Tells whether an access path to the backend remains without the link of an account.
     *
     * The one definition of ANF-KERN-123: another usable linked account with backend
     * access, or an unlinked usable account with backend access whose address is checked while the own
     * password sign-in is switched on. In an installation of several areas that account must administer
     * the whole installation (ANF-KERN-140, supplement of 14.12.2026). The emergency access does not
     * count.
     *
     * @param AccountRef $without The account whose link would go.
     *
     * @return bool True if a path remains.
     *
     * @phpstan-impure
     */
    public function leavesAccessPath(AccountRef $without): bool
    {
        // In an installation of several areas only an administrator of the whole installation reaches
        // what the installation needs; administrators and editors of one area do not count
        // (ANF-KERN-140, supplement of 14.12.2026). With one area every account with backend access
        // counts, as before.
        $installationOnly = $this->scope()->severalAreas();
        foreach ($this->links->usableLinkedBackendAccounts() as $account) {
            if (!$account->equals($without) && (!$installationOnly || $this->accounts->status($account)->administersInstallation())) {
                return \true;
            }
        }
        if (!$this->core->passwordLoginForUnlinked()) {
            return \false;
        }
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            // The same definition as the sign-in with a password: "address unchecked" and "link pending"
            // both refuse it (SignInPaths::mayUsePassword(), ANF-KERN-402, ANF-KERN-145).
            if ($account->equals($without) || $this->store->findByAccount($account) !== null || $this->states->isUnverified($account) || $this->states->isLinkPending($account)) {
                continue;
            }
            $status = $this->accounts->status($account);
            if ($status->isUsable() && $status->backendAccess && (!$installationOnly || $status->administersInstallation())) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Tells whether only administrators of the whole installation count as a way into the backend.
     *
     * @return bool True in an installation of several areas (ANF-KERN-140, supplement of 14.12.2026):
     *              there losing the administration of the installation is losing the way in, even where
     *              the account keeps the backend of one area (ANF-KERN-123).
     *
     * @phpstan-impure
     */
    public function installationAdministratorsOnly(): bool
    {
        return $this->scope()->severalAreas();
    }
    /**
     * Tells whether an account may remove the link of another.
     *
     * @param AccountRef $actor   The acting account.
     * @param AccountRef $account The account concerned.
     *
     * @return bool True for a usable account with backend access that administers the installation, or
     *              that administers the one area the account is a member of; an account of several
     *              areas is decided about only by administrators of the whole installation
     *              (ANF-KERN-140 (1), supplement of 14.12.2026; {@see AreaScope}).
     *
     * @phpstan-impure
     */
    private function isResponsible(AccountRef $actor, AccountRef $account): bool
    {
        return $this->scope()->decides($actor, $this->accounts->status($actor), $account);
    }
    /**
     * Returns the area through which an administrator is responsible for an account.
     *
     * The critical operation carries this area, so that only administrators of the whole installation
     * and of that area are asked for the four-eyes approval (ANF-KERN-140, ANF-KERN-423). An account
     * of several areas, or of none, gets no area: the operation is then one of the whole installation,
     * which only its administrators ask for and approve
     * ({@see CriticalOperationRegistry::forInstallationAdministrators()}).
     *
     * @param AccountRef $actor   The administrator.
     * @param AccountRef $account The account.
     *
     * @return string|null The area, or null for a matter of the whole installation; the execution
     *                     still checks requester and approver ({@see self::executeOperation()}).
     *
     * @phpstan-impure
     */
    private function areaOfResponsibility(AccountRef $actor, AccountRef $account): ?string
    {
        $areas = $this->scope()->areasOf($account);
        if (count($areas) !== 1) {
            return null;
        }
        return $this->accounts->status($actor)->installationAdmin || $this->scope()->administers($actor, $areas[0]) ? $areas[0] : null;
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
     * Reads the account named by a form.
     *
     * @param array<string, string> $fields The fields.
     *
     * @return AccountRef|null The account, or null if the fields name none.
     */
    private static function accountOf(array $fields): ?AccountRef
    {
        try {
            return new AccountRef($fields[self::ACCOUNT_FIELD] ?? '', $fields[self::POOL_FIELD] ?? '');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Redeems the protection value of a submission.
     *
     * @param ServerRequestInterface $request The submission.
     * @param string                 $purpose The form's purpose.
     * @param list<string>           $names   The fields besides the protection value.
     * @param array<string, string>  $fields  Receives the fields read.
     *
     * @return HostSession|null The current session the value was issued for, or null.
     *
     * @param-out array<string, string> $fields
     */
    private function redeemed(ServerRequestInterface $request, string $purpose, array $names, array &$fields): ?HostSession
    {
        try {
            $fields = FormFields::fromPost($request, array_merge([FormTokens::FIELD], $names), 4096);
        } catch (InvalidInput) {
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return null;
        }
        return $current;
    }
}

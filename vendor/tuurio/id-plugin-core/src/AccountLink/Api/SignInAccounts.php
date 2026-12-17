<?php

/**
 * What the account module does when a sign-in through Tuurio returns: for a Tuurio account without a
 * link, for a linked account in an area it is no member of, and after a session began.
 *
 * Use cases UC-10, UC-11 steps 1 to 4, UC-12 step 8, UC-20, UC-22 step 2. Requirements ANF-KERN-101
 * and ANF-KERN-103 (the address only finds an account; without confirmation nothing is linked),
 * ANF-KERN-104 ((a) to (f) in this order, each leading to the waiting room without a link),
 * ANF-KERN-105 (accounts with backend access never automatically), ANF-KERN-116 (a new account at
 * once, or the waiting room), ANF-KERN-117 (1) (during the initial setup every other sign-in is
 * refused with a neutral message), ANF-KERN-120 (one message and one technical answer for every case
 * that does not create an account at once), ANF-KERN-124 (a raise of rights found at the next
 * sign-in), ANF-KERN-138 (3) and ANF-KERN-141 (2), (3) (search and checks within the pool of the
 * sign-in), ANF-KERN-139 (admission to an area), ANF-KERN-207 and ANF-KERN-125 to ANF-KERN-128 (address
 * after each sign-in and check).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AccountCreator;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkWriter;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AccountNames;
use TuurioId\Core\Binding\Api\AreaMembership;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\PoolAreaSharing;
use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\DividedInstallation;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Decides, for the sign-in, between a new account, a confirmation link and the waiting room.
 *
 * {@see \TuurioId\Core\Session\Api\SignIn} calls {@see self::forUnlinked()} when the Tuurio account has
 * no link in the pool, {@see self::admission()} before it begins a session for a linked account, and
 * {@see self::afterSession()} once the session began; {@see \TuurioId\Core\Session\Api\WebsiteSessions}
 * calls {@see self::afterSession()} after a check renewed a session.
 *
 * Example:
 *
 * ```php
 * $decision = $accounts->forUnlinked($verified, $request);
 * ```
 */
final class SignInAccounts
{
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param AccountLinks        $links       The lookup of links.
     * @param AccountDirectory    $accounts    The website's accounts.
     * @param SiteAreas           $areas       The areas.
     * @param AreaMembership      $membership  Membership in the areas.
     * @param AccountSettings     $settings    The account settings.
     * @param AddressStates       $states      The address states.
     * @param WaitingRoom         $waitingRoom The waiting room.
     * @param ConfirmationLinks   $confirm     Confirmation links.
     * @param AccountCreator      $creator     Creates accounts.
     * @param LinkWriter          $writer      Stores a link after the final checks.
     * @param EmailReconciliation $email       Address after the sign-in.
     * @param AdministratorMail   $administrators E-mails to the administrators.
     * @param AuditTrail          $audit       The log of events.
     * @param AccountNames|null   $names       The naming of accounts, where the binding offers it.
     * @param FormRegistrations|null $formRegistrations Keeps sign-ins for the registration forms of other
     *                                                  extensions (ANF-KERN-144); null keeps every new
     *                                                  account with the core.
     */
    public function __construct(private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AccountDirectory $accounts, private readonly SiteAreas $areas, private readonly AreaMembership $membership, private readonly \TuurioId\Core\AccountLink\Api\AccountSettings $settings, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly \TuurioId\Core\AccountLink\Api\WaitingRoom $waitingRoom, private readonly \TuurioId\Core\AccountLink\Api\ConfirmationLinks $confirm, private readonly AccountCreator $creator, private readonly LinkWriter $writer, private readonly \TuurioId\Core\AccountLink\Api\EmailReconciliation $email, private readonly \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators, private readonly AuditTrail $audit, private readonly ?AccountNames $names = null, private readonly ?\TuurioId\Core\AccountLink\Api\FormRegistrations $formRegistrations = null, private readonly ?\TuurioId\Core\AccountLink\Api\TenantIdentity $tenants = null)
    {
    }
    /**
     * Handles a sign-in whose Tuurio account has no link in the pool of the sign-in.
     *
     * Before a confirmation link the conditions of ANF-KERN-104 are checked in their order, and the
     * first that holds is the reason in the log: (a) automatic linking off, (b) the account already
     * linked, (c) backend access, (d) address unchecked, (e) several accounts with the address, (f) no
     * address or the e-mail fails. (b) to (d) concern the one account a link would reach; without an
     * address from Tuurio, or with several accounts, there is no such account, so only (a) comes before
     * them (the requirement names a single website account for (b) to (d)).
     *
     * @param VerifiedSignIn         $verified The completed flow.
     * @param ServerRequestInterface $request  The return request, for the browser of a confirmation link.
     *
     * @return SignInDecision A new account to sign in, or the message to show.
     *
     * @throws \RuntimeException If the store or the host fails; then nothing is linked.
     */
    public function forUnlinked(VerifiedSignIn $verified, ServerRequestInterface $request): \TuurioId\Core\AccountLink\Api\SignInDecision
    {
        $identity = $verified->identity;
        $tuurioAccount = $identity->tuurioAccount;
        $pool = $verified->context->pool;
        $area = $this->areaOf($verified->context->site);
        if ($this->links->isInitialSetup()) {
            $this->audit->record('tuurio-id.link.refused', null, null, $tuurioAccount, ['reason' => 'initial setup: no administrator linked yet', 'pool' => $pool]);
            return \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::SignInNotPossible);
        }
        $email = $identity->emailVerified ? $identity->email : null;
        $autoLink = $this->settings->autoLink($area);
        if ($email === null) {
            return $this->wait($verified, null, $area, $autoLink ? \TuurioId\Core\AccountLink\Api\WaitingReason::NoAddress : \TuurioId\Core\AccountLink\Api\WaitingReason::AutoLinkOff);
        }
        $matches = $this->accounts->findByEmail($email, $pool);
        if ($matches === []) {
            $entry = self::entryOf($verified);
            if ($entry !== null && !$this->settings->newAccountsAllowed($entry)) {
                // The other extension behind the entry point opens no new accounts; the shop decides
                // about new customers (ANF-WP-502 (i)).
                $this->audit->record('tuurio-id.link.refused', null, null, $tuurioAccount, ['reason' => 'the entry point opens no new accounts', 'pool' => $pool, 'entry' => $entry]);
                return \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::NoNewAccountsHere);
            }
            if ($entry !== null && $this->formRegistrations !== null && $this->settings->createdByExtension($entry)) {
                // The other extension creates the account from its form; the sign-in waits for it
                // (UC-10 step 5c, ANF-KERN-144).
                return $this->formRegistrations->begin($verified, $area, $entry, $email, $request) ? \TuurioId\Core\AccountLink\Api\SignInDecision::continueInForm() : \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::SignInFailed);
            }
            return $this->newAccount($verified, $email, $area, $request);
        }
        $account = count($matches) === 1 ? $matches[0] : null;
        $reason = match (\true) {
            !$autoLink => \TuurioId\Core\AccountLink\Api\WaitingReason::AutoLinkOff,
            $account === null => \TuurioId\Core\AccountLink\Api\WaitingReason::SeveralAccounts,
            $this->links->tuurioAccountFor($account) !== null => \TuurioId\Core\AccountLink\Api\WaitingReason::AlreadyLinked,
            $this->writer->hasBackendAccess($account) => \TuurioId\Core\AccountLink\Api\WaitingReason::BackendAccess,
            $this->states->isUnverified($account) => \TuurioId\Core\AccountLink\Api\WaitingReason::AddressUnverified,
            // An account a form registration left pending waits for the administrators; it never links
            // itself through the confirmation of the mailbox (ANF-KERN-145, UC-11).
            $this->states->isLinkPending($account) => \TuurioId\Core\AccountLink\Api\WaitingReason::FormRegistration,
            default => null,
        };
        if ($reason !== null) {
            return $this->wait($verified, $email, $area, $reason, $account);
        }
        if (!$this->confirm->send($account, $tuurioAccount, $email, $area, $request)) {
            return $this->wait($verified, $email, $area, \TuurioId\Core\AccountLink\Api\WaitingReason::NoAddress);
        }
        return \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::AccessUnderReview);
    }
    /**
     * Checks, before a session begins for a linked account, that the account may use the area.
     *
     * @param AccountRef     $account  The linked account.
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return UserMessage|null Null if a session may begin; otherwise the message to show.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function admission(AccountRef $account, VerifiedSignIn $verified): ?UserMessage
    {
        $area = $this->areaOf($verified->context->site);
        // Where the answer differs by pool, the pool of the account decides (ANF-KERN-738).
        $shared = $this->areas instanceof PoolAreaSharing ? $this->areas->accountsSharedIn($account->pool) : $this->areas->accountsShared();
        if (!\TuurioId\Core\AccountLink\Api\AdministratorMail::severalAreas($this->areas) || !$shared || $this->accounts->status($account)->installationAdmin || $this->membership->isMember($account, $area)) {
            return null;
        }
        $entry = self::entryOf($verified);
        $role = $this->settings->defaultRole($area, $account->pool, $entry);
        $case = AccountCreator::defaultRoleCase($area, $account->pool, $this->settings->defaultRoleSetting($area, $account->pool, $entry));
        if (!$this->settings->autoCreate($area, $entry) || $role === null) {
            return $this->wait($verified, $verified->identity->emailVerified ? $verified->identity->email : null, $area, \TuurioId\Core\AccountLink\Api\WaitingReason::NotMember)->message;
        }
        $admitted = $this->membership->admit($account, $area, $role);
        if ($admitted === AreaMembership::ADMITTED) {
            $this->audit->record('tuurio-id.area.admitted', null, $account, $verified->identity->tuurioAccount, ['area' => $area, 'role' => $role]);
            // The default role gives no backend access (any more): the case of the e-mail ends.
            $this->administrators->endCase($case);
            return null;
        }
        if ($admitted === AreaMembership::ROLE_GIVES_BACKEND_ACCESS) {
            $this->audit->record('tuurio-id.area.admission-refused', null, $account, $verified->identity->tuurioAccount, ['area' => $area, 'reason' => 'default role of the area gives backend access']);
            // One e-mail per case: the role of the area, not every refused attempt (ANF-KERN-116).
            $this->creator->mailDefaultRole($case, $area, $account->pool, $role, $verified->context->site->homeUrl);
        }
        return UserMessage::AccessUnderReview;
    }
    /**
     * Reconciles the account after a session began or was renewed by a check.
     *
     * An account that still carries the default name gets the name Tuurio named for this sign-in
     * (ANF-KERN-143); a name someone changed stays, and a failure of the naming never fails the
     * sign-in.
     *
     * @param AccountRef     $account  The linked account.
     * @param VerifiedSignIn $verified The completed flow.
     */
    public function afterSession(AccountRef $account, VerifiedSignIn $verified): void
    {
        // Preserve the evidence of a tenant conflict before the link is updated (ANF-KERN-747 (4)).
        $claims = $this->tenants?->beforeReconciliation($account, $verified->identity) ?? $verified->identity;
        $this->email->reconcile($account, $claims);
        $name = $verified->identity->name;
        if ($name === null || $this->names === null) {
            return;
        }
        try {
            if ($this->names->replaceDefaultName($account, AccountCreator::DISPLAY_NAME, $name)) {
                $this->audit->record('tuurio-id.account.named', null, $account, $verified->identity->tuurioAccount);
            }
        } catch (\RuntimeException) {
            // The name is only shown; the session stands without it (ANF-KERN-143).
        }
    }
    /**
     * Creates a new account, or falls back to the waiting room or to a confirmation link.
     *
     * @param VerifiedSignIn         $verified The completed flow.
     * @param string                 $email    The verified address.
     * @param string                 $area     The area.
     * @param ServerRequestInterface $request  The return request.
     *
     * @return SignInDecision The decision.
     */
    private function newAccount(VerifiedSignIn $verified, string $email, string $area, ServerRequestInterface $request): \TuurioId\Core\AccountLink\Api\SignInDecision
    {
        $entry = self::entryOf($verified);
        if (!$this->settings->autoCreate($area, $entry)) {
            return $this->wait($verified, $email, $area, \TuurioId\Core\AccountLink\Api\WaitingReason::AutoCreateOff);
        }
        $result = $this->creator->create($verified->identity->tuurioAccount, $email, $verified->context->pool, $area, null, LinkWriter::WAY_NEW_ACCOUNT, $verified->identity->name, $entry, $verified->identity);
        if ($result instanceof AccountRef) {
            return \TuurioId\Core\AccountLink\Api\SignInDecision::session($result);
        }
        if ($result instanceof \TuurioId\Core\AccountLink\Api\WaitingReason) {
            return $this->wait($verified, $email, $area, $result);
        }
        if ($result === AccountCreator::ADDRESS_TAKEN && $this->accounts->findByEmail($email, $verified->context->pool) !== []) {
            // An account with the address arose meanwhile (UC-10 F6): UC-11 applies.
            return $this->forUnlinked($verified, $request);
        }
        if ($result === AccountCreator::SIGNED_OUT || $result === AccountCreator::EXPIRED) {
            return \TuurioId\Core\AccountLink\Api\SignInDecision::message($result === AccountCreator::SIGNED_OUT ? UserMessage::SignInJustSignedOut : UserMessage::SignInExpired);
        }
        return \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::SignInFailed);
    }
    /**
     * Puts the sign-in into the waiting room and answers with the one message.
     *
     * @param VerifiedSignIn $verified The completed flow.
     * @param string|null    $email    The verified address.
     * @param string         $area     The area.
     * @param WaitingReason  $reason   Why it waits.
     * @param AccountRef|null $account The website account the address belongs to, or null; the
     *                                 e-mail about a sign-in for an account with backend access
     *                                 names it.
     *
     * @return SignInDecision The message {@see UserMessage::AccessUnderReview}.
     */
    private function wait(VerifiedSignIn $verified, ?string $email, string $area, \TuurioId\Core\AccountLink\Api\WaitingReason $reason, ?AccountRef $account = null): \TuurioId\Core\AccountLink\Api\SignInDecision
    {
        $this->waitingRoom->enter($verified->identity->tuurioAccount, $email, $verified->context->pool, $area, $reason, self::entryOf($verified), $reason === \TuurioId\Core\AccountLink\Api\WaitingReason::BackendAccess ? $account : null);
        return \TuurioId\Core\AccountLink\Api\SignInDecision::message(UserMessage::AccessUnderReview);
    }
    /**
     * Returns the entry point the sign-in began at.
     *
     * Use case UC-10 step 5 (ANF-KERN-144): the core stored it with the flow at the start; a value that
     * is not of the form of an identifier counts as none, so the area's settings apply.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return string|null The entry point's identifier, or null.
     */
    private static function entryOf(VerifiedSignIn $verified): ?string
    {
        $entry = $verified->context->values[EntryPointInfo::FLOW_VALUE] ?? null;
        return is_string($entry) && preg_match(EntryPointInfo::ID_PATTERN, $entry) === 1 ? $entry : null;
    }
    /**
     * Finds the area whose addresses include the address the flow began on.
     *
     * @param SiteAddress $site The address recorded with the flow.
     *
     * @return string The area's identifier; the current area if no area names the address.
     */
    private function areaOf(SiteAddress $site): string
    {
        try {
            $areas = $this->areas->areas();
        } catch (InvalidInput $unavailable) {
            // A missing main address prevents registration. An already verified return on a
            // working area still belongs to that exact area, never to a replacement main area.
            if ($this->areas instanceof DividedInstallation && $this->areas instanceof \IteratorAggregate && $this->areas->dividedIntoAreas()) {
                $current = $this->areas->currentArea();
                $active = iterator_to_array(SiteArea::active($this->areas));
                if (isset($active[$current])) {
                    foreach ($active[$current]() as $base) {
                        try {
                            // Apply the same host normalisation as on the verified return.
                            $configured = new SiteAddress($base, $site->homeUrl, $site->signInPageUrl, $site->callbackUrl, $site->postLogoutUrl, $site->backChannelLogoutUrl);
                        } catch (InvalidInput) {
                            continue;
                        }
                        if ($configured->baseUrl === $site->baseUrl && $current === $this->areas->currentArea()) {
                            return $current;
                        }
                    }
                }
            }
            throw $unavailable;
        }
        foreach ($areas as $area) {
            foreach ($area->addresses as $address) {
                if ($address->baseUrl === $site->baseUrl) {
                    return $area->area;
                }
            }
        }
        return $this->areas->currentArea();
    }
}

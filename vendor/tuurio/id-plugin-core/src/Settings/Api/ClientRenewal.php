<?php

/**
 * Changing a connected website to a new client of the same tenant over the guided way.
 *
 * Use case UC-01 error F8, steps 3 and 4. Requirement ANF-KERN-749 with ANF-KERN-602 (a) to (j),
 * ANF-KERN-615, ANF-KERN-142, ANF-KERN-136 and ANF-KERN-207; residual risks GR-23 and GR-24.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\TenantIdentity;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\ClientSecretProtection;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SignInBlock;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\CredentialProbe;
use TuurioId\Core\Oidc\Api\CredentialProbeResult;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\FlowRestart;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Session\Api\HeldClientReturn;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Session\Api\WebsiteSessions;
use TuurioId\Core\Settings\Internal\AccessDataTakeover;
use TuurioId\Core\Settings\Internal\ClientChange;
use TuurioId\Core\Settings\Internal\GuidedRun;
use TuurioId\Core\Settings\Internal\GuidedRunCloser;
use TuurioId\Core\Settings\Internal\HeldSecret;
use TuurioId\Core\Settings\Internal\ProvisioningApi;
use TuurioId\Core\Settings\Internal\SetupWrites;
use TuurioId\Core\Settings\Internal\TakeoverResult;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The part of the guided way that only a change to a new client has.
 *
 * {@see GuidedSetup} runs the change like a first setup — one run, the same forms, the same lock of
 * the steps — and hands over at four points: whether the way is offered, the comparison right after
 * the approval at Tuurio, the new client after it was created, and the return of the probe sign-in
 * ({@see HeldClientReturn}). How a change goes:
 *
 * 1. Start: the run records what it rests on ({@see ClientChange}).
 * 2. Approval: tenant domain and identifier of the tenant Tuurio reports are compared with the
 *    stored ones before Tuurio creates anything; a difference ends the run and the provisioning
 *    session (ANF-KERN-749 (b)).
 * 3. Creation: the identifier in Tuurio's answer is compared again; the secret is protected and held
 *    in the run only, and Tuurio is asked whether the new access data hold. The page then shows the
 *    probe step, whose button begins the probe sign-in through the new client as a navigation of the
 *    browser (ANF-KERN-749 (b), (d)).
 * 4. Return of the probe sign-in, redeemed once: it passes if the ID token passes every check of a
 *    sign-in and names the identifier of the tenant and the account at Tuurio of the acting
 *    administrator's link. Only then the access data are taken over, in one guarded write that
 *    compares the basis of the change under its lock and opens the task about the previous client;
 *    the administrator's session goes on as the one of the probe sign-in (ANF-KERN-749 (c), (e), (f)).
 *
 * Every end without a takeover leaves the website at the previous client; after the new client was
 * created, its client ID is kept with the outcome, so that it can be deleted at Tuurio. The new access
 * data are never sent to the browser, the log or a report (ANF-KERN-749 criterion 13).
 *
 * Example of the wiring, by the system binding:
 *
 * ```php
 * $renewal = new ClientRenewal($settings, $writer, $provider, $protection, $accounts, $sessions,
 *     $websiteSessions, $tenants, $store, $site, $http, $responses, $clock, $random, $logger);
 * $guided = new GuidedSetup(..., $tenants, $renewal);
 * $signIn = new SignIn(..., heldClient: $renewal);
 * ```
 */
final class ClientRenewal implements HeldClientReturn
{
    /**
     * Store key of the outcome of the last change.
     */
    public const OUTCOME_KEY = 'tuurio-id:setup:new-client:outcome';
    /**
     * How long the outcome is kept for the page: one day.
     */
    public const OUTCOME_SECONDS = 86400;
    /**
     * Prefix of the value that marks a run as taken by the return of its probe sign-in.
     */
    private const TAKEN_PREFIX = 'taken:';
    /**
     * How long such a mark holds at most.
     */
    private const TAKEN_SECONDS = 120;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Takes over access data and checks them.
     */
    private readonly AccessDataTakeover $takeover;
    /**
     * Ends provisioning sessions.
     */
    private readonly GuidedRunCloser $closer;
    /**
     * Creates the change.
     *
     * @param CoreSettings           $settings        The settings.
     * @param SettingsWriter         $writer          The one write path of the settings.
     * @param ProviderDirectory      $provider        Discovery and keys of the tenant domain.
     * @param ClientSecretProtection $protection      The binding's protection of the client secret.
     * @param AccountDirectory       $accounts        The website's accounts.
     * @param HostSessions           $sessions        The host's sessions.
     * @param WebsiteSessions        $websiteSessions Replaces the administrator's session.
     * @param TenantIdentity         $tenants         The links of the accounts and their tenant.
     * @param ShortLivedStore        $store           Holds the run, the flows and the outcome.
     * @param SiteContext            $site            The website and the current request.
     * @param HttpServices           $http            The binding's HTTP client and factories.
     * @param CoreResponses          $responses       Builder of redirects.
     * @param Clock                  $clock           The clock.
     * @param RandomSource           $random          Source of identifiers.
     * @param LoggerInterface        $logger          The log.
     * @param SignInBlock|null       $block           The binding's block of the sign-in, which holds
     *                                                for the probe sign-in as for every sign-in.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly ProviderDirectory $provider, private readonly ClientSecretProtection $protection, AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly WebsiteSessions $websiteSessions, private readonly TenantIdentity $tenants, private readonly ShortLivedStore $store, private readonly SiteContext $site, private readonly HttpServices $http, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly RandomSource $random, LoggerInterface $logger, private readonly ?SignInBlock $block = null)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->closer = new GuidedRunCloser($store, new ProvisioningApi($http), $clock, $this->logger);
        $this->takeover = new AccessDataTakeover(new SetupWrites($writer, $settings, $store, $random), $provider, $accounts, $store, $clock, $this->logger);
    }
    /**
     * Tells why the change is not offered to an account.
     *
     * ANF-KERN-749 (a): the identifier of the tenant is kept, the account's own link carries the same
     * identifier, and the binding can protect a client secret. Whether the account administers the
     * installation, the consent and the number of addresses decide the guided way as for a first setup.
     *
     * @param AccountRef $account The acting account.
     *
     * @return UserMessage|null The reason the page names, or null if the change is offered.
     *
     * @throws \RuntimeException If the settings or the store fail.
     */
    public function refusal(AccountRef $account): ?UserMessage
    {
        $tenantId = \TuurioId\Core\Settings\Api\CoreSettings::tenantIdIn($this->settings->snapshot());
        if ($tenantId === null) {
            return UserMessage::ClientRenewalNoTenantId;
        }
        $link = $this->tenants->linkOf($account);
        if ($link === null || $link['tenantId'] === null || !hash_equals($tenantId, $link['tenantId'])) {
            return UserMessage::ClientRenewalNotLinked;
        }
        return $this->protection->canProtect() ? null : UserMessage::ClientRenewalNoProtection;
    }
    /**
     * Records what a change that starts now rests on.
     *
     * @param AccountRef $account The acting account.
     * @param string     $target  The setup page the change goes on at.
     *
     * @return ClientChange|null The record, or null if the change is not offered to the account.
     *
     * @throws \RuntimeException If the settings or the store fail.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function basis(AccountRef $account, string $target): ?ClientChange
    {
        $link = $this->refusal($account) === null ? $this->tenants->linkOf($account) : null;
        if ($link === null) {
            return null;
        }
        return ClientChange::begin($this->settings->snapshot(), $account, $link['subject'], $target);
    }
    /**
     * Removes the outcome of an earlier change when a new one is accepted.
     *
     * Only once the start is accepted, under the lock of the steps: a start refused because a run is
     * open must leave that run's outcome, which names the client to delete (ANF-KERN-749 (e)).
     *
     * @throws \RuntimeException If the store fails.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function forgetOutcome(): void
    {
        $this->store->delete(self::OUTCOME_KEY);
    }
    /**
     * Compares, right after the approval at Tuurio, what Tuurio reports with what the change rests on.
     *
     * ANF-KERN-749 (b): before Tuurio creates anything. A difference ends the run, if it is still the
     * stored one, and its provisioning session.
     *
     * @param GuidedRun $run     The approved run, as stored.
     * @param string    $encoded The run as stored.
     *
     * @return ResponseInterface|null The redirect with the message that names both values, or null if
     *                                both are the same.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function afterApproval(GuidedRun $run, string $encoded): ?ResponseInterface
    {
        $change = $run->change;
        if ($change === null) {
            return null;
        }
        $outcome = match (\true) {
            $run->issuer !== $change->issuer => new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalOtherDomain, $change->issuer, (string) $run->issuer),
            $run->tenantId === null || !hash_equals($change->tenantId, $run->tenantId) => new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalOtherTenant, $change->tenantId, $run->tenantId),
            default => null,
        };
        if ($outcome === null) {
            return null;
        }
        if ($this->takeIfCurrent($encoded)) {
            $this->closer->end($encoded, 'other tenant');
        }
        return $this->ended($change, $outcome, $outcome->message === UserMessage::ClientRenewalOtherDomain ? 'other tenant domain after the approval' : 'other identifier of the tenant after the approval');
    }
    /**
     * Holds the created client back, asks Tuurio whether its access data hold and leads to the probe
     * step.
     *
     * ANF-KERN-749 (b), (d): the identifier in Tuurio's answer is compared once more; the secret is
     * protected at once and kept only in the run. The provisioning session ends: nothing more is
     * needed of it.
     *
     * @param array<array-key, mixed>                                                      $result  Tuurio's answer.
     * @param array{clientId: string, secret: string, registration: array<string, mixed>} $created The client read from it.
     * @param GuidedRun                                                                    $run     The run.
     * @param string                                                                       $encoded The run as stored.
     *
     * @return ResponseInterface The redirect to the page, which shows the probe step, or with a message.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function hold(
        #[\SensitiveParameter]
        array $result,
        #[\SensitiveParameter]
        array $created,
        GuidedRun $run,
        string $encoded
    ): ResponseInterface
    {
        $change = $run->change ?? throw new \LogicException('A run without a change holds no client back');
        $tenant = $result['tenant'] ?? null;
        $tenantId = is_array($tenant) && is_string($tenant['tenantId'] ?? null) ? $tenant['tenantId'] : null;
        if ($tenantId === null || !hash_equals($change->tenantId, $tenantId)) {
            return $this->endHeld($change, $encoded, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalCreatedOtherTenant, $change->tenantId, $tenantId, $created['clientId']), 'other identifier of the tenant after the creation');
        }
        if (!$this->protection->canProtect()) {
            return $this->endHeld($change, $encoded, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNoProtection, null, null, $created['clientId']), 'no key to protect the client secret');
        }
        $protected = $this->protection->protect($created['secret']);
        $connection = new \TuurioId\Core\Settings\Api\Connection(Issuer::fromString($change->issuer), $created['clientId']);
        $check = (new CredentialProbe($this->provider, $this->http, new HeldSecret($this->protection, $protected), $this->random, $this->logger))->probe($connection, $this->site->currentSite()->callbackUrl);
        if ($check->outcome === CredentialProbeResult::SECRET_UNREADABLE || $check->outcome === CredentialProbeResult::NO_SECRET) {
            // The held secret cannot be read back: the change ends as without a key (ANF-KERN-431).
            return $this->endHeld($change, $encoded, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNoProtection, null, null, $created['clientId']), 'the held client secret cannot be read back');
        }
        if ($check->outcome !== CredentialProbeResult::ACCEPTED) {
            return $this->endHeld($change, $encoded, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalRejected, null, null, $created['clientId']), 'Tuurio does not accept the new access data: ' . $check->outcome);
        }
        $this->closer->end($encoded, 'created');
        $held = $run->withChange($change->holding($created['clientId'], $protected, $created['registration']));
        if (!$this->store->replace(GuidedRun::KEY, $encoded, $held->encode(), GuidedRun::SECONDS)) {
            return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNotTaken, null, null, $created['clientId']), 'the run was replaced meanwhile');
        }
        // Kept now, so that a probe sign-in that never begins still names the client to delete once the
        // run has expired (ANF-KERN-749 (e)).
        $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeMissing, null, null, $created['clientId']));
        // The probe sign-in begins with the administrator's own click on the page of the probe step, as
        // a navigation of the browser: an answer to a request the page sends by itself cannot lead the
        // browser to Tuurio.
        return $this->responses->redirect($change->target);
    }
    /**
     * Begins the probe sign-in through the held client, again if one began already.
     *
     * ANF-KERN-749 (d), (e): the flow runs with the held access data and the keys of the stored tenant
     * domain; its `state` is kept in the run, so that its return reaches this class. A probe sign-in
     * that began before cannot be completed any more: the run keeps only the newest `state`.
     *
     * @param GuidedRun              $run     The run with the held client.
     * @param string                 $encoded The run as stored.
     * @param ServerRequestInterface $browser The request of the administrator's browser.
     *
     * @return ResponseInterface The redirect to Tuurio, or to the setup page with a message.
     *
     * @throws \RuntimeException If the store fails.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function probe(GuidedRun $run, string $encoded, ServerRequestInterface $browser): ResponseInterface
    {
        $change = $run->change ?? throw new \LogicException('A run without a change has no probe sign-in');
        $newClientId = (string) $change->newClientId;
        try {
            $start = $this->flows(new HeldSecret($this->protection, (string) $change->protectedSecret))->start(new \TuurioId\Core\Settings\Api\Connection(Issuer::fromString($change->issuer), $newClientId), new FlowRequest(FlowPurpose::ClientProbe, $this->site->currentSite(), $change->target, $this->site->accountPool(), null, $this->site->pageLanguage()), $browser);
        } catch (OidcFailure $failure) {
            return $this->endHeld($change, $encoded, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, null, null, $newClientId), 'probe sign-in did not begin: ' . $failure->getMessage());
        }
        $state = self::stateOf($start->authorizationUrl);
        $next = $state === null ? null : $run->withChange($change->probing($state));
        if ($next === null || !$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
            return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNotTaken, null, null, $newClientId), 'the run was replaced meanwhile');
        }
        // Kept now, so that a probe sign-in that never returns still names the client to delete once
        // the run has expired (ANF-KERN-749 (e)).
        $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeMissing, null, null, $newClientId));
        $this->logger->info('tuurio-id.setup.new-client-probe-started', ['client_id' => $newClientId, 'account' => $change->account, 'pool' => $change->pool, 'at' => $this->now()]);
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Tells whether a return is the probe sign-in of the open change.
     *
     * @param ServerRequestInterface $request The return request.
     *
     * @return bool True only for the `state` the open change keeps.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function owns(ServerRequestInterface $request): bool
    {
        $state = self::stateIn($request->getUri()->getQuery());
        $stored = $state === null ? null : $this->store->get(GuidedRun::KEY);
        $probe = $stored === null ? null : GuidedRun::decode($stored)?->change?->probeState;
        return $state !== null && $probe !== null && hash_equals($probe, $state);
    }
    /**
     * Completes the probe sign-in and, if it passed, takes the new access data over.
     *
     * ANF-KERN-749 (c), (e), (f): the run is taken once; the flow is redeemed once with the held access
     * data; the ID token must name the identifier of the tenant of the run and of the acting
     * administrator's account link as it is stored now, and the account at Tuurio of that link, and the browser's session must be that administrator's. The
     * takeover compares the basis under its lock and writes the task about the previous client in
     * the same write; then the administrator's session is replaced. If that fails, the session is
     * checked at its next request, because the access data changed (ANF-KERN-207 (6)).
     *
     * @param ServerRequestInterface $request The return request.
     *
     * @return ResponseInterface The redirect to the setup page with the message.
     */
    public function complete(ServerRequestInterface $request): ResponseInterface
    {
        $home = $this->site->currentSite()->homeUrl;
        try {
            $stored = $this->store->get(GuidedRun::KEY);
            $run = $stored === null ? null : GuidedRun::decode($stored);
            $change = $run?->change;
            $state = self::stateIn($request->getUri()->getQuery());
            if ($stored === null || $run === null || $change === null || $change->newClientId === null || $change->protectedSecret === null || $change->probeState === null || $state === null || !hash_equals($change->probeState, $state) || !$this->takeIfCurrent($stored)) {
                return $this->responses->withMessage($home, UserMessage::GuidedExpired);
            }
        } catch (\Throwable) {
            return $this->responses->withMessage($home, UserMessage::GuidedExpired);
        }
        $newClientId = $change->newClientId;
        $logContext = ['account' => $change->account, 'pool' => $change->pool];
        $secret = new HeldSecret($this->protection, $change->protectedSecret);
        try {
            $issuer = Issuer::fromString($change->issuer);
            try {
                $verified = $this->flows($secret)->complete(new \TuurioId\Core\Settings\Api\Connection($issuer, $newClientId), $request);
            } catch (FlowRestart $restart) {
                // Tuurio refused `profile` for the new client: the probe sign-in begins once more without it.
                $state = self::stateOf($restart->start->authorizationUrl);
                if ($state !== null && $this->store->add(GuidedRun::KEY, $run->withChange($change->probing($state))->encode(), GuidedRun::SECONDS)) {
                    return $this->responses->redirect($restart->start->authorizationUrl, [$restart->start->bindingCookie]);
                }
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, null, null, $newClientId), 'probe sign-in could not begin once more');
            } catch (OidcFailure $failure) {
                // An unreadable held secret ends the change as without a key; no plain fallback.
                return $secret->failed() ? $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNoProtection, null, null, $newClientId), 'the held client secret cannot be read back') : $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, null, null, $newClientId), 'probe sign-in failed: ' . $failure->getMessage());
            }
            $identity = $verified->identity;
            $current = $this->sessions->current();
            $account = $current?->account;
            $link = $account === null ? null : $this->tenants->linkOf($account);
            if ($verified->context->purpose !== FlowPurpose::ClientProbe || $current === null || $account === null || !$change->actedBy($account) || $link === null || !hash_equals($change->tuurioSubject, $link['subject'])) {
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, null, null, $newClientId), 'probe sign-in returned to another session of the website');
            }
            if (!hash_equals($change->tuurioSubject, $identity->tuurioAccount->subject)) {
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, $change->tuurioSubject, $identity->tuurioAccount->subject, $newClientId), 'probe sign-in with another account at Tuurio');
            }
            if ($identity->tenantId === null || !hash_equals($change->tenantId, $identity->tenantId)) {
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, $change->tenantId, $identity->tenantId, $newClientId), 'probe sign-in names another identifier of the tenant');
            }
            // The identifier must also be the one of the acting administrator's stored account link, read
            // now: a link that names another tenant meanwhile does not prove this one (ANF-KERN-749 (e)).
            $linked = $link['tenantId'] ?? null;
            if ($linked === null || !hash_equals($linked, $identity->tenantId)) {
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalProbeFailed, $linked, $identity->tenantId, $newClientId), 'the account link names another identifier of the tenant');
            }
            $setupId = bin2hex($this->random->bytes(16));
            $marks = new LogoutMarks($this->store);
            $valid = function () use ($current, $identity, $verified, $marks): bool {
                try {
                    return $this->sessions->current()?->id === $current->id && !$marks->covers($identity->tuurioAccount, $identity->sessionId, $identity->issuedAt) && !$marks->covers($identity->tuurioAccount, null, $verified->context->startedAt) && !$marks->tooOldToBegin($identity->issuedAt, $this->clock->now());
                } catch (\Throwable) {
                    // A failure after the write must still reach the guarded undo (ANF-KERN-142).
                    return \false;
                }
            };
            $result = $this->takeover->store($account, $issuer, $newClientId, $change->protectedSecret, $setupId, $change->registration, $before, $change, $valid);
            if ($result !== TakeoverResult::Stored) {
                return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome($result === TakeoverResult::Changed ? UserMessage::ClientRenewalChanged : UserMessage::ClientRenewalNotTaken, null, null, $newClientId), 'takeover refused: ' . $result->name);
            }
        } catch (\Throwable $unexpected) {
            return $this->ended($change, new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalNotTaken, null, null, $newClientId), 'unexpected failure: ' . $unexpected::class);
        }
        $this->logger->info('tuurio-id.setup.access-data-stored', ['issuer' => $issuer->value, 'client_id' => $newClientId, 'previous_client_id' => $change->clientId, 'first' => \false, 'way' => 'new-client', 'at' => $this->now()] + $logContext);
        // Another administrator may store other access data right after the takeover. The session is
        // replaced only while the takeover's access data are the stored ones, and it carries their
        // identifier, never one read later: the probe sign-in proved the new client, nothing else.
        try {
            $current = $this->settings->setupId() === $setupId;
        } catch (\RuntimeException) {
            $current = \false;
        }
        if (!$current) {
            $this->logger->warning('tuurio-id.setup.new-client-session-not-replaced', ['reason' => 'other access data stored meanwhile', 'at' => $this->now()] + $logContext);
            $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalChanged, null, null, $newClientId));
            return $this->responses->withMessage($change->target, UserMessage::ClientRenewalChanged);
        }
        $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalDone, null, null, $newClientId, $change->clientId));
        try {
            $this->websiteSessions->replaceWith($account, $identity, $setupId);
        } catch (\Throwable $unexpected) {
            $this->logger->warning('tuurio-id.setup.new-client-session-not-replaced', ['reason' => $unexpected::class, 'at' => $this->now()] + $logContext);
        }
        try {
            $this->takeover->checkNew($issuer, $issuer, $setupId, $account, $logContext);
        } catch (\RuntimeException $unexpected) {
            $this->logger->warning('tuurio-id.setup.check-failed', ['reason' => $unexpected::class, 'at' => $this->now()] + $logContext);
        }
        return $this->responses->withMessage($change->target, UserMessage::ClientRenewalDone);
    }
    /**
     * Notes that the creation of a new client may have happened although its answer did not arrive.
     *
     * ANF-KERN-749 (g): nothing is taken over; the outcome points to the list of clients at Tuurio.
     *
     * @param GuidedRun $run The run whose creation failed.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function unclear(GuidedRun $run): void
    {
        if ($run->change !== null && $run->session !== null) {
            $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalUnclear));
        }
    }
    /**
     * Notes that a change was cancelled after Tuurio created the new client.
     *
     * ANF-KERN-749 (f): the outcome names the new client to delete at Tuurio, as after a failed probe.
     *
     * @param GuidedRun $run The run that was cancelled.
     *
     * @return bool True if the run had created a new client.
     *
     * @internal Called by {@see GuidedSetup} only.
     */
    public function cancelled(GuidedRun $run): bool
    {
        $created = $run->change?->newClientId;
        if ($created === null) {
            return \false;
        }
        $this->remember(new \TuurioId\Core\Settings\Api\ClientRenewalOutcome(UserMessage::ClientRenewalCancelled, null, null, $created));
        return \true;
    }
    /**
     * Returns how the last change ended, for the setup page.
     *
     * @return ClientRenewalOutcome|null The outcome, or null if none is kept.
     */
    public function outcome(): ?\TuurioId\Core\Settings\Api\ClientRenewalOutcome
    {
        try {
            $stored = $this->store->get(self::OUTCOME_KEY);
        } catch (\RuntimeException) {
            return null;
        }
        return $stored === null ? null : \TuurioId\Core\Settings\Api\ClientRenewalOutcome::decode($stored);
    }
    /**
     * Ends a run after the client was created, if it is still the stored one, and its provisioning
     * session.
     *
     * @param ClientChange         $change  The change.
     * @param string               $encoded The run as stored.
     * @param ClientRenewalOutcome $outcome How it ended.
     * @param string               $reason  The reason for the log.
     *
     * @return ResponseInterface The redirect to the setup page with the message.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function endHeld(ClientChange $change, string $encoded, \TuurioId\Core\Settings\Api\ClientRenewalOutcome $outcome, string $reason): ResponseInterface
    {
        if ($this->takeIfCurrent($encoded)) {
            $this->closer->end($encoded, 'refused');
        }
        return $this->ended($change, $outcome, $reason);
    }
    /**
     * Keeps the outcome, logs it and leads to the setup page.
     *
     * @param ClientChange         $change  The change.
     * @param ClientRenewalOutcome $outcome How it ended.
     * @param string               $reason  The reason for the log.
     *
     * @return ResponseInterface The redirect to the setup page with the message.
     */
    private function ended(ClientChange $change, \TuurioId\Core\Settings\Api\ClientRenewalOutcome $outcome, string $reason): ResponseInterface
    {
        $this->remember($outcome);
        $this->logger->notice('tuurio-id.setup.new-client-ended', ['reason' => $reason, 'message' => $outcome->message->value, 'new_client_id' => $outcome->newClientId, 'account' => $change->account, 'pool' => $change->pool, 'at' => $this->now()]);
        return $this->responses->withMessage($change->target, $outcome->message);
    }
    /**
     * Keeps an outcome for the page; a failing store loses it, the log still names it.
     *
     * @param ClientRenewalOutcome $outcome The outcome.
     */
    private function remember(\TuurioId\Core\Settings\Api\ClientRenewalOutcome $outcome): void
    {
        try {
            $this->store->put(self::OUTCOME_KEY, $outcome->encode(), self::OUTCOME_SECONDS);
        } catch (\RuntimeException) {
            // The log names the outcome.
        }
    }
    /**
     * Takes the stored run if it is still the given one, so that one step only goes on with it.
     *
     * @param string $encoded The run as read.
     *
     * @return bool True if this call took it.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function takeIfCurrent(string $encoded): bool
    {
        $taken = self::TAKEN_PREFIX . bin2hex($this->random->bytes(16));
        if (!$this->store->replace(GuidedRun::KEY, $encoded, $taken, self::TAKEN_SECONDS)) {
            return \false;
        }
        if ($this->store->get(GuidedRun::KEY) === $taken) {
            $this->store->delete(GuidedRun::KEY);
        }
        return \true;
    }
    /**
     * Returns the flows of the held client.
     *
     * @param HeldSecret $secret The held secret, read only by the token exchange.
     *
     * @return AuthorizationFlows The flows that redeem with the held secret.
     */
    private function flows(HeldSecret $secret): AuthorizationFlows
    {
        return new AuthorizationFlows($this->provider, $this->http, $this->store, $secret, new BrowserBinding($this->random), $this->random, $this->clock, $this->logger, null, $this->block);
    }
    /**
     * Reads the `state` of an address of Tuurio's authorization endpoint.
     *
     * The address is the one the core built itself; its query is what follows the first `?` before an
     * optional `#`. It is cut out instead of parsed as a whole address, so that the reading stays the
     * same in every binding.
     *
     * @param string $url The address.
     *
     * @return string|null The `state`, or null without one.
     */
    private static function stateOf(string $url): ?string
    {
        $address = explode('#', $url, 2)[0];
        $start = strpos($address, '?');
        return $start === \false ? null : self::stateIn(substr($address, $start + 1));
    }
    /**
     * Reads `state` from a query.
     *
     * @param string $query The query.
     *
     * @return string|null The `state`, or null if it is missing or not a single value.
     */
    private static function stateIn(string $query): ?string
    {
        parse_str($query, $values);
        $state = $values['state'] ?? null;
        return is_string($state) && $state !== '' ? $state : null;
    }
    /**
     * Returns the time for the log.
     *
     * @return string The time in UTC (ANF-KERN-631).
     */
    private function now(): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $this->clock->now());
    }
}

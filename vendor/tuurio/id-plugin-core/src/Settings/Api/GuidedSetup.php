<?php

/**
 * The guided setup of the connection through Tuurio's provisioning interface.
 *
 * Use case UC-01, step 3, errors F2, F5, F6 and F8. Requirements ANF-KERN-602 (1) with (a) to (j):
 * contract version checked before the start, addresses approved and not changed afterwards, the
 * provisioning session only briefly on the server, polls one at a time and not more often than Tuurio
 * asks, one fixed key per attempt, only Tuurio's answer taken over as the proof of the registration and
 * the address of the tenant's administration, the provisioning session ended once the run is completed,
 * cancelled or replaced, no reuse of a client at Tuurio, no legal consent sent, the confirmation way
 * `client-write-v1` asked for from the start and its proof, the website's name sent; E-A3 (more
 * addresses than the guided way takes: only the way by hand) and the warning before a new guided setup;
 * ANF-KERN-601, ANF-KERN-603, ANF-KERN-604, ANF-KERN-136, ANF-KERN-142, ANF-KERN-429, ANF-KERN-501,
 * ANF-KERN-615 and ANF-KERN-631.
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
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Internal\AccessDataTakeover;
use TuurioId\Core\Settings\Internal\ClientChange;
use TuurioId\Core\Settings\Internal\GuidedAnswers;
use TuurioId\Core\Settings\Internal\GuidedPages;
use TuurioId\Core\Settings\Internal\GuidedPlan;
use TuurioId\Core\Settings\Internal\GuidedRun;
use TuurioId\Core\Settings\Internal\GuidedRunCloser;
use TuurioId\Core\Settings\Internal\GuidedRuns;
use TuurioId\Core\Settings\Internal\GuidedTakeOver;
use TuurioId\Core\Settings\Internal\ProvisioningApi;
use TuurioId\Core\Settings\Internal\ProvisioningFailure;
use TuurioId\Core\Settings\Internal\SetupWrites;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Leads an administrator of the installation through the guided way: approve the addresses, confirm
 * at Tuurio in the browser, confirm the write on the tenant if Tuurio asks for it, done.
 *
 * The binding shows {@see self::page()} beside the way by hand and calls {@see self::start()},
 * {@see self::proceed()} and {@see self::cancel()} with the forms of that page. Every answer is a
 * redirect: the start leads the browser to the address Tuurio named for the confirmation, every other
 * answer to the setup page, with a fixed message where one is due.
 *
 * How a run goes: the start checks the contract version and the confirmation way Tuurio offers
 * (ANF-KERN-602 (a)), replaces an older run and ends its provisioning session (f), and starts a run
 * with the approved addresses, the confirmation way `client-write-v1` and no reuse of an existing
 * client (b), (g), (i). The run — device code, provisioning session, proof — lives only in the
 * short-lived store ({@see GuidedRun}; (c)). Each "continue" asks Tuurio once, never sooner than the
 * interval Tuurio named ({@see self::PACE_KEY}) and never two at a time ({@see self::STEP_KEY}; (d)):
 * start, "continue" and cancel each run under one lock from their first request to Tuurio to their last
 * write, because a slow request outlasts the interval. Until the confirmation in the browser the run is
 * pending; then Tuurio gives the provisioning session and the core asks for the
 * creation of the client with the fixed key of the run and the website's name (j). Tuurio first answers
 * "confirmation required" with the address of the confirmation on the tenant; after it, the core asks
 * for the proof and repeats exactly the same request with the same key and the proof (i). Only from the
 * creation's answer does the core take client ID, client secret and the proof of the registration (e),
 * and only if its run is still the one stored: it takes the run out of the store in one indivisible step
 * first, so a run cancelled, replaced or ended while Tuurio created the client takes nothing over. Then
 * it writes them in one guarded write with the same rules as the way by hand ({@see AccessDataTakeover}),
 * then ends the provisioning session at Tuurio and checks the connection (ANF-KERN-603). A run
 * that Tuurio no longer knows, that the administrator cancels or that fails takes nothing over (UC-01
 * F5). A failure of the network, a limit of Tuurio or a fault of Tuurio's server keeps the run, so
 * "continue" can ask again; the same key returns the same result.
 *
 * Module description: see {@see SettingsModule}.
 */
final class GuidedSetup
{
    /**
     * Purpose of the protection value of the form that starts the guided way.
     */
    public const PURPOSE_START = 'setup_guided_start';
    /**
     * Purpose of the protection value of the form that asks Tuurio again.
     */
    public const PURPOSE_CONTINUE = 'setup_guided_continue';
    /**
     * Purpose of the protection value of the form that cancels the guided way.
     */
    public const PURPOSE_CANCEL = 'setup_guided_cancel';
    /**
     * Name of the hidden field with the fingerprint of the approved addresses.
     */
    public const ADDRESSES_FIELD = 'tuurio-id-addresses';
    /**
     * Value of a ticked box.
     */
    public const REPLACE_YES = 'yes';
    /**
     * Name of the tick box that confirms replacing a guided setup that is still open (ANF-KERN-136);
     * its value is {@see self::REPLACE_YES}.
     */
    public const REPLACE_RUN_FIELD = 'tuurio-id-replace-run';
    /**
     * The versions of Tuurio's provisioning contract the core supports (ANF-KERN-602 (a)).
     */
    public const SUPPORTED_CONTRACTS = ['20260826'];
    /**
     * Form of the kind of website the binding names to Tuurio, for example the name Tuurio uses for
     * the host system.
     */
    public const FRAMEWORK_PATTERN = '/^[A-Z][A-Z0-9_]{1,39}$/D';
    /**
     * Store key that remembers for an hour that Tuurio does not offer the guided way to this website.
     */
    public const UNSUPPORTED_KEY = 'tuurio-id:setup:guided:unsupported';
    /**
     * Store key that keeps two requests to Tuurio apart by the interval Tuurio named.
     */
    public const PACE_KEY = 'tuurio-id:setup:guided:pace';
    /**
     * Store key of the lock that lets one step of the guided way run at a time, from its first request
     * to Tuurio to its last write ((d), (f)); the pace of {@see self::PACE_KEY} alone does not keep two
     * steps apart, because a slow request outlasts the interval.
     */
    public const STEP_KEY = 'tuurio-id:setup:guided:step';
    /**
     * Longest time the lock of a step is held if its request dies: 120 seconds (a step makes
     * at most four requests to Tuurio and the check of the connection, each waiting at most 10 seconds
     * ({@see HttpServices})).
     */
    public const STEP_SECONDS = 120;
    /**
     * Longest name of the website Tuurio takes, in UTF-16 code units: `@Size(max = 120)` counts the
     * length of a string on the JVM, where a character outside the Basic Multilingual Plane, such as
     * most emoji, counts twice (`PublicProvisioningApiController.kt`).
     */
    public const MAX_NAME = 120;
    /**
     * Validity of the protection values of the guided way's forms: two hours, as for the setup by
     * hand, so that a page left open while the administrator confirms at Tuurio still works.
     */
    public const FORM_SECONDS = 7200;
    /**
     * Largest form body read, in bytes.
     */
    private const MAX_BODY_BYTES = 4096;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * The calls to Tuurio.
     */
    private readonly ProvisioningApi $api;
    /**
     * Takes over access data and checks them.
     */
    private readonly AccessDataTakeover $takeover;
    /**
     * Ends runs that are over.
     */
    private readonly GuidedRunCloser $closer;
    /**
     * Reads Tuurio's answers of the guided way and builds the run and the client from them.
     */
    private readonly GuidedAnswers $answers;
    /**
     * The stored run and the lock of the steps.
     */
    private readonly GuidedRuns $runs;
    /**
     * Stores the access data of the created client and ends the run.
     */
    private readonly GuidedTakeOver $takeOver;
    /**
     * Builds what the page of the guided way shows.
     */
    private readonly GuidedPages $pages;
    /**
     * Creates the guided setup.
     *
     * @param CoreSettings           $settings   The settings.
     * @param SettingsWriter         $writer     The one write path of the settings.
     * @param ProviderDirectory      $provider   Checks the connection and forgets cached data.
     * @param ClientSecretProtection $protection The binding's protection of the client secret.
     * @param AccountDirectory       $accounts   The website's accounts.
     * @param HostSessions           $sessions   The host's sessions.
     * @param ShortLivedStore        $store      Holds the run, the pace of the polls and the lock.
     * @param FormTokens             $formTokens Protection values of the core's forms.
     * @param SiteContext            $site       The website and the current request.
     * @param SiteAreas              $areas      The areas of the installation with all addresses.
     * @param SystemInfo             $system     The website's name.
     * @param HttpServices           $http       The binding's HTTP client and factories.
     * @param CoreResponses          $responses  Builder of redirects.
     * @param Clock                  $clock      The clock.
     * @param RandomSource           $random     Source of keys and identifiers.
     * @param LoggerInterface        $logger     The log.
     * @param string                 $framework  The kind of website the binding names to Tuurio, of the
     *                                           form {@see self::FRAMEWORK_PATTERN}.
     *
     * @throws InvalidInput If the kind of website is not of its form.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, \TuurioId\Core\Settings\Api\SettingsWriter $writer, ProviderDirectory $provider, ClientSecretProtection $protection, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, SiteAreas $areas, SystemInfo $system, HttpServices $http, private readonly CoreResponses $responses, private readonly Clock $clock, RandomSource $random, LoggerInterface $logger, private readonly string $framework, ?TenantIdentity $tenants = null, private readonly ?\TuurioId\Core\Settings\Api\ClientRenewal $renewal = null)
    {
        if (preg_match(self::FRAMEWORK_PATTERN, $framework) !== 1) {
            throw new InvalidInput('The kind of website is not of its form');
        }
        $this->logger = GuardedLogger::around($logger);
        $this->api = new ProvisioningApi($http);
        $this->closer = new GuidedRunCloser($store, $this->api, $clock, $this->logger);
        $this->answers = new GuidedAnswers($areas, $system, $site, $clock, $random, $framework);
        $this->runs = new GuidedRuns($store, $responses, $random);
        $this->takeover = new AccessDataTakeover(new SetupWrites($writer, $settings, $store, $random), $provider, $accounts, $store, $clock, $this->logger);
        $this->takeOver = new GuidedTakeOver($protection, $this->takeover, $this->closer, $this->runs, $store, $responses, $clock, $random, $this->logger, $tenants);
        $this->pages = new GuidedPages($settings, $accounts, $sessions, $store, $formTokens, $this->answers, $renewal);
    }
    /**
     * Tells whether a run of the guided way is open, so that the binding's setup page shows it when it
     * is opened again instead of the choice of the way (UC-01 step 3).
     *
     * Only the store is read; no form value is issued and nothing is asked at Tuurio. Whether the
     * acting account may see the run is decided by {@see self::page()}.
     *
     * A run left on a website that was connected meanwhile does not count: it is not continued
     * (UC-01 F8), so the binding shows the steps after the connection.
     *
     * @return bool True while a run is stored that can be continued.
     *
     * @throws \RuntimeException If the store or the settings fail.
     */
    public function hasOpenRun(): bool
    {
        $stored = $this->store->get(GuidedRun::KEY);
        $run = $stored === null ? null : GuidedRun::decode($stored);
        return $run !== null && (!$this->settings->wasConnected() || $this->renewal !== null && $run->change !== null);
    }
    /**
     * Tells the page of the guided way what to show.
     *
     * On a connected website the guided way changes to a new client of the same tenant, and only the
     * page that offers the change asks for it: that page shows what to know before the start, the
     * residual risks of the change included (ANF-KERN-749 (a), ANF-KERN-746 (c)). Every other page
     * learns that the guided way is not offered there.
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param bool                   $change  True for the page that offers the change to a new client
     *                                        of the same tenant on a connected website.
     *
     * @return GuidedSetupPage The step with its forms; {@see GuidedStep::None} for an account that is
     *                         no administrator of the installation, or before the consent.
     *
     * @throws \RuntimeException If the store or the settings fail.
     */
    public function page(ServerRequestInterface $request, bool $change = \false): \TuurioId\Core\Settings\Api\GuidedSetupPage
    {
        return $this->pages->page($request, $change);
    }
    /**
     * Starts the guided way with the approved addresses.
     *
     * @param ServerRequestInterface $request   The submission of the form that starts.
     * @param string                 $setupPage The plugin's setup page; every answer but the start
     *                                          leads there.
     *
     * @return ResponseInterface The redirect to Tuurio's address for the confirmation in the browser, or
     *                           to the setup page with a message.
     */
    public function start(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $current = $this->actingAdministrator($request, self::PURPOSE_START, [self::ADDRESSES_FIELD, self::REPLACE_RUN_FIELD], $fields, $reason);
            if ($current === null) {
                return $this->refused($target, $reason, []);
            }
            $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
            $change = null;
            if ($this->settings->wasConnected()) {
                if ($this->renewal === null) {
                    return $this->runs->oneStep($target, UserMessage::GuidedBusy, fn(): ResponseInterface => $this->connectedOnce($target, $logContext));
                }
                // A change to a new client (ANF-KERN-749 (a)): the same preconditions as the takeover by
                // hand, checked above, and the conditions of the offer.
                $refusal = $this->renewal->refusal($current->account);
                if ($refusal !== null) {
                    $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'a new client is not offered: ' . $refusal->value, 'at' => self::utc($this->clock->now())] + $logContext);
                    return $this->responses->withMessage($target, $refusal);
                }
                $change = $this->renewal->basis($current->account, $target) ?? throw new \LogicException('An offered change has a basis');
            }
            $plan = $this->answers->plan();
            if (!$plan instanceof GuidedPlan) {
                return $this->responses->withMessage($target, $plan);
            }
            if (!hash_equals($plan->fingerprint(), $fields[self::ADDRESSES_FIELD] ?? '')) {
                return $this->responses->withMessage($target, UserMessage::GuidedAddressesChanged);
            }
            $replace = ($fields[self::REPLACE_RUN_FIELD] ?? '') === self::REPLACE_YES;
            return $this->runs->oneStep($target, UserMessage::GuidedBusy, fn(): ResponseInterface => $this->begin($plan, $replace, $target, $logContext, $change));
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Starts the run, under the lock of the steps.
     *
     * @param GuidedPlan           $plan       The approved addresses.
     * @param bool                 $replace    True if the administrator confirmed replacing an open run.
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     * @param ClientChange|null    $change     On a connected website: what the change to a new client
     *                                         rests on (ANF-KERN-749 (c)).
     *
     * @return ResponseInterface The redirect to Tuurio's address for the confirmation in the browser, or
     *                           to the setup page with a message.
     */
    private function begin(GuidedPlan $plan, bool $replace, string $target, array $logContext, ?ClientChange $change = null): ResponseInterface
    {
        try {
            // An open run is replaced only after the administrator confirmed it, also before the first
            // connection; its provisioning session ends first (ANF-KERN-136, ANF-KERN-602 (f)).
            $open = $this->store->get(GuidedRun::KEY);
            if ($change !== null && $open !== null && GuidedRun::decode($open)?->change === null && $this->runs->takeIfCurrent($open)) {
                // The change page shows no run without a change, so it cannot continue or cancel one: a
                // run of the first setup, open from an earlier version, ends without a takeover
                // (ANF-KERN-749 (a), edge-case class 5).
                $this->closer->end($open, 'replaced');
                $open = null;
            }
            if (!$replace && $open !== null) {
                return $this->runOpen($target, $logContext);
            }
            if ($change !== null) {
                $this->renewal?->forgetOutcome();
            }
            if ($replace) {
                $this->closer->end($this->store->take(GuidedRun::KEY), 'replaced');
            }
            $capabilities = $this->api->capabilities();
            if (!$this->answers->supported($capabilities)) {
                $this->store->put(self::UNSUPPORTED_KEY, '1', 3600);
                $this->logger->notice('tuurio-id.setup.guided-unsupported', ['at' => self::utc($this->clock->now())] + $logContext);
                return $this->responses->withMessage($target, UserMessage::GuidedUnsupported);
            }
            $started = $this->api->start(['framework' => $this->framework] + $plan->startFields() + ['allowExistingClientReuse' => \false, 'clientWriteProtocol' => ProvisioningApi::CLIENT_WRITE]);
            $run = $this->answers->newRun($started, $plan);
            $run = $change === null ? $run : $run->withChange($change);
            // Without the confirmation the run is stored only if none was stored meanwhile; a run of a
            // second window that started at the same moment stays, and this one expires at Tuurio.
            if ($replace) {
                $this->store->put(GuidedRun::KEY, $run->encode(), GuidedRun::SECONDS);
            } elseif (!$this->store->add(GuidedRun::KEY, $run->encode(), GuidedRun::SECONDS)) {
                return $this->runOpen($target, $logContext);
            }
            $this->logger->info('tuurio-id.setup.guided-started', ['additional_targets' => count($plan->additional), 'at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->redirect($run->browserUrl);
        } catch (ProvisioningFailure $failure) {
            $this->logger->notice('tuurio-id.setup.guided-failed', ['step' => 'start', 'at' => self::utc($this->clock->now())] + $failure->logDetails());
            return $this->responses->withMessage($target, GuidedAnswers::refusal($failure));
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Asks Tuurio how far the run is and takes the next step.
     *
     * @param ServerRequestInterface $request   The submission of the form that asks again.
     * @param string                 $setupPage The plugin's setup page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the setup page, with a message while Tuurio waits or if
     *                           the run ended without access data.
     */
    public function proceed(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $run = $this->runs->stored();
            if ($run === null) {
                // Nothing is open any more: the run's time ran out (the store keeps it no longer than
                // GuidedRun::SECONDS). No form value is spent, and nothing happens but the message.
                return $this->responses->withMessage($target, UserMessage::GuidedExpired);
            }
            $current = $this->actingAdministrator($request, GuidedRuns::bound(self::PURPOSE_CONTINUE, $run), [], $fields, $reason);
            if ($current === null) {
                return $this->refused($target, $reason, []);
            }
            $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
            if ($this->settings->wasConnected() && ($this->renewal === null || $run->change === null)) {
                return $this->runs->oneStep($target, UserMessage::GuidedWait, fn(): ResponseInterface => $this->connectedOnce($target, $logContext));
            }
            return $this->runs->oneStep($target, UserMessage::GuidedWait, fn(): ResponseInterface => $this->ask($current->account, $target, $logContext, $run->handoffId, $request));
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Refuses the guided way on a website that was connected once and ends a run left open.
     *
     * Use case UC-01, error F8 (ANF-KERN-602): nothing is sent to Tuurio but the end of the
     * provisioning session of a run that was open, for example one started in a second window while
     * the first one connected the website (ANF-KERN-136). Runs under the lock of the steps.
     *
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect to the setup page with the message.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function connectedOnce(string $target, array $logContext): ResponseInterface
    {
        $open = $this->store->take(GuidedRun::KEY);
        if ($open !== null) {
            $this->closer->end($open, 'connected');
        }
        $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'guided way on a website that was connected once', 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->withMessage($target, UserMessage::SetupTenantFixed);
    }
    /**
     * Reads the run and takes its next step, under the lock of the steps.
     *
     * @param AccountRef           $account    The acting account.
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     * @param string               $handoffId  Tuurio's identifier of the run the form was shown for.
     * @param ServerRequestInterface $browser  The request of the administrator's browser, for the
     *                                         probe sign-in of a change to a new client.
     *
     * @return ResponseInterface The redirect to the setup page.
     *
     * @throws \RuntimeException If the store, the settings or the binding fail.
     */
    private function ask(AccountRef $account, string $target, array $logContext, string $handoffId, ServerRequestInterface $browser): ResponseInterface
    {
        $encoded = $this->store->get(GuidedRun::KEY);
        $run = $encoded === null ? null : GuidedRun::decode($encoded);
        if ($encoded === null || $run === null) {
            return $this->responses->withMessage($target, UserMessage::GuidedExpired);
        }
        // Under the lock again: the form was shown for this run; a run that replaced it meanwhile is
        // not served by it (ANF-KERN-136).
        if ($run->handoffId !== $handoffId) {
            return $this->refused($target, 'the run of the form was replaced meanwhile', $logContext);
        }
        if (!$this->store->add(self::PACE_KEY, '1', $run->interval)) {
            return $this->responses->withMessage($target, UserMessage::GuidedWait);
        }
        try {
            return $this->advance($run, $encoded, $account, $target, $logContext, $browser);
        } catch (ProvisioningFailure $failure) {
            $this->logger->notice('tuurio-id.setup.guided-failed', ['step' => $run->session === null ? 'poll' : 'create', 'at' => self::utc($this->clock->now())] + $failure->logDetails() + $logContext);
            if (GuidedAnswers::passing($failure)) {
                return $this->responses->withMessage($target, UserMessage::GuidedTryAgain);
            }
            // A creation whose answer did not arrive may have created a client: the outcome points to the
            // list of clients at Tuurio (ANF-KERN-749 (g)).
            $this->renewal?->unclear($run);
            // Only the own run ends; one that replaced it meanwhile stays.
            $stored = $this->store->get(GuidedRun::KEY);
            if ($stored !== null && GuidedRun::decode($stored)?->handoffId === $run->handoffId && $this->runs->takeIfCurrent($stored)) {
                $this->closer->end($stored, 'failed');
            }
            return $this->responses->withMessage($target, $failure->status === 410 ? UserMessage::GuidedExpired : GuidedAnswers::refusal($failure));
        }
    }
    /**
     * Cancels the guided way: ends the provisioning session at Tuurio and forgets the run; nothing is
     * taken over (UC-01 F5, ANF-KERN-602 (f)).
     *
     * @param ServerRequestInterface $request   The submission of the form that cancels.
     * @param string                 $setupPage The plugin's setup page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the setup page with the message that nothing was taken
     *                           over.
     */
    public function cancel(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $run = $this->runs->stored();
            if ($run === null) {
                return $this->responses->withMessage($target, UserMessage::GuidedExpired);
            }
            $current = $this->actingAdministrator($request, GuidedRuns::bound(self::PURPOSE_CANCEL, $run), [], $fields, $reason);
            if ($current === null) {
                return $this->refused($target, $reason, []);
            }
            return $this->runs->oneStep($target, UserMessage::GuidedBusy, function () use ($current, $target, $run): ResponseInterface {
                // Under the lock again: only the run the form was shown for is cancelled; a run that
                // replaced it meanwhile stays (ANF-KERN-136).
                $stored = $this->store->get(GuidedRun::KEY);
                if ($stored === null || GuidedRun::decode($stored)?->handoffId !== $run->handoffId || !$this->runs->takeIfCurrent($stored)) {
                    return $this->refused($target, 'the run of the form was replaced meanwhile', ['account' => $current->account->id, 'pool' => $current->account->pool]);
                }
                $this->closer->end($stored, 'cancelled');
                $this->logger->info('tuurio-id.setup.guided-cancelled', ['account' => $current->account->id, 'pool' => $current->account->pool, 'at' => self::utc($this->clock->now())]);
                // A change cancelled after Tuurio created the new client names it (ANF-KERN-749 (f)).
                $decoded = GuidedRun::decode($stored);
                $created = $this->renewal !== null && $this->renewal->cancelled($decoded);
                return $this->responses->withMessage($target, $created ? UserMessage::ClientRenewalCancelled : UserMessage::GuidedCancelled);
            });
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Takes the next step of a run.
     *
     * @param GuidedRun            $run        The run.
     * @param string               $encoded    The run as stored, for the conditional update.
     * @param AccountRef           $account    The acting account.
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     * @param ServerRequestInterface $browser  The request of the administrator's browser.
     *
     * @return ResponseInterface The answer.
     *
     * @throws ProvisioningFailure If Tuurio gives no usable answer.
     * @throws \RuntimeException   If the store or the settings fail.
     */
    private function advance(GuidedRun $run, string $encoded, AccountRef $account, string $target, array $logContext, ServerRequestInterface $browser): ResponseInterface
    {
        $renewal = $run->change === null ? null : $this->renewal;
        if ($renewal !== null && $run->change->newClientId !== null) {
            // The new client is held back: nothing more is asked at Tuurio, the probe sign-in begins
            // again (ANF-KERN-749 (e)).
            return $renewal->probe($run, $encoded, $browser);
        }
        if ($run->session === null) {
            $polled = $this->api->poll($run->handoffId, $run->deviceCode);
            if (($polled['status'] ?? null) === 'PENDING') {
                return $this->responses->withMessage($target, UserMessage::GuidedStillWaiting);
            }
            $next = $this->answers->approved($polled, $run);
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                $this->closer->end($next->encode(), 'replaced');
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            [$run, $encoded] = [$next, $next->encode()];
        }
        // Before Tuurio creates anything (ANF-KERN-749 (b)), also for a run whose approval an earlier,
        // interrupted request stored: the comparison only reads, so it runs before every request that
        // could create the client.
        $stop = $renewal?->afterApproval($run, $encoded);
        if ($stop !== null) {
            return $stop;
        }
        $session = (string) $run->session;
        if ($run->commandId !== null && $run->approval === null) {
            $proof = $this->api->approval($session, $run->commandId);
            if ($proof === null) {
                return $this->responses->withMessage($target, UserMessage::GuidedStillWaiting);
            }
            $approval = $proof['approvalId'] ?? null;
            if (!is_string($approval) || preg_match(GuidedAnswers::UUID_PATTERN, $approval) !== 1 || ($proof['commandId'] ?? null) !== $run->commandId) {
                throw new ProvisioningFailure(200, 'application/json');
            }
            $next = $run->withApproval($approval)->until($this->answers->validUntil(null));
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            [$run, $encoded] = [$next, $next->encode()];
        }
        $result = $this->api->scaffold($session, $run->key, ['projectName' => $run->projectName], $run->approval);
        if (($result['clientWriteConfirmationRequired'] ?? null) === \true) {
            $next = $this->answers->awaitingConfirmation($result, $run);
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            $this->logger->info('tuurio-id.setup.guided-confirmation-required', ['at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->redirect($target);
        }
        if ($renewal !== null) {
            return $renewal->hold($result, $this->answers->created($result, $run), $run, $encoded);
        }
        return $this->takeOver->takeOver($this->answers->created($result, $run), $run, $encoded, $account, $target, $logContext);
    }
    /**
     * Reads a form submission and returns the session of an administrator who agreed.
     *
     * Every check that fails names itself in `$reason`, so that the log tells a form the browser sent
     * in another format from a protection value that is spent or a lost consent (ANF-KERN-631).
     *
     * @param ServerRequestInterface     $request The form submission.
     * @param string                     $purpose The purpose the form must have.
     * @param list<string>               $names   The form's fields besides the protection value.
     * @param array<string, string>|null $fields  Receives the fields read.
     * @param string|null                $reason  Receives why the submission was refused, for the log.
     *
     * @param-out array<string, string> $fields
     * @param-out string $reason
     *
     * @return HostSession|null The current session, or null if the form is malformed, its value is
     *                          missing, used, expired, from another browser, another session or another
     *                          run, the account no longer administers the installation, or no consent is
     *                          stored.
     *
     * @throws \RuntimeException If the store or the binding fail.
     */
    private function actingAdministrator(ServerRequestInterface $request, string $purpose, array $names, ?array &$fields = null, ?string &$reason = null): ?HostSession
    {
        $fields = [];
        $reason = '';
        try {
            $fields = FormFields::fromPost($request, array_merge([FormTokens::FIELD], $names), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            $reason = 'form is not form-encoded or malformed';
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null) {
            $reason = 'protection value missing, used, expired, from another browser or of another run';
        } elseif ($current === null || !hash_equals($issuedFor, $current->id)) {
            $reason = 'protection value of another session';
        } elseif (!$this->accounts->status($current->account)->administersInstallation()) {
            $reason = 'acting account is no administrator of the installation';
        } elseif (!$this->settings->consentGiven()) {
            $reason = 'no consent is stored';
        } else {
            return $current;
        }
        return null;
    }
    /**
     * Returns the page an answer leads to.
     *
     * @param string $page The setup page the binding named.
     *
     * @return string The page if it belongs to this website; otherwise the start page (ANF-KERN-312).
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Logs that a guided setup is open and redirects with the message to continue or replace it.
     *
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect.
     */
    private function runOpen(string $target, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'a guided setup is open and was not to be replaced', 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->withMessage($target, UserMessage::GuidedRunOpen);
    }
    /**
     * Logs a refusal and redirects with the message that the form is no longer valid.
     *
     * @param string               $target     The setup page.
     * @param string               $reason     Why, for the log.
     * @param array<string, mixed> $logContext Account and pool, as far as known.
     *
     * @return ResponseInterface The redirect.
     */
    private function refused(string $target, string $reason, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.setup.refused', ['reason' => $reason, 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->withMessage($target, UserMessage::SetupExpired);
    }
    /**
     * Logs an unexpected failure and redirects with the message that nothing could be saved.
     *
     * @param string     $target     The setup page.
     * @param \Throwable $unexpected The failure; only its class is logged.
     *
     * @return ResponseInterface The redirect.
     */
    private function unexpected(string $target, \Throwable $unexpected): ResponseInterface
    {
        $this->logger->error('tuurio-id.setup.unexpected-error', ['error' => $unexpected::class]);
        return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
    }
    /**
     * Formats a time for the log.
     *
     * @param int $time The Unix time.
     *
     * @return string The time in UTC (ANF-KERN-631).
     */
    private static function utc(int $time): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $time);
    }
}

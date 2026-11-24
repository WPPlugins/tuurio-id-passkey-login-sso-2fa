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
use TuurioId\Core\Settings\Internal\GuidedPlan;
use TuurioId\Core\Settings\Internal\GuidedRun;
use TuurioId\Core\Settings\Internal\GuidedRunCloser;
use TuurioId\Core\Settings\Internal\ProvisioningApi;
use TuurioId\Core\Settings\Internal\ProvisioningFailure;
use TuurioId\Core\Settings\Internal\SetupWrites;
use TuurioId\Core\Settings\Internal\TakeoverResult;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\SiteAddress;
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
     * Beginning of the value that stands for a run in the moment it is taken out of the store; no
     * reader takes it for a run.
     */
    private const TAKEN_PREFIX = 'taken:';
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
     * Form of a UUID as Tuurio writes it.
     */
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';
    /**
     * Form of a token or code from Tuurio.
     */
    private const TOKEN_PATTERN = '/^[\x21-\x7E]{16,512}$/D';
    /**
     * Form of the identifier of a run from Tuurio: the characters of URL-safe Base64, at most as many
     * as Tuurio's poll takes (`PublicProvisioningApiController.kt`).
     *
     * Tuurio names a run `tph_` and 32 characters of URL-safe Base64, which hold `-` and `_`
     * (`ProvisioningCliHandoffService.kt`). The core takes every identifier of
     * that alphabet and length, so that another prefix or a longer random part at Tuurio does not end
     * the guided way; the identifier only goes back to Tuurio in the body of the poll.
     */
    private const HANDOFF_PATTERN = '/^[A-Za-z0-9_-]{1,80}$/D';
    /**
     * The address of Tuurio's own pages for the confirmation in the browser.
     */
    private const BROWSER_BASE = 'https://id.tuurio.com/';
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
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, \TuurioId\Core\Settings\Api\SettingsWriter $writer, ProviderDirectory $provider, private readonly ClientSecretProtection $protection, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly SiteAreas $areas, private readonly SystemInfo $system, HttpServices $http, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly RandomSource $random, LoggerInterface $logger, private readonly string $framework)
    {
        if (preg_match(self::FRAMEWORK_PATTERN, $framework) !== 1) {
            throw new InvalidInput('The kind of website is not of its form');
        }
        $this->logger = GuardedLogger::around($logger);
        $this->api = new ProvisioningApi($http);
        $this->closer = new GuidedRunCloser($store, $this->api, $clock, $this->logger);
        $this->takeover = new AccessDataTakeover(new SetupWrites($writer, $settings, $store, $random), $provider, $accounts, $store, $clock, $this->logger);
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
        return $stored !== null && GuidedRun::decode($stored) !== null && !$this->settings->wasConnected();
    }
    /**
     * Tells the page of the guided way what to show.
     *
     * @param ServerRequestInterface $request The request of the setup page.
     *
     * @return GuidedSetupPage The step with its forms; {@see GuidedStep::None} for an account that is
     *                         no administrator of the installation, or before the consent.
     *
     * @throws \RuntimeException If the store or the settings fail.
     */
    public function page(ServerRequestInterface $request): \TuurioId\Core\Settings\Api\GuidedSetupPage
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation() || !$this->settings->consentGiven()) {
            return new \TuurioId\Core\Settings\Api\GuidedSetupPage(\TuurioId\Core\Settings\Api\GuidedStep::None);
        }
        if ($this->settings->wasConnected()) {
            // The guided way is for the first connection only: at Tuurio the administrator could pick
            // another tenant, whose accounts the account links of this website do not know (UC-01 F8).
            return new \TuurioId\Core\Settings\Api\GuidedSetupPage(\TuurioId\Core\Settings\Api\GuidedStep::Unavailable, UserMessage::SetupTenantFixed);
        }
        $stored = $this->store->get(GuidedRun::KEY);
        $run = $stored === null ? null : GuidedRun::decode($stored);
        if ($run !== null) {
            $continue = $this->formTokens->issue($request, self::runBound(self::PURPOSE_CONTINUE, $run), $current->id, self::FORM_SECONDS);
            // Both forms of the page are bound to the same browser: the second one sees the first one's cookie.
            [$name, $value] = explode('=', explode(';', $continue->bindingCookie, 2)[0], 2) + ['', ''];
            $sameBrowser = $request->withCookieParams([$name => $value] + $request->getCookieParams());
            $plan = $this->plan();
            $plan = $plan instanceof GuidedPlan ? $plan : null;
            return new \TuurioId\Core\Settings\Api\GuidedSetupPage($run->commandId === null ? \TuurioId\Core\Settings\Api\GuidedStep::Approval : \TuurioId\Core\Settings\Api\GuidedStep::Confirmation, main: $plan?->main, additional: $plan->additional ?? [], fingerprint: $plan?->fingerprint(), startToken: $plan === null ? null : $this->formTokens->issue($sameBrowser, self::PURPOSE_START, $current->id, self::FORM_SECONDS), continueToken: $continue, cancelToken: $this->formTokens->issue($sameBrowser, self::runBound(self::PURPOSE_CANCEL, $run), $current->id, self::FORM_SECONDS), browserUrl: $run->confirmationUrl ?? $run->browserUrl, validUntil: $run->validUntil, interval: $run->interval);
        }
        $plan = $this->plan();
        if (!$plan instanceof GuidedPlan) {
            return new \TuurioId\Core\Settings\Api\GuidedSetupPage(\TuurioId\Core\Settings\Api\GuidedStep::Unavailable, $plan);
        }
        if ($this->store->get(self::UNSUPPORTED_KEY) !== null) {
            return new \TuurioId\Core\Settings\Api\GuidedSetupPage(\TuurioId\Core\Settings\Api\GuidedStep::Unavailable, UserMessage::GuidedUnsupported);
        }
        return new \TuurioId\Core\Settings\Api\GuidedSetupPage(\TuurioId\Core\Settings\Api\GuidedStep::Ready, main: $plan->main, additional: $plan->additional, fingerprint: $plan->fingerprint(), startToken: $this->formTokens->issue($request, self::PURPOSE_START, $current->id, self::FORM_SECONDS));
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
            if ($this->settings->wasConnected()) {
                return $this->oneStep($target, UserMessage::GuidedBusy, fn(): ResponseInterface => $this->connectedOnce($target, $logContext));
            }
            $plan = $this->plan();
            if (!$plan instanceof GuidedPlan) {
                return $this->responses->withMessage($target, $plan);
            }
            if (!hash_equals($plan->fingerprint(), $fields[self::ADDRESSES_FIELD] ?? '')) {
                return $this->responses->withMessage($target, UserMessage::GuidedAddressesChanged);
            }
            $replace = ($fields[self::REPLACE_RUN_FIELD] ?? '') === self::REPLACE_YES;
            return $this->oneStep($target, UserMessage::GuidedBusy, fn(): ResponseInterface => $this->begin($plan, $replace, $target, $logContext));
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
     *
     * @return ResponseInterface The redirect to Tuurio's address for the confirmation in the browser, or
     *                           to the setup page with a message.
     */
    private function begin(GuidedPlan $plan, bool $replace, string $target, array $logContext): ResponseInterface
    {
        try {
            // An open run is replaced only after the administrator confirmed it, also before the first
            // connection; its provisioning session ends first (ANF-KERN-136, ANF-KERN-602 (f)).
            if (!$replace && $this->store->get(GuidedRun::KEY) !== null) {
                return $this->runOpen($target, $logContext);
            }
            if ($replace) {
                $this->closer->end($this->store->take(GuidedRun::KEY), 'replaced');
            }
            $capabilities = $this->api->capabilities();
            if (!$this->supported($capabilities)) {
                $this->store->put(self::UNSUPPORTED_KEY, '1', 3600);
                $this->logger->notice('tuurio-id.setup.guided-unsupported', ['at' => self::utc($this->clock->now())] + $logContext);
                return $this->responses->withMessage($target, UserMessage::GuidedUnsupported);
            }
            $started = $this->api->start(['framework' => $this->framework] + $plan->startFields() + ['allowExistingClientReuse' => \false, 'clientWriteProtocol' => ProvisioningApi::CLIENT_WRITE]);
            $run = $this->newRun($started, $plan);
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
            return $this->responses->withMessage($target, self::refusal($failure));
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
            $run = $this->storedRun();
            if ($run === null) {
                // Nothing is open any more: the run's time ran out (the store keeps it no longer than
                // GuidedRun::SECONDS). No form value is spent, and nothing happens but the message.
                return $this->responses->withMessage($target, UserMessage::GuidedExpired);
            }
            $current = $this->actingAdministrator($request, self::runBound(self::PURPOSE_CONTINUE, $run), [], $fields, $reason);
            if ($current === null) {
                return $this->refused($target, $reason, []);
            }
            $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
            if ($this->settings->wasConnected()) {
                return $this->oneStep($target, UserMessage::GuidedWait, fn(): ResponseInterface => $this->connectedOnce($target, $logContext));
            }
            return $this->oneStep($target, UserMessage::GuidedWait, fn(): ResponseInterface => $this->ask($current->account, $target, $logContext, $run->handoffId));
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
     *
     * @return ResponseInterface The redirect to the setup page.
     *
     * @throws \RuntimeException If the store, the settings or the binding fail.
     */
    private function ask(AccountRef $account, string $target, array $logContext, string $handoffId): ResponseInterface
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
            return $this->advance($run, $encoded, $account, $target, $logContext);
        } catch (ProvisioningFailure $failure) {
            $this->logger->notice('tuurio-id.setup.guided-failed', ['step' => $run->session === null ? 'poll' : 'create', 'at' => self::utc($this->clock->now())] + $failure->logDetails() + $logContext);
            if (self::passing($failure)) {
                return $this->responses->withMessage($target, UserMessage::GuidedTryAgain);
            }
            // Only the own run ends; one that replaced it meanwhile stays.
            $stored = $this->store->get(GuidedRun::KEY);
            if ($stored !== null && GuidedRun::decode($stored)?->handoffId === $run->handoffId && $this->takeIfCurrent($stored)) {
                $this->closer->end($stored, 'failed');
            }
            return $this->responses->withMessage($target, $failure->status === 410 ? UserMessage::GuidedExpired : self::refusal($failure));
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
            $run = $this->storedRun();
            if ($run === null) {
                return $this->responses->withMessage($target, UserMessage::GuidedExpired);
            }
            $current = $this->actingAdministrator($request, self::runBound(self::PURPOSE_CANCEL, $run), [], $fields, $reason);
            if ($current === null) {
                return $this->refused($target, $reason, []);
            }
            return $this->oneStep($target, UserMessage::GuidedBusy, function () use ($current, $target, $run): ResponseInterface {
                // Under the lock again: only the run the form was shown for is cancelled; a run that
                // replaced it meanwhile stays (ANF-KERN-136).
                $stored = $this->store->get(GuidedRun::KEY);
                if ($stored === null || GuidedRun::decode($stored)?->handoffId !== $run->handoffId || !$this->takeIfCurrent($stored)) {
                    return $this->refused($target, 'the run of the form was replaced meanwhile', ['account' => $current->account->id, 'pool' => $current->account->pool]);
                }
                $this->closer->end($stored, 'cancelled');
                $this->logger->info('tuurio-id.setup.guided-cancelled', ['account' => $current->account->id, 'pool' => $current->account->pool, 'at' => self::utc($this->clock->now())]);
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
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
     *
     * @return ResponseInterface The answer.
     *
     * @throws ProvisioningFailure If Tuurio gives no usable answer.
     * @throws \RuntimeException   If the store or the settings fail.
     */
    private function advance(GuidedRun $run, string $encoded, AccountRef $account, string $target, array $logContext): ResponseInterface
    {
        if ($run->session === null) {
            $polled = $this->api->poll($run->handoffId, $run->deviceCode);
            if (($polled['status'] ?? null) === 'PENDING') {
                return $this->responses->withMessage($target, UserMessage::GuidedStillWaiting);
            }
            $next = $this->approved($polled, $run);
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                $this->closer->end($next->encode(), 'replaced');
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            [$run, $encoded] = [$next, $next->encode()];
        }
        $session = (string) $run->session;
        if ($run->commandId !== null && $run->approval === null) {
            $proof = $this->api->approval($session, $run->commandId);
            if ($proof === null) {
                return $this->responses->withMessage($target, UserMessage::GuidedStillWaiting);
            }
            $approval = $proof['approvalId'] ?? null;
            if (!is_string($approval) || preg_match(self::UUID_PATTERN, $approval) !== 1 || ($proof['commandId'] ?? null) !== $run->commandId) {
                throw new ProvisioningFailure(200, 'application/json');
            }
            $next = $run->withApproval($approval)->until($this->validUntil(null));
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            [$run, $encoded] = [$next, $next->encode()];
        }
        $result = $this->api->scaffold($session, $run->key, ['projectName' => $run->projectName], $run->approval);
        if (($result['clientWriteConfirmationRequired'] ?? null) === \true) {
            $next = $this->awaitingConfirmation($result, $run);
            if (!$this->store->replace(GuidedRun::KEY, $encoded, $next->encode(), GuidedRun::SECONDS)) {
                return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
            }
            $this->logger->info('tuurio-id.setup.guided-confirmation-required', ['at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->redirect($target);
        }
        return $this->takeOver($this->created($result, $run), $run, $encoded, $account, $target, $logContext);
    }
    /**
     * Takes over the access data of the created client.
     *
     * @param array{clientId: string, secret: string, registration: array<string, mixed>} $created What
     *        Tuurio created.
     * @param GuidedRun            $run        The run.
     * @param string               $encoded    The run as this step read or wrote it last.
     * @param AccountRef           $account    The acting account.
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect to the setup page.
     *
     * @throws \RuntimeException If the store, the settings or the binding fail.
     */
    private function takeOver(array $created, GuidedRun $run, string $encoded, AccountRef $account, string $target, array $logContext): ResponseInterface
    {
        if (!$this->protection->canProtect()) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'no key to protect the client secret', 'at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        $issuer = Issuer::fromString((string) $run->issuer);
        $setupId = bin2hex($this->random->bytes(16));
        // Only the run that is still stored takes over; whoever cancelled, replaced or ended it ended its
        // provisioning session too (UC-01 F5, ANF-KERN-602 (f)).
        if (!$this->takeIfCurrent($encoded)) {
            $this->logger->notice('tuurio-id.setup.guided-not-current', ['at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
        }
        $result = TakeoverResult::Busy;
        try {
            $result = $this->takeover->store($account, $issuer, $created['clientId'], $this->protection->protect($created['secret']), $setupId, $created['registration'], $before);
        } finally {
            if ($result === TakeoverResult::Busy) {
                // The run goes back unless another took its place: the same key returns the same client
                // at the next "continue".
                $this->store->add(GuidedRun::KEY, $encoded, GuidedRun::SECONDS);
            }
        }
        if ($result === TakeoverResult::Busy) {
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        $this->closer->end($encoded, $result === TakeoverResult::Stored ? 'completed' : 'refused');
        $now = self::utc($this->clock->now());
        if ($result === TakeoverResult::OtherTenant) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'access data of another tenant domain', 'new_issuer' => $issuer->value, 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::CheckOtherTenant);
        }
        if ($result === TakeoverResult::Undone) {
            $this->logger->warning('tuurio-id.setup.safety-stop', ['reason' => 'stored access data differ after writing', 'issuer' => $issuer->value, 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        if ($result !== TakeoverResult::Stored) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => $result === TakeoverResult::NoConsent ? 'no consent to connect' : 'acting account is no administrator of the installation', 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupExpired);
        }
        $this->logger->info('tuurio-id.setup.access-data-stored', ['issuer' => $issuer->value, 'client_id' => $created['clientId'], 'first' => !\TuurioId\Core\Settings\Api\CoreSettings::wasConnectedIn($before), 'way' => 'guided', 'at' => $now] + $logContext);
        $this->takeover->checkNew($issuer, \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($before)?->issuer, $setupId, $account, $logContext);
        // The message tells the binding that the run ended with a connection, so that its page goes
        // on with the steps after the connection instead of showing the guided way again. After an
        // earlier connection with another client, it also says that the earlier entry remains at
        // Tuurio, which keeps sending sign-out messages to this website until it is deleted.
        $previous = \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($before);
        $replaced = $previous !== null && !hash_equals($previous->clientId, $created['clientId']);
        return $this->responses->withMessage($target, $replaced ? UserMessage::GuidedConnectedReplaced : UserMessage::GuidedConnected);
    }
    /**
     * Reads the run Tuurio started.
     *
     * @param array<array-key, mixed> $started The data of the start.
     * @param GuidedPlan              $plan    The approved addresses.
     *
     * @return GuidedRun The run.
     *
     * @throws ProvisioningFailure If a member is missing or of the wrong form.
     */
    private function newRun(array $started, GuidedPlan $plan): GuidedRun
    {
        $handoffId = $started['handoffId'] ?? null;
        $deviceCode = $started['deviceCode'] ?? null;
        $browserUrl = $started['verificationUriComplete'] ?? null;
        $interval = $started['pollIntervalSeconds'] ?? null;
        if (!is_string($handoffId) || preg_match(self::HANDOFF_PATTERN, $handoffId) !== 1 || !is_string($deviceCode) || preg_match(self::TOKEN_PATTERN, $deviceCode) !== 1 || !is_string($browserUrl) || !str_starts_with($browserUrl, self::BROWSER_BASE) || preg_match(\TuurioId\Core\Settings\Api\CoreSettings::URL_PATTERN, $browserUrl) !== 1 || !is_int($interval) || $interval < 1 || $interval > 60) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        return (new GuidedRun($handoffId, $deviceCode, $browserUrl, $interval, $plan->fingerprint(), bin2hex($this->random->bytes(16)), $this->projectName()))->until($this->validUntil($started['expiresAt'] ?? null));
    }
    /**
     * Returns until when the current step of a run holds: Tuurio's deadline for it, but never later
     * than the end of the run in the store, which every stored step renews (UC-01 step 3).
     *
     * @param mixed $deadline Tuurio's deadline as an instant of ISO 8601, or anything else for none.
     *
     * @return int The Unix time.
     */
    private function validUntil(mixed $deadline): int
    {
        $end = $this->clock->now() + GuidedRun::SECONDS;
        if (!is_string($deadline) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?(?:Z|[+-]\d{2}:\d{2})$/D', $deadline) !== 1) {
            return $end;
        }
        try {
            $at = (new \DateTimeImmutable($deadline))->getTimestamp();
        } catch (\Exception) {
            return $end;
        }
        return max($this->clock->now(), min($at, $end));
    }
    /**
     * Reads the provisioning session of an approved run.
     *
     * @param array<array-key, mixed> $polled The data of the poll.
     * @param GuidedRun               $run    The run.
     *
     * @return GuidedRun The run with the session.
     *
     * @throws ProvisioningFailure If the run is not approved, the session is not usable, the tenant
     *                             domain is the main domain or Tuurio did not grant the confirmation way.
     */
    private function approved(array $polled, GuidedRun $run): GuidedRun
    {
        $session = $polled['session'] ?? null;
        if (($polled['status'] ?? null) !== 'APPROVED' || !is_array($session)) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        $token = $session['sessionToken'] ?? null;
        $issuerValue = $session['issuer'] ?? null;
        if (!is_string($token) || preg_match(self::TOKEN_PATTERN, $token) !== 1 || !is_string($issuerValue) || ($session['clientWriteProtocol'] ?? null) !== ProvisioningApi::CLIENT_WRITE) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        try {
            $issuer = Issuer::fromString($issuerValue);
        } catch (InvalidInput) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        $adminUrl = $session['tenantAdminClientsUrl'] ?? null;
        $plan = $session['paymentTier'] ?? null;
        return $run->withSession($token, $issuer->value, is_string($adminUrl) && self::onTenant($adminUrl, $issuer) ? $adminUrl : null, is_string($plan) && preg_match('/^[A-Za-z0-9 ._-]{1,60}$/D', $plan) === 1 ? $plan : null)->until($this->validUntil(null));
    }
    /**
     * Reads Tuurio's answer that the write needs a confirmation.
     *
     * @param array<array-key, mixed> $result The data of the creation.
     * @param GuidedRun               $run    The run.
     *
     * @return GuidedRun The run waiting for the confirmation.
     *
     * @throws ProvisioningFailure If the run already holds a proof, the command or its address are not
     *                             of their form, the address is not the confirmation on the tenant, or
     *                             the answer carries access data.
     */
    private function awaitingConfirmation(array $result, GuidedRun $run): GuidedRun
    {
        $commandId = $result['clientWriteCommandId'] ?? null;
        $url = $result['clientWriteConfirmationUrl'] ?? null;
        if ($run->approval !== null || !is_string($commandId) || preg_match(self::UUID_PATTERN, $commandId) !== 1 || !is_string($url) || !empty($result['files']) || !empty($result['registeredClients'])) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        $expected = $run->issuer . '/admin/provisioning/write-commands/' . $commandId;
        if ($url !== $expected && preg_match('#^' . preg_quote($expected, '#') . '\?ui_locales=[A-Za-z]{2,8}(-[A-Za-z0-9]{1,8})*$#D', $url) !== 1) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        return $run->awaitingConfirmation($commandId, $url)->until($this->validUntil($result['clientWriteCommandExpiresAt'] ?? null));
    }
    /**
     * Reads the created client from Tuurio's answer.
     *
     * Use case UC-01, step 3 (ANF-KERN-602 (e), (7), (7b)): client ID and client secret only from the
     * file `apps/<slug>/.env` of the answer ({@see self::envFile()}), the tenant domain there the one of
     * the provisioning session, the client ID the one of the proof, and the proof must name the approved
     * return addresses of every target of the plan, not only of the main one, and its logout
     * notification address (ANF-KERN-138 (1)).
     * Further return addresses in the proof are kept: they are registered at Tuurio, and D11 judges
     * the record.
     *
     * @param array<array-key, mixed> $result The data of the creation.
     * @param GuidedRun               $run    The run.
     *
     * @return array{clientId: string, secret: string, registration: array<string, mixed>} The client.
     *
     * @throws ProvisioningFailure If the answer is not a complete creation of this run's client.
     */
    private function created(array $result, GuidedRun $run): array
    {
        $clients = $result['registeredClients'] ?? null;
        $client = is_array($clients) && array_is_list($clients) && count($clients) === 1 && is_array($clients[0]) ? $clients[0] : null;
        $env = self::envFile($result['files'] ?? null, $this->framework);
        $plan = $this->plan();
        $clientId = $client['clientId'] ?? null;
        $secret = $env['TUURIO_CLIENT_SECRET'] ?? '';
        $redirects = self::urls($client['redirectUris'] ?? null);
        $postLogout = self::urls($client['postLogoutRedirectUris'] ?? null);
        $backChannel = $client['backChannelLogoutUri'] ?? null;
        if ($client === null || !$plan instanceof GuidedPlan || $plan->fingerprint() !== $run->fingerprint || !is_string($clientId) || preg_match(\TuurioId\Core\Settings\Api\CoreSettings::CLIENT_ID_PATTERN, $clientId) !== 1 || ($env['TUURIO_CLIENT_ID'] ?? null) !== $clientId || ($env['TUURIO_ISSUER'] ?? null) !== $run->issuer || $secret === '' || strlen($secret) > \TuurioId\Core\Settings\Api\Setup::MAX_SECRET_BYTES || preg_match('/[\x00-\x1F\x7F]/', $secret) === 1 || $redirects === null || $postLogout === null || !self::namesEveryTarget($plan, $redirects, $postLogout) || $backChannel !== $plan->backChannelLogoutUrl()) {
            throw new ProvisioningFailure(200, 'application/json');
        }
        return ['clientId' => $clientId, 'secret' => $secret, 'registration' => [\TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_CLIENT_ID => $clientId, \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_REDIRECT_URIS => $redirects, \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_POST_LOGOUT_URIS => $postLogout, \TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_BACK_CHANNEL_URI => $backChannel, \TuurioId\Core\Settings\Api\CoreSettings::TENANT_ADMIN_URL => $run->adminUrl, \TuurioId\Core\Settings\Api\CoreSettings::TENANT_PLAN => $run->plan]];
    }
    /**
     * Tells whether Tuurio offers the guided way to this website.
     *
     * @param array<array-key, mixed> $capabilities The data of the capabilities.
     *
     * @return bool True for a supported contract version, the confirmation way with its header, the
     *              logout notification field and this kind of website.
     */
    private function supported(array $capabilities): bool
    {
        $frameworks = $capabilities['supportedFrameworks'] ?? null;
        return in_array($capabilities['contractVersion'] ?? null, self::SUPPORTED_CONTRACTS, \true) && ($capabilities['clientWriteConsentProtocol'] ?? null) === ProvisioningApi::CLIENT_WRITE && ($capabilities['clientWriteApprovalHeader'] ?? null) === ProvisioningApi::APPROVAL_HEADER && ($capabilities['backChannelLogoutUriField'] ?? null) === 'backChannelLogoutUri' && is_array($frameworks) && in_array($this->framework, $frameworks, \true);
    }
    /**
     * Tells whether Tuurio's proof names the two return addresses of every target of the plan.
     *
     * @param GuidedPlan   $plan       The approved addresses.
     * @param list<string> $redirects  The return addresses after the sign-in of the proof.
     * @param list<string> $postLogout The return addresses after the sign-out of the proof.
     *
     * @return bool True if every target's addresses are among them.
     */
    private static function namesEveryTarget(GuidedPlan $plan, array $redirects, array $postLogout): bool
    {
        foreach ($plan->targets() as $target) {
            if (!in_array($target->callbackUrl, $redirects, \true) || !in_array($target->postLogoutUrl, $postLogout, \true)) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Builds the plan of the addresses of this installation.
     *
     * @return GuidedPlan|UserMessage The plan, or why the guided way cannot register them (E-A3;
     *                                {@see GuidedPlan::of()}).
     *
     * @throws \RuntimeException If the binding cannot list the areas.
     */
    private function plan(): GuidedPlan|UserMessage
    {
        return GuidedPlan::of($this->areas->areas());
    }
    /**
     * Returns the website's name for Tuurio, with the date of the creation.
     *
     * Use case UC-01, step 3 (ANF-KERN-602 (j)): the name carries the day of the creation, for
     * example "Example Shop (03.11.2026)", in the website's time zone, so that a client created by the
     * guided way can be told apart in the tenant's administration like one created by hand. Only the
     * name is cut, as Tuurio counts it, so that the name with its date stays within
     * {@see self::MAX_NAME} UTF-16 code units and a name with emoji near the limit does not make Tuurio
     * refuse the creation and end the run. Characters are kept as they are; the cut never splits one.
     *
     * @return string The name the binding names, without spaces at the edges, or the host of the
     *                website if it is empty, followed by the date in brackets.
     */
    private function projectName(): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->system->websiteName()));
        if ($name === '' || preg_match('//u', $name) !== 1) {
            $name = (string) parse_url($this->site->currentSite()->baseUrl, \PHP_URL_HOST);
        }
        try {
            $zone = new \DateTimeZone($this->system->timeZone());
        } catch (\Exception) {
            $zone = new \DateTimeZone('UTC');
        }
        $date = ' (' . (new \DateTimeImmutable('@' . $this->clock->now()))->setTimezone($zone)->format('d.m.Y') . ')';
        $cut = '';
        $units = strlen($date);
        foreach (preg_split('//u', $name, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
            // Four bytes in UTF-8 are a character outside the Basic Multilingual Plane: two units in UTF-16.
            $units += strlen($character) === 4 ? 2 : 1;
            if ($units > self::MAX_NAME) {
                break;
            }
            $cut .= $character;
        }
        return trim($cut) . $date;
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
     * Reads the open run, if there is one.
     *
     * @return GuidedRun|null The run, or null if none is stored.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function storedRun(): ?GuidedRun
    {
        $stored = $this->store->get(GuidedRun::KEY);
        return $stored === null ? null : GuidedRun::decode($stored);
    }
    /**
     * Binds the purpose of a form of an open run to that run.
     *
     * "Continue" and "cancel" of a tab that still shows an older run then fail on the newer run
     * instead of acting on it (ANF-KERN-136): the purpose names the run by a digest of Tuurio's
     * identifier, which is not secret but is not shown either.
     *
     * @param string         $purpose The purpose of the form.
     * @param GuidedRun|null $run     The run the form belongs to.
     *
     * @return string The purpose for this run.
     */
    private static function runBound(string $purpose, ?GuidedRun $run): string
    {
        return $run === null ? $purpose : $purpose . ':' . substr(hash('sha256', $run->handoffId), 0, 16);
    }
    /**
     * Names the fixed message for a refusal of Tuurio that ends the guided way.
     *
     * Only the status tells the cases apart: Tuurio's error code follows from the status, and its
     * text is never read (ANF-KERN-501). Each of the two statuses stands for two reasons at Tuurio,
     * so each message names both and what to do.
     *
     * @param ProvisioningFailure $failure The failure.
     *
     * @return UserMessage Contract or plan limit for 402 (UC-01 F2), right or plan for 403 (UC-01 F9),
     *                     the general message otherwise.
     */
    private static function refusal(ProvisioningFailure $failure): UserMessage
    {
        return match ($failure->status) {
            402 => UserMessage::GuidedNoContract,
            403 => UserMessage::GuidedNoPermission,
            default => UserMessage::GuidedFailed,
        };
    }
    /**
     * Tells whether a failure may pass, so that the run stays and "continue" asks again.
     *
     * @param ProvisioningFailure $failure The failure.
     *
     * @return bool True for no answer, a limit of Tuurio (429) or a fault of its server (5xx).
     */
    private static function passing(ProvisioningFailure $failure): bool
    {
        return $failure->status === ProvisioningFailure::UNREACHABLE || $failure->status === 429 || $failure->status >= 500;
    }
    /**
     * Tells whether an address from Tuurio lies on the tenant.
     *
     * @param string $url    The address.
     * @param Issuer $issuer The tenant domain.
     *
     * @return bool True for an `https://` address on the host of the tenant domain.
     */
    private static function onTenant(string $url, Issuer $issuer): bool
    {
        return preg_match(\TuurioId\Core\Settings\Api\CoreSettings::URL_PATTERN, $url) === 1 && str_starts_with($url, rtrim($issuer->value, '/') . '/');
    }
    /**
     * Reads a list of addresses of Tuurio's proof.
     *
     * @param mixed $value The member.
     *
     * @return list<string>|null The addresses, or null unless it is a list of 1 to 10 of them, each of
     *                           the form {@see SiteAddress::isReturnAddress()} accepts.
     */
    private static function urls(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > 10) {
            return null;
        }
        $urls = [];
        foreach ($value as $url) {
            if (!is_string($url) || !SiteAddress::isReturnAddress($url)) {
                return null;
            }
            $urls[] = $url;
        }
        return $urls;
    }
    /**
     * Reads the file with the created client's credentials from the creation's answer:
     * `apps/<slug>/.env` of the framework the binding named to Tuurio (UC-01, guided way;
     * ANF-KERN-602).
     *
     * Tuurio writes the credentials of a client it creates into one file per framework under
     * `apps/<slug>/.env` (`ProvisioningCliScaffoldService.kt`, `provision()` and
     * `buildScaffoldFiles()`), where the slug is the framework's name in lower case with hyphens for
     * underscores, for example `PHP_WEB` → `php-web` and `NODE_JS` → `node-js`, as for every
     * framework Tuurio lists (`ProvisioningCliModels.kt`, `ProvisioningFramework`). The `.env` at the
     * top is not the file: Tuurio writes it only into the templates for an existing client, which
     * the guided way never asks for; the top of a creation holds `.env.example` without credentials.
     * Only this one path counts, so no other file of the answer is ever read as credentials.
     *
     * @param mixed  $files     The member `files`.
     * @param string $framework The framework the binding named to Tuurio, of the form
     *                          {@see self::FRAMEWORK_PATTERN}.
     *
     * @return array<string, string> Its entries by name; empty if there is none.
     */
    private static function envFile(mixed $files, string $framework): array
    {
        if (!is_array($files)) {
            return [];
        }
        $path = 'apps/' . strtolower(str_replace('_', '-', $framework)) . '/.env';
        foreach ($files as $file) {
            if (is_array($file) && ($file['path'] ?? null) === $path && is_string($file['content'] ?? null)) {
                $entries = [];
                foreach (preg_split('/\r?\n/', $file['content']) ?: [] as $line) {
                    if (preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/D', $line, $match) === 1) {
                        $entries[$match[1]] = $match[2];
                    }
                }
                return $entries;
            }
        }
        return [];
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
     * Runs one step of the guided way under the lock of the steps.
     *
     * The lock is held from the step's first request to Tuurio to its last write and released only if it
     * is still the own one; a store that fails on releasing leaves it to expire after
     * {@see self::STEP_SECONDS}.
     *
     * @param string                       $target The setup page.
     * @param UserMessage                  $busy   The message if another step holds the lock.
     * @param \Closure(): ResponseInterface $step   The step.
     *
     * @return ResponseInterface The step's answer, or the redirect with the message if another step runs.
     *
     * @throws \RuntimeException If the store fails or the step throws.
     */
    private function oneStep(string $target, UserMessage $busy, \Closure $step): ResponseInterface
    {
        $owner = bin2hex($this->random->bytes(16));
        if (!$this->store->add(self::STEP_KEY, $owner, self::STEP_SECONDS)) {
            return $this->responses->withMessage($target, $busy);
        }
        try {
            return $step();
        } finally {
            try {
                if ($this->store->get(self::STEP_KEY) === $owner) {
                    $this->store->delete(self::STEP_KEY);
                }
            } catch (\RuntimeException) {
                // The lock expires on its own.
            }
        }
    }
    /**
     * Takes the run out of the store only if it is still stored exactly so, in one indivisible step.
     *
     * The run is replaced by a value no reader takes for a run, which is then removed; a run cancelled,
     * replaced or ended meanwhile stays as it is.
     *
     * @param string $encoded The run as this step read or wrote it last.
     *
     * @return bool True if the run was still stored so and is now taken out.
     *
     * @throws \RuntimeException If the store fails.
     */
    private function takeIfCurrent(string $encoded): bool
    {
        $taken = self::TAKEN_PREFIX . bin2hex($this->random->bytes(16));
        if (!$this->store->replace(GuidedRun::KEY, $encoded, $taken, self::STEP_SECONDS)) {
            return \false;
        }
        if ($this->store->get(GuidedRun::KEY) === $taken) {
            $this->store->delete(GuidedRun::KEY);
        }
        return \true;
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

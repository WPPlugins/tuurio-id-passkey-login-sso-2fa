<?php

/**
 * Check D10 of the diagnosis: the test sign-in of an administrator, step by step.
 *
 * Use case UC-03 (D10). Requirements ANF-KERN-622 (the administrator signs in afresh at Tuurio; the
 * result of every step is shown: forwarding, return, redemption of the code, check of the ID token;
 * no link and no website session changes), ANF-KERN-201 (2) (the test sign-in creates no website
 * session and changes none) and ANF-KERN-621 (only administrators); the flow is the
 * sign-in's, {@see AuthorizationFlows}.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * Runs a flow of its own purpose ({@see FlowPurpose::TestSignIn}) with `prompt=login` and
 * `max_age=1`, so Tuurio asks the person to sign in again; the sign-in hands its return to
 * {@see self::complete()} or {@see self::failed()}.
 *
 * Neither method touches a session or a link: the result is kept for the administrator who started
 * it in the short-lived store and shown on the diagnosis page. The step of a failure follows from what
 * failed: an error in the return or a flow that no longer fits is the return; Tuurio's answer to the
 * code, an unreachable Tuurio or a missing secret is the redemption; everything about the ID token and
 * its key is its check.
 *
 * Example, on the binding's diagnosis page:
 *
 * ```php
 * $response = $testSignIn->start($request, $diagnosisPageUrl) ?? $forbidden;
 * $result = $testSignIn->result();
 * ```
 */
final class TestSignIn
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D10';
    /**
     * How long a result stays for the administrator.
     */
    public const RESULT_SECONDS = 3600;
    /**
     * Value of the flow that names the identifier of the administrator's account.
     */
    private const OWNER_ID = 'owner_id';
    /**
     * Value of the flow that names the pool of the administrator's account.
     */
    private const OWNER_POOL = 'owner_pool';
    /**
     * Reasons of a failure that belong to the redemption of the code.
     */
    private const REDEEM_REASONS = ['Client secret is not readable', 'No client secret is stored', 'Token answer has no valid ID token', 'Token endpoint answered with an error'];
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the test sign-in.
     *
     * @param CoreSettings       $settings  The connection.
     * @param AuthorizationFlows $flows     The flows of the sign-in.
     * @param HostSessions       $sessions  The current session, only read.
     * @param AccountDirectory   $accounts  The rights of its account.
     * @param SiteContext        $site      The website and the current request.
     * @param ShortLivedStore    $store     Holds the result.
     * @param CoreResponses      $responses Builder of redirects.
     * @param Clock              $clock     The current time.
     * @param LoggerInterface    $logger    The binding's log.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly SiteContext $site, private readonly ShortLivedStore $store, private readonly CoreResponses $responses, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Starts the test sign-in.
     *
     * The binding calls it only for a form `POST` with a valid protection value (ANF-KERN-429).
     *
     * @param ServerRequestInterface $browser        The browser's request.
     * @param string                 $diagnosisPage  The address of the diagnosis page on this website,
     *                                               where the test returns to.
     *
     * @return ResponseInterface|null The redirect to Tuurio, or to the diagnosis page if the test
     *                                failed at the first step; null if the person is no administrator
     *                                of the installation.
     */
    public function start(ServerRequestInterface $browser, string $diagnosisPage): ?ResponseInterface
    {
        $account = \TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts);
        if ($account === null) {
            $this->logger->notice('tuurio-id.test-sign-in.refused', ['reason' => 'no administrator of the installation']);
            return null;
        }
        $connection = $this->settings->connection();
        if ($connection === null) {
            return $this->finish($account, new \TuurioId\Core\Diagnostics\Api\TestSignInResult('redirect', 'The website is not connected', $this->clock->now()), $diagnosisPage);
        }
        try {
            $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::TestSignIn, $this->site->currentSite(), $diagnosisPage, $this->site->accountPool(), null, $this->site->pageLanguage(), \false, [self::OWNER_ID => $account->id, self::OWNER_POOL => $account->pool], 1), $browser);
        } catch (OidcFailure $failure) {
            return $this->finish($account, new \TuurioId\Core\Diagnostics\Api\TestSignInResult('redirect', $failure->getMessage(), $this->clock->now()), $diagnosisPage);
        }
        $this->logger->info('tuurio-id.test-sign-in.started', ['account' => $account->id, 'pool' => $account->pool]);
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Completes a test sign-in whose every step passed.
     *
     * @param VerifiedSignIn $verified The completed flow.
     *
     * @return ResponseInterface The redirect to the diagnosis page.
     */
    public function complete(VerifiedSignIn $verified): ResponseInterface
    {
        return $this->finish(self::owner($verified->context->values), new \TuurioId\Core\Diagnostics\Api\TestSignInResult(null, '', $this->clock->now()), $verified->context->target);
    }
    /**
     * Records a test sign-in that failed after its flow was found.
     *
     * @param OidcFailure $failure The failure, with the flow's context.
     *
     * @return ResponseInterface The redirect to the diagnosis page, or to the home page if the failure
     *                           has no context.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        $context = $failure->context;
        if ($context === null) {
            return $this->responses->redirect($this->site->currentSite()->homeUrl);
        }
        return $this->finish(self::owner($context->values), new \TuurioId\Core\Diagnostics\Api\TestSignInResult(self::stepOf($failure), $failure->getMessage(), $this->clock->now()), $context->target);
    }
    /**
     * Returns the last result of the administrator of the current session.
     *
     * @return TestSignInResult|null The result, or null if there is none or the person is no
     *                               administrator.
     *
     * @phpstan-impure
     */
    public function result(): ?\TuurioId\Core\Diagnostics\Api\TestSignInResult
    {
        $account = \TuurioId\Core\Diagnostics\Api\Diagnosis::administrator($this->sessions, $this->accounts);
        if ($account === null) {
            return null;
        }
        try {
            $stored = $this->store->get(self::key($account));
            return $stored === null ? null : \TuurioId\Core\Diagnostics\Api\TestSignInResult::decode($stored);
        } catch (InvalidInput|\RuntimeException) {
            return null;
        }
    }
    /**
     * Tells which step a failure belongs to.
     *
     * @param OidcFailure $failure The failure.
     *
     * @return string One of {@see TestSignInResult::STEPS} except `redirect`.
     */
    public static function stepOf(OidcFailure $failure): string
    {
        $reason = $failure->getMessage();
        return match (\true) {
            $failure->kind === FailureKind::Cancelled => 'return',
            $failure->providerError !== null => 'redeem',
            $failure->kind === FailureKind::Expired => 'return',
            $failure->kind === FailureKind::Unreachable, $failure->kind === FailureKind::NotConfigured, in_array($reason, self::REDEEM_REASONS, \true) => 'redeem',
            str_starts_with($reason, 'ID token'), str_starts_with($reason, 'Token '), str_starts_with($reason, 'Key set') => 'token',
            default => 'return',
        };
    }
    /**
     * Stores a result and leads back to the diagnosis page.
     *
     * @param AccountRef|null  $owner  The administrator's account; null if the flow names none, so
     *                                 the result is only logged.
     * @param TestSignInResult $result The result.
     * @param string           $target The diagnosis page.
     *
     * @return ResponseInterface The redirect.
     */
    private function finish(?AccountRef $owner, \TuurioId\Core\Diagnostics\Api\TestSignInResult $result, string $target): ResponseInterface
    {
        try {
            if ($owner !== null) {
                $this->store->put(self::key($owner), $result->encode(), self::RESULT_SECONDS);
            }
        } catch (\RuntimeException) {
            // The result is lost; the log below still names it.
        }
        $who = $owner === null ? [] : ['account' => $owner->id, 'pool' => $owner->pool];
        $this->logger->info('tuurio-id.test-sign-in.result', $who + ['failed_step' => $result->failedStep, 'reason' => $result->reason]);
        return $this->responses->redirect($this->site->currentSite()->contains($target) ? $target : $this->site->currentSite()->homeUrl);
    }
    /**
     * Returns the administrator a flow was started for.
     *
     * @param array<string, string> $values The flow's values.
     *
     * @return AccountRef|null The account, or null if the flow names none or no valid one.
     */
    private static function owner(array $values): ?AccountRef
    {
        try {
            return new AccountRef($values[self::OWNER_ID] ?? '', $values[self::OWNER_POOL] ?? '');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns the key of an administrator's result.
     *
     * @param AccountRef $owner The account.
     *
     * @return string The key.
     */
    private static function key(AccountRef $owner): string
    {
        return 'tuurio-id:test-sign-in:' . hash('sha256', $owner->pool . "\x00" . $owner->id);
    }
}

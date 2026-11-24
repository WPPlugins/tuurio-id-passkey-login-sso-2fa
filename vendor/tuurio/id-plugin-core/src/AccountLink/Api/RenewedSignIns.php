<?php

/**
 * The renewed Tuurio sign-in for a confirmation link opened in another browser, and the proof it leaves
 * in that browser.
 *
 * Use case UC-11 F5. Requirements ANF-KERN-108 (a link opened in another browser needs a fresh sign-in
 * with the same Tuurio account; the browser may have no session at all), ANF-KERN-201 (a renewed
 * sign-in that continues a session gives it a new identifier), ANF-KERN-421 (`prompt=login` with
 * `max_age`; afterwards only an `auth_time` at most 5 minutes old) and ANF-KERN-136 (a logout from
 * Tuurio makes the proof ineffective).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\Reauthentication;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Starts the sign-in with `prompt=login`, keeps its result for the browser that started it, and tells
 * whether a decision may rest on it.
 *
 * The proof lives in the short-lived store under the fingerprint of the browser's binding cookie and
 * the purpose, only as long as the sign-in is fresh. It holds no token. The system binding lets the
 * return go through {@see \TuurioId\Core\Session\Api\SignIn::complete()}, which hands flows of purpose
 * {@see FlowPurpose::RenewedSignIn} to {@see self::complete()}.
 *
 * Decisions about accounts with backend access do not use it: they are critical operations with the
 * renewed sign-in and the four-eyes approval of {@see \TuurioId\Core\Protection\Api\CriticalOperations}
 * (ANF-KERN-422, ANF-KERN-423).
 *
 * Example:
 *
 * ```php
 * if ($renewed->proof($request, 'link_confirmation') === null) {
 *     return $renewed->start($request, $confirmationPage, 'link_confirmation');
 * }
 * ```
 */
final class RenewedSignIns
{
    /**
     * Prefix of the proof's key in the short-lived store.
     */
    private const PREFIX = 'tuurio-id:renewed-sign-in:';
    /**
     * Pattern of a purpose.
     */
    private const PURPOSE_PATTERN = '/^[a-z][a-z0-9_]{0,31}$/D';
    /**
     * The marks of logouts from Tuurio.
     */
    private readonly LogoutMarks $logoutMarks;
    /**
     * The PSR-3 log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service.
     *
     * @param CoreSettings       $settings  The settings.
     * @param AuthorizationFlows $flows     Flows to Tuurio.
     * @param HostSessions       $sessions  The host's sessions.
     * @param ShortLivedStore    $store     Holds the proofs.
     * @param SiteContext        $site      The website.
     * @param CoreResponses      $responses Builder of redirects.
     * @param RandomSource       $random    Source of a new binding cookie.
     * @param Clock              $clock     The clock.
     * @param LoggerInterface    $logger    The log.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly SiteContext $site, private readonly CoreResponses $responses, private readonly RandomSource $random, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->logoutMarks = new LogoutMarks($store);
    }
    /**
     * Starts a renewed sign-in.
     *
     * @param ServerRequestInterface $request    The person's request.
     * @param string                 $returnPage The page to return to; the start page if it is no page
     *                                           of this website.
     * @param string                 $purpose    What the proof is for, for example `link_confirmation`.
     *
     * @return ResponseInterface The redirect to Tuurio, or back to the page with a message.
     *
     * @throws \InvalidArgumentException If the purpose has no valid form.
     */
    public function start(ServerRequestInterface $request, string $returnPage, string $purpose): ResponseInterface
    {
        if (preg_match(self::PURPOSE_PATTERN, $purpose) !== 1) {
            throw new \InvalidArgumentException('Purpose of a renewed sign-in has no valid form');
        }
        $site = $this->site->currentSite();
        $target = $site->contains($returnPage) ? $returnPage : $site->homeUrl;
        $connection = $this->settings->connection();
        if ($connection === null) {
            return $this->responses->withMessage($target, UserMessage::SignInUnavailable);
        }
        $binding = BrowserBinding::fromRequest($request);
        if ($binding === null) {
            // The flow keeps the browser's binding cookie; a new one is chosen here so that the proof
            // can name it.
            $binding = Base64Url::encode($this->random->bytes(32));
            $request = $request->withCookieParams([BrowserBinding::COOKIE => $binding] + $request->getCookieParams());
        }
        $current = $this->sessions->current();
        try {
            $start = $this->flows->start($connection, new FlowRequest(FlowPurpose::RenewedSignIn, $site, $target, $current?->account->pool ?? $this->site->accountPool(), null, $this->site->pageLanguage(), \false, ['purpose' => $purpose, 'binding' => BrowserBinding::fingerprint($binding), 'session' => $current->id ?? ''], Reauthentication::MAX_AGE_SECONDS), $request);
        } catch (OidcFailure $failure) {
            $this->logger->warning('tuurio-id.renewed-sign-in.not-started', ['kind' => $failure->kind->value]);
            return $this->responses->withMessage($target, $failure->userMessage());
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Completes a renewed sign-in and keeps its proof for the browser.
     *
     * @param VerifiedSignIn $verified The completed flow of purpose {@see FlowPurpose::RenewedSignIn}.
     *
     * @return ResponseInterface The redirect to the page the sign-in began on.
     *
     * @throws \RuntimeException If the store or the host fails.
     */
    public function complete(VerifiedSignIn $verified): ResponseInterface
    {
        $context = $verified->context;
        $identity = $verified->identity;
        $purpose = $context->values['purpose'] ?? '';
        $binding = $context->values['binding'] ?? '';
        $sessionId = $context->values['session'] ?? '';
        if (preg_match(self::PURPOSE_PATTERN, $purpose) !== 1 || preg_match('/^[0-9a-f]{64}$/D', $binding) !== 1) {
            return $this->responses->withMessage($context->target, UserMessage::SignInExpired);
        }
        $now = $this->clock->now();
        if (!Reauthentication::isFresh($identity->authTime, $now)) {
            return $this->responses->withMessage($context->target, UserMessage::SignInExpired);
        }
        if ($sessionId !== '') {
            $current = $this->sessions->current();
            if ($current === null || $current->id !== $sessionId) {
                return $this->responses->withMessage($context->target, UserMessage::SignInExpired);
            }
            $sessionId = $this->sessions->rotate($current->id);
        }
        $record = ['iss' => $identity->tuurioAccount->issuer->value, 'sub' => $identity->tuurioAccount->subject, 'auth' => $identity->authTime, 'iat' => $identity->issuedAt, 'session' => $sessionId];
        if ($identity->sessionId !== null) {
            $record['sid'] = $identity->sessionId;
        }
        $this->store->put(self::PREFIX . $binding . ':' . $purpose, StrictJson::encode($record), max(1, $identity->authTime + Reauthentication::MAX_AGE_SECONDS + 1 - $now));
        $this->logger->info('tuurio-id.renewed-sign-in.completed', ['purpose' => $purpose, 'issuer' => $identity->tuurioAccount->issuer->value, 'subject' => $identity->tuurioAccount->subject]);
        return $this->responses->redirect($context->target);
    }
    /**
     * Answers a renewed sign-in that failed.
     *
     * @param OidcFailure $failure The failure of a flow of purpose {@see FlowPurpose::RenewedSignIn}.
     *
     * @return ResponseInterface The redirect to the page the sign-in began on, with a message.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        return $this->responses->withMessage($failure->context->target ?? $this->site->currentSite()->homeUrl, $failure->userMessage());
    }
    /**
     * Returns the fresh proof the browser holds for a purpose.
     *
     * @param ServerRequestInterface $request The browser's request.
     * @param string                 $purpose The purpose.
     *
     * @return RenewedProof|null The proof, or null if none is held, it is no longer fresh, or Tuurio
     *                           logged the person out since.
     *
     * @phpstan-impure
     */
    public function proof(ServerRequestInterface $request, string $purpose): ?\TuurioId\Core\AccountLink\Api\RenewedProof
    {
        $binding = BrowserBinding::fromRequest($request);
        if ($binding === null) {
            return null;
        }
        $stored = $this->store->get(self::PREFIX . BrowserBinding::fingerprint($binding) . ':' . $purpose);
        if ($stored === null) {
            return null;
        }
        try {
            $record = StrictJson::decodeObject($stored);
            $tuurioAccount = new TuurioAccountId(Issuer::fromString(StrictJson::requiredString($record, 'iss')), StrictJson::requiredString($record, 'sub'));
            $authTime = StrictJson::requiredInt($record, 'auth');
            $issuedAt = StrictJson::requiredInt($record, 'iat');
            $sessionId = StrictJson::requiredString($record, 'session');
            $sid = StrictJson::optionalString($record, 'sid');
        } catch (InvalidInput) {
            return null;
        }
        if (!Reauthentication::isFresh($authTime, $this->clock->now()) || $this->logoutMarks->covers($tuurioAccount, $sid, $issuedAt)) {
            return null;
        }
        return new \TuurioId\Core\AccountLink\Api\RenewedProof($tuurioAccount, $authTime, $sessionId === '' ? null : $sessionId);
    }
    /**
     * Removes the browser's proof for a purpose once the confirmation used it.
     *
     * @param ServerRequestInterface $request The browser's request.
     * @param string                 $purpose The purpose.
     */
    public function forget(ServerRequestInterface $request, string $purpose): void
    {
        $binding = BrowserBinding::fromRequest($request);
        if ($binding !== null) {
            $this->store->delete(self::PREFIX . BrowserBinding::fingerprint($binding) . ':' . $purpose);
        }
    }
}

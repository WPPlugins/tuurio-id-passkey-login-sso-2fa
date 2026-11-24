<?php

/**
 * Sign-out of the website, with the person's choice about the sign-out at Tuurio.
 *
 * Use case UC-13, steps 1 to 5, errors F1 to F3. Requirements ANF-KERN-204 (the website session is
 * invalid on the server at once), ANF-KERN-205 (then the question; a sign-out flow of its own, bound
 * to the browser, valid for 10 minutes, once; only "Yes" leads to the form to Tuurio with
 * `id_token_hint` and the registered return page), ANF-KERN-208 (the ID token is gone with the end of
 * the flow: "Yes", "No", cancellation or expiry), ANF-KERN-429 (the answer is a form with a
 * protection value; a link changes nothing), ANF-KERN-501, ANF-KERN-610 and ANF-KERN-613. UC-13 step 6 and F5
 * with ANF-KERN-205 and ANF-KERN-631: the
 * sign-out at Tuurio is confirmed only after a checked return to this browser.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\EndSessionRequests;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Session\Internal\LogoutMarkers;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Session\Internal\SignOutFlow;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Ends the website session first and keeps the person's choice about Tuurio for 10 minutes.
 *
 * The system binding calls {@see self::signOut()} when the person chooses "Sign out" through the
 * host's own sign-out, which the host protects against forged requests, and {@see self::answer()} for
 * the form of the question. Ending the website session is the flow's effective step: it happens before
 * anything else and is never undone, and a check that renews the session at the same moment cannot
 * keep it ({@see self::endWithRenewals()}). The sign-out flow is kept with the form's protection value
 * ({@see FormTokens}), so taking the value once also ends the flow and removes the ID token: after
 * "Yes" once the form to Tuurio is built, after "No" at once, after cancellation or 10 minutes with
 * the entry's expiry. If the flow cannot be kept, the person is signed out of the website all the
 * same and told that the sign-out at Tuurio is not confirmed. The sign-out at
 * Tuurio goes to the connection that was in place when the website session ended; if the connection
 * changed meanwhile, the answer "Yes" is refused.
 *
 * Module description: see {@see SessionModule}.
 */
final class SignOut
{
    /**
     * Purpose of the question's form.
     */
    public const PURPOSE = 'sign_out';
    /**
     * Validity of the sign-out flow: 10 minutes (ANF-KERN-205).
     */
    public const FLOW_SECONDS = 600;
    /**
     * Name of the field that carries the answer.
     */
    public const CHOICE_FIELD = 'tuurio-id-choice';
    /**
     * Answer "Yes": also sign out of Tuurio.
     */
    public const CHOICE_YES = 'yes';
    /**
     * Answer "No": only this website.
     */
    public const CHOICE_NO = 'no';
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Purpose of the return proof: the value Tuurio hands back as `state` (ANF-KERN-205).
     */
    public const RETURN_PURPOSE = 'sign_out_return';
    /**
     * Name of the parameter that carries the return proof back from Tuurio (STD-103 section 2).
     */
    public const STATE_PARAMETER = 'state';
    /**
     * Seconds the confirmation of a checked return waits for the page without the value in the
     * address.
     */
    public const CONFIRMED_SECONDS = 60;
    /**
     * Prefix of the key under which a checked return waits for its page, followed by the fingerprint
     * of the browser's binding.
     */
    private const CONFIRMED_PREFIX = 'tuurio-id:sign-out:confirmed:';
    /**
     * Marks of ended sessions.
     */
    private readonly LogoutMarkers $markers;
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the sign-out.
     *
     * @param CoreSettings       $settings   The settings.
     * @param ProviderDirectory  $provider   The tenant's checked discovery, for the service's name.
     * @param EndSessionRequests $endSession Builds the form to Tuurio.
     * @param HostSessions       $sessions   The host's sessions.
     * @param FormTokens         $formTokens Protection values that keep the sign-out flow.
     * @param SiteContext        $site       The website and the current request.
     * @param ShortLivedStore    $store      Holds the marks of ended sessions.
     * @param CoreResponses      $responses  Builder of redirects.
     * @param LoggerInterface    $logger     The log.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly ProviderDirectory $provider, private readonly EndSessionRequests $endSession, private readonly HostSessions $sessions, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly ShortLivedStore $store, private readonly CoreResponses $responses, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->markers = new LogoutMarkers($store);
    }
    /**
     * Ends the current website session and prepares the question.
     *
     * @param ServerRequestInterface $request The person's sign-out request.
     *
     * @return SignOutQuestion What the binding shows next.
     *
     * @throws \RuntimeException If the host cannot end the session; then no question is prepared, and
     *                           the mark on the session's fixed key, if written, ends the session on
     *                           its next request.
     */
    public function signOut(ServerRequestInterface $request): \TuurioId\Core\Session\Api\SignOutQuestion
    {
        $current = $this->sessions->current();
        if ($current === null) {
            return \TuurioId\Core\Session\Api\SignOutQuestion::none();
        }
        if ($current->record === null) {
            return \TuurioId\Core\Session\Api\SignOutQuestion::notThroughTuurio();
        }
        try {
            $record = SessionRecord::decode($current->record);
        } catch (InvalidInput) {
            $record = null;
        }
        $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
        $this->endWithRenewals($current->id, $record, $logContext);
        $this->logger->info('tuurio-id.sign-out.website-session-ended', $logContext);
        $connection = $this->settings->connection();
        if ($record === null || $connection === null || !$connection->issuer->equals($record->tuurioAccount->issuer->value)) {
            $this->logger->notice('tuurio-id.sign-out.no-question', ['reason' => 'record unreadable or connection changed'] + $logContext);
            return \TuurioId\Core\Session\Api\SignOutQuestion::signedOut(UserMessage::SignOutNotConfirmed);
        }
        try {
            $flow = new SignOutFlow($connection->issuer, $connection->clientId, $record->idToken, $this->site->currentSite()->postLogoutUrl, $this->site->pageLanguage());
            $formToken = $this->formTokens->issue($request, self::PURPOSE, $flow->encode(), self::FLOW_SECONDS);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.sign-out.no-question', ['reason' => 'sign-out flow could not be kept', 'error' => $failure::class] + $logContext);
            return \TuurioId\Core\Session\Api\SignOutQuestion::signedOut(UserMessage::SignOutNotConfirmed);
        }
        return \TuurioId\Core\Session\Api\SignOutQuestion::ask($formToken, $this->provider->signInButton($connection->issuer)->serviceName());
    }
    /**
     * Ends the website session and every session renewed from it at the same moment.
     *
     * With a readable record it first raises a mark on the session's fixed key
     * ({@see SessionRecord::lineageKey()}) that covers every ID token ({@see LogoutMarkers::EVERY_TOKEN}),
     * then ends the session read, and only then looks up the other sessions of that key and ends them.
     * A check renews a session only while that session still exists and in one indivisible step, as
     * the binding contract of {@see HostSessions::renew()} requires: a renewal before the end leaves its
     * new identifier for the look-up, and none can begin after the end, however long the sign-out takes
     * in between. Should a binding renew in two steps, the renewal still looks for the mark after its
     * write and ends the renewed session itself, whenever Tuurio issued its ID token, as long as the
     * mark exists; beyond the case derived at {@see LogoutMarkers::EVERY_TOKEN} no session escapes the
     * sign-out (ANF-KERN-204).
     * The key is new with every sign-in, so the mark never refuses a later sign-in. If the mark or the
     * look-up fails, the session read ends all the same and a warning is logged; a
     * mark already written ends any other session of the key on its next request.
     *
     * @param string                $sessionId  The session read.
     * @param SessionRecord|null    $record     Its record; null if unreadable.
     * @param array<string, string> $logContext Context of the log entries.
     *
     * @throws \RuntimeException If the host cannot end a session.
     */
    private function endWithRenewals(string $sessionId, ?SessionRecord $record, array $logContext): void
    {
        if ($record === null) {
            $this->sessions->end($sessionId);
            return;
        }
        $lineageKey = SessionRecord::lineageKey($record->lineage);
        try {
            $this->markers->raiseFor($lineageKey, LogoutMarkers::EVERY_TOKEN);
        } catch (\RuntimeException $failure) {
            $this->logger->warning('tuurio-id.sign-out.renewals-not-covered', ['error' => $failure::class] + $logContext);
        }
        $this->sessions->end($sessionId);
        try {
            $renewedIds = $this->sessions->findByLookupKey($lineageKey);
        } catch (\RuntimeException $failure) {
            $this->logger->warning('tuurio-id.sign-out.renewals-not-covered', ['error' => $failure::class] + $logContext);
            $renewedIds = [];
        }
        foreach ($renewedIds as $renewedId) {
            $this->sessions->end($renewedId);
        }
    }
    /**
     * Acts on the answer to the question.
     *
     * After "No" the person stays on the website, signed out (UC-13 step 4a); a page of the binding
     * named for it confirms the choice with {@see UserMessage::SignOutStayedSignedIn}, so the person
     * sees that the website session ended and the one at Tuurio goes on.
     *
     * @param ServerRequestInterface $request  The form submission.
     * @param string|null            $stayPage The page of this website that confirms "No", or null for
     *                                         the start page without a message; a page of another
     *                                         website counts as none.
     *
     * @return SignOutAnswer The form to Tuurio after "Yes"; otherwise a redirect: after "No" to the page
     *                       that confirms it or to the start page, to the sign-in page with a fixed
     *                       message in every other case.
     */
    public function answer(ServerRequestInterface $request, ?string $stayPage = null): \TuurioId\Core\Session\Api\SignOutAnswer
    {
        $site = $this->site->currentSite();
        try {
            try {
                $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::CHOICE_FIELD], self::MAX_BODY_BYTES);
            } catch (InvalidInput $invalid) {
                return $this->expired($site, $invalid->getMessage());
            }
            $data = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
            if ($data === null) {
                return $this->expired($site, 'protection value missing, used, expired or from another browser');
            }
            $flow = SignOutFlow::decode($data);
            $choice = $fields[self::CHOICE_FIELD] ?? null;
            if ($choice === self::CHOICE_NO) {
                $this->logger->info('tuurio-id.sign-out.completed', ['tuurio' => \false]);
                return \TuurioId\Core\Session\Api\SignOutAnswer::redirect($stayPage !== null && $site->contains($stayPage) ? $this->responses->withMessage($stayPage, UserMessage::SignOutStayedSignedIn) : $this->responses->redirect($site->homeUrl));
            }
            if ($choice !== self::CHOICE_YES) {
                return $this->expired($site, 'answer is neither yes nor no');
            }
            return $this->toTuurio($request, $site, $flow);
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-out.unexpected-error', ['error' => $unexpected::class]);
            return \TuurioId\Core\Session\Api\SignOutAnswer::redirect($this->responses->toSignInPage($site, UserMessage::SignOutNotConfirmed));
        }
    }
    /**
     * Builds the form to Tuurio for the answer "Yes".
     *
     * Before the form, the core keeps a return proof of its own: a value bound to this browser, used
     * once, valid for 10 minutes, without the ID token, naming the connection and the return page
     * ({@see FormTokens}). Tuurio hands it back as `state`; only that confirms the sign-out at Tuurio
     * ({@see self::returned()}). The form itself proves nothing: the log says it was prepared.
     *
     * @param ServerRequestInterface $request The answer "Yes", for the browser's binding.
     * @param SiteAddress            $site    The website address.
     * @param SignOutFlow            $flow    The sign-out flow.
     *
     * @return SignOutAnswer The form, or the message that the sign-out at Tuurio is not confirmed.
     */
    private function toTuurio(ServerRequestInterface $request, SiteAddress $site, SignOutFlow $flow): \TuurioId\Core\Session\Api\SignOutAnswer
    {
        $connection = $this->settings->connection();
        if (!$this->unchanged($connection, $flow)) {
            $this->logger->notice('tuurio-id.sign-out.not-confirmed', ['reason' => 'connection changed since the website session ended']);
            return \TuurioId\Core\Session\Api\SignOutAnswer::redirect($this->responses->toSignInPage($site, UserMessage::SignOutNotConfirmed));
        }
        try {
            $proof = $this->formTokens->issue($request, self::RETURN_PURPOSE, StrictJson::encode(['issuer' => $connection->issuer->value, 'client_id' => $connection->clientId, 'return' => $flow->postLogoutUrl]), self::FLOW_SECONDS);
            $form = $this->endSession->formFor($connection, $flow->idToken, $flow->postLogoutUrl, $flow->language, $proof->value);
        } catch (OidcFailure $failure) {
            $this->logger->notice('tuurio-id.sign-out.not-confirmed', ['kind' => $failure->kind->value, 'reason' => $failure->getMessage()]);
            return \TuurioId\Core\Session\Api\SignOutAnswer::redirect($this->responses->toSignInPage($site, UserMessage::SignOutNotConfirmed));
        }
        $this->logger->info('tuurio-id.sign-out.request-prepared', ['tuurio' => \true]);
        return \TuurioId\Core\Session\Api\SignOutAnswer::toTuurio($form, [$proof->bindingCookie]);
    }
    /**
     * Checks the return from Tuurio's sign-out on the registered return page (UC-13 step 6, F5).
     *
     * A return with `state` is checked against the return proof of this browser: the value must be
     * known, unused, not expired, from this browser, for the connection in place and for this return
     * page. A fitting return is confirmed once and logged; either way the answer leads to the same
     * page without the value, so that it does not stay in the address. That page shows "also signed out"
     * only if the confirmation of this browser waits for it, taken once; a direct call, a reload, a
     * missing, wrong, expired or spent value, or another browser show that the sign-out at Tuurio is
     * not confirmed. A missing return proves no fault at Tuurio, so nothing is logged as failed there.
     * A person still signed in to the website who calls the page is led home: the page claims no
     * sign-out that did not happen.
     *
     * @param ServerRequestInterface $request The request of the return page.
     *
     * @return ResponseInterface|UserMessage The redirect to the page without the value or home, or the message
     *                                       the page shows: {@see UserMessage::SignOutConfirmed} or
     *                                       {@see UserMessage::SignOutReturnNotConfirmed}.
     */
    public function returned(ServerRequestInterface $request): ResponseInterface|UserMessage
    {
        try {
            try {
                $state = FormFields::read($request->getUri()->getQuery(), [self::STATE_PARAMETER])[self::STATE_PARAMETER] ?? null;
            } catch (InvalidInput) {
                // A value given twice is no return of this browser; it is checked like a wrong one.
                $state = '';
            }
            $binding = BrowserBinding::fromRequest($request);
            $returnPage = $this->site->currentSite()->postLogoutUrl;
            if ($state !== null) {
                // Only this browser spends its proof; a return of the value in another browser
                // leaves it for the right one (ANF-KERN-205: only a fitting return uses it).
                // The connection and the return page are checked before the proof is spent, so that
                // a return that does not fit leaves it for the one that does.
                $data = $this->formTokens->redeemFromItsBrowser($request, self::RETURN_PURPOSE, $state, fn(string $proof): bool => $this->returnFits($proof, $returnPage));
                if ($data !== null && $binding !== null) {
                    $this->store->put(self::CONFIRMED_PREFIX . BrowserBinding::fingerprint($binding), '1', self::CONFIRMED_SECONDS);
                    $this->logger->info('tuurio-id.sign-out.confirmed', ['tuurio' => \true]);
                } else {
                    $this->logger->notice('tuurio-id.sign-out.return-not-confirmed', ['reason' => 'return proof missing, used, expired, from another browser or for another connection']);
                }
                return $this->responses->redirect($returnPage);
            }
            if ($binding !== null && $this->store->take(self::CONFIRMED_PREFIX . BrowserBinding::fingerprint($binding)) !== null) {
                return UserMessage::SignOutConfirmed;
            }
            // Someone still signed in who calls the page has not signed out: the page says nothing of
            // the kind and leads home; it ends no session either.
            if ($this->sessions->current() !== null) {
                return $this->responses->redirect($this->site->currentSite()->homeUrl);
            }
        } catch (\Throwable $unexpected) {
            $this->logger->error('tuurio-id.sign-out.unexpected-error', ['error' => $unexpected::class]);
        }
        return UserMessage::SignOutReturnNotConfirmed;
    }
    /**
     * Tells whether a return proof belongs to the connection in place and to this return page.
     *
     * @param string $data       The data of the return proof.
     * @param string $returnPage The registered return page of the current website address.
     *
     * @return bool True if tenant domain, client ID and return page are those of the proof.
     */
    private function returnFits(string $data, string $returnPage): bool
    {
        try {
            $proof = StrictJson::decodeObject($data);
            $connection = $this->settings->connection();
            return $connection !== null && $connection->issuer->equals(StrictJson::requiredString($proof, 'issuer')) && hash_equals($connection->clientId, StrictJson::requiredString($proof, 'client_id')) && hash_equals($returnPage, StrictJson::requiredString($proof, 'return'));
        } catch (InvalidInput) {
            return \false;
        }
    }
    /**
     * Tells whether the connection is still the one of the sign-out flow.
     *
     * @param Connection|null $connection The connection now.
     * @param SignOutFlow     $flow       The sign-out flow.
     *
     * @return bool True if tenant domain and client ID are unchanged.
     *
     * @phpstan-assert-if-true Connection $connection
     */
    private function unchanged(?Connection $connection, SignOutFlow $flow): bool
    {
        return $connection !== null && $connection->issuer->equals($flow->issuer->value) && $connection->clientId === $flow->clientId;
    }
    /**
     * Answers a question that can no longer be answered.
     *
     * @param SiteAddress $site   The website address.
     * @param string      $reason Why, for the log.
     *
     * @return SignOutAnswer The redirect to the sign-in page with {@see UserMessage::SignOutExpired}.
     */
    private function expired(SiteAddress $site, string $reason): \TuurioId\Core\Session\Api\SignOutAnswer
    {
        $this->logger->notice('tuurio-id.sign-out.question-expired', ['reason' => $reason]);
        return \TuurioId\Core\Session\Api\SignOutAnswer::redirect($this->responses->toSignInPage($site, UserMessage::SignOutExpired));
    }
}

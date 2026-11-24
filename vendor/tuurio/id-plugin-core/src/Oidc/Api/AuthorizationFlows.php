<?php

/**
 * Flows to Tuurio: the authorization request and its return.
 *
 * Use case UC-12, steps 1 to 5. Requirements ANF-KERN-301 (authorization code with PKCE S256,
 * `state` and `nonce`, scopes `openid email profile`; if Tuurio refuses them with `invalid_scope`,
 * one restart without `profile`), ANF-KERN-143 (after a sign-in the name from
 * UserInfo of the same `sub`), ANF-KERN-302, ANF-KERN-303, ANF-KERN-304,
 * ANF-KERN-305, ANF-KERN-307 (one tenant domain), ANF-KERN-311 (`login_hint`), ANF-KERN-312,
 * ANF-KERN-613 (`ui_locales`), ANF-KERN-136 (the flow relies on the connection it began with),
 * ANF-KERN-207 (`prompt=none`), ANF-KERN-206 and ANF-KERN-421 (`prompt=login` with `max_age` for a
 * fresh or renewed sign-in), and the requirements of the system bindings that lock the sign-in through
 * Tuurio in a state of their system, for example ANF-WP-210 ({@see SignInBlock}).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Oidc\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ClientSecretSource;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SignInBlock;
use TuurioId\Core\Oidc\Internal\CallbackParameters;
use TuurioId\Core\Oidc\Internal\FlowRecord;
use TuurioId\Core\Oidc\Internal\HttpFetcher;
use TuurioId\Core\Oidc\Internal\IdTokenValidator;
use TuurioId\Core\Oidc\Internal\KeySetLoader;
use TuurioId\Core\Oidc\Internal\LanguageTags;
use TuurioId\Core\Oidc\Internal\SignatureVerifier;
use TuurioId\Core\Oidc\Internal\TokenExchange;
use TuurioId\Core\Oidc\Internal\UserInfoName;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
/**
 * Starts a flow and completes it once.
 *
 * Start: 256-bit random values for `state`, `nonce` and the PKCE verifier; the flow record goes to the
 * short-lived store for 30 minutes under the digest of `state`, with the fingerprint of the browser
 * binding. Return: `state` first; the record is taken from the store in one indivisible step, so of
 * two returns with the same `state` only one continues, and the
 * record is gone whether the flow then succeeds or not (ANF-KERN-302). Only then are the browser,
 * Tuurio's error, the code and the unchanged connection checked; the code is redeemed exactly once
 * and the ID token checked completely.
 *
 * Without PHP's OpenSSL extension no flow starts, whatever its purpose: the ID token could not be
 * checked on the return. This class is the one place every flow starts.
 *
 * While the binding reports a block of the sign-in ({@see SignInBlock}), no flow starts and none
 * completes, except for the two purposes of a session that already runs ({@see self::FREE_PURPOSES}):
 * its check and the renewed sign-in for a critical operation. A flow that began before the block is
 * refused on its return, after its record is taken, so it cannot be tried again.
 *
 * Module description: see {@see OidcModule}.
 */
final class AuthorizationFlows
{
    /**
     * Validity of a flow: 30 minutes ("Fristen Block 3").
     */
    public const FLOW_SECONDS = 1800;
    /**
     * The purposes a block of the sign-in leaves free: those of a session that already runs.
     */
    public const FREE_PURPOSES = [\TuurioId\Core\Oidc\Api\FlowPurpose::SessionCheck, \TuurioId\Core\Oidc\Api\FlowPurpose::Reauthentication];
    /**
     * Exchanges the code at the token endpoint.
     */
    private readonly TokenExchange $exchange;
    /**
     * Checks the ID token.
     */
    private readonly IdTokenValidator $validator;
    /**
     * Reads the person's name from UserInfo.
     */
    private readonly UserInfoName $names;
    /**
     * Tells whether PHP's OpenSSL extension is loaded.
     *
     * @var \Closure(): bool
     */
    private readonly \Closure $openSslAvailable;
    /**
     * Creates the flows.
     *
     * @param ProviderDirectory  $provider The tenant's checked discovery.
     * @param HttpServices       $http     The binding's HTTP client and factories.
     * @param ShortLivedStore    $store    Holds flow records and the cached key set.
     * @param ClientSecretSource $secrets  The website's client secret.
     * @param BrowserBinding     $binding  Binding of flows to the browser.
     * @param RandomSource       $random   Secure random bytes.
     * @param Clock              $clock    The clock.
     * @param LoggerInterface    $logger   The log.
     * @param (\Closure(): bool)|null $openSslAvailable Tells whether PHP's OpenSSL extension is loaded;
     *                                                 null asks PHP, which is what every binding
     *                                                 does.
     * @param SignInBlock|null   $block    The binding's report that the sign-in must not be used now;
     *                                     null for a binding whose system has no such state.
     */
    public function __construct(private readonly \TuurioId\Core\Oidc\Api\ProviderDirectory $provider, HttpServices $http, private readonly ShortLivedStore $store, ClientSecretSource $secrets, private readonly BrowserBinding $binding, private readonly RandomSource $random, private readonly Clock $clock, LoggerInterface $logger, ?\Closure $openSslAvailable = null, private readonly ?SignInBlock $block = null)
    {
        $logger = GuardedLogger::around($logger);
        $this->openSslAvailable = $openSslAvailable ?? static fn(): bool => extension_loaded('openssl');
        $fetcher = new HttpFetcher($http);
        $this->exchange = new TokenExchange($fetcher, $secrets, $logger);
        $this->names = new UserInfoName($fetcher, $logger);
        $this->validator = new IdTokenValidator(new KeySetLoader($fetcher, $store, $clock, $logger), new SignatureVerifier());
    }
    /**
     * Starts a flow.
     *
     * @param Connection             $connection The website's connection.
     * @param FlowRequest            $request    Purpose, website address, target and hints.
     * @param ServerRequestInterface $browser    The browser's request, for the binding cookie.
     *
     * @return FlowStart The address of the authorization request and the binding cookie.
     *
     * @throws OidcFailure If PHP's OpenSSL extension is not loaded, the binding reports a block of the
     *                     sign-in for this purpose, the discovery is not available or the flow cannot be
     *                     stored.
     */
    public function start(Connection $connection, \TuurioId\Core\Oidc\Api\FlowRequest $request, ServerRequestInterface $browser): \TuurioId\Core\Oidc\Api\FlowStart
    {
        if (!($this->openSslAvailable)()) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Misconfigured, 'PHP extension OpenSSL is not loaded, so no flow starts');
        }
        if ($this->blocks($request->purpose)) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Blocked, 'The system binding reports a block of the sign-in, so no flow starts');
        }
        $metadata = $this->provider->metadata($connection->issuer);
        $state = Base64Url::encode($this->random->bytes(32));
        $nonce = Base64Url::encode($this->random->bytes(32));
        $verifier = Base64Url::encode($this->random->bytes(32));
        $bindingValue = $this->binding->valueFor($browser);
        $target = $request->target !== null && $request->site->contains($request->target) ? $request->target : $request->site->homeUrl;
        $loginHint = $request->loginHint !== null && strlen($request->loginHint) <= 254 && preg_match('/^[^\x00-\x20\x7F]+$/Du', $request->loginHint) === 1 ? $request->loginHint : null;
        $record = new FlowRecord(new \TuurioId\Core\Oidc\Api\FlowContext($request->purpose, $target, $request->pool, $this->clock->now(), $request->values, $request->site, $request->language, $request->withoutProfile), BrowserBinding::fingerprint($bindingValue), $connection->issuer->value, $connection->clientId, $nonce, $verifier, $request->site->callbackUrl, $loginHint, $request->silent, $request->maxAge, $request->promptLogin);
        try {
            $stored = $this->store->add(FlowRecord::key($state), $record->encode(), self::FLOW_SECONDS);
        } catch (InvalidInput) {
            $stored = \false;
        }
        if (!$stored) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Rejected, 'Flow record could not be stored');
        }
        $parameters = [
            'response_type' => 'code',
            'client_id' => $connection->clientId,
            'redirect_uri' => $request->site->callbackUrl,
            // Every flow asks for `profile` first, whatever Tuurio refused before; only the one
            // restart after a refusal leaves it out (ANF-KERN-301).
            'scope' => $request->withoutProfile ? 'openid email' : 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => Base64Url::encode(hash('sha256', $verifier, \true)),
            'code_challenge_method' => 'S256',
        ];
        if ($loginHint !== null) {
            $parameters['login_hint'] = $loginHint;
        }
        $uiLocales = LanguageTags::forUiLocales($request->language);
        if ($uiLocales !== null) {
            $parameters['ui_locales'] = $uiLocales;
        }
        if ($request->silent) {
            $parameters['prompt'] = 'none';
        } elseif ($request->maxAge !== null) {
            $parameters['prompt'] = 'login';
            $parameters['max_age'] = (string) $request->maxAge;
        } elseif ($request->promptLogin) {
            $parameters['prompt'] = 'login';
        }
        $url = AddressQuery::append($metadata->authorizationEndpoint, $parameters);
        return new \TuurioId\Core\Oidc\Api\FlowStart($url, BrowserBinding::cookieHeader($bindingValue));
    }
    /**
     * Tells whether the binding's block of the sign-in applies to a purpose.
     *
     * Read afresh on every call: the sign-in asks again after its session began, so that a block
     * switched on meanwhile still ends it (ANF-KERN-142).
     *
     * @param FlowPurpose $purpose The purpose of the flow.
     *
     * @return bool True if the binding reports a block and the purpose is not one of
     *              {@see self::FREE_PURPOSES}.
     *
     * @phpstan-impure The binding's answer can change between two calls.
     */
    public function blocks(\TuurioId\Core\Oidc\Api\FlowPurpose $purpose): bool
    {
        return $this->block !== null && !in_array($purpose, self::FREE_PURPOSES, \true) && $this->block->blocked();
    }
    /**
     * Completes a flow on the return from Tuurio.
     *
     * @param Connection             $connection The website's connection now.
     * @param ServerRequestInterface $request    The return request.
     *
     * @return VerifiedSignIn The flow's context and the checked claims.
     *
     * @throws OidcFailure       With the flow's context once the flow is known: expired or foreign
     *                           flows, Tuurio's errors, a changed connection, failed redemption or failed
     *                           checks; `invalid_scope` on the restart without `profile` as a setup
     *                           error (ANF-KERN-505).
     * @throws FlowRestart       If Tuurio refused the scopes of a flow that asked for `profile`: the
     *                           same flow begins once more without `profile`, with the same purpose,
     *                           target, values and hints (ANF-KERN-301).
     * @throws FlowInterrupted   If the host fails once the flow is known, with the flow's context.
     * @throws \RuntimeException If the host fails before the flow is known.
     */
    public function complete(Connection $connection, ServerRequestInterface $request): \TuurioId\Core\Oidc\Api\VerifiedSignIn
    {
        try {
            $parameters = CallbackParameters::fromQuery($request->getUri()->getQuery());
        } catch (InvalidInput $invalid) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Rejected, $invalid->getMessage());
        }
        if ($parameters->state === null) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Rejected, 'Return without state');
        }
        $stored = $this->store->take(FlowRecord::key($parameters->state));
        if ($stored === null) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Flow is unknown, used or expired');
        }
        try {
            $record = FlowRecord::decode($stored);
        } catch (InvalidInput) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Flow record is unreadable or of another format');
        }
        $context = $record->context;
        if (!BrowserBinding::matches($request, $record->binding)) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Flow belongs to another browser, or its binding expired', $context);
        }
        if ($this->clock->now() - $context->startedAt >= self::FLOW_SECONDS) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Flow has expired', $context);
        }
        if ($this->blocks($context->purpose)) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Blocked, 'The system binding reports a block of the sign-in, so the flow does not complete', $context);
        }
        if ($parameters->error === \TuurioId\Core\Oidc\Api\OidcFailure::SCOPE_REFUSED && !$context->withoutProfile) {
            // The client of the website at Tuurio may lack `profile`: the flow begins once more
            // without it. The restart is marked, so a second refusal ends here (ANF-KERN-301).
            throw new \TuurioId\Core\Oidc\Api\FlowRestart($context, $this->restart($this->flowConnection($connection, $record)[0], $record, $request));
        }
        if ($parameters->error === \TuurioId\Core\Oidc\Api\OidcFailure::SCOPE_REFUSED) {
            // Even `openid email` is refused: an error of the setup, not of the person
            // (ANF-KERN-505).
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Misconfigured, 'Tuurio refused a scope the client does not have', $context, $parameters->error);
        }
        if ($parameters->error !== null) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Cancelled, 'Tuurio returned an error', $context, $parameters->error);
        }
        if ($parameters->code === null) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Rejected, 'Return without code', $context);
        }
        [$connection, $keySource] = $this->flowConnection($connection, $record);
        try {
            $metadata = $this->provider->metadata($connection->issuer);
            $keys = $keySource === null ? null : $this->provider->metadata($keySource);
            $tokens = $this->exchange->redeemTokens($metadata, $connection->clientId, $parameters->code, $record->redirectUri, $record->verifier);
            $identity = $this->validator->validate($tokens->idToken, $metadata, $connection->clientId, $record->nonce, $this->clock->now(), $keys);
            if ($context->purpose === \TuurioId\Core\Oidc\Api\FlowPurpose::SignIn && $tokens->accessToken !== null) {
                // Only a sign-in may create or name an account; the access token serves this one
                // request and is not kept (ANF-KERN-143, ANF-KERN-208).
                $identity = $identity->withName($this->names->name($metadata, $tokens->accessToken, $identity->tuurioAccount->subject));
            }
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure $failure) {
            throw $failure->withContext($context);
        } catch (\RuntimeException $failure) {
            throw new \TuurioId\Core\Oidc\Api\FlowInterrupted($context, $failure);
        }
        // The calls to Tuurio take time and run the host's hooks; a block switched on meanwhile
        // still stops the flow before any account or session is touched (ANF-KERN-142).
        if ($this->blocks($context->purpose)) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Blocked, 'The system binding reports a block of the sign-in after the exchange with Tuurio, so the flow does not complete', $context);
        }
        return new \TuurioId\Core\Oidc\Api\VerifiedSignIn($context, $identity, $connection);
    }
    /**
     * Returns the connection a known flow continues with: the one it began with, if that still holds.
     *
     * One definition for the return with a code and for the restart without `profile`: both rely on
     * the connection the flow began with (ANF-KERN-136).
     *
     * @param Connection $connection The website's connection now.
     * @param FlowRecord $record     The flow's record.
     *
     * @return array{0: Connection, 1: Issuer|null} The connection the flow began with, and for the flow
     *                                              through a new tenant domain the issuer whose key
     *                                              set it trusts.
     *
     * @throws OidcFailure If the connection changed since the flow began.
     */
    private function flowConnection(Connection $connection, FlowRecord $record): array
    {
        $context = $record->context;
        if ($context->purpose === \TuurioId\Core\Oidc\Api\FlowPurpose::TenantChange) {
            // The flow through a new tenant domain redeems its code only at the address it began with,
            // and trusts only the key set of the connection it was started from (ANF-KERN-133 (3),
            // ANF-KERN-307).
            if ($connection->clientId !== $record->clientId || $connection->issuer->equals($record->issuer) || !$connection->issuer->equals($context->values['trusted_issuer'] ?? '')) {
                throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Connection changed since the flow through the new tenant domain began', $context);
            }
            return [new Connection(Issuer::fromString($record->issuer), $record->clientId), $connection->issuer];
        }
        if (!$connection->issuer->equals($record->issuer) || $connection->clientId !== $record->clientId) {
            throw new \TuurioId\Core\Oidc\Api\OidcFailure(\TuurioId\Core\Oidc\Api\FailureKind::Expired, 'Connection changed since the flow began', $context);
        }
        return [$connection, null];
    }
    /**
     * Begins a flow once more without `profile`, as the refused one began (ANF-KERN-301).
     *
     * @param Connection             $connection The connection the refused flow began with.
     * @param FlowRecord             $record     The refused flow's record.
     * @param ServerRequestInterface $request    The return request, for the binding cookie.
     *
     * @return FlowStart The address of the new authorization request and the binding cookie.
     *
     * @throws OidcFailure     With the flow's context if the new flow cannot begin.
     * @throws FlowInterrupted If the host fails, with the flow's context.
     */
    private function restart(Connection $connection, FlowRecord $record, ServerRequestInterface $request): \TuurioId\Core\Oidc\Api\FlowStart
    {
        $context = $record->context;
        $maxAge = $record->maxAge !== null && $record->maxAge > 0 ? $record->maxAge : null;
        try {
            return $this->start($connection, new \TuurioId\Core\Oidc\Api\FlowRequest($context->purpose, $context->site, $context->target, $context->pool, $record->loginHint, $context->language, $record->silent, $context->values, $maxAge, $record->promptLogin, \true), $request);
        } catch (\TuurioId\Core\Oidc\Api\OidcFailure $failure) {
            throw $failure->withContext($context);
        } catch (\RuntimeException $failure) {
            throw new \TuurioId\Core\Oidc\Api\FlowInterrupted($context, $failure);
        }
    }
}

<?php

/**
 * The renewed Tuurio sign-in before a critical operation, for every way that needs one.
 *
 * Use case UC-15, steps 2 to 4, errors F1 to F3; UC-25, steps 1 and 4; UC-24, step 5. Requirements
 * ANF-KERN-421 (redirect with `prompt=login` and `max_age`; afterwards `auth_time` present and younger
 * than the deadline, and the Tuurio account the acting account is linked to; after the emergency access
 * the renewed sign-in always, and a Tuurio account linked to no other account), ANF-KERN-203 and
 * ANF-KERN-136 (a logout from Tuurio or a changed connection makes the sign-in ineffective) and
 * ANF-KERN-141 (5) (only within the pool of the acting account). A refused session check also
 * invalidates a pending approval (ANF-KERN-141 (4), ANF-KERN-207).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Api\AccountLinks;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FailureKind;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\FlowStart;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Session\Api\LogoutMarks;
use TuurioId\Core\Session\Api\TuurioSignInTime;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Starts the flow of a renewed sign-in and checks its return, the same for the requester, the approver
 * and the confirmation in another browser.
 *
 * The rules themselves are those of {@see Reauthentication}; this class adds what every caller needs
 * around them: whether the session's last Tuurio sign-in is still fresh, the flow with
 * {@see FlowPurpose::Reauthentication}, and after the return the logout marks and the connection.
 */
final class RenewedSignIn
{
    /**
     * The logout marks of Tuurio's logout tokens.
     */
    private readonly LogoutMarks $logoutMarks;
    /**
     * Creates the renewed sign-in.
     *
     * @param CoreSettings       $settings The settings, for the connection.
     * @param AuthorizationFlows $flows    Flows to Tuurio.
     * @param AccountLinks       $links    Lookup of account links.
     * @param SiteContext        $site     The website and the current request.
     * @param ShortLivedStore    $store    Holds the logout marks.
     * @param Clock              $clock    The clock.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly AuthorizationFlows $flows, private readonly AccountLinks $links, private readonly SiteContext $site, ShortLivedStore $store, private readonly Clock $clock)
    {
        $this->logoutMarks = new LogoutMarks($store);
    }
    /**
     * Tells whether a session must sign in again before a critical operation.
     *
     * @param HostSession $session     The acting session.
     * @param bool        $actorLinked True if the acting account is linked.
     * @param bool        $always      True where the renewed sign-in is asked for at every time: after
     *                                 the emergency access and to approve or confirm an operation.
     *
     * @return bool True if a renewed sign-in is needed now.
     */
    public function isNeeded(HostSession $session, bool $actorLinked, bool $always): bool
    {
        $time = TuurioSignInTime::ofRecord($session->record);
        $now = $this->clock->now();
        if ($always || $time === null || \TuurioId\Core\Protection\Api\Reauthentication::isRequired($actorLinked, $time, $now)) {
            return \true;
        }
        // The session reader bounds the sign-in time by its original local start, even after
        // rotation. A later host read cannot move that start beyond a refusal (UC-15, UC-25).
        $account = $this->links->tuurioAccountFor($session->account);
        return $account === null || $this->logoutMarks->covers($account, null, min($time, $now));
    }
    /**
     * Redirects to Tuurio for a renewed sign-in.
     *
     * @param ServerRequestInterface $browser The request of the browser.
     * @param AccountRef             $actor   The acting account; the flow stays in its pool.
     * @param string                 $target  The page of this website the flow returns to.
     * @param array<string, string>  $values  What the caller needs again after the return.
     *
     * @return FlowStart The address at Tuurio and the binding cookie of the flow.
     *
     * @throws OidcFailure       If the website is not connected or the flow cannot start; its kind says
     *                           whether Tuurio was unreachable.
     * @throws \RuntimeException If a store fails.
     */
    public function start(ServerRequestInterface $browser, AccountRef $actor, string $target, array $values): FlowStart
    {
        $connection = $this->settings->connection();
        if ($connection === null) {
            throw new OidcFailure(FailureKind::NotConfigured, 'The website is not connected to Tuurio');
        }
        return $this->flows->start($connection, new FlowRequest(FlowPurpose::Reauthentication, $this->site->currentSite(), $target, $actor->pool, null, $this->site->pageLanguage(), \false, $values, \TuurioId\Core\Protection\Api\Reauthentication::MAX_AGE_SECONDS), $browser);
    }
    /**
     * Checks a renewed sign-in that returned.
     *
     * @param VerifiedSignIn $verified The completed flow.
     * @param AccountRef     $actor    The acting account, read from the current session.
     * @param bool           $relink   True after the emergency access: the account is to be linked anew,
     *                                 so its present link does not count, and a Tuurio account linked to
     *                                 this same account is no conflict.
     *
     * @return ReauthenticationResult {@see ReauthenticationResult::Accepted} only if the sign-in is fresh,
     *                                fits the account, is covered by no logout from Tuurio and ran with
     *                                the connection the website has now; {@see ReauthenticationResult::NotFresh}
     *                                for a logout or a changed connection as well.
     *
     * @throws \RuntimeException If a store fails.
     */
    public function check(VerifiedSignIn $verified, AccountRef $actor, bool $relink): \TuurioId\Core\Protection\Api\ReauthenticationResult
    {
        $identity = $verified->identity;
        $actorLink = $relink ? null : $this->links->tuurioAccountFor($actor);
        if (!$relink && $actorLink === null) {
            return \TuurioId\Core\Protection\Api\ReauthenticationResult::OtherPerson;
        }
        $linkedToSignedIn = $this->links->accountFor($identity->tuurioAccount, $actor->pool);
        if ($relink && $linkedToSignedIn !== null && $linkedToSignedIn->equals($actor)) {
            $linkedToSignedIn = null;
        }
        $result = \TuurioId\Core\Protection\Api\Reauthentication::check($actor, $actorLink, $identity->tuurioAccount, $linkedToSignedIn, $identity->authTime, $this->clock->now());
        if ($result !== \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted) {
            return $result;
        }
        $connection = $this->settings->connection();
        // A refusal marks the whole account on the website clock. It invalidates the pending
        // operation even if the provider's clock puts the new proof beyond that mark. A logout
        // naming a particular sid still applies only to the matching proof.
        if ($connection === null || !$connection->equals($verified->connection) || $this->logoutMarks->covers($identity->tuurioAccount, $identity->sessionId, $identity->issuedAt) || $this->logoutMarks->covers($identity->tuurioAccount, null, $verified->context->startedAt)) {
            return \TuurioId\Core\Protection\Api\ReauthenticationResult::NotFresh;
        }
        return \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted;
    }
    /**
     * Returns the message for a renewed sign-in that was not accepted.
     *
     * @param ReauthenticationResult $result The result.
     *
     * @return UserMessage The fixed message.
     */
    public static function refusal(\TuurioId\Core\Protection\Api\ReauthenticationResult $result): UserMessage
    {
        return match ($result) {
            \TuurioId\Core\Protection\Api\ReauthenticationResult::OtherPerson => UserMessage::CriticalOperationOtherPerson,
            \TuurioId\Core\Protection\Api\ReauthenticationResult::TuurioAccountTaken => UserMessage::OwnLinkTuurioAccountTaken,
            \TuurioId\Core\Protection\Api\ReauthenticationResult::NotFresh, \TuurioId\Core\Protection\Api\ReauthenticationResult::Accepted => UserMessage::CriticalOperationExpired,
        };
    }
    /**
     * Returns the message for a renewed sign-in that could not start or failed at Tuurio.
     *
     * @param OidcFailure $failure The failure.
     *
     * @return UserMessage The fixed message.
     */
    public static function failure(OidcFailure $failure): UserMessage
    {
        return match ($failure->kind) {
            FailureKind::Cancelled => UserMessage::CriticalOperationCancelled,
            FailureKind::Unreachable => UserMessage::TuurioUnreachable,
            FailureKind::NotConfigured => UserMessage::SignInUnavailable,
            default => UserMessage::CriticalOperationExpired,
        };
    }
}

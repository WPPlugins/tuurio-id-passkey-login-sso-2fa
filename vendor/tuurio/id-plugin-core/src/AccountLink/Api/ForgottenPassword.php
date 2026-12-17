<?php

/**
 * The core's answer when someone asks for the website's "forgot password" e-mail.
 *
 * Use cases UC-17 F1, UC-21 F2, UC-22 F2. Requirements ANF-KERN-402 ("forgot password" refuses linked
 * accounts and accounts that are "address unchecked" on the server; for a linked account it sends no
 * link to set a password, only the hint to the recovery at Tuurio; with the own password sign-in
 * switched off it refuses every account), ANF-KERN-122 and ANF-KERN-138 (2) (accounts are compared as
 * the binding shares them across areas); ANF-T3-206 (a binding that replaces the host's e-mail with the
 * hint gets the texts instead, so the person gets one e-mail, not two).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Session\Api\SignInPaths;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Decides whether the host may send its own e-mail, and where the hint for linked accounts comes from.
 *
 * The system binding calls one of two methods in the host's "forgot password" before the host sends
 * anything, also when the request comes directly to the host's interface. It chooses by how the host
 * sends its e-mail:
 *
 * - {@see self::handle()}, the default: the core sends the hint for a linked account itself, and the
 *   binding stops the host's e-mail. For a host that offers no way to change its e-mail before sending.
 * - {@see self::handleForHostMail()}: the core sends nothing and returns the texts of the hint; the
 *   binding puts them in place of the host's e-mail. For a host that sends its e-mail anyway, where a
 *   hint from the core would be a second e-mail.
 *
 * Both methods decide by the same rule. The binding sends the host's own e-mail unchanged only for
 * {@see self::HOST_MAY_SEND}. Every answer shows the host's usual neutral page, so the answer does not
 * tell whether an account exists.
 *
 * Example:
 *
 * ```php
 * if ($forgotten->handle($account) === ForgottenPassword::HOST_MAY_SEND) { ... }
 * ```
 */
final class ForgottenPassword
{
    /**
     * The host may send its own e-mail with a link to set a password.
     */
    public const HOST_MAY_SEND = 'host_may_send';
    /**
     * The account is linked; the core sent the hint to the recovery at Tuurio instead.
     */
    public const HINT_SENT = 'hint_sent';
    /**
     * The account is linked; the host sends the hint from {@see ForgottenPasswordAnswer} in place of its
     * own e-mail. Only {@see self::handleForHostMail()} answers this.
     */
    public const HOST_SENDS_HINT = 'host_sends_hint';
    /**
     * The host sends nothing: the account is "address unchecked", or the own password sign-in is off.
     */
    public const REFUSED = 'refused';
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param SignInPaths   $paths  The one rule for the website's own sign-in paths.
     * @param AddressStates $states The address states.
     * @param LinkStore     $store  The binding's link store.
     * @param Mailer        $mailer The binding's mailer.
     * @param SiteContext   $site   The website.
     */
    public function __construct(private readonly SignInPaths $paths, private readonly \TuurioId\Core\AccountLink\Api\AddressStates $states, private readonly LinkStore $store, private readonly Mailer $mailer, private readonly SiteContext $site)
    {
    }
    /**
     * Answers a request for "forgot password" for an account and sends the hint for a linked account.
     *
     * @param AccountRef $account The account the host found for the request.
     *
     * @return string {@see self::HOST_MAY_SEND}, {@see self::HINT_SENT} or {@see self::REFUSED}.
     */
    public function handle(AccountRef $account): string
    {
        $answer = $this->handleForHostMail($account);
        if ($answer->result !== self::HOST_SENDS_HINT || $answer->subject === null || $answer->body === null) {
            return $answer->result;
        }
        try {
            NamedMail::toAccount($this->mailer, $account, $answer->subject, $answer->body, $answer->values);
        } catch (\Throwable) {
            // The hint is a courtesy; the refusal of the host's e-mail is what protects the account.
        }
        return self::HINT_SENT;
    }
    /**
     * Answers a request for "forgot password" for an account and leaves the hint to the host's e-mail.
     *
     * It sends nothing. For a linked account the answer carries the texts of the hint to the recovery
     * at Tuurio; the binding sends them in place of the host's e-mail, without the host's link to set a
     * password (ANF-KERN-402 (2)).
     *
     * @param AccountRef $account The account the host found for the request.
     *
     * @return ForgottenPasswordAnswer The decision: {@see self::HOST_MAY_SEND},
     *                                 {@see self::HOST_SENDS_HINT} with the texts, or
     *                                 {@see self::REFUSED}.
     */
    public function handleForHostMail(AccountRef $account): \TuurioId\Core\AccountLink\Api\ForgottenPasswordAnswer
    {
        $tuurioAccount = $this->store->findByAccount($account);
        if ($tuurioAccount !== null) {
            $home = $this->site->currentSite()->homeUrl;
            return \TuurioId\Core\AccountLink\Api\ForgottenPasswordAnswer::hostSendsHint(UserMessage::ForgotPasswordLinkedSubject, UserMessage::ForgotPasswordLinkedBody, MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $tuurioAccount->issuer->value));
        }
        if ($this->states->isUnverified($account) || !$this->paths->mayUsePassword($account)) {
            return \TuurioId\Core\AccountLink\Api\ForgottenPasswordAnswer::refused();
        }
        return \TuurioId\Core\AccountLink\Api\ForgottenPasswordAnswer::hostMaySend();
    }
}

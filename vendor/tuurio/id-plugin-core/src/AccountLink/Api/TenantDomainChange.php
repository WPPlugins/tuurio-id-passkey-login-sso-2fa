<?php

/**
 * Change of the tenant domain: the links move from the previous issuer to the new address of the same
 * tenant, all or none.
 *
 * Use case UC-06. Requirements ANF-KERN-133 (an administrator triggers it; before the transfer the
 * discovery of the new address is fetched and its issuer equals the address, the administrator signs in
 * afresh through the new address, that ID token is checked with a key of the previous, trusted issuer,
 * tenant and subject match the administrator's existing link, and the four-eyes approval is given where
 * switched on; data of the new address alone never suffice), ANF-KERN-134 (all links in one step with
 * the same `sub`; afterwards the sessions end, a return through the previous address is refused, open
 * confirmation links of the previous issuer are void, the administrators are told and the change is
 * logged; endpoints and keys of the new address only after the checks, the website's credentials only to
 * checked endpoints), ANF-KERN-135 (the passkey warning, confirmed before the transfer), ANF-KERN-141
 * (6) (all pools in one step), ANF-KERN-111 and ANF-KERN-103 (the transfer is the fifth way; every moved
 * account is told once), ANF-KERN-307 (each flow redeems its code only at the tenant domain it began
 * with), ANF-KERN-422 and ANF-KERN-423 (a critical operation), ANF-KERN-142 (a failure part-way undoes
 * only the own change).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\AccountLink\Internal\AuditTrail;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\AccountLink\Internal\Pages;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AdminPage;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Binding\Api\Mailer;
use TuurioId\Core\Binding\Api\NamedMail;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\AuthorizationFlows;
use TuurioId\Core\Oidc\Api\FlowPurpose;
use TuurioId\Core\Oidc\Api\FlowRequest;
use TuurioId\Core\Oidc\Api\OidcFailure;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Protection\Api\Reauthentication;
use TuurioId\Core\Settings\Api\Connection;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\MailValues;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\TuurioAccountId;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Leads the administrator from the page through the sign-in at the new address to the critical
 * operation, and carries out the transfer as its handler.
 *
 * The system binding shows {@see self::page()} to an administrator of the installation, sends its form
 * to {@see self::start()}, and lets the return from Tuurio go through
 * {@see \TuurioId\Core\Session\Api\SignIn::complete()}, which hands flows of purpose
 * {@see FlowPurpose::TenantChange} to {@see self::complete()}. After the checks of ANF-KERN-133 (1) to
 * (4) the change begins as the critical operation {@see CriticalOperation::ChangeTenantDomain}: renewed
 * sign-in at the current address where needed and the four-eyes approval where switched on (ANF-KERN-133
 * (5)); {@see self::execute()} moves the links only after the state was compared again.
 *
 * The flow through the new address uses the website's one return address, not a return address of its
 * own: it is bound on the server to the tenant domain it began with, and its code is redeemed only there
 * ({@see AuthorizationFlows::complete()}, ANF-KERN-307 (2)). The accepted residual risk of this binding:
 * while a change runs, the return address alone does not tell which tenant domain sent a person back;
 * using that needs a tenant of the operator that acts maliciously, and only for the time of the change.
 * A separate return address for the change only means passing another `callbackUrl` with the flow
 * ({@see FlowRequest::$site}); the binding of each flow to its tenant domain stays.
 *
 * Example:
 *
 * ```php
 * $page = $change->page($request);
 * return $change->start($formSubmission, $settingsPage);
 * ```
 */
final class TenantDomainChange implements CriticalOperationHandler
{
    /**
     * Purpose of the form's protection value.
     */
    public const PURPOSE = 'tenant_change';
    /**
     * Field with the new tenant domain.
     */
    public const DOMAIN_FIELD = 'tuurio-id-tenant-domain';
    /**
     * Field that says the passkey warning was read (ANF-KERN-135 (2)).
     */
    public const WARNING_FIELD = 'tuurio-id-passkey-warning';
    /**
     * The way of the transfer in the log (ANF-KERN-103).
     */
    public const WAY = 'issuer_transfer';
    /**
     * Lifetime of the form's protection value.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param CoreSettings       $core           The connection.
     * @param SettingsWriter     $writer         The one write path of the settings.
     * @param ProviderDirectory  $provider       Discovery and keys of tenant domains.
     * @param AuthorizationFlows $flows          Flows to Tuurio.
     * @param CriticalOperations $critical       Renewed sign-in and four-eyes approval.
     * @param LinkStore          $store          The binding's link store.
     * @param AccountLinks       $links          The lookup of links.
     * @param AccountDirectory   $accounts       The website's accounts.
     * @param HostSessions       $sessions       The host's sessions.
     * @param ConfirmationLinks  $confirm        Open confirmation links.
     * @param AdministratorMail  $administrators E-mails to the administrators.
     * @param Mailer             $mailer         The binding's mailer.
     * @param SiteContext        $site           The website.
     * @param FormTokens         $formTokens     Protection values of the form.
     * @param CoreResponses      $responses      Builder of redirects.
     * @param AuditTrail         $audit          The log of events.
     * @param Clock              $clock          The clock.
     */
    public function __construct(private readonly CoreSettings $core, private readonly SettingsWriter $writer, private readonly ProviderDirectory $provider, private readonly AuthorizationFlows $flows, private readonly CriticalOperations $critical, private readonly LinkStore $store, private readonly \TuurioId\Core\AccountLink\Api\AccountLinks $links, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly \TuurioId\Core\AccountLink\Api\ConfirmationLinks $confirm, private readonly \TuurioId\Core\AccountLink\Api\AdministratorMail $administrators, private readonly Mailer $mailer, private readonly SiteContext $site, private readonly FormTokens $formTokens, private readonly CoreResponses $responses, private readonly AuditTrail $audit, private readonly Clock $clock)
    {
    }
    /**
     * Builds the page for an administrator of the installation whose own account is linked.
     *
     * @param ServerRequestInterface $request The administrator's request.
     *
     * @return TenantChangePage|null The page; null for anyone else or a website without connection.
     *
     * @phpstan-impure
     */
    public function page(ServerRequestInterface $request): ?\TuurioId\Core\AccountLink\Api\TenantChangePage
    {
        $current = $this->sessions->current();
        $connection = $this->core->connection();
        if ($current === null || $connection === null || !$this->mayChange($current->account)) {
            return null;
        }
        return new \TuurioId\Core\AccountLink\Api\TenantChangePage($connection->issuer->value, [UserMessage::TenantChangePasskeyWarning, UserMessage::TenantChangeExplanation], $this->formTokens->issue($request, self::PURPOSE, $current->id, self::FORM_SECONDS));
    }
    /**
     * Checks the new address and starts the sign-in through it.
     *
     * @param ServerRequestInterface $request    The form submission.
     * @param string                 $returnPage The page of this website to come back to.
     *
     * @return ResponseInterface The redirect to the new address for the sign-in, or back to the page with
     *                           the reason why nothing was started.
     */
    public function start(ServerRequestInterface $request, string $returnPage): ResponseInterface
    {
        $target = $this->target($returnPage);
        try {
            $fields = FormFields::fromPost($request, [FormTokens::FIELD, self::DOMAIN_FIELD, self::WARNING_FIELD], 4096);
        } catch (InvalidInput) {
            return $this->responses->withMessage($target, UserMessage::TenantChangeExpired);
        }
        $issuedFor = $this->formTokens->redeem($request, self::PURPOSE, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return $this->responses->withMessage($target, UserMessage::TenantChangeExpired);
        }
        $actor = $current->account;
        if (!$this->mayChange($actor)) {
            return $this->refused($target, UserMessage::CriticalOperationNotAllowed, 'not an administrator of the installation with a linked account', $actor, null);
        }
        if (($fields[self::WARNING_FIELD] ?? '') !== '1') {
            return $this->responses->withMessage($target, UserMessage::TenantChangeWarningRequired);
        }
        $connection = $this->core->connection();
        $new = self::domain($fields[self::DOMAIN_FIELD] ?? '');
        if ($connection === null || $new === null || $connection->issuer->equals($new->value)) {
            return $this->refused($target, UserMessage::TenantChangeInvalid, 'no connection, or the new address is no other tenant domain', $actor, null);
        }
        try {
            // The discovery is fetched only from the new address, and its issuer must equal it exactly
            // (ANF-KERN-133 (1)); nothing else of the new address is used before the checks.
            $this->provider->metadata($new);
            $start = $this->flows->start(new Connection($new, $connection->clientId), new FlowRequest(FlowPurpose::TenantChange, $this->site->currentSite(), $target, $actor->pool, null, $this->site->pageLanguage(), \false, ['trusted_issuer' => $connection->issuer->value, 'session' => $current->id, 'account' => $actor->id], Reauthentication::MAX_AGE_SECONDS), $request);
        } catch (OidcFailure $failure) {
            return $this->refused($target, UserMessage::TenantChangeNotActive, 'the new address answers not as a tenant domain: ' . $failure->kind->value, $actor, null);
        }
        return $this->responses->redirect($start->authorizationUrl, [$start->bindingCookie]);
    }
    /**
     * Completes the sign-in through the new address and begins the critical operation.
     *
     * @param VerifiedSignIn         $verified The flow of purpose {@see FlowPurpose::TenantChange}; its ID
     *                                         token was checked with the key of the previous issuer.
     * @param ServerRequestInterface $request  The return request.
     *
     * @return ResponseInterface The start of the critical operation, or back to the page with the reason.
     */
    public function complete(VerifiedSignIn $verified, ServerRequestInterface $request): ResponseInterface
    {
        $context = $verified->context;
        $identity = $verified->identity;
        $target = $context->target;
        $current = $this->sessions->current();
        if ($current === null || $current->id !== ($context->values['session'] ?? null) || $current->account->id !== ($context->values['account'] ?? null) || $current->account->pool !== $context->pool) {
            return $this->responses->withMessage($target, UserMessage::TenantChangeExpired);
        }
        $actor = $current->account;
        $connection = $this->core->connection();
        $new = $verified->connection->issuer;
        if ($connection === null || !$connection->issuer->equals($context->values['trusted_issuer'] ?? '') || !$this->mayChange($actor)) {
            return $this->refused($target, UserMessage::TenantChangeExpired, 'connection or rights changed since the start', $actor, $identity->tuurioAccount);
        }
        if (!Reauthentication::isFresh($identity->authTime, $this->clock->now())) {
            return $this->refused($target, UserMessage::TenantChangeExpired, 'the sign-in through the new address is not fresh', $actor, $identity->tuurioAccount);
        }
        $link = $this->store->findLink($actor);
        $knownTenant = $link === null ? null : LinkDetails::decode($link->details)->tenantId;
        if ($link === null || !$link->tuurioAccount->issuer->equals($connection->issuer->value) || $link->tuurioAccount->subject !== $identity->tuurioAccount->subject || !CoreSettings::sameTenantIn($this->core->snapshot(), $identity->tenantId, $new, \true) || $knownTenant === null || $identity->tenantId === null || !hash_equals($knownTenant, $identity->tenantId)) {
            // Tenant and subject must be those of the administrator's existing link (ANF-KERN-133 (4)).
            return $this->refused($target, UserMessage::TenantChangeOtherTenant, 'tenant or subject differ from the existing link', $actor, $identity->tuurioAccount);
        }
        $this->sessions->rotate($current->id);
        $this->audit->record('tuurio-id.tenant-domain.checked', $actor, $actor, $identity->tuurioAccount, ['from' => $connection->issuer->value, 'to' => $new->value]);
        return $this->critical->begin($request, new OperationRequest(CriticalOperation::ChangeTenantDomain->value, 'tenant-domain:' . hash('sha256', $new->value), ['issuer' => $new->value, 'tenant' => $identity->tenantId, 'started_at' => (string) $context->startedAt], UserMessage::TenantChangeSummary, [$new->value]), $target);
    }
    /**
     * Answers a sign-in through the new address that failed: a signature that does not verify with the
     * previous issuer's keys, a refusal or cancellation at Tuurio.
     *
     * @param OidcFailure $failure The failure of a flow of purpose {@see FlowPurpose::TenantChange}.
     *
     * @return ResponseInterface The redirect to the page with a message; nothing was changed.
     */
    public function failed(OidcFailure $failure): ResponseInterface
    {
        $target = $failure->context->target ?? $this->site->currentSite()->homeUrl;
        $this->audit->record('tuurio-id.tenant-domain.refused', $this->sessions->current()?->account, null, null, ['reason' => 'sign-in through the new address failed: ' . $failure->kind->value]);
        return $this->responses->withMessage($target, UserMessage::TenantChangeOtherTenant);
    }
    /**
     * {@inheritDoc}
     *
     * The state is the connection, the established tenant, the new address and whether links exist.
     */
    public function state(OperationRequest $request): string
    {
        $stored = $this->core->snapshot();
        $connection = CoreSettings::connectionIn($stored);
        return hash('sha256', (string) json_encode([$connection?->issuer->value, $connection?->clientId, CoreSettings::tenantIdIn($stored), $request->payload['issuer'] ?? null, $this->store->hasLinks()]));
    }
    /**
     * {@inheritDoc}
     *
     * Moves every link of every pool in one step, then the connection, then ends the sessions, voids the
     * open confirmation links of the previous issuer and tells administrators and linked accounts. If
     * the settings cannot be written, the links move back (ANF-KERN-142).
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expectedState): bool
    {
        $connection = $this->core->connection();
        $new = self::domain($request->payload['issuer'] ?? '');
        if ($connection === null || $new === null || $connection->issuer->equals($new->value)) {
            return \false;
        }
        $old = $connection->issuer;
        $tenant = $request->payload['tenant'] ?? null;
        if (!is_string($tenant) || !CoreSettings::sameTenantIn($this->core->snapshot(), $tenant, $old)) {
            return \false;
        }
        try {
            $this->provider->metadata($new);
        } catch (OidcFailure) {
            return \false;
        }
        try {
            $moved = $this->store->moveIssuer($old, $new);
        } catch (\RuntimeException $failure) {
            $this->audit->record('tuurio-id.tenant-domain.refused', $actors->requester, null, null, ['reason' => 'the links could not move: ' . $failure::class]);
            return \false;
        }
        try {
            $this->writer->change(static function (array $stored) use ($new, $old, $tenant): array {
                if (!CoreSettings::sameTenantIn($stored, $tenant, $old)) {
                    throw new \RuntimeException('The tenant is unresolved');
                }
                return [CoreSettings::TENANT_DOMAIN => $new->value];
            });
        } catch (\Throwable $failure) {
            $this->store->moveIssuer($new, $old);
            $this->audit->record('tuurio-id.tenant-domain.refused', $actors->requester, null, null, ['reason' => 'the connection could not be stored: ' . $failure::class]);
            return \false;
        }
        // Open confirmation links of the previous issuer become void first, so that no failure later
        // leaves one usable; sessions that cannot end are a safety stop, and the change stays complete
        // (ANF-KERN-134, ANF-KERN-142).
        $this->confirm->voidIssuer($old->value);
        $this->provider->forget($old);
        try {
            foreach ($this->sessions->coreSessions() as $sessionId) {
                $this->sessions->end($sessionId);
            }
        } catch (\RuntimeException) {
            $this->audit->record('tuurio-id.tenant-domain.safety-stop', $actors->requester, null, null, ['reason' => 'the sessions could not end', 'from' => $old->value, 'to' => $new->value]);
        }
        $details = ['way' => self::WAY, 'from' => $old->value, 'to' => $new->value, 'links' => (string) $moved];
        if ($actors->approver !== null) {
            $details += ['approver' => $actors->approver->id, 'approver_pool' => $actors->approver->pool];
        }
        $this->audit->record('tuurio-id.link.transferred', $actors->requester, null, null, $details);
        $this->audit->record('tuurio-id.tenant-domain.changed', $actors->requester, null, null, $details);
        $home = $this->site->currentSite()->homeUrl;
        $this->administrators->send(\TuurioId\Core\AccountLink\Api\AdministratorMail::LINKED_ADMINISTRATORS, null, null, UserMessage::TenantChangedAdminsSubject, UserMessage::TenantChangedAdminsBody, MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $new->value)->with(MessagePlaceholder::AccountName, $this->administrators->accountName($actors->requester))->with(MessagePlaceholder::TenantDomain, $old->value)->with(MessagePlaceholder::Link, $this->administrators->pageAddress(AdminPage::SettingsConnection) ?: $home));
        foreach ($this->movedAccounts($new) as $account) {
            try {
                NamedMail::toAccount($this->mailer, $account, UserMessage::TenantChangedNoticeSubject, UserMessage::TenantChangedNoticeBody, MailValues::website($home)->with(MessagePlaceholder::TenantDomain, $new->value));
            } catch (\Throwable) {
                $this->audit->record('tuurio-id.link.notice-failed', null, $account, null, ['way' => self::WAY]);
            }
        }
        return \true;
    }
    /**
     * Lists the accounts whose link names an issuer.
     *
     * @param Issuer $issuer The issuer.
     *
     * @return list<AccountRef> The accounts.
     */
    private function movedAccounts(Issuer $issuer): array
    {
        $found = [];
        foreach (Pages::links($this->store) as $link) {
            if ($link->tuurioAccount->issuer->equals($issuer->value)) {
                $found[] = $link->account;
            }
        }
        return $found;
    }
    /**
     * Tells whether an account may change the tenant domain.
     *
     * @param AccountRef $actor The account.
     *
     * @return bool True for an administrator of the installation whose own account is a usable linked
     *              account with backend access (ANF-KERN-133 (4), ANF-KERN-140 (2)).
     */
    private function mayChange(AccountRef $actor): bool
    {
        return !array_key_exists(CoreSettings::TENANT_ID_CONFLICT, $this->core->snapshot()) && $this->accounts->status($actor)->administersInstallation() && $this->links->isUsableLinkedBackendAccount($actor);
    }
    /**
     * Reads a new tenant domain as entered.
     *
     * @param string $value The entry; `https://` is put in front if no scheme is given.
     *
     * @return Issuer|null The tenant domain, or null if the entry is none (or names the main domain).
     */
    private static function domain(string $value): ?Issuer
    {
        $value = rtrim(trim($value), '/');
        if ($value !== '' && !str_contains($value, '://')) {
            $value = 'https://' . $value;
        }
        try {
            return Issuer::fromString($value);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Returns a page of this website, or its start page.
     *
     * @param string $page The page.
     *
     * @return string The address.
     */
    private function target(string $page): string
    {
        $site = $this->site->currentSite();
        return $site->contains($page) ? $page : $site->homeUrl;
    }
    /**
     * Logs a refusal and redirects with its message.
     *
     * @param string                                    $target        The page.
     * @param UserMessage                               $message       The message.
     * @param string                                    $reason        Why, for the log.
     * @param AccountRef                                $actor         The administrator.
     * @param TuurioAccountId|null $tuurioAccount The Tuurio account of the sign-in, if any.
     *
     * @return ResponseInterface The redirect.
     */
    private function refused(string $target, UserMessage $message, string $reason, AccountRef $actor, ?TuurioAccountId $tuurioAccount): ResponseInterface
    {
        $this->audit->record('tuurio-id.tenant-domain.refused', $actor, null, $tuurioAccount, ['reason' => $reason]);
        return $this->responses->withMessage($target, $message);
    }
}

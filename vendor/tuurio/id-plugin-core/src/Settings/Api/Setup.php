<?php

/**
 * The setup of the connection to Tuurio by hand.
 *
 * Use case UC-01, steps 1, 2 and 4 to 7, errors F1, F3, F6 and F8. Requirements ANF-KERN-601 (no
 * connection to the outside before an administrator explicitly agreed; the consent is logged with
 * person and time), ANF-KERN-602 (only administrators of the website reach the setup; the way by hand;
 * new access data of the same tenant domain are checked again and keep the account links, those of
 * another tenant domain are refused; supplement N2: the data of the previous setup are replaced or
 * deleted in the same step), ANF-KERN-603 (the check of the connection; connected only afterwards),
 * ANF-KERN-604 and ANF-KERN-138 (1) (the addresses for Tuurio, of every area), ANF-KERN-429 (every action is a form with a protection
 * value), ANF-KERN-431 (the client secret is stored protected and never shown again), ANF-KERN-433
 * (entries checked against a fixed form), ANF-KERN-142 (the stored access data read back),
 * ANF-KERN-615 (every change through the one write path) and ANF-KERN-631 (log of the consent, the
 * access data, the checks and every refusal).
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
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Oidc\Api\ConnectionCheck;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Protection\Api\FormTokens;
use TuurioId\Core\Settings\Internal\AccessDataTakeover;
use TuurioId\Core\Settings\Internal\SetupFormState;
use TuurioId\Core\Settings\Internal\SetupWrites;
use TuurioId\Core\Settings\Internal\TakeoverResult;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\FormFields;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Leads an administrator of the installation through the steps of the setup that carry a form of the
 * core.
 *
 * The system binding shows {@see self::page()} on the plugin's setup page and calls the method of each
 * form with the address of that page: {@see self::consent()} for the consent,
 * {@see self::connectManually()} for the access data and {@see self::checkAgain()} for a new check.
 * Every answer is a redirect to the setup page; a refusal carries its fixed message, a refused field
 * leaves its message for the next view of the page ({@see SetupPage::$fieldErrors}), which then
 * shows the step of the access data once.
 *
 * The acting account is the account of the current session, of whatever kind; it must be an
 * administrator of the installation, read fresh at every step
 * ({@see \TuurioId\Core\Binding\Api\AccountStatus::administersInstallation()}). Before the consent the setup
 * builds nothing that leaves the website: the page shows only texts
 * and the website's own addresses. The consent is written once through the one write path; of two
 * administrators who agree at the same time, the first one's person and time stay.
 *
 * The access data are taken over in one write of the settings: tenant domain, client ID, the client
 * secret in the form the binding protected it ({@see ClientSecretProtection}) and a new identifier of
 * these access data, so they are stored at once or not at all. Every write of the
 * setup is a guarded write ({@see SetupWrites}): one at a time, decided on the settings as stored right
 * then — consent given, the acting account still an administrator of the installation, the tenant rule
 * of UC-01 F8 — and read back; on a deviation the setup undoes the fields that still hold its own
 * values and reports a safety stop (ANF-KERN-142). The setup then deletes the cached discovery and key
 * set of the old and the new tenant domain, and checks the connection with the rules of every sign-in
 * ({@see ProviderDirectory::check()}). The result counts only for the identifier it checked: it is
 * published only while that identifier is still stored and the acting account still administers the
 * installation, decided in the same guarded write, and the website counts as
 * connected only while the stored identifier is the checked one ({@see CoreSettings::setupStateIn()}).
 * Once a check passed, the website is set up: new access data must belong to the same tenant domain
 * (UC-01 F8); before, the administrator may correct it freely. Sign-ins keep using the stored values in
 * between, because every sign-in checks discovery and keys itself. The page shows the latest check of
 * the stored access data, also a failed one on a connected website.
 *
 * Module description: see {@see SettingsModule}.
 */
final class Setup
{
    /**
     * Purpose of the consent form's protection value.
     */
    public const PURPOSE_CONSENT = 'setup_consent';
    /**
     * Name of the tick box of the consent.
     */
    public const CONSENT_FIELD = 'tuurio-id-consent';
    /**
     * Value of the ticked box.
     */
    public const CONSENT_YES = 'yes';
    /**
     * Purpose of the access data form's protection value.
     */
    public const PURPOSE_ACCESS_DATA = 'setup_access_data';
    /**
     * Purpose of the protection value of the form that checks again.
     */
    public const PURPOSE_CHECK = 'setup_check';
    /**
     * Name of the field for the tenant domain.
     */
    public const TENANT_DOMAIN_FIELD = 'tuurio-id-tenant-domain';
    /**
     * Name of the field for the client ID.
     */
    public const CLIENT_ID_FIELD = 'tuurio-id-client-id';
    /**
     * Name of the field for the client secret.
     */
    public const CLIENT_SECRET_FIELD = 'tuurio-id-client-secret';
    /**
     * Longest client secret taken over, in bytes.
     */
    public const MAX_SECRET_BYTES = 512;
    /**
     * How long the result of a check of stored access data is kept for the page: 30 minutes.
     */
    public const CHECK_SECONDS = AccessDataTakeover::CHECK_SECONDS;
    /**
     * Validity of a form's protection value: two hours, because an administrator who sets up the
     * website by hand keeps the page open while they create the client at Tuurio.
     */
    public const FORM_SECONDS = 7200;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 8192;
    /**
     * The hints on the settings and limits at Tuurio that the check's step shows (ANF-KERN-605):
     * self-registration (off by default at Tuurio), the limits of the plan, the availability promise.
     */
    public const HINTS = [UserMessage::CheckRegistrationHint, UserMessage::SetupHintPlanLimits, UserMessage::SetupHintAvailability];
    /**
     * Reason of a refusal: the acting account no longer administers the installation.
     */
    private const REFUSAL_NO_ADMINISTRATOR = 'acting account is no administrator of the installation';
    /**
     * Reason of a refusal: no consent is stored.
     */
    private const REFUSAL_NO_CONSENT = 'no consent to connect';
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Takes over access data and checks them.
     */
    private readonly AccessDataTakeover $takeover;
    /**
     * Creates the setup.
     *
     * @param CoreSettings           $settings   The settings.
     * @param SettingsWriter         $writer     The one write path of the settings.
     * @param ProviderDirectory      $provider   Checks the connection and forgets cached data.
     * @param ClientSecretProtection $protection The binding's protection of the client secret.
     * @param AccountDirectory       $accounts   The website's accounts.
     * @param HostSessions           $sessions   The host's sessions.
     * @param ShortLivedStore        $store      Holds what a refused form leaves for the next view,
     *                                           and the result of the last check.
     * @param FormTokens             $formTokens Protection values of the core's forms.
     * @param SiteContext            $site       The website and the current request.
     * @param CoreResponses          $responses  Builder of redirects.
     * @param Clock                  $clock      The clock.
     * @param RandomSource           $random     Source of the identifiers of access data.
     * @param LoggerInterface        $logger     The log.
     * @param SiteAreas              $areas      The areas of the installation with their addresses, for
     *                                           the addresses the administrator enters at Tuurio
     *                                           (ANF-KERN-138 (1), ANF-WP-112). Required, so that no
     *                                           binding shows the addresses of one area only.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\CoreSettings $settings, private readonly \TuurioId\Core\Settings\Api\SettingsWriter $writer, private readonly ProviderDirectory $provider, private readonly ClientSecretProtection $protection, private readonly AccountDirectory $accounts, private readonly HostSessions $sessions, private readonly ShortLivedStore $store, private readonly FormTokens $formTokens, private readonly SiteContext $site, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly RandomSource $random, LoggerInterface $logger, private readonly SiteAreas $areas)
    {
        $this->logger = GuardedLogger::around($logger);
        $this->takeover = new AccessDataTakeover(new SetupWrites($writer, $settings, $store, $random), $provider, $accounts, $store, $clock, $this->logger);
    }
    /**
     * Returns how far the setup is.
     *
     * @return SetupState The state after the settings as stored now; the one definition of
     *                    "connected" ({@see CoreSettings::setupStateIn()}).
     */
    public function state(): \TuurioId\Core\Settings\Api\SetupState
    {
        return $this->settings->setupState();
    }
    /**
     * Returns the addresses the administrator enters at Tuurio.
     *
     * @return TuurioAddresses The return addresses of every area and the logout notification address
     *                         of the main address, with the hint on it (ANF-KERN-604, ANF-KERN-138 (1)).
     *
     * @throws \RuntimeException If the binding cannot list the areas.
     */
    public function addresses(): \TuurioId\Core\Settings\Api\TuurioAddresses
    {
        return \TuurioId\Core\Settings\Api\TuurioAddresses::fromAreas($this->areas->areas());
    }
    /**
     * Tells the setup page what to show.
     *
     * A refused access data form leads back to its step once, whatever step is asked for: the binding
     * names one page for every answer of a form, and on a website with stored access data the step of
     * the state would show the check of the old access data instead of the refused entries
     * (UC-01 F8; ANF-KERN-612).
     *
     * @param ServerRequestInterface $request   The request of the setup page.
     * @param SetupStep|null         $requested The step the binding wants to show, or null for the
     *                                          step of the state; a step the state does not allow
     *                                          yet falls back to it.
     *
     * @return SetupPage The step with its form, or nothing for an account that is no administrator of
     *                   the installation.
     *
     * @throws \RuntimeException If a protection value cannot be stored.
     */
    public function page(ServerRequestInterface $request, ?\TuurioId\Core\Settings\Api\SetupStep $requested = null): \TuurioId\Core\Settings\Api\SetupPage
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            return \TuurioId\Core\Settings\Api\SetupPage::none();
        }
        $stored = $this->settings->snapshot();
        $state = \TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($stored);
        $form = $this->takeFormState($current->id);
        $step = self::step($state, $form !== null && !array_key_exists(self::CONSENT_FIELD, $form->errors) ? \TuurioId\Core\Settings\Api\SetupStep::AccessData : $requested);
        $purpose = match ($step) {
            \TuurioId\Core\Settings\Api\SetupStep::Consent => self::PURPOSE_CONSENT,
            \TuurioId\Core\Settings\Api\SetupStep::AccessData => self::PURPOSE_ACCESS_DATA,
            \TuurioId\Core\Settings\Api\SetupStep::Check => self::PURPOSE_CHECK,
        };
        $connection = \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($stored);
        $fixed = $connection !== null && \TuurioId\Core\Settings\Api\CoreSettings::tenantFixedIn($stored);
        return new \TuurioId\Core\Settings\Api\SetupPage(
            $state,
            $step,
            $this->formTokens->issue($request, $purpose, $current->id, self::FORM_SECONDS),
            $this->addresses(),
            $form->errors ?? [],
            $fixed ? $connection->issuer->value : $form->tenantDomain ?? $connection?->issuer->value,
            $form->clientId ?? $connection?->clientId,
            \TuurioId\Core\Settings\Api\CoreSettings::clientSecretStoredIn($stored),
            $step === \TuurioId\Core\Settings\Api\SetupStep::AccessData && $this->protection->canProtect(),
            $step === \TuurioId\Core\Settings\Api\SetupStep::Check ? $this->takeover->lastCheck($stored) : null,
            $step === \TuurioId\Core\Settings\Api\SetupStep::Check ? self::HINTS : [],
            $step === \TuurioId\Core\Settings\Api\SetupStep::Check ? \TuurioId\Core\Settings\Api\CoreSettings::tenantPlanIn($stored) : null,
            // The field of the tenant domain names an own domain as an example: the warning comes first.
            // A fixed tenant domain has no field: what can be changed, and how, stands in its place.
            $step === \TuurioId\Core\Settings\Api\SetupStep::AccessData ? [$fixed ? UserMessage::SetupTenantFixed : UserMessage::TenantChangePasskeyWarning] : [],
            $fixed
        );
    }
    /**
     * Takes over the access data entered by hand and checks the connection.
     *
     * Use case UC-01, steps 4 to 7, errors F3 and F8 (ANF-KERN-602 (2), (9), (10), (13), 603). The
     * fields are checked first: none empty, the tenant domain of its form ({@see self::tenantEntry()})
     * and not the main domain, the client ID of its form, the client secret without control
     * characters and at most {@see self::MAX_SECRET_BYTES} bytes; spaces at the edges are removed. On a website that was connected once the tenant domain is fixed: the form
     * does not send it, the stored one is taken, and access data of another tenant domain are
     * refused. Then the access data are written at once, read back and checked.
     *
     * @param ServerRequestInterface $request   The submission of the access data form.
     * @param string                 $setupPage The plugin's setup page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the setup page: with the check's result on the page, or
     *                           with a message if the form was refused or nothing could be stored.
     */
    public function connectManually(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $current = $this->redeemedSession($request, self::PURPOSE_ACCESS_DATA, [self::TENANT_DOMAIN_FIELD, self::CLIENT_ID_FIELD, self::CLIENT_SECRET_FIELD], $fields);
            if ($current === null) {
                return $this->refused($target, 'protection value missing, used, expired, from another browser or another session', []);
            }
            $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
            if (!$this->accounts->status($current->account)->administersInstallation()) {
                return $this->refused($target, self::REFUSAL_NO_ADMINISTRATOR, $logContext);
            }
            if (!$this->settings->consentGiven()) {
                return $this->refused($target, self::REFUSAL_NO_CONSENT, $logContext);
            }
            $domain = self::tenantEntry($fields[self::TENANT_DOMAIN_FIELD] ?? '');
            if ($domain === '') {
                // The page of a fixed tenant domain has no field for it (UC-01 F8). The takeover
                // compares again with the settings it reads under its lock.
                $shown = $this->settings->snapshot();
                $domain = \TuurioId\Core\Settings\Api\CoreSettings::tenantFixedIn($shown) ? \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($shown)?->issuer->value ?? '' : '';
            }
            $clientId = trim($fields[self::CLIENT_ID_FIELD] ?? '');
            $secret = trim($fields[self::CLIENT_SECRET_FIELD] ?? '');
            [$issuer, $errors] = self::checkedEntries($domain, $clientId, $secret);
            $entered = [$domain === '' ? null : $domain, $clientId === '' ? null : $clientId];
            if ($issuer === null || $errors !== []) {
                return $this->refusedEntries($target, $current->id, $errors, $entered, $logContext);
            }
            if (!$this->protection->canProtect()) {
                $this->keepFormState($current->id, new SetupFormState([], ...$entered));
                $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'no key to protect the client secret', 'at' => self::utc($this->clock->now())] + $logContext);
                return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
            }
            $setupId = bin2hex($this->random->bytes(16));
            $account = $current->account;
            // No proof of Tuurio comes with access data by hand: the addresses shown replace the proof
            // of an earlier guided setup, and its other data are removed, in the same write (N2).
            $shown = $this->addresses();
            $registration = [];
            $loginReturns = self::storable($shown->loginReturns);
            $logoutReturns = self::storable($shown->logoutReturns);
            if ($loginReturns !== [] && $logoutReturns !== []) {
                $registration[\TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_REDIRECT_URIS] = $loginReturns;
                $registration[\TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_POST_LOGOUT_URIS] = $logoutReturns;
            }
            if (preg_match(\TuurioId\Core\Settings\Api\CoreSettings::URL_PATTERN, $shown->logoutNotification) === 1) {
                $registration[\TuurioId\Core\Settings\Api\CoreSettings::REGISTERED_BACK_CHANNEL_URI] = $shown->logoutNotification;
            }
            $result = $this->takeover->store($account, $issuer, $clientId, $this->protection->protect($secret), $setupId, $registration, $before);
            $previous = \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($before);
            if ($result === TakeoverResult::OtherTenant && $previous !== null) {
                return $this->refusedEntries($target, $current->id, [self::TENANT_DOMAIN_FIELD => UserMessage::CheckOtherTenant], $entered, ['issuer' => $previous->issuer->value, 'new_issuer' => $issuer->value] + $logContext);
            }
            if ($result !== TakeoverResult::Stored) {
                return $this->notStored($target, $result, $issuer, $logContext);
            }
            $this->logger->info('tuurio-id.setup.access-data-stored', ['issuer' => $issuer->value, 'client_id' => $clientId, 'first' => !\TuurioId\Core\Settings\Api\CoreSettings::wasConnectedIn($before), 'at' => self::utc($this->clock->now())] + $logContext);
            $this->takeover->checkNew($issuer, $previous?->issuer, $setupId, $account, $logContext);
            return $this->responses->redirect($target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Checks the stored access data again.
     *
     * Use case UC-01, step 5 (ANF-KERN-603), for example after Tuurio could not be reached or offered
     * no signing key; nothing has to be entered again.
     *
     * @param ServerRequestInterface $request   The submission of the form that checks again.
     * @param string                 $setupPage The plugin's setup page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the setup page, with the check's result on the page or
     *                           with a message if the form was refused.
     */
    public function checkAgain(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $current = $this->redeemedSession($request, self::PURPOSE_CHECK, [], $fields);
            if ($current === null) {
                return $this->refused($target, 'protection value missing, used, expired, from another browser or another session', []);
            }
            $logContext = ['account' => $current->account->id, 'pool' => $current->account->pool];
            if (!$this->accounts->status($current->account)->administersInstallation()) {
                return $this->refused($target, self::REFUSAL_NO_ADMINISTRATOR, $logContext);
            }
            // Tenant domain, identifier and state from one reading, so the check concerns the stored
            // access data.
            $stored = $this->settings->snapshot();
            $connection = \TuurioId\Core\Settings\Api\CoreSettings::connectionIn($stored);
            $setupId = \TuurioId\Core\Settings\Api\CoreSettings::setupIdIn($stored);
            $state = \TuurioId\Core\Settings\Api\CoreSettings::setupStateIn($stored);
            if ($connection === null || $setupId === null || $state === \TuurioId\Core\Settings\Api\SetupState::ConsentMissing || $state === \TuurioId\Core\Settings\Api\SetupState::AccessDataMissing) {
                return $this->refused($target, 'no stored access data to check', $logContext);
            }
            $this->takeover->check($connection->issuer, $setupId, $current->account, $logContext);
            return $this->responses->redirect($target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Answers access data that were not stored.
     *
     * @param string               $target     The setup page.
     * @param TakeoverResult       $result     Why they were not stored.
     * @param Issuer               $issuer     Their tenant domain.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect with the fixed message.
     */
    private function notStored(string $target, TakeoverResult $result, Issuer $issuer, array $logContext): ResponseInterface
    {
        return match ($result) {
            TakeoverResult::Busy => $this->busy($target, $logContext),
            TakeoverResult::NoConsent => $this->refused($target, self::REFUSAL_NO_CONSENT, $logContext),
            TakeoverResult::Undone => $this->safetyStop($target, $issuer, $logContext),
            default => $this->refused($target, self::REFUSAL_NO_ADMINISTRATOR, $logContext),
        };
    }
    /**
     * Logs a safety stop after access data that read back differently than written.
     *
     * @param string               $target     The setup page.
     * @param Issuer               $issuer     Their tenant domain.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect with the message that nothing could be saved.
     */
    private function safetyStop(string $target, Issuer $issuer, array $logContext): ResponseInterface
    {
        $this->logger->warning('tuurio-id.setup.safety-stop', ['reason' => 'stored access data differ after writing', 'issuer' => $issuer->value, 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
    }
    /**
     * Logs that another step of the setup was writing and redirects with the message that nothing
     * could be saved.
     *
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect.
     */
    private function busy(string $target, array $logContext): ResponseInterface
    {
        $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'another setup step is running', 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
    }
    /**
     * Brings an entered tenant domain into the one spelling the setup works with.
     *
     * Use case UC-01, step 4 and error F3 (ANF-KERN-602 (17)). The field asks for the domain without
     * `https://`, yet an administrator may paste the whole address: spaces at the edges, a leading
     * `https://` in any spelling and slashes at the end are removed, and the host name is written in
     * lower case, because host names do not tell upper from lower case while the comparison with the
     * issuer Tuurio names is exact. A path keeps its spelling. Nothing else is changed: an entry with
     * characters that do not belong to a domain stays as it is and is refused at its field, so that a
     * typing mistake never turns into another, valid-looking address.
     *
     * @param string $entered The value of the field as sent.
     *
     * @return string The entry without `https://`, or an empty string for an empty entry.
     */
    public static function tenantEntry(string $entered): string
    {
        $entry = rtrim((string) preg_replace('#^https://#i', '', trim($entered)), '/');
        $path = strpos($entry, '/');
        if (preg_match('#^[A-Za-z][A-Za-z0-9+.-]*://#', $entry) === 1) {
            return $entry;
        }
        return $path === \false ? strtolower($entry) : strtolower(substr($entry, 0, $path)) . substr($entry, $path);
    }
    /**
     * Checks the entries of the access data form against their form.
     *
     * @param string $domain   The tenant domain as entered, without spaces at the edges.
     * @param string $clientId The client ID, likewise.
     * @param string $secret   The client secret, likewise.
     *
     * @return array{Issuer|null, array<string, UserMessage>} The tenant domain if it is acceptable, and
     *                                                         the message of each refused field.
     */
    private static function checkedEntries(
        string $domain,
        string $clientId,
        #[\SensitiveParameter]
        string $secret
    ): array
    {
        $errors = [];
        $issuer = null;
        if ($domain === '') {
            $errors[self::TENANT_DOMAIN_FIELD] = UserMessage::FieldRequired;
        } else {
            // An entry that still names a scheme names another one than `https://`
            // ({@see self::tenantEntry()}); it is refused by its form, like every entry that is no
            // address, before anything is asked of Tuurio.
            $address = preg_match('#^[A-Za-z][A-Za-z0-9+.-]*://#', $domain) === 1 ? $domain : 'https://' . $domain;
            if (Issuer::namesMainDomain($address)) {
                $errors[self::TENANT_DOMAIN_FIELD] = UserMessage::CheckMainDomain;
            } else {
                try {
                    $issuer = Issuer::fromString($address);
                } catch (InvalidInput) {
                    $errors[self::TENANT_DOMAIN_FIELD] = UserMessage::CheckTenantFormat;
                }
            }
        }
        if ($clientId === '') {
            $errors[self::CLIENT_ID_FIELD] = UserMessage::FieldRequired;
        } elseif (preg_match(\TuurioId\Core\Settings\Api\CoreSettings::CLIENT_ID_PATTERN, $clientId) !== 1) {
            $errors[self::CLIENT_ID_FIELD] = UserMessage::FieldInvalid;
        }
        if ($secret === '') {
            $errors[self::CLIENT_SECRET_FIELD] = UserMessage::FieldRequired;
        } elseif (strlen($secret) > self::MAX_SECRET_BYTES || preg_match('/[\x00-\x1F\x7F]/', $secret) === 1) {
            $errors[self::CLIENT_SECRET_FIELD] = UserMessage::FieldInvalid;
        }
        return [$issuer, $errors];
    }
    /**
     * Keeps the messages of refused fields with the other entries, logs the refusal and redirects.
     *
     * @param string                     $target     The setup page.
     * @param string                     $sessionId  The session's identifier.
     * @param array<string, UserMessage> $errors     The message of each refused field.
     * @param array{string|null, string|null} $entered Tenant domain and client ID as entered.
     * @param array<string, mixed>       $logContext Account, pool and further details.
     *
     * @return ResponseInterface The redirect to the setup page.
     *
     * @throws \RuntimeException If the store refuses the entry.
     */
    private function refusedEntries(string $target, string $sessionId, array $errors, array $entered, array $logContext): ResponseInterface
    {
        $this->keepFormState($sessionId, new SetupFormState($errors, ...$entered));
        $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'entries refused', 'fields' => array_keys($errors), 'at' => self::utc($this->clock->now())] + $logContext);
        return $this->responses->redirect($target);
    }
    /**
     * Records the consent of an administrator that the website connects to Tuurio.
     *
     * Use case UC-01, step 2 (ANF-KERN-601): the time and the acting account are stored through the
     * one write path and logged; an existing consent stays as it is.
     *
     * @param ServerRequestInterface $request   The submission of the consent form.
     * @param string                 $setupPage The plugin's setup page; the answer leads there.
     *
     * @return ResponseInterface The redirect to the setup page, with a message if the form was refused.
     */
    public function consent(ServerRequestInterface $request, string $setupPage): ResponseInterface
    {
        $target = $this->target($setupPage);
        try {
            $current = $this->redeemedSession($request, self::PURPOSE_CONSENT, [self::CONSENT_FIELD], $fields);
            if ($current === null) {
                return $this->refused($target, 'protection value missing, used, expired, from another browser or another session', []);
            }
            $account = $current->account;
            $logContext = ['account' => $account->id, 'pool' => $account->pool];
            if (!$this->accounts->status($account)->administersInstallation()) {
                return $this->refused($target, self::REFUSAL_NO_ADMINISTRATOR, $logContext);
            }
            if (($fields[self::CONSENT_FIELD] ?? null) !== self::CONSENT_YES) {
                $this->keepFormState($current->id, new SetupFormState([self::CONSENT_FIELD => UserMessage::FieldRequired]));
                return $this->responses->redirect($target);
            }
            $now = $this->clock->now();
            $written = $this->writer->change(static fn(array $stored): array => \TuurioId\Core\Settings\Api\CoreSettings::consentGivenIn($stored) ? [] : [\TuurioId\Core\Settings\Api\CoreSettings::CONSENT_AT => $now, \TuurioId\Core\Settings\Api\CoreSettings::CONSENT_ACCOUNT => $account->id, \TuurioId\Core\Settings\Api\CoreSettings::CONSENT_POOL => $account->pool]);
            if ($written !== []) {
                $this->logger->info('tuurio-id.setup.consent-given', ['at' => self::utc($now)] + $logContext);
            }
            return $this->responses->redirect($target);
        } catch (\Throwable $unexpected) {
            return $this->unexpected($target, $unexpected);
        }
    }
    /**
     * Decides which step the page shows.
     *
     * @param SetupState     $state     The state of the setup.
     * @param SetupStep|null $requested The step the binding wants to show.
     *
     * @return SetupStep The consent until it is given; the access data whenever they are asked for
     *                   afterwards; the check only once access data are stored.
     */
    private static function step(\TuurioId\Core\Settings\Api\SetupState $state, ?\TuurioId\Core\Settings\Api\SetupStep $requested): \TuurioId\Core\Settings\Api\SetupStep
    {
        $ofState = \TuurioId\Core\Settings\Api\SetupStep::forState($state);
        return match (\true) {
            $state === \TuurioId\Core\Settings\Api\SetupState::ConsentMissing, $requested === null, $requested === \TuurioId\Core\Settings\Api\SetupStep::Consent => $ofState,
            $requested === \TuurioId\Core\Settings\Api\SetupStep::Check && $state === \TuurioId\Core\Settings\Api\SetupState::AccessDataMissing => \TuurioId\Core\Settings\Api\SetupStep::AccessData,
            default => $requested,
        };
    }
    /**
     * Reads a form submission and returns the session its protection value was issued for.
     *
     * @param ServerRequestInterface     $request The form submission.
     * @param string                     $purpose The purpose the form must have.
     * @param list<string>               $names   The form's fields besides the protection value.
     * @param array<string, string>|null $fields  Receives the fields read.
     *
     * @param-out array<string, string> $fields
     *
     * @return HostSession|null The current session if the value was issued for it in this browser;
     *                          null if the form is malformed or the value is missing, used, expired,
     *                          from another browser or issued for another session.
     */
    private function redeemedSession(ServerRequestInterface $request, string $purpose, array $names, ?array &$fields = null): ?HostSession
    {
        $fields = [];
        try {
            $fields = FormFields::fromPost($request, array_merge([FormTokens::FIELD], $names), self::MAX_BODY_BYTES);
        } catch (InvalidInput) {
            return null;
        }
        $issuedFor = $this->formTokens->redeem($request, $purpose, $fields[FormTokens::FIELD] ?? '');
        $current = $this->sessions->current();
        if ($issuedFor === null || $current === null || !hash_equals($issuedFor, $current->id)) {
            return null;
        }
        return $current;
    }
    /**
     * Keeps what a refused form leaves for the next view of the page.
     *
     * @param string         $sessionId The session's identifier.
     * @param SetupFormState $state     The refused fields and the entries to show again.
     *
     * @throws \RuntimeException If the store refuses the entry.
     */
    private function keepFormState(string $sessionId, SetupFormState $state): void
    {
        $this->store->put(SetupFormState::key($sessionId), $state->encode(), SetupFormState::SECONDS);
    }
    /**
     * Takes what a refused form left, once.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return SetupFormState|null The state, or null if there is none or it is unreadable.
     */
    private function takeFormState(string $sessionId): ?SetupFormState
    {
        $stored = $this->store->take(SetupFormState::key($sessionId));
        return $stored === null ? null : SetupFormState::decode($stored);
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
     * Keeps the addresses the settings can store.
     *
     * @param list<string> $urls Addresses shown to the administrator.
     *
     * @return list<string> Those of the form of a stored return address
     *                      ({@see SiteAddress::isReturnAddress()}), in their order.
     */
    private static function storable(array $urls): array
    {
        return array_values(array_filter($urls, static fn(string $url): bool => SiteAddress::isReturnAddress($url)));
    }
    /**
     * Formats a time for the log.
     *
     * @param int $time The Unix time.
     *
     * @return string The time in UTC, for example `2027-01-15T08:00:00Z` (ANF-KERN-631).
     */
    private static function utc(int $time): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $time);
    }
}

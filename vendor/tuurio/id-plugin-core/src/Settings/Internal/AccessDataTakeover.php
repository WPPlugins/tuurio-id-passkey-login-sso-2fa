<?php

/**
 * Taking over access data and checking them, the same for the way by hand and the guided way.
 *
 * Use case UC-01, steps 3 to 7, errors F3 and F8. Requirements ANF-KERN-601 (only after the consent),
 * ANF-KERN-602 (only administrators; another tenant domain refused once connected; supplement N2: the
 * data of the previous setup are replaced or removed in the same write; (e): Tuurio's proof of the
 * registration and the address of the tenant's administration are kept), ANF-KERN-603 (the check of
 * the connection; connected only afterwards), ANF-KERN-142, ANF-KERN-615 and ANF-KERN-631.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\ConnectionCheck;
use TuurioId\Core\Oidc\Api\ProviderDirectory;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SetupState;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Stores access data in one guarded write and checks the connection of stored access data.
 *
 * Every write is a guarded write ({@see SetupWrites}) decided on the settings as stored right then:
 * consent given, the acting account still an administrator of the installation, and on a website that
 * was connected once the same tenant domain (UC-01 F8). The access data — tenant domain, client ID,
 * protected client secret, a new identifier — and every field of
 * {@see CoreSettings::REGISTRATION_FIELDS} go in the same write; a field the setup does not name is
 * removed, so nothing of the previous setup works on beside the new one (supplement N2). At the first
 * setup only — while no check ever passed — the same write presets the own password sign-in to "off"
 * if the website has no account besides the acting administrator (ANF-KERN-607 (1), UC-01 step 8);
 * the module that links the administrator's account applies it afterwards.
 *
 * Every takeover ends the task about a previous client that names the client taken over
 * ({@see CoreSettings::PREVIOUS_CLIENT_ID}). The takeover of a change to a new client of the same
 * tenant compares, under the same lock, the access data the change rests on, and writes the task about
 * the client it replaces in the same write (ANF-KERN-749 (c), (f), ANF-KERN-615).
 *
 * A check publishes its mark only while the checked identifier is still stored and the acting account
 * still administers the installation, decided in a guarded write; the page keeps "passed" only for a
 * published mark, and every failed check, so the latest result of the stored access data is the one
 * shown.
 */
final class AccessDataTakeover
{
    /**
     * How long the result of a check of stored access data is kept for the page: 30 minutes.
     */
    public const CHECK_SECONDS = 1800;
    /**
     * The kept result of a check in which every line passed.
     */
    private const CHECK_PASSED = 'passed';
    /**
     * Creates the takeover.
     *
     * @param SetupWrites       $writes   The guarded writes of the setup.
     * @param ProviderDirectory $provider Checks the connection and forgets cached data.
     * @param AccountDirectory  $accounts The website's accounts.
     * @param ShortLivedStore   $store    Holds the result of the last check.
     * @param Clock             $clock    The clock.
     * @param LoggerInterface   $logger   The log, already guarded by the caller.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Internal\SetupWrites $writes, private readonly ProviderDirectory $provider, private readonly AccountDirectory $accounts, private readonly ShortLivedStore $store, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Stores access data in one guarded write.
     *
     * @param AccountRef                $account         The acting account.
     * @param Issuer                    $issuer          The tenant domain.
     * @param string                    $clientId        The client ID, already checked against its form.
     * @param string                    $protectedSecret The client secret in the form the binding
     *                                                   protected it.
     * @param string                    $setupId         The new identifier of these access data.
     * @param array<string, mixed>      $registration    Values of {@see CoreSettings::REGISTRATION_FIELDS}
     *                                                   from Tuurio's answer; every field not named is
     *                                                   removed.
     * @param array<string, mixed>|null $before          Receives the settings the decision saw.
     * @param ClientChange|null         $change          The change to a new client the access data come
     *                                                   from, or null for a setup.
     * @param (\Closure(): bool)|null   $valid           Checks the acting session under the setup lock.
     *
     * @param-out array<string, mixed> $before
     *
     * @return TakeoverResult How it ended.
     *
     * @throws \RuntimeException If the store, the settings or the account directory fail.
     */
    public function store(
        AccountRef $account,
        Issuer $issuer,
        string $clientId,
        #[\SensitiveParameter]
        string $protectedSecret,
        string $setupId,
        array $registration,
        ?array &$before = null,
        ?\TuurioId\Core\Settings\Internal\ClientChange $change = null,
        ?\Closure $valid = null
    ): \TuurioId\Core\Settings\Internal\TakeoverResult
    {
        $fields = [CoreSettings::TENANT_DOMAIN => $issuer->value, CoreSettings::CLIENT_ID => $clientId, CoreSettings::CLIENT_SECRET => $protectedSecret, CoreSettings::SETUP_ID => $setupId];
        foreach (CoreSettings::REGISTRATION_FIELDS as $name) {
            $fields[$name] = $registration[$name] ?? null;
        }
        $refusal = null;
        $result = $this->writes->apply(function (array $stored) use ($issuer, $account, $change, $fields, &$refusal): array {
            $refusal = $this->refusal($stored, $issuer, $account);
            if ($refusal === null && $change !== null && (!$change->stillBasisOf($stored) || !$change->actedBy($account))) {
                $refusal = \TuurioId\Core\Settings\Internal\TakeoverResult::Changed;
            }
            if ($refusal !== null) {
                return [];
            }
            // No task about the previous client is kept; one an earlier version stored falls away with
            // the next takeover (ANF-KERN-749 (f)).
            if (array_key_exists(CoreSettings::PREVIOUS_CLIENT_ID, $stored)) {
                $fields[CoreSettings::PREVIOUS_CLIENT_ID] = null;
            }
            if (!CoreSettings::wasConnectedIn($stored) && !array_key_exists(CoreSettings::PASSWORD_LOGIN_PRESET_OFF, $stored)) {
                $fields[CoreSettings::PASSWORD_LOGIN_PRESET_OFF] = !$this->accounts->hasAccountsBesides($account);
            }
            return $fields;
        }, $before, $valid);
        return match (\true) {
            $result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Busy => \TuurioId\Core\Settings\Internal\TakeoverResult::Busy,
            $refusal !== null => $refusal,
            $result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Unchanged => \TuurioId\Core\Settings\Internal\TakeoverResult::Changed,
            $result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Undone => \TuurioId\Core\Settings\Internal\TakeoverResult::Undone,
            default => \TuurioId\Core\Settings\Internal\TakeoverResult::Stored,
        };
    }
    /**
     * Forgets the cached data of the previous and the new tenant domain and checks the stored access
     * data.
     *
     * @param Issuer               $issuer     The new tenant domain.
     * @param Issuer|null          $previous   The tenant domain stored before, if any.
     * @param string               $setupId    The identifier of the stored access data.
     * @param AccountRef           $account    The acting account.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @throws \RuntimeException If the binding's store or settings fail.
     */
    public function checkNew(Issuer $issuer, ?Issuer $previous, string $setupId, AccountRef $account, array $logContext): void
    {
        if ($previous !== null) {
            $this->provider->forget($previous);
        }
        $this->provider->forget($issuer);
        $this->check($issuer, $setupId, $account, $logContext);
    }
    /**
     * Checks the connection of stored access data, keeps the result for the page and marks the access
     * data as checked if every line passed.
     *
     * The mark is published in a guarded write only while the checked identifier is still stored and
     * the acting account still administers the installation, both read right then; a published mark that
     * reads back differently is undone (ANF-KERN-142).
     *
     * @param Issuer               $issuer     The stored tenant domain.
     * @param string               $setupId    The identifier of the stored access data.
     * @param AccountRef           $account    The acting account.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @throws \RuntimeException If the binding's store or settings fail.
     */
    public function check(Issuer $issuer, string $setupId, AccountRef $account, array $logContext): void
    {
        $check = $this->provider->check($issuer);
        $details = ['issuer' => $issuer->value, 'at' => self::utc($this->clock->now())] + $check->logDetails() + $logContext;
        if (!$check->passed()) {
            $this->store->put(self::checkKey($setupId), $check->failure->value ?? self::CHECK_PASSED, self::CHECK_SECONDS);
            $this->logger->notice('tuurio-id.setup.check-failed', $details);
            return;
        }
        $outdated = \false;
        $administrator = \true;
        $result = $this->writes->apply(function (array $stored) use ($setupId, $account, &$outdated, &$administrator): array {
            // Only the access data that were checked are marked; newer ones stay unchecked.
            if (CoreSettings::setupIdIn($stored) !== $setupId) {
                $outdated = \true;
                return [];
            }
            $administrator = $this->accounts->status($account)->administersInstallation();
            return $administrator ? [CoreSettings::CONNECTION_CHECKED => $setupId] : [];
        });
        if ($result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Written) {
            $this->store->put(self::checkKey($setupId), self::CHECK_PASSED, self::CHECK_SECONDS);
            $this->logger->info('tuurio-id.setup.check-passed', $details);
        } elseif ($result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Busy) {
            $this->logger->notice('tuurio-id.setup.check-not-published', ['reason' => 'another setup step is running'] + $details);
        } elseif ($result === \TuurioId\Core\Settings\Internal\SetupWriteResult::Undone) {
            $this->logger->warning('tuurio-id.setup.safety-stop', ['reason' => 'stored mark of the check differs after writing'] + $details);
        } elseif ($outdated) {
            $this->logger->info('tuurio-id.setup.check-outdated', $details);
        } else {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'acting account is no administrator of the installation'] + $details);
        }
    }
    /**
     * Returns the result to show on the check's step.
     *
     * @param array<string, mixed> $stored The settings as stored when the page is built.
     *
     * @return ConnectionCheck|null The kept result of the latest check of the stored access data, also
     *                              a failed one on a connected website; without one, every line in
     *                              order once connected, otherwise null.
     */
    public function lastCheck(array $stored): ?ConnectionCheck
    {
        $setupId = CoreSettings::setupIdIn($stored);
        $kept = $setupId === null ? null : $this->store->get(self::checkKey($setupId));
        if ($kept === null || $kept === self::CHECK_PASSED) {
            return $kept !== null || CoreSettings::setupStateIn($stored) === SetupState::Connected ? ConnectionCheck::success() : null;
        }
        $failure = UserMessage::tryFrom($kept);
        try {
            return $failure === null ? null : ConnectionCheck::fromFailure($failure);
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Decides, on the settings as stored right now, whether access data may be taken over.
     *
     * @param array<string, mixed> $stored  The settings as stored now.
     * @param Issuer               $issuer  The tenant domain of the new access data.
     * @param AccountRef           $account The acting account.
     *
     * @return TakeoverResult|null The refusal, or null if they may be taken over.
     *
     * @throws \RuntimeException If the binding cannot read the account's state.
     */
    private function refusal(array $stored, Issuer $issuer, AccountRef $account): ?\TuurioId\Core\Settings\Internal\TakeoverResult
    {
        if (!CoreSettings::consentGivenIn($stored)) {
            return \TuurioId\Core\Settings\Internal\TakeoverResult::NoConsent;
        }
        $previous = CoreSettings::connectionIn($stored);
        if ($previous !== null && CoreSettings::tenantFixedIn($stored) && !$previous->issuer->equals($issuer->value)) {
            return \TuurioId\Core\Settings\Internal\TakeoverResult::OtherTenant;
        }
        return $this->accounts->status($account)->administersInstallation() ? null : \TuurioId\Core\Settings\Internal\TakeoverResult::NoAdministrator;
    }
    /**
     * Returns the store key of the kept result of a check.
     *
     * @param string $setupId The identifier of the checked access data.
     *
     * @return string The key.
     */
    private static function checkKey(string $setupId): string
    {
        return 'tuurio-id:setup:check:' . $setupId;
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

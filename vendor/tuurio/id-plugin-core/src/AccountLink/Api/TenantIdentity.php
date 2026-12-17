<?php

/**
 * Keeps the identifier of the website's tenant at Tuurio: set once, then only compared.
 *
 * Use cases UC-01 steps 3 and 7 and error F8, UC-08 step 6. Requirement ANF-KERN-747: the core sets
 * the value exactly once, from Tuurio's answer after the approval in the guided setup (ANF-KERN-602
 * (e)) or else from the ID token of the first successful sign-in of a linked administrator of the
 * installation; only if the identifiers stored with the linked administrators of the installation do
 * not contradict it; afterwards it only compares and never overwrites the value silently. New access
 * data and the change of the tenant domain of the same tenant (UC-06) keep the value; the removal of
 * the website deletes it with the other settings (ANF-KERN-629).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Internal\LinkDetails;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Oidc\Api\IdentityClaims;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\Issuer;
/**
 * Offers an identifier Tuurio reported and decides under the lock of the settings whether it becomes
 * the value.
 *
 * Why a decision under the lock: two first sign-ins of administrators can arrive at the same moment;
 * the one write path of the settings ({@see SettingsWriter::change()}) holds one lock from its read to
 * its write and reads the stored settings afresh, so the second sees the value the first set and only
 * compares (ANF-KERN-747, criterion 5). Why a value that is only set once: the tenant domain alone
 * does not prove the tenant, because Tuurio can give a custom domain to another tenant; the
 * identifier of a tenant never changes, and a value overwritten at every sign-in would prove nothing.
 *
 * What "the same tenant" means stands in one place, {@see CoreSettings::sameTenantIn()}; this class
 * only sets and logs.
 *
 * Why the account module: the decision reads the identifiers kept with the links of the linked
 * administrators of the installation, and the store of the settings sits below the account module and
 * must not know it (ANF-KERN-703). The definition of "the same tenant" stays with the settings, so the
 * links to Tuurio and the change of the client use it without the account module.
 *
 * The decisions are logged with both identifiers where they differ: `tuurio-id.tenant.identifier-set`,
 * `tuurio-id.tenant.identifier-contradicted` and `tuurio-id.tenant.identifier-differs`.
 *
 * Example:
 *
 * ```php
 * $claims = $tenants->beforeReconciliation($account, $verified->identity);
 * $reconciliation->reconcile($account, $claims);
 * ```
 */
final class TenantIdentity
{
    /**
     * The first decision for the installation, a conflict or the digest of the identifier.
     * It survives a failed settings write and expires only on removal (ANF-KERN-142, 747).
     */
    private const DECISION = 'tuurio_id.tenant_decision';
    /**
     * The PSR-3 log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the service; the system binding gets it from {@see AccountServices}.
     *
     * @param SettingsWriter   $writer   The one write path of the settings.
     * @param CoreSettings     $settings The stored settings.
     * @param LinkStore        $store    The binding's link store, for the identifiers kept with the links.
     * @param AccountDirectory $accounts The website's accounts, for the administrators of the
     *                                   installation.
     * @param LoggerInterface  $logger   The binding's PSR-3 log.
     * @param DurableStore|null $durable The installation's durable store, supplied by AccountServices.
     */
    public function __construct(private readonly SettingsWriter $writer, private readonly CoreSettings $settings, private readonly LinkStore $store, private readonly AccountDirectory $accounts, LoggerInterface $logger, private readonly ?DurableStore $durable = null)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Sets or compares the value after a sign-in or a check of the session.
     *
     * Only an account that administers the whole installation sets the value (ANF-KERN-747 (2)); the
     * sign-in of every other account only compares. A failure is logged and never fails the sign-in;
     * the next sign-in tries again.
     *
     * The identifier kept with the account's own link before the sign-in counts like those of the other
     * linked administrators: the reconciliation of the sign-in has replaced it with the reported one
     * by now, and a contradiction it held must still leave the value empty (ANF-KERN-747 (4)).
     *
     * @param AccountRef          $account    The linked account that signed in.
     * @param IdentityClaims      $identity   The checked claims of the sign-in.
     * @param string|false|null   $keptBefore What {@see self::keptBeforeSignIn()} read before the
     *                                        reconciliation: the identifier, null without one, false
     *                                        if it could not be read; then the value is not set.
     */
    public function afterSignIn(AccountRef $account, IdentityClaims $identity, string|false|null $keptBefore = null): void
    {
        $this->record($account, $identity, $keptBefore);
    }
    /**
     * Records the tenant before reconciliation can replace the last evidence of a contradiction.
     * On a failed check or write only the link's tenant must stay as it was (ANF-KERN-142, 747).
     *
     * @param AccountRef     $account  The account that signed in.
     * @param IdentityClaims $identity The checked claims.
     *
     * @return IdentityClaims Claims for the link update only. A missing tenant preserves the old one.
     */
    public function beforeReconciliation(AccountRef $account, IdentityClaims $identity): IdentityClaims
    {
        if ($identity->tenantId === null || $this->record($account, $identity, $this->keptBeforeSignIn($account))) {
            return $identity;
        }
        return new IdentityClaims($identity->tuurioAccount, $identity->sessionId, $identity->authTime, $identity->issuedAt, $identity->email, $identity->emailVerified, $identity->idToken, null, $identity->name);
    }
    /**
     * @param AccountRef        $account    The account that signed in.
     * @param IdentityClaims    $identity   The checked claims.
     * @param string|false|null $keptBefore Identifier on the link before reconciliation, or false on failure.
     *
     * @return bool Whether reconciliation may update the identifier on the link.
     */
    private function record(AccountRef $account, IdentityClaims $identity, string|false|null $keptBefore): bool
    {
        $reported = $identity->tenantId;
        if ($reported === null) {
            return \true;
        }
        try {
            $kept = CoreSettings::tenantIdIn($this->settings->snapshot());
            if ($kept !== null) {
                $this->compare($kept, $reported);
                return \true;
            }
            if (!$this->accounts->status($account)->administersInstallation()) {
                return \true;
            }
            if ($keptBefore === \false) {
                throw new \RuntimeException('The identifier kept with the link could not be read before the sign-in');
            }
            $this->offer($reported, $identity->tuurioAccount->issuer, 'sign-in', $keptBefore === null ? [] : [$keptBefore]);
            return \true;
        } catch (\RuntimeException) {
            $this->logger->warning('tuurio-id.tenant.identifier-failed', ['account' => $account->id, 'pool' => $account->pool]);
            return \false;
        }
    }
    /**
     * Offers an identifier Tuurio named for the stored tenant domain.
     *
     * Under the lock of the settings: the value is set only if none is kept, the stored tenant domain
     * is exactly the given one and no identifier stored with a linked administrator of the
     * installation differs. A kept value that differs stays and both are logged (ANF-KERN-747 (3)); a
     * contradiction leaves the value empty and logs both (ANF-KERN-747 (4)).
     *
     * @param string       $reported  The identifier Tuurio named.
     * @param Issuer       $issuer    The tenant domain it was named for.
     * @param string       $way       Where it comes from, for the log: `sign-in` or `guided`.
     * @param list<string> $alsoKnown Identifiers stored with a linked administrator of the installation
     *                                that the store no longer holds, such as the one a sign-in replaced
     *                                at its own link; they count like those {@see self::known()} reads.
     *
     * @return bool True if the value is now the reported identifier.
     *
     * @throws \RuntimeException If the settings or the link store cannot be read or written.
     */
    public function offer(string $reported, Issuer $issuer, string $way, array $alsoKnown = []): bool
    {
        if (preg_match(CoreSettings::TENANT_ID_PATTERN, $reported) !== 1) {
            return \false;
        }
        $outcome = 'undecided';
        $other = null;
        $prior = self::different($reported, $alsoKnown);
        try {
            $this->writer->change(function (array $stored) use ($reported, $issuer, $way, $prior, &$outcome, &$other): array {
                $connection = CoreSettings::connectionIn($stored);
                if ($connection === null || !$connection->issuer->equals($issuer->value)) {
                    $outcome = 'other tenant domain';
                    return [];
                }
                if (array_key_exists(CoreSettings::TENANT_ID_CONFLICT, $stored)) {
                    $outcome = 'unresolved';
                    return [];
                }
                $other = CoreSettings::tenantIdIn($stored);
                if ($other !== null) {
                    $outcome = hash_equals($other, $reported) ? 'kept' : 'differs';
                    return [];
                }
                $different = $prior ?? self::different($reported, $this->known());
                $outcome = $this->decision($reported, $different, $way);
                return match ($outcome) {
                    'set' => [CoreSettings::TENANT_ID => $reported],
                    'unresolved' => [CoreSettings::TENANT_ID_CONFLICT => \true],
                    default => [],
                };
            });
        } catch (\RuntimeException $failure) {
            // The settings lock may have been held throughout. Do not lose evidence already
            // read from the administrator's own link while waiting for it.
            if ($outcome === 'undecided' && $prior !== null) {
                $stored = $this->settings->snapshot();
                if (CoreSettings::connectionIn($stored)?->issuer->equals($issuer->value) && CoreSettings::tenantIdIn($stored) === null) {
                    $this->rememberConflict($reported, $prior, $way);
                }
            }
            throw $failure;
        }
        if ($outcome === 'set') {
            $this->logger->info('tuurio-id.tenant.identifier-set', ['tenant_id' => $reported, 'way' => $way]);
        } elseif ($outcome === 'differs' && $other !== null) {
            $this->compare($other, $reported);
        }
        return $outcome === 'set' || $outcome === 'kept';
    }
    /**
     * @param string       $reported The identifier named by the service.
     * @param list<string> $known    Identifiers kept with the linked administrators.
     *
     * @return string|null The first contradiction, if any.
     */
    private static function different(string $reported, array $known): ?string
    {
        foreach ($known as $identifier) {
            if (!hash_equals($identifier, $reported)) {
                return $identifier;
            }
        }
        return null;
    }
    /**
     * Both paths use the same indivisible add. Even if the settings lock times out, a conflict
     * recorded first wins. After an interrupted first assignment only that identifier can resume.
     *
     * @param string      $reported  The identifier to establish.
     * @param string|null $different A conflicting identifier, if any.
     * @param string      $way       The source of the report.
     *
     * @return string 'set' to copy the decision, 'unresolved' to keep a conflict, 'waiting' when
     *                another identifier won and has yet to reach the settings.
     *
     * @throws \RuntimeException If the decision cannot be read or recorded.
     */
    private function decision(string $reported, ?string $different, string $way): string
    {
        if ($different !== null && $this->rememberConflict($reported, $different, $way)) {
            return 'unresolved';
        }
        if ($this->durable === null) {
            return 'set';
        }
        $digest = hash('sha256', $reported);
        $entry = $this->durable->get(self::DECISION, 'installation');
        if ($entry === null && $different === null) {
            if ($this->durable->add(self::DECISION, 'installation', $digest, null)) {
                return 'set';
            }
            $entry = $this->durable->get(self::DECISION, 'installation');
        }
        if ($entry === null || $entry->value === 'conflict') {
            return 'unresolved';
        }
        return hash_equals($entry->value, $digest) ? 'set' : 'waiting';
    }
    /**
     * Records the conflict independently of the settings write. The record carries no identifiers.
     *
     * @param string $reported The identifier just reported.
     * @param string $other    The contradicting identifier.
     * @param string $way      The source of the report.
     *
     * @return bool False when a prior decision must be read before writing the settings.
     */
    private function rememberConflict(string $reported, string $other, string $way): bool
    {
        $this->logger->warning('tuurio-id.tenant.identifier-contradicted', ['tenant_id' => $reported, 'other_tenant_id' => $other, 'way' => $way]);
        try {
            return $this->durable?->add(self::DECISION, 'installation', 'conflict', null) ?? \true;
        } catch (\RuntimeException) {
            // A read-only store may already contain the first decision. Preserve it in that case.
            $this->logger->warning('tuurio-id.tenant.identifier-failed', ['way' => $way]);
            try {
                return $this->durable->get(self::DECISION, 'installation') === null;
            } catch (\RuntimeException) {
                // Neither operation worked there. Retain the proven conflict in the settings.
                return \true;
            }
        }
    }
    /**
     * Reads the identifier kept with an account's link before a sign-in reconciles the link.
     *
     * The reconciliation keeps the identifier Tuurio reports now; {@see self::afterSignIn()} still has
     * to compare the one it replaced (ANF-KERN-747 (4)).
     *
     * @param AccountRef $account The linked account that signs in.
     *
     * @return string|false|null The identifier, null if the link holds none or the account is not
     *                           linked, false if the link store failed.
     */
    public function keptBeforeSignIn(AccountRef $account): string|false|null
    {
        try {
            return $this->linkOf($account)['tenantId'] ?? null;
        } catch (\RuntimeException) {
            return \false;
        }
    }
    /**
     * Returns the account at Tuurio one account is linked with, and the identifier of the tenant kept
     * with the link.
     *
     * Use case UC-01 error F8 (ANF-KERN-749 (a), (e)): the change to a new client is offered only if the
     * acting administrator's own account is linked and carries the kept identifier, and its probe
     * sign-in passes only with the same account at Tuurio.
     *
     * @param AccountRef $account The account.
     *
     * @return array{issuer: string, subject: string, tenantId: string|null}|null The tenant domain and
     *         `sub` of the linked account at Tuurio and the identifier Tuurio last reported for the
     *         link, or null if the account is not linked.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function linkOf(AccountRef $account): ?array
    {
        $link = $this->store->findLink($account);
        return $link === null ? null : ['issuer' => $link->tuurioAccount->issuer->value, 'subject' => $link->tuurioAccount->subject, 'tenantId' => LinkDetails::decode($link->details)->tenantId];
    }
    /**
     * Returns the identifiers stored with the linked administrators of the installation.
     *
     * The identifier Tuurio last reported for each linked account that administers the whole
     * installation ({@see \TuurioId\Core\Binding\Api\AccountStatus::administersInstallation()}), each
     * once.
     *
     * @return list<string> The identifiers; empty if none is stored.
     *
     * @throws \RuntimeException If the directory or the link store fails.
     */
    public function known(): array
    {
        $identifiers = [];
        foreach ($this->accounts->accountsWithBackendAccess() as $account) {
            if (!$this->accounts->status($account)->administersInstallation()) {
                continue;
            }
            $link = $this->store->findLink($account);
            $identifier = $link === null ? null : LinkDetails::decode($link->details)->tenantId;
            if ($identifier !== null) {
                $identifiers[$identifier] = \true;
            }
        }
        return array_map('strval', array_keys($identifiers));
    }
    /**
     * Logs an identifier that differs from the kept value; the value stays (ANF-KERN-747 (3)).
     *
     * @param string $kept     The kept value.
     * @param string $reported The identifier Tuurio reported.
     */
    private function compare(string $kept, string $reported): void
    {
        if (!hash_equals($kept, $reported)) {
            $this->logger->warning('tuurio-id.tenant.identifier-differs', ['tenant_id' => $kept, 'reported_tenant_id' => $reported]);
        }
    }
}

<?php

/**
 * Taking over the client the guided setup created.
 *
 * Use case UC-01, step 3, errors F5 and F6. Requirements ANF-KERN-602 (1) (f) (only the run still
 * stored takes over; the provisioning session ends with the run), ANF-KERN-431 (the client secret only
 * in its protected form), ANF-KERN-603, ANF-KERN-142 (the result checked after writing), ANF-KERN-615,
 * ANF-KERN-631 and ANF-KERN-747 (1), (2) (the identifier of the tenant offered after the access data).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\AccountLink\Api\TenantIdentity;
use TuurioId\Core\Binding\Api\ClientSecretProtection;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Protection\Api\CoreResponses;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Stores the access data of a created client through the one takeover of access data and ends the run.
 *
 * Example:
 *
 * ```php
 * return $takeOver->takeOver($answers->created($result, $run), $run, $encoded, $account, $target, $logContext);
 * ```
 */
final class GuidedTakeOver
{
    /**
     * Creates the takeover.
     *
     * @param ClientSecretProtection $protection Protects the client secret before it is stored.
     * @param AccessDataTakeover     $takeover   The one takeover of access data.
     * @param GuidedRunCloser        $closer     Ends the provisioning session of a run.
     * @param GuidedRuns             $runs       The stored run.
     * @param ShortLivedStore        $store      Holds the run.
     * @param CoreResponses          $responses  Builder of redirects.
     * @param Clock                  $clock      The clock.
     * @param RandomSource           $random     Source of the identifier of the access data.
     * @param LoggerInterface        $logger     The log, already guarded so that a failing log changes nothing.
     * @param TenantIdentity|null    $tenants    Takes the identifier of the tenant; null where it is not wired.
     */
    public function __construct(private readonly ClientSecretProtection $protection, private readonly \TuurioId\Core\Settings\Internal\AccessDataTakeover $takeover, private readonly \TuurioId\Core\Settings\Internal\GuidedRunCloser $closer, private readonly \TuurioId\Core\Settings\Internal\GuidedRuns $runs, private readonly ShortLivedStore $store, private readonly CoreResponses $responses, private readonly Clock $clock, private readonly RandomSource $random, private readonly LoggerInterface $logger, private readonly ?TenantIdentity $tenants = null)
    {
    }
    /**
     * Takes over the access data of the created client.
     *
     * @param array{clientId: string, secret: string, registration: array<string, mixed>} $created What
     *        Tuurio created.
     * @param GuidedRun            $run        The run.
     * @param string               $encoded    The run as this step read or wrote it last.
     * @param AccountRef           $account    The acting account.
     * @param string               $target     The setup page.
     * @param array<string, mixed> $logContext Account and pool.
     *
     * @return ResponseInterface The redirect to the setup page.
     *
     * @throws \RuntimeException If the store, the settings or the binding fail.
     */
    public function takeOver(
        #[\SensitiveParameter]
        array $created,
        \TuurioId\Core\Settings\Internal\GuidedRun $run,
        string $encoded,
        AccountRef $account,
        string $target,
        array $logContext
    ): ResponseInterface
    {
        if (!$this->protection->canProtect()) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'no key to protect the client secret', 'at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        $issuer = Issuer::fromString((string) $run->issuer);
        $setupId = bin2hex($this->random->bytes(16));
        // Only the run that is still stored takes over; whoever cancelled, replaced or ended it ended its
        // provisioning session too (UC-01 F5, ANF-KERN-602 (f)).
        if (!$this->runs->takeIfCurrent($encoded)) {
            $this->logger->notice('tuurio-id.setup.guided-not-current', ['at' => self::utc($this->clock->now())] + $logContext);
            return $this->responses->withMessage($target, UserMessage::GuidedCancelled);
        }
        $result = \TuurioId\Core\Settings\Internal\TakeoverResult::Busy;
        try {
            $result = $this->takeover->store($account, $issuer, $created['clientId'], $this->protection->protect($created['secret']), $setupId, $created['registration'], $before);
        } finally {
            if ($result === \TuurioId\Core\Settings\Internal\TakeoverResult::Busy) {
                // The run goes back unless another took its place: the same key returns the same client
                // at the next "continue".
                $this->store->add(\TuurioId\Core\Settings\Internal\GuidedRun::KEY, $encoded, \TuurioId\Core\Settings\Internal\GuidedRun::SECONDS);
            }
        }
        if ($result === \TuurioId\Core\Settings\Internal\TakeoverResult::Busy) {
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        $this->closer->end($encoded, $result === \TuurioId\Core\Settings\Internal\TakeoverResult::Stored ? 'completed' : 'refused');
        $now = self::utc($this->clock->now());
        if ($result === \TuurioId\Core\Settings\Internal\TakeoverResult::OtherTenant) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => 'access data of another tenant domain', 'new_issuer' => $issuer->value, 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::CheckOtherTenant);
        }
        if ($result === \TuurioId\Core\Settings\Internal\TakeoverResult::Undone) {
            $this->logger->warning('tuurio-id.setup.safety-stop', ['reason' => 'stored access data differ after writing', 'issuer' => $issuer->value, 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupSaveFailed);
        }
        if ($result !== \TuurioId\Core\Settings\Internal\TakeoverResult::Stored) {
            $this->logger->notice('tuurio-id.setup.refused', ['reason' => $result === \TuurioId\Core\Settings\Internal\TakeoverResult::NoConsent ? 'no consent to connect' : 'acting account is no administrator of the installation', 'at' => $now] + $logContext);
            return $this->responses->withMessage($target, UserMessage::SetupExpired);
        }
        $this->logger->info('tuurio-id.setup.access-data-stored', ['issuer' => $issuer->value, 'client_id' => $created['clientId'], 'first' => !CoreSettings::wasConnectedIn($before), 'way' => 'guided', 'at' => $now] + $logContext);
        $this->takeover->checkNew($issuer, CoreSettings::connectionIn($before)?->issuer, $setupId, $account, $logContext);
        $this->offerTenant($run, $issuer);
        // The message tells the binding that the run ended with a connection, so that its page goes
        // on with the steps after the connection instead of showing the guided way again. After an
        // earlier connection with another client, it also says that the earlier entry remains at
        // Tuurio, which keeps sending sign-out messages to this website until it is deleted.
        $previous = CoreSettings::connectionIn($before);
        $replaced = $previous !== null && !hash_equals($previous->clientId, $created['clientId']);
        return $this->responses->withMessage($target, $replaced ? UserMessage::GuidedConnectedReplaced : UserMessage::GuidedConnected);
    }
    /**
     * Offers the identifier of the tenant Tuurio named after the approval (ANF-KERN-747 (1)).
     *
     * After the access data are stored, so that the stored tenant domain is the one Tuurio named the
     * identifier for. A failure does not undo the setup: the value stays empty, and the first sign-in
     * of a linked administrator of the installation sets it (ANF-KERN-747 (2)).
     *
     * @param GuidedRun $run    The run.
     * @param Issuer    $issuer The tenant domain of the stored access data.
     */
    private function offerTenant(\TuurioId\Core\Settings\Internal\GuidedRun $run, Issuer $issuer): void
    {
        if ($this->tenants === null || $run->tenantId === null) {
            return;
        }
        try {
            $this->tenants->offer($run->tenantId, $issuer, 'guided');
        } catch (\RuntimeException) {
            $this->logger->warning('tuurio-id.tenant.identifier-failed', ['way' => 'guided']);
        }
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

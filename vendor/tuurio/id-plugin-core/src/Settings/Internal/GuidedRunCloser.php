<?php

/**
 * Ending a run of the guided setup that is over, the same for every cause.
 *
 * Use cases UC-01, step 3, and UC-05. Requirements ANF-KERN-602 (f) (the provisioning session is ended
 * at Tuurio and its data deleted once the setup is completed, cancelled or replaced) and ANF-KERN-136
 * (switching off and removing end running operations).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Takes the run out of the store and ends its provisioning session at Tuurio.
 *
 * The run is deleted first, so that no other request can use it any more; a failure to end the session
 * at Tuurio is logged with its status only and changes nothing else, because Tuurio ends the session
 * itself after its lifetime.
 */
final class GuidedRunCloser
{
    /**
     * Creates the closer.
     *
     * @param ShortLivedStore $store  Holds the run.
     * @param ProvisioningApi $api    The calls to Tuurio.
     * @param Clock           $clock  The clock.
     * @param LoggerInterface $logger The log, already guarded by the caller.
     */
    public function __construct(private readonly ShortLivedStore $store, private readonly \TuurioId\Core\Settings\Internal\ProvisioningApi $api, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Ends the stored run, if there is one.
     *
     * @param string $why Why the run is over, for the log.
     *
     * @throws \RuntimeException If the store fails.
     */
    public function endStored(string $why): void
    {
        $this->end($this->store->take(\TuurioId\Core\Settings\Internal\GuidedRun::KEY), $why);
    }
    /**
     * Ends a run that was already taken out of the store.
     *
     * @param string|null $stored The run as it was stored, if any.
     * @param string      $why    Why the run is over, for the log.
     */
    public function end(?string $stored, string $why): void
    {
        $run = $stored === null ? null : \TuurioId\Core\Settings\Internal\GuidedRun::decode($stored);
        if ($run === null || $run->session === null) {
            return;
        }
        try {
            $this->api->logout($run->session);
        } catch (\TuurioId\Core\Settings\Internal\ProvisioningFailure $failure) {
            $this->logger->notice('tuurio-id.setup.guided-session-not-ended', ['why' => $why, 'at' => gmdate('Y-m-d\TH:i:s\Z', $this->clock->now())] + $failure->logDetails());
        }
    }
}

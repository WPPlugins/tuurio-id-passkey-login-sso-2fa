<?php

/**
 * Writes the account module's entries to the binding's log store, once per event.
 *
 * Use cases UC-10 step 7, UC-11 step 8, UC-20 step 6, UC-21 step 5, UC-22 step 6, UC-26 step 4.
 * Requirements ANF-KERN-119 (every link with its way, every refused confirmation, waiting-room entry,
 * decision and refused link, each with UTC time, acting person, website account and Tuurio account,
 * without secrets), ANF-KERN-128 (the previous address only in its own field, which the log store
 * forgets after the period of ANF-KERN-631), ANF-KERN-130 (no more personal data than needed) and
 * ANF-KERN-631 (a failing log changes no operation).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Appends one entry per event; the e-mail address goes only into the log store's own field.
 *
 * Every caller names the full message name as a fixed text, `tuurio-id.` and parts with hyphens, as
 * every module does, so the check of the log's documentation finds it; the operation the log store
 * keeps is that name without `tuurio-id.` and with underscores (`tuurio-id.link-request.sent` →
 * `link_request.sent`).
 *
 * One event is one entry (ANF-KERN-119): the entry goes to the log store only, with its acting
 * account, the account concerned, the Tuurio account and the address in their own fields. The
 * PSR-3 log is not written as well: the system bindings pass the core's own log of the diagnostics
 * module as the PSR-3 log, which writes to the same store, so a second write would show every event twice, once without its acting person. A failing log
 * store loses its entry, which is noted in the PSR-3 log, and the operation goes on.
 */
final class AuditTrail
{
    /**
     * The PSR-3 log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the trail.
     *
     * @param AuditLog        $log    The binding's log store.
     * @param LoggerInterface $logger The binding's PSR-3 log.
     * @param Clock           $clock  The clock.
     */
    public function __construct(private readonly AuditLog $log, LoggerInterface $logger, private readonly Clock $clock)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Records an event.
     *
     * @param string                $name          The full message name, for example
     *                                             `tuurio-id.link.created`.
     * @param AccountRef|null       $actor         The acting account, or null for the person signing
     *                                             in or the core itself.
     * @param AccountRef|null       $account       The website account concerned.
     * @param TuurioAccountId|null  $tuurioAccount The Tuurio account concerned.
     * @param array<string, string> $details       Further values such as the way or the reason.
     * @param string|null           $email         An address the event needs, for example the previous
     *                                             one after a takeover; never written to the PSR-3 log.
     *
     * @throws \InvalidArgumentException If the name is no message name of the core.
     */
    public function record(string $name, ?AccountRef $actor, ?AccountRef $account, ?TuurioAccountId $tuurioAccount, array $details = [], ?string $email = null): void
    {
        if (preg_match('/^tuurio-id\.([a-z][a-z0-9-]*(?:\.[a-z][a-z0-9-]*)+)$/D', $name, $parts) !== 1) {
            throw new \InvalidArgumentException('Not a message name of the core');
        }
        $action = str_replace('-', '_', $parts[1]);
        try {
            $this->log->append(new AuditEntry($this->clock->now(), $action, $actor, $account, $tuurioAccount, $email, null, $details));
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.audit.failed', ['action' => $action, 'failure' => $failure::class]);
        }
    }
}

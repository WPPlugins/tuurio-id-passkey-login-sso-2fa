<?php

/**
 * Runs a critical operation after every check passed.
 *
 * Use cases UC-15, step 5, and UC-25, steps 5 and 6. Requirements ANF-KERN-423 (before running, check
 * that subject, rights and settings did not change; run exactly as requested; log with both persons),
 * ANF-KERN-136 (the state checked immediately before the effect), ANF-KERN-142 (a failed operation
 * changes nothing the log does not say) and ANF-KERN-631 (log entries without secrets).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The one place where a critical operation's handler is called, so that every way to an operation
 * (directly after the renewed sign-in, after a four-eyes approval, after the confirmation link)
 * checks the state and logs alike.
 */
final class OperationRunner
{
    /**
     * The log; a failing log changes nothing ({@see GuardedLogger}).
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the runner.
     *
     * @param CriticalOperationRegistry $registry The register of operations and handlers.
     * @param AuditLog                  $audit    The log store.
     * @param Clock                     $clock    The clock.
     * @param LoggerInterface           $logger   The log.
     */
    public function __construct(private readonly \TuurioId\Core\Protection\Api\CriticalOperationRegistry $registry, private readonly AuditLog $audit, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reads the state an operation relies on now.
     *
     * @param OperationRequest $request The request.
     *
     * @return string|null The handler's fingerprint, or null if the operation has no handler.
     *
     * @throws \RuntimeException If the handler cannot read the state.
     *
     * @phpstan-impure
     */
    public function stateOf(\TuurioId\Core\Protection\Api\OperationRequest $request): ?string
    {
        return $this->registry->handler($request->operation)?->state($request);
    }
    /**
     * Runs an operation if its state is still the expected one.
     *
     * @param OperationRequest $request       The request, unchanged since it was asked for.
     * @param string           $expectedState The state when it was asked for.
     * @param OperationActors  $actors        The requester and, where there is one, the approver.
     *
     * @return UserMessage {@see UserMessage::CriticalOperationDone} if it ran;
     *                     {@see UserMessage::CriticalOperationStateChanged} if the state differs;
     *                     {@see UserMessage::CriticalOperationFailed} if there is no handler or the
     *                     handler failed.
     */
    public function run(\TuurioId\Core\Protection\Api\OperationRequest $request, string $expectedState, \TuurioId\Core\Protection\Api\OperationActors $actors): UserMessage
    {
        $handler = $this->registry->handler($request->operation);
        if ($handler === null) {
            $this->logger->error('tuurio-id.critical-operation.no-handler', ['operation' => $request->operation]);
            return UserMessage::CriticalOperationFailed;
        }
        try {
            if (!hash_equals($expectedState, $handler->state($request)) || !$handler->execute($request, $actors, $expectedState)) {
                $this->record('critical_operation.state_changed', $request, $actors);
                return UserMessage::CriticalOperationStateChanged;
            }
        } catch (\Throwable $failure) {
            $this->record('critical_operation.failed', $request, $actors, ['error' => $failure::class]);
            return UserMessage::CriticalOperationFailed;
        }
        $this->record('critical_operation.executed', $request, $actors);
        return UserMessage::CriticalOperationDone;
    }
    /**
     * Writes the outcome to the log store, as one entry with both persons (ANF-KERN-119).
     *
     * Not to the PSR-3 log as well: the system bindings pass the core's log as the PSR-3 log, which
     * writes to the same store, so the outcome would stand there twice.
     *
     * @param string           $action  The outcome, as the operation of the log store names it.
     * @param OperationRequest      $request The request.
     * @param OperationActors       $actors  The persons.
     * @param array<string, string> $extra   Further details, for example the class of a failure.
     */
    private function record(string $action, \TuurioId\Core\Protection\Api\OperationRequest $request, \TuurioId\Core\Protection\Api\OperationActors $actors, array $extra = []): void
    {
        $details = ['operation' => $request->operation, 'subject' => $request->subject] + $extra;
        if ($actors->approver !== null) {
            $details['approver'] = $actors->approver->pool . '|' . $actors->approver->id;
        }
        if ($actors->approverTuurio !== null) {
            $details['approver_tuurio'] = $actors->approverTuurio->issuer->value . '|' . $actors->approverTuurio->subject;
        }
        try {
            $this->audit->append(new AuditEntry($this->clock->now(), $action, $actors->requester, null, $actors->requesterTuurio, null, null, $details));
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.critical-operation.audit-failed', ['error' => $failure::class, 'action' => $action]);
        }
    }
}

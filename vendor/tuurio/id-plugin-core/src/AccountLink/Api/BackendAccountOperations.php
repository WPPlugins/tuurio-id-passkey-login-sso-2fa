<?php

/**
 * The handler of the critical operation "link an account with backend access, or remove its link".
 *
 * Use cases UC-09, UC-20, UC-21. Requirements ANF-KERN-422 (linking an account with backend access and
 * removing its link are critical operations), ANF-KERN-423 (with the four-eyes approval where switched
 * on; the state is compared again before the operation runs) and ANF-KERN-114 (2), ANF-KERN-121.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Api;

use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
/**
 * Hands each request to the service of its kind: a decision of the waiting room or a removal.
 *
 * {@see CriticalOperation::LinkOrUnlinkBackendAccount} has one handler; the field `kind` of the request
 * says whose decision it is. A request of an unknown kind describes an empty state and runs nothing.
 * {@see AccountServices} registers this handler with the register of critical operations.
 */
final class BackendAccountOperations implements CriticalOperationHandler
{
    /**
     * Creates the handler.
     *
     * @param WaitingRoom $waitingRoom Decisions of the waiting room.
     * @param Unlinking   $unlinking   Removing links.
     */
    public function __construct(private readonly \TuurioId\Core\AccountLink\Api\WaitingRoom $waitingRoom, private readonly \TuurioId\Core\AccountLink\Api\Unlinking $unlinking)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function state(OperationRequest $request): string
    {
        return match ($request->payload['kind'] ?? '') {
            \TuurioId\Core\AccountLink\Api\WaitingRoom::OPERATION_KIND => $this->waitingRoom->operationState($request),
            \TuurioId\Core\AccountLink\Api\Unlinking::OPERATION_KIND => $this->unlinking->operationState($request),
            default => hash('sha256', 'unknown kind'),
        };
    }
    /**
     * {@inheritDoc}
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expectedState): bool
    {
        return match ($request->payload['kind'] ?? '') {
            \TuurioId\Core\AccountLink\Api\WaitingRoom::OPERATION_KIND => $this->waitingRoom->executeOperation($request, $actors),
            \TuurioId\Core\AccountLink\Api\Unlinking::OPERATION_KIND => $this->unlinking->executeOperation($request, $actors),
            default => \false,
        };
    }
}

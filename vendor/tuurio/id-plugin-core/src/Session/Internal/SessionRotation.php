<?php

/**
 * Keeps the end of a website session effective across changes of its identifier.
 *
 * Use cases UC-06, UC-08, UC-11, UC-15 and UC-25. Requirements ANF-KERN-136, ANF-KERN-141 (4),
 * ANF-KERN-201, ANF-KERN-204 and ANF-KERN-207.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Shared\Api\Clock;
/**
 * Checks the session carried through a renewed sign-in, independently of the proof.
 *
 * The proof can name another person or be newer than the refusal. A rotation keeps the original
 * record and its lookup keys. The lineage follows that session alone, even if the operation
 * changes the current browser session or the person signs in independently on another device.
 */
final class SessionRotation
{
    /**
     * Creates the guard for returns that can rotate the identifier.
     *
     * @param HostSessions    $sessions The host's sessions.
     * @param LogoutMarkers   $markers  The same marks as on a regular page view.
     * @param Clock           $clock    The website clock.
     * @param LoggerInterface $logger   The guarded log.
     */
    public function __construct(private readonly HostSessions $sessions, private readonly \TuurioId\Core\Session\Internal\LogoutMarkers $markers, private readonly Clock $clock, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Checks before the operation and after the write, even on a failed return.
     *
     * @param VerifiedSignIn               $verified The verified return.
     * @param \Closure(): ResponseInterface $complete The operation that may rotate the session.
     *
     * @return ResponseInterface|null The redirect, or null if the session cannot continue.
     */
    public function complete(VerifiedSignIn $verified, \Closure $complete): ?ResponseInterface
    {
        $current = $this->sessions->current();
        if ($current?->record === null || EmergencySession::tryDecode($current->record) !== null) {
            return $complete();
        }
        $record = \TuurioId\Core\Session\Internal\SessionRecord::decode($current->record);
        if ($this->markers->coversRecord($record)) {
            $this->sessions->end($current->id);
            return null;
        }
        try {
            $response = $complete();
        } finally {
            $ended = $this->endIfInvalid($record, $verified->identity->issuedAt);
        }
        return $ended ? null : $response;
    }
    /**
     * A refusal may have looked up only the old identifier. End its successors on a matching mark
     * or when a delay or store failure prevents ruling one out.
     *
     * @param SessionRecord $record   The original record.
     * @param int           $issuedAt Issue time of the new proof, never the age of the old session.
     *
     * @return bool True if the session cannot continue.
     */
    private function endIfInvalid(\TuurioId\Core\Session\Internal\SessionRecord $record, int $issuedAt): bool
    {
        $end = \true;
        try {
            $end = $this->markers->coversRecord($record) || \TuurioId\Core\Session\Internal\LogoutMarkers::tooOldToBegin($issuedAt, $this->clock->now());
        } finally {
            if ($end) {
                foreach ($this->sessions->findByLookupKey(\TuurioId\Core\Session\Internal\SessionRecord::lineageKey($record->lineage)) as $id) {
                    $this->sessions->end($id);
                }
                $this->logger->info('tuurio-id.session.ended', ['reason' => 'session could not continue after a renewed sign-in']);
            }
        }
        return $end;
    }
}

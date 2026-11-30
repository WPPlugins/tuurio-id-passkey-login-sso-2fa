<?php

/**
 * The regular end of the sessions through Tuurio whose time is up.
 *
 * Use cases UC-12 and UC-23 F1. Requirements ANF-KERN-731 (draft: a session whose longest duration or
 * limit of inactivity has passed ends at the regular run, also without a request with that session),
 * ANF-KERN-204 (ended on the server at once), ANF-KERN-206 (longest duration and limit of inactivity,
 * apart for accounts without and with backend access), ANF-KERN-407 (a session of the emergency access
 * ends with its period) and ANF-KERN-623 (the interval of the regular checks).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessionReader;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\PeriodicTask;
use TuurioId\Core\Protection\Api\EmergencySession;
use TuurioId\Core\Session\Internal\SessionRecord;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
/**
 * A periodic task of the session module; the binding lists it among the tasks of `PeriodicTasks`.
 *
 * Why. Every request with a session checks its limits ({@see WebsiteSessions::check()}); a session
 * nobody uses any more is never checked and stays in the host's store. A host that counts or lists its
 * sessions shows it as valid, and once the plugin's data are gone it could count again. So the run ends
 * what is past its time. It decides by the limits alone, the same ones a request applies: the longest
 * duration from the sign-in at Tuurio and the limit of inactivity for the account's backend access as
 * read now, and for a session of the emergency access its period. Whether a link still holds is not
 * its business; that is decided when the link changes and at the next request.
 *
 * A session whose record cannot be read is ended, as a request would end it. A session that cannot be
 * read or ended stops no other; the run then fails, so the scheduler logs it and tries again at the
 * next interval.
 *
 * Example:
 *
 * ```php
 * $tasks = new PeriodicTasks([..., new ExpiredSessions($sessions, $sessions, $settings, $accounts, $clock, $logger)], $durable, $shortLived, $clock, $logger);
 * ```
 */
final class ExpiredSessions implements PeriodicTask
{
    /**
     * The task's name.
     */
    public const NAME = 'expired-sessions';
    /**
     * The interval: 60 minutes, as the regular checks (ANF-KERN-623).
     */
    public const INTERVAL_SECONDS = 3600;
    /**
     * The log, guarded.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the task.
     *
     * @param HostSessions      $sessions The host's sessions.
     * @param HostSessionReader $reader   Reads one session by its identifier.
     * @param CoreSettings      $settings The settings, for the limits.
     * @param AccountDirectory  $accounts The website's accounts, for the backend access.
     * @param Clock             $clock    The clock.
     * @param LoggerInterface   $logger   The binding's log.
     */
    public function __construct(private readonly HostSessions $sessions, private readonly HostSessionReader $reader, private readonly CoreSettings $settings, private readonly AccountDirectory $accounts, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return self::NAME;
    }
    /**
     * {@inheritDoc}
     */
    public function intervalSeconds(): int
    {
        return self::INTERVAL_SECONDS;
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException If the sessions cannot be listed, or at least one session could not be
     *                           read or ended; every other session was handled first.
     */
    public function run(): void
    {
        $ended = 0;
        $failed = 0;
        foreach ($this->sessions->coreSessions() as $sessionId) {
            try {
                $reason = $this->reasonToEnd($sessionId);
                if ($reason !== null) {
                    $this->sessions->end($sessionId);
                    $ended++;
                    $this->logger->info('tuurio-id.session.ended', ['reason' => $reason, 'by' => 'regular run']);
                }
            } catch (\Throwable $failure) {
                $failed++;
                $this->logger->error('tuurio-id.session.expired-not-ended', ['error' => $failure::class]);
            }
        }
        if ($failed > 0) {
            throw new \RuntimeException('Not every session past its time could be ended');
        }
    }
    /**
     * Tells why a session must end now, by its limits alone.
     *
     * @param string $sessionId The session's identifier.
     *
     * @return string|null The reason, or null if the session may go on or no longer exists.
     *
     * @throws \RuntimeException If the host fails.
     */
    private function reasonToEnd(string $sessionId): ?string
    {
        $session = $this->reader->read($sessionId);
        if ($session === null || $session->record === null) {
            return null;
        }
        $now = $this->clock->now();
        $emergency = EmergencySession::tryDecode($session->record);
        if ($emergency !== null) {
            return $emergency->isRunning($now) ? null : 'period of the emergency access reached';
        }
        try {
            $record = SessionRecord::decode($session->record);
        } catch (InvalidInput) {
            return 'record unreadable or of another format';
        }
        $limits = $this->settings->sessionLimits($this->accounts->status($session->account)->backendAccess);
        if ($now - $record->authTime >= $limits->maxSeconds) {
            return 'maximum duration reached';
        }
        return $limits->idleSeconds !== null && $now - $record->lastActivity >= $limits->idleSeconds ? 'inactivity limit reached' : null;
    }
}

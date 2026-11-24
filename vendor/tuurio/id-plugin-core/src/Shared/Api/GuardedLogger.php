<?php

/**
 * A log that cannot change the outcome of an operation.
 *
 * Use cases UC-08, UC-12, UC-13 and UC-14. Requirement ANF-KERN-631 (the core keeps a log); failure part-way:
 * what follows an effective write must not be cut short.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

use TuurioIdVendor\Psr\Log\AbstractLogger;
use TuurioIdVendor\Psr\Log\LoggerInterface;
/**
 * Passes every entry to the binding's PSR-3 log and drops it if that log fails.
 *
 * PSR-3 does not promise that a log never throws, and a log that writes to a database or a file can
 * fail. The core logs right after effective writes, for example after a link was stored; a failing
 * log there would skip what follows, such as the notice to the account, and report a failure for a
 * change that took effect. Every class of the core that takes a log therefore wraps it with
 * {@see self::around()}: at worst an entry is lost, while the operation and its answer stay the same.
 */
final class GuardedLogger extends AbstractLogger
{
    /**
     * Wraps a log.
     *
     * @param LoggerInterface $inner The binding's log.
     */
    private function __construct(private readonly LoggerInterface $inner)
    {
    }
    /**
     * Returns a log that passes entries to the given one and never fails.
     *
     * @param LoggerInterface $logger The binding's log, or a log wrapped before.
     *
     * @return self The guarded log; a log wrapped before is returned as it is.
     */
    public static function around(LoggerInterface $logger): self
    {
        return $logger instanceof self ? $logger : new self($logger);
    }
    /**
     * Passes the entry on and drops it if the binding's log fails.
     *
     * @param mixed                   $level   The level.
     * @param string|\Stringable      $message The message.
     * @param array<array-key, mixed> $context The context.
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        try {
            $this->inner->log($level, $message, $context);
        } catch (\Throwable) {
            // The entry is lost; what the core does must not depend on its log.
        }
    }
}

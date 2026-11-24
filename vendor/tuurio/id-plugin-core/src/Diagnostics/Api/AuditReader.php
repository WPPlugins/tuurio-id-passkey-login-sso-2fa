<?php

/**
 * Reading the core's log, for administrators of the installation only.
 *
 * Use cases UC-26 and UC-40. Requirements ANF-KERN-631 (only administrators of the website read the log;
 * it cannot be changed through the interface; a refused action without the rights is logged; injected
 * characters create no false entries) and ANF-KERN-625 (an extract for the audit report).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Binding\Api\AuditQuery;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Shared\Api\GuardedLogger;
/**
 * The only way the system binding shows the log; it offers no method that changes an entry.
 *
 * Who may read: an account that exists, is not locked, has backend access and administers the whole
 * installation, checked fresh at every call ({@see \TuurioId\Core\Binding\Api\AccountStatus::administersInstallation()}).
 * Why the whole installation: the log holds the entries of every area of the website, so an
 * administrator of one area would see persons of other areas [derivation].
 *
 * {@see self::asText()} writes entries as lines of text for a download or a report. Every field is
 * written with its name, and every character below 0x20, 0x7F, `\` and `"` inside a value is escaped,
 * so a value can never end its line or look like another field (ANF-KERN-631).
 *
 * Example, on the binding's page of the log:
 *
 * ```php
 * $entries = $reader->read(new AuditQuery(since: $from, limit: 100));
 * if ($entries === null) {
 *     // show "not allowed"
 * }
 * ```
 */
final class AuditReader
{
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the reader.
     *
     * @param AuditLog         $log      The binding's log storage.
     * @param HostSessions     $sessions The binding's sessions, for the account that asks.
     * @param AccountDirectory $accounts The binding's accounts, for the rights of that account.
     * @param LoggerInterface  $logger   The core's log.
     */
    public function __construct(private readonly AuditLog $log, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Reads entries for the signed-in administrator.
     *
     * @param AuditQuery $query The filters and the page.
     *
     * @return list<AuditEntry>|null The entries, or null if the signed-in account may not read the log;
     *                               the refusal is logged.
     *
     * @throws \RuntimeException If the binding's storage fails.
     *
     * @phpstan-impure
     */
    public function read(AuditQuery $query): ?array
    {
        $current = $this->sessions->current();
        if ($current === null || !$this->accounts->status($current->account)->administersInstallation()) {
            $this->logger->notice('tuurio-id.audit-log.refused', ['reason' => 'no administrator of the installation', 'account' => $current?->account->id, 'pool' => $current?->account->pool]);
            return null;
        }
        return $this->log->find($query);
    }
    /**
     * Writes entries as lines of text, one line per entry.
     *
     * @param list<AuditEntry> $entries The entries.
     *
     * @return list<string> The lines, for example
     *                      `time="2026-11-01T10:00:00Z" action="sign_in.completed" account="visitors|7" level="info"`.
     */
    public static function asText(array $entries): array
    {
        $lines = [];
        foreach ($entries as $entry) {
            $fields = ['time' => gmdate('Y-m-d\TH:i:s\Z', $entry->at), 'action' => $entry->action, 'actor' => $entry->actor === null ? null : $entry->actor->pool . '|' . $entry->actor->id, 'account' => $entry->account === null ? null : $entry->account->pool . '|' . $entry->account->id, 'tuurio_account' => $entry->tuurioAccount === null ? null : $entry->tuurioAccount->issuer->value . '|' . $entry->tuurioAccount->subject, 'email' => $entry->email, 'ip' => $entry->ip];
            $line = [];
            foreach ($fields + $entry->details as $name => $value) {
                if ($value !== null) {
                    $line[] = $name . '="' . self::escape($value) . '"';
                }
            }
            $lines[] = implode(' ', $line);
        }
        return $lines;
    }
    /**
     * Escapes a value for a line of text.
     *
     * @param string $value The value.
     *
     * @return string The value with `\`, `"` and every control character written as an escape.
     */
    private static function escape(string $value): string
    {
        return (string) preg_replace_callback('/[\x00-\x1F\x7F\\\\"]/', static fn(array $match): string => match ($match[0]) {
            '\\' => '\\\\',
            '"' => '\"',
            "\n" => '\n',
            "\r" => '\r',
            "\t" => '\t',
            default => sprintf('\x%02X', ord($match[0])),
        }, $value);
    }
}

<?php

/**
 * The core's log: turns every entry the core writes into a record of the binding's log storage.
 *
 * Use cases UC-02, UC-10, UC-11, UC-22, UC-26 and UC-40. Requirements ANF-KERN-631 (one log with time in
 * UTC, acting person, operation and account affected; no secrets or tokens; of Tuurio's answers only the
 * identifying data after ANF-KERN-501; IP addresses shortened; stored so that injected characters create
 * no false entries; the log may also go to a logging service of the server), ANF-KERN-706 (logging
 * through PSR-3) and ANF-KERN-119, ANF-KERN-407, ANF-KERN-509, ANF-KERN-510 (their events are entries of
 * this log).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\AbstractLogger;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioIdVendor\Psr\Log\LogLevel;
use TuurioId\Core\Binding\Api\AuditEntry;
use TuurioId\Core\Binding\Api\AuditLog;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * A PSR-3 log that the system binding passes to every service of the core instead of its own log.
 *
 * Every module of the core logs through PSR-3 with a fixed message name such as
 * `tuurio-id.sign-in.completed` and a context of plain values. This class is the one place where such an
 * entry becomes an {@see AuditEntry}, so the rules of ANF-KERN-631 hold for every module at once:
 *
 * - The operation is the message name without the prefix `tuurio-id.`, with `-` written as `_`
 *   (`sign_in.completed`); a message of another form is kept only as `unnamed`, never as text.
 * - The time is the binding's clock, in seconds since 1970 (UTC).
 * - The context keys `account` and `pool` name the account affected, `actor` the acting account in the
 *   same pool; without `actor` the account named is the acting one, because the modules log the
 *   signed-in person's own operations that way. A value `pool|id` names pool and account at once.
 *   `issuer` with `subject` (or `sub`) name the Tuurio account, `email` an e-mail address the
 *   operation needs, `ip` the full IP address, which is shortened here ({@see LogIpAddress}).
 * - Context keys that can carry secrets, tokens or Tuurio's free text ({@see self::FORBIDDEN_KEYS}) are
 *   dropped, whatever a module passes.
 * - An account value that names no account, for example one without pool, is kept as a detail.
 * - Every other value is a detail, stored apart from every other field; its text is kept as it is,
 *   cut to 1,000 bytes. A line break in it stays inside that detail and never starts another entry.
 *
 * A failing storage or forward never changes the operation that logs: the entry is
 * then lost. The optional forward passes every entry unchanged to a logging service of the server
 * (ANF-KERN-631, "KANN").
 *
 * Example, in the binding's wiring:
 *
 * ```php
 * $logger = new AuditTrail($auditLog, $clock, $serverLog);
 * $signIn = new SignIn(..., $logger, ...);
 * ```
 */
final class AuditTrail extends AbstractLogger
{
    /**
     * The prefix of every message name of the core.
     */
    public const PREFIX = 'tuurio-id.';
    /**
     * The operation of an entry whose message is no name of the core.
     */
    public const UNNAMED = 'unnamed';
    /**
     * The detail that holds the PSR-3 level.
     */
    public const LEVEL_DETAIL = 'level';
    /**
     * Context keys that are never stored: they can carry secrets, tokens, session identifiers or the
     * free text of an answer (ANF-KERN-501, ANF-KERN-631). A key matches without regard to letter case
     * and with `-` read as `_`.
     */
    public const FORBIDDEN_KEYS = ['access_token', 'authorization', 'body', 'client_secret', 'code', 'cookie', 'error_description', 'id_token', 'id_token_hint', 'logout_token', 'nonce', 'password', 'refresh_token', 'response', 'secret', 'session', 'session_id', 'state', 'token'];
    /**
     * Context keys that become fields of the entry, or are the entry's own time, and are therefore no
     * details.
     */
    private const FIELD_KEYS = ['account', 'actor', 'at', 'email', 'ip', 'issuer', 'pool', 'sub', 'subject'];
    /**
     * The largest length of a detail value in bytes, as {@see AuditEntry} allows.
     */
    private const DETAIL_BYTES = 1000;
    /**
     * The largest number of details, as {@see AuditEntry} allows.
     */
    private const DETAIL_COUNT = 32;
    /**
     * The forward to a logging service of the server, guarded, or null.
     */
    private readonly ?LoggerInterface $forward;
    /**
     * Creates the log.
     *
     * @param AuditLog             $log     The binding's log storage.
     * @param Clock                $clock   The binding's clock.
     * @param LoggerInterface|null $forward A logging service of the server that receives every entry as
     *                                      well, or null.
     */
    public function __construct(private readonly AuditLog $log, private readonly Clock $clock, ?LoggerInterface $forward = null)
    {
        $this->forward = $forward === null ? null : GuardedLogger::around($forward);
    }
    /**
     * Stores an entry and forwards it; never fails.
     *
     * @param mixed                   $level   The PSR-3 level.
     * @param string|\Stringable      $message The message name, for example `tuurio-id.sign-in.completed`.
     * @param array<array-key, mixed> $context The values of the entry.
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        try {
            $this->log->append(self::entry($this->clock->now(), $level, (string) $message, $context));
        } catch (\Throwable) {
            // The entry is lost; what the core does must not depend on its log (ANF-KERN-631).
        }
        $this->forward?->log($level, $message, self::withoutForbidden($context));
    }
    /**
     * Builds the entry the log stores for a PSR-3 call.
     *
     * Public so that a binding with its own PSR-3 log, and the tests, can check the mapping without a
     * storage.
     *
     * @param int                     $at      The time in seconds since 1970 (UTC).
     * @param mixed                   $level   The PSR-3 level.
     * @param string                  $message The message name.
     * @param array<array-key, mixed> $context The values of the entry.
     *
     * @return AuditEntry The entry, without identifier.
     */
    public static function entry(int $at, mixed $level, string $message, array $context): AuditEntry
    {
        $values = [];
        foreach ($context as $key => $value) {
            $values[self::keyName((string) $key)] = $value;
        }
        $pool = self::text($values['pool'] ?? null);
        $account = self::account($values['account'] ?? null, $pool);
        $actor = self::text($values['actor'] ?? null) === null ? $account : self::account($values['actor'], $pool ?? $account?->pool);
        $details = [self::LEVEL_DETAIL => self::level($level)];
        foreach (['account' => $account, 'actor' => $actor] as $key => $parsed) {
            $raw = self::text($values[$key] ?? null);
            if ($parsed === null && $raw !== null) {
                $details[$key] = (string) self::detail($raw);
            }
        }
        foreach ($values as $key => $value) {
            if (count($details) >= self::DETAIL_COUNT) {
                break;
            }
            $detail = self::detail($value);
            if ($detail !== null && self::isDetail($key)) {
                $details[$key] = $detail;
            }
        }
        $email = self::text($values['email'] ?? null);
        $ip = self::text($values['ip'] ?? null);
        return new AuditEntry($at, self::action($message), $actor, $account, self::tuurioAccount($values['issuer'] ?? null, $values['subject'] ?? $values['sub'] ?? null), $email !== null && strlen($email) <= 254 && preg_match('/^[^\x00-\x1F\x7F\s]+@[^\x00-\x1F\x7F\s]+$/D', $email) === 1 ? $email : null, $ip === null ? null : \TuurioId\Core\Diagnostics\Api\LogIpAddress::shorten($ip), $details);
    }
    /**
     * Turns a message into the name of an operation.
     *
     * @param string $message The message.
     *
     * @return string The operation, or {@see self::UNNAMED}.
     */
    private static function action(string $message): string
    {
        if (!str_starts_with($message, self::PREFIX)) {
            return self::UNNAMED;
        }
        $action = str_replace('-', '_', substr($message, strlen(self::PREFIX)));
        return preg_match(AuditEntry::NAME_PATTERN, $action) === 1 ? $action : self::UNNAMED;
    }
    /**
     * Writes a context key as the name of a detail.
     *
     * @param string $key The key.
     *
     * @return string The key in lower case with `-` written as `_`.
     */
    private static function keyName(string $key): string
    {
        return str_replace('-', '_', strtolower($key));
    }
    /**
     * Tells whether a key becomes a detail.
     *
     * @param string $key The key, written by {@see self::keyName()}.
     *
     * @return bool False for fields, forbidden keys and keys that are no name.
     */
    private static function isDetail(string $key): bool
    {
        return !in_array($key, self::FIELD_KEYS, \true) && !self::isForbidden($key) && preg_match(AuditEntry::NAME_PATTERN, $key) === 1;
    }
    /**
     * Tells whether a key can carry a secret.
     *
     * @param string $key The key, written by {@see self::keyName()}.
     *
     * @return bool True if it is one of {@see self::FORBIDDEN_KEYS} or ends in `_token` or `_secret`.
     */
    private static function isForbidden(string $key): bool
    {
        return in_array($key, self::FORBIDDEN_KEYS, \true) || str_ends_with($key, '_token') || str_ends_with($key, '_secret');
    }
    /**
     * Removes the forbidden keys and shortens the IP address before an entry leaves the core.
     *
     * The logging service of the server gets the address as shortened as the log store does
     * (ANF-KERN-631); a value that is no address is left out.
     *
     * @param array<array-key, mixed> $context The values of the entry.
     *
     * @return array<array-key, mixed> The values without forbidden keys, with a shortened `ip`.
     */
    private static function withoutForbidden(array $context): array
    {
        $kept = array_filter($context, static fn(int|string $key): bool => !self::isForbidden(self::keyName((string) $key)), \ARRAY_FILTER_USE_KEY);
        foreach ($kept as $key => $value) {
            if (self::keyName((string) $key) !== 'ip') {
                continue;
            }
            $text = self::text($value);
            $short = $text === null ? null : \TuurioId\Core\Diagnostics\Api\LogIpAddress::shorten($text);
            if ($short === null) {
                unset($kept[$key]);
            } else {
                $kept[$key] = $short;
            }
        }
        return $kept;
    }
    /**
     * Writes a PSR-3 level as text.
     *
     * @param mixed $level The level.
     *
     * @return string One of the eight PSR-3 levels, or `unknown`.
     */
    private static function level(mixed $level): string
    {
        $levels = [LogLevel::EMERGENCY, LogLevel::ALERT, LogLevel::CRITICAL, LogLevel::ERROR, LogLevel::WARNING, LogLevel::NOTICE, LogLevel::INFO, LogLevel::DEBUG];
        return is_string($level) && in_array($level, $levels, \true) ? $level : 'unknown';
    }
    /**
     * Writes a context value as a detail.
     *
     * @param mixed $value The value.
     *
     * @return string|null The text, cut to 1,000 bytes at a character boundary; null for values that are
     *                     not stored (null and objects other than text).
     */
    private static function detail(mixed $value): ?string
    {
        $text = match (\true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value), is_string($value) => (string) $value,
            $value instanceof \Stringable => (string) $value,
            is_array($value) => json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_PARTIAL_OUTPUT_ON_ERROR),
            default => null,
        };
        if (!is_string($text)) {
            return null;
        }
        if (strlen($text) <= self::DETAIL_BYTES) {
            return $text;
        }
        $cut = substr($text, 0, self::DETAIL_BYTES);
        for ($dropped = 0; $dropped < 3 && preg_match('//u', $cut) !== 1; $dropped++) {
            $cut = substr($cut, 0, -1);
        }
        return $cut;
    }
    /**
     * Reads a context value as non-empty text.
     *
     * @param mixed $value The value.
     *
     * @return string|null The text, or null if the value is no non-empty text or number.
     */
    private static function text(mixed $value): ?string
    {
        if (is_int($value)) {
            return (string) $value;
        }
        return is_string($value) && $value !== '' ? $value : null;
    }
    /**
     * Reads an account from a context value.
     *
     * @param mixed       $value The value: an account identifier, or `pool|id`.
     * @param string|null $pool  The pool named separately, if any.
     *
     * @return AccountRef|null The account, or null if the value names none.
     */
    private static function account(mixed $value, ?string $pool): ?AccountRef
    {
        $id = self::text($value);
        if ($id === null) {
            return null;
        }
        if ($pool === null && str_contains($id, '|')) {
            [$pool, $id] = explode('|', $id, 2);
        }
        try {
            return new AccountRef($id, $pool ?? '');
        } catch (\Throwable) {
            return null;
        }
    }
    /**
     * Reads a Tuurio account from the context values.
     *
     * @param mixed $issuer  The issuer.
     * @param mixed $subject The subject.
     *
     * @return TuurioAccountId|null The account, or null if the values name none.
     */
    private static function tuurioAccount(mixed $issuer, mixed $subject): ?TuurioAccountId
    {
        $issuer = self::text($issuer);
        $subject = self::text($subject);
        if ($issuer === null || $subject === null) {
            return null;
        }
        try {
            return new TuurioAccountId(Issuer::fromString($issuer), $subject);
        } catch (\Throwable) {
            return null;
        }
    }
}

<?php

/**
 * The handover of a sign-in to a host that begins its session in its own sign-in chain.
 *
 * Use cases UC-12 steps 5 to 7 and UC-24 step 5. Requirements ANF-KERN-732 (draft: instead of a session
 * the core issues a handover bound to the browser, the account and its pool, redeemable once and valid
 * for at most 60 seconds; when it is redeemed the state of the sign-in is checked again), ANF-KERN-136,
 * ANF-KERN-201 to ANF-KERN-204, ANF-KERN-209 (the binding of the browser) and the requirements of the
 * hosts that need it (ANF-T3-203, ANF-DR-203).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\HostSession;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Binding\Api\LinkStore;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Session handling for a host whose own sign-in chain must begin the session: where the core would begin
 * a session, a ticket is kept instead, and the host redeems it inside its chain.
 *
 * Why. Some hosts give a session its identifier, log the sign-in, raise their event and ask for their
 * second factor only inside their own sign-in chain; a session written past that chain would skip all
 * of it. Such a binding hands this class to the core in place of its own {@see HostSessions}. The core
 * does not change: {@see HostSessions::start()} keeps a ticket, every other call goes to the binding's
 * sessions.
 *
 * The ticket. It is kept on the server under a fingerprint of the browser's binding value
 * ({@see BrowserBinding}) and the account pool, so it needs no value of its own in a cookie or an
 * address: the browser that completed the sign-in is the only one that holds the binding value. It is
 * valid for {@see self::VALIDITY_SECONDS} and redeemed once; of two requests at the same moment one
 * gets it. A new sign-in of the same browser in the same pool replaces an open ticket.
 *
 * Before the sign-in. The binding calls {@see self::forBrowser()} with the request before it hands the
 * request to the core; without a browser binding no ticket is kept and the sign-in fails closed.
 *
 * When it is redeemed, the account is read again: it must exist, not be locked, have the backend access
 * and the link it had when the ticket was kept (ANF-KERN-136). A ticket counts as a session through
 * Tuurio while it is open: it is listed among the core's sessions and found under its lookup keys, so a
 * logout notice from Tuurio, the removal of a link, a lock or switching the plugin off ends it like a
 * session, and it can no longer be redeemed.
 *
 * The binding's part: in its chain it calls {@see self::redeem()}, signs the account of the ticket in
 * and stores the ticket's record and lookup keys with the new session, as its own
 * {@see HostSessions::start()} does. It redeems only on a fixed path of its own that carries no
 * authorization code and no `state` (ANF-KERN-313).
 *
 * Example:
 *
 * ```php
 * $tickets = new SessionTickets($hostSessions, $durable, $accounts, $linkStore, $clock, $logger);
 * $tickets->forBrowser($request);
 * $response = $signIn->complete($request);
 * // ... later, in the host's sign-in chain, on the fixed path:
 * $ticket = $tickets->redeem($request, 'visitors');
 * ```
 */
final class SessionTickets implements HostSessions
{
    /**
     * Seconds a ticket is valid (ANF-KERN-732).
     */
    public const VALIDITY_SECONDS = 60;
    /**
     * Collection of the durable store that holds the open tickets.
     */
    public const COLLECTION = 'session-tickets';
    /**
     * Prefix of the identifier a ticket has in place of a session's.
     */
    public const ID_PREFIX = 'ticket:';
    /**
     * Value of an entry whose ticket a request has claimed.
     */
    private const CLAIMED = 'claimed';
    /**
     * Entries read per page when the open tickets are listed.
     */
    private const PAGE = 200;
    /**
     * The binding value of the browser of the current request, or null.
     */
    private ?string $browser = null;
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the session handling.
     *
     * @param HostSessions     $inner    The binding's own session handling.
     * @param DurableStore     $durable  Holds the open tickets; its `replace()` decides which of two
     *                                   requests redeems one.
     * @param AccountDirectory $accounts The website's accounts.
     * @param LinkStore        $links    The account links.
     * @param Clock            $clock    The clock.
     * @param LoggerInterface  $logger   The binding's log.
     */
    public function __construct(private readonly HostSessions $inner, private readonly DurableStore $durable, private readonly AccountDirectory $accounts, private readonly LinkStore $links, private readonly Clock $clock, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Names the browser of the current request; called by the binding before the core handles it.
     *
     * @param ServerRequestInterface $request The request.
     */
    public function forBrowser(ServerRequestInterface $request): void
    {
        $this->browser = BrowserBinding::fromRequest($request);
    }
    /**
     * {@inheritDoc}
     *
     * Keeps a ticket instead of beginning a session (ANF-KERN-732).
     *
     * @return string The identifier of the ticket, which {@see self::end()} takes like a session's.
     *
     * @throws \RuntimeException If the request has no browser binding or the store fails; then no
     *                           ticket exists.
     */
    public function start(AccountRef $account, string $record, array $lookupKeys): string
    {
        if ($this->browser === null) {
            throw new \RuntimeException('A sign-in without the binding of the browser gets no ticket');
        }
        $status = $this->accounts->status($account);
        $link = $this->links->findByAccount($account);
        $key = self::key($this->browser, $account->pool);
        $now = $this->clock->now();
        $this->durable->put(self::COLLECTION, $key, self::encode(['id' => $account->id, 'pool' => $account->pool, 'record' => $record, 'keys' => $lookupKeys, 'backend' => $status->backendAccess, 'issuer' => $link?->issuer->value, 'subject' => $link?->subject, 'until' => $now + self::VALIDITY_SECONDS]), $now + self::VALIDITY_SECONDS);
        return self::ID_PREFIX . $key;
    }
    /**
     * Redeems the ticket of the request's browser for an account pool, once.
     *
     * @param ServerRequestInterface $request The request in the host's sign-in chain.
     * @param string                 $pool    The account pool of the chain that asks (ANF-KERN-141);
     *                                        a ticket of another pool is not this chain's and stays.
     *
     * @return SessionTicket|null The account to sign in with record and lookup keys; null if the
     *                            browser has no open ticket for the pool, it expired, another request
     *                            redeemed it, or the account, its backend access or its link changed
     *                            since it was kept. After null the binding signs nobody in.
     *
     * @throws \RuntimeException If a store or the host fails; then nobody is signed in either.
     */
    public function redeem(ServerRequestInterface $request, string $pool): ?\TuurioId\Core\Session\Api\SessionTicket
    {
        $browser = BrowserBinding::fromRequest($request);
        if ($browser === null) {
            return null;
        }
        $key = self::key($browser, $pool);
        $entry = $this->durable->get(self::COLLECTION, $key);
        $ticket = $entry === null ? null : self::decode($entry->value);
        if ($entry === null || $ticket === null) {
            return null;
        }
        // The claim is the one indivisible step: of two requests exactly one replaces the value.
        if (!$this->durable->replace(self::COLLECTION, $key, $entry->value, self::CLAIMED, $ticket['until'])) {
            return null;
        }
        $this->durable->delete(self::COLLECTION, $key);
        $account = $ticket['account'];
        $context = ['pool' => $account->pool, 'account' => $account->id];
        if ($this->clock->now() >= $ticket['until']) {
            $this->logger->notice('tuurio-id.session-ticket.refused', ['reason' => 'expired'] + $context);
            return null;
        }
        $status = $this->accounts->status($account);
        $link = $this->links->findByAccount($account);
        if (!$status->isUsable() || $status->backendAccess !== $ticket['backend'] || $link?->issuer->value !== $ticket['issuer'] || $link?->subject !== $ticket['subject']) {
            $this->logger->warning('tuurio-id.session-ticket.refused', ['reason' => 'account, backend access or link changed since the sign-in'] + $context);
            return null;
        }
        return new \TuurioId\Core\Session\Api\SessionTicket($account, $ticket['record'], $ticket['keys']);
    }
    /**
     * {@inheritDoc}
     */
    public function current(): ?HostSession
    {
        return $this->inner->current();
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException Also for a ticket: it is no session yet and cannot be renewed.
     */
    public function renew(string $sessionId, string $record, array $lookupKeys): string
    {
        if (str_starts_with($sessionId, self::ID_PREFIX)) {
            throw new \RuntimeException('A ticket is no session yet and cannot be renewed');
        }
        return $this->inner->renew($sessionId, $record, $lookupKeys);
    }
    /**
     * {@inheritDoc}
     *
     * @throws \RuntimeException Also for a ticket: it is no session yet and cannot be renewed.
     */
    public function rotate(string $sessionId): string
    {
        if (str_starts_with($sessionId, self::ID_PREFIX)) {
            throw new \RuntimeException('A ticket is no session yet and cannot be renewed');
        }
        return $this->inner->rotate($sessionId);
    }
    /**
     * {@inheritDoc}
     *
     * For a ticket nothing is written: its record is the one of the sign-in until it is redeemed.
     */
    public function updateRecord(string $sessionId, string $record): void
    {
        if (!str_starts_with($sessionId, self::ID_PREFIX)) {
            $this->inner->updateRecord($sessionId, $record);
        }
    }
    /**
     * {@inheritDoc}
     *
     * Ending a ticket removes it, so it can no longer be redeemed.
     */
    public function end(string $sessionId): void
    {
        if (str_starts_with($sessionId, self::ID_PREFIX)) {
            $this->durable->delete(self::COLLECTION, substr($sessionId, strlen(self::ID_PREFIX)));
            return;
        }
        $this->inner->end($sessionId);
    }
    /**
     * {@inheritDoc}
     *
     * The open tickets are listed with the sessions, so that whatever ends every session through Tuurio
     * ends them too.
     */
    public function coreSessions(): array
    {
        return [...$this->inner->coreSessions(), ...$this->tickets(null)];
    }
    /**
     * {@inheritDoc}
     *
     * The open tickets kept under the key are found with the sessions.
     */
    public function findByLookupKey(string $lookupKey): array
    {
        return [...$this->inner->findByLookupKey($lookupKey), ...$this->tickets($lookupKey)];
    }
    /**
     * Lists the identifiers of the open tickets, all of them or the ones kept under a lookup key.
     *
     * @param string|null $lookupKey The lookup key, or null for every ticket.
     *
     * @return list<string> The identifiers.
     */
    private function tickets(?string $lookupKey): array
    {
        $found = [];
        $after = null;
        $now = $this->clock->now();
        do {
            $page = $this->durable->entries(self::COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                $ticket = self::decode($entry->value);
                if ($ticket !== null && $ticket['until'] > $now && ($lookupKey === null || in_array($lookupKey, $ticket['keys'], \true))) {
                    $found[] = self::ID_PREFIX . $entry->key;
                }
            }
        } while (count($page) === self::PAGE);
        return $found;
    }
    /**
     * Returns the key of a browser's ticket for a pool.
     *
     * @param string $browser The browser's binding value.
     * @param string $pool    The account pool.
     *
     * @return string 64 hexadecimal digits; the binding value itself is never stored.
     */
    private static function key(string $browser, string $pool): string
    {
        return hash('sha256', 'session-ticket|' . $browser . '|' . $pool);
    }
    /**
     * Encodes a ticket for the store.
     *
     * @param array<string, mixed> $ticket The fields.
     *
     * @return string The JSON text.
     *
     * @throws \RuntimeException If a value cannot be encoded, for example a record that is no UTF-8.
     */
    private static function encode(array $ticket): string
    {
        try {
            return StrictJson::encode($ticket, \true);
        } catch (InvalidInput) {
            throw new \RuntimeException('The ticket of a sign-in could not be encoded');
        }
    }
    /**
     * Reads a stored ticket.
     *
     * @param string $value The stored value.
     *
     * @return array{account: AccountRef, record: string, keys: list<string>, backend: bool, issuer: string|null, subject: string|null, until: int}|null
     *         The ticket, or null for a claimed or damaged entry.
     */
    private static function decode(string $value): ?array
    {
        $decoded = json_decode($value, \true);
        if (!is_array($decoded) || !is_string($decoded['id'] ?? null) || !is_string($decoded['pool'] ?? null) || !is_string($decoded['record'] ?? null) || !is_array($decoded['keys'] ?? null) || !is_bool($decoded['backend'] ?? null) || !is_int($decoded['until'] ?? null)) {
            return null;
        }
        $issuer = $decoded['issuer'] ?? null;
        $subject = $decoded['subject'] ?? null;
        $keys = array_values(array_filter($decoded['keys'], is_string(...)));
        if (count($keys) !== count($decoded['keys']) || $issuer !== null && !is_string($issuer) || $subject !== null && !is_string($subject)) {
            return null;
        }
        try {
            $account = new AccountRef($decoded['id'], $decoded['pool']);
        } catch (InvalidInput) {
            return null;
        }
        return ['account' => $account, 'record' => $decoded['record'], 'keys' => $keys, 'backend' => $decoded['backend'], 'issuer' => $issuer, 'subject' => $subject, 'until' => $decoded['until']];
    }
}

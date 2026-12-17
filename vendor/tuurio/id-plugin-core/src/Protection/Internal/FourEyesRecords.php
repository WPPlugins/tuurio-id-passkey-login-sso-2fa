<?php

/**
 * The stored requests of the four-eyes approval and the hints about lapsed ones.
 *
 * Use case UC-25. Requirements ANF-KERN-423 (one open request per subject; the first decision counts),
 * ANF-KERN-424 (the hint in the plugin), ANF-KERN-137 (finished requests and their hints deleted at the
 * latest after 24 hours) and ANF-KERN-633 (information about the stored data of a person).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\DurableStore;
use TuurioId\Core\Binding\Api\PersonalDataItem;
use TuurioId\Core\Protection\Api\FourEyesApproval;
use TuurioId\Core\Protection\Api\FourEyesLapsed;
use TuurioId\Core\Protection\Api\FourEyesRequest;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Reads the collections to their end, takes a request in one indivisible step and keys each request by
 * a digest of its subject.
 *
 * Example:
 *
 * ```php
 * foreach ($records->entries(FourEyesApproval::COLLECTION) as [$record, $stored]) { ... }
 * ```
 */
final class FourEyesRecords
{
    /**
     * Creates the access to the stored requests.
     *
     * @param DurableStore    $durable Holds the requests and the hints.
     * @param Clock           $clock   The clock.
     * @param RandomSource    $random  Source of identifiers.
     * @param LoggerInterface $logger  The log, already guarded so that a failing log changes nothing.
     */
    public function __construct(private readonly DurableStore $durable, private readonly Clock $clock, private readonly RandomSource $random, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Largest number of requests read at once.
     */
    private const PAGE = 100;
    /**
     * Lists the readable requests of a collection, read to its end.
     *
     * Page by page until the store returns an empty page: a page shorter than the limit need not be the
     * last one ({@see \TuurioId\Core\Binding\Api\DurableStore::entries()}), so the list is never cut
     * short.
     *
     * @param string $collection The collection.
     *
     * @return list<array{FourEyesRequest, string}> Each request with its stored form.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function entries(string $collection): array
    {
        $found = [];
        $after = null;
        do {
            $page = $this->durable->entries($collection, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                try {
                    $found[] = [FourEyesRequest::decode($entry->value), $entry->value];
                } catch (InvalidInput) {
                    $this->logger->warning('tuurio-id.four-eyes.unreadable', []);
                }
            }
        } while ($page !== []);
        return $found;
    }
    /**
     * Finds an open request by its identifier.
     *
     * @param string $id The identifier.
     *
     * @return array{FourEyesRequest, string}|null The request and its stored form, or null if it is
     *                                             unknown, taken or unreadable.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function find(string $id): ?array
    {
        foreach ($this->entries(FourEyesApproval::COLLECTION) as $entry) {
            if (!$entry[0]->taken && hash_equals($entry[0]->id, $id)) {
                return $entry;
            }
        }
        return null;
    }
    /**
     * Lists the open requests.
     *
     * @return list<FourEyesRequest> The requests that are neither taken nor expired.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function openRequests(): array
    {
        $open = [];
        foreach ($this->entries(FourEyesApproval::COLLECTION) as [$record]) {
            if (!$record->taken && !$record->isExpired($this->clock->now())) {
                $open[] = $record;
            }
        }
        return $open;
    }
    /**
     * Deletes a finished request; a failing store leaves it to its deadline (ANF-KERN-137).
     *
     * @param string $collection The collection.
     * @param string $key        The key.
     */
    public function forget(string $collection, string $key): void
    {
        try {
            $this->durable->delete($collection, $key);
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.four-eyes.delete-failed', ['error' => $failure::class]);
        }
    }
    /**
     * Lists the hints about lapsed requests of an account, the newest first (ANF-KERN-424).
     *
     * @param AccountRef $account The requester.
     *
     * @return list<FourEyesLapsed> The hints that are not older than {@see FourEyesApproval::KEEP_SECONDS}.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function lapsedOf(AccountRef $account): array
    {
        $found = [];
        foreach ($this->lapsedEntries(self::lapsedPrefix($account)) as $key) {
            $entry = $this->durable->get(FourEyesApproval::LAPSED_COLLECTION, $key);
            $decoded = $entry === null ? null : json_decode($entry->value, \true);
            if (!is_array($decoded)) {
                continue;
            }
            $summary = is_string($decoded['summary'] ?? null) ? UserMessage::tryFrom($decoded['summary']) : null;
            $parameters = is_array($decoded['parameters'] ?? null) ? array_values(array_filter($decoded['parameters'], is_string(...))) : [];
            if ($summary !== null && is_int($decoded['at'] ?? null)) {
                $found[] = new FourEyesLapsed($summary, $parameters, $decoded['at']);
            }
        }
        usort($found, static fn(FourEyesLapsed $a, FourEyesLapsed $b): int => $b->lapsedAt <=> $a->lapsedAt);
        return $found;
    }
    /**
     * Lists the keys of the hints that begin with a prefix.
     *
     * @param string $prefix The prefix of an account.
     *
     * @return list<string> The keys.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    private function lapsedEntries(string $prefix): array
    {
        $keys = [];
        $after = null;
        do {
            $page = $this->durable->entries(FourEyesApproval::LAPSED_COLLECTION, $after, self::PAGE);
            foreach ($page as $entry) {
                $after = $entry->key;
                if (str_starts_with($entry->key, $prefix)) {
                    $keys[] = $entry->key;
                }
            }
        } while ($page !== []);
        return $keys;
    }
    /**
     * Returns the prefix of the keys of an account's hints.
     *
     * @param AccountRef $account The requester.
     *
     * @return string 64 hexadecimal characters and a hyphen.
     */
    public static function lapsedPrefix(AccountRef $account): string
    {
        return hash('sha256', 'tuurio-id:four-eyes-lapsed:' . $account->pool . '|' . $account->id) . '-';
    }
    /**
     * Returns the key of a subject in the durable store.
     *
     * @param string $operationSubject The identifier of what the critical operation changes.
     *
     * @return string 64 hexadecimal characters.
     */
    public static function key(string $operationSubject): string
    {
        return hash('sha256', 'tuurio-id:four-eyes-subject:' . $operationSubject);
    }
    /**
     * Puts a new request in the place of a stored one that can no longer be read.
     *
     * A request stored under an earlier rule, for example with another number of values for its
     * summary, is no request any more: no page shows it and nobody can approve it, so it must not keep
     * a new request about the same subject out until the store forgets it. The
     * replacement compares the stored value, so a readable request written meanwhile stays.
     *
     * @param string          $key    The key of the subject.
     * @param FourEyesRequest $record The new request.
     *
     * @return bool True if the unreadable request was replaced; false if the place holds a readable
     *              request or changed meanwhile.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function replaceUnreadable(string $key, FourEyesRequest $record): bool
    {
        $stored = $this->durable->get(FourEyesApproval::COLLECTION, $key);
        if ($stored === null) {
            return \false;
        }
        try {
            FourEyesRequest::decode($stored->value);
            return \false;
        } catch (InvalidInput) {
        }
        if (!$this->durable->replace(FourEyesApproval::COLLECTION, $key, $stored->value, $record->encode(), $record->expiresAt + FourEyesApproval::KEEP_SECONDS)) {
            return \false;
        }
        $this->logger->warning('tuurio-id.four-eyes.unreadable-replaced', ['operation' => $record->request->operation]);
        return \true;
    }
    /**
     * Returns a new random identifier.
     *
     * @return string 32 hexadecimal characters.
     */
    public function newId(): string
    {
        return bin2hex($this->random->bytes(16));
    }
    /**
     * Takes an open request in one indivisible step, if it is still stored as read; it then stays in
     * the store as taken for {@see FourEyesApproval::KEEP_SECONDS}.
     *
     * @param FourEyesRequest $record The request.
     * @param string          $stored The request as read.
     *
     * @return bool True if this call took it; false if another decision changed it meanwhile.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function take(FourEyesRequest $record, string $stored): bool
    {
        return $this->durable->replace(FourEyesApproval::COLLECTION, self::key($record->request->subject), $stored, $record->asTaken()->encode(), $this->clock->now() + FourEyesApproval::KEEP_SECONDS);
    }
    /**
     * Lists the open requests, links and hints of an account, for a request for information
     * ({@see FourEyesApproval::personalDataOf()}, ANF-KERN-633).
     *
     * @param AccountRef $account The account.
     *
     * @return list<PersonalDataItem> One item per request, link or hint, without the link's check value.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function personalDataOf(AccountRef $account): array
    {
        $items = [];
        foreach ([FourEyesApproval::COLLECTION, FourEyesApproval::LINK_COLLECTION] as $collection) {
            foreach ($this->entries($collection) as [$record]) {
                if ($record->requester->equals($account)) {
                    $items[] = new PersonalDataItem($collection === FourEyesApproval::COLLECTION ? 'four_eyes_request' : 'four_eyes_link', ['id' => $record->id, 'operation' => $record->request->operation, 'subject' => $record->request->subject, 'tuurio_account' => $record->requesterTuurio->issuer->value . '|' . $record->requesterTuurio->subject, 'created' => gmdate('Y-m-d\TH:i:s\Z', $record->createdAt), 'expires' => gmdate('Y-m-d\TH:i:s\Z', $record->expiresAt)]);
                }
            }
        }
        foreach ($this->lapsedOf($account) as $lapsed) {
            $items[] = new PersonalDataItem('four_eyes_lapsed', ['summary' => $lapsed->summary->value, 'lapsed' => gmdate('Y-m-d\TH:i:s\Z', $lapsed->lapsedAt)]);
        }
        return $items;
    }
    /**
     * Deletes the hints about lapsed requests of an account.
     *
     * @param AccountRef $account The requester.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public function deleteLapsedOf(AccountRef $account): void
    {
        $prefix = self::lapsedPrefix($account);
        foreach ($this->lapsedEntries($prefix) as $key) {
            $this->durable->delete(FourEyesApproval::LAPSED_COLLECTION, $key);
        }
    }
}

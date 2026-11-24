<?php

/**
 * The one entry point for requests for information and deletion about a person, which the system
 * binding connects to the host's privacy tools.
 *
 * Use case UC-26. Requirements ANF-KERN-633 (all data of the core about a person are listed completely
 * and deleted on request; what must stay is named with its reason; neither ends incomplete without
 * notice; the binding connects both to the host's privacy tools where they exist) and ANF-KERN-631 (a
 * failure is logged), and the service "connect export and erasure for a person to the system's
 * privacy tools" of the baseline's list of host services (`03_Anforderungen-Plugin-Kern.md`).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\TuurioAccountId;
/**
 * Asks every source of the core and joins the answers into one report.
 *
 * A source that fails does not keep the others from answering; the report names it, so the answer is
 * never incomplete without notice. A source that answered only part ({@see PersonalDataContinues}) keeps
 * that part in the report, which names where it goes on; the binding asks again with
 * {@see PersonalDataReport::continuation()} until the report is complete. Who may ask is checked by the
 * binding's privacy tool or by the core before it calls these methods.
 *
 * One identity for the whole request: before any source answers, every {@see PersonalDataIdentity}
 * adds the website accounts and Tuurio accounts of the person, and every source gets that resolved
 * {@see PersonQuery}. A deletion asks the identity sources last, and only when no other source failed
 * or must go on; otherwise they keep their data, the report names them with the marker
 * {@see self::AFTER_OTHER_SOURCES}. A report that goes on carries the resolved identity itself under
 * {@see self::IDENTITY} among its markers, so {@see PersonalDataReport::continuation()} hands it to the
 * next call, which starts from it and only adds what the links name then. The identity of a request
 * therefore never shrinks between its calls, even when a link is removed in between by an unlinking
 * that has nothing to do with the request. So no source misses data that only a link's Tuurio account
 * names, whatever the order of the sources and however many continuations a request takes
 * (ANF-KERN-633).
 *
 * Example, in the binding's exporter for the host's privacy tool:
 *
 * ```php
 * $report = $requests->export(new PersonQuery(null, 'jane@example.org'));
 * ```
 */
final class PersonalDataRequests
{
    /**
     * The marker of an identity source whose deletion waits until every other source has finished.
     */
    public const AFTER_OTHER_SOURCES = 'after-other-sources';
    /**
     * The name under which a report that goes on carries the person's resolved identity; no source has
     * this name. The value is only for the core to read back: base64url of a JSON object with the
     * website accounts (`a`, pool and identifier) and the Tuurio accounts (`t`, issuer and subject).
     */
    public const IDENTITY = '@identity';
    /**
     * The log, guarded so that a failing log changes no answer.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the entry point.
     *
     * @param list<PersonalDataSource> $sources The modules that keep data about persons.
     * @param LoggerInterface          $logger  The binding's log.
     */
    public function __construct(private readonly array $sources, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Lists everything the core keeps about a person.
     *
     * @param PersonQuery $person The person.
     *
     * @return PersonalDataReport The data by source, and the sources that failed.
     */
    public function export(\TuurioId\Core\Binding\Api\PersonQuery $person): \TuurioId\Core\Binding\Api\PersonalDataReport
    {
        return $this->ask('export', $person, static fn(\TuurioId\Core\Binding\Api\PersonalDataSource $source, \TuurioId\Core\Binding\Api\PersonQuery $resolved): array => $source->export($resolved));
    }
    /**
     * Deletes everything the core keeps about a person, except what it must keep.
     *
     * @param PersonQuery $person The person.
     *
     * @return PersonalDataReport The data kept by source, each with its reason, and the sources that
     *                            failed or go on; the identity sources go on while another source has
     *                            not finished.
     */
    public function erase(\TuurioId\Core\Binding\Api\PersonQuery $person): \TuurioId\Core\Binding\Api\PersonalDataReport
    {
        return $this->ask('erase', $person, static fn(\TuurioId\Core\Binding\Api\PersonalDataSource $source, \TuurioId\Core\Binding\Api\PersonQuery $resolved): array => $source->erase($resolved));
    }
    /**
     * Resolves the person once, asks every source and joins the answers.
     *
     * @param string                                                             $request The request's name for the log.
     * @param PersonQuery                                                        $person  The person as the binding gave it.
     * @param \Closure(PersonalDataSource, PersonQuery): list<PersonalDataItem> $call    The call of one source.
     *
     * @return PersonalDataReport The joined answer.
     */
    private function ask(string $request, \TuurioId\Core\Binding\Api\PersonQuery $person, \Closure $call): \TuurioId\Core\Binding\Api\PersonalDataReport
    {
        $items = [];
        $failed = [];
        $resumeAfter = [];
        $resolved = $person;
        $carried = $person->resumeAfterFor(self::IDENTITY);
        if ($carried !== null) {
            try {
                $resolved = self::carriedIdentity($person, $carried);
            } catch (InvalidInput $failure) {
                $failed[] = self::IDENTITY;
                $this->logger->error('tuurio-id.personal-data.failed', ['request' => $request, 'source' => self::IDENTITY, 'failure' => $failure::class]);
            }
        }
        foreach ($this->sources as $source) {
            if (!$source instanceof \TuurioId\Core\Binding\Api\PersonalDataIdentity) {
                continue;
            }
            try {
                $resolved = $source->identify($resolved);
            } catch (\Throwable $failure) {
                $failed[] = $source->name();
                $this->logger->error('tuurio-id.personal-data.failed', ['request' => $request, 'source' => $source->name(), 'failure' => $failure::class]);
            }
        }
        $deferIdentity = $request === 'erase';
        foreach ($deferIdentity ? self::identityLast($this->sources) : $this->sources as $source) {
            $name = $source->name();
            if (in_array($name, $failed, \true)) {
                continue;
            }
            if ($deferIdentity && $source instanceof \TuurioId\Core\Binding\Api\PersonalDataIdentity && ($failed !== [] || $resumeAfter !== [])) {
                $items[$name] = [];
                $resumeAfter[$name] = self::AFTER_OTHER_SOURCES;
                $this->logger->info('tuurio-id.personal-data.continues', ['request' => $request, 'source' => $name]);
                continue;
            }
            try {
                $items[$name] = $call($source, $resolved);
            } catch (\TuurioId\Core\Binding\Api\PersonalDataContinues $continues) {
                $items[$name] = $continues->items;
                $resumeAfter[$name] = $continues->marker;
                $this->logger->info('tuurio-id.personal-data.continues', ['request' => $request, 'source' => $name]);
            } catch (\Throwable $failure) {
                $failed[] = $name;
                $this->logger->error('tuurio-id.personal-data.failed', ['request' => $request, 'source' => $name, 'failure' => $failure::class]);
            }
        }
        if ($resumeAfter !== [] && ($resolved->linkedAccounts !== [] || $resolved->tuurioAccounts !== [])) {
            $resumeAfter[self::IDENTITY] = self::identityMarker($resolved);
        }
        return new \TuurioId\Core\Binding\Api\PersonalDataReport($items, $failed, $resumeAfter);
    }
    /**
     * Writes the resolved identity as the value carried under {@see self::IDENTITY}.
     *
     * @param PersonQuery $person The person with the resolved identity.
     *
     * @return string The value.
     */
    private static function identityMarker(\TuurioId\Core\Binding\Api\PersonQuery $person): string
    {
        return Base64Url::encode((string) json_encode(['a' => array_map(static fn(AccountRef $account): array => [$account->pool, $account->id], $person->linkedAccounts), 't' => array_map(static fn(TuurioAccountId $account): array => [$account->issuer->value, $account->subject], $person->tuurioAccounts)], \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
    }
    /**
     * Reads the identity a previous call carried and joins it to the request.
     *
     * @param PersonQuery $person The request of the continuation.
     * @param string      $marker The value carried under {@see self::IDENTITY}.
     *
     * @return PersonQuery The request with that identity.
     *
     * @throws InvalidInput If the value is not one the core wrote; the request then counts as
     *                      incomplete, because it could not keep its identity.
     */
    private static function carriedIdentity(\TuurioId\Core\Binding\Api\PersonQuery $person, string $marker): \TuurioId\Core\Binding\Api\PersonQuery
    {
        $json = Base64Url::decode($marker);
        $decoded = $json === null ? null : json_decode($json, \true, 4);
        if (!is_array($decoded) || !is_array($decoded['a'] ?? null) || !is_array($decoded['t'] ?? null)) {
            throw new InvalidInput('The carried identity is not one the core wrote');
        }
        $accounts = [];
        foreach ($decoded['a'] as $pair) {
            [$pool, $id] = self::pair($pair);
            $accounts[] = new AccountRef($id, $pool);
        }
        $tuurioAccounts = [];
        foreach ($decoded['t'] as $pair) {
            [$issuer, $subject] = self::pair($pair);
            $tuurioAccounts[] = new TuurioAccountId(Issuer::fromString($issuer), $subject);
        }
        return $person->withIdentity($accounts, $tuurioAccounts);
    }
    /**
     * Reads a pair of texts.
     *
     * @param mixed $pair The decoded value.
     *
     * @return array{string, string} The two texts.
     *
     * @throws InvalidInput If the value is no list of two texts.
     */
    private static function pair(mixed $pair): array
    {
        if (!is_array($pair) || !array_is_list($pair) || count($pair) !== 2 || !is_string($pair[0]) || !is_string($pair[1])) {
            throw new InvalidInput('The carried identity is not one the core wrote');
        }
        return [$pair[0], $pair[1]];
    }
    /**
     * Orders the sources so that the identity sources come last, each group in its given order.
     *
     * @param list<PersonalDataSource> $sources The sources.
     *
     * @return list<PersonalDataSource> The same sources, identity sources last.
     */
    private static function identityLast(array $sources): array
    {
        return [...array_values(array_filter($sources, static fn(\TuurioId\Core\Binding\Api\PersonalDataSource $source): bool => !$source instanceof \TuurioId\Core\Binding\Api\PersonalDataIdentity)), ...array_values(array_filter($sources, static fn(\TuurioId\Core\Binding\Api\PersonalDataSource $source): bool => $source instanceof \TuurioId\Core\Binding\Api\PersonalDataIdentity))];
    }
}

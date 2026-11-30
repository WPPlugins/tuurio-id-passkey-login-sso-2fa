<?php

/**
 * Removing every piece of the plugin's data through its own page, as the critical operation
 * `remove_plugin`.
 *
 * Use case UC-05, steps 3, 5 and 6 (with UC-15 and UC-25 for the renewed sign-in and the four-eyes
 * approval). Requirements ANF-KERN-422 (removing the plugin is a critical operation; the core registers
 * and carries out the operations it runs itself), ANF-KERN-421, ANF-KERN-423 (executed exactly as
 * requested after the state was compared again), ANF-KERN-136, ANF-KERN-140 (only administrators of the
 * whole installation), ANF-KERN-628 (the acting administrator is never locked) and ANF-KERN-629 (lock
 * query, end of every session through Tuurio, deletion, in this order).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Protection\Api\CriticalOperation;
use TuurioId\Core\Protection\Api\CriticalOperationHandler;
use TuurioId\Core\Protection\Api\CriticalOperationRegistry;
use TuurioId\Core\Protection\Api\CriticalOperations;
use TuurioId\Core\Protection\Api\OperationActors;
use TuurioId\Core\Protection\Api\OperationRequest;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The core's handler of {@see CriticalOperation::RemovePlugin}.
 *
 * Why in the core: the steps of a removal are the same in every system, and a form the binding rebuilds
 * for the session that runs the operation is a place where the check before the removal could differ
 * from system to system. The binding shows the form of {@see SwitchOffPage} and calls {@see self::ask()};
 * everything after that follows from the critical operations.
 *
 * How it runs. {@see self::ask()} reads the form (protection value of this session, list unchanged,
 * administrator of the installation) and hands a request with the requester and the choice to
 * {@see CriticalOperations::begin()}; nothing is removed there. The core keeps the request across the
 * renewed sign-in and, where switched on, the approval of another linked administrator, compares {@see self::state()} again and then calls {@see self::execute()} exactly once. Only
 * there {@see SwitchOff::removeChosen()} runs.
 *
 * Who is locked. The requester's choice is kept by the places of the list the requester saw. When an
 * approver runs the operation, the list is the approver's, the requester stays unlocked and the
 * approver is never locked, because the acting administrator must not be (ANF-KERN-628).
 *
 * What remains afterwards. Every session through Tuurio has ended, the acting administrator's as well.
 * The plugin's data are gone, so nothing of the core can carry the final notice to the next page: the
 * binding reads {@see self::outcome()} in the request that ran the removal and shows the notice in its
 * host's way (ANF-KERN-629 (3)).
 *
 * Example, where the binding builds the core's services and in its handler of the form:
 *
 * ```php
 * $removal = PluginRemoval::register($registry, $switchOff, $logger);
 * return $removal->ask($criticalOperations, $request, $pluginPage);
 * ```
 */
final class PluginRemoval implements CriticalOperationHandler
{
    /**
     * The subject of the operation: one open request for the whole installation (ANF-KERN-424).
     */
    public const SUBJECT = 'plugin';
    /**
     * Payload fields that hold the kept places; each a list of numbers separated by commas.
     */
    private const KEPT_FIELDS = 24;
    /**
     * The outcome of the removal that ran in this request, if one ran.
     */
    private ?\TuurioId\Core\Settings\Api\RemovalOutcome $outcome = null;
    /**
     * The log; a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the handler.
     *
     * @param SwitchOff       $switchOff The actions of the plugin's page.
     * @param LoggerInterface $logger    The log.
     */
    public function __construct(private readonly \TuurioId\Core\Settings\Api\SwitchOff $switchOff, LoggerInterface $logger)
    {
        $this->logger = GuardedLogger::around($logger);
    }
    /**
     * Creates the handler and registers it for {@see CriticalOperation::RemovePlugin}; called once while
     * the binding builds the core's services (ANF-KERN-422).
     *
     * @param CriticalOperationRegistry $registry  The register of critical operations.
     * @param SwitchOff                 $switchOff The actions of the plugin's page.
     * @param LoggerInterface           $logger    The log.
     *
     * @return self The handler, for {@see self::ask()} and {@see self::outcome()}.
     *
     * @throws \LogicException If the operation has a handler already.
     */
    public static function register(CriticalOperationRegistry $registry, \TuurioId\Core\Settings\Api\SwitchOff $switchOff, LoggerInterface $logger): self
    {
        $handler = new self($switchOff, $logger);
        $registry->registerCore(CriticalOperation::RemovePlugin, $handler);
        return $handler;
    }
    /**
     * Checks the form "remove all data of the plugin" and asks for the critical operation.
     *
     * Nothing is removed here.
     *
     * @param CriticalOperations     $critical   The entrance for critical operations.
     * @param ServerRequestInterface $form       The form as sent, after the binding checked what its
     *                                           host checks on every form.
     * @param string                 $page       The plugin's page; a refusal leads there.
     * @param string|null            $returnPage The page the answer of the operation leads to, or null
     *                                           for `$page`.
     *
     * @return ResponseInterface The core's answer: the redirect to Tuurio for the renewed sign-in, or to
     *                           the page with the outcome or why nothing was done.
     */
    public function ask(CriticalOperations $critical, ServerRequestInterface $form, string $page, ?string $returnPage = null): ResponseInterface
    {
        try {
            $choice = $this->switchOff->removalChoice($form);
            if ($choice instanceof UserMessage) {
                return $this->switchOff->refusal($page, $choice);
            }
            return $critical->begin($form, new OperationRequest(CriticalOperation::RemovePlugin->value, self::SUBJECT, self::payload($choice), UserMessage::RemovedStillAtTuurio), $returnPage ?? $page);
        } catch (InvalidInput) {
            // More kept places than one request holds.
            return $this->switchOff->refusal($page, UserMessage::SetupExpired);
        } catch (\Throwable $failure) {
            $this->logger->error('tuurio-id.lifecycle.unexpected-error', ['error' => $failure::class]);
            return $this->switchOff->refusal($page, UserMessage::CriticalOperationFailed);
        }
    }
    /**
     * {@inheritDoc}
     *
     * The answer does not depend on who runs the operation ({@see SwitchOff::removalState()}).
     *
     * @throws \RuntimeException If the links or the settings cannot be read.
     */
    public function state(OperationRequest $request): string
    {
        $requester = self::requester($request);
        return $requester === null ? hash('sha256', 'no requester') : $this->switchOff->removalState($requester);
    }
    /**
     * {@inheritDoc}
     *
     * @return bool True if every piece of data was removed; false if the request names another
     *              requester, or the state or the lock list differs, and nothing changed.
     *
     * @throws \RuntimeException If the acting account is no administrator of the installation, an
     *                           account could not be locked, a session through Tuurio is left or the
     *                           data could not be removed completely; also if the host asks to wait
     *                           before the data go (ANF-KERN-739): then {@see self::outcome()} names the
     *                           time left, the accounts are locked, the sessions ended and the data
     *                           kept, and the administrator asks for the removal again later.
     */
    public function execute(OperationRequest $request, OperationActors $actors, string $expectedState): bool
    {
        $requester = self::requester($request);
        if ($requester === null || !$requester->equals($actors->requester) || !hash_equals($expectedState, $this->state($request))) {
            return \false;
        }
        $outcome = $this->switchOff->removeChosen($requester, $actors->approver ?? $actors->requester, $request->payload['list'] ?? '', self::kept($request));
        if ($outcome === null) {
            return \false;
        }
        $this->outcome = $outcome;
        if (!$outcome->removed) {
            throw new \RuntimeException('The removal of the plugin data is postponed until the host has dropped the ended sessions');
        }
        return \true;
    }
    /**
     * Returns the outcome of the removal that ran in this request.
     *
     * @return RemovalOutcome|null The final notice with the address of the tenant's administration; an
     *                             outcome with {@see RemovalOutcome::$waitSeconds} if the removal was
     *                             postponed; null if no removal ran.
     */
    public function outcome(): ?\TuurioId\Core\Settings\Api\RemovalOutcome
    {
        return $this->outcome;
    }
    /**
     * Builds the payload of the request.
     *
     * @param RemovalChoice $choice The choice read from the form.
     *
     * @return array<string, string> Requester, fingerprint of the list and the kept places.
     *
     * @throws InvalidInput If more places are kept than the fields hold.
     */
    private static function payload(\TuurioId\Core\Settings\Api\RemovalChoice $choice): array
    {
        $payload = ['requester_id' => $choice->requester->id, 'requester_pool' => $choice->requester->pool, 'list' => $choice->listFingerprint];
        $field = 0;
        $text = '';
        foreach ($choice->kept as $index) {
            $next = $text === '' ? (string) $index : $text . ',' . $index;
            if (strlen($next) > OperationRequest::MAX_VALUE_BYTES) {
                $payload['kept_' . $field++] = $text;
                $next = (string) $index;
            }
            $text = $next;
        }
        if ($text !== '') {
            $payload['kept_' . $field++] = $text;
        }
        if ($field > self::KEPT_FIELDS) {
            throw new InvalidInput('More accounts are kept unlocked than one request holds');
        }
        return $payload;
    }
    /**
     * Reads the requester from a request.
     *
     * @param OperationRequest $request The request.
     *
     * @return AccountRef|null The requester, or null if the request names none.
     */
    private static function requester(OperationRequest $request): ?AccountRef
    {
        try {
            return new AccountRef($request->payload['requester_id'] ?? '', $request->payload['requester_pool'] ?? '');
        } catch (InvalidInput) {
            return null;
        }
    }
    /**
     * Reads the kept places from a request.
     *
     * @param OperationRequest $request The request.
     *
     * @return list<int> The places, each a number without sign; anything else is left out, so a damaged
     *                   field keeps nothing unlocked that the requester did not choose.
     */
    private static function kept(OperationRequest $request): array
    {
        $kept = [];
        for ($field = 0; $field < self::KEPT_FIELDS; $field++) {
            foreach (explode(',', $request->payload['kept_' . $field] ?? '') as $index) {
                if (preg_match('/^(0|[1-9][0-9]{0,8})$/D', $index) === 1) {
                    $kept[] = (int) $index;
                }
            }
        }
        return $kept;
    }
}

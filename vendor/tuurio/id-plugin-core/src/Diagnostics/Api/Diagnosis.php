<?php

/**
 * The diagnosis: runs every check for an administrator and shows the overall state.
 *
 * Use case UC-03, steps 1 to 3, errors F1 and F2. Requirement ANF-KERN-621 (only administrators of the
 * website reach it; it changes no data; an overall state and per check one sentence; a check that
 * cannot reach Tuurio shows that as its result, not as a crash); one definition of
 * an administrator.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Binding\Api\AccountDirectory;
use TuurioId\Core\Binding\Api\HostSessions;
use TuurioId\Core\Shared\Api\AccountRef;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\GuardedLogger;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Runs the checks in their order; a check that throws becomes a result "not checked".
 *
 * The person is read fresh from the current session and the account directory on every run, with the
 * one definition of an administrator of the installation (`AccountStatus::administersInstallation()`),
 * the same the setup uses. The checks only read; the diagnosis writes nothing but its log entry. As
 * every sign-in does, a check that loads Tuurio's discovery and key set afresh refreshes their cached
 * copies; no setting, link, account, session or stored state changes.
 *
 * The checks of the system binding ({@see HostDiagnosisCheck}) run after the core's, in the order given,
 * each on its own: one that throws, or whose result looks like it holds an e-mail address or a token
 * ({@see SupportReport::LEAK_PATTERN}), becomes a result "not checked" with its own identifier and the
 * core's sentence, and the others still run. Their results count for the overall state and go into the
 * support report and the audit report like those of the core.
 *
 * Example, on the binding's diagnosis page:
 *
 * ```php
 * $report = $diagnosis->run();
 * if ($report === null) {
 *     // not an administrator: answer as for any page the person may not open
 * }
 * ```
 */
final class Diagnosis
{
    /**
     * The log, guarded so that a failing log changes nothing.
     */
    private readonly LoggerInterface $logger;
    /**
     * Creates the diagnosis.
     *
     * @param list<DiagnosisCheck>     $checks     The checks of the core, in the order the page shows
     *                                             them.
     * @param HostSessions             $sessions   The current session.
     * @param AccountDirectory         $accounts   The rights of its account.
     * @param Clock                    $clock      The current time.
     * @param LoggerInterface          $logger     The binding's log.
     * @param list<HostDiagnosisCheck> $hostChecks The checks of the system binding, shown after those
     *                                             of the core in this order.
     *
     * @throws InvalidInput If a check of the binding has an identifier of another form, or two have
     *                      the same.
     */
    public function __construct(private readonly array $checks, private readonly HostSessions $sessions, private readonly AccountDirectory $accounts, private readonly Clock $clock, LoggerInterface $logger, private readonly array $hostChecks = [])
    {
        $this->logger = GuardedLogger::around($logger);
        $ids = array_map(static fn(\TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck $check): string => $check->id(), $hostChecks);
        foreach ($ids as $id) {
            if (preg_match(\TuurioId\Core\Diagnostics\Api\DiagnosisResult::HOST_CHECK_PATTERN, $id) !== 1) {
                throw new InvalidInput('A check of the binding has an identifier of another form');
            }
        }
        if (count(array_unique($ids)) !== count($ids)) {
            throw new InvalidInput('Two checks of the binding have the same identifier');
        }
    }
    /**
     * Runs the diagnosis for the person of the current session.
     *
     * @return DiagnosisReport|null The report, or null if the person is no administrator of the
     *                              installation.
     */
    public function run(): ?\TuurioId\Core\Diagnostics\Api\DiagnosisReport
    {
        if (self::administrator($this->sessions, $this->accounts) === null) {
            $this->logger->notice('tuurio-id.diagnosis.refused', ['reason' => 'no administrator of the installation']);
            return null;
        }
        return $this->runChecks();
    }
    /**
     * Runs every check without asking who runs it, for the periodic checks, the reports and the start
     * page.
     *
     * @param bool $record False for a run that leaves no entry of its own in the log: the start page
     *                     (ANF-KERN-638) shows the state on every visit. What a check itself logs,
     *                     for example a failure or a fetch from Tuurio, is logged in either case.
     *
     * @return DiagnosisReport The report.
     */
    public function runChecks(bool $record = \true): \TuurioId\Core\Diagnostics\Api\DiagnosisReport
    {
        $results = [];
        foreach ($this->checks as $index => $check) {
            try {
                array_push($results, ...$check->results());
            } catch (\Throwable $failure) {
                $this->logger->warning('tuurio-id.diagnosis.check-failed', ['check' => $check::class, 'failure' => $failure::class]);
                foreach (self::identifiersOf($check, $index) as $id) {
                    $results[] = new \TuurioId\Core\Diagnostics\Api\DiagnosisResult($id, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisCheckFailed, [], $this->clock->now(), 'the check itself');
                }
            }
        }
        foreach ($this->hostChecks as $check) {
            if (!self::applies($check)) {
                continue;
            }
            $results[] = $this->hostResult($check);
        }
        $report = new \TuurioId\Core\Diagnostics\Api\DiagnosisReport($results, $this->clock->now());
        if ($record) {
            $this->logger->info('tuurio-id.diagnosis.ran', ['overall' => $report->overall()->value]);
        }
        return $report;
    }
    /**
     * Returns the identifiers a check that failed is shown under.
     *
     * The check names them itself, so that each of its checks stands as not checked under its own
     * identifier and a rule that hangs on the identifier sees the failure (ANF-KERN-638 (a)). A check
     * that cannot even name them is shown under its place in the list, as one check.
     *
     * @param DiagnosisCheck $check The check that threw.
     * @param int            $index Its place in the list, from 0.
     *
     * @return non-empty-list<non-empty-string> The identifiers.
     */
    private static function identifiersOf(\TuurioId\Core\Diagnostics\Api\DiagnosisCheck $check, int $index): array
    {
        try {
            return $check->identifiers();
        } catch (\Throwable) {
            return ['check-' . ($index + 1)];
        }
    }
    /**
     * Tells whether a check of the system binding applies on this website ({@see ConditionalHostCheck}).
     *
     * @param HostDiagnosisCheck $check The check.
     *
     * @return bool False only if the check says so; a check that cannot tell runs.
     */
    private static function applies(\TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck $check): bool
    {
        if (!$check instanceof \TuurioId\Core\Diagnostics\Api\ConditionalHostCheck) {
            return \true;
        }
        try {
            return $check->applies();
        } catch (\Throwable) {
            return \true;
        }
    }
    /**
     * Runs one check of the system binding.
     *
     * @param HostDiagnosisCheck $check The check.
     *
     * @return DiagnosisResult Its result, or "not checked" if it threw or its result looks like it
     *                         holds an e-mail address or a token; both are logged without the values.
     */
    private function hostResult(\TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck $check): \TuurioId\Core\Diagnostics\Api\DiagnosisResult
    {
        try {
            $outcome = $check->run();
            $source = $check->source();
            if (preg_match(\TuurioId\Core\Diagnostics\Api\SupportReport::LEAK_PATTERN, StrictJson::encode(['values' => $outcome->values, 'details' => $outcome->details, 'source' => $source])) === 1) {
                $this->logger->warning('tuurio-id.diagnosis.check-failed', ['check' => $check->id(), 'failure' => 'address or token in the result']);
            } else {
                return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult($check->id(), $outcome->status, null, $outcome->details, $this->clock->now(), $source, $outcome->values, $outcome->messageKey, $outcome->urgent, $outcome->notSwitchedOn);
            }
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.diagnosis.check-failed', ['check' => $check->id(), 'failure' => $failure::class]);
        }
        return new \TuurioId\Core\Diagnostics\Api\DiagnosisResult($check->id(), \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisCheckFailed, [], $this->clock->now(), 'the check itself');
    }
    /**
     * Returns the account of the current session if it administers the installation.
     *
     * @param HostSessions     $sessions The current session.
     * @param AccountDirectory $accounts The rights of its account.
     *
     * @return AccountRef|null The account, or null if there is no session, the account is no usable
     *                         administrator of the installation, or the host fails.
     */
    public static function administrator(HostSessions $sessions, AccountDirectory $accounts): ?AccountRef
    {
        try {
            $session = $sessions->current();
            if ($session === null || !$accounts->status($session->account)->administersInstallation()) {
                return null;
            }
        } catch (\RuntimeException) {
            return null;
        }
        return $session->account;
    }
}

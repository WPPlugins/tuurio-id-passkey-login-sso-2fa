<?php

/**
 * A check of the diagnosis that only the system binding can make.
 *
 * Use case UC-03, steps 2 and 3. Requirements ANF-KERN-621 (per check a state and one sentence on cause
 * and next step; a check that cannot finish is shown as not checked, not as a crash), ANF-KERN-624 and
 * ANF-KERN-625 (the results go into the support report and the audit report) and ANF-KERN-703 (the core
 * holds no term of a host system); the checks of a plugin, for example ANF-WP-202 (cache), ANF-WP-207
 * and ANF-WP-211 (list of plugins), ANF-WP-304 (HTTPS) or ANF-WP-405 (overdue scheduler).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by the system binding for every check of its own; given to {@see Diagnosis}.
 *
 * The core runs these checks after its own, in the order given, and shows their results like its own:
 * they count for the overall state and go into the support report and the audit report. The sentence
 * is the binding's own, named by the key of its translation, because a sentence about the host system
 * holds terms of that system (ANF-KERN-703).
 *
 * What an implementation must deliver:
 *
 * - {@see self::id()}: a fixed identifier of the form of {@see DiagnosisResult::HOST_CHECK_PATTERN},
 *   for example the requirement it proves, `WP-202`; it never changes and no other check has it.
 * - {@see self::run()}: only reads, changes no data, and returns one {@see HostCheckOutcome}. Its
 *   values and details hold no secret, token, e-mail address or other reference to a person (a list of
 *   plugins by name and version is fine); a result that looks like it holds an address or a token is
 *   shown as not checked instead. If the check cannot finish, it throws; the result is then "not
 *   checked" with the core's sentence {@see \TuurioId\Core\Shared\Api\UserMessage::DiagnosisCheckFailed}.
 * - {@see self::source()}: where the values come from, in a few words without a person's data.
 *
 * Example, a check of the binding:
 *
 * ```php
 * final class ObjectCacheCheck implements HostDiagnosisCheck
 * {
 *     public function id(): string { return 'WP-202'; }
 *     public function source(): string { return 'object cache of the host'; }
 *     public function run(): HostCheckOutcome
 *     {
 *         return new HostCheckOutcome(DiagnosisStatus::Ok, 'example.diagnosis.cache-ok');
 *     }
 * }
 * ```
 */
interface HostDiagnosisCheck
{
    /**
     * Returns the check's identifier.
     *
     * @return string An identifier of the form of {@see DiagnosisResult::HOST_CHECK_PATTERN}.
     */
    public function id(): string;
    /**
     * Returns where the values of the check come from.
     *
     * @return string A few words, for example `object cache of the host`.
     */
    public function source(): string;
    /**
     * Runs the check.
     *
     * @return HostCheckOutcome The state, the key of the sentence, its values and the details.
     *
     * @throws \RuntimeException If the check cannot finish.
     */
    public function run(): \TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
}

<?php

/**
 * A check of the system binding that applies only on some websites.
 *
 * Use case UC-03, step 2. Requirements ANF-KERN-621 (per check a state and one sentence on cause and
 * next step) and ANF-KERN-746 (a) (a part without content is left out): a check about something the
 * website does not have, or whose only finding the plugin cannot read, has no line at all.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

/**
 * Implemented by a check of the binding that says before it runs whether it applies here.
 *
 * {@see Diagnosis} asks {@see self::applies()} first and leaves the check out of the report while it
 * returns false: no result, no line, nothing that counts for the overall state. Leaving a check out is
 * not the same as a result "in order", which would claim that something was checked. If
 * {@see self::applies()} throws, the check runs, so that a failure shows as "not checked" instead of
 * hiding the check.
 *
 * Example, a check of a shop that applies only while the binding has a shop:
 *
 * ```php
 * final class ShopCheck implements ConditionalHostCheck
 * {
 *     public function __construct(private readonly bool $shop) {}
 *     public function id(): string { return 'EX-SHOP'; }
 *     public function source(): string { return 'settings of the shop'; }
 *     public function applies(): bool { return $this->shop; }
 *     public function run(): HostCheckOutcome
 *     {
 *         return new HostCheckOutcome(DiagnosisStatus::Hint, 'example.diagnosis.shop-waiting');
 *     }
 * }
 * ```
 */
interface ConditionalHostCheck extends \TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck
{
    /**
     * Tells whether the check applies on this website now.
     *
     * Only reads; changes no data.
     *
     * @return bool True if the check runs and has a line; false if it is left out.
     *
     * @throws \RuntimeException If what decides it cannot be read; the check then runs.
     */
    public function applies(): bool;
}

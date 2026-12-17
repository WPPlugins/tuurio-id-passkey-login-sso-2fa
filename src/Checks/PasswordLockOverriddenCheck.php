<?php

/**
 * The check whether another plugin let a password sign-in through against the lock.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-213 (diagnosis part): a hint when another plugin let a
 * sign-in through that the lock had to refuse again, with that plugin's name where it is known
 * (ANF-WP-207). The hint is urgent until an administrator has marked the last case as seen
 * (ANF-KERN-638 (a), ANF-WP-417).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
/**
 * Reads the last overridden sign-in the lock recorded ({@see PasswordLockCheck::OVERRIDDEN_OPTION}).
 *
 * The time is shown in the date and time format of the website; the record holds no account. "Seen"
 * hangs on the time of the last case: a later case is urgent again.
 */
final class PasswordLockOverriddenCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-213-OVERRIDDEN';
    /**
     * The network option that keeps the time of the last case an administrator marked as seen.
     */
    public const SEEN_OPTION = 'tuurio_id_lock_overridden_seen';
    /**
     * The field of the form "Mark as seen" that names the case the administrator saw.
     */
    public const SEEN_FIELD = 'tuurio-id-seen-at';
    /**
     * The form of the identifier of a case: a UUID as WordPress makes it, or `at-` and the time.
     */
    private const CASE_PATTERN = '/^(?:[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}|at-[1-9][0-9]{0,11})$/D';
    /**
     * Returns the identifier of the last recorded case.
     *
     * Each case the lock records carries an identifier of its own, so that two cases of the same second
     * differ; a case an earlier version recorded without one is named by its time.
     *
     * @return string The identifier, or '' if no case is recorded.
     */
    public static function last_case(): string
    {
        $overridden = get_site_option(\TuurioId\WordPress\Checks\PasswordLockCheck::OVERRIDDEN_OPTION, null);
        return is_array($overridden) ? self::case_of($overridden) : '';
    }
    /**
     * Returns the identifier of a case from its record or from the details of the check's result.
     *
     * @param array<array-key, mixed> $record The record of the lock, or the details of the result.
     *
     * @return string The identifier, or '' if the record names no case.
     */
    public static function case_of(array $record): string
    {
        $case = $record['case'] ?? null;
        if (is_string($case) && 1 === preg_match(self::CASE_PATTERN, $case)) {
            return $case;
        }
        $at = $record['at'] ?? null;
        return is_int($at) && $at > 0 ? 'at-' . $at : '';
    }
    /**
     * Tells whether an administrator has marked the last case as seen.
     *
     * The mark is kept as a structured value: WordPress hands a single number back as text once it
     * reads the option from the database again, and the mark must hold then too.
     *
     * @return bool True if the last recorded case is marked as seen.
     */
    public static function seen(): bool
    {
        $case = self::last_case();
        $seen = get_site_option(self::SEEN_OPTION, null);
        return '' !== $case && is_array($seen) && ($seen['case'] ?? null) === $case;
    }
    /**
     * Marks a case as seen; the caller has checked the form and the right.
     *
     * Only the case the administrator saw is marked: if another case came in after the page was
     * prepared, the shown one is no longer the last, nothing is marked and the new one stays urgent.
     *
     * @param string $shown The identifier of the case the page showed.
     */
    public static function mark_seen(string $shown): void
    {
        if ('' !== $shown && self::last_case() === $shown) {
            update_site_option(self::SEEN_OPTION, array('case' => $shown));
        }
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'record of the lock of password sign-ins';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $overridden = get_site_option(\TuurioId\WordPress\Checks\PasswordLockCheck::OVERRIDDEN_OPTION, null);
        if (!is_array($overridden) || !is_int($overridden['at'] ?? null) || $overridden['at'] <= 0) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'password_lock_not_overridden');
        }
        $plugin = $overridden['plugin'] ?? null;
        $date = get_option('date_format');
        $time = get_option('time_format');
        $when = (string) wp_date((is_string($date) && '' !== $date ? $date : 'Y-m-d') . ' ' . (is_string($time) && '' !== $time ? $time : 'H:i'), $overridden['at']);
        $named = is_string($plugin) && '' !== $plugin;
        return new HostCheckOutcome(
            DiagnosisStatus::Hint,
            $named ? 'password_lock_overridden_by' : 'password_lock_overridden',
            $named ? array($when, $plugin) : array($when),
            array('at' => $overridden['at'], 'plugin' => $named ? $plugin : '', 'case' => self::case_of($overridden)),
            // Urgent until an administrator has seen the last case: another plugin works against the
            // lock of password sign-ins (ANF-WP-417, ANF-KERN-638 (a)).
            !self::seen()
        );
    }
}

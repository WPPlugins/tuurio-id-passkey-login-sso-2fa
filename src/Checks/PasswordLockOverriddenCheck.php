<?php

/**
 * The check whether another plugin let a password sign-in through against the lock.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-213 (diagnosis part): a hint when another plugin let a
 * sign-in through that the lock had to refuse again, with that plugin's name where it is known
 * (ANF-WP-207).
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
 * The time is shown in the date and time format of the website; the record holds no account.
 */
final class PasswordLockOverriddenCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-213-OVERRIDDEN';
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
        return new HostCheckOutcome(DiagnosisStatus::Hint, $named ? 'password_lock_overridden_by' : 'password_lock_overridden', $named ? array($when, $plugin) : array($when), array('at' => $overridden['at'], 'plugin' => $named ? $plugin : ''));
    }
}

<?php

/**
 * The check that the plugin's lock of password sign-ins is still in place.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-213 (diagnosis part): an error when the plugin's own
 * refusal (ANF-WP-205) or its re-check as the last step of `authenticate` is no longer registered.
 * The notice for the administrators (ANF-WP-417) reads the same check.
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
 * Compares the callbacks on `authenticate` with the identities the lock declares.
 *
 * The lock's class is named as a string, so that the check also works, and reports the error, when
 * the class is missing; its priorities are read from its public constants where it exists. A sign-in
 * another plugin let through against the lock is the check {@see PasswordLockOverriddenCheck}.
 */
final class PasswordLockCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-213';
    /**
     * Class of the lock.
     */
    public const GUARD_CLASS = 'TuurioId\WordPress\PasswordGuard';
    /**
     * Priority of the refusal when the lock's class does not declare it.
     */
    public const DEFAULT_REFUSE_PRIORITY = 50;
    /**
     * Option in which the lock records the last overridden sign-in: `{at: int, plugin: string|null}`;
     * in a network a network option, read on every site (ANF-WP-112).
     */
    public const OVERRIDDEN_OPTION = 'tuurio_id_lock_overridden';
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
        return 'callbacks on the filter authenticate';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $refuse = self::registered('refuse', self::priority('REFUSE_PRIORITY', self::DEFAULT_REFUSE_PRIORITY));
        $recheck = self::registered('recheck', self::priority('RECHECK_PRIORITY', \PHP_INT_MAX));
        $details = array('refusal' => (int) $refuse, 'recheck' => (int) $recheck);
        return $refuse && $recheck ? new HostCheckOutcome(DiagnosisStatus::Ok, 'password_lock_active', array(), $details) : new HostCheckOutcome(DiagnosisStatus::Error, 'password_lock_missing', array(), $details);
    }
    /**
     * Tells whether a callback of the lock is registered on `authenticate` with its priority.
     *
     * @param string $method   The method of the lock's class.
     * @param int    $priority The priority it must have.
     *
     * @return bool True if it is registered with that priority.
     */
    private static function registered(string $method, int $priority): bool
    {
        return has_filter('authenticate', array(self::GUARD_CLASS, $method)) === $priority;
    }
    /**
     * Returns a priority the lock's class declares, or the default.
     *
     * @param string $constant The constant of the lock's class.
     * @param int    $fallback The priority if the class or constant is missing.
     *
     * @return int The priority.
     */
    private static function priority(string $constant, int $fallback): int
    {
        $name = self::GUARD_CLASS . '::' . $constant;
        if (class_exists(self::GUARD_CLASS) && defined($name)) {
            $value = constant($name);
            return is_int($value) ? $value : $fallback;
        }
        return $fallback;
    }
}

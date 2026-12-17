<?php

/**
 * The check whether a request counted as signed in past the sign-in service.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-214 (diagnosis part): a warning with the time, the kind
 * of way and, where it can be told, the name of the plugin, for the last request that was turned
 * away because it counted as signed in without a session through the sign-in service.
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
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\SessionsPast;
/**
 * Reads the last incident {@see SessionsPast} recorded.
 *
 * The time is shown in the date and time format of the website; the record holds no account, so the
 * support report holds none either (ANF-KERN-624). If the plugin that began the session is one whose
 * own second step locks the sign-in through the sign-in service (ANF-WP-210), the sentence points to
 * that finding instead of standing as a cause of its own.
 */
final class SessionsPastCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-214-SESSIONS-PAST';
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the names of plugins by their folders.
     */
    public function __construct(private readonly \TuurioId\WordPress\Checks\CallbackOwners $owners)
    {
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
        return 'record of requests turned away past the sign-in service';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $last = SessionsPast::incidents()[0] ?? null;
        if (null === $last) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'sessions_past_none');
        }
        $date = get_option('date_format');
        $time = get_option('time_format');
        $when = (string) wp_date((is_string($date) && '' !== $date ? $date : 'Y-m-d') . ' ' . (is_string($time) && '' !== $time ? $time : 'H:i'), $last['at']);
        $named = '' !== $last['plugin'];
        $key = self::key($last['way'], $named, $last['password_off'], !self::has_own_notice($last));
        return new HostCheckOutcome(
            DiagnosisStatus::Hint,
            $key,
            $named ? array($when, $this->owners->name($last['plugin'])) : array($when),
            array('at' => $last['at'], 'way' => $last['way'], 'plugin' => $last['plugin'], 'password_off' => $last['password_off'] ? 1 : 0),
            // Urgent: a session or request past the sign-in service was turned away (ANF-WP-417,
            // ANF-KERN-638 (a)).
            \true
        );
    }
    /**
     * Tells whether an incident has a notice of its own for the administrators: not while the lock of
     * ANF-WP-210 is already reported for the same plugin (ANF-WP-214).
     *
     * @param array{at: int, way: string, plugin: string, password_off: bool} $incident The incident.
     *
     * @return bool False if the finding of the second step already names that plugin.
     */
    public static function has_own_notice(array $incident): bool
    {
        return '' === $incident['plugin'] || !self::second_step_reported($incident['plugin']);
    }
    /**
     * Picks the key of the sentence.
     *
     * @param string $way          The way ({@see SessionsPast::WAY_SESSION} or {@see SessionsPast::WAY_REQUEST}).
     * @param bool   $named        Whether the plugin is known.
     * @param bool   $password_off Whether the own password sign-in was off.
     * @param bool   $second_step  Whether the lock of the second step is reported for that plugin.
     *
     * @return string The key in {@see \TuurioId\WordPress\HostDiagnosisTexts}.
     */
    private static function key(string $way, bool $named, bool $password_off, bool $second_step): string
    {
        if ($second_step) {
            return 'sessions_past_second_step';
        }
        $key = SessionsPast::WAY_REQUEST === $way ? 'sessions_past_request' : 'sessions_past_session';
        return $key . ($named ? '_by' : '') . ($password_off ? '_all' : '');
    }
    /**
     * Tells whether a plugin, by its folder, is a known plugin with a second step of its own switched
     * on now.
     *
     * @param string $folder The plugin's folder.
     *
     * @return bool True if the diagnosis reports its second step.
     */
    private static function second_step_reported(string $folder): bool
    {
        $slug = KnownPlugins::slug_of_folder($folder);
        if (null === $slug || !isset(KnownPlugins::active()[$slug])) {
            return \false;
        }
        return KnownPlugins::second_step_on($slug);
    }
}

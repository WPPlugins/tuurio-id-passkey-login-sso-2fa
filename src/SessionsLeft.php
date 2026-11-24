<?php

/**
 * The final check of WordPress's own sessions when the sign-in through Tuurio ends.
 *
 * Use case UC-05, steps 4 and 5, F1. Requirements ANF-KERN-204 (a session ended at switching off or
 * removal is invalid on the server), ANF-KERN-628 (5) and ANF-KERN-629 (2) (every session through
 * Tuurio ends on every way; on a removal before the data are deleted), ANF-KERN-142 (the result is
 * checked after writing; what is left is reported and logged) and ANF-WP-407 (2), (4).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SessionsLeftCheck;
use TuurioId\Core\Diagnostics\Api\AuditTrail;
use TuurioId\Core\Shared\Api\SystemClock;
/**
 * Ends the sessions through Tuurio left in WordPress's own sessions, checks the result and logs what
 * is still left.
 *
 * Why the core calls it. The core ends the sessions of the plugin's own table. A session WordPress
 * still holds with the plugin's mark but without a row of that table is invisible to the core, so the
 * core asks this check before it reports the end of the sign-in as done or deletes the plugin's data
 * ({@see \TuurioId\Core\Settings\Api\Lifecycle::endSignIn()}). That is the same call on every way: the
 * deactivation, the removal through `uninstall.php` and the removal through the plugin's page. Where
 * the core fails before it reaches the check, {@see PluginLifecycle} runs it afterwards, because
 * WordPress deactivates and removes all the same; {@see self::runs()} tells whether it ran.
 *
 * {@see SessionTable::end_marked_sessions_checked()} ends the marked sessions, reads them again past
 * every cache and, where needed, removes them directly in the database. If a session is still left, or
 * the sessions could not be read or confirmed, an error goes to the plugin's log
 * ({@see PluginLifecycle::SESSIONS_LEFT}): the way, the installation, the number of sessions left or
 * `unknown`, and the hint to replace the security keys ({@see PluginLifecycle::SESSIONS_LEFT_HINT}),
 * which ends them, as the handbook says for a plugin removed past WordPress. No e-mail is sent.
 */
final class SessionsLeft implements SessionsLeftCheck
{
    /**
     * How often the check ran in this request.
     *
     * @var int
     */
    private static int $runs = 0;
    /**
     * Tells how often the check ran in this request, so that a caller can tell whether the core
     * reached it.
     *
     * @return int The number of runs.
     */
    public static function runs(): int
    {
        return self::$runs;
    }
    /**
     * {@inheritDoc}
     *
     * Never throws: a failure of the check counts as an unknown extent, and a failing log changes
     * nothing (ANF-WP-407: the plugin must not delay the deactivation).
     *
     * @param string $why {@see SessionsLeftCheck::SWITCHED_OFF} or {@see SessionsLeftCheck::REMOVED}.
     *
     * @return int|null The number of marked sessions left; 0 only if none is left and the cache of
     *                  every account concerned confirms it; null if the extent is unknown.
     */
    public function endSessionsLeft(string $why): ?int
    {
        ++self::$runs;
        try {
            $left = \TuurioId\WordPress\SessionTable::end_marked_sessions_checked();
        } catch (\Throwable $failure) {
            // The check contains its failures; should one escape all the same, the extent is unknown.
            unset($failure);
            $left = null;
        }
        if (0 === $left) {
            return 0;
        }
        try {
            (new AuditTrail(new \TuurioId\WordPress\AuditTable(), new SystemClock()))->error(\TuurioId\WordPress\PluginLifecycle::SESSIONS_LEFT, array('way' => SessionsLeftCheck::SWITCHED_OFF === $why ? 'deactivation' : 'removal', 'installation' => network_home_url('/'), 'sessions_left' => null === $left ? 'unknown' : $left, 'hint' => \TuurioId\WordPress\PluginLifecycle::SESSIONS_LEFT_HINT));
        } catch (\Throwable $failure) {
            // The log never fails; WordPress's step goes on in any case (ANF-WP-407).
            unset($failure);
        }
        return $left;
    }
}

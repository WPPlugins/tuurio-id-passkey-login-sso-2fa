<?php

/**
 * The check that WordPress keeps the sessions of accounts in its own store.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-301 (diagnosis part): a plugin that replaces the store
 * of sessions is an error, named where it can be found; until it is gone no session through Tuurio or
 * the emergency access begins ({@see \TuurioId\WordPress\SessionHooks::tuurio_session_possible()}).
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
use TuurioId\WordPress\HostDiagnosisTexts;
use TuurioId\WordPress\SessionHooks;
/**
 * Runs the filter `session_token_manager` as WordPress runs it and names the plugins on it when the
 * store is not WordPress's own.
 *
 * The plugin begins and ends sessions in the store of WordPress ({@see \TuurioId\WordPress\SessionStore});
 * in another store it could neither begin a session that WordPress accepts nor end one safely. The
 * values hold the names of the plugins on the filter, joined; without a plugin found (for example a
 * theme) the sentence names none. Once the website is connected, {@see \TuurioId\WordPress\SessionStoreSwitch}
 * deactivates the plugin in such a case; the check shows the state before that and on a website not
 * connected yet.
 */
final class SessionStoreCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-301';
    /**
     * The filter through which a plugin replaces the store of sessions.
     */
    public const HOOK = 'session_token_manager';
    /**
     * The cause of the e-mail to the administrators; one, because whoever replaces the store stops the plugin.
     */
    public const CAUSE = 'replaced';
    /**
     * Names the plugins that replace the store of sessions, for a sentence or an e-mail (ANF-WP-301).
     *
     * @param CallbackOwners $owners Finds the plugins on the filter.
     *
     * @return string The names joined, or the words for a replacement the plugin could not name.
     */
    public static function names(\TuurioId\WordPress\Checks\CallbackOwners $owners): string
    {
        $names = array_map(static fn(string $folder): string => $owners->name($folder), array_keys($owners->on(array(self::HOOK))));
        return array() === $names ? HostDiagnosisTexts::text('session_store_unnamed') : implode(', ', $names);
    }
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the plugins on the filter.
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
        return 'filter session_token_manager';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        if (SessionHooks::session_store_is_wordpress()) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'session_store_wordpress', array(), array('replaced' => 0));
        }
        $folders = array_keys($this->owners->on(array(self::HOOK)));
        $details = array('replaced' => 1, 'plugins' => $folders);
        if (array() === $folders) {
            return new HostCheckOutcome(DiagnosisStatus::Error, 'session_store_replaced_unknown', array(), $details);
        }
        $names = array_map(fn(string $folder): string => $this->owners->name($folder), $folders);
        return new HostCheckOutcome(DiagnosisStatus::Error, 'session_store_replaced', array(implode(', ', $names)), $details);
    }
}

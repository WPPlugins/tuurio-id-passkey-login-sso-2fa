<?php

/**
 * The texts of the page of the log.
 *
 * Use cases UC-20 to UC-22. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
 * translation of WordPress, a note for translators before every text with a placeholder; the German
 * translation lies in `translations/de/admin.json`) and ANF-WP-410 (4) (no language files in the
 * package).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it.
 */
final class LogTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the title of the log.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_title(): string
    {
        return __('Log', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the log.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_menu(): string
    {
        return __('Log', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the log (ANF-WP-414).
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_intro(): string
    {
        return __('Events the plugin recorded, newest first. All times are in UTC.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the log: a label, a choice or a sentence of the form that narrows the page,
     * or of what it found (ANF-KERN-631, ANF-WP-414).
     *
     * @param string $part `search`, `hint`, `period`, `all`, `day`, `week`, `month`, `size`, `apply`,
     *                     `reset`, `none` or `search_on`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_filter(string $part): string
    {
        return match ($part) {
            'search' => __('Search', 'tuurio-id-passkey-login-sso-2fa'),
            'hint' => __('Searches the event and the details of each entry. For example, search for an account, an address or a word from an event such as "refused".', 'tuurio-id-passkey-login-sso-2fa'),
            'period' => __('Period', 'tuurio-id-passkey-login-sso-2fa'),
            'all' => __('Whole log', 'tuurio-id-passkey-login-sso-2fa'),
            'day' => __('Last 24 hours', 'tuurio-id-passkey-login-sso-2fa'),
            'week' => __('Last 7 days', 'tuurio-id-passkey-login-sso-2fa'),
            'month' => __('Last 30 days', 'tuurio-id-passkey-login-sso-2fa'),
            'size' => __('Entries per page', 'tuurio-id-passkey-login-sso-2fa'),
            'apply' => __('Apply', 'tuurio-id-passkey-login-sso-2fa'),
            'reset' => __('Reset', 'tuurio-id-passkey-login-sso-2fa'),
            'none' => __('No entries found.', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('Search older entries', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a text of the log: how many entries a search read before it stopped at its limit.
     *
     * @param int $count The number of entries.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_search_read(int $count): string
    {
        // translators: 1: The number of entries.
        return sprintf(_n('Searched %1$d entry so far.', 'Searched %1$d entries so far.', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
    }
    /**
     * Returns a text of the plugin's pages: the way to the page of the log with the entries before the
     * ones shown.
     *
     * @return string The translated text.
     */
    public static function log_older(): string
    {
        return __('Older entries', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the way back to the newest entries of the log.
     *
     * @return string The translated text.
     */
    public static function log_newest(): string
    {
        return __('Newest entries', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line of an empty log.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_empty(): string
    {
        return __('The log is empty.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line for an account that may not read the log (ANF-WP-414).
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_refused(): string
    {
        return __('Only administrators of this website can see the log.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the time of a log entry.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_time(): string
    {
        return __('Time (UTC)', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the event of a log entry.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_event(): string
    {
        return __('Event', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the details of a log entry.
     *
     * @return string The text, translated; not escaped.
     */
    public static function log_details(): string
    {
        return __('Details', 'tuurio-id-passkey-login-sso-2fa');
    }
}

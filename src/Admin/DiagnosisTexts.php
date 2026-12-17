<?php

/**
 * The texts of the diagnosis page and of the page of the other plugins.
 *
 * Use cases UC-03 and UC-20. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
 * translation of WordPress, a note for translators before every text with a placeholder; the German
 * translation lies in `translations/de/admin.json`), ANF-WP-410 (4) (no language files in the package)
 * and ANF-WP-417 (no advertising).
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
final class DiagnosisTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the name of the page "Other plugins": the menu entry, the heading and the text of the
     * links that lead there (ANF-WP-211).
     *
     * @return string The text, translated; not escaped.
     */
    public static function other_plugins_title(): string
    {
        return __('Other plugins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the diagnosis page: the sentence of its purpose and the line about the other
     * plugins (ANF-KERN-621, ANF-WP-211).
     *
     * @param string $part      `purpose` or `plugins_line`.
     * @param string ...$values For `plugins_line` the number of recognised plugins, the number of open
     *                          decisions and the name of the worst state of their checks.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_page(string $part, string ...$values): string
    {
        return match ($part) {
            'purpose' => __('See which login checks passed and what you can do next.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The number of recognised plugins. 2: The number of open decisions. 3: The worst state of their checks.
            default => sprintf(__('Other plugins (%1$s) · Decisions needed (%2$s) · Result: %3$s', 'tuurio-id-passkey-login-sso-2fa'), ...$values),
        };
    }
    /**
     * Returns a text of the form "Mark as seen" of the diagnosis (ANF-WP-213, ANF-KERN-638 (a)).
     *
     * @param string $part `text` or `button`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function incident_seen(string $part): string
    {
        return 'button' === $part ? __('Mark as seen', 'tuurio-id-passkey-login-sso-2fa') : __('Another plugin allowed a password login that Tuurio ID had blocked, so Tuurio ID blocked it again. Review it and select "Mark as seen". The plugin flags every new incident as urgent.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the heading of the folded checks that are in order (ANF-KERN-621).
     *
     * @param int $count The number of checks in order.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_ok(int $count): string
    {
        // translators: 1: The number of checks.
        return sprintf(_n('%1$s check passed', '%1$s checks passed', $count, 'tuurio-id-passkey-login-sso-2fa'), number_format_i18n($count));
    }
    /**
     * Returns the heading of the folded checks that run only when the operator switches them on and
     * are not switched on (ANF-KERN-746 (f)).
     *
     * @param int $count The number of such checks.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_off(int $count): string
    {
        // translators: 1: The number of checks.
        return sprintf(_n('%1$s check runs only if you turn it on', '%1$s checks run only if you turn them on', $count, 'tuurio-id-passkey-login-sso-2fa'), number_format_i18n($count));
    }
    /**
     * Returns a text of the diagnosis: the pointer on the tab of the checks to findings about other
     * plugins (ANF-KERN-621).
     *
     * @param int $count The number of checks about other plugins that are not in order.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_plugins_found(int $count): string
    {
        // translators: 1: The number of checks.
        return sprintf(_n('Review %1$d check on other plugins:', 'Review %1$d checks on other plugins:', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
    }
    /**
     * Describes the evidence for the plugin, independently of any ongoing test (ANF-WP-215, ANF-WP-216).
     *
     * @param array<string, mixed>|null $entry The known plugin or null for an unlisted plugin.
     * @param bool                      $newer Whether the installed version is outside the approved range.
     * @phpstan-param array{approved: string|null, read: string, testing?: array{version: string, as_of: string}, ...}|null $entry
     * @return string The version column, not escaped.
     */
    public static function version_evidence(?array $entry, bool $newer): string
    {
        if (null === $entry) {
            return self::other_plugins('approved_none');
        }
        $text = null === $entry['approved'] ? self::other_plugins('source_review', $entry['read']) : self::other_plugins($newer ? 'tested_newer' : 'tested_up_to', $entry['approved']);
        if (isset($entry['testing'])) {
            $text .= ' ' . self::other_plugins('testing', $entry['testing']['version'], $entry['testing']['as_of']);
        }
        return $text;
    }
    /**
     * Returns a text of the page "Other plugins" and of the page of one plugin (ANF-WP-211, ANF-WP-217).
     *
     * @param string $part      The key of the text; an unknown key, for example `tab_overview`, returns the
     *                          name of the tab "Overview".
     * @param string ...$values The values of its placeholders: the name of the sign-in service, of a
     *                          plugin, of a person, a version or a time, as the text needs them.
     *
     * @return string The text, translated; not escaped.
     */
    public static function other_plugins(string $part, string ...$values): string
    {
        $text = match ($part) {
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'lead' => __('See how your plugins work with %1$s. You decide which plugins stay active.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'none' => __('No active plugin affects login with %1$s. If you add one later, it will appear here.', 'tuurio-id-passkey-login-sso-2fa'),
            'column_plugin' => __('Plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'column_effect' => __('What it affects', 'tuurio-id-passkey-login-sso-2fa'),
            'column_tested' => __('Tested', 'tuurio-id-passkey-login-sso-2fa'),
            'column_links' => __('Links', 'tuurio-id-passkey-login-sso-2fa'),
            'needs_you' => __('Your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'touching' => __('Plugins that affect login', 'tuurio-id-passkey-login-sso-2fa'),
            'none_touching' => __('None.', 'tuurio-id-passkey-login-sso-2fa'),
            'untouched' => __('Known plugins that don\'t affect login', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'unknown_lead' => __('%1$s also recognizes unlisted plugins by what they do. It never turns a plugin off and asks you only when it finds a conflict.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version.
            'tested_up_to' => __('Tested up to version %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version.
            'tested_newer' => __('Tested up to version %1$s. No known change affects login.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Version checked by reading its source code.
            'source_review' => __('Only the source code of version %1$s was reviewed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Version under test, 2: date of the status in YYYY-MM-DD format.
            'testing' => __('Testing version %1$s as of %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'switch_on' => __('This feature of the plugin is on.', 'tuurio-id-passkey-login-sso-2fa'),
            'switch_off' => __('This feature of the plugin is off.', 'tuurio-id-passkey-login-sso-2fa'),
            'switch_unreadable' => __('The plugin could not check whether this feature is on.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of a plugin.
            'plugin_settings' => __('%1$s settings', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'tab_link' => __('%1$s settings for this', 'tuurio-id-passkey-login-sso-2fa'),
            'ask' => __('Ask Tuurio ID to check it', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'tab_state' => __('Choose whether new users signing up through %2$s with %1$s get access right away or wait for your approval.', 'tuurio-id-passkey-login-sso-2fa'),
            'look_once' => __('Review and save your choice. Until then, the current settings apply.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'conflict_WP-210-LOCK' => __('%2$s has two-factor authentication (2FA) turned on. While it is on, linked accounts cannot log in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'conflict_WP-214-SESSIONS-PAST' => __('%2$s logged a user in without %1$s or tried to do so. WordPress treated the user as logged out.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'conflict_WP-213-OVERRIDDEN' => __('%2$s overrode a block on a password login. %1$s blocked the login again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'conflict_WP-211-ACCOUNTS' => __('%2$s created accounts on this website without %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'version_unreadable' => __('cannot be read', 'tuurio-id-passkey-login-sso-2fa'),
            'state_extension-off' => __('Decided: deactivate the other plugin', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'state_service-off' => __('Decided: deactivate %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'state_continue' => __('Decided: keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            'state_suspend' => __('Chosen: plugin forms without Tuurio ID', 'tuurio-id-passkey-login-sso-2fa'),
            'checks_overview' => __('Checks about other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'checks_plugin' => __('Checks about this plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'details_versions' => __('Findings and versions', 'tuurio-id-passkey-login-sso-2fa'),
            'gone' => __('The other plugin is no longer active or no longer affects login. There is nothing to decide.', 'tuurio-id-passkey-login-sso-2fa'),
            'findings' => __('Findings of the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            'installed' => __('Installed version', 'tuurio-id-passkey-login-sso-2fa'),
            'approved' => __('Tested up to version', 'tuurio-id-passkey-login-sso-2fa'),
            'approved_none' => __('No version is tested yet', 'tuurio-id-passkey-login-sso-2fa'),
            'third_part' => __('The first two numbers match the tested version, but the third is higher. The plugin treats the installed version as tested.', 'tuurio-id-passkey-login-sso-2fa'),
            'decision' => __('Your decision', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'locks_stay' => __('All options require linked accounts to log in with %1$s. Another plugin\'s two-factor authentication (2FA) can still block login with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of a person, 2: A time, 3: A version, 4: What was decided.
            'decided' => __('On %2$s, %1$s decided for version %3$s: %4$s. You can change it below.', 'tuurio-id-passkey-login-sso-2fa'),
            'decided_nobody' => __('an account that no longer exists', 'tuurio-id-passkey-login-sso-2fa'),
            'way_extension-off' => __('Deactivate the other plugin', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of a plugin.
            'way_extension-off_text' => __('You need to deactivate %1$s yourself on the WordPress Plugins page. The plugin does not deactivate it for you.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_extension-off_button' => __('I\'ll deactivate the other plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'show' => __('Show on the WordPress Plugins page', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off' => __('Deactivate %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off_text' => __('To stop offering %1$s login, deactivate the plugin yourself. Open "Before you deactivate the plugin" to see what happens to user accounts.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off_button' => __('I\'ll deactivate %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'switch_off' => __('Go to "Before you deactivate the plugin"', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_suspend' => __('Don\'t offer %1$s in that plugin\'s forms', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'way_suspend_text' => __('Forms in %2$s won\'t change, and accounts created there aren\'t linked to %1$s. This ends if you turn off WordPress password login here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_suspend_button' => __('Do not offer %1$s in these forms', 'tuurio-id-passkey-login-sso-2fa'),
            'way_resume_button' => __('Undo this decision', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The names of other plugins, separated by commas.
            'suspend_held_elsewhere' => __('Your choice on the %2$s tab also hides %1$s on these shared forms. Undo that choice on the same tab, too.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_continue' => __('Keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_general' => __('This combination hasn\'t been tested, so login with %1$s could stop working or users could bypass it without your knowledge. Test it yourself before you rely on it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_registration' => __('Accounts can be created without %1$s, with the role the other plugin gives them.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_sign-in' => __('Users can log in without %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'confirm_unreadable' => __('Understood, keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            'way_continue_button' => __('Keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            'refused' => __('The decision was not saved. Check the confirmation box or reload the page, then decide again.', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('Overview', 'tuurio-id-passkey-login-sso-2fa'),
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
}

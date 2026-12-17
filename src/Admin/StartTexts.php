<?php

/**
 * The texts of the start page: the notices, the checklist, the further administrators and the events
 * of the log.
 *
 * Use cases UC-02, UC-20 to UC-22 and UC-25. Requirements ANF-WP-416 and ANF-KERN-613 (every text
 * through the translation of WordPress, a note for translators before every text with a placeholder;
 * the German translation lies in `translations/de/admin.json`), ANF-WP-410 (4) (no language files in
 * the package) and ANF-WP-417 (no advertising).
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
final class StartTexts
{
    /**
     * The operations of the log, and the two names of a person, that have a sentence of their own
     * on the start page ({@see self::start_event()}).
     */
    private const EVENTS = array('nobody', 'gone', 'sign_in.completed', 'sign_in.refused', 'sign_in.failed', 'sign_in.not_linked', 'link.created', 'link.removed', 'link.refused', 'account.created', 'account.locked', 'account.deleted', 'emergency_access.used', 'emergency_access.failed', 'settings.changed', 'extension_notices.reported', 'extension_notices.decided', 'extension_version.changed', 'further_administrators.joined', 'further_administrators.left', 'further_administrators.long_unseen', 'further_administrators.alone_confirmed', 'four_eyes.switched_off', 'four_eyes.lapsed', 'incident.found', 'incident.resolved', 'sign_in_block.reported', 'sign_in_block.ended', 'administrator_mail.failed', 'setup.consent_given', 'setup.access_data_stored', 'setup.check_passed', 'setup.sender_saved', 'setup.sender_later', 'setup.sender_not_needed', 'lifecycle.activated', 'lifecycle.updated');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the button that dismisses a notice (ANF-WP-417).
     *
     * @return string The text, translated; not escaped.
     */
    public static function dismiss(): string
    {
        return __('Dismiss this notice', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the end of the one notice at the top of a page of the plugin while further urgent points
     * are open: their number, as the text of the link to the start page (ANF-WP-417).
     *
     * @param int $number The number of further urgent points, at least 1.
     *
     * @return string The text, translated; not escaped.
     */
    public static function notice_more(int $number): string
    {
        // translators: 1: The number of further urgent points.
        return sprintf(_n('and %1$s more item on the dashboard', 'and %1$s more items on the dashboard', $number, 'tuurio-id-passkey-login-sso-2fa'), number_format_i18n($number));
    }
    /**
     * Returns a text of the checklist "Protect your access" around its four tasks
     * (ANF-KERN-426, ANF-KERN-427, UC-08 step 6).
     *
     * @param string $part One of `heading`, `intro`, `limit`, `all_done`, `new_tab` (said to a screen
     *                     reader inside a link that leaves the website), `save`, `admin_link` and
     *                     `continue`.
     *
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function checklist(string $part, string $service): string
    {
        $text = match ($part) {
            'heading' => __('Keep your account secure', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'intro' => __('Your WordPress account is now linked to your %1$s account. These four tasks help you avoid losing access to your website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'limit' => __('Confirm the first three tasks. The plugin checks if another admin is linked but can\'t verify login protection or recovery settings at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'all_done' => __('All four tasks are confirmed.', 'tuurio-id-passkey-login-sso-2fa'),
            'new_tab' => __('(opens in a new tab)', 'tuurio-id-passkey-login-sso-2fa'),
            'save' => __('I have done this', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'group_provider' => __('To do at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'group_site' => __('To do on this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'link_tenant_settings' => __('Organization passkey settings at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'link_roles' => __('Roles at %1$s: require 2FA for your role', 'tuurio-id-passkey-login-sso-2fa'),
            default => $part,
        };
        return str_contains($text, '%1$s') ? sprintf($text, $service) : $text;
    }
    /**
     * Returns a text of the point "further administrator" and of the administrators on the page of the
     * connected accounts (ANF-KERN-426 (d)).
     *
     * The sentences every system shares come from the core; these are the ones that speak of WordPress.
     *
     * @param string $part      The key of the text.
     * @param string ...$values The values of its placeholders.
     *
     * @return string The text, translated; not escaped.
     */
    public static function further_admin(string $part, string ...$values): string
    {
        $text = match ($part) {
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'users_hint' => __('Not all WordPress admins are linked to %1$s. Only admins linked to %1$s count for "Link another administrator" (see "Linked accounts").', 'tuurio-id-passkey-login-sso-2fa'),
            'way_site' => __('In WordPress, give the user the Administrator role on the Users page.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_network' => __('In a WordPress network, go to Network Admin → Users and make the user a Super Admin.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'tenant_users_link' => __('View your organization\'s users at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'way_keep' => __('Leave it as it is', 'tuurio-id-passkey-login-sso-2fa'),
            'way_connect' => __('Link another administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'details' => __('More about administrators', 'tuurio-id-passkey-login-sso-2fa'),
            'alone_lead' => __('If nobody else manages this website, confirm this here. The task then stays closed until another administrator is linked.', 'tuurio-id-passkey-login-sso-2fa'),
            'alone_button' => __('Confirm', 'tuurio-id-passkey-login-sso-2fa'),
            'attention' => __('Attention', 'tuurio-id-passkey-login-sso-2fa'),
            'decided' => __('Decided', 'tuurio-id-passkey-login-sso-2fa'),
            'heading' => __('Administrators of this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'not_linked_heading' => __('WordPress administrators not linked yet', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'not_linked_step' => __('Each admin logs in here once via %1$s using the email address shown. A linked admin approves the login under "Logins awaiting approval".', 'tuurio-id-passkey-login-sso-2fa'),
            'filter_label' => __('Show', 'tuurio-id-passkey-login-sso-2fa'),
            'filter_all' => __('All linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'filter_administrators' => __('Only administrators', 'tuurio-id-passkey-login-sso-2fa'),
            'linked_since' => __('Linked since', 'tuurio-id-passkey-login-sso-2fa'),
            'none_listed' => __('None of the linked accounts is an administrator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            default => $part,
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
    /**
     * Returns the heading above what the four-eyes approval does, below its switch (ANF-KERN-423).
     *
     * @return string The text, translated; not escaped.
     */
    public static function four_eyes_facts_heading(): string
    {
        return __('What two-person approval does', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the progress of the checklist: how many of its tasks the administrator confirmed.
     *
     * @param int $confirmed The confirmed tasks.
     * @param int $all       All tasks.
     *
     * @return string The text, translated; not escaped.
     */
    public static function checklist_progress(int $confirmed, int $all): string
    {
        /* translators: 1: Number of confirmed tasks, 2: Number of all tasks. */
        return sprintf(__('%1$s of %2$s tasks confirmed', 'tuurio-id-passkey-login-sso-2fa'), number_format_i18n($confirmed), number_format_i18n($all));
    }
    /**
     * Returns a text of one task of the checklist (ANF-KERN-426 (a) to (d)).
     *
     * @param string $item The value of the task's point.
     * @param string $part One of `case` (what the task protects against), `title`, `how`, `button`,
     *                     `tick` (what the confirmation stands for) and `confirmed` (the state once
     *                     confirmed).
     *
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function checklist_task(string $item, string $part, string $service): string
    {
        $texts = match ($item) {
            'sign_in' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Protect your login at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If someone steals your password', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('Add a passkey to your %1$s account to log in with your fingerprint, face or device PIN. Your %1$s administrator can require passkeys or passkey-only login for your organization, or two-factor authentication (2FA) for your role.', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'button' => __('Add a passkey at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'tick' => __('Mark this task as done once you have a passkey and %1$s requires passkeys, passkey-only login or two-factor authentication for your account.', 'tuurio-id-passkey-login-sso-2fa'),
                'confirmed' => __('Confirmed. You have a passkey, and your account requires passkeys, passkey-only login or two-factor authentication.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'recovery' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Set up account recovery at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If you lose your device', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('Set up account recovery at %1$s with a backup passkey or recovery contacts. If %1$s allows password login, you can also reset your password.', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'button' => __('Set up account recovery at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'tick' => __('Done when you have set up an account recovery method at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'confirmed' => __('Confirmed. Account recovery is set up at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'emergency_access' => array('title' => __('Know how to use emergency access', 'tuurio-id-passkey-login-sso-2fa'), 'case' => __('If you can\'t log in at all', 'tuurio-id-passkey-login-sso-2fa'), 'how' => __('Read the guide and find out who can access this website’s server: you, your hosting provider or your agency.', 'tuurio-id-passkey-login-sso-2fa'), 'button' => __('Read the emergency access guide', 'tuurio-id-passkey-login-sso-2fa'), 'tick' => __('Done when you have read the guide and know who has server access.', 'tuurio-id-passkey-login-sso-2fa'), 'confirmed' => __('Confirmed. You\'ve read the emergency access guide and know who can access the server.', 'tuurio-id-passkey-login-sso-2fa')),
            'further_admin' => array(
                'title' => __('Link another administrator', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If you are unavailable', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('The role alone isn\'t enough. Another admin must log in via %1$s with their WordPress email and a linked admin must approve the link to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
                'button' => __('Open linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
                'tick' => __('You don\'t need to confirm this task. The plugin checks the accounts and their links each time this page loads.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            default => array(),
        };
        $text = $texts[$part] ?? $item;
        return str_contains($text, '%1$s') ? sprintf($text, $service) : $text;
    }
    /**
     * Returns the word before a finished step of the setup's bar, read only by assistive technology.
     *
     * The bar shows a finished step with a tick; the word says it, so that the state is never only a
     * sign or a colour (ANF-KERN-612, the Tuurio ID design system, component "steps").
     *
     * @return string The word with its colon, translated; not escaped.
     */
    public static function step_done(): string
    {
        return __('Completed:', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the start page (ANF-KERN-638).
     *
     * @param string $part      The key of the text; any other key returns the heading of the other
     *                          pages.
     * @param string ...$values The values of its placeholders.
     *
     * @return string The text, translated; not escaped.
     */
    public static function start(string $part, string ...$values): string
    {
        $text = match ($part) {
            'menu' => __('Dashboard', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the product.
            'title' => __('%1$s - Dashboard', 'tuurio-id-passkey-login-sso-2fa'),
            'word_runs' => __('Running', 'tuurio-id-passkey-login-sso-2fa'),
            'word_needs_you' => __('Running · Action needed', 'tuurio-id-passkey-login-sso-2fa'),
            'word_stopped' => __('Stopped', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'runs' => __('Users can log in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'needs_you' => __('Login with %1$s is working.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'not_checked' => __('The connection to %1$s could not be checked.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'stopped' => __('A problem may prevent users from logging in with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'affected' => __('Affected:', 'tuurio-id-passkey-login-sso-2fa'),
            'next' => __('Next step:', 'tuurio-id-passkey-login-sso-2fa'),
            'reason_runs' => __('All diagnostic checks passed.', 'tuurio-id-passkey-login-sso-2fa'),
            'reason_runs_open' => __('Nothing urgent is open.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_nothing' => __('There is nothing to do.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_urgent' => __('Review the items under "What to do now".', 'tuurio-id-passkey-login-sso-2fa'),
            'next_later' => __('Nothing urgent. Check the items below when you have time.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_diagnosis' => __('Open Diagnostics to see each check and what to do next.', 'tuurio-id-passkey-login-sso-2fa'),
            'open_diagnosis' => __('Open the diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            'figures' => __('Key figures', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'figure_connection' => __('Connection to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Date and time in UTC.
            'figure_checked' => __('Last checked: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The number of connected accounts that administer the website.
            'figure_administrators' => __('Of these, administrators: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'figure_accounts_link' => __('Open linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'figure_waiting' => __('Logins awaiting approval', 'tuurio-id-passkey-login-sso-2fa'),
            'figure_nobody_waits' => __('No logins are awaiting approval.', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_button' => __('Show logins awaiting approval', 'tuurio-id-passkey-login-sso-2fa'),
            'urgent' => __('What to do now', 'tuurio-id-passkey-login-sso-2fa'),
            'later' => __('When you have time', 'tuurio-id-passkey-login-sso-2fa'),
            'later_lead' => __('Login works without these items.', 'tuurio-id-passkey-login-sso-2fa'),
            'all_done' => __('All done. Nothing is open.', 'tuurio-id-passkey-login-sso-2fa'),
            'approvals' => __('Requests waiting for two-person approval', 'tuurio-id-passkey-login-sso-2fa'),
            'approvals_button' => __('Open the requests', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_off' => __('Two-person approval was auto-disabled', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_off_text' => __('No other administrator can approve. Critical changes now take effect without a second administrator\'s approval.', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes_off_button' => __('Turn it on again', 'tuurio-id-passkey-login-sso-2fa'),
            'extensions' => __('Other plugins requiring a decision', 'tuurio-id-passkey-login-sso-2fa'),
            'extensions_button' => __('Open the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'hardening' => __('Open tasks in the security checklist', 'tuurio-id-passkey-login-sso-2fa'),
            'hardening_button' => __('Open "Security checklist"', 'tuurio-id-passkey-login-sso-2fa'),
            'limits' => __('Important notes: new or unconfirmed', 'tuurio-id-passkey-login-sso-2fa'),
            'limits_button' => __('Read the notes', 'tuurio-id-passkey-login-sso-2fa'),
            'diagnosis_hints' => __('Notices in Diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            'diagnosis_hints_text' => __('Each notice explains what to do next.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The technical name of the open point.
            'other_item' => __('Another open item (%1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'move_title' => __('Moving existing users to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'move_prepare' => __('No import is needed. Ask users to sign in with %1$s using the email address of their WordPress account.', 'tuurio-id-passkey-login-sso-2fa'),
            'move_confirm' => __('If a confirmation email arrives, users open the link, check both accounts and confirm that they belong together.', 'tuurio-id-passkey-login-sso-2fa'),
            'move_review' => __('If automatic linking is off or the account has admin access, review the request. Check the identity before linking an existing account.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'move_after' => __('Once linked, users sign in with %1$s instead of their WordPress password. They keep their account and its permissions.', 'tuurio-id-passkey-login-sso-2fa'),
            'move_admin' => __('Test with one person first. Before turning off password login, check who still needs to switch.', 'tuurio-id-passkey-login-sso-2fa'),
            'events' => __('Recent events', 'tuurio-id-passkey-login-sso-2fa'),
            'events_lead' => __('The last ten entries of the activity log, newest first. All times are in UTC.', 'tuurio-id-passkey-login-sso-2fa'),
            'open_log' => __('Open the log', 'tuurio-id-passkey-login-sso-2fa'),
            'help' => __('Help', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'help_status' => __('Status of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'help_status_text' => __('Shows whether %1$s has a disruption or announced maintenance.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_support' => __('Support', 'tuurio-id-passkey-login-sso-2fa'),
            'help_support_text' => __('Write to this address if the diagnostics do not solve the problem.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report' => __('Report for support', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report_text' => __('In Diagnostics, select "Download report for support" and attach the report to your message. It contains no secrets or personal data.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report_link' => __('Go to the downloads in Diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('More pages', 'tuurio-id-passkey-login-sso-2fa'),
        };
        return str_contains($text, '%1$s') ? sprintf($text, ...$values) : $text;
    }
    /**
     * Returns the sentence of an entry of the log on the start page (ANF-KERN-638 (c)).
     *
     * @param string $event     The operation of the entry, for example `sign_in.completed`, or `nobody`
     *                          and `gone` for the name of a person that cannot be named; any other
     *                          operation returns "Technical event" with the operation, so that no
     *                          entry is hidden.
     * @param string ...$values The name of the person and the name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function start_event(string $event, string ...$values): string
    {
        $text = match ($event) {
            'nobody' => __('nobody', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The number of an account that no longer exists.
            'gone' => __('account %1$s (deleted)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in.completed' => __('%1$s logged in with %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'sign_in.refused' => __('A login with %2$s was refused.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'sign_in.failed' => __('A login with %2$s failed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'sign_in.not_linked' => __('A user logged in to %2$s, but no linked account was found on this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'link.created' => __('The account of %1$s was linked to %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'link.removed' => __('The account of %1$s was unlinked from %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'link.refused' => __('An account could not be linked.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'account.created' => __('A new account was created for %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'account.locked' => __('The account of %1$s was locked.', 'tuurio-id-passkey-login-sso-2fa'),
            'account.deleted' => __('An account was deleted, and its link was removed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'emergency_access.used' => __('%1$s logged in with emergency access.', 'tuurio-id-passkey-login-sso-2fa'),
            'emergency_access.failed' => __('An attempt to use emergency access failed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'settings.changed' => __('%1$s changed a setting.', 'tuurio-id-passkey-login-sso-2fa'),
            'extension_notices.reported' => __('The plugin detected a new login conflict with another plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'extension_notices.decided' => __('%1$s decided what to do about another plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            'extension_version.changed' => __('The version of another plugin that affects login changed.', 'tuurio-id-passkey-login-sso-2fa'),
            'further_administrators.joined' => __('Another administrator is now linked.', 'tuurio-id-passkey-login-sso-2fa'),
            'further_administrators.left' => __('An account no longer qualifies as a linked administrator because its permissions, account status or link changed.', 'tuurio-id-passkey-login-sso-2fa'),
            'further_administrators.long_unseen' => __('A linked administrator has not logged in with Tuurio ID for more than 30 days.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'further_administrators.alone_confirmed' => __('%1$s confirmed that they manage this website alone.', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes.switched_off' => __('Two-person approval was turned off because no other administrator can approve.', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes.lapsed' => __('A request for two-person approval expired.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'incident.found' => __('The plugin detected a login or security issue involving %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'incident.resolved' => __('The disruption has ended.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'sign_in_block.reported' => __('Login with %2$s is blocked. The plugin tried to notify the administrators.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'sign_in_block.ended' => __('One of the issues blocking login with %2$s has been resolved.', 'tuurio-id-passkey-login-sso-2fa'),
            'administrator_mail.failed' => __('An email to an administrator could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'setup.consent_given' => __('Consent given: the setup may contact %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'setup.access_data_stored' => __('The plugin saved the client credentials for %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 2: The name of the sign-in service, for example Tuurio.
            'setup.check_passed' => __('The setup tested the connection to %2$s successfully.', 'tuurio-id-passkey-login-sso-2fa'),
            'setup.sender_saved' => __('Sender details for emails were saved in the setup.', 'tuurio-id-passkey-login-sso-2fa'),
            'setup.sender_later' => __('During setup, an administrator chose to enter the email sender details later.', 'tuurio-id-passkey-login-sso-2fa'),
            'setup.sender_not_needed' => __('The setup confirmed that emails need no sender details.', 'tuurio-id-passkey-login-sso-2fa'),
            'lifecycle.activated' => __('The plugin was activated.', 'tuurio-id-passkey-login-sso-2fa'),
            'lifecycle.updated' => __('The plugin was updated.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the event in the log, for example key_set.loaded.
            default => __('Technical event: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
        };
        $values = self::is_event($event) ? $values : array($event);
        return str_contains($text, '%') ? sprintf($text, ...array_pad($values, 2, '')) : $text;
    }
    /**
     * Tells whether an operation of the log has a sentence of its own on the start page.
     *
     * @param string $event The operation.
     *
     * @return bool True if {@see self::start_event()} has a sentence for it.
     */
    public static function is_event(string $event): bool
    {
        return in_array($event, self::EVENTS, \true);
    }
    /**
     * Returns the sentence of a limit the binding adds under a key of its own (ANF-KERN-634).
     *
     * No entry of this system has sentences of the binding; a key without a sentence is shown as it is.
     *
     * @param string $key The key.
     *
     * @return string The sentence; not escaped.
     */
    public static function host_text(string $key): string
    {
        return $key;
    }
}

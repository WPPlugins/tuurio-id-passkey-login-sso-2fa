<?php

/**
 * The texts of the binding's pages in the administration that the core does not have.
 *
 * Use cases UC-01 to UC-03, UC-05 to UC-08, UC-20 to UC-22 and UC-25. Requirements ANF-WP-416 and
 * ANF-KERN-613 (every text through the translation of WordPress, a note for translators before every
 * text with a placeholder; the German translation lies in `translations/de/admin.json`), ANF-WP-410 (4)
 * (no language files in the package) and ANF-WP-417 (no advertising).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\CheckTitles;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it; texts every system shares come from the core ({@see \TuurioId\WordPress\Texts}).
 *
 * The file is written by a script from one list of English texts and their German translation.
 */
final class AdminTexts
{
    /**
     * The operations of the log, and the two names of a person, that have a sentence of their own
     * on the start page ({@see self::start_event()}).
     */
    private const EVENTS = array('nobody', 'gone', 'sign_in.completed', 'sign_in.refused', 'sign_in.failed', 'sign_in.not_linked', 'link.created', 'link.removed', 'link.refused', 'account.created', 'account.locked', 'account.deleted', 'emergency_access.used', 'emergency_access.failed', 'settings.changed', 'extension_notices.reported', 'extension_notices.decided', 'extension_version.changed', 'second_administrator.chosen', 'second_administrator.accepted', 'second_administrator.ended', 'second_administrator.returned', 'four_eyes.lapsed', 'incident.found', 'incident.resolved', 'sign_in_block.reported', 'sign_in_block.ended', 'administrator_mail.failed', 'setup.consent_given', 'setup.access_data_stored', 'setup.check_passed', 'lifecycle.activated', 'lifecycle.updated');
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the page "Accounts and approvals", with the waiting room,
     * the four-eyes requests and the linked accounts as its tabs; its menu entry and its heading.
     *
     * @return string The text, translated; not escaped.
     */
    public static function accounts_menu(): string
    {
        return __('Accounts and approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_title(): string
    {
        return __('Sign-in approvals (waiting room)', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_menu(): string
    {
        return __('Sign-in approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the overview of linked accounts (UC-21, UC-22).
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_title(): string
    {
        return __('Connected accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the overview of linked accounts.
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_menu(): string
    {
        return __('Connected accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the waiting room (UC-20).
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_intro(): string
    {
        return __('People who signed in but were not let in automatically wait here for your decision. Decide each entry, or reject several at once.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line of an empty waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_empty(): string
    {
        return __('Nobody is waiting.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line for an account that may decide nothing (ANF-KERN-140).
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_not_responsible(): string
    {
        return __('You are not responsible for the waiting room of any part of this website.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the form that rejects several entries (UC-20 F5).
     *
     * @return string The text, translated; not escaped.
     */
    public static function reject_many_heading(): string
    {
        return __('Reject several sign-ins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that rejects the chosen entries.
     *
     * @return string The text, translated; not escaped.
     */
    public static function reject_chosen(): string
    {
        return __('Reject the chosen sign-ins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the remembered refusals (ANF-KERN-115).
     *
     * @return string The text, translated; not escaped.
     */
    public static function refusals_heading(): string
    {
        return __('Rejected sign-ins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the time of a refusal.
     *
     * @return string The text, translated; not escaped.
     */
    public static function refused_at(): string
    {
        return __('Rejected at', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that takes a refusal back.
     *
     * @return string The text, translated; not escaped.
     */
    public static function revoke_refusal(): string
    {
        return __('Take the rejection back', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the hidden heading of a column of buttons.
     *
     * @return string The text, translated; not escaped.
     */
    public static function actions(): string
    {
        return __('Actions', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the text for an entry without an address.
     *
     * @return string The text, translated; not escaped.
     */
    public static function no_address(): string
    {
        return __('No e-mail address', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the time of the sign-in of an entry.
     *
     * @param string $time The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function signed_in_at(string $time): string
    {
        return sprintf(
            /* translators: 1: A date and time in UTC. */
            __('Signed in at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $time
        );
    }
    /**
     * Returns a text of the plugin's pages: the button that opens the media library for the logo.
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_choose_or_upload(): string
    {
        return __('Choose or upload an image', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the media library's dialog for the logo.
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_dialog_title(): string
    {
        return __('Logo in e-mails', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button of the media library's dialog that takes the image.
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_dialog_choose(): string
    {
        return __('Use as logo', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: an image of the media library that cannot be the logo.
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_refused(): string
    {
        return __('This image cannot be the logo: it must be a PNG or JPEG image of up to 100 KB. The choice is unchanged.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: where the logo comes from (ANF-KERN-616).
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_hint(): string
    {
        return __('The list shows the PNG and JPEG images of the media library up to 100 KB. Upload a new image under Media first, or choose or upload it with the button; then save the settings.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the decision about an entry waits for a second
     * administrator or for a confirmation link (UC-25 steps 3 and F6).
     *
     * @param string $time The end of the open request, a date and time in UTC.
     *
     * @return string The text, translated; not escaped.
     */
    public static function decision_pending(string $time): string
    {
        return sprintf(
            /* translators: 1: A date and time in UTC. */
            __('A decision about this sign-in waits for the approval of a second administrator or for the confirmation link sent by e-mail, until %1$s. Nothing has been changed yet.', 'tuurio-id-passkey-login-sso-2fa'),
            $time
        );
    }
    /**
     * Returns a text of the plugin's pages: the column that says whether an account has backend access (ANF-KERN-112).
     *
     * @return string The text, translated; not escaped.
     */
    public static function backend_access(): string
    {
        return __('Access to the administration', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the note at an account that is linked already.
     *
     * @return string The text, translated; not escaped.
     */
    public static function already_linked(): string
    {
        return __('already connected', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: yes.
     *
     * @return string The text, translated; not escaped.
     */
    public static function yes(): string
    {
        return __('Yes', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: no.
     *
     * @return string The text, translated; not escaped.
     */
    public static function no(): string
    {
        return __('No', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that links an entry with an account.
     *
     * @param string $name The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function link_with(string $name): string
    {
        return sprintf(
            /* translators: 1: The display name of an account on this website. */
            __('Connect with %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $name
        );
    }
    /**
     * Returns a text of the plugin's pages: the button that creates an account for an entry.
     *
     * @return string The text, translated; not escaped.
     */
    public static function create_account(): string
    {
        return __('Create a new account', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that rejects an entry.
     *
     * @return string The text, translated; not escaped.
     */
    public static function reject(): string
    {
        return __('Reject', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the overview of links (ANF-KERN-129).
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_intro(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Every account on this website that is connected with an account at %1$s, with its last address, its last sign-in and the state of its address.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the line of an empty overview.
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_empty(): string
    {
        return __('No account is connected yet.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the address at Tuurio.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function address_at_service(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Address at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the column of the address states (ANF-KERN-131).
     *
     * @return string The text, translated; not escaped.
     */
    public static function address_state(): string
    {
        return __('State of the address', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of an address without a finding.
     *
     * @return string The text, translated; not escaped.
     */
    public static function address_ok(): string
    {
        return __('In order', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of a new address that waits for its owner (ANF-KERN-126).
     *
     * @param string $address The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function address_pending(string $address): string
    {
        return sprintf(
            /* translators: 1: An e-mail address. */
            __('New address waiting for confirmation: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $address
        );
    }
    /**
     * Returns a text of the plugin's pages: the name of an account the website no longer has.
     *
     * @return string The text, translated; not escaped.
     */
    public static function account_gone(): string
    {
        return __('Account no longer exists', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that removes a link (UC-21).
     *
     * @return string The text, translated; not escaped.
     */
    public static function remove_link(): string
    {
        return __('Remove the connection', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the question before removing a link (ANF-KERN-121).
     *
     * @param string $name The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function remove_link_of(string $name): string
    {
        return sprintf(
            /* translators: 1: The display name of an account on this website. */
            __('Remove the connection of %1$s?', 'tuurio-id-passkey-login-sso-2fa'),
            $name
        );
    }
    /**
     * Returns a text of the plugin's pages: the tick box that confirms a warning.
     *
     * @return string The text, translated; not escaped.
     */
    public static function warning_read(): string
    {
        return __('I have read the warning.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence before a critical operation (ANF-KERN-421).
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function renewed_sign_in_first(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Before the change is made, you sign in again at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the button that confirms the stored address of an account (ANF-KERN-122).
     *
     * @return string The text, translated; not escaped.
     */
    public static function confirm_address(): string
    {
        return __('Confirm the stored address', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the next page of a list.
     *
     * @return string The text, translated; not escaped.
     */
    public static function next_page(): string
    {
        return __('Next page', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the orphaned links (ANF-KERN-129).
     *
     * @return string The text, translated; not escaped.
     */
    public static function orphans_heading(): string
    {
        return __('Connections without an account', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains orphaned links.
     *
     * @return string The text, translated; not escaped.
     */
    public static function orphans_intro(): string
    {
        return __('These connections belong to accounts this website no longer has. Remove them once you have checked them.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that removes an orphaned link.
     *
     * @return string The text, translated; not escaped.
     */
    public static function remove_orphan(): string
    {
        return __('Remove this connection', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the page of the four-eyes requests.
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_title(): string
    {
        return __('Four-eyes approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the four-eyes requests.
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_menu(): string
    {
        return __('Four-eyes approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line without open requests.
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_empty(): string
    {
        return __('No request is waiting for you.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the requester (ANF-KERN-423).
     *
     * @return string The text, translated; not escaped.
     */
    public static function requested_by(): string
    {
        return __('Requested by', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the time of a request.
     *
     * @return string The text, translated; not escaped.
     */
    public static function requested_at(): string
    {
        return __('Requested at', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the end of a request.
     *
     * @return string The text, translated; not escaped.
     */
    public static function valid_until(): string
    {
        return __('Valid until', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('What the plugin recorded, the newest entries first. All times are in UTC.', 'tuurio-id-passkey-login-sso-2fa');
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
            'hint' => __('The search looks in the event and in the details of an entry, for example for an account, an address or a part of the event such as “refused”.', 'tuurio-id-passkey-login-sso-2fa'),
            'period' => __('Period', 'tuurio-id-passkey-login-sso-2fa'),
            'all' => __('Whole log', 'tuurio-id-passkey-login-sso-2fa'),
            'day' => __('Last 24 hours', 'tuurio-id-passkey-login-sso-2fa'),
            'week' => __('Last 7 days', 'tuurio-id-passkey-login-sso-2fa'),
            'month' => __('Last 30 days', 'tuurio-id-passkey-login-sso-2fa'),
            'size' => __('Entries per page', 'tuurio-id-passkey-login-sso-2fa'),
            'apply' => __('Apply', 'tuurio-id-passkey-login-sso-2fa'),
            'reset' => __('Reset', 'tuurio-id-passkey-login-sso-2fa'),
            'none' => __('No entry matches.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return sprintf(_n('The search has read %1$d entry so far.', 'The search has read %1$d entries so far.', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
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
        return __('Only administrators of this website can read the log.', 'tuurio-id-passkey-login-sso-2fa');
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
    /**
     * Returns a text of the plugin's pages: the menu entry of the limits and residual risks.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_menu(): string
    {
        return __('Hints', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence below the heading of the limits, which says
     * what the page found on this website (ANF-KERN-634).
     *
     * @param int $attention How many limits need the administrator on this website.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_lead(int $attention): string
    {
        if (0 === $attention) {
            return __('The plugin protects the sign-in, but not everything is in its hands. On this website nothing needs your attention right now.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return sprintf(
            /* translators: %s: A number. */
            _n('The plugin protects the sign-in, but not everything is in its hands. On this website %s point needs your attention.', 'The plugin protects the sign-in, but not everything is in its hands. On this website %s points need your attention.', $attention, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($attention)
        );
    }
    /**
     * Returns a text of the plugin's pages: the heading of a group of limits (ANF-KERN-634).
     *
     * @param string $group `here` for the limits with the state of this website, `later` for what to
     *                      keep in mind.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_group(string $group): string
    {
        return 'here' === $group ? __('On this website', 'tuurio-id-passkey-login-sso-2fa') : __('Keep in mind before you change something', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of a limit on this website, said to a screen
     * reader in front of the limit.
     *
     * @param string $state `attention`, `ok` or `check`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_state(string $state): string
    {
        return match ($state) {
            'attention' => __('Needs your attention', 'tuurio-id-passkey-login-sso-2fa'),
            'ok' => __('In order', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('For you to check', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a short text of a limit as it stands on this website: the line that names the state, or
     * the sentence of what the administrator can do (ANF-KERN-634 (1)).
     *
     * The full sentences of the limits are the core's; these say the same in one line for the page.
     *
     * @param string $id      The limit's identifier.
     * @param string $variant The key of the state: `found` or `none` (GR-05), `running` or `stopped`
     *                        (GR-04), `on`, `off` or `each_site` (GR-07), `unseen` (GR-10).
     * @param string $part    `title` or `text`.
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     * @param string $names   What was found, for example the names of plugins; may be empty.
     *
     * @return string The text, translated; not escaped. An empty string for a limit without one.
     */
    public static function limits_site(string $id, string $variant, string $part, string $service, string $names = ''): string
    {
        $texts = match ($id . ':' . $variant) {
            'GR-05:found' => array(
                'title' => __('Another plugin offers its own way to sign in', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio. 2: Names of plugins.
                'text' => __('Found: %2$s. People could sign in past %1$s this way. Switch it off, or keep it on purpose.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'GR-05:none' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('No known plugin signs people in past %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'text' => __('If you add a plugin with a sign-in of its own later, the diagnosis reports it.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'GR-04:running' => array('title' => __('The regular checks are running', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('They need visits to the website or a scheduled task on the server. Both are fine here.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-04:stopped' => array('title' => __('The regular checks are not running', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('Problems would only be noticed at the next visit. Ask your hosting provider to set up a regular task on the server, also called cron.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:on' => array('title' => __('New accounts are created automatically', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('This reveals whether an e-mail address already had an account here. Switch it off if that should stay private.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:off' => array('title' => __('New accounts are not created automatically', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('The sign-in does not reveal which e-mail addresses already have an account here.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:each_site' => array('title' => __('New accounts: each site decides', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('Where accounts are created automatically, this reveals whether an e-mail address already had one. Switch it off on a site where that should stay private.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-10:unseen' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Administrators at %1$s: this website cannot see them', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'text' => __('They can reach connected accounts through password recovery. Protect administrator accounts at %1$s with several factors or “passkey only”.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            default => array(),
        };
        $text = $texts[$part] ?? '';
        return str_contains($text, '%') ? sprintf($text, $service, $names) : $text;
    }
    /**
     * Returns a short text of a limit to keep in mind: the occasion, or the sentence of what happens
     * and what the administrator can do (ANF-KERN-634 (1)).
     *
     * @param string $id      The limit's identifier.
     * @param string $part    `when` or `then`.
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped. An empty string for a limit without one.
     */
    public static function limits_later(string $id, string $part, string $service): string
    {
        $texts = match ($id) {
            'GR-01' => array('when' => __('Switching the plugin off', 'tuurio-id-passkey-login-sso-2fa'), 'then' => __('Website passwords and “forgot password” work again. Read the warning shown before you switch it off, then check the e-mail addresses of the accounts.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-03' => array(
                'when' => __('Deleting the plugin’s files or data directly', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'then' => __('Avoid it: sessions begun through %1$s can stay active. If it happened, follow the handbook and replace the security keys of the website.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'GR-09' => array('when' => __('Changing to another tenant', 'tuurio-id-passkey-login-sso-2fa'), 'then' => __('Every account has to be connected again. Plan it and tell the people who sign in beforehand.', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-08' => array('when' => __('After signing out', 'tuurio-id-passkey-login-sso-2fa'), 'then' => __('A tab that was already open keeps showing its content until it is reloaded. Nothing can be done in it; there is nothing you need to do.', 'tuurio-id-passkey-login-sso-2fa')),
            default => array(),
        };
        $text = $texts[$part] ?? '';
        return str_contains($text, '%1$s') ? sprintf($text, $service) : $text;
    }
    /**
     * Returns a text of the plugin's pages: the mark of a limit that waits for its confirmation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_new(): string
    {
        return __('New', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the button of a limit, which leads to the
     * place where the administrator does what the limit advises.
     *
     * @param string $target  `diagnosis`, `plugins` (the diagnosis' tab of the other plugins), `sign_in` (the settings of the sign-in) or `tuurio` (the
     *                        administration of the sign-in service).
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_action(string $target, string $service): string
    {
        return match ($target) {
            'diagnosis' => __('Open the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins' => __('Show the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'sign_in' => __('Open the sign-in settings', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            default => sprintf(__('Open the %1$s administration', 'tuurio-id-passkey-login-sso-2fa'), $service),
        };
    }
    /**
     * Returns a text of the plugin's pages: the sentence of what the administrator can do.
     *
     * @param string $remedy The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_what_to_do(string $remedy): string
    {
        return sprintf(
            /* translators: 1: A sentence of what the administrator can do. */
            __('What you can do: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $remedy
        );
    }
    /**
     * Returns a text of the plugin's pages: the line for an entry without a remedy.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_nothing_to_do(): string
    {
        return __('There is nothing you need to do.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the setup: the sentences above the limits in its last step (ANF-KERN-634 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_intro(): string
    {
        return __('One last look before you finish. You find this page again under Tuurio ID → Hints.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the setup: the button that confirms the limits as read and ends the setup
     * (ANF-KERN-634 (1)); it confirms reading, it accepts no new risk.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_finish(): string
    {
        return __('I have read these limits — finish setup', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the notice while the limits wait for a confirmation (ANF-KERN-634 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_pending(): string
    {
        return __('Please read what you should know about the limits of the sign-in and confirm it.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the page before switching off.
     *
     * @return string The text, translated; not escaped.
     */
    public static function switch_off_title(): string
    {
        return __('Before you deactivate the plugin', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the offer to set a password (ANF-WP-407 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_password_heading(): string
    {
        return __('Your own access afterwards', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the offer to set a password for the own account.
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_password_offer(): string
    {
        return __('After deactivating, you sign in with the password of your account on this website. If you do not know it, set one now.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the own profile.
     *
     * @return string The text, translated; not escaped.
     */
    public static function set_password(): string
    {
        return __('Set a password for my account', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the affected accounts (ANF-KERN-628 (1)).
     *
     * @param int $count The number.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_heading(int $count): string
    {
        return sprintf(
            /* translators: 1: The number of accounts. */
            _n('%1$s account is affected', '%1$s accounts are affected', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count)
        );
    }
    /**
     * Returns a text of the plugin's pages: the line without affected accounts.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_none(): string
    {
        return __('No account is connected or has an unchecked address.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line for accounts not named one by one.
     *
     * @param int $count The number.
     *
     * @return string The text, translated; not escaped.
     */
    public static function affected_more(int $count): string
    {
        return sprintf(
            /* translators: 1: A number of accounts. */
            _n('and %1$s further account', 'and %1$s further accounts', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count)
        );
    }
    /**
     * Returns a text of the plugin's pages: the heading of the lock list (ANF-WP-407 (1), ANF-WP-306).
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_heading(): string
    {
        return __('Lock connected accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the legend of the lock list.
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_legend(): string
    {
        return __('Every account below is locked (marked as spam) before the plugin is deactivated, unless you tick it.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the tick box that keeps an account unlocked.
     *
     * @param string $name The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function keep_unlocked(string $name): string
    {
        return sprintf(
            /* translators: 1: The display name of an account. */
            __('Leave %1$s unlocked', 'tuurio-id-passkey-login-sso-2fa'),
            $name
        );
    }
    /**
     * Returns a text of the plugin's pages: the button that locks and leads to the deactivation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function lock_and_deactivate(): string
    {
        return __('Lock the accounts and deactivate', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the deactivation of WordPress.
     *
     * @return string The text, translated; not escaped.
     */
    public static function deactivate_now(): string
    {
        return __('Deactivate without locking', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link in the plugin list (ANF-WP-407 (1)).
     *
     * @param int    $count The number.
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function before_deactivating_accounts(int $count, string $service): string
    {
        return sprintf(
            /* translators: 1: The number of accounts. 2: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            _n('Read before deactivating: %1$s account signs in through %2$s', 'Read before deactivating: %1$s accounts sign in through %2$s', $count, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($count),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the link in the plugin list while the own password sign-in is off.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function before_deactivating_password_off(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Read before deactivating: accounts sign in only through %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the tab "Connection": the heading and the lead of what can still be changed
     * about the connection of a connected website, or the title or the text of one of its cases
     * (UC-01 F8, UC-06, ANF-KERN-602).
     *
     * The cases: `secret` (a new secret of the client in use), `client` (another client of the same
     * tenant), `automatic` (a new client created by the sign-in service, not offered for a connected
     * website, with the reason), `address` (the same tenant under a new address) and `tenant` (another
     * tenant).
     *
     * @param string $id      `heading`, `lead` or one of the cases.
     * @param string $part    `title` or `text`; ignored for `heading` and `lead`.
     * @param string $service The name of the sign-in service.
     * @param string $client  The client ID in use, for the case `secret`.
     *
     * @return string The text, translated; not escaped. An empty string for a case without that part.
     */
    public static function connection_change(string $id, string $part, string $service, string $client = ''): string
    {
        $texts = array('heading' => array('title' => __('Change the connection', 'tuurio-id-passkey-login-sso-2fa')), 'lead' => array('title' => __('The tenant of this website is fixed, because every connected account belongs to exactly this tenant. This is what you can change, and how:', 'tuurio-id-passkey-login-sso-2fa')), 'secret' => array(
            'title' => __('A new client secret for this client', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: 1: The name of the sign-in service, for example Tuurio. 2: The client ID. */
            'text' => __('Create a new secret for the client %2$s in the clients of your tenant’s administration at %1$s and enter it here. Every connected account and every setting stays.', 'tuurio-id-passkey-login-sso-2fa'),
        ), 'client' => array(
            'title' => __('Another client of the same tenant', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            'text' => __('Create a client for this website at %1$s and enter its client ID and client secret here. Use a client for one website only. Every connected account and every setting stays.', 'tuurio-id-passkey-login-sso-2fa'),
        ), 'automatic' => array(
            'title' => __('Creating a new client automatically is not offered for a connected website', 'tuurio-id-passkey-login-sso-2fa'),
            /* translators: 1: The name of the sign-in service, for example Tuurio. */
            'text' => __('In the guided setup the sign-in at %1$s decides the tenant. You could end up in another tenant by mistake, and the connected accounts would no longer fit. Use one of the two ways above.', 'tuurio-id-passkey-login-sso-2fa'),
        ), 'address' => array('title' => __('The same tenant under a new address, for example your own domain', 'tuurio-id-passkey-login-sso-2fa')), 'tenant' => array('title' => __('Another tenant', 'tuurio-id-passkey-login-sso-2fa'), 'text' => __('Another tenant has other accounts. Remove the plugin with all its data, as the handbook describes under “Deactivating and removing the plugin”, and set it up again. Afterwards every account on this website that was connected must be connected again; plan it and tell the people who sign in beforehand.', 'tuurio-id-passkey-login-sso-2fa')));
        return sprintf($texts[$id][in_array($id, array('heading', 'lead'), \true) ? 'title' : $part] ?? '', $service, $client);
    }
    /**
     * Returns a text of the plugin's pages: the tab of the settings of an area.
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_sign_in(): string
    {
        return __('Sign-in on the website', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the tab of the settings of the installation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_security(): string
    {
        return __('Security rules', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the heading of a group of settings (ANF-KERN-607, ANF-WP-413).
     *
     * @param string $group The group: accounts, help, sign_in, sessions, waiting or technical.
     *
     * @return string The heading, translated.
     */
    public static function settings_group(string $group): string
    {
        return match ($group) {
            'accounts' => __('New accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'help' => __('Help and e-mails', 'tuurio-id-passkey-login-sso-2fa'),
            'sign_in' => __('Sign-in', 'tuurio-id-passkey-login-sso-2fa'),
            'sessions' => __('Length of sessions', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting' => __('Waiting room', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('Technical', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a text of the plugin's pages: the tab of the change of the tenant domain (UC-06).
     *
     * @return string The text, translated; not escaped.
     */
    public static function tab_tenant_change(): string
    {
        return __('Change the address of the tenant', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the settings file.
     *
     * @return string The text, translated; not escaped.
     */
    public static function file_heading(): string
    {
        return __('Settings as a file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the settings file (ANF-KERN-609).
     *
     * @return string The text, translated; not escaped.
     */
    public static function file_intro(): string
    {
        return __('Save the settings in a file, or take them over from a file. The file holds no access data and no secret; taking it over counts as a change of the settings.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that downloads the settings.
     *
     * @return string The text, translated; not escaped.
     */
    public static function export_settings(): string
    {
        return __('Download the settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the field of the settings file.
     *
     * @return string The text, translated; not escaped.
     */
    public static function import_file(): string
    {
        return __('Settings file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that takes a file over.
     *
     * @return string The text, translated; not escaped.
     */
    public static function import_settings(): string
    {
        return __('Take over the settings from the file', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the choice of a site in a network.
     *
     * @return string The text, translated; not escaped.
     */
    public static function choose_site(): string
    {
        return __('Site', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that shows the settings of a site.
     *
     * @return string The text, translated; not escaped.
     */
    public static function show_site(): string
    {
        return __('Show the settings of this site', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence above the settings of an area (ANF-WP-112).
     *
     * @return string The text, translated; not escaped.
     */
    public static function sign_in_intro(): string
    {
        return __('These settings apply to this part of the website.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the new tenant domain.
     *
     * @return string The text, translated; not escaped.
     */
    public static function new_tenant_domain(): string
    {
        return __('New address of the tenant', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence the field of the tenant domain shows while a character is typed that
     * cannot be part of a domain (UC-01 F3, ANF-KERN-602).
     *
     * The page's script puts the character in the place of `%s`; the text is therefore not passed
     * through `sprintf()` here.
     *
     * @return string The text with its placeholder, translated; not escaped.
     */
    public static function tenant_domain_character(): string
    {
        /* translators: %s: The character that was typed, for example "!". Keep %s as it is. */
        return __('The character “%s” cannot be part of a tenant domain. Letters, digits, dots and hyphens are allowed.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence the field of the tenant domain shows for an underscore: the name of a
     * client often has one, a tenant domain never (UC-01 F3, ANF-KERN-602).
     *
     * @return string The text, translated; not escaped.
     */
    public static function tenant_domain_underscore(): string
    {
        return __('A tenant domain contains no underscore. You may have entered the name of the client. Enter the address from your browser’s address bar instead.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the unit after a field in seconds.
     *
     * @return string The text, translated; not escaped.
     */
    public static function seconds(): string
    {
        return __('seconds', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: where WordPress sets the role of new accounts (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_where(): string
    {
        return __('New accounts get the role WordPress gives new users. You set it in WordPress under Settings, General.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: the link to WordPress's general settings (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_link(): string
    {
        return __('Open the general settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: who gives which roles (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_rules(): string
    {
        return __('You give more rights under Users. Plugins with a registration of their own, such as WooCommerce or Dokan, keep giving their own roles; this plugin does not change them. This plugin never creates an account with access to the backend.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: the warning while the role of new accounts gives backend access
     * (ANF-WP-102, ANF-KERN-116).
     *
     * @param string $role The name of the role.
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_backend(string $role): string
    {
        /* translators: 1: The name of a role, for example Editor. */
        return sprintf(__('The role %1$s has access to the backend. So no accounts are created: new people wait in the waiting room, and the administrators get an email. Choose a role without access to the backend in the general settings, usually Subscriber.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the settings: the warning while WordPress names no role for new users
     * (ANF-WP-102).
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_role_missing(): string
    {
        return __('WordPress names no role for new users. So no accounts are created: new people wait in the waiting room. Choose a role in the general settings, usually Subscriber.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the settings: the role of accounts the plugin creates from an entry point
     * (ANF-WP-102).
     *
     * @param string $role The name of the role.
     *
     * @return string The text, translated; not escaped.
     */
    public static function fixed_entry_role(string $role): string
    {
        /* translators: 1: The name of a role, for example Customer. */
        return sprintf(__('Accounts this plugin creates from here get the role %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the plugin's pages: the button that saves the settings.
     *
     * @return string The text, translated; not escaped.
     */
    public static function save_settings(): string
    {
        return __('Save settings', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of an open point of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function point_open(): string
    {
        return __('Open', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of a ticked point of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function point_done(): string
    {
        return __('Done', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence after linking when the preset switched the password sign-in off.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function password_now_off(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('The password sign-in of this website is now off: accounts sign in only with %1$s. You can change this in the settings.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the mark of the recommended way.
     *
     * @return string The text, translated; not escaped.
     */
    public static function recommended(): string
    {
        return __('Recommended.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the way by hand, offered on every step of the guided way.
     *
     * @return string The text, translated; not escaped.
     */
    public static function connect_manually(): string
    {
        return __('Connect manually instead', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the guided way.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_heading(): string
    {
        return __('Check the addresses of your website', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the end of the setup.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Your website is connected to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the end of the setup: the sentence below the heading, which says what is
     * reached and whether a step is left (ANF-KERN-426).
     *
     * @param int    $open    The number of open tasks of the checklist.
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_lead(int $open, string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            $open > 0 ? __('People can now sign in here with %1$s. One step is left for you.', 'tuurio-id-passkey-login-sso-2fa') : __('People can now sign in here with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the end of the setup: the next step while tasks of the checklist are open
     * (ANF-KERN-426).
     *
     * @param string $part `heading` or `text`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_next(string $part): string
    {
        return 'heading' === $part ? __('Next: protect your access', 'tuurio-id-passkey-login-sso-2fa') : __('Four precautions make sure you can always get back in.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the heading of what is set up, or of one of its lines.
     *
     * @param string $part `heading`, `connection`, `account` or `new_accounts`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_fact(string $part): string
    {
        return match ($part) {
            'heading' => __('What is set up', 'tuurio-id-passkey-login-sso-2fa'),
            'connection' => __('Connection', 'tuurio-id-passkey-login-sso-2fa'),
            'account' => __('Your account', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('New accounts', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a text of the end of the setup: the tenant and the client the website is connected with.
     *
     * @param string $tenant The tenant domain.
     * @param string $client The client ID.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_connection(string $tenant, string $client): string
    {
        /* translators: 1: The tenant domain, 2: The client ID. */
        return sprintf(__('Tenant %1$s · Client %2$s', 'tuurio-id-passkey-login-sso-2fa'), $tenant, $client);
    }
    /**
     * Returns a text of the end of the setup: whether the administrator's own account is connected.
     *
     * @param string $name    The name of the connected account, or an empty string while it is not connected.
     * @param string $service The name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_account(string $name, string $service): string
    {
        if ('' === $name) {
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            return sprintf(__('Your account is not connected with %1$s yet.', 'tuurio-id-passkey-login-sso-2fa'), $service);
        }
        /* translators: 1: The name of the account, 2: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('%1$s is connected with %2$s.', 'tuurio-id-passkey-login-sso-2fa'), $name, $service);
    }
    /**
     * Returns a text of the end of the setup: whether the first sign-in creates an account.
     *
     * @param string $role The name of the role new accounts get, or an empty string if none is created.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_new_accounts(string $role): string
    {
        if ('' === $role) {
            return __('Not created automatically. Only people who already have an account here can sign in.', 'tuurio-id-passkey-login-sso-2fa');
        }
        /* translators: 1: The name of a role, for example Subscriber. */
        return sprintf(__('Created automatically at the first sign-in, with the role %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the end of the setup: the way back to the administration.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_dashboard(): string
    {
        return __('Go to WordPress Dashboard', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the way back to the open tasks of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_continue_protection(): string
    {
        return __('Continue access protection', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the own password sign-in switched off.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function sign_in_only(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Everyone signs in with %1$s. Signing in with the password of this website is switched off.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the own password sign-in switched on.
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function sign_in_with_password(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('Connected accounts sign in with %1$s. Accounts not yet connected may still use the password of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the link that leads to where a value is changed.
     *
     * @return string The text, translated; not escaped.
     */
    public static function change(): string
    {
        return __('Change', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence below the overview at the end (ANF-KERN-431).
     *
     * @return string The text, translated; not escaped.
     */
    public static function secret_not_shown(): string
    {
        return __('The client secret is not shown here.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: where a new client secret comes from, in the settings and
     * at the end of the setup (ANF-KERN-431, ANF-KERN-505).
     *
     * @return string The text, translated; not escaped.
     */
    public static function secret_renew(): string
    {
        return __('If you need a new one, create it at Tuurio in the clients of your tenant\'s administration and enter it under Tuurio ID → Settings → Connection.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the clients of the tenant's administration at
     * Tuurio, with the address Tuurio named in the guided setup (ANF-KERN-505).
     *
     * @return string The text, translated; not escaped.
     */
    public static function open_clients(): string
    {
        return __('Open the clients at Tuurio', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the one sentence on the client secret (ANF-KERN-431,
     * ANF-KERN-505); no action is needed for it to finish.
     *
     * @return string The text, translated; not escaped.
     */
    public static function secret_done(): string
    {
        return __('The client secret stays hidden for security; to replace it later, create a new one at Tuurio under “Clients” and enter it under Tuurio ID → Settings → Connection.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the link to the tenant's administration at Tuurio.
     *
     * @return string The text, translated; not escaped.
     */
    public static function open_tuurio_administration(): string
    {
        return __('Open Tuurio administration', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the guided setup: until when the current step of the open run holds.
     *
     * @param string $time The time, formatted as the website shows times.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_valid_until(string $time): string
    {
        /* translators: 1: A date and time with the time zone, for example "4 November 2026, 6:00 am (Europe/Berlin)". */
        return sprintf(__('Approval expires: %1$s', 'tuurio-id-passkey-login-sso-2fa'), $time);
    }
    /**
     * Returns the choice "no logo" of the setting of the e-mails' logo.
     *
     * @return string The text, translated; not escaped.
     */
    public static function no_logo(): string
    {
        return __('No logo', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the hint before the start of linking the own account: which account to sign in with.
     *
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_account_which(string $service): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('Sign in at %1$s with the account you want to connect with your WordPress account, also if another account is signed in there right now: %1$s asks you to sign in again.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns the state of an open attempt of linking the own account.
     *
     * @param string $service The name of the sign-in service.
     * @param string $started When it started, formatted.
     * @param string $until   Until when the sign-in can come back, formatted.
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_attempt_open(string $service, string $started, string $until): string
    {
        /* translators: 1: The name of the sign-in service. 2: A time with the time zone, for example "10:15 pm (Europe/Berlin)". 3: Another such time. */
        return sprintf(__('Sign-in at %1$s started at %2$s; it can come back until %3$s. Not back? Start again.', 'tuurio-id-passkey-login-sso-2fa'), $service, $started, $until);
    }
    /**
     * Returns the state of an attempt of linking the own account whose time ran out.
     *
     * @param string $service The name of the sign-in service.
     * @param string $until   Until when the sign-in could have come back, formatted.
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_attempt_expired(string $service, string $until): string
    {
        /* translators: 1: The name of the sign-in service. 2: A time with the time zone, for example "10:15 pm (Europe/Berlin)". */
        return sprintf(__('The last sign-in at %1$s did not come back by %2$s. Nothing was connected. Start again.', 'tuurio-id-passkey-login-sso-2fa'), $service, $until);
    }
    /**
     * Returns the label of the button that starts linking the own account again.
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_attempt_restart(): string
    {
        return __('Start again', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the sentence above step 5 of the setup: the website is connected, now the own account.
     *
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function own_account_intro(string $service): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('The website is connected. Now connect your own WordPress account with your account at %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the guided setup: the time left until the open step ends, beside its end.
     *
     * @param string $left The time left, for example "11:40" (minutes and seconds).
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_remaining(string $left): string
    {
        /* translators: 1: The time left in minutes and seconds, for example "11:40". */
        return sprintf(__('(%1$s min. left)', 'tuurio-id-passkey-login-sso-2fa'), $left);
    }
    /**
     * Returns a text of the guided setup: shown when less than two minutes are left.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_soon(): string
    {
        return __('Less than two minutes left. Approve now, or start again afterwards; nothing is lost.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the guided setup: shown when the page stopped asking by itself after three
     * failed requests in a row (ANF-KERN-501).
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_stalled(): string
    {
        return __('This page could not check by itself several times. Choose "Check approval now" to continue.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the guided setup: what to do once the open step expired.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_expired_hint(): string
    {
        return __('If the request expires, start this setup step again.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the guided setup: the heading while a run waits for the approval at Tuurio.
     *
     * @param string $service The name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_waiting_heading(string $service): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('Approve this website at %1$s', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the guided setup: after the approval, that the tab of the sign-in service can be
     * closed, shown when the page could not close it itself.
     *
     * @param string $service The name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_close_tab(string $service): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('The website is approved. You can now close the tab of %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the guided setup: the sign of the open run (ANF-KERN-602 (d)).
     *
     * @param string $time The time the run started, in the website's time format.
     * @param string $code The run's short code.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_sign(string $time, string $code): string
    {
        /* translators: 1: A time, for example 4:05 pm. 2: A code of four capital letters and digits, for example K7QM. */
        return sprintf(__('Sign of this setup: started %1$s, code %2$s', 'tuurio-id-passkey-login-sso-2fa'), $time, $code);
    }
    /**
     * Returns a text of the guided setup: what the sign of the open run is for (ANF-KERN-602 (d)).
     *
     * @param string $service The name of the sign-in service, for example Tuurio.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_sign_hint(string $service): string
    {
        /* translators: 1: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('This page shows the same sign at every step until the setup is finished. If this tab shows a page without it, for example one that asks for your WordPress password, enter nothing there: close the window of %1$s and open the setup again from the menu.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the guided setup: the page asks Tuurio by itself, shown only where the script
     * runs.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_asks_by_itself(): string
    {
        return __('Waiting for approval. This page checks automatically and continues when approval is received.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the further fields of the client at Tuurio for the setup by hand, beside the addresses
     * (ANF-KERN-602 (2)).
     *
     * @return list<string> The heading first, then one line per field; translated, not escaped.
     */
    public static function manual_client_fields(): array
    {
        return array(__('Also choose at Tuurio:', 'tuurio-id-passkey-login-sso-2fa'), __('Type of application: Web application', 'tuurio-id-passkey-login-sso-2fa'), __('Permissions: openid, email and profile (for the name); switch off offline_access', 'tuurio-id-passkey-login-sso-2fa'), __('"Require session-specific logout (sid)": on', 'tuurio-id-passkey-login-sso-2fa'));
    }
    /**
     * Returns a text of the diagnosis: the name of one of its two tabs, or the lead of the tab of the
     * other plugins (ANF-KERN-621, ANF-WP-211).
     *
     * @param string $part    `checks`, `plugins` or `plugins_lead`.
     * @param string $service The name of the sign-in service, for `plugins_lead`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_tab(string $part, string $service = ''): string
    {
        return match ($part) {
            'checks' => __('Checks', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins' => __('Other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            default => sprintf(__('What other plugins on this website do to signing in: a sign-in form or a way to sign in of their own, another sign-in through a service, or a change to what this plugin sets. A plugin that lets people sign in past %1$s is named here.', 'tuurio-id-passkey-login-sso-2fa'), $service),
        };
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
        return sprintf(_n('%1$d check about other plugins needs your attention:', '%1$d checks about other plugins need your attention:', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
    }
    /**
     * Returns a text of the page "Other plugins" and of the page of one plugin (ANF-WP-211, ANF-WP-217).
     *
     * @param string $part      The key of the text; an unknown key returns the link to the diagnosis.
     * @param string ...$values The values of its placeholders: the name of the sign-in service, of a
     *                          plugin, of a person, a version or a time, as the text needs them.
     *
     * @return string The text, translated; not escaped.
     */
    public static function other_plugins(string $part, string ...$values): string
    {
        $text = match ($part) {
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'lead' => __('These plugins are active on this website and take hold of the sign-in. Decide for each one that needs it how to go on. %1$s never switches another plugin off.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'none' => __('No active plugin is known to affect the sign-in through %1$s. If you add one later, it appears here and the administrators get an e-mail.', 'tuurio-id-passkey-login-sso-2fa'),
            'found' => __('Plugins found on this website', 'tuurio-id-passkey-login-sso-2fa'),
            'open' => __('Needs your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'done' => __('Settled', 'tuurio-id-passkey-login-sso-2fa'),
            'none_open' => __('Nothing needs your decision.', 'tuurio-id-passkey-login-sso-2fa'),
            'none_done' => __('Nothing is settled yet.', 'tuurio-id-passkey-login-sso-2fa'),
            'column_plugin' => __('Plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'column_version' => __('Version', 'tuurio-id-passkey-login-sso-2fa'),
            'column_group' => __('Group', 'tuurio-id-passkey-login-sso-2fa'),
            'column_effect' => __('What it probably does and what to do', 'tuurio-id-passkey-login-sso-2fa'),
            'column_state' => __('State', 'tuurio-id-passkey-login-sso-2fa'),
            'version_unreadable' => __('cannot be read', 'tuurio-id-passkey-login-sso-2fa'),
            'group_approved' => __('Known, this version is tested', 'tuurio-id-passkey-login-sso-2fa'),
            'group_not-approved' => __('Known, this version is not tested', 'tuurio-id-passkey-login-sso-2fa'),
            'group_unknown' => __('Unknown, recognised by what it does', 'tuurio-id-passkey-login-sso-2fa'),
            'state_none_needed' => __('No decision needed', 'tuurio-id-passkey-login-sso-2fa'),
            'state_extension-off' => __('Decided: switch this plugin off', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'state_service-off' => __('Decided: switch %1$s off', 'tuurio-id-passkey-login-sso-2fa'),
            'state_continue' => __('Decided: keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            'state_suspend' => __('Decided: not in the forms of this plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'decide' => __('Decide', 'tuurio-id-passkey-login-sso-2fa'),
            'details' => __('Details', 'tuurio-id-passkey-login-sso-2fa'),
            'back' => __('All other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'gone' => __('This plugin is not active any more, or it no longer takes hold of the sign-in. There is nothing to decide.', 'tuurio-id-passkey-login-sso-2fa'),
            'effect' => __('What it probably does', 'tuurio-id-passkey-login-sso-2fa'),
            'findings' => __('Findings of the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            'installed' => __('Installed version', 'tuurio-id-passkey-login-sso-2fa'),
            'approved' => __('Tested up to version', 'tuurio-id-passkey-login-sso-2fa'),
            'approved_none' => __('No version is tested yet', 'tuurio-id-passkey-login-sso-2fa'),
            'third_part' => __('The installed version is higher only in its third part and counts as tested.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'no_decision' => __('This version is tested with %1$s. No decision is needed.', 'tuurio-id-passkey-login-sso-2fa'),
            'decision' => __('Your decision', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'locks_stay' => __('Whatever you decide, the protection stays: an account that is connected to %1$s cannot sign in past it, and a second step of another plugin still locks the sign-in through %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of a person, 2: A time, 3: A version, 4: What was decided.
            'decided' => __('%1$s decided on %2$s for version %3$s: %4$s. You can change it below.', 'tuurio-id-passkey-login-sso-2fa'),
            'decided_nobody' => __('an account that no longer exists', 'tuurio-id-passkey-login-sso-2fa'),
            'way_extension-off' => __('Switch the other plugin off', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of a plugin.
            'way_extension-off_text' => __('You switch %1$s off yourself in the plugins of WordPress. Nothing is switched off for you.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_extension-off_button' => __('I switch the other plugin off', 'tuurio-id-passkey-login-sso-2fa'),
            'show' => __('Show in the plugins of WordPress', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off' => __('Switch %1$s off', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off_text' => __('You take the sign-in through %1$s off this website. The page before switching off shows what happens to the accounts.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_service-off_button' => __('I switch %1$s off', 'tuurio-id-passkey-login-sso-2fa'),
            'switch_off' => __('To the page before switching off', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_suspend' => __('Do not offer %1$s in the forms of this plugin', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The name of a plugin.
            'way_suspend_text' => __('The forms of %2$s stay as %2$s writes them: %1$s is not offered there, and a registration there creates an account that is not connected to %1$s. The sign-in through %1$s on the login page of WordPress keeps working. This ends by itself as soon as the own password sign-in is switched off; then this plugin needs your decision again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'way_suspend_button' => __('Do not offer %1$s in these forms', 'tuurio-id-passkey-login-sso-2fa'),
            'way_continue' => __('Keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_general' => __('This combination is not tested. The sign-in through %1$s can stop working or be bypassed without anybody noticing. Test it yourself before you rely on it.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_registration' => __('Accounts can be created without %1$s, with the role the other plugin gives them.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning_sign-in' => __('People can sign in without %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A version.
            'confirm' => __('I have read the warning and keep both running with version %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'confirm_unreadable' => __('I have read the warning and keep both running.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_continue_button' => __('Keep both running', 'tuurio-id-passkey-login-sso-2fa'),
            'refused' => __('The decision was not kept. Please tick the confirmation or load the page again, then decide once more.', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('All checks about other plugins in the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
    /**
     * Returns a text of the check step of the setup: the other plugins before the consent
     * (ANF-KERN-636, ANF-WP-210, ANF-WP-211).
     *
     * @param string $part      The key of the text.
     * @param string ...$values The values of its placeholders: the name of the sign-in service.
     *
     * @return string The text, translated; not escaped.
     */
    public static function setup_review(string $part, string ...$values): string
    {
        $text = match ($part) {
            'heading' => __('Before you start: other plugins on this website', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'lead' => __('These active plugins take hold of the sign-in. Please read what each one means before you connect this website to %1$s. Nothing has been connected or sent yet.', 'tuurio-id-passkey-login-sso-2fa'),
            'column_plugin' => __('Plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'column_state' => __('State', 'tuurio-id-passkey-login-sso-2fa'),
            'column_meaning' => __('What it means and what to do', 'tuurio-id-passkey-login-sso-2fa'),
            'state_prevents' => __('Must be switched off first', 'tuurio-id-passkey-login-sso-2fa'),
            'state_needs-decision' => __('Not tested – your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'state_compatible' => __('Tested, nothing to do', 'tuurio-id-passkey-login-sso-2fa'),
            'prevented' => __('The setup cannot start yet. Switch off every plugin marked “Must be switched off first”, or its second step, then check again. Nothing you entered is lost.', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins' => __('To the plugins of WordPress', 'tuurio-id-passkey-login-sso-2fa'),
            'again' => __('Check again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning' => __('The plugins marked “Not tested – your decision” are not tested together with %1$s. The sign-in can stop working or be bypassed without anybody noticing. Safest is to switch them off first. If you go on, decide about each of them after the setup on the page “Other plugins”.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'confirm' => __('I have read the warning and want to set up %1$s while these plugins are active.', 'tuurio-id-passkey-login-sso-2fa'),
            'continue' => __('Start the setup anyway', 'tuurio-id-passkey-login-sso-2fa'),
            'cancel' => __('Do not set up now', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            default => __('Nothing is connected and nothing is sent to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
    /**
     * Returns a text of the course of the setup: the five stages of its bar, the explanation of the
     * guided way, the two pages that secure the access and the end (UC-01 steps 1a to 9, UC-08 step 6;
     * ANF-KERN-426, ANF-KERN-636, ANF-KERN-637).
     *
     * @param string $part      The key of the text.
     * @param string ...$values The values of its placeholders; a text with `%1$s` takes the name of the
     *                          sign-in service first.
     *
     * @return string The text, translated; not escaped.
     */
    public static function setup_flow(string $part, string ...$values): string
    {
        $text = match ($part) {
            'bar_plugins' => __('Check other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'bar_connect' => __('Connect', 'tuurio-id-passkey-login-sso-2fa'),
            'bar_account' => __('Your account', 'tuurio-id-passkey-login-sso-2fa'),
            'bar_secure' => __('Secure', 'tuurio-id-passkey-login-sso-2fa'),
            'bar_done' => __('Finished', 'tuurio-id-passkey-login-sso-2fa'),
            'review_glance' => __('At a glance', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number of plugins.
            'review_compatible_more' => __('Show the plugins that work together (%1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_heading' => __('How it goes on', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_lead' => __('The button opens the page of %1$s in a new tab. This page stays open and goes on by itself.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_1_title' => __('Sign in or register.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_1' => __('If you already have an account at %1$s, sign in. Otherwise create one there and agree to the terms of use.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_2_title' => __('First time only: create your own area at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_2' => __('%1$s asks for your organisation – your company or your club – and creates a tenant for it: your own area with an address of its own. It holds the accounts of your users and the websites that sign in through %1$s. Other customers of %1$s see nothing of it.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_3_title' => __('Approve this website.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_3' => __('%1$s shows this website and a sign; this page then shows the same sign. If both match, approve the website. If your account may not add websites, a person with that right has to do it.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_4_title' => __('Come back to this tab.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_4' => __('As soon as the approval is there, the setup goes on here. You can then close the tab of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_note' => __('Until the approval nothing is stored here. If something does not work, you can start again or connect by hand.', 'tuurio-id-passkey-login-sso-2fa'),
            'stuck' => __('Not getting on?', 'tuurio-id-passkey-login-sso-2fa'),
            'own_linked' => __('Your account is connected. Next, secure your access so that you never lock yourself out.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'to_secure_tuurio' => __('Next: secure at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'secure_tuurio_heading' => __('Secure at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'secure_tuurio_lead' => __('Two precautions at %1$s make sure you can always get back in. Each button opens %1$s in a new tab; then confirm here that you have done it.', 'tuurio-id-passkey-login-sso-2fa'),
            'to_secure_here' => __('Next: secure here on the website', 'tuurio-id-passkey-login-sso-2fa'),
            'secure_here_heading' => __('Secure here on the website', 'tuurio-id-passkey-login-sso-2fa'),
            'secure_here_lead' => __('What you can do on this website itself: know the emergency access, set up a second administrator, decide about other plugins and read the limits where you can act.', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins_heading' => __('Other plugins that wait for your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins_none_open' => __('No other plugin waits for your decision.', 'tuurio-id-passkey-login-sso-2fa'),
            'decide' => __('Decide', 'tuurio-id-passkey-login-sso-2fa'),
            'finish' => __('Finish the setup', 'tuurio-id-passkey-login-sso-2fa'),
            'done_heading' => __('Setup complete', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'done_lead' => __('This website now signs in through %1$s. Below you see what still waits for you and where to do it. You find all of it again on the start page.', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_plugins' => __('Other plugins wait for your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_plugins_link' => __('To the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_accounts' => __('Accounts on this website besides yours', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'tile_accounts_switch' => __('Your users keep signing in as before and switch to %1$s step by step.', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_accounts_link' => __('To the connected accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_protection' => __('Precautions for your access done', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_protection_link' => __('Continue securing', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_protection_done' => __('Review the precautions', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number done, 2: The number of all.
            'tile_of' => __('%1$s of %2$s', 'tuurio-id-passkey-login-sso-2fa'),
            'to_start' => __('To the start page', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'second_admin_back' => __('This website now has another administrator account. Choose the second administrator for %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'second_admin_back_link' => __('Choose the second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            default => $part,
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
    /**
     * Returns the sentence that says how many other plugins need a decision (ANF-WP-217, ANF-WP-417).
     *
     * @param int $count How many need one; at least 1.
     *
     * @return string The text, translated; not escaped.
     */
    public static function other_plugins_open(int $count): string
    {
        // translators: 1: A number of plugins.
        return sprintf(_n('%1$d other plugin takes hold of the sign-in and needs your decision.', '%1$d other plugins take hold of the sign-in and need your decision.', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
    }
    /**
     * Returns a text of the plugin's pages: the sentence of the overall state (ANF-KERN-621).
     *
     * @param string $state The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_overall(string $state): string
    {
        return sprintf(
            /* translators: 1: The key of the overall state: ok, hint, error or not_checked. */
            __('Overall state of the checks: %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            $state
        );
    }
    /**
     * Returns a text of the plugin's pages: the time of a check.
     *
     * @param string $time The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function checked_at(string $time): string
    {
        return sprintf(
            /* translators: 1: A date and time in UTC. */
            __('Checked at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $time
        );
    }
    /**
     * Returns a text of the plugin's pages: the column of the check.
     *
     * @return string The text, translated; not escaped.
     */
    public static function check(): string
    {
        return __('Check', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the title of a check on the diagnosis page, instead of its identifier (ANF-KERN-621); the
     * identifier stays in the report for the support (ANF-KERN-624).
     *
     * A check of the core takes its title from the core ({@see CheckTitles}), a check of WordPress its
     * title here; a check without a title is "Check", so no identifier reaches the page.
     *
     * @param string $check   The identifier of the check.
     * @param string $service The name of the sign-in service.
     *
     * @return string The title, translated; not escaped.
     */
    public static function check_title(string $check, string $service): string
    {
        $core = CheckTitles::of($check);
        if (null !== $core) {
            return \TuurioId\WordPress\Admin\Html::say($core, $service);
        }
        return match ($check) {
            'WP-202' => __('Page caches', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-204' => __('Plugins with a sign-in form of their own', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-207' => __('Plugins with another way to sign in', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210' => __('Other plugins for signing in through a service', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210-SECOND' => __('Second step of another plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210-NOT-ASKED' => __('Second step that is not asked for', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211' => __('Known plugins that affect signing in', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-UNKNOWN' => __('Other plugins that may affect signing in', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-REGISTRATIONS' => __('Plugins with a registration of their own', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-MARKS' => __('Roles and taxonomies for users of other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-213' => __('No password for connected accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-213-OVERRIDDEN' => __('Password lock changed by another plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-214-SESSIONS-PAST' => __('Sign-ins past the sign-in service', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-304' => __('Secure connection (HTTPS)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-401' => __('Certificate checks of WordPress', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-401-CURL' => __('Calls with TLS 1.2 or later (cURL)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-402' => __('Security headers', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-403-HSTS' => __('HTTPS enforced by the browser (HSTS)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-403-PROXY' => __('Forwarding server (proxy)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-405' => __('Regular checks (cron)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-415-WORDPRESS' => __('Version of WordPress', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-415-WOOCOMMERCE' => __('Version of WooCommerce', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-501' => __('Templates of WooCommerce', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-502-SHOP' => __('New customers of the shop', 'tuurio-id-passkey-login-sso-2fa'),
            default => self::check(),
        };
    }
    /**
     * Returns a text of the plugin's pages: the summary of the details of a check.
     *
     * @return string The text, translated; not escaped.
     */
    public static function details(): string
    {
        return __('Measured values', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the source of a check.
     *
     * @param string $source The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function source(string $source): string
    {
        return sprintf(
            /* translators: 1: Where the values of a check come from. */
            __('Source: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $source
        );
    }
    /**
     * Returns a text of the plugin's pages: the test sign-in.
     *
     * @return string The text, translated; not escaped.
     */
    public static function test_sign_in(): string
    {
        return __('Test sign-in', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line before the first test sign-in (ANF-KERN-622).
     *
     * @param string $service The value of the placeholder.
     *
     * @return string The text, translated; not escaped.
     */
    public static function test_sign_in_none(string $service): string
    {
        return sprintf(
            /* translators: 1: The name of the sign-in service, for example Tuurio, or "the sign-in service". */
            __('No test sign-in yet. The test sign-in signs you in at %1$s afresh and checks every step.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
    /**
     * Returns a text of the plugin's pages: the button of the test e-mail.
     *
     * @return string The text, translated; not escaped.
     */
    public static function test_mail(): string
    {
        return __('Send test e-mail to me', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button of the report for the support.
     *
     * @return string The text, translated; not escaped.
     */
    public static function download_support(): string
    {
        return __('Download report for support', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button of the audit report (ANF-KERN-625).
     *
     * @return string The text, translated; not escaped.
     */
    public static function download_audit(): string
    {
        return __('Download audit report', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button of the handover overview (ANF-KERN-626).
     *
     * @return string The text, translated; not escaped.
     */
    public static function download_handover(): string
    {
        return __('Download handover overview', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the refusal of a form for an account without the capability of its page (ANF-WP-106).
     *
     * @return string The text, translated; not escaped.
     */
    public static function not_allowed(): string
    {
        return __('You are not allowed to do this.', 'tuurio-id-passkey-login-sso-2fa');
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
     * Returns a text of the box that gathers the plugin's notices on its own pages (ANF-WP-417,
     * ANF-KERN-612).
     *
     * @param string $part   `heading` for the heading with the number, or the kind of a notice:
     *                       `error`, `warning` or `info`, for the word before its sentence.
     * @param int    $number The number of notices, for the heading.
     *
     * @return string The text, translated; not escaped.
     */
    public static function attention(string $part, int $number = 0): string
    {
        return match ($part) {
            // translators: %d: The number of notices.
            'heading' => sprintf(__('Needs your attention (%d)', 'tuurio-id-passkey-login-sso-2fa'), $number),
            'error' => __('Error:', 'tuurio-id-passkey-login-sso-2fa'),
            'warning' => __('Warning:', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('Note:', 'tuurio-id-passkey-login-sso-2fa'),
        };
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
            'heading' => __('Protect your access: never lock yourself out', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'intro' => __('Your WordPress account is connected, and this website now depends on your %1$s account. These four precautions make sure you can always get back in.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'limit' => __('These are your confirmations. This website cannot verify your sign-in protection or recovery settings at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'all_done' => __('All four tasks are confirmed.', 'tuurio-id-passkey-login-sso-2fa'),
            'new_tab' => __('(opens in a new tab)', 'tuurio-id-passkey-login-sso-2fa'),
            'save' => __('I have done this', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'admin_link' => __('Sign-in requirements — for your %1$s administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'continue' => __('Continue to important limits', 'tuurio-id-passkey-login-sso-2fa'),
            default => $part,
        };
        return str_contains($text, '%1$s') ? sprintf($text, $service) : $text;
    }
    /**
     * Returns a text of the guided setup of a second administrator (ANF-KERN-426 (d)).
     *
     * @param string $part      The key of the text; any other key returns the notice for the chosen
     *                          person.
     * @param string ...$values The values of its placeholders.
     *
     * @return string The text, translated; not escaped.
     */
    public static function second_admin(string $part, string ...$values): string
    {
        $text = match ($part) {
            'heading' => __('Second administrator: step by step', 'tuurio-id-passkey-login-sso-2fa'),
            'lead' => __('A second person who can sign in as an administrator keeps this website reachable when you are unavailable. Three things have to be true. The plugin checks each of them itself; you do not confirm them.', 'tuurio-id-passkey-login-sso-2fa'),
            'step_chosen' => __('A person is chosen', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person, 2: Their e-mail address.
            'step_chosen_name' => __('Chosen: %1$s (%2$s)', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'step_linked' => __('Their account is connected to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'step_accepted' => __('They have accepted the role', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person, 2: The name of the sign-in service, for example Tuurio.
            'done' => __('Set up: %1$s is connected to %2$s and has accepted the role.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'lost_rights' => __('%1$s is no administrator of this website any more. Give the account the role in WordPress again, or choose another person.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person, 2: The name of the sign-in service, for example Tuurio.
            'lost_link' => __('%1$s is no longer connected to %2$s. The point stays open until %1$s signs in with %2$s again and a connected administrator connects the account in the waiting room.', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_room' => __('Open the waiting room', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'next_accept' => __('%1$s accepts the role on the page of their own account (Settings, Your access), signed in with that account. A notice in the administration leads them there.', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_hint' => __('Sign-ins wait in the waiting room. Connect the person there first; after that they appear here.', 'tuurio-id-passkey-login-sso-2fa'),
            'tab' => __('Second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'state_none' => __('No second administrator yet', 'tuurio-id-passkey-login-sso-2fa'),
            'state_pending' => __('Pending', 'tuurio-id-passkey-login-sso-2fa'),
            'state_active' => __('Active', 'tuurio-id-passkey-login-sso-2fa'),
            'set' => __('Set a second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'edit' => __('Edit', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'end_confirm' => __('Yes, end the role of %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'summary_none' => __('No second administrator is set up yet. First connect another administrator, then choose them on the page Second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'summary_pending' => __('%1$s is chosen as the second administrator; the setup is not finished yet.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'summary_active' => __('%1$s is the second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            'open_page' => __('Open the page Second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'change' => __('Choose another person', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person, 2: Date and time.
            'notice_sent' => __('%1$s was told by e-mail on %2$s, with the next steps.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person, 2: Date and time.
            'notice_failed' => __('The e-mail to %1$s could not be sent on %2$s. Check that the website can send e-mail (Diagnosis, test e-mail), then send it again.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the chosen person.
            'notice_none' => __('%1$s has not been told by e-mail yet.', 'tuurio-id-passkey-login-sso-2fa'),
            'notice_send' => __('Send the e-mail', 'tuurio-id-passkey-login-sso-2fa'),
            'notice_again' => __('Send the e-mail again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Date and time.
            'notice_wait' => __('You can send the e-mail again from %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'notice_limit' => __('The e-mail was sent again three times today. You can send it again tomorrow.', 'tuurio-id-passkey-login-sso-2fa'),
            'way_existing' => __('Choose a connected administrator', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'none' => __('Nobody can be chosen yet. Only another administrator whose account is already connected to %1$s can become the second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'none_way' => __('How a person gets there: give them the role Administrator in WordPress. They then sign in on the login page of this website with %1$s, with the same e-mail address as in their account here; with another address the sign-in counts as a new person. Their sign-in waits in the waiting room, where a connected administrator connects it. After that they appear here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'none_way_network' => __('How a person gets there: make them a Super Admin of the network in WordPress. They then sign in on the login page of this website with %1$s, with the same e-mail address as in their account here; with another address the sign-in counts as a new person. Their sign-in waits in the waiting room, where a connected administrator connects it. After that they appear here.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'readonly' => __('Only an administrator whose own account is connected to %1$s can choose, notify or end the second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            'readonly_own' => __('You are the chosen person. You accept or give back the role on the page of your own account.', 'tuurio-id-passkey-login-sso-2fa'),
            'select' => __('Administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'choose' => __('Choose this person', 'tuurio-id-passkey-login-sso-2fa'),
            'rights_note' => __('This plugin gives nobody rights and creates no account here. Roles are given only in WordPress.', 'tuurio-id-passkey-login-sso-2fa'),
            'accept_heading' => __('You were chosen as the second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            'accept_text' => __('Another administrator named you as the second administrator of this website. If they are unavailable, you keep the website reachable: you decide about waiting sign-ins and approvals, and you get the same warnings by e-mail.', 'tuurio-id-passkey-login-sso-2fa'),
            'accept_confirm' => __('I accept the role of second administrator of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            'accept_button' => __('Accept the role', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the administrator who chose, 2: Date and time.
            'chosen_by' => __('Chosen by %1$s on %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'end_text' => __('Ending the role leaves this website without a second administrator. The account and its rights stay as they are; the person is told by e-mail.', 'tuurio-id-passkey-login-sso-2fa'),
            'end_button' => __('End the role', 'tuurio-id-passkey-login-sso-2fa'),
            'own_heading' => __('You are the second administrator', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: Date and time.
            'own_accepted' => __('You accepted the role on %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio, 2: The e-mail address of your account here.
            'own_next' => __('Next step: sign out and sign in on the login page with %1$s. Use the same e-mail address at %1$s as in your account here (%2$s); with another address the sign-in counts as a new person. An administrator then connects your account in the waiting room.', 'tuurio-id-passkey-login-sso-2fa'),
            'give_back_text' => __('If you do not want the role, give it back. Your account and its rights stay as they are; the administrator who chose you is told by e-mail.', 'tuurio-id-passkey-login-sso-2fa'),
            'give_back_button' => __('Give back the role', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('You were chosen as the second administrator of this website. Please accept the role.', 'tuurio-id-passkey-login-sso-2fa'),
        };
        // A date at the end of a sentence may end with a full stop of its own ("9:15 a.m."); the
        // sentence then keeps one.
        return array() === $values ? $text : (string) preg_replace('/\.\.$/', '.', vsprintf($text, $values));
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
                'title' => __('Protect your sign-in at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If someone steals your password', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('You: add a passkey to your %1$s account. Your %1$s administrator: require passkeys for the tenant, enable passkey-only sign-in, or require two-factor authentication for your role.', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'button' => __('Add a passkey at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'tick' => __('Done when a passkey and a sign-in requirement are set up at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
                'confirmed' => __('Confirmed: passkey and sign-in requirement set up.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'recovery' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Set up recovery at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If you lose your device', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('Save a recovery code somewhere safe and add a second email address to your %1$s account. If your account there allows password sign-in, %1$s’s “Forgot password” is another recovery option.', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'button' => __('Set up recovery at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
                'tick' => __('Done when you have saved a recovery code and added a second email address.', 'tuurio-id-passkey-login-sso-2fa'),
                'confirmed' => __('Confirmed: recovery code saved and second email address added.', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'emergency_access' => array('title' => __('Know how to use emergency access', 'tuurio-id-passkey-login-sso-2fa'), 'case' => __('If signing in does not work at all', 'tuurio-id-passkey-login-sso-2fa'), 'how' => __('Read the guide and identify who can access this website’s server: you, your hosting provider or your agency.', 'tuurio-id-passkey-login-sso-2fa'), 'button' => __('Read the emergency access guide', 'tuurio-id-passkey-login-sso-2fa'), 'tick' => __('Done when you have read the guide and know who has server access.', 'tuurio-id-passkey-login-sso-2fa'), 'confirmed' => __('Confirmed: emergency access guide read and server access clarified.', 'tuurio-id-passkey-login-sso-2fa')),
            'second_admin' => array(
                'title' => __('Arrange a second administrator', 'tuurio-id-passkey-login-sso-2fa'),
                'case' => __('If you are unavailable', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'how' => __('Choose another trusted person. They connect their own account to %1$s and accept the role. The plugin leads you through it step by step.', 'tuurio-id-passkey-login-sso-2fa'),
                'button' => __('Set up the second administrator', 'tuurio-id-passkey-login-sso-2fa'),
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'tick' => __('Done when the person is connected to %1$s and has accepted the role. The plugin checks this itself.', 'tuurio-id-passkey-login-sso-2fa'),
                'confirmed' => __('Set up: a second administrator is connected and has accepted the role.', 'tuurio-id-passkey-login-sso-2fa'),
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
     * sign or a colour (ANF-KERN-612, Tuurio-ID-Gestaltung, component "steps").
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
            'title' => __('%1$s – Dashboard', 'tuurio-id-passkey-login-sso-2fa'),
            'word_runs' => __('Running', 'tuurio-id-passkey-login-sso-2fa'),
            'word_limited' => __('Limited', 'tuurio-id-passkey-login-sso-2fa'),
            'word_stopped' => __('Stopped', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'runs' => __('The sign-in through %1$s is running.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'limited' => __('The sign-in through %1$s is running with limits.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'stopped' => __('The sign-in through %1$s is not running.', 'tuurio-id-passkey-login-sso-2fa'),
            'affected' => __('Affected:', 'tuurio-id-passkey-login-sso-2fa'),
            'next' => __('Next step:', 'tuurio-id-passkey-login-sso-2fa'),
            'reason_runs' => __('Every check of the diagnosis is in order.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_nothing' => __('There is nothing to do.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_todo' => __('Work through the list “To do” below.', 'tuurio-id-passkey-login-sso-2fa'),
            'next_diagnosis' => __('Open the diagnosis. It shows every check and what to do about it.', 'tuurio-id-passkey-login-sso-2fa'),
            'open_diagnosis' => __('Open the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
            'todo' => __('To do', 'tuurio-id-passkey-login-sso-2fa'),
            'nothing_open' => __('Nothing is open. Nobody is waiting, and no decision or task is due.', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting' => __('People waiting for your approval', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_text' => __('They signed in but were not let in automatically. Decide who gets access.', 'tuurio-id-passkey-login-sso-2fa'),
            'waiting_button' => __('Open the waiting room', 'tuurio-id-passkey-login-sso-2fa'),
            'approvals' => __('Four-eyes requests waiting for a decision', 'tuurio-id-passkey-login-sso-2fa'),
            'approvals_text' => __('A critical change needs the approval of a second person with administrator rights.', 'tuurio-id-passkey-login-sso-2fa'),
            'approvals_button' => __('Open the requests', 'tuurio-id-passkey-login-sso-2fa'),
            'extensions' => __('Other plugins that need your decision', 'tuurio-id-passkey-login-sso-2fa'),
            'extensions_text' => __('They take hold of the sign-in. Decide for each one how to go on.', 'tuurio-id-passkey-login-sso-2fa'),
            'extensions_button' => __('Open the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'hardening' => __('Open tasks that protect your access', 'tuurio-id-passkey-login-sso-2fa'),
            'hardening_text' => __('They keep you from being locked out of this website.', 'tuurio-id-passkey-login-sso-2fa'),
            'hardening_button' => __('Open “Your access”', 'tuurio-id-passkey-login-sso-2fa'),
            'events' => __('Latest events', 'tuurio-id-passkey-login-sso-2fa'),
            'events_lead' => __('The last ten entries of the log, the newest first. All times are in UTC.', 'tuurio-id-passkey-login-sso-2fa'),
            'open_log' => __('Open the log', 'tuurio-id-passkey-login-sso-2fa'),
            'help' => __('Help', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'help_status' => __('Status of %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'help_status_text' => __('Shows whether %1$s has a disruption or announced maintenance.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_support' => __('Support', 'tuurio-id-passkey-login-sso-2fa'),
            'help_support_text' => __('Write to this address if the diagnosis does not help you on.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report' => __('Report for support', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report_text' => __('Download it in the diagnosis and attach it to your message. It contains no secrets and no personal data.', 'tuurio-id-passkey-login-sso-2fa'),
            'help_report_link' => __('To the downloads of the diagnosis', 'tuurio-id-passkey-login-sso-2fa'),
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
            'sign_in.completed' => __('%1$s signed in through %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in.refused' => __('A sign-in through %2$s was refused.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in.failed' => __('A sign-in through %2$s failed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in.not_linked' => __('Someone signed in through %2$s whose account here is not connected yet.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'link.created' => __('The account of %1$s was connected to %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'link.removed' => __('The account of %1$s was disconnected from %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'link.refused' => __('An account could not be connected.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'account.created' => __('A new account was created for %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'account.locked' => __('The account of %1$s was locked.', 'tuurio-id-passkey-login-sso-2fa'),
            'account.deleted' => __('An account was deleted; its connection was removed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'emergency_access.used' => __('%1$s signed in through the emergency access.', 'tuurio-id-passkey-login-sso-2fa'),
            'emergency_access.failed' => __('An attempt to use the emergency access failed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'settings.changed' => __('%1$s changed a setting.', 'tuurio-id-passkey-login-sso-2fa'),
            'extension_notices.reported' => __('Another plugin that takes hold of the sign-in became active.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'extension_notices.decided' => __('%1$s decided how to go on with another plugin.', 'tuurio-id-passkey-login-sso-2fa'),
            'extension_version.changed' => __('Another plugin that takes hold of the sign-in was updated.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'second_administrator.chosen' => __('%1$s chose a second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'second_administrator.accepted' => __('%1$s accepted the role of second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'second_administrator.ended' => __('%1$s ended the role of the second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person.
            'second_administrator.returned' => __('%1$s gave back the role of second administrator.', 'tuurio-id-passkey-login-sso-2fa'),
            'four_eyes.lapsed' => __('A four-eyes request lapsed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'incident.found' => __('A disruption was found that stops every sign-in through %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'incident.resolved' => __('The disruption has ended.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in_block.reported' => __('The sign-in through %2$s is blocked; the administrators were informed.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'sign_in_block.ended' => __('The sign-in through %2$s is no longer blocked.', 'tuurio-id-passkey-login-sso-2fa'),
            'administrator_mail.failed' => __('An e-mail to an administrator could not be sent.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'setup.consent_given' => __('The setup was allowed to contact %2$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'setup.access_data_stored' => __('The access data for %2$s were saved.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the person, 2: The name of the sign-in service, for example Tuurio.
            'setup.check_passed' => __('The connection to %2$s was checked and works.', 'tuurio-id-passkey-login-sso-2fa'),
            'lifecycle.activated' => __('The plugin was switched on.', 'tuurio-id-passkey-login-sso-2fa'),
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

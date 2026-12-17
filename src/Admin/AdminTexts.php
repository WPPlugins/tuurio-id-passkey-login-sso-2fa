<?php

/**
 * The texts of the menu of the plugin and of the waiting room on the page "Accounts and approvals".
 *
 * Use cases UC-01 to UC-03, UC-05 to UC-08, UC-20 to UC-22 and UC-25. Requirements ANF-WP-416 and
 * ANF-KERN-613 (every text through the translation of WordPress, a note for translators before every
 * text with a placeholder; the German translation lies in `translations/de/admin.json`), ANF-WP-410 (4)
 * (no language files in the package), ANF-WP-417 (no advertising) and ANF-WP-516 (b) (the counters
 * of the menu). The texts of the other pages lie in the other classes `*Texts` of this folder.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it; texts every system shares come from the core ({@see \TuurioId\WordPress\Texts}).
 */
final class AdminTexts
{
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
     * Returns a text of the menu: what a counter counts, for screen readers, which do not read the
     * bare number (ANF-WP-516 (b)).
     *
     * @param string $what  What is counted: `waiting` for people in the waiting room, `requests` for
     *                      open four-eyes requests, `decisions` for other plugins that need a decision,
     *                      `sum` for everything behind the menu of the plugin.
     * @param int    $count The number, at least 1.
     *
     * @return string The text with the number, translated; not escaped.
     *
     * @throws \InvalidArgumentException If nothing of that name is counted.
     */
    public static function menu_count(string $what, int $count): string
    {
        $number = number_format_i18n($count);
        return match ($what) {
            // translators: 1: The number of people.
            'waiting' => sprintf(_n('%1$s login is awaiting approval', '%1$s logins are awaiting approval', $count, 'tuurio-id-passkey-login-sso-2fa'), $number),
            // translators: 1: The number of requests.
            'requests' => sprintf(_n('%1$s request needs another administrator\'s approval', '%1$s requests need another administrator\'s approval', $count, 'tuurio-id-passkey-login-sso-2fa'), $number),
            // translators: 1: The number of plugins.
            'decisions' => sprintf(_n('%1$s plugin needs a decision', '%1$s plugins need a decision', $count, 'tuurio-id-passkey-login-sso-2fa'), $number),
            // translators: 1: The number of open items.
            'sum' => sprintf(_n('%1$s item is open', '%1$s items are open', $count, 'tuurio-id-passkey-login-sso-2fa'), $number),
            default => throw new \InvalidArgumentException('No counter of the menu counts this'),
        };
    }
    /**
     * Returns a text of the plugin's pages: the title of the waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_title(): string
    {
        return __('Logins awaiting approval', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_menu(): string
    {
        return __('Login approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the overview of linked accounts (UC-21, UC-22).
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_title(): string
    {
        return __('Linked accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the overview of linked accounts.
     *
     * @return string The text, translated; not escaped.
     */
    public static function links_menu(): string
    {
        return __('Linked accounts', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains the waiting room (UC-20).
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_intro(): string
    {
        return __('These users can log in only after you approve them. Decide on each entry, or reject several at once.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line of an empty waiting room.
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_empty(): string
    {
        return __('No logins are awaiting approval.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line for an account that may decide nothing (ANF-KERN-140).
     *
     * @return string The text, translated; not escaped.
     */
    public static function waiting_not_responsible(): string
    {
        return __('You do not manage logins awaiting approval for any site in this network.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the form that rejects several entries (UC-20 F5).
     *
     * @return string The text, translated; not escaped.
     */
    public static function reject_many_heading(): string
    {
        return __('Reject several logins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that rejects the chosen entries.
     *
     * @return string The text, translated; not escaped.
     */
    public static function reject_chosen(): string
    {
        return __('Reject selected logins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the heading of the remembered refusals (ANF-KERN-115).
     *
     * @return string The text, translated; not escaped.
     */
    public static function refusals_heading(): string
    {
        return __('Rejected logins', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the column of the time of a refusal.
     *
     * @return string The text, translated; not escaped.
     */
    public static function refused_at(): string
    {
        return __('Rejected on', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that takes a refusal back.
     *
     * @return string The text, translated; not escaped.
     */
    public static function revoke_refusal(): string
    {
        return __('Undo rejection', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('No email address', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Login requested on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Logo in emails', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('The logo must be a PNG or JPEG image of up to 100 KB, so this image can\'t be used. Your previous choice is unchanged.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: where the logo comes from (ANF-KERN-616).
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_hint(): string
    {
        return __('The list shows PNG and JPEG images up to 100 KB from the media library. Choose or upload one with the button or under Media, then save.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: how an account that is not a member of a site of the
     * network is let in (ANF-KERN-139).
     *
     * @return string The text, translated; not escaped.
     */
    public static function not_member_way(): string
    {
        return __('Add the account to this site as an existing user. The user can then log in on their next attempt.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to add an existing account to a site of the network
     * (ANF-KERN-139).
     *
     * @return string The text, translated; not escaped.
     */
    public static function not_member_link(): string
    {
        return __('Add an existing user to this site', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: where the logo of another site of a network comes from
     * (ANF-KERN-616, ANF-WP-112).
     *
     * @return string The text, translated; not escaped.
     */
    public static function logo_hint_other_site(): string
    {
        return __('The list shows PNG and JPEG images up to 100 KB from this site\'s media library. Upload a new one there under Media, then select it here.', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Another administrator must approve the decision on this login by %1$s. Nothing has changed yet.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Access to the admin area', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the note at an account that is linked already.
     *
     * @return string The text, translated; not escaped.
     */
    public static function already_linked(): string
    {
        return __('already linked', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Link to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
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
}

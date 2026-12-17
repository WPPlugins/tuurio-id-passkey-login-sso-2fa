<?php

/**
 * The texts of the linked accounts and of the four-eyes requests on the page "Accounts and
 * approvals".
 *
 * Use cases UC-02, UC-05 to UC-08 and UC-25. Requirements ANF-WP-416 and ANF-KERN-613 (every text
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
final class LinksTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
            __('This list shows all accounts on this site linked to %1$s. For each, you\'ll see the current email address, its status and the last login.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('No accounts are linked yet.', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Email address at %1$s', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Email address status', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of an address without a finding.
     *
     * @return string The text, translated; not escaped.
     */
    public static function address_ok(): string
    {
        return __('OK', 'tuurio-id-passkey-login-sso-2fa');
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
            __('New address awaiting confirmation: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Unlink account', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Unlink the account for %1$s?', 'tuurio-id-passkey-login-sso-2fa'),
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
            __('Before the change is made, you need to log in again at %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Confirm the stored email address', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('Account links without a matching account', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence that explains orphaned links.
     *
     * @return string The text, translated; not escaped.
     */
    public static function orphans_intro(): string
    {
        return __('These account links refer to accounts that no longer exist on this website. Review the links before removing them.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the button that removes an orphaned link.
     *
     * @return string The text, translated; not escaped.
     */
    public static function remove_orphan(): string
    {
        return __('Remove this account link', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the title of the page of the four-eyes requests.
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_title(): string
    {
        return __('Two-person approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the four-eyes requests.
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_menu(): string
    {
        return __('Two-person approvals', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence at the top of the tab of the four-eyes
     * requests that says what the tab is for, as the tab of the waiting room does (ANF-KERN-423).
     *
     * @return string The text, translated; not escaped.
     */
    public static function approvals_intro(): string
    {
        return __('With two-person approval, critical changes need another administrator\'s approval. Approve or reject requests here or withdraw your own.', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('Requested on', 'tuurio-id-passkey-login-sso-2fa');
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
}

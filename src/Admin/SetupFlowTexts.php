<?php

/**
 * The texts of the steps of the setup: the review of the other plugins, the sender and the steps
 * themselves.
 *
 * Use cases UC-01 and UC-03. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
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
final class SetupFlowTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
            'heading' => __('First, check your other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'lead' => __('Before you connect to %1$s, read how each of these active plugins affects login. Nothing has been connected or sent yet.', 'tuurio-id-passkey-login-sso-2fa'),
            'column_plugin' => __('Plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'column_state' => __('Status', 'tuurio-id-passkey-login-sso-2fa'),
            'column_meaning' => __('What it means and what to do', 'tuurio-id-passkey-login-sso-2fa'),
            'state_prevents' => __('Must be switched off first', 'tuurio-id-passkey-login-sso-2fa'),
            'state_needs-decision' => __('Conflict found, please decide', 'tuurio-id-passkey-login-sso-2fa'),
            'state_compatible' => __('Tested, nothing to do', 'tuurio-id-passkey-login-sso-2fa'),
            'prevented' => __('To start the setup, deactivate each plugin marked "Must be switched off first" or turn off its two-factor authentication (2FA), then check again. Nothing you entered is lost.', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins' => __('Go to the WordPress Plugins page', 'tuurio-id-passkey-login-sso-2fa'),
            'again' => __('Check again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'warning' => __('Untested plugins may block %1$s login or let users bypass it unnoticed. It\'s safest to deactivate them first, but if you don\'t, check "Other plugins" after setup and fix conflicts.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'confirm' => __('Yes, set up %1$s with these plugins on', 'tuurio-id-passkey-login-sso-2fa'),
            'continue' => __('Start the setup anyway', 'tuurio-id-passkey-login-sso-2fa'),
            'cancel' => __('Do not set up now', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            default => __('Nothing is connected and nothing is sent to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
        };
        return array() === $values ? $text : vsprintf($text, $values);
    }
    /**
     * Returns the sentence of the step on the sender details in a network: the entry applies to every
     * site (ANF-KERN-742 (e), ANF-WP-422 (5)).
     *
     * @return string The sentence.
     */
    public static function sender_all_sites(): string
    {
        return __('These details apply to all sites in this network. You can change them for individual sites later in the settings.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the text of the open item on the sender details in a network (ANF-KERN-742 (e), ANF-WP-422 (2)).
     *
     * @return string The text.
     */
    public static function sender_open_sites(): string
    {
        return __('On these sites, your emails show only the website\'s name and address as the sender.', 'tuurio-id-passkey-login-sso-2fa');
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
            'bar_sender' => __('Sender', 'tuurio-id-passkey-login-sso-2fa'),
            'bar_done' => __('Finished', 'tuurio-id-passkey-login-sso-2fa'),
            'review_glance' => __('At a glance', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number of plugins.
            'review_compatible_more' => __('See plugins tested with Tuurio ID (%1$s)', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_heading' => __('What happens next', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_lead' => __('The button opens %1$s in a new tab. This page stays open, and setup continues automatically.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_1_title' => __('Log in or register.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_1' => __('If you already have an account at %1$s, log in. Otherwise, create one there and accept the terms of use.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_2_title' => __('One time only: create your area in %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_2' => __('Enter your organization\'s name. %1$s gives it a private area (tenant) with its own address, invisible to other %1$s customers.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_3_title' => __('Approve this website.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_3' => __('The page shows your organization, this website and WordPress. If the website is correct, approve it or ask someone with permission to do so.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_4_title' => __('Come back to this tab.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'explain_4' => __('As soon as the approval arrives, the setup continues here. You can then close the %1$s tab.', 'tuurio-id-passkey-login-sso-2fa'),
            'explain_note' => __('This website saves the new connection settings only after approval. If something goes wrong, you can start again or connect manually.', 'tuurio-id-passkey-login-sso-2fa'),
            'stuck' => __('Need help?', 'tuurio-id-passkey-login-sso-2fa'),
            'own_linked' => __('Your account is linked. Next, review your setup and complete it.', 'tuurio-id-passkey-login-sso-2fa'),
            'own_linked_sender' => __('Your account is linked. Next, choose who your emails come from.', 'tuurio-id-passkey-login-sso-2fa'),
            'to_sender' => __('Next: the sender of your emails', 'tuurio-id-passkey-login-sso-2fa'),
            'to_last' => __('Next: check and complete the setup', 'tuurio-id-passkey-login-sso-2fa'),
            'last_heading' => __('Check and complete the setup', 'tuurio-id-passkey-login-sso-2fa'),
            'check_heading' => __('Quick check', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'check_connection_ok' => __('This website is connected to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'check_connection_not_checked' => __('The connection to %1$s could not be checked.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'check_connection_open' => __('There is a problem with the connection to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            'check_again' => __('Check again', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'check_account_ok' => __('Your account is linked to %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'check_account_open' => __('Your account is not linked to %1$s yet.', 'tuurio-id-passkey-login-sso-2fa'),
            'check_account_link' => __('Link your account', 'tuurio-id-passkey-login-sso-2fa'),
            'check_plugins_ok' => __('No other plugin blocks login with Tuurio ID.', 'tuurio-id-passkey-login-sso-2fa'),
            'check_plugins_open' => __('Another plugin blocks login with Tuurio ID.', 'tuurio-id-passkey-login-sso-2fa'),
            'check_all_good' => __('Everything important is set up.', 'tuurio-id-passkey-login-sso-2fa'),
            'list_heading' => __('What you can still do', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: A number of accounts.
            'list_accounts' => __('Other accounts on this website: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the plugin, Tuurio ID.
            'last_later' => __('You can come back to these items later. They stay on the %1$s dashboard until you complete them.', 'tuurio-id-passkey-login-sso-2fa'),
            'last_later_link' => __('Go to the start page', 'tuurio-id-passkey-login-sso-2fa'),
            'complete' => __('Complete setup', 'tuurio-id-passkey-login-sso-2fa'),
            'missing_heading' => __('To complete the setup, finish these steps first.', 'tuurio-id-passkey-login-sso-2fa'),
            'missing_review' => __('Resolve plugin conflicts blocking login', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'missing_connection' => __('Connect this website to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'missing_own_account' => __('Link your own account to %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            'missing_sender' => __('Set up the sender of your emails', 'tuurio-id-passkey-login-sso-2fa'),
            'done_settings_link' => __('Open the Tuurio ID configuration', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins_none_open' => __('No other plugin is waiting for your decision.', 'tuurio-id-passkey-login-sso-2fa'),
            'done_heading' => __('Setup complete', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'done_lead' => __('Users can now log in to this website with %1$s. This page summarizes your settings, and remaining tasks appear on the Tuurio ID dashboard.', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_plugins_link' => __('Go to the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            'tile_accounts_switch' => __('When switching to %1$s, eligible unlinked accounts can use WordPress passwords if enabled. They need a verified email and no pending link.', 'tuurio-id-passkey-login-sso-2fa'),
            'tile_accounts_link' => __('Go to linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'to_start' => __('Go to the dashboard', 'tuurio-id-passkey-login-sso-2fa'),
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
        return sprintf(_n('%1$d other plugin affects login and needs your decision.', '%1$d other plugins affect login and need your decision.', $count, 'tuurio-id-passkey-login-sso-2fa'), $count);
    }
}

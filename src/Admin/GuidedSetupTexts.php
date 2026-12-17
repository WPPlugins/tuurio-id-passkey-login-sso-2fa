<?php

/**
 * The texts of the guided setup and of the access data: the client secret, the own account and the
 * waiting for Tuurio.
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
final class GuidedSetupTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
        return __('If needed, create a client secret in "Clients" on the Tuurio ID admin dashboard. Enter it in Tuurio ID → Settings → Tuurio ID configuration.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the link to the clients of the tenant's administration at
     * Tuurio, with the address Tuurio named in the guided setup (ANF-KERN-505).
     *
     * @return string The text, translated; not escaped.
     */
    public static function open_clients(): string
    {
        return __('Open clients in Tuurio ID', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the one sentence on the client secret (ANF-KERN-431,
     * ANF-KERN-505); no action is needed for it to finish.
     *
     * @return string The text, translated; not escaped.
     */
    public static function secret_done(): string
    {
        return __('For security, the client secret stays hidden. To replace it, create a new one under "Clients" on the Tuurio ID admin dashboard. Then enter it under Tuurio ID → Settings → Tuurio ID configuration.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the link to the tenant's administration at Tuurio.
     *
     * @return string The text, translated; not escaped.
     */
    public static function open_tuurio_administration(): string
    {
        return __('Open the Tuurio ID admin dashboard', 'tuurio-id-passkey-login-sso-2fa');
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
        return sprintf(__('Log in to %1$s with the account to link to your WordPress account. If another is logged in, %1$s asks you to log in again.', 'tuurio-id-passkey-login-sso-2fa'), $service);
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
        return sprintf(__('Login to %1$s started at %2$s and must be completed by %3$s. If you do not come back to this page by then, start again.', 'tuurio-id-passkey-login-sso-2fa'), $service, $started, $until);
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
        return sprintf(__('The last login to %1$s was not completed by %2$s, so nothing was linked. Please start again.', 'tuurio-id-passkey-login-sso-2fa'), $service, $until);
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
        return sprintf(__('The website is connected. Now link your WordPress account to your account at %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $service);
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
        return __('Please approve now because less than two minutes remain. If time runs out, you can start again without losing anything.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the guided setup: shown when the page stopped asking by itself after three
     * failed requests in a row (ANF-KERN-501).
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_stalled(): string
    {
        return __('The automatic check failed several times. Choose "Check approval now" to continue.', 'tuurio-id-passkey-login-sso-2fa');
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
        return sprintf(__('Approve this website in %1$s', 'tuurio-id-passkey-login-sso-2fa'), $service);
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
        return sprintf(__('The website is approved. You can close the %1$s tab now.', 'tuurio-id-passkey-login-sso-2fa'), $service);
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
        return sprintf(__('Setup code: started %1$s, code %2$s', 'tuurio-id-passkey-login-sso-2fa'), $time, $code);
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
        return sprintf(__('If a %1$s page doesn\'t show this code or asks for your WordPress password, enter nothing. Close it and restart the setup from the menu.', 'tuurio-id-passkey-login-sso-2fa'), $service);
    }
    /**
     * Returns a text of the guided setup: the page asks Tuurio by itself, shown only where the script
     * runs.
     *
     * @return string The text, translated; not escaped.
     */
    public static function guided_asks_by_itself(): string
    {
        return __('Approval is still pending. This page checks for approval automatically and continues as soon as it\'s granted.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns the further fields of the client at Tuurio for the setup by hand, beside the addresses
     * (ANF-KERN-602 (2)).
     *
     * @return list<string> The heading first, then one line per field; translated, not escaped.
     */
    public static function manual_client_fields(): array
    {
        return array(__('Also set these options in Tuurio ID:', 'tuurio-id-passkey-login-sso-2fa'), __('Type of application: Web application', 'tuurio-id-passkey-login-sso-2fa'), __('Permissions: openid, email and profile (for the name). Switch off offline_access.', 'tuurio-id-passkey-login-sso-2fa'), __('"Require session-specific logout (sid)": on', 'tuurio-id-passkey-login-sso-2fa'));
    }
}

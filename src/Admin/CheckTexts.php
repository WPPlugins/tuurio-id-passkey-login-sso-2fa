<?php

/**
 * The texts of the checks of the diagnosis, its tests and its downloads.
 *
 * Use cases UC-20 and UC-21. Requirements ANF-WP-416 and ANF-KERN-613 (every text through the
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
use TuurioId\Core\Diagnostics\Api\CheckTitles;
use TuurioId\WordPress\OtherPlugins\EntryTexts;
/**
 * Holds one method per text, each a whole sentence written out in its translation call, so that the
 * tools of WordPress find it; the titles of the core's checks come from the core.
 */
final class CheckTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the sentence of the overall state with the number of checks
     * per result (ANF-KERN-621).
     *
     * @param string $state     The overall state in words.
     * @param int    $errors    The number of checks with an error.
     * @param int    $hints     The number of checks with a hint.
     * @param int    $unchecked The number of checks that could not run.
     * @param int    $ok        The number of checks in order.
     *
     * @return string The text, translated; not escaped.
     */
    public static function diagnosis_overall(string $state, int $errors, int $hints, int $unchecked, int $ok): string
    {
        return sprintf(
            /* translators: 1: The overall state in words. 2: Number of checks with an error. 3: Number with a hint. 4: Number that could not run. 5: Number in order. */
            __('Passed (%5$s) · Notices (%3$s) · Errors (%2$s) · Not checked (%4$s) · Overall: %1$s', 'tuurio-id-passkey-login-sso-2fa'),
            $state,
            number_format_i18n($errors),
            number_format_i18n($hints),
            number_format_i18n($unchecked),
            number_format_i18n($ok)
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
            __('Checked on %1$s', 'tuurio-id-passkey-login-sso-2fa'),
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
        $entry = EntryTexts::check_title($check);
        if (null !== $entry) {
            return $entry;
        }
        return match ($check) {
            'WP-202' => __('Page caches', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-204' => __('Plugins with their own login form', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-207' => __('Plugins allowing login without Tuurio ID', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210' => __('Plugin conflicts with third-party login', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210-SECOND' => __('2FA from another plugin', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-210-NOT-ASKED' => __('2FA conflicting with Tuurio ID login', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211' => __('Known plugins that affect login', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-UNKNOWN' => __('Other plugins that may affect login', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-REGISTRATIONS' => __('Plugins with their own signup process', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-211-MARKS' => __('Roles and user groups from other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-213' => __('No password login for linked accounts', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-213-OVERRIDDEN' => __('A plugin bypassed a password login block', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-214-SESSIONS-PAST' => __('Logins without Tuurio ID', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-112' => __('One network of sites', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-301' => __('Login session storage', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-304' => __('Secure connection (HTTPS)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-401' => __('WordPress certificate checks', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-401-CURL' => __('Connections with TLS 1.2 or later (cURL)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-402' => __('Security headers', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-403-HSTS' => __('HTTPS enforced by the browser (HSTS)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-403-PROXY' => __('Proxy server', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-405' => __('Regular checks (cron)', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-413-TEMPLATE' => __('Theme page template', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-415-WORDPRESS' => __('WordPress version', 'tuurio-id-passkey-login-sso-2fa'),
            'WP-502-SHOP' => __('New shop customers', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Details', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('Test login', 'tuurio-id-passkey-login-sso-2fa');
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
            __('There are no test results yet. Select "Test login" and log in to %1$s again so the plugin can check each step.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return __('Send me a test email', 'tuurio-id-passkey-login-sso-2fa');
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
        return __('Download the handover summary', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the refusal of a form for an account without the capability of its page (ANF-WP-106).
     *
     * @return string The text, translated; not escaped.
     */
    public static function not_allowed(): string
    {
        return __('Sorry, you are not allowed to do that.', 'tuurio-id-passkey-login-sso-2fa');
    }
}

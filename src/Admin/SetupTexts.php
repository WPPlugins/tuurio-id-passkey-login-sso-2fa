<?php

/**
 * The texts of the setup: the guided way and its last step.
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
final class SetupTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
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
            $open > 0 ? __('Users can now log in here with %1$s. You have one step left.', 'tuurio-id-passkey-login-sso-2fa') : __('Users can now log in here with %1$s.', 'tuurio-id-passkey-login-sso-2fa'),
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
        return 'heading' === $part ? __('Next: keep your account secure', 'tuurio-id-passkey-login-sso-2fa') : __('These four steps help you keep access to your account.', 'tuurio-id-passkey-login-sso-2fa');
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
        return sprintf(__('Tenant domain %1$s · Client ID %2$s', 'tuurio-id-passkey-login-sso-2fa'), $tenant, $client);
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
            return sprintf(__('Your account is not linked to %1$s yet.', 'tuurio-id-passkey-login-sso-2fa'), $service);
        }
        /* translators: 1: The name of the account, 2: The name of the sign-in service, for example Tuurio. */
        return sprintf(__('%1$s is linked to %2$s.', 'tuurio-id-passkey-login-sso-2fa'), $name, $service);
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
            return __('New accounts normally require administrator approval. Individual registration forms may allow automatic approval.', 'tuurio-id-passkey-login-sso-2fa');
        }
        /* translators: 1: The name of a role, for example Subscriber. */
        return sprintf(__('Created automatically at first login, with the role %1$s.', 'tuurio-id-passkey-login-sso-2fa'), $role);
    }
    /**
     * Returns a text of the end of the setup: the way back to the administration.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_dashboard(): string
    {
        return __('Go to the WordPress dashboard', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the end of the setup: the way back to the open tasks of the checklist.
     *
     * @return string The text, translated; not escaped.
     */
    public static function done_continue_protection(): string
    {
        return __('Continue with the security checklist', 'tuurio-id-passkey-login-sso-2fa');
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
            __('Everyone logs in with %1$s. Login with a WordPress password is turned off.', 'tuurio-id-passkey-login-sso-2fa'),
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
            __('Linked accounts log in with %1$s. Accounts that are not linked yet can still log in with their WordPress password.', 'tuurio-id-passkey-login-sso-2fa'),
            $service
        );
    }
}

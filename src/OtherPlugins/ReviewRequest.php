<?php

/**
 * The link "Ask Tuurio to check it": an e-mail the administrator sends from their own mail program.
 *
 * Use cases UC-03 and UC-WP-002. Requirement ANF-WP-218 (for every plugin in the list a link that opens
 * the mail program of the administrator with the support address of the plugin (ANF-KERN-711), a fixed
 * subject and a prepared text with name, identifier and version of the plugin, the tested version, the
 * marks of the detection, the versions of WordPress, PHP and Tuurio ID and the tenant domain; no data of
 * people, no secrets, no list of the other plugins; the plugin itself sends nothing).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Plugin;
/**
 * Builds the `mailto:` address of the link for one detected plugin.
 *
 * Nothing leaves the website through this class: it only writes an address that the browser hands to
 * the mail program, where the administrator reads, changes or discards the text.
 *
 * Example: `echo esc_url( ReviewRequest::address( $id, $plugin, $tenant ), array( 'mailto' ) );`
 */
final class ReviewRequest
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the `mailto:` address for a detected plugin.
     *
     * @param string               $id     The identifier of the plugin, as {@see Detection::found()} keys it.
     * @param array<string, mixed> $plugin The plugin as {@see Detection::found()} returns it.
     * @param string               $tenant The tenant domain, or an empty text before the website is connected.
     *
     * @phpstan-param array{name: string, findings: list<string>, version: string, approved: string|null, ...} $plugin
     *
     * @return string The address, with subject and text encoded; not escaped for HTML.
     */
    public static function address(string $id, array $plugin, string $tenant): string
    {
        return 'mailto:' . Plugin::SUPPORT_ADDRESS . '?subject=' . rawurlencode(self::subject($plugin['name'])) . '&body=' . rawurlencode(self::body($id, $plugin, $tenant));
    }
    /**
     * Returns the fixed subject.
     *
     * @param string $name The name of the plugin.
     *
     * @return string The subject, translated.
     */
    public static function subject(string $name): string
    {
        /* translators: 1: The name of another plugin. */
        return sprintf(__('Please check %1$s with Tuurio ID', 'tuurio-id-passkey-login-sso-2fa'), $name);
    }
    /**
     * Returns the prepared text: one line per value, nothing about people and nothing secret.
     *
     * @param string               $id     The identifier of the plugin.
     * @param array<string, mixed> $plugin The plugin.
     * @param string               $tenant The tenant domain, or an empty text.
     *
     * @phpstan-param array{name: string, findings: list<string>, version: string, approved: string|null, ...} $plugin
     *
     * @return string The text, translated, lines separated by CR LF as RFC 6068 asks.
     */
    public static function body(string $id, array $plugin, string $tenant): string
    {
        $none = '–';
        $lines = array(
            __('Hello, please check whether this plugin works together with Tuurio ID.', 'tuurio-id-passkey-login-sso-2fa'),
            '',
            /* translators: 1: The name of another plugin. */
            sprintf(__('Plugin: %1$s', 'tuurio-id-passkey-login-sso-2fa'), $plugin['name']),
            /* translators: 1: The identifier of another plugin. */
            sprintf(__('Identifier: %1$s', 'tuurio-id-passkey-login-sso-2fa'), $id),
            /* translators: 1: A version. */
            sprintf(__('Installed version: %1$s', 'tuurio-id-passkey-login-sso-2fa'), '' === $plugin['version'] ? $none : $plugin['version']),
            /* translators: 1: A version. */
            sprintf(__('Tested up to version: %1$s', 'tuurio-id-passkey-login-sso-2fa'), $plugin['approved'] ?? $none),
            /* translators: 1: The identifiers of the findings. */
            sprintf(__('Recognized by: %1$s', 'tuurio-id-passkey-login-sso-2fa'), array() === $plugin['findings'] ? $none : implode(', ', $plugin['findings'])),
            /* translators: 1: A version. */
            sprintf(__('WordPress: %1$s', 'tuurio-id-passkey-login-sso-2fa'), (string) get_bloginfo('version')),
            /* translators: 1: A version. */
            sprintf(__('PHP: %1$s', 'tuurio-id-passkey-login-sso-2fa'), \PHP_VERSION),
            /* translators: 1: A version. */
            sprintf(__('Tuurio ID: %1$s', 'tuurio-id-passkey-login-sso-2fa'), Plugin::VERSION),
            /* translators: 1: A domain. */
            sprintf(__('Tenant domain: %1$s', 'tuurio-id-passkey-login-sso-2fa'), '' === $tenant ? $none : $tenant),
        );
        return implode("\r\n", $lines);
    }
}

<?php

/**
 * The texts of the WordPress checks of the diagnosis, by key.
 *
 * Use case UC-03, steps 2 and 3. Requirements ANF-KERN-621 (one sentence on the state and the next
 * step), ANF-WP-416 and ANF-KERN-613 (every text through the translation of WordPress, a note for
 * translators before every text with placeholders), ANF-WP-211 (per known plugin what it influences,
 * whether the combination is tested and what to do).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\OtherPlugins\WooCommerce;
/**
 * Turns the keys of the WordPress checks of the diagnosis into the texts of the current language.
 *
 * The checks ({@see HostDiagnosis::checks()}) are checks of the system binding in the core's
 * diagnosis: each result names the key of its sentence and its values
 * ({@see \TuurioId\Core\Diagnostics\Api\DiagnosisResult::$hostMessageKey}), never a translated
 * sentence, because the core keeps no term of WordPress (ANF-KERN-703). The texts live here in one
 * place. Each text is written out in its translation call, so that the tools of WordPress find it.
 * Placeholders are numbered: first the values of the result in their order, then, as the next number,
 * the name of the provider (Tuurio), which no text spells itself. A text of a known
 * plugin (`plugin.<slug>`) is followed by the sentence on its test state from {@see KnownPlugins}.
 *
 * The core shows one sentence on cause and next step per check (ANF-KERN-621), so the sentence of a
 * result is its text followed by the text of its next step ({@see self::NEXT_STEPS}). A check that
 * names several plugins gives one key and the values of every plugin one after the other
 * ({@see self::LISTS}); its sentence is one line per plugin ({@see self::lines()}).
 *
 * Example: `foreach ( HostDiagnosisTexts::lines( $key, $values ) as $line ) { echo esc_html( $line ); }`.
 */
final class HostDiagnosisTexts
{
    /**
     * The key of the next step of each key whose state asks for one.
     */
    public const NEXT_STEPS = array('plugins_found' => 'next_plugins_found', 'plugin_hooked_unknown' => 'next_plugin_hooked_unknown', 'sign_in_way_past' => 'next_sign_in_way_past', 'own_login_form' => 'next_own_login_form', 'foreign_sign_in_conflict' => 'next_foreign_sign_in_conflict', 'second_step' => 'next_second_step', 'second_step_not_asked' => 'next_second_step_not_asked', 'second_step_lock' => 'next_second_step_lock', 'security_headers_overwritten' => 'next_security_headers_overwritten', 'cache_ignores_cache_control' => 'next_cache_ignores_cache_control', 'password_lock_missing' => 'next_password_lock_missing', 'password_lock_overridden' => 'next_password_lock_overridden', 'password_lock_overridden_by' => 'next_password_lock_overridden', 'sessions_past_session' => 'next_sessions_past', 'sessions_past_session_by' => 'next_sessions_past', 'sessions_past_request' => 'next_sessions_past', 'sessions_past_request_by' => 'next_sessions_past', 'sessions_past_session_all' => 'next_sessions_past_all', 'sessions_past_session_by_all' => 'next_sessions_past_all', 'sessions_past_request_all' => 'next_sessions_past_all', 'sessions_past_request_by_all' => 'next_sessions_past_all', 'https_address_missing' => 'next_https_address_missing', 'https_admin_not_forced' => 'next_https_admin_not_forced', 'hsts_missing' => 'next_hsts_missing', 'hsts_not_checked' => 'next_hsts_not_checked', 'hsts_probe_failed' => 'next_hsts_not_checked', 'proxy_not_entered' => 'next_proxy_not_entered', 'certificate_check_hooked' => 'next_certificate_check', 'certificate_check_turned_off' => 'next_certificate_check', 'curl_missing' => 'next_curl_missing', 'periodic_checks_ok' => 'next_periodic_checks_server_cron', 'periodic_checks_not_scheduled' => 'next_periodic_checks_not_scheduled', 'periodic_checks_overdue' => 'next_periodic_checks_overdue', 'periodic_checks_overdue_cron_disabled' => 'next_periodic_checks_overdue', 'version_out_of_range' => 'next_version_out_of_range', 'version_without_security_updates' => 'next_version_out_of_range', 'woocommerce_templates_without_hooks' => 'next_woocommerce_templates_without_hooks', 'registration_not_taken_over' => 'next_registration_not_taken_over', 'registration_marks' => 'next_registration_marks', 'shop_entry_waiting_room' => 'next_shop_entry_waiting_room', 'shop_self_registration' => 'next_shop_self_registration');
    /**
     * Keys whose values name several plugins: the number of values of the sentence itself, then the
     * number of values per plugin.
     *
     * `plugins_found` holds the number of plugins, then per plugin its slug and its name; its first
     * line is its own sentence, each further line the texts of one known plugin (`plugin.<slug>`,
     * `plugin_next.<slug>`). The other keys hold per plugin its name (and the hooks it uses); each line
     * is the key's sentence and next step for one plugin.
     */
    public const LISTS = array('plugins_found' => array(1, 2), 'plugin_hooked_unknown' => array(0, 2), 'certificate_check_hooked' => array(0, 2), 'certificate_check_turned_off' => array(0, 2), 'sign_in_way_past' => array(0, 1), 'own_login_form' => array(0, 1), 'foreign_sign_in_conflict' => array(0, 1), 'second_step' => array(0, 1), 'second_step_not_asked' => array(0, 1), 'security_headers_overwritten' => array(0, 1), 'registration_not_taken_over' => array(0, 3));
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the sentence of a result on cause and next step, one line per finding.
     *
     * @param string   $key    The key of the result.
     * @param string[] $values The values of the result, in their order.
     *
     * @phpstan-param list<string> $values
     *
     * @return list<string> The lines, not escaped: one for a key that names one finding; for a key of
     *                      {@see self::LISTS} the key's own sentence, where it has values of its own,
     *                      and one line per plugin.
     */
    public static function lines(string $key, array $values): array
    {
        if (!isset(self::LISTS[$key])) {
            return array(self::with_next_step($key, $values));
        }
        list($own, $per_item) = self::LISTS[$key];
        $lines = 0 === $own ? array() : array(self::with_next_step($key, array_slice($values, 0, $own)));
        foreach (array_chunk(array_slice($values, $own), $per_item) as $item) {
            $item = array_pad($item, $per_item, '');
            if ('plugins_found' === $key) {
                $slug = (string) array_shift($item);
                $lines[] = self::text('plugin.' . $slug, $item) . ' ' . self::text('plugin_next.' . $slug, $item);
                continue;
            }
            $lines[] = self::with_next_step($key, $item);
        }
        return $lines;
    }
    /**
     * Returns the sentence of a result on cause and next step as one text.
     *
     * @param string   $key    The key of the result.
     * @param string[] $values The values of the result, in their order.
     *
     * @phpstan-param list<string> $values
     *
     * @return string The lines of {@see self::lines()}, joined by spaces; not escaped.
     */
    public static function sentence(string $key, array $values): string
    {
        return implode(' ', self::lines($key, $values));
    }
    /**
     * Returns the text of a key followed by the text of its next step, if it has one.
     *
     * @param string   $key    The key.
     * @param string[] $values The values of the placeholders.
     *
     * @phpstan-param list<string> $values
     *
     * @return string The text, not escaped.
     */
    private static function with_next_step(string $key, array $values): string
    {
        $text = self::text($key, $values);
        return isset(self::NEXT_STEPS[$key]) ? $text . ' ' . self::text(self::NEXT_STEPS[$key], $values) : $text;
    }
    /**
     * Returns the text of a key with its placeholders filled.
     *
     * @param string   $key    The key.
     * @param string[] $values The values of the placeholders, in the order of their numbers.
     *
     * @phpstan-param list<string> $values
     *
     * @return string The text, not escaped; the key itself if no text has it.
     */
    public static function text(string $key, array $values = array()): string
    {
        $template = self::template($key);
        if (null === $template) {
            return $key;
        }
        $values[] = \TuurioId\WordPress\Wording::provider();
        try {
            $text = vsprintf($template, $values);
        } catch (\ValueError) {
            $text = $template;
        }
        if (str_starts_with($key, 'plugin.')) {
            $text .= ' ' . (KnownPlugins::is_tested(substr($key, 7)) ? __('This combination is tested.', 'tuurio-id-passkey-login-sso-2fa') : __('This combination is not tested yet.', 'tuurio-id-passkey-login-sso-2fa'));
        }
        return $text;
    }
    /**
     * Tells whether a key has a text.
     *
     * @param string $key The key.
     *
     * @return bool True if it has one.
     */
    public static function has(string $key): bool
    {
        return null !== self::template($key);
    }
    /**
     * Returns the translated text of a key with its placeholders unfilled.
     *
     * @param string $key The key.
     *
     * @return string|null The translated text with its placeholders, or null for an unknown key.
     */
    private static function template(string $key): ?string
    {
        if (str_starts_with($key, 'plugin.') || str_starts_with($key, 'plugin_next.')) {
            return self::plugin_template($key);
        }
        switch ($key) {
            case 'registration_taken_over_family':
                /* translators: 1: Name of a plugin, 2: What its entry point does with new accounts, for example "Admit at once", 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s: registration taken over. “Continue with %3$s” stands in its form, and the accounts from it are connected. New accounts: %2$s (settings, tab “Sign-in on the website”).', 'tuurio-id-passkey-login-sso-2fa');
            case 'registrations_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('The registrations of %1$s are taken over: “Continue with %2$s” stands in their forms, and the accounts from them are connected. No other plugin has a registration of its own.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a registration of its own that is not taken over (hooks: %2$s; accounts created past this plugin: %3$s). Accounts from it are not connected with %4$s; the lock on the server applies to them as to every account without a connection.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('If visitors are not meant to register through this plugin, switch its registration off; otherwise its new accounts are not connected with %4$s when they are created: at their first sign-in with %4$s they confirm their mailbox or wait in the waiting room, as the settings for existing accounts say.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks_none':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('No role and no taxonomy for users comes from outside WordPress and the taken-over registrations.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Roles that come neither from WordPress nor from a taken-over registration: %1$s. Taxonomies for users: %2$s. They can belong to a registration of another plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Check which plugin gives them; the check of own registrations names the plugins with a registration of their own.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_none':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('WooCommerce is not active.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_entry_waiting_room':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('The entry point of WooCommerce puts new customers into the waiting room: they get into their account only after an administrator admitted them.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_entry_waiting_room':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Set the entry point of WooCommerce to “admit at once” in the settings, tab “Sign-in on the website”, unless every new customer is to be checked.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_self_registration':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Whether the tenant at %1$s lets new customers register cannot be read by this plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_self_registration':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Allow the self-registration in the administration of the tenant at %1$s; without it new customers cannot register with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_hooked_none':
                return __('No plugin outside the list of known plugins hooks into the sign-in of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No active plugin is known to offer a way to sign in past %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked_none':
                return __('No active plugin is known to have a second step switched on that a sign-in through the sign-in service is not asked for.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_none':
                return __('No active plugin is known to have a second step of its own switched on.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form_none':
                return __('No active plugin is known to show a login form of its own that cannot be made two-step.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No active plugin is known to have a two-factor step that cannot cope with a sign-in through %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'security_headers_overwritten_none':
                return __('No active plugin is known to overwrite the security headers this plugin sends on its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'cache_none_recognised':
                return __('No cache that passes over the Cache-Control header was recognised. A cache of the host that WordPress cannot see may still do so; if the sign-in shows old pages, ask your host.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_not_overridden':
                return __('No other plugin has let a password sign-in through that the lock had refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_not_active':
                return __('WooCommerce is not active; there is nothing to check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_none':
                return __('No active plugin is on the list of known plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_found':
                /* translators: 1: Number of plugins, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s active plugins can influence the sign-in through %2$s; each is named below with its effect and the next step.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugins_found':
                return __('Nothing to do while the sign-in works. If it does not work as expected, follow the next step of the plugin concerned.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_hooked_unknown':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s is not on the list of known plugins but hooks into the sign-in of WordPress (%2$s). Its effect on the sign-in through %3$s is not known and not tested.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugin_hooked_unknown':
                return __('If the sign-in does not work as expected, deactivate this plugin for a test and send the support report to the support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Sign-in way past %2$s: %1$s offers its own way to sign in that does not go through the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Turn this way to sign in off in the settings of %1$s, or deactivate the plugin, unless you need it; otherwise accounts connected with %2$s can sign in past %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s shows a login form of its own that cannot be made two-step; there passwords of accounts connected with %2$s are refused on the server.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_own_login_form':
                return __('Link to the login page of WordPress instead of the form of this plugin, or remove the form from your pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its two-factor step on and cannot cope with a sign-in through another service such as %2$s. As long as it is on, the sign-in through %2$s is locked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor at %2$s and turn the two-factor step of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a second step of its own switched on. As long as it is on, the sign-in through %2$s is locked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its two-factor authentication switched on. It asks for the second step at the password check of WordPress, which a sign-in through %2$s does not pass. As long as it is on, the sign-in through %2$s is locked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the two-factor authentication of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the second step of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a second step of its own switched on. As long as it is on, nobody can sign in through %2$s on this website, no account can be connected and the setup does not go on; people who are signed in stay signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the second step of %1$s off in the settings of %1$s, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_approved':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('Group: known, this version is tested with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_not-approved':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('Group: known, this version is not tested with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_unknown':
                return __('Group: unknown, recognised by what it does.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_decide':
                /* translators: 1: An address. */
                return __('It needs your decision: %1$s', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_not_approved':
                /* translators: 1: Name of a plugin, 2: Its installed version, 3: The approved version, 4: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s is installed in version %2$s; together with %4$s it is tested up to version %3$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_unreadable':
                /* translators: 1: Name of a plugin, 2: The approved version, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('The installed version of %1$s cannot be read; together with %3$s it is tested up to version %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_decide_by':
                /* translators: 1: A date. */
                return __('Please decide by %1$s how to go on with it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_decision_overdue':
                /* translators: 1: A date. */
                return __('The time to decide ended on %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_nothing_off':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('Nothing was switched off: the plugin and the sign-in through %1$s keep running.', 'tuurio-id-passkey-login-sso-2fa');
            case 'security_headers_overwritten':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can overwrite the security headers this plugin sends on its pages, such as Content-Security-Policy and X-Frame-Options.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_security_headers_overwritten':
                /* translators: 1: Name of a plugin. */
                return __('In the settings of %1$s, keep the headers other plugins send, or set the same values there: frame-ancestors \'self\', nosniff and no-referrer.', 'tuurio-id-passkey-login-sso-2fa');
            case 'cache_ignores_cache_control':
                /* translators: 1: Name of a cache. */
                return __('%1$s caches pages past the Cache-Control header, so sign-in pages could be served from the cache.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_cache_ignores_cache_control':
                return __('In Cloudflare, add a cache rule that bypasses the cache for wp-login.php, the account pages and every address containing /index.php/tuurio-id/, or turn Automatic Platform Optimization off.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_active':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The lock of password sign-ins for accounts connected with %1$s is active.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_missing':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The lock of password sign-ins is no longer active: another plugin removed it from the sign-in of WordPress. Accounts connected with %1$s may sign in with a password.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_missing':
                return __('Deactivate the plugins that change the sign-in one after another until this message disappears, and keep the plugin that caused it deactivated until its vendor fixes it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden':
                /* translators: 1: Date and time. */
                return __('On %1$s another plugin let a password sign-in through that the lock had refused; it was refused again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden_by':
                /* translators: 1: Date and time, 2: Name of a plugin. */
                return __('On %1$s the plugin %2$s let a password sign-in through that the lock had refused; it was refused again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_overridden':
                return __('Check the sign-in settings of that plugin; send the support report to the support if you cannot find the cause.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No request counted as signed in past %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s a request arrived with a session that did not begin through %2$s, for an account connected with %2$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s signed in an account connected with %3$s without %3$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s another plugin set an account connected with %2$s as signed in for a request, without a session. The request was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s set an account connected with %3$s as signed in for a request, without a session. The request was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_all':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s a request arrived with a session that did not begin through %2$s. The sign-in with the password of the website is switched off, so every account must sign in through %2$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s signed in an account without %3$s. The sign-in with the password of the website is switched off, so every account must sign in through %3$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_all':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s another plugin set an account as signed in for a request, without a session. The sign-in with the password of the website is switched off, so every account must sign in through %2$s. The request was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s set an account as signed in for a request, without a session. The sign-in with the password of the website is switched off, so every account must sign in through %3$s. The request was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_second_step':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s signed in an account without %3$s; the request was treated as not signed in. The cause is the second step of %2$s, which this diagnosis reports as a finding of its own.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sessions_past':
                return __('People with a connected account sign in through the sign-in service; nothing else is needed for them. Check which plugin offers a sign-in of its own, and switch that sign-in off for these accounts if the plugin allows it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sessions_past_all':
                return __('Choose one way out: deactivate the plugin that signs people in on its own, switch the sign-in with the password of the website on again, or deactivate this plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_ok':
                return __('The website runs over HTTPS only: its addresses begin with https:// and the administration is forced over HTTPS.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_address_missing':
                return __('The address of the website or of WordPress under Settings → General does not begin with https://. WordPress then sets its login cookies without the Secure attribute.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_https_address_missing':
                return __('Change both addresses under Settings → General to https://; ask your host for a certificate if the website has none.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_admin_not_forced':
                return __('The administration of WordPress is not forced over HTTPS. WordPress then sets its login cookies without the Secure attribute.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_https_admin_not_forced':
                return __('Add the line define( \'FORCE_SSL_ADMIN\', true ); to wp-config.php, or ask your host.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_ok':
                return __('The website sends HSTS (Strict-Transport-Security), so browsers use only HTTPS for it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_missing':
                return __('The website sends no HSTS (Strict-Transport-Security), so a browser may still open it over HTTP.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_hsts_missing':
                return __('Ask your host to send the header Strict-Transport-Security with a max-age of at least one year for this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_not_checked':
                return __('Whether the website sends HSTS was not checked, because the check needs a request of the website to itself, which is not allowed here.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_probe_failed':
                return __('Whether the website sends HSTS could not be checked: the website did not answer a request to itself.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_hsts_not_checked':
                return __('Check in the developer tools of your browser that the website sends the header Strict-Transport-Security, or allow the check with define( \'TUURIO_ID_DIAGNOSIS_LOOPBACK\', true ); in wp-config.php.', 'tuurio-id-passkey-login-sso-2fa');
            case 'proxy_ok':
                return __('The requests come directly or through an upstream server entered in the settings.', 'tuurio-id-passkey-login-sso-2fa');
            case 'proxy_not_entered':
                /* translators: 1: Names of request headers. */
                return __('This request came with forwarding headers (%1$s) from a server that is not entered as upstream server; the headers are ignored, and the address of the visitor is taken from the connection.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_proxy_not_entered':
                return __('If the website runs behind a proxy, load balancer or CDN, enter its address under trusted upstream servers in the settings; otherwise ask your host where the headers come from.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_untouched':
                return __('No plugin changes the certificate check of calls of this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_hooked':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s can change the certificate check of calls of this website (%2$s). Calls to %3$s check certificates anyway.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_turned_off':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('The certificate check of calls of this website is turned off; %1$s hooks into it (%2$s). Calls to %3$s check certificates anyway and fail if that cannot be ensured.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_certificate_check':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('Turn the certificate check back on in the settings of %1$s; if calls to %3$s fail, deactivate %1$s for a test.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_usable':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('Calls to %1$s go through the cURL extension of PHP, on which the plugin sets TLS 1.2 as the oldest version allowed.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_missing':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The cURL extension of PHP with TLS support is missing. Without it the plugin sends no call to %1$s, so nobody can sign in through %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_curl_missing':
                return __('Ask your host to enable the cURL extension of PHP with TLS support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok':
                return __('The regular checks run on time on the scheduler of WordPress, which runs only when someone visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok_cron_disabled':
                return __('The regular checks run on time; the scheduler of WordPress is started by a scheduled task of the server (DISABLE_WP_CRON is set).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_server_cron':
                return __('Set up a scheduled task on the server (cron job) that calls wp-cron.php every few minutes, so that the regular checks also run when nobody visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_not_scheduled':
                return __('The regular checks are not scheduled on the scheduler of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_not_scheduled':
                return __('Deactivate and activate the plugin once to schedule the checks again; send the support report to the support if this message stays.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue':
                /* translators: 1: Number of minutes. */
                return __('The regular checks are %1$s minutes overdue: the scheduler of WordPress has not run for more than two hours.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue_cron_disabled':
                /* translators: 1: Number of minutes. */
                return __('The regular checks are %1$s minutes overdue: DISABLE_WP_CRON is set, but no scheduled task of the server has started the scheduler of WordPress for more than two hours.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_overdue':
                return __('Set up a scheduled task on the server (cron job) that calls wp-cron.php every few minutes, or check the one you have; ask your host if you are unsure.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_ok':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s lies in the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_out_of_range':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s lies outside the supported range (%3$s); the sign-in is not tested with this version.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_without_security_updates':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s receives no security updates from its vendor any more and lies outside the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_version_out_of_range':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('Update %1$s to a supported version (%3$s) after a backup.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_ok':
                /* translators: 1: Name of a theme. */
                return __('The login forms of WooCommerce in the theme %1$s offer the hooks the two-step sign-in needs.', 'tuurio-id-passkey-login-sso-2fa');
            case 'woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('The theme %1$s replaces login templates of WooCommerce without the hooks the two-step sign-in needs (%2$s). There the usual password form appears; passwords of connected accounts are still refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_woocommerce_templates_without_hooks':
                /* translators: 1: Name of a theme, 2: Names of template files. */
                return __('Ask the vendor of the theme %1$s to update the templates (%2$s) to the current templates of WooCommerce, which contain the hooks woocommerce_login_form_start and woocommerce_login_form.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
    /**
     * Returns the text of a known plugin: what it influences (`plugin.<slug>`) or what to do
     * (`plugin_next.<slug>`).
     *
     * Placeholder 1 is the plugin's name, 2 the name of the provider.
     *
     * @param string $key The key.
     *
     * @return string|null The text, or null for an unknown plugin.
     */
    private static function plugin_template(string $key): ?string
    {
        switch ($key) {
            case 'plugin.wps-hide-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s moves the login page to another address; the two-step sign-in follows it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wps-hide-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the new login address shows the old form or an error page, clear the caches and open it again; otherwise send the support report to the support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.all-in-one-wp-security':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s can rename the login page, lock out addresses after failed sign-ins and add a CAPTCHA to the login form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.all-in-one-wp-security':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If sign-ins through %2$s fail, check the lockouts and blocked paths of %1$s and make sure it does not block addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.translatepress':
            case 'plugin.wpml':
            case 'plugin.polylang':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds language prefixes to the addresses of the website; the addresses of this plugin stay without a prefix.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.translatepress':
            case 'plugin_next.wpml':
            case 'plugin_next.polylang':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the return from %2$s ends on an error page or in the wrong language, make sure %1$s does not redirect addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.litespeed-cache':
            case 'plugin.wp-rocket':
            case 'plugin.w3-total-cache':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s caches pages; the sign-in pages are marked as not to be cached, through its interface where it has one.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.litespeed-cache':
            case 'plugin_next.wp-rocket':
            case 'plugin_next.w3-total-cache':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the sign-in shows an old page or fails after the return, purge the cache of %1$s and exclude wp-login.php, the account pages and addresses containing /index.php/tuurio-id/ from caching.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s connects the website with Cloudflare; with Automatic Platform Optimization on, Cloudflare caches pages past the Cache-Control header.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Keep Automatic Platform Optimization off, or add a cache rule in Cloudflare that bypasses the cache for wp-login.php, the account pages and addresses containing /index.php/tuurio-id/.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds its own two-factor step, a CAPTCHA and lockouts to the login of WordPress; its two-factor step hangs on the password check, which a sign-in through %2$s does not pass.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.wordfence':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor at %2$s for the accounts that sign in through %2$s; if sign-ins are blocked, check the lockouts of %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.two-factor':
            case 'plugin.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds a second step to the login of WordPress; it also appears after a sign-in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.two-factor':
            case 'plugin_next.wp-2fa':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor at %2$s and turn %1$s off for the accounts that sign in through %2$s; otherwise people are asked twice.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.really-simple-security':
            case 'plugin.security-optimizer':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds security functions to WordPress, among them a two-factor step of its own for the login.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.really-simple-security':
            case 'plugin_next.security-optimizer':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If its two-factor step is on, set up a second factor at %2$s and turn the two-factor step of %1$s off.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.cloudflare-turnstile':
            case 'plugin.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s adds a CAPTCHA to the login form of WordPress; the sign-in through %2$s does not need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.cloudflare-turnstile':
            case 'plugin_next.recaptcha':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If the login form refuses every attempt or shows no CAPTCHA, turn the CAPTCHA for the login form off in %1$s; %2$s protects its own sign-in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ninjafirewall':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s runs ahead of WordPress and can set or overwrite security headers.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ninjafirewall':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('In the settings of %1$s, keep the headers other plugins send, or set the same values there: frame-ancestors \'self\', nosniff and no-referrer.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s limits the number of sessions per account; sessions through %2$s count as well.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.loggedin':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('If people are signed out right after a sign-in through %2$s, raise the limit of %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.buddyboss':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s offers a support access with which the support team of its vendor signs in through a link, past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.buddyboss':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Turn the support access off in %1$s if you do not need it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.user-switching':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s lets administrators switch into other accounts without signing in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.user-switching':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Allow switching only for the people who need it, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.magic-login':
            case 'plugin.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s signs people in with a link sent by e-mail, past the password check of WordPress and past %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.magic-login':
            case 'plugin_next.passwordless-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Turn the login links off or deactivate %1$s; people with an account connected with %2$s sign in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.temporary-login-without-password':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s creates temporary accesses for support or tests that sign in past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.temporary-login-without-password':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Delete temporary accesses that are no longer needed, and deactivate %1$s afterwards.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.ultimate-member':
            case 'plugin.theme-my-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s shows login forms of its own on pages of the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.ultimate-member':
            case 'plugin_next.theme-my-login':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Link to the login page of WordPress instead; on the forms of %1$s, passwords of accounts connected with %2$s are refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin.nextend-social-login':
            case 'plugin.openid-connect-generic':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s offers a sign-in through another service, past the password check of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_next.nextend-social-login':
            case 'plugin_next.openid-connect-generic':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Decide which sign-in service to keep; with both, people may get two accounts or sign in past %2$s.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
}

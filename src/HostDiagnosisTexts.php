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
use TuurioId\WordPress\OtherPlugins\EntryTexts;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Turns the keys of the WordPress checks of the diagnosis into the texts of the current language.
 *
 * The checks ({@see HostDiagnosis::checks()}) are checks of the system binding in the core's
 * diagnosis: each result names the key of its sentence and its values
 * ({@see \TuurioId\Core\Diagnostics\Api\DiagnosisResult::$hostMessageKey}), never a translated
 * sentence, because the core keeps no term of WordPress (ANF-KERN-703). The texts live here in one
 * place. Each text is written out in its translation call, so that the tools of WordPress find it.
 * Placeholders are numbered: first the values of the result in their order, then, as the next number,
 * the name of the product (Tuurio ID, ANF-KERN-610: texts for the administration name it so), which no text spells itself. A text of a known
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
    public const NEXT_STEPS = array('plugins_found' => 'next_plugins_found', 'plugin_hooked_unknown' => 'next_plugin_hooked_unknown', 'sign_in_way_past' => 'next_sign_in_way_past', 'own_login_form' => 'next_own_login_form', 'foreign_sign_in_conflict' => 'next_foreign_sign_in_conflict', 'second_step' => 'next_second_step', 'second_step_not_asked' => 'next_second_step_not_asked', 'second_step_lock' => 'next_second_step_lock', 'security_headers_overwritten' => 'next_security_headers_overwritten', 'cache_ignores_cache_control' => 'next_cache_ignores_cache_control', 'password_lock_missing' => 'next_password_lock_missing', 'password_lock_overridden' => 'next_password_lock_overridden', 'page_template_fallback' => 'next_page_template_fallback', 'password_lock_overridden_by' => 'next_password_lock_overridden', 'sessions_past_session' => 'next_sessions_past', 'sessions_past_session_by' => 'next_sessions_past', 'sessions_past_request' => 'next_sessions_past', 'sessions_past_request_by' => 'next_sessions_past', 'sessions_past_session_all' => 'next_sessions_past_all', 'sessions_past_session_by_all' => 'next_sessions_past_all', 'sessions_past_request_all' => 'next_sessions_past_all', 'sessions_past_request_by_all' => 'next_sessions_past_all', 'session_store_replaced' => 'next_session_store_replaced', 'networks_several' => 'next_networks_several', 'network_site_address' => 'next_network_site_address', 'session_store_replaced_unknown' => 'next_session_store_replaced_unknown', 'https_address_missing' => 'next_https_address_missing', 'https_admin_not_forced' => 'next_https_admin_not_forced', 'hsts_missing' => 'next_hsts_missing', 'hsts_not_checked' => 'next_hsts_not_checked', 'hsts_probe_failed' => 'next_hsts_not_checked', 'proxy_not_entered' => 'next_proxy_not_entered', 'certificate_check_hooked' => 'next_certificate_check', 'certificate_check_turned_off' => 'next_certificate_check', 'curl_missing' => 'next_curl_missing', 'periodic_checks_ok' => 'next_periodic_checks_server_cron', 'periodic_checks_not_scheduled' => 'next_periodic_checks_not_scheduled', 'periodic_checks_overdue' => 'next_periodic_checks_overdue', 'periodic_checks_overdue_cron_disabled' => 'next_periodic_checks_overdue', 'version_out_of_range' => 'next_version_out_of_range', 'version_newer' => 'next_version_newer', 'version_without_security_updates' => 'next_version_out_of_range', 'registration_not_taken_over' => 'next_registration_not_taken_over', 'registration_marks' => 'next_registration_marks', 'shop_registration_tenant' => 'next_shop_registration_tenant', 'shop_registration_tenant_waiting' => 'next_shop_registration_tenant_waiting', 'switch_unreadable' => 'next_switch_unreadable');
    /**
     * Keys whose values name several plugins: the number of values of the sentence itself, then the
     * number of values per plugin.
     *
     * `plugins_found` holds the number of plugins, then per plugin its slug and its name; its first
     * line is its own sentence, each further line the texts of one known plugin (`plugin.<slug>`,
     * `plugin_next.<slug>`). The other keys hold per plugin its name (and the hooks it uses); each line
     * is the key's sentence and next step for one plugin.
     */
    public const LISTS = array('plugins_found' => array(1, 2), 'network_site_address' => array(0, 1), 'plugin_hooked_unknown' => array(0, 2), 'certificate_check_hooked' => array(0, 2), 'certificate_check_turned_off' => array(0, 2), 'sign_in_way_past' => array(0, 1), 'own_login_form' => array(0, 1), 'foreign_sign_in_conflict' => array(0, 1), 'second_step' => array(0, 1), 'second_step_not_asked' => array(0, 1), 'security_headers_overwritten' => array(0, 1), 'registration_not_taken_over' => array(0, 3), 'switch_unreadable' => array(0, 1));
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
        $next = self::NEXT_STEPS[$key] ?? EntryTexts::NEXT_STEPS[$key] ?? null;
        return null === $next ? $text : $text . ' ' . self::text($next, $values);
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
        $template = self::template($key, self::count($values));
        if (null === $template) {
            return $key;
        }
        $values[] = \TuurioId\WordPress\Wording::product();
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
     * Returns the number a text with a singular and a plural form is chosen by.
     *
     * The texts that carry a number have it as their first value, written as digits by the check
     * ({@see \TuurioId\WordPress\Checks\PluginsCheck}, {@see \TuurioId\WordPress\Checks\PeriodicChecksCheck}).
     * A first value that is no number chooses the plural, the form the texts had before.
     *
     * @param string[] $values The values of the result, in their order.
     *
     * @phpstan-param list<string> $values
     *
     * @return int The number.
     */
    private static function count(array $values): int
    {
        $first = $values[0] ?? '';
        return '' !== $first && ctype_digit($first) ? (int) $first : 2;
    }
    /**
     * Returns the translated text of a key with its placeholders unfilled.
     *
     * @param string $key   The key.
     * @param int    $count The number that chooses the singular or the plural of a text that has both.
     *
     * @return string|null The translated text with its placeholders, or null for an unknown key.
     */
    private static function template(string $key, int $count = 2): ?string
    {
        $entry = EntryTexts::template($key);
        if (null !== $entry || str_starts_with($key, 'plugin.') || str_starts_with($key, 'plugin_next.')) {
            return $entry;
        }
        switch ($key) {
            case 'registration_taken_over_family':
                /* translators: 1: Name of a plugin, 2: What its entry point does with new accounts, for example "Admit at once", 3: The name of the product, Tuurio ID. */
                return __('Users can register with %3$s and link accounts on the %1$s form. Check the new account approval setting (%2$s) under Other plugins → %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registrations_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('The plugin supports registration through %1$s with %2$s and can link accounts there. It found no other registration forms.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('%1$s may create accounts outside the Tuurio ID plugin (registration: %2$s, accounts: %3$s). The registration value lists the registration hooks the plugin detected. These accounts aren’t linked to %4$s automatically.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('To stop this, turn off registration in the other plugin. Otherwise these users confirm their email or wait for approval at login with %4$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks_none':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('All user roles and user groups come from WordPress or from an integrated registration.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('Roles %1$s and user groups %2$s aren’t from WordPress or an integrated registration form. They may come from another plugin’s signup form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the product, Tuurio ID. */
                return __('Find out which plugin adds them. The check "Plugins with their own registration" lists the candidates.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_hooked_none':
                return __('The plugin didn\'t detect any unrecognized plugins involved in the WordPress login process.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past_none':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('No active plugin is known to offer a way to log in without %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked_none':
                return __('Tuurio ID skips the WordPress password check. The plugin found no active plugin that needs this check for two-factor authentication (2FA).', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_none':
                return __('No active plugin is known to have its own two-factor authentication (2FA) switched on.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form_none':
                return __('The plugin found no known conflicts with asking for the user\'s email address first on other plugins\' login forms.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict_none':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('The plugin didn\'t find any known conflicts between another active plugin\'s two-factor authentication (2FA) and login with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'security_headers_overwritten_none':
                return __('No active plugin is known to overwrite the security settings that the Tuurio ID plugin sends with its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'cache_none_recognised':
                return __('No detected cache ignores page cache rules. If users see outdated login pages, ask your hosting provider about caches WordPress can’t see.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_not_overridden':
                return __('No other plugin has allowed a password login that the Tuurio ID plugin had blocked.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_none':
                return __('No active plugin is on the list of known plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_found':
                /* translators: 1: Number of plugins, 2: The name of the product, Tuurio ID. */
                return _n('The plugin found %1$s active plugin that may affect login with %2$s. The list below explains how it affects login and what to do next.', 'The plugin found %1$s active plugins that may affect login with %2$s. The list below explains how each affects login and what to do.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugins_found':
                return __('Nothing to do as long as login works. If it doesn\'t work as expected, follow the next step for the plugin in question.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_hooked_unknown':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the product, Tuurio ID. */
                return __('%1$s isn\'t on the list of known plugins but affects the WordPress login (%2$s). Its effect on login with %3$s is unknown and untested.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugin_hooked_unknown':
                return __('If login behaves unexpectedly, briefly deactivate the other plugin and try again. In Diagnostics, select “Download report for support” and email the report to the address on the dashboard.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s offers its own way to log in that skips both %2$s and the WordPress password check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Unless you need it, turn off this login in %1$s or deactivate %1$s. Otherwise accounts linked to %2$s can log in without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('The %1$s login form can\'t ask for the email address first. The server rejects WordPress passwords entered there for accounts linked to %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_own_login_form':
                return __('Link to the WordPress login page instead of the other plugin\'s form, or remove the form from your pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s has two-factor authentication (2FA) turned on, which fails with services such as %2$s. While it is on, login with %2$s is blocked.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Either set up a second factor at %2$s and turn off two-factor authentication in %1$s, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s has its own two-factor authentication (2FA) turned on. While it is on, login with %2$s is blocked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s requires two-factor authentication (2FA) during the WordPress password check that %2$s skips. This 2FA setting blocks login with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Either set up a second factor or a passkey at %2$s and turn off 2FA in %1$s, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Either set up a second factor or a passkey at %2$s and turn off 2FA in %1$s, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'switch_unreadable':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('The Tuurio ID plugin couldn’t read the two-factor authentication (2FA) setting in %1$s. It’s unclear if this setting blocks login with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_switch_unreadable':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Open the %1$s settings and check whether two-factor authentication is turned on there. Then reload this page.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('While %1$s has its own 2FA on, nobody can log in with %2$s, link accounts or finish setup. Users already logged in stay logged in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Set up a second factor or passkey at %2$s, then turn off 2FA in the %1$s settings. Or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_approved':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('%1$s has tested this version.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_not-approved':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('%1$s has not tested this version yet.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_unknown':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('%1$s does not know this plugin yet.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_decide':
                return __('Decide how to proceed on the plugin\'s page.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_nothing':
                return __('Nothing to do as long as login works.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_registration_integrated':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('With integration enabled, users can register with %2$s on the %1$s form. Linking accounts to %2$s may require administrator approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_registration_integrated':
                return __('On the plugin\'s page, check whether new accounts from its form are approved automatically or wait for approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_registration_own':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Accounts created on the %1$s form aren’t linked to %2$s yet. On first login with this service, users verify their email or await approval.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_registration_own':
                /* translators: 1: Name of a plugin. */
                return __('If visitors should not register through %1$s, turn off its registration.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s can add its own two-factor authentication (2FA). While it is turned on, nobody can log in with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('Set up a second factor or a passkey at %2$s and turn off two-factor authentication in %1$s, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s offers a way to log in that does not go through %2$s, so linked accounts can log in without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_sign_in_way_past':
                /* translators: 1: Name of a plugin. */
                return __('Unless you need this login method, turn it off in the %1$s settings or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_own_login_form':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s shows its own login form, which cannot offer login with %2$s. In that form, linked accounts cannot use a password.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_own_login_form':
                /* translators: 1: Name of a plugin. */
                return __('Link to your website\'s login page instead of the %1$s form, or remove the form from your pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_headers':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can overwrite the security settings that the Tuurio ID plugin sends with its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_headers':
                /* translators: 1: Name of a plugin. */
                return __('In the %1$s settings, keep the security settings that other plugins send.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_unknown':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s changes how users log in to WordPress. Its effect on login with %2$s is unknown and untested.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_unknown':
                /* translators: 1: Name of a plugin. */
                return __('If login doesn\'t work as expected, temporarily deactivate %1$s and try again. Then contact support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sign-in':
                /* translators: 1: Name of a plugin. */
                return __('%1$s affects WordPress login, for example by adding its own login form, a CAPTCHA or lockouts after failed logins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_second-step':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s can add its own two-factor authentication (2FA). While it is turned on, nobody can log in with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_own-passkeys':
                /* translators: 1: Name of a plugin, 2: The name of the product, Tuurio ID. */
                return __('%1$s offers its own passkeys, in addition to those at %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_own-registration':
                /* translators: 1: Name of a plugin. */
                return __('%1$s has its own registration form.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sign-in-way-past':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers a login method that bypasses the standard WordPress login process.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_remote-maintenance':
                /* translators: 1: Name of a plugin. */
                return __('%1$s allows remote maintenance through an account on your website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_login-address':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes the address of the login page or of other pages of your website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sessions':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes how users stay logged in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_headers':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes the security settings that pages send to the browser.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_cache':
                /* translators: 1: Name of a plugin. */
                return __('%1$s stores copies of pages to deliver them faster.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_locks-accounts':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can delete or lock accounts.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_not_approved':
                /* translators: 1: Name of a plugin, 2: Its installed version, 3: The approved version, 4: The name of the product, Tuurio ID. */
                return __('The installed version of %1$s is %2$s. Versions through %3$s have been tested with %4$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_unreadable':
                /* translators: 1: Name of a plugin, 2: The approved version, 3: The name of the product, Tuurio ID. */
                return __('The plugin couldn\'t determine the installed version of %1$s. Versions of this plugin up to %2$s have been tested with %3$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'security_headers_overwritten':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can overwrite the security settings that the Tuurio ID plugin sends with its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_security_headers_overwritten':
                /* translators: 1: Name of a plugin. */
                return __('In the %1$s settings, keep the headers other plugins send, or set the same values there: frame-ancestors \'self\', nosniff and no-referrer.', 'tuurio-id-passkey-login-sso-2fa');
            case 'cache_ignores_cache_control':
                /* translators: 1: Name of a cache. */
                return __('%1$s stores copies of pages and ignores their caching rules, so it could serve login pages from its cache.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_active':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Password login is blocked for accounts linked to %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_missing':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Another plugin removed the password block from the WordPress login. Accounts linked to %1$s can now use a password.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_missing':
                return __('Deactivate plugins that affect login one at a time until this message disappears. Keep the last one off until its developer fixes it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden':
                /* translators: 1: Date and time. */
                return __('On %1$s, another plugin allowed a password login that the Tuurio ID plugin had blocked. The login was blocked again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden_by':
                /* translators: 1: Date and time, 2: Name of a plugin. */
                return __('On %1$s, the plugin %2$s allowed a password login that the Tuurio ID plugin had blocked. The login was blocked again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_overridden':
                return __('Check the other plugin’s login settings. If you can’t find the cause, select “Download report for support” in Diagnostics and email the report to the address on the dashboard.', 'tuurio-id-passkey-login-sso-2fa');
            case 'page_template_used':
                return __('The plugin\'s pages use your theme\'s page template.', 'tuurio-id-passkey-login-sso-2fa');
            case 'page_template_fallback':
                /* translators: 1: Date and time, 2: Identifier of a template of the theme. */
                return __('On %1$s, the template %2$s didn\'t show the title or content of a plugin page. The plugin showed that page in the simple layout.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_page_template_fallback':
                return __('Check if another plugin or the theme replaces the Title or Content block in this template. This note goes away once a page shows correctly.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_none':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('No login without %1$s was found.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session':
                /* translators: 1: Date and time, 2: The name of the product, Tuurio ID. */
                return __('On %1$s, an account linked to %2$s used a session not started with %2$s. The plugin ended it and treated the request as logged out.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('On %1$s, %2$s started a session without %3$s for an account that requires %3$s. WordPress treated the user as logged out, and the Tuurio ID plugin tried to end the session.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request':
                /* translators: 1: Date and time, 2: The name of the product, Tuurio ID. */
                return __('On %1$s, another plugin tried to skip the login for an account linked to %2$s. The Tuurio ID plugin treated the visitor as logged out.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('On %1$s, %2$s tried to skip the login for an account linked to %3$s. The Tuurio ID plugin treated the visitor as logged out.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_all':
                /* translators: 1: Date and time, 2: The name of the product, Tuurio ID. */
                return __('On %1$s, the plugin ended a session not started with %2$s and ignored its login. Password login is off, so all accounts must use %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('On %1$s, %2$s started a session without %3$s. WordPress password login is off, so everyone must log in with %3$s. WordPress treated the user as logged out, and the Tuurio ID plugin tried to end the session.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_all':
                /* translators: 1: Date and time, 2: The name of the product, Tuurio ID. */
                return __('On %1$s, another plugin tried to skip the login. Only login with %2$s is allowed, so the Tuurio ID plugin treated the visitor as logged out.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('On %1$s, %2$s tried to skip the login. Password login is off and %3$s is required, so the visitor was treated as logged out.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_second_step':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('On %1$s, %2$s tried to log a user in without %3$s. The site treated the user as logged out (see separate finding on active 2FA in %2$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sessions_past':
                return __('Users with linked accounts should log in with Tuurio ID. Find the other plugin and, if possible, disable its login for these accounts.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sessions_past_all':
                return __('Deactivate the plugin that logs users in on its own, turn password login back on for this website, or deactivate the Tuurio ID plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'networks_one':
                return __('This installation has one network, as the plugin requires.', 'tuurio-id-passkey-login-sso-2fa');
            case 'network_site_address':
                /* translators: 1: The numeric site ID in the WordPress network, 2: The product name. */
                return __('Site %1$s has an invalid address for %2$s login.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_network_site_address':
                return __('Check the site address and login URL in Network Admin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'networks_several':
                /* translators: 1: The number of networks, 2: The name of the product, Tuurio ID. */
                return __('This installation has %1$s networks. Logging in with %2$s works for one network only.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_networks_several':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Deactivate the plugin or keep only one network in this installation. %1$s doesn\'t protect accounts in the other networks.', 'tuurio-id-passkey-login-sso-2fa');
            case 'session_store_wordpress':
                return __('WordPress stores login sessions itself, so the plugin can start and end them.', 'tuurio-id-passkey-login-sso-2fa');
            case 'session_store_replaced':
                /* translators: 1: Names of plugins, 2: The name of the product, Tuurio ID. */
                return __('%1$s stores login sessions instead of WordPress. Because of this, no one can log in with %2$s or use emergency access.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_session_store_replaced':
                /* translators: 1: Names of plugins, 2: The name of the product, Tuurio ID. */
                return __('Turn off session storage in %1$s or deactivate %1$s. Logging in with %2$s then works again right away.', 'tuurio-id-passkey-login-sso-2fa');
            case 'session_store_replaced_unknown':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Another plugin or the theme stores login sessions instead of WordPress. Because of this, no one can log in with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_session_store_replaced_unknown':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Find the plugin or theme that stores login sessions and turn off session storage there. You can log in with %1$s again right away.', 'tuurio-id-passkey-login-sso-2fa');
            case 'session_store_unnamed':
                return __('another plugin or the theme', 'tuurio-id-passkey-login-sso-2fa');
            case 'session_store_switched_off':
                /* translators: 1: Names of plugins, or the words "another plugin or the theme". 2: The name of the product, Tuurio ID. */
                return __('Logging in with %2$s is off because %1$s stores login sessions instead of WordPress. The email to administrators explains the options.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_ok':
                return __('The website uses HTTPS only. Its addresses begin with https://, and the WordPress admin area is forced to use HTTPS.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_address_missing':
                return __('Under Settings → General, the WordPress Address or Site Address does not begin with https://, so login cookies are less protected.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_https_address_missing':
                return __('Without an SSL certificate, have your hosting provider add one. In Settings → General, change only http:// to https:// in both addresses.', 'tuurio-id-passkey-login-sso-2fa');
            case 'https_admin_not_forced':
                return __('The WordPress admin area does not always use HTTPS, so login cookies are less protected.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_https_admin_not_forced':
                return __('Add the line define( \'FORCE_SSL_ADMIN\', true ); to wp-config.php, or ask your hosting provider.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_ok':
                return __('The website tells browsers to use only HTTPS for it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_missing':
                return __('The website does not tell browsers to use only HTTPS, so a browser may still open it over HTTP.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_hsts_missing':
                return __('Ask your hosting provider to send the header Strict-Transport-Security with a max-age of at least one year for this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_not_checked':
                return __('The plugin couldn\'t check whether browsers must use HTTPS. The server doesn\'t allow the website to send a request to its own address.', 'tuurio-id-passkey-login-sso-2fa');
            case 'hsts_probe_failed':
                return __('The plugin couldn\'t check whether browsers must use HTTPS because the website didn\'t respond to a request sent from its own server.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_hsts_not_checked':
                return __('Check that the website sends the header Strict-Transport-Security, or add define( \'TUURIO_ID_DIAGNOSIS_LOOPBACK\', true ); to wp-config.php.', 'tuurio-id-passkey-login-sso-2fa');
            case 'proxy_ok':
                return __('Requests arrive directly or through an upstream server listed in the settings.', 'tuurio-id-passkey-login-sso-2fa');
            case 'proxy_not_entered':
                /* translators: 1: Names of request headers. */
                return __('A server not on your trusted list sent forwarding details (%1$s). The plugin ignores them and uses the connection\'s IP address instead.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_proxy_not_entered':
                return __('If you trust this proxy, load balancer or CDN (content delivery network), add its IP address under “Proxy servers in front of this website (IP addresses)”. If unsure, ask your hosting provider and leave the field unchanged.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_untouched':
                return __('No plugin changes the certificate check for connections made by this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_hooked':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the product, Tuurio ID. */
                return __('%1$s can change the certificate check for connections made by this website (%2$s). Connections to %3$s check certificates anyway.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_turned_off':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the product, Tuurio ID. */
                return __('%1$s turns off certificate checks for outgoing connections (%2$s). Connections to %3$s still check certificates, so they may fail.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_certificate_check':
                /* translators: 1: Name of a plugin, 3: The name of the product, Tuurio ID. */
                return __('Turn certificate verification back on in the %1$s settings. If connections to %3$s fail, temporarily deactivate %1$s and try again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_usable':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('Connections to %1$s use the PHP extension cURL and Transport Layer Security 1.2 or later.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_missing':
                /* translators: 1: The name of the product, Tuurio ID. */
                return __('The PHP extension cURL with TLS support is unavailable. The plugin needs it for a secure connection to %1$s, so users can’t log in with %1$s until it’s available.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_curl_missing':
                return __('Ask your hosting provider to enable the PHP cURL extension with TLS support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok':
                return __('The regular checks run on time. They use the WordPress scheduler, which runs only when someone visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok_cron_disabled':
                return __('The regular checks run on time. A scheduled task on the server starts the WordPress scheduler.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_server_cron':
                return __('Set up a server task (cron job) that calls wp-cron.php every few minutes, so the regular checks also run when nobody visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_not_scheduled':
                return __('WordPress has no scheduled tasks for the plugin\'s regular checks.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_not_scheduled':
                return __('First review the accounts under “Before you deactivate the plugin”. Deactivation ends Tuurio ID sessions, and in a multisite network, locked accounts stay locked after reactivation. Then deactivate and reactivate the plugin to reschedule the checks. If this message persists, select “Download report for support” in Diagnostics and email the report to the address on the dashboard.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue':
                /* translators: 1: Number of minutes. */
                return _n('The regular checks are %1$s minute overdue because the WordPress scheduler has not run for more than two hours.', 'The regular checks are %1$s minutes overdue because the WordPress scheduler has not run for more than two hours.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue_cron_disabled':
                /* translators: 1: Number of minutes. */
                return _n('The regular checks are %1$s minute overdue. WordPress doesn’t start its own scheduler, and no server task has started it in over two hours.', 'The regular checks are %1$s minutes overdue. WordPress doesn’t start its own scheduler, and no server task has started it in over two hours.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_overdue':
                return __('Set up a server task (cron job) that calls wp-cron.php every few minutes, or check your existing one. If unsure, ask your hosting provider.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_not_active':
                /* translators: 1: Name of a plugin. */
                return __('%1$s is not active, so there is nothing to check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_ok':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s is within the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_out_of_range':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s is outside the supported range (%3$s). Login is not tested with this version.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_without_security_updates':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s no longer receives security updates from its vendor and is outside the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_newer':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s is newer than the versions the Tuurio ID plugin is tested with (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_version_newer':
                /* translators: 1: Name of a product. */
                return __('No known change affects login, so there is nothing to do. Once this version of %1$s is tested, a Tuurio ID update will confirm it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_version_out_of_range':
                /* translators: 1: Name of a product, 3: Supported versions. */
                return __('Back up your website, then update %1$s to a supported version (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
}

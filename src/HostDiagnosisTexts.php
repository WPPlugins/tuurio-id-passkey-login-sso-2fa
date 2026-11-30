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
    public const NEXT_STEPS = array('plugins_found' => 'next_plugins_found', 'plugin_hooked_unknown' => 'next_plugin_hooked_unknown', 'sign_in_way_past' => 'next_sign_in_way_past', 'own_login_form' => 'next_own_login_form', 'foreign_sign_in_conflict' => 'next_foreign_sign_in_conflict', 'second_step' => 'next_second_step', 'second_step_not_asked' => 'next_second_step_not_asked', 'second_step_lock' => 'next_second_step_lock', 'security_headers_overwritten' => 'next_security_headers_overwritten', 'cache_ignores_cache_control' => 'next_cache_ignores_cache_control', 'password_lock_missing' => 'next_password_lock_missing', 'password_lock_overridden' => 'next_password_lock_overridden', 'password_lock_overridden_by' => 'next_password_lock_overridden', 'sessions_past_session' => 'next_sessions_past', 'sessions_past_session_by' => 'next_sessions_past', 'sessions_past_request' => 'next_sessions_past', 'sessions_past_request_by' => 'next_sessions_past', 'sessions_past_session_all' => 'next_sessions_past_all', 'sessions_past_session_by_all' => 'next_sessions_past_all', 'sessions_past_request_all' => 'next_sessions_past_all', 'sessions_past_request_by_all' => 'next_sessions_past_all', 'https_address_missing' => 'next_https_address_missing', 'https_admin_not_forced' => 'next_https_admin_not_forced', 'hsts_missing' => 'next_hsts_missing', 'hsts_not_checked' => 'next_hsts_not_checked', 'hsts_probe_failed' => 'next_hsts_not_checked', 'proxy_not_entered' => 'next_proxy_not_entered', 'certificate_check_hooked' => 'next_certificate_check', 'certificate_check_turned_off' => 'next_certificate_check', 'curl_missing' => 'next_curl_missing', 'periodic_checks_ok' => 'next_periodic_checks_server_cron', 'periodic_checks_not_scheduled' => 'next_periodic_checks_not_scheduled', 'periodic_checks_overdue' => 'next_periodic_checks_overdue', 'periodic_checks_overdue_cron_disabled' => 'next_periodic_checks_overdue', 'version_out_of_range' => 'next_version_out_of_range', 'version_without_security_updates' => 'next_version_out_of_range', 'registration_not_taken_over' => 'next_registration_not_taken_over', 'registration_marks' => 'next_registration_marks', 'shop_entry_waiting_room' => 'next_shop_entry_waiting_room', 'shop_self_registration' => 'next_shop_self_registration');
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
                /* translators: 1: Name of a plugin, 2: What its entry point does with new accounts, for example "Admit at once", 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s: registration integrated. "Continue with %3$s" appears in its form, and the accounts from it are connected. New accounts: %2$s (Settings → Sign-in on the website).', 'tuurio-id-passkey-login-sso-2fa');
            case 'registrations_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('The registrations of %1$s are integrated: "Continue with %2$s" appears in their forms, and the accounts from them are connected. No other plugin has a registration of its own.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a registration of its own that is not integrated (hooks: %2$s; accounts created without this plugin: %3$s). Accounts from it are not connected with %4$s; they are treated like every other account that is not connected.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_not_taken_over':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('If visitors should not register through the other plugin, switch its registration off. Otherwise its new accounts are not connected with %4$s when they are created. At their first sign-in with %4$s these people confirm their e-mail address or wait in the waiting room, depending on the settings for existing accounts.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks_none':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Every user role and user group (taxonomy) comes from WordPress or from an integrated registration.', 'tuurio-id-passkey-login-sso-2fa');
            case 'registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Roles that come neither from WordPress nor from an integrated registration: %1$s. User groups (taxonomies): %2$s. They can belong to a registration of another plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_registration_marks':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Find out which plugin adds them. The check "Plugins with a registration of their own" lists the candidates.', 'tuurio-id-passkey-login-sso-2fa');
            case 'shop_self_registration':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Whether the tenant at %1$s lets new customers register cannot be read by this plugin.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_shop_self_registration':
                /* translators: Placeholders as in the check's values; the last one is the name of the provider of the sign-in service, Tuurio. */
                return __('Allow the self-registration in the administration of the tenant at %1$s; without it new customers cannot register with %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_hooked_none':
                return __('No plugin outside the list of known plugins hooks into the WordPress sign-in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No active plugin is known to offer a way to sign in past %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked_none':
                return __('No active plugin is known to have a second step switched on that is skipped when people sign in through the sign-in service.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_none':
                return __('No active plugin is known to have a second step of its own switched on.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form_none':
                return __('No active plugin is known to show a sign-in form of its own that cannot show the e-mail-first sign-in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No active plugin is known to have a second step that cannot cope with a sign-in through %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'security_headers_overwritten_none':
                return __('No active plugin is known to overwrite the security headers this plugin sends on its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'cache_none_recognised':
                return __('No cache that ignores the Cache-Control header was found. A cache of the host that WordPress cannot see may still do so; if the sign-in shows old pages, ask your host.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_not_overridden':
                return __('No other plugin has let a password sign-in through that the lock had refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_none':
                return __('No active plugin is on the list of known plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugins_found':
                /* translators: 1: Number of plugins, 2: The name of the provider of the sign-in service, Tuurio. */
                return _n('%1$s active plugin can affect the sign-in through %2$s; it is named below with its effect and the next step.', '%1$s active plugins can affect the sign-in through %2$s; each is named below with its effect and the next step.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugins_found':
                return __('Nothing to do while the sign-in works. If it does not work as expected, follow the next step of the plugin concerned.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_hooked_unknown':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s is not on the list of known plugins but hooks into the WordPress sign-in (%2$s). Its effect on the sign-in through %3$s is not known and not tested.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_plugin_hooked_unknown':
                return __('If the sign-in does not work as expected, deactivate the other plugin for a test and send the support report to support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Sign-in that bypasses %2$s: %1$s offers its own way to sign in that does not go through the WordPress password check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Unless you need it, switch this way to sign in off in the settings of %1$s, or deactivate %1$s. Otherwise accounts connected with %2$s can sign in without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'own_login_form':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s shows a sign-in form of its own that cannot show the e-mail-first sign-in; there passwords of accounts connected with %2$s are refused on the server.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_own_login_form':
                return __('Link to the WordPress sign-in page instead of the form of the other plugin, or remove the form from your pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its second step on and cannot cope with a sign-in through another service such as %2$s. As long as it is on, the sign-in through %2$s is blocked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_foreign_sign_in_conflict':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor at %2$s and switch the second step of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a second step of its own switched on. As long as it is on, the sign-in through %2$s is blocked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has its two-factor authentication switched on. It asks for the second step at the WordPress password check, which a sign-in through %2$s skips. As long as it is on, the sign-in through %2$s is blocked on this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_not_asked':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the two-factor authentication of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the second step of %1$s off, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a second step of its own switched on. As long as it is on, nobody can sign in through %2$s on this website, no account can be connected and the setup cannot continue; people who are signed in stay signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_second_step_lock':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Choose one of the two: set up a second factor or a passkey at %2$s and switch the second step of %1$s off in the settings of %1$s, or deactivate one of the two plugins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_approved':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has tested this version.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_not-approved':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has not tested this version yet.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_group_unknown':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s does not know this plugin yet.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_decide':
                return __('Decide on the page of the plugin how to proceed.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_nothing':
                return __('You need to do nothing while the sign-in works.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_registration_integrated':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a registration form of its own; it offers "Continue with %2$s", and the accounts from it are connected with %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_registration_integrated':
                return __('Check on the page of the plugin whether new accounts from its form are admitted at once or wait for an administrator.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_registration_own':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s has a registration form of its own. Whoever registers there gets an account on your website that is not connected with %2$s at first. When the person later signs in through %2$s, they confirm their e-mail address or wait in the waiting room, depending on your settings.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_registration_own':
                /* translators: 1: Name of a plugin. */
                return __('If visitors should not register through %1$s, switch its registration off.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s can add a second sign-in step of its own. While that step is switched on, nobody can sign in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_second_step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('Set up a second factor or a passkey at %2$s and switch the second step of %1$s off, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_sign_in_way_past':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s offers a way to sign in that does not go through %2$s, so connected accounts can sign in without %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_sign_in_way_past':
                /* translators: 1: Name of a plugin. */
                return __('Unless you need it, switch this way to sign in off in the settings of %1$s, or deactivate %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_own_login_form':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s shows a sign-in form of its own that cannot offer the sign-in through %2$s; there the passwords of connected accounts are refused.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_own_login_form':
                /* translators: 1: Name of a plugin. */
                return __('Link to the sign-in page of your website instead of the form of %1$s, or remove the form from your pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_headers':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can overwrite the protective settings this plugin sends with its pages.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_headers':
                /* translators: 1: Name of a plugin. */
                return __('In the settings of %1$s, keep the protective settings that other plugins send.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_effect_unknown':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s changes how people sign in to WordPress. What that does to the sign-in through %2$s is not known and not tested.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_next_unknown':
                /* translators: 1: Name of a plugin. */
                return __('If the sign-in does not work as expected, deactivate %1$s for a test and write to support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sign-in':
                /* translators: 1: Name of a plugin. */
                return __('%1$s takes part in the sign-in to WordPress, for example with a form of its own, a CAPTCHA or lockouts after failed sign-ins.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_second-step':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s can add a second sign-in step of its own. While that step is switched on, nobody can sign in through %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_own-passkeys':
                /* translators: 1: Name of a plugin, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s offers passkeys of its own, next to those at %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_own-registration':
                /* translators: 1: Name of a plugin. */
                return __('%1$s has a registration form of its own.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sign-in-way-past':
                /* translators: 1: Name of a plugin. */
                return __('%1$s offers a way to sign in that does not go through the sign-in of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_remote-maintenance':
                /* translators: 1: Name of a plugin. */
                return __('%1$s allows remote maintenance, which works through an account of your website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_login-address':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes the address of the login page or of other pages of your website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_sessions':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes how people stay signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_headers':
                /* translators: 1: Name of a plugin. */
                return __('%1$s changes the protective settings that pages send to the browser.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_cache':
                /* translators: 1: Name of a plugin. */
                return __('%1$s keeps copies of pages to deliver them faster.', 'tuurio-id-passkey-login-sso-2fa');
            case 'mail_kind_locks-accounts':
                /* translators: 1: Name of a plugin. */
                return __('%1$s can delete or lock accounts.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_not_approved':
                /* translators: 1: Name of a plugin, 2: Its installed version, 3: The approved version, 4: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s is installed in version %2$s; together with %4$s it is tested up to version %3$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_unreadable':
                /* translators: 1: Name of a plugin, 2: The approved version, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('The installed version of %1$s cannot be read; together with %3$s it is tested up to version %2$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_decide_by':
                /* translators: 1: A date. */
                return __('Please decide by %1$s what to do about it.', 'tuurio-id-passkey-login-sso-2fa');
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
                return __('%1$s caches pages and ignores the Cache-Control header, so sign-in pages could be served from the cache.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_active':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The lock on password sign-ins for accounts connected with %1$s is active.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_missing':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The lock on password sign-ins is no longer active: another plugin removed it from the WordPress sign-in. Accounts connected with %1$s can currently sign in with a password.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_missing':
                return __('Deactivate the plugins that affect the sign-in one by one until this message disappears, and keep the plugin that caused it deactivated until its vendor fixes it.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden':
                /* translators: 1: Date and time. */
                return __('On %1$s another plugin let a password sign-in through that the lock had refused; it was refused again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'password_lock_overridden_by':
                /* translators: 1: Date and time, 2: Name of a plugin. */
                return __('On %1$s the plugin %2$s let a password sign-in through that the lock had refused; it was refused again.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_password_lock_overridden':
                return __('Check the sign-in settings of that plugin; send the support report to support if you cannot find the cause.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_none':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('No sign-in that bypassed %1$s was found.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s a request arrived with a session that did not begin through %2$s, for an account connected with %2$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s signed in an account connected with %3$s without %3$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s another plugin treated a visit as signed in to an account connected with %2$s, although nobody had signed in. The visit was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s treated a visit as signed in to an account connected with %3$s, although nobody had signed in. The visit was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_all':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s a request arrived with a session that did not begin through %2$s. The sign-in with the password of the website is switched off, so every account must sign in through %2$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_session_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s signed in an account without %3$s. The sign-in with the password of the website is switched off, so every account must sign in through %3$s. The request was treated as not signed in, and the session was ended.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_all':
                /* translators: 1: Date and time, 2: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s another plugin treated a visit as signed in to an account, although nobody had signed in. The sign-in with the password of the website is switched off, so every account must sign in through %2$s. The visit was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
            case 'sessions_past_request_by_all':
                /* translators: 1: Date and time, 2: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('On %1$s the plugin %2$s treated a visit as signed in to an account, although nobody had signed in. The sign-in with the password of the website is switched off, so every account must sign in through %3$s. The visit was treated as not signed in.', 'tuurio-id-passkey-login-sso-2fa');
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
                return __('This request came with forwarding headers (%1$s) from a server that is not entered as upstream server; the headers are ignored, and the IP address of the visitor is taken from the connection.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_proxy_not_entered':
                return __('If the website runs behind a proxy, load balancer or CDN, enter its address under trusted upstream servers in the settings; otherwise ask your host where the headers come from.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_untouched':
                return __('No plugin changes the certificate check for connections made by this website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_hooked':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('%1$s can change the certificate check for connections made by this website (%2$s). Connections to %3$s check certificates anyway.', 'tuurio-id-passkey-login-sso-2fa');
            case 'certificate_check_turned_off':
                /* translators: 1: Name of a plugin, 2: Names of hooks of WordPress, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('The certificate check for connections made by this website is turned off; %1$s hooks into it (%2$s). Connections to %3$s check certificates anyway and fail if that cannot be ensured.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_certificate_check':
                /* translators: 1: Name of a plugin, 3: The name of the provider of the sign-in service, Tuurio. */
                return __('Switch the certificate check back on in the settings of %1$s; if calls to %3$s fail, deactivate %1$s for a test.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_usable':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('Calls to %1$s go through the cURL extension of PHP, on which the plugin sets TLS 1.2 as the oldest version allowed.', 'tuurio-id-passkey-login-sso-2fa');
            case 'curl_missing':
                /* translators: 1: The name of the provider of the sign-in service, Tuurio. */
                return __('The cURL extension of PHP with TLS support is missing. Without it the plugin sends no call to %1$s, so nobody can sign in through %1$s.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_curl_missing':
                return __('Ask your host to enable the PHP cURL extension with TLS support.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok':
                return __('The regular checks run on time on the WordPress scheduler, which runs only when someone visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_ok_cron_disabled':
                return __('The regular checks run on time; the scheduler of WordPress is started by a scheduled task of the server (DISABLE_WP_CRON is set).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_server_cron':
                return __('Set up a scheduled task on the server (cron job) that calls wp-cron.php every few minutes, so that the regular checks also run when nobody visits the website.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_not_scheduled':
                return __('The regular checks are not scheduled on the scheduler of WordPress.', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_not_scheduled':
                return __('Deactivate and activate the plugin once to schedule the checks again; send the support report to support if this message stays.', 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue':
                /* translators: 1: Number of minutes. */
                return _n('The regular checks are %1$s minute overdue: the scheduler of WordPress has not run for more than two hours.', 'The regular checks are %1$s minutes overdue: the scheduler of WordPress has not run for more than two hours.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'periodic_checks_overdue_cron_disabled':
                /* translators: 1: Number of minutes. */
                return _n('The regular checks are %1$s minute overdue: DISABLE_WP_CRON is set, but no scheduled task of the server has started the scheduler of WordPress for more than two hours.', 'The regular checks are %1$s minutes overdue: DISABLE_WP_CRON is set, but no scheduled task of the server has started the scheduler of WordPress for more than two hours.', $count, 'tuurio-id-passkey-login-sso-2fa');
            case 'next_periodic_checks_overdue':
                return __('Set up a scheduled task on the server (cron job) that calls wp-cron.php every few minutes, or check the one you have; ask your host if you are unsure.', 'tuurio-id-passkey-login-sso-2fa');
            case 'plugin_not_active':
                /* translators: 1: Name of a plugin. */
                return __('%1$s is not active; there is nothing to check.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_ok':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s is within the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_out_of_range':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s is outside the supported range (%3$s); the sign-in is not tested with this version.', 'tuurio-id-passkey-login-sso-2fa');
            case 'version_without_security_updates':
                /* translators: 1: Name of a product, 2: Version, 3: Supported versions. */
                return __('%1$s %2$s no longer receives security updates from its vendor and lies outside the supported range (%3$s).', 'tuurio-id-passkey-login-sso-2fa');
            case 'next_version_out_of_range':
                /* translators: 1: Name of a product, 3: Supported versions. */
                return __('Update %1$s to a supported version (%3$s) after a backup.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return null;
    }
}

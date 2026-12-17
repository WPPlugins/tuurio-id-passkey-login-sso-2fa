<?php

/**
 * The texts of the page of the limits of the website: what the sign-in through Tuurio leaves open.
 *
 * Use cases UC-01 to UC-03 and UC-25. Requirements ANF-WP-416 and ANF-KERN-613 (every text through
 * the translation of WordPress, a note for translators before every text with a placeholder; the German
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
final class LimitsTexts
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the plugin's pages: the menu entry of the limits and residual risks.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_menu(): string
    {
        return __('Important notes', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the sentence below the heading of the limits, which says
     * what the page found on this website (ANF-KERN-634).
     *
     * @param int $attention How many limits need the administrator on this website.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_lead(int $attention): string
    {
        if (0 === $attention) {
            return __('The plugin protects login, but some things are outside its control. Nothing on this website needs your attention right now.', 'tuurio-id-passkey-login-sso-2fa');
        }
        return sprintf(
            /* translators: %s: A number. */
            _n('The plugin protects login, but some things are outside its control. On this website, %s item needs your attention.', 'The plugin protects login, but some things are outside its control. On this website, %s items need your attention.', $attention, 'tuurio-id-passkey-login-sso-2fa'),
            number_format_i18n($attention)
        );
    }
    /**
     * Returns a text of the plugin's pages: the heading above the limits that need the administrator or
     * are new (ANF-KERN-634 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_group(): string
    {
        return __('On this website', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the state of a limit on this website, said to a screen
     * reader in front of the limit.
     *
     * @param string $state `attention`, `ok` or `check`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_state(string $state): string
    {
        return match ($state) {
            'attention' => __('Needs your attention', 'tuurio-id-passkey-login-sso-2fa'),
            'ok' => __('OK', 'tuurio-id-passkey-login-sso-2fa'),
            'later' => __('Applies only when you change something', 'tuurio-id-passkey-login-sso-2fa'),
            default => __('For you to check', 'tuurio-id-passkey-login-sso-2fa'),
        };
    }
    /**
     * Returns a short text of a limit as it stands on this website: the line that names the state, or
     * the sentence of what the administrator can do (ANF-KERN-634 (1)).
     *
     * The full sentences of the limits are the core's; these say the same in one line for the page.
     *
     * @param string $id      The limit's identifier.
     * @param string $variant The key of the state: `found` or `none` (GR-05), `running` or `stopped`
     *                        (GR-04), `on`, `off` or `each_site` (GR-07), `unseen` (GR-10),
     *                        `switched_off` (GR-22).
     * @param string $part    `title`.
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     * @param string $names   What was found, for example the names of plugins; may be empty.
     *
     * @return string The text, translated; not escaped. An empty string for a limit without one.
     */
    public static function limits_site(string $id, string $variant, string $part, string $service, string $names = ''): string
    {
        $texts = match ($id . ':' . $variant) {
            'GR-05:found' => array(
                // translators: 2: Names of plugins.
                'title' => __('Login without Tuurio ID (plugins): %2$s', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'GR-05:none' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Login without %1$s: no known plugin', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            'GR-04:running' => array('title' => __('Regular checks are running', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-04:stopped' => array('title' => __('Regular checks are not running', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:on' => array('title' => __('New accounts are created automatically', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:off' => array('title' => __('General: automatic account creation off', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-07:each_site' => array('title' => __('New accounts: each site decides', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-22:switched_off' => array('title' => __('Two-person approval was auto-disabled', 'tuurio-id-passkey-login-sso-2fa')),
            'GR-10:unseen' => array(
                // translators: 1: The name of the sign-in service, for example Tuurio.
                'title' => __('Site can\'t see your %1$s tenant\'s admins', 'tuurio-id-passkey-login-sso-2fa'),
            ),
            default => array(),
        };
        $text = $texts[$part] ?? '';
        return str_contains($text, '%') ? sprintf($text, $service, $names) : $text;
    }
    /**
     * Returns a text of the plugin's pages: the mark of a limit that waits for its confirmation.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_new(): string
    {
        return __('New', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the label of the button of a limit, which leads to the
     * place where the administrator does what the limit advises.
     *
     * @param string $target  `diagnosis`, `plugins` (the diagnosis' tab of the other plugins), `sign_in` (the settings of the sign-in),
     *                        `security` (the settings of the security) or `tuurio` (the administration of the sign-in service).
     * @param string $service The name of the sign-in service (ANF-KERN-610).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_action(string $target, string $service): string
    {
        return match ($target) {
            'diagnosis' => __('Open the diagnostics', 'tuurio-id-passkey-login-sso-2fa'),
            'plugins' => __('Show the other plugins', 'tuurio-id-passkey-login-sso-2fa'),
            'sign_in' => __('Open "New accounts" settings', 'tuurio-id-passkey-login-sso-2fa'),
            'security' => __('Open the security settings', 'tuurio-id-passkey-login-sso-2fa'),
            // translators: 1: The name of the sign-in service, for example Tuurio.
            default => sprintf(__('Open the %1$s admin dashboard', 'tuurio-id-passkey-login-sso-2fa'), $service),
        };
    }
    /**
     * Returns a text of the plugin's pages: the line for an entry without a remedy.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_nothing_to_do(): string
    {
        return __('There is nothing you need to do.', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: one of the two questions every limit answers, worded like
     * the paragraph headings of the e-mails (ANF-KERN-634 (1), ANF-KERN-616).
     *
     * The keys are those of the core's texts the e-mails use; this page carries the two texts until the
     * core provides them.
     *
     * @param string $key `what_this_means` or `what_you_can_do`.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_question(string $key): string
    {
        return 'what_this_means' === $key ? __('What does this mean?', 'tuurio-id-passkey-login-sso-2fa') : __('What can you do?', 'tuurio-id-passkey-login-sso-2fa');
    }
    /**
     * Returns a text of the plugin's pages: the line that folds the limits in order or the limits that
     * apply only at a later change, with their number (ANF-KERN-634 (1a)).
     *
     * @param string $group `fine` or `later`.
     * @param int    $count The number of limits.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_folded(string $group, int $count): string
    {
        $number = number_format_i18n($count);
        if ('fine' === $group) {
            // translators: %s: A number.
            return sprintf(_n('%s more limitation needs no action on this website', '%s more limitations need no action on this website', $count, 'tuurio-id-passkey-login-sso-2fa'), $number);
        }
        // translators: %s: A number.
        return sprintf(_n('%s limitation applies only when you change something', '%s limitations apply only when you change something', $count, 'tuurio-id-passkey-login-sso-2fa'), $number);
    }
    /**
     * Returns a text of the setup: the line of its last step with the number of the limits that apply
     * to this website (ANF-KERN-634 (1), ANF-KERN-637 (c)).
     *
     * @param int $count The number of entries that apply.
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_applicable(int $count): string
    {
        // translators: 1: A number of entries.
        return sprintf(_n('%1$s login limitation applies to this website', '%1$s login limitations apply to this website', $count, 'tuurio-id-passkey-login-sso-2fa'), number_format_i18n($count));
    }
    /**
     * Returns a text of the plugin's pages: the notice while the limits wait for a confirmation (ANF-KERN-634 (1)).
     *
     * @return string The text, translated; not escaped.
     */
    public static function limits_pending(): string
    {
        return __('Please read the important notes about login limitations and confirm that you have read them.', 'tuurio-id-passkey-login-sso-2fa');
    }
}

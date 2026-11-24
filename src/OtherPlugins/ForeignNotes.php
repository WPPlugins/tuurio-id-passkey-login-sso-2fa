<?php

/**
 * The notes of other plugins' registration forms that no longer hold on the way through Tuurio.
 *
 * Use case UC-10 steps 1 and 4. Requirements ANF-WP-511 (the form of another plugin stays, the person
 * signs in through Tuurio and gets no password), ANF-WP-502 (d) (with the own password sign-in off the
 * form stays without a password) and ANF-WP-410 (the plugin calls no translation of another plugin).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\LoginPage;
use TuurioId\WordPress\Registrations\FormMarkup;
use TuurioId\WordPress\Registrations\WordPressRegistration;
/**
 * Changes those notes where WordPress translates them for the plugin that owns them.
 *
 * WordPress, WooCommerce and Dokan promise in their registration forms a mail with a link to set a
 * password. On the way through Tuurio that mail does not go out, so the note gives way to the note that
 * the person signs in through the sign-in service. The plugin does not look the foreign text up itself:
 * WordPress hands every translation to the filter `gettext_{domain}` together with the original English
 * text, and the note is known by that original. WooCommerce's notice after a registration is known the
 * same way: its translation is remembered when WooCommerce asks for it, and
 * {@see WooCommerceRegistration::success_notice()} compares the notice with what was remembered.
 *
 * The filters run for every text of their domain, also for all of WordPress's own, so the comparison of
 * the original comes first and everything else only after it matched.
 */
final class ForeignNotes
{
    /**
     * The original of the notes that promise a mail with a password link, by text domain.
     *
     * Checked in WordPress 7.1.4 (`wp-login.php:1181`), WooCommerce 11.2.1
     * (`templates/myaccount/form-login.php:99`) and Dokan Lite (`templates/account/vendor-registration.php:40`).
     *
     * @var array<string, string>
     */
    public const PASSWORD_MAIL = array('default' => 'Registration confirmation will be emailed to you.', 'woocommerce' => 'A link to set a new password will be sent to your email address.', 'dokan-lite' => 'A link to set a new password will be sent to your email address.');
    /**
     * The originals of WooCommerce's notice after a registration, which names a mail with access data
     * (WooCommerce 11.2.1 `includes/class-wc-form-handler.php:1381, 1383`).
     *
     * @var list<string>
     */
    public const CREATED = array('Your account was created successfully and a password has been sent to your email address.', 'Your account was created successfully. Your login details have been sent to your email address.');
    /**
     * The translations of {@see self::CREATED} WooCommerce asked for in this request.
     *
     * @var array<string, true>
     */
    private static array $created = array();
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hooks: one filter per text domain, with the last priority, so the plugin sees the
     * translation as the page will show it.
     */
    public static function register(): void
    {
        foreach (array_keys(self::PASSWORD_MAIL) as $domain) {
            add_filter('gettext_' . $domain, array(self::class, 'note'), \PHP_INT_MAX, 3);
        }
    }
    /**
     * Returns the note about the sign-in service instead of a note that promises a mail with a password
     * link, and remembers the translation of WooCommerce's notice after a registration; hooked into
     * `gettext_default`, `gettext_woocommerce` and `gettext_dokan-lite`.
     *
     * WooCommerce and Dokan escape the note where they print it; WordPress prints its own as it is, so
     * for WordPress's the note comes back escaped.
     *
     * @param mixed $translation The translation.
     * @param mixed $text        The original text.
     * @param mixed $domain      The text domain.
     *
     * @return mixed The translation, or the plugin's note.
     */
    public static function note(mixed $translation, mixed $text = '', mixed $domain = ''): mixed
    {
        if (!is_string($text) || !is_string($domain) || !is_string($translation)) {
            return $translation;
        }
        if ('woocommerce' === $domain && in_array($text, self::CREATED, \true)) {
            self::$created[$translation] = \true;
            return $translation;
        }
        if ((self::PASSWORD_MAIL[$domain] ?? null) !== $text || !did_action('init')) {
            return $translation;
        }
        $core = CoreServices::instance();
        if (!self::gives_way($core, $domain)) {
            return $translation;
        }
        $note = FormMarkup::tuurio_note($core);
        return 'default' === $domain ? esc_html($note) : $note;
    }
    /**
     * Tells whether a notice is WooCommerce's notice after a registration, in the translation WooCommerce
     * asked for in this request.
     *
     * @param string $notice The notice.
     *
     * @return bool True for that notice.
     */
    public static function is_created_notice(string $notice): bool
    {
        return isset(self::$created[$notice]);
    }
    /**
     * Tells whether the note of a family's form gives way: the plugin takes part in signing in, the form
     * is one the plugin changes, and either a sign-in through Tuurio is kept for it or the own password
     * sign-in is off, the two cases in which no mail with a password link goes out
     * ({@see FormMarkup::transform()}).
     *
     * @param CoreServices $core   The core's services.
     * @param string       $domain The text domain of the form's plugin.
     *
     * @return bool True if the note gives way.
     */
    private static function gives_way(CoreServices $core, string $domain): bool
    {
        if (!LoginPage::active($core)) {
            return \false;
        }
        if ('default' === $domain) {
            return !is_multisite() && (bool) get_option('users_can_register') && (null !== WordPressRegistration::begun() || !$core->paths->passwordSignInIsOn());
        }
        return !is_user_logged_in() && !\TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::suspended() && (null !== \TuurioId\WordPress\OtherPlugins\WooCommerceRegistration::begun() || !$core->paths->passwordSignInIsOn());
    }
}

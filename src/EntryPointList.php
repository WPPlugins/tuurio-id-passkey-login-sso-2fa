<?php

/**
 * The entry points of the website for the core: where a sign-in with the sign-in service can begin.
 *
 * Use cases UC-02 and UC-10. Requirements ANF-KERN-144 (the entry point is bound to the sign-in at its
 * start), ANF-KERN-607 (settings per entry point) and ANF-WP-102 (accounts the plugin creates from the
 * entry point of another plugin get the role that entry point names ({@see OtherPlugins\Additions::entry_points()}),
 * the others WordPress's `default_role`).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\EntryPoints;
use TuurioId\WordPress\Pages\Markup;
/**
 * Reports the entry points that exist on the website right now and reads the one a form of the plugin
 * names.
 *
 * Up to three entry points exist: the sign-in of WordPress; the registration form while the registration
 * is on (not in a network, where `wp-signup.php` takes its place), that of another plugin while it takes the
 * registration over, otherwise WordPress's; and the entry points of other active plugins
 * ({@see OtherPlugins\Additions}). A form of the plugin names its entry point in the field
 * {@see self::FIELD}; only an entry point reported at that moment is passed on, so a form cannot name one
 * the website does not have (ANF-KERN-144). The entry point is no protection, which the settings say
 * (ANF-KERN-607).
 */
final class EntryPointList implements EntryPoints
{
    /**
     * The entry point of WordPress's own sign-in.
     */
    public const WORDPRESS = 'wordpress';
    /**
     * The entry point of WordPress's own registration form (`wp-login.php?action=register`), whose accounts
     * WordPress creates (ANF-WP-511).
     */
    public const WORDPRESS_REGISTRATION = 'wordpress-registration';
    /**
     * Name of the hidden field with which a form of the plugin names its entry point.
     */
    public const FIELD = 'tuurio-id-entry';
    /**
     * {@inheritDoc}
     *
     * A plugin that takes the registration of WordPress over gives its entry point in place of WordPress's
     * ({@see OtherPlugins\Additions::registration_entry_point()}); further plugins add theirs after it
     * ({@see OtherPlugins\Additions::entry_points()}).
     */
    public function entryPoints(): array
    {
        // The first request takes over settings at plugins_loaded. Keep all entry points and their
        // account rules available then, but only translate their descriptions from init onwards.
        $describe = did_action('init') > 0;
        $points = array(new EntryPointInfo(self::WORDPRESS, $describe ? __('WordPress login', 'tuurio-id-passkey-login-sso-2fa') : self::WORDPRESS, \TuurioId\WordPress\Plugin::ACCOUNT_POOL));
        $taken_over = \TuurioId\WordPress\OtherPlugins\Additions::registration_entry_point();
        if (null !== $taken_over) {
            $points[] = $taken_over;
        } elseif (!is_multisite() && get_option('users_can_register')) {
            // WordPress creates the account with its role and the fields of other plugins (ANF-WP-511).
            $points[] = new EntryPointInfo(self::WORDPRESS_REGISTRATION, $describe ? __('WordPress registration', 'tuurio-id-passkey-login-sso-2fa') : self::WORDPRESS_REGISTRATION, \TuurioId\WordPress\Plugin::ACCOUNT_POOL, null, null, \true, $describe ? \TuurioId\WordPress\Registrations\WordPressRegistration::facts() : array());
        }
        return array(...$points, ...\TuurioId\WordPress\OtherPlugins\Additions::entry_points());
    }
    /**
     * Reads the entry point a submitted form of the plugin names.
     *
     * @return string|null The identifier, or null if the form names none or one the website does not
     *                     report now.
     */
    public static function posted(): ?string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read after the form's nonce was checked; the value only chooses among the reported entry points.
        $entry = isset($_POST[self::FIELD]) && is_string($_POST[self::FIELD]) ? sanitize_key(wp_unslash($_POST[self::FIELD])) : '';
        if ('' === $entry) {
            return null;
        }
        foreach ((new self())->entryPoints() as $point) {
            if ($point->id === $entry) {
                return $entry;
            }
        }
        return null;
    }
    /**
     * {@inheritDoc}
     *
     * The sign-in page of WordPress and its registration form (ANF-WP-511): both follow the settings of the
     * site in the tab "New accounts" and have no setting of their own (ANF-KERN-607). The registration
     * form is named also while the registration is off or another plugin takes it over, so that a value
     * an earlier version stored for it is taken over on the update.
     */
    public function systemEntryPoints(): array
    {
        return array(self::WORDPRESS, self::WORDPRESS_REGISTRATION);
    }
    /**
     * Returns the entry points of another plugin that the list reports now, for the tab of the plugin
     * on the page "Other plugins" (ANF-WP-211, ANF-WP-516 (a)): the entry point of the family the
     * plugin belongs to ({@see OtherPlugins\Families::ENTRY_POINTS}).
     *
     * @param string $id The identifier of the plugin, as the page "Other plugins" names it.
     *
     * @return list<string> The identifiers; empty for a plugin without an entry point of its own.
     */
    public static function of_plugin(string $id): array
    {
        $family = \TuurioId\WordPress\OtherPlugins\Families::family_of($id);
        $entry = null === $family ? null : \TuurioId\WordPress\OtherPlugins\Families::ENTRY_POINTS[$family] ?? null;
        return null !== $entry && in_array($entry, self::reported(), \true) ? array($entry) : array();
    }
    /**
     * Returns the identifiers of the entry points the list reports now.
     *
     * @return list<string> The identifiers, in the order of the list.
     */
    private static function reported(): array
    {
        return array_map(static fn(EntryPointInfo $point): string => $point->id, (new self())->entryPoints());
    }
    /**
     * Returns the hidden field with which a form names its entry point.
     *
     * @param string $entry The entry point, one of the constants of this class.
     *
     * @return string The markup.
     */
    public static function field(string $entry): string
    {
        return Markup::hidden(self::FIELD, $entry);
    }
}

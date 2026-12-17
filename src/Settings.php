<?php

/**
 * The plugin's settings in the options of WordPress, as raw values.
 *
 * Use cases UC-01, UC-02, UC-08, UC-12 and UC-17. Requirements ANF-KERN-615 (one write path that
 * reads the stored state fresh and changes only the fields of the operation), ANF-KERN-142 and
 * ANF-KERN-602 (null removes a setting), ANF-KERN-607 (settings of the areas as maps), ANF-WP-410 (3)
 * (every setting registered with a clean-up per field), ANF-WP-112 (in a network the settings hold
 * for the whole network), ANF-KERN-206, ANF-KERN-404, ANF-KERN-430, ANF-KERN-601 and ANF-KERN-602
 * (consent and access data, the client secret in its encrypted form, in one write), ANF-WP-102 and
 * ANF-KERN-607 (the default role of new accounts is fixed to WordPress's `default_role`).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SettingsSource;
/**
 * Keeps every setting in an option of its own, as JSON, so that a write changes only its fields.
 *
 * Reading goes to the options table itself, past the object cache. Writing stores or removes the
 * fields of one operation in one transaction and clears their cache afterwards; a field another
 * request stored meanwhile is not touched, because no other option is written. The options are not
 * loaded with every request. In a network the options of the main site hold the settings, so every
 * site reads the same ones (ANF-WP-112). The values are checked by the core's Settings module; here
 * they are only kept in their type: integer, boolean, string, list of strings, or map from text to
 * an integer, a boolean or a string. A list is stored as a JSON array and a map as a JSON object, so
 * reading tells them apart.
 */
final class Settings implements SettingsSource
{
    /**
     * Prefix of the options; the setting's name follows it.
     */
    public const OPTION_PREFIX = 'tuurio_id_setting_';
    /**
     * Group under which the options are registered.
     */
    public const GROUP = 'tuurio_id';
    /**
     * Form of a setting's name; the option's name stays well within the 191 characters of WordPress.
     */
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/D';
    /**
     * Names of the settings the core stores (the field names of `CoreSettings`), each registered
     * with its clean-up.
     */
    public const FIELDS = array('tenant_domain', 'client_id', 'password_login_for_unlinked', 'session_max_seconds_without_backend', 'session_idle_seconds_without_backend', 'session_max_seconds_with_backend', 'session_idle_seconds_with_backend', 'trusted_proxies', 'hardening_sign_in', 'hardening_recovery', 'hardening_emergency_access', 'hardening_second_admin', 'consent_at', 'consent_account', 'consent_pool', 'client_secret', 'setup_id', 'connection_checked', 'auto_link_unlinked', 'auto_create_accounts', 'default_role', 'entry_auto_create_accounts', 'entry_default_role', 'four_eyes_approval', 'waiting_room_hourly_limit', 'support_contact', 'mail_site_name', 'mail_logo', 'mail_color', 'mail_footer', 'mail_imprint', 'mail_sender_none', 'mail_sender_later', 'mail_sender_notice', 'setup_completed', 'password_login_preset_off', 'registered_client_id', 'registered_redirect_uris', 'registered_post_logout_uris', 'registered_back_channel_logout_uri', 'tenant_admin_url', 'tenant_plan', 'tenant_id', 'tenant_id_conflict', 'previous_client_id', 'system_entries_taken_over', 'entries_update_note');
    /**
     * Name of the core's setting of the default role of new accounts, per area and pool.
     */
    public const DEFAULT_ROLE = 'default_role';
    /**
     * Name of the core's setting of the default role per entry point.
     */
    public const ENTRY_DEFAULT_ROLE = 'entry_default_role';
    /**
     * {@inheritDoc}
     *
     * The default role of new accounts is not a setting of the plugin in WordPress but WordPress's own
     * setting `default_role` (ANF-WP-102, ANF-KERN-607 "fixed default role"): reading reports it for
     * every site in place of what is stored, and reports no role per entry point, so that every entry
     * point follows its preset or the site. Values stored by an earlier version, or by a form or file,
     * stay in the table and have no effect. The role is still checked for backend access before every
     * creation (ANF-WP-101, ANF-KERN-116).
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function read(): array
    {
        $settings = $this->read_as_stored();
        unset($settings[self::ENTRY_DEFAULT_ROLE]);
        $settings[self::DEFAULT_ROLE] = \TuurioId\WordPress\Roles::fixed_roles();
        return $settings;
    }
    /**
     * Reads the settings as they are stored, without putting the role of WordPress in place.
     *
     * The entry point update removes a role stored by an earlier version that {@see self::read()}
     * does not report (ANF-KERN-607). The personal data export checks the connection without
     * invoking role filters after the database read (UC-26, ANF-KERN-610).
     *
     * @return array<string, mixed> The stored settings by name.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    public function read_as_stored(): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read past the object cache (ANF-KERN-615).
        $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT option_name, option_value FROM %i WHERE option_name LIKE %s', self::table(), $wpdb->esc_like(self::OPTION_PREFIX) . '%'));
        $settings = array();
        foreach ($rows as $row) {
            if (!is_string($row['option_name'] ?? null) || !is_string($row['option_value'] ?? null)) {
                continue;
            }
            $name = substr($row['option_name'], strlen(self::OPTION_PREFIX));
            $value = self::decode($row['option_value']);
            if (1 === preg_match(self::NAME_PATTERN, $name) && null !== $value) {
                $settings[$name] = $value;
            }
        }
        return $settings;
    }
    /**
     * {@inheritDoc}
     *
     * If the database cannot store the settings, the transaction throws a `\RuntimeException` and
     * none of them changed.
     *
     * @param array<string, mixed> $fields New values by setting name; null removes the setting.
     *
     * @throws \InvalidArgumentException If a name has another form or a value another type; then
     *                                   nothing is stored.
     */
    public function write(array $fields): void
    {
        $encoded = array();
        foreach ($fields as $name => $value) {
            if (1 !== preg_match(self::NAME_PATTERN, $name)) {
                throw new \InvalidArgumentException('Not the name of a setting of the plugin');
            }
            $json = null === $value ? null : self::encode($value);
            if ('' === $json) {
                throw new \InvalidArgumentException('A value of a setting of another type');
            }
            $encoded[self::OPTION_PREFIX . $name] = $json;
        }
        if (array() === $encoded) {
            return;
        }
        try {
            \TuurioId\WordPress\Database::transaction(function () use ($encoded): void {
                global $wpdb;
                foreach ($encoded as $option => $json) {
                    // A removed setting keeps its row with an empty value, which reads as not stored, so that
                    // add_option() of another way never finds it missing ({@see self::ensure_rows()}).
                    $stored = $json ?? '';
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One option per field, written in one transaction; the cache is cleared afterwards (ANF-KERN-615, ANF-KERN-602).
                    $written = $wpdb->query($wpdb->prepare("INSERT INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'off') ON DUPLICATE KEY UPDATE option_value = %s", self::table(), $option, $stored, $stored));
                    if (\false === $written) {
                        throw new \RuntimeException('The settings could not be stored');
                    }
                }
            });
        } finally {
            foreach (array_keys($encoded) as $option) {
                wp_cache_delete($option, 'options');
            }
            wp_cache_delete('notoptions', 'options');
        }
    }
    /**
     * Returns the options table that holds the settings: in a network the one of the main site.
     *
     * @return string The table's name.
     */
    public static function table(): string
    {
        global $wpdb;
        return is_multisite() ? $wpdb->get_blog_prefix(get_main_site_id()) . 'options' : $wpdb->options;
    }
    /**
     * Registers every setting with its clean-up (ANF-WP-410 (3)); hooked into `init`.
     *
     * The plugin writes the options only through {@see self::write()}, straight into the table and
     * after the core's checks (ANF-KERN-608, ANF-KERN-615: linked account, renewed sign-in, four-eyes
     * approval). Every other way to the options goes through `update_option()` or `add_option()`,
     * which apply this clean-up: WordPress's page of all options (`options.php`), the REST settings,
     * WP-CLI and other plugins. Such a write changes no setting, so the core's checks cannot be
     * passed by, and it writes nothing at all, so that it cannot put back a value it read before a
     * protected change committed (ANF-KERN-615): `update_option()` stops before it writes
     * ({@see self::keep_old()}), and `add_option()` finds the row of every setting in place
     * ({@see self::ensure_rows()}), so it adds nothing. The clean-up {@see self::keep_stored()} stays
     * as a second line for a row that is missing all the same.
     */
    public static function register(): void
    {
        foreach (self::FIELDS as $name) {
            add_filter('pre_update_option_' . self::OPTION_PREFIX . $name, array(self::class, 'keep_old'), \PHP_INT_MAX, 2);
            register_setting(self::GROUP, self::OPTION_PREFIX . $name, array('type' => 'string', 'sanitize_callback' => array(self::class, 'keep_stored'), 'show_in_rest' => \false));
        }
    }
    /**
     * Stops `update_option()` of a setting before it writes: answers the value WordPress holds as the
     * old one, so that WordPress finds nothing to change and writes nothing (ANF-KERN-615,
     * ANF-KERN-608); hooked into `pre_update_option_<option>` with the last priority.
     *
     * WordPress cleans the new value before it reads the old one (WordPress 7.1 `option.php`, lines
     * 886, 887 and 901 to 925); answering the cleaned value would write back what was read before a
     * protected change committed in between. Answering the old value writes nothing, whatever the old
     * value is.
     *
     * @param mixed $value     The value another way tries to store; not used.
     * @param mixed $old_value The value WordPress holds as the old one.
     *
     * @return mixed The old value.
     */
    public static function keep_old(mixed $value, mixed $old_value): mixed
    {
        unset($value);
        return $old_value;
    }
    /**
     * Creates the row of every setting that has none, with an empty value, which reads as not stored
     * (ANF-KERN-615); called when the tables are installed or brought up to date.
     *
     * With every row in place, `add_option()` of another way finds the option and adds nothing
     * (WordPress 7.1 `option.php`, line 1123), so it cannot overwrite a value a protected change
     * stores at the same time; {@see self::write()} keeps the row when it removes a setting.
     *
     * @throws \RuntimeException If a row cannot be added.
     */
    public static function ensure_rows(): void
    {
        global $wpdb;
        foreach (self::FIELDS as $name) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Adds only a missing row; an existing value stays.
            if (\false === $wpdb->query($wpdb->prepare("INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, '', 'off')", self::table(), self::OPTION_PREFIX . $name))) {
                throw new \RuntimeException('The rows of the settings could not be added');
            }
        }
        wp_cache_delete('notoptions', 'options');
    }
    /**
     * Cleans a value written to a setting's option past the plugin: keeps the value the table holds
     * (ANF-KERN-608, ANF-KERN-615, ANF-WP-410 (3)).
     *
     * Called by WordPress as the clean-up of every registered setting (`sanitize_option_<option>`),
     * which names the option through the running filter. The value given is ignored: the option keeps
     * exactly what the current site's options table holds, read past the cache; an option that is not
     * stored gets an empty string, which reads as not stored ({@see self::read()}). So
     * `update_option()` finds nothing to change, and `add_option()` stores nothing that counts.
     *
     * @param mixed $value The value another way tries to store; not used.
     *
     * @return string The stored value, or an empty string.
     *
     * @throws \RuntimeException If the table cannot be read; then the other way stores nothing, rather
     *                           than an empty value or another query's answer.
     */
    public static function keep_stored(mixed $value): string
    {
        global $wpdb;
        unset($value);
        $filter = (string) current_filter();
        $prefix = 'sanitize_option_' . self::OPTION_PREFIX;
        $name = str_starts_with($filter, $prefix) ? substr($filter, strlen($prefix)) : '';
        if (!in_array($name, self::FIELDS, \true)) {
            return '';
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- What the table holds, past the cache, so that a stale cache cannot become the stored value.
        $stored = \TuurioId\WordPress\Database::value($wpdb->prepare('SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::OPTION_PREFIX . $name));
        return is_string($stored) ? $stored : '';
    }
    /**
     * Tells whether a stored value has the form the settings keep: JSON of a value of a type the
     * settings keep.
     *
     * @param mixed $value The value to store.
     *
     * @return string The value, or an empty string, which counts as not stored, for anything else.
     */
    public static function sanitize_stored(mixed $value): string
    {
        return is_string($value) && null !== self::decode($value) ? $value : '';
    }
    /**
     * Encodes a value as the JSON an option holds.
     *
     * @param mixed $value The value.
     *
     * @return string The JSON; an empty string for a value of another type.
     */
    private static function encode(mixed $value): string
    {
        if (is_int($value) || is_bool($value) || is_string($value)) {
            return (string) wp_json_encode($value);
        }
        if (!is_array($value)) {
            return '';
        }
        if (array_is_list($value)) {
            foreach ($value as $item) {
                if (!is_string($item)) {
                    return '';
                }
            }
            return (string) wp_json_encode($value);
        }
        foreach ($value as $item) {
            if (!is_int($item) && !is_bool($item) && !is_string($item)) {
                return '';
            }
        }
        return (string) wp_json_encode((object) $value);
    }
    /**
     * Decodes the JSON of an option into a value of a type the settings keep.
     *
     * A JSON array becomes a list of strings, a JSON object a map; anything else counts as not
     * stored.
     *
     * @param string $json The stored JSON.
     *
     * @return int|bool|string|array<int|string, int|bool|string>|null The value, or null for one of
     *                                                                  another type.
     */
    private static function decode(string $json): int|bool|string|array|null
    {
        $value = json_decode($json);
        if (is_int($value) || is_bool($value) || is_string($value)) {
            return $value;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                if (!is_string($item)) {
                    return null;
                }
            }
            return $value;
        }
        if (!$value instanceof \stdClass) {
            return null;
        }
        $map = array();
        foreach (get_object_vars($value) as $key => $item) {
            if (!is_int($item) && !is_bool($item) && !is_string($item)) {
                return null;
            }
            $map[$key] = $item;
        }
        return $map;
    }
}

<?php

/**
 * Removing every piece of data the plugin stored, when the plugin is removed.
 *
 * Use case UC-05 (steps 3, 5, 6, F1, F3). Requirements ANF-KERN-629 (links, waiting room, open
 * requests, settings, access data and log of the plugin are deleted; website accounts stay),
 * ANF-WP-407 (3) (removing the plugin through `uninstall.php` deletes all its data), ANF-WP-113
 * (the plugin's tables, once for the whole network) and ANF-KERN-633 (never incomplete without
 * notice).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\PluginDataRemoval;
/**
 * Deletes the plugin's tables, options, network options, transients, user meta and scheduled events.
 *
 * Everything the plugin stores carries its prefix {@see Plugin::PREFIX}: the tables (links,
 * short-lived and durable entries, the records of sessions, the log), the options of the settings
 * with the access data, the network option of the table layout, user meta and the hooks of its
 * scheduled events. Its transients carry the prefix too, but WordPress stores a transient under a
 * name with a prefix of its own in front, and its time limit under a second name; those stored names
 * count as the plugin's as well ({@see self::STORED_PREFIXES}), on a site and for the whole network
 * (ANF-KERN-629: nothing of the plugin stays). In a network the options and the scheduled events of
 * every site are removed as well. Website accounts, their sessions of WordPress and data of other plugins stay. MySQL commits
 * before every removal of a table, so the steps cannot form one transaction; each step runs, also
 * after a failed one, and afterwards one exception names every kind of data that could not be
 * removed, so the core can report it (ANF-KERN-633). Removing when nothing is stored is not an
 * error.
 */
final class DataRemoval implements PluginDataRemoval
{
    /**
     * What a name of an option or network option of the plugin begins with: the plugin's prefix, and
     * the prefix behind each prefix under which WordPress stores a transient and its time limit, for
     * one site (`_transient_`) and for the whole installation (`_site_transient_`).
     *
     * One definition for finding and for the check afterwards, so a kind of stored name is never
     * removed without being checked or checked without being removed.
     */
    private const STORED_PREFIXES = array(\TuurioId\WordPress\Plugin::PREFIX, '_transient_' . \TuurioId\WordPress\Plugin::PREFIX, '_transient_timeout_' . \TuurioId\WordPress\Plugin::PREFIX, '_site_transient_' . \TuurioId\WordPress\Plugin::PREFIX, '_site_transient_timeout_' . \TuurioId\WordPress\Plugin::PREFIX);
    /**
     * {@inheritDoc}
     *
     * The core calls it only after it ended every session that began through Tuurio
     * (ANF-KERN-629), so no session of WordPress still refers to a removed record.
     *
     * @throws \RuntimeException If some data could not be removed; the message names what.
     */
    public function removeAllData(): void
    {
        $failed = array();
        foreach (array('tables' => static fn(): bool => self::remove_tables(), 'options' => static fn(): bool => self::for_every_site(static fn(): bool => self::remove_site_data()), 'network options' => static fn(): bool => self::remove_network_options(), 'user meta' => static fn(): bool => self::remove_user_meta()) as $what => $step) {
            try {
                if (!$step()) {
                    $failed[] = $what;
                }
            } catch (\Throwable $failure) {
                unset($failure);
                $failed[] = $what;
            }
        }
        if (array() !== $failed) {
            throw new \RuntimeException('The plugin data could not be removed completely: ' . esc_html(implode(', ', $failed)));
        }
    }
    /**
     * Removes everything; the entry point for `uninstall.php` (ANF-WP-407 (3)).
     *
     * @throws \RuntimeException If some data could not be removed; the message names what.
     */
    public static function remove_everything(): void
    {
        (new self())->removeAllData();
    }
    /**
     * Drops the plugin's tables, those of the current layout and those of earlier ones.
     *
     * @return bool True if none of them exists afterwards.
     */
    private static function remove_tables(): bool
    {
        global $wpdb;
        $removed = \true;
        foreach (array_merge(\TuurioId\WordPress\Schema::TABLES, \TuurioId\WordPress\Schema::OBSOLETE_TABLES) as $name) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- The plugin's own table is removed with the plugin (ANF-KERN-629).
            if (\false === $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', \TuurioId\WordPress\Schema::table($name)))) {
                $removed = \false;
            }
        }
        return $removed;
    }
    /**
     * Removes the plugin's options, transients and scheduled events of the current site.
     *
     * A transient is stored as two options, the value and its time limit, on a single site also one
     * kept for the whole installation; all of them are options with a name of
     * {@see self::STORED_PREFIXES}. The options are deleted through WordPress, so its caches forget
     * them as well.
     *
     * @return bool True if no option or transient of the plugin and no scheduled event of it is left on
     *              the site.
     */
    private static function remove_site_data(): bool
    {
        global $wpdb;
        foreach (self::names($wpdb->options, 'option_name', self::STORED_PREFIXES) as $option) {
            delete_option($option);
        }
        foreach (self::plugin_hooks() as $hook) {
            wp_unschedule_hook($hook);
        }
        $left = array_merge(self::names($wpdb->options, 'option_name', self::STORED_PREFIXES), self::plugin_hooks());
        return array() === $left;
    }
    /**
     * Lists the hooks of the current site's scheduled events that carry the plugin's prefix.
     *
     * @return list<string> The hooks, each once.
     */
    private static function plugin_hooks(): array
    {
        $hooks = array();
        $crons = _get_cron_array();
        foreach ($crons as $events) {
            foreach (array_keys($events) as $hook) {
                if (str_starts_with($hook, \TuurioId\WordPress\Plugin::PREFIX)) {
                    $hooks[$hook] = \true;
                }
            }
        }
        return array_keys($hooks);
    }
    /**
     * Runs a step on every site: in a network on each site in turn, otherwise once.
     *
     * @param callable(): bool $step The step for the current site.
     *
     * @return bool True if the step succeeded on every site.
     */
    private static function for_every_site(callable $step): bool
    {
        if (!is_multisite()) {
            return $step();
        }
        $done = \true;
        foreach (get_sites(array('fields' => 'ids', 'number' => 0)) as $site_id) {
            switch_to_blog((int) $site_id);
            try {
                $done = $step() && $done;
            } finally {
                restore_current_blog();
            }
        }
        return $done;
    }
    /**
     * Removes the plugin's network options, such as the version of the table layout, and its
     * transients kept for the whole network, which WordPress stores as network options; on a single
     * site WordPress keeps them as options, which {@see self::remove_site_data()} removes.
     *
     * @return bool True if none is left.
     */
    private static function remove_network_options(): bool
    {
        global $wpdb;
        if (!is_multisite()) {
            return \true;
        }
        foreach (self::rows($wpdb->sitemeta, 'meta_key', 'site_id', self::STORED_PREFIXES) as [$key, $network]) {
            delete_network_option($network, $key);
        }
        return array() === self::names($wpdb->sitemeta, 'meta_key', self::STORED_PREFIXES);
    }
    /**
     * Removes the plugin's user meta of every account; the accounts themselves stay.
     *
     * @return bool True if none is left.
     */
    private static function remove_user_meta(): bool
    {
        global $wpdb;
        foreach (array_unique(self::names($wpdb->usermeta, 'meta_key')) as $key) {
            delete_metadata('user', 0, $key, '', \true);
        }
        return array() === self::names($wpdb->usermeta, 'meta_key');
    }
    /**
     * Lists the names in a column of a table of WordPress that begin with one of the given prefixes.
     *
     * @param string   $table    The table.
     * @param string   $column   The column of the names.
     * @param string[] $prefixes What a name of the plugin begins with in this table; the plugin's
     *                           prefix alone where WordPress stores no transients.
     *
     * @phpstan-param list<string> $prefixes
     *
     * @return list<string> The names.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function names(string $table, string $column, array $prefixes = array(\TuurioId\WordPress\Plugin::PREFIX)): array
    {
        return array_map(static fn(array $row): string => $row[0], self::rows($table, $column, $column, $prefixes));
    }
    /**
     * Reads the rows of a table of WordPress whose name column begins with one of the given prefixes.
     *
     * One query per prefix, each with the prefix as the fixed beginning of the pattern, so the
     * database compares exactly as it does for the plugin's prefix alone and a name of another plugin
     * that only contains the prefix somewhere is never found.
     *
     * @param string   $table    The table.
     * @param string   $column   The column of the names.
     * @param string   $second   A second column to read with it.
     * @param string[] $prefixes What a name of the plugin begins with in this table.
     *
     * @phpstan-param list<string> $prefixes
     *
     * @return list<array{0: string, 1: int}> Name and the second column as a number, per row.
     *
     * @throws \RuntimeException If the database reports an error.
     */
    private static function rows(string $table, string $column, string $second, array $prefixes): array
    {
        global $wpdb;
        $found = array();
        foreach ($prefixes as $prefix) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The names are read past every cache, to find everything the plugin stored (ANF-KERN-629).
            $rows = \TuurioId\WordPress\Database::rows($wpdb->prepare('SELECT %i AS name, %i AS second FROM %i WHERE %i LIKE %s', $column, $second, $table, $column, $wpdb->esc_like($prefix) . '%'));
            foreach ($rows as $row) {
                if (is_string($row['name'] ?? null)) {
                    $found[] = array($row['name'], is_numeric($row['second'] ?? null) ? (int) $row['second'] : 0);
                }
            }
        }
        return $found;
    }
}

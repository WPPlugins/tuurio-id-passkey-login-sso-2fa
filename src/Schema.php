<?php

/**
 * The binding's own tables in the WordPress database.
 *
 * Use cases UC-05, UC-08, UC-10, UC-11, UC-12, UC-13, UC-14, UC-21, UC-26 and UC-40. Requirements
 * ANF-WP-113 (the core's data in tables of their own, with unique keys the database enforces and
 * rows that can be locked, once per installation in a network), ANF-WP-414 (the log in a table of
 * its own, times in UTC), ANF-KERN-102, ANF-KERN-129 (details per link), ANF-KERN-136 and
 * ANF-KERN-631 (every field of a log entry in a column of its own); the tables
 * carry a version and change only through a step at an update.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Creates and upgrades the tables and names them.
 *
 * Identifiers, keys and stored values are binary columns, so the database compares them byte for
 * byte, as the core requires: WordPress creates its own tables with a collation that
 * ignores letter case and accents, under which `Person-A` and `person-a` would collide. Every table
 * uses InnoDB, because the stores rely on transactions and row locks; a table in another engine
 * counts as missing. The tables lie under the base prefix, so a network has them once.
 */
final class Schema
{
    /**
     * Version of the table layout; raised with every change of it.
     */
    public const VERSION = 2;
    /**
     * Network option that holds the version of the installed layout.
     */
    public const VERSION_OPTION = 'tuurio_id_schema_version';
    /**
     * Short names of the tables, as {@see self::table()} takes them.
     */
    public const TABLES = array('links', 'short_lived', 'sessions', 'session_keys', 'durable', 'audit_log');
    /**
     * Short names of tables of earlier layouts that the current layout no longer has.
     *
     * Layout 1 kept the log as level, event and context in one JSON text (table `log`); layout 2
     * keeps every field of the core's log entry in a column of its own (`audit_log`, ANF-KERN-631).
     * The old entries are not carried over: their fields cannot be told apart reliably, and the
     * plugin had no installations with real users before layout 2.
     */
    public const OBSOLETE_TABLES = array('log');
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the full name of a table.
     *
     * @param string $name A short name from {@see self::TABLES}.
     *
     * @return string The name with the installation's base prefix.
     */
    public static function table(string $name): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'tuurio_id_' . $name;
    }
    /**
     * Creates the tables or brings them to the current layout, and records the version.
     *
     * Runs on activation and from {@see self::upgrade()}. `dbDelta()` creates missing tables and adds
     * missing columns and keys to existing ones, so a layout of an earlier version gets the new
     * columns with its rows kept; the tables of {@see self::OBSOLETE_TABLES} are removed. The version
     * is recorded only when every table exists in InnoDB afterwards, so a failed attempt is repeated
     * on the next request.
     *
     * @return list<string> Short names of the tables that are missing or not in InnoDB afterwards;
     *                      empty on success.
     */
    public static function install(): array
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta(self::statements());
        foreach (self::OBSOLETE_TABLES as $name) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- A table of an earlier layout of the plugin itself is removed at the update.
            $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', self::table($name)));
        }
        $missing = self::missing_tables();
        if (array() === $missing) {
            // Every setting has its row, so that add_option() of another way adds nothing (ANF-KERN-615).
            \TuurioId\WordPress\Settings::ensure_rows();
            update_site_option(self::VERSION_OPTION, self::VERSION);
        }
        return $missing;
    }
    /**
     * Installs the current layout if the recorded version is older.
     */
    public static function upgrade(): void
    {
        $installed = get_site_option(self::VERSION_OPTION, 0);
        if (!is_numeric($installed) || (int) $installed < self::VERSION) {
            self::install();
        }
    }
    /**
     * Lists the tables that do not exist or do not use InnoDB.
     *
     * @return list<string> Short names; empty if every table is in place.
     *
     * @throws \RuntimeException If the state of a table cannot be read.
     */
    public static function missing_tables(): array
    {
        global $wpdb;
        $missing = array();
        foreach (self::TABLES as $name) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The state of the own table itself is asked (ANF-WP-113).
            $status = \TuurioId\WordPress\Database::row($wpdb->prepare('SHOW TABLE STATUS LIKE %s', $wpdb->esc_like(self::table($name))));
            if (!is_array($status) || !isset($status['Engine']) || !is_string($status['Engine']) || 'innodb' !== strtolower($status['Engine'])) {
                $missing[] = $name;
            }
        }
        return $missing;
    }
    /**
     * Returns the table definitions in the form `dbDelta()` reads.
     *
     * Times are Unix timestamps in seconds, read from the core's clock; such a time is UTC by
     * definition (ANF-WP-414 (4)). A deadline of the durable entries may be empty (no deadline). The
     * log keeps every field of an entry in a column of its own and the details as JSON, which writes
     * line breaks as escapes (ANF-KERN-631); `email_key` holds the address in lower case, so a search
     * finds it without regard to letter case while `email` returns it as written.
     *
     * @return list<string> One `CREATE TABLE` statement per table.
     */
    public static function statements(): array
    {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $links = self::table('links');
        $short_lived = self::table('short_lived');
        $sessions = self::table('sessions');
        $session_keys = self::table('session_keys');
        $durable = self::table('durable');
        $audit_log = self::table('audit_log');
        return array("CREATE TABLE {$links} (\nid bigint(20) unsigned NOT NULL AUTO_INCREMENT,\naccount_id varbinary(255) NOT NULL,\naccount_pool varbinary(255) NOT NULL,\nissuer varbinary(255) NOT NULL,\nsubject varbinary(255) NOT NULL,\ncreated_at bigint(20) NOT NULL,\ndetails blob NULL,\nPRIMARY KEY  (id),\nUNIQUE KEY account (account_pool,account_id),\nUNIQUE KEY tuurio_account (issuer,subject,account_pool)\n) ENGINE=InnoDB {$charset};", "CREATE TABLE {$short_lived} (\nentry_key varbinary(128) NOT NULL,\nentry_value mediumblob NOT NULL,\nexpires_at bigint(20) NOT NULL,\nrevision bigint(20) unsigned NOT NULL DEFAULT 0,\nPRIMARY KEY  (entry_key),\nKEY expires_at (expires_at)\n) ENGINE=InnoDB {$charset};", "CREATE TABLE {$sessions} (\nsession_id varbinary(64) NOT NULL,\nuser_id bigint(20) unsigned NOT NULL,\nrecord mediumblob NOT NULL,\ncreated_at bigint(20) NOT NULL,\nPRIMARY KEY  (session_id),\nKEY user_id (user_id)\n) ENGINE=InnoDB {$charset};", "CREATE TABLE {$session_keys} (\nlookup_key varbinary(255) NOT NULL,\nsession_id varbinary(64) NOT NULL,\nPRIMARY KEY  (lookup_key,session_id),\nKEY session_id (session_id)\n) ENGINE=InnoDB {$charset};", "CREATE TABLE {$durable} (\ncollection varbinary(64) NOT NULL,\nentry_key varbinary(128) NOT NULL,\nentry_value mediumblob NOT NULL,\nexpires_at bigint(20) NULL,\nrevision bigint(20) unsigned NOT NULL DEFAULT 0,\nPRIMARY KEY  (collection,entry_key),\nKEY expires_at (expires_at)\n) ENGINE=InnoDB {$charset};", "CREATE TABLE {$audit_log} (\nid bigint(20) unsigned NOT NULL AUTO_INCREMENT,\nlogged_at bigint(20) NOT NULL,\naction varbinary(64) NOT NULL,\nactor_pool varbinary(255) NULL,\nactor_id varbinary(255) NULL,\naccount_pool varbinary(255) NULL,\naccount_id varbinary(255) NULL,\ntuurio_issuer varbinary(255) NULL,\ntuurio_subject varbinary(255) NULL,\nemail varbinary(254) NULL,\nemail_key varbinary(254) NULL,\nip varbinary(45) NULL,\ndetails mediumblob NOT NULL,\nPRIMARY KEY  (id),\nKEY logged_at (logged_at),\nKEY actor (actor_pool,actor_id),\nKEY account (account_pool,account_id),\nKEY tuurio_account (tuurio_issuer,tuurio_subject),\nKEY email_key (email_key)\n) ENGINE=InnoDB {$charset};");
    }
}

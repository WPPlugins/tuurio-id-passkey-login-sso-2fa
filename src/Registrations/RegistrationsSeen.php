<?php

/**
 * Records accounts that a plugin creates past the plugin's own creation and past the taken-over families.
 *
 * Use case UC-03. Requirement ANF-WP-211 (an account that comes into being at runtime past the own creation
 * marks an own registration; only plugin, role, number and date are kept, no data of the person).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Registrations;

defined('ABSPATH') || exit;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\OtherPlugins\Families;
use TuurioId\WordPress\Plugin;
/**
 * Finds, when WordPress stores a new account, the plugin whose code created it, and counts it.
 *
 * The plugin is the nearest file of a plugin outside the taken-over families ({@see Families}) in the call
 * stack of `user_register`, so that a plugin that creates accounts through a function of a family's plugin is named
 * itself. An account the plugin created itself (its own code is in the stack), one of a taken-over family
 * alone and one created by WordPress or a theme alone (no plugin in the stack, for example by an administrator under
 * "Users") is not counted. The record is an option of the plugin, removed with its data.
 */
final class RegistrationsSeen
{
    /**
     * The option with the records.
     */
    public const OPTION = Plugin::PREFIX . '_registrations_seen';
    /**
     * Prevents instances; the class offers static entry points only.
     */
    private function __construct()
    {
    }
    /**
     * Registers the hook.
     */
    public static function register(): void
    {
        add_action('user_register', array(self::class, 'created'), \PHP_INT_MAX, 1);
    }
    /**
     * Counts a new account for the plugin that created it; hooked into `user_register`.
     *
     * @param mixed $user_id The new account.
     */
    public static function created(mixed $user_id): void
    {
        if (!is_numeric($user_id)) {
            return;
        }
        $folder = self::creator(CallbackOwners::calling_files());
        if (null === $folder) {
            return;
        }
        $user = get_userdata((int) $user_id);
        $roles = $user instanceof \WP_User ? array_values(array_filter($user->roles, 'is_string')) : array();
        $all = self::all();
        $entry = $all[$folder] ?? array('count' => 0, 'roles' => array(), 'last' => '');
        $all[$folder] = array('count' => $entry['count'] + 1, 'roles' => array_values(array_unique(array_merge($entry['roles'], $roles))), 'last' => gmdate('Y-m-d'));
        update_option(self::OPTION, $all, \false);
    }
    /**
     * Returns the plugin that created an account, from the files of the call stack.
     *
     * @param array<array-key, mixed> $files The files of the stack, nearest first.
     *
     * @return string|null The plugin folder, or null if this plugin, a taken-over family or no plugin
     *                     created it.
     */
    public static function creator(array $files): ?string
    {
        $owners = new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        foreach ($files as $file) {
            if (!is_string($file)) {
                continue;
            }
            if ($owners->is_own($file)) {
                return null;
            }
            $folder = $owners->folder_of_file($file);
            if (null !== $folder && !Families::taken_over($folder)) {
                return $folder;
            }
        }
        return null;
    }
    /**
     * Returns the records.
     *
     * @return array<string, array{count: int, roles: list<string>, last: string}> By plugin folder.
     */
    public static function all(): array
    {
        $stored = get_option(self::OPTION, array());
        $all = array();
        foreach (is_array($stored) ? $stored : array() as $folder => $entry) {
            if (!is_string($folder) || !is_array($entry)) {
                continue;
            }
            $roles = is_array($entry['roles'] ?? null) ? array_values(array_filter($entry['roles'], 'is_string')) : array();
            $all[$folder] = array('count' => is_int($entry['count'] ?? null) ? $entry['count'] : 0, 'roles' => $roles, 'last' => is_string($entry['last'] ?? null) ? $entry['last'] : '');
        }
        return $all;
    }
}

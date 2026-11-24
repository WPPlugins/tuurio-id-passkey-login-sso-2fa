<?php

/**
 * Finds the plugins whose callbacks hang on a hook of WordPress.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-211 (plugins not on the list that hook into the sign-in
 * are named), ANF-WP-401 (the plugin that changes the certificate check is named) and ANF-WP-207
 * (plugins named by their name).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
/**
 * Reads the file of each callback by reflection and maps it to the plugin folder it lies in.
 *
 * A callback whose file lies in a folder of the plugin folder (or in the folder of must-use plugins)
 * belongs to that plugin; a callback of this plugin, of WordPress itself, of a theme or of code
 * outside those folders belongs to no plugin and is not named. Reflection only reads the
 * declaration; no callback is called.
 */
final class CallbackOwners
{
    /**
     * Key prefix of a must-use plugin.
     */
    public const MUST_USE_PREFIX = 'mu-plugins/';
    /**
     * The plugin folder, normalised, without a trailing slash.
     *
     * @var string
     */
    private string $plugin_dir;
    /**
     * The folder of must-use plugins, normalised, without a trailing slash.
     *
     * @var string
     */
    private string $must_use_dir;
    /**
     * This plugin's own folder, normalised, without a trailing slash.
     *
     * @var string
     */
    private string $own_dir;
    /**
     * Names of the installed plugins by folder, read once.
     *
     * @var array<string, string>|null
     */
    private ?array $names = null;
    /**
     * Creates the finder.
     *
     * The callers pass WordPress's constants `WP_PLUGIN_DIR` and `WPMU_PLUGIN_DIR`. WordPress's handbook
     * advises plugins to find their own files through `plugin_dir_path()` and `plugins_url()` instead;
     * the plugin does that for its own files. Here the question is another one: to which other plugin
     * a file belongs. That needs the two folders themselves, and WordPress names them only in these
     * constants; the functions that list the active and the must-use plugins with their paths are
     * marked as private in WordPress (`wp_get_active_and_valid_plugins()`, `wp_get_mu_plugins()`,
     * `wp_get_active_network_plugins()`). The constants are only read, never used to build an address.
     *
     * @param string $plugin_dir   The plugin folder; `WP_PLUGIN_DIR` on a website.
     * @param string $must_use_dir The folder of must-use plugins; `WPMU_PLUGIN_DIR` on a website.
     */
    public function __construct(string $plugin_dir, string $must_use_dir)
    {
        $this->plugin_dir = untrailingslashit(wp_normalize_path($plugin_dir));
        $this->must_use_dir = untrailingslashit(wp_normalize_path($must_use_dir));
        $this->own_dir = untrailingslashit(wp_normalize_path(dirname(__DIR__, 2)));
    }
    /**
     * Returns the plugins with a callback on one of the hooks.
     *
     * @param string[] $hooks The hooks.
     *
     * @phpstan-param list<string> $hooks
     *
     * @return array<string, list<string>> The hooks each plugin hangs on, by plugin folder (a must-use
     *                                     plugin as `mu-plugins/<file or folder>`).
     */
    public function on(array $hooks): array
    {
        global $wp_filter;
        $owners = array();
        foreach ($hooks as $hook) {
            $registered = $wp_filter[$hook] ?? null;
            if (!$registered instanceof \WP_Hook) {
                continue;
            }
            foreach ($registered->callbacks as $callbacks) {
                foreach ($callbacks as $callback) {
                    $owner = $this->owner($callback['function']);
                    if (null !== $owner && !in_array($hook, $owners[$owner] ?? array(), \true)) {
                        $owners[$owner][] = $hook;
                    }
                }
            }
        }
        ksort($owners);
        return $owners;
    }
    /**
     * Returns the plugin a callback belongs to.
     *
     * @param mixed $callback The callback as WordPress keeps it.
     *
     * @return string|null The plugin folder, or null for this plugin, WordPress, a theme or code
     *                     outside the plugin folders.
     */
    public function owner(mixed $callback): ?string
    {
        $file = self::file_of($callback);
        if (null === $file) {
            return null;
        }
        return $this->folder_of_file($file);
    }
    /**
     * Returns the plugin a file belongs to.
     *
     * @param string $file The file's path.
     *
     * @return string|null The plugin folder, or null for this plugin, WordPress, a theme or code outside
     *                     the plugin folders.
     */
    public function folder_of_file(string $file): ?string
    {
        $file = wp_normalize_path($file);
        if ($this->is_own($file)) {
            return null;
        }
        foreach (array('' => $this->plugin_dir, self::MUST_USE_PREFIX => $this->must_use_dir) as $prefix => $dir) {
            if ('' !== $dir && str_starts_with($file, $dir . '/')) {
                $first = (string) strtok(substr($file, strlen($dir) + 1), '/');
                return $prefix . (str_ends_with($first, '.php') ? substr($first, 0, -4) : $first);
            }
        }
        return null;
    }
    /**
     * Tells whether a file belongs to this plugin.
     *
     * @param string $file The file's path.
     *
     * @return bool True for a file of this plugin.
     */
    public function is_own(string $file): bool
    {
        return str_starts_with(wp_normalize_path($file), $this->own_dir . '/');
    }
    /**
     * Returns the name of a plugin from its header, or its folder if it has none.
     *
     * @param string $folder The plugin folder as {@see self::owner()} returns it.
     *
     * @return string The name; a value from the plugin's file, to be escaped where it is shown.
     */
    public function name(string $folder): string
    {
        if (null === $this->names) {
            $this->names = array();
            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            foreach (get_plugins() as $file => $data) {
                $key = (string) strtok($file, '/');
                $key = str_ends_with($key, '.php') ? substr($key, 0, -4) : $key;
                if ('' !== $data['Name'] && !isset($this->names[$key])) {
                    $this->names[$key] = $data['Name'];
                }
            }
        }
        return $this->names[$folder] ?? $folder;
    }
    /**
     * Returns the name of a plugin by its main file, or the given name if it is not installed.
     *
     * @param string $file     Main file, relative to the plugin folder.
     * @param string $fallback The name to use otherwise.
     *
     * @return string The name.
     */
    public function name_of_file(string $file, string $fallback): string
    {
        $folder = (string) strtok($file, '/');
        $name = $this->name(str_ends_with($folder, '.php') ? substr($folder, 0, -4) : $folder);
        return $name === $folder ? $fallback : $name;
    }
    /**
     * Returns the files of the chain of calls that led here, nearest first.
     *
     * The chain tells which plugin created an account or began a session: its file is in it. It is
     * read from an exception that is never thrown, whose trace PHP fills like the one of a call
     * stack; only the names of the files are kept, no argument of a call leaves this method. The
     * first frame, the call of this method itself, is left out: the chain begins with the call of the
     * method that asks.
     *
     * @return list<string> The files, without the frames PHP knows no file for.
     */
    public static function calling_files(): array
    {
        $files = array();
        foreach (array_slice((new \RuntimeException())->getTrace(), 1) as $frame) {
            if (isset($frame['file'])) {
                $files[] = $frame['file'];
            }
        }
        return $files;
    }
    /**
     * Returns the file a callback is declared in.
     *
     * @param mixed $callback The callback.
     *
     * @return string|null The file, or null for a function of PHP, a callback that cannot be resolved
     *                     or a class that is not loaded (it is not loaded on purpose).
     */
    private static function file_of(mixed $callback): ?string
    {
        try {
            if ($callback instanceof \Closure) {
                $reflection = new \ReflectionFunction($callback);
            } elseif (is_string($callback) && str_contains($callback, '::')) {
                list($class, $method) = explode('::', $callback, 2);
                if (!class_exists($class, \false)) {
                    return null;
                }
                $reflection = new \ReflectionMethod($class, $method);
            } elseif (is_string($callback)) {
                if (!function_exists($callback)) {
                    return null;
                }
                $reflection = new \ReflectionFunction($callback);
            } elseif (is_array($callback) && 2 === count($callback) && isset($callback[0], $callback[1]) && is_string($callback[1])) {
                $target = $callback[0];
                if (is_string($target) && !class_exists($target, \false)) {
                    return null;
                }
                if (!is_object($target) && !is_string($target)) {
                    return null;
                }
                $reflection = new \ReflectionMethod($target, $callback[1]);
            } elseif (is_object($callback) && method_exists($callback, '__invoke')) {
                $reflection = new \ReflectionMethod($callback, '__invoke');
            } else {
                return null;
            }
        } catch (\ReflectionException) {
            return null;
        }
        $file = $reflection->getFileName();
        return \false === $file ? null : $file;
    }
}

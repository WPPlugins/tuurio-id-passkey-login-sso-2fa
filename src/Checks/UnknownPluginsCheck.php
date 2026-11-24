<?php

/**
 * The check of plugins outside the list that hook into the sign-in of WordPress.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-211 (acceptance criterion (2)): a plugin that is not on
 * the list of known plugins but hooks into the sign-in of WordPress (`authenticate`, `wp_login`,
 * `login_init`, `login_url`, `determine_current_user`) gets a general hint; it is part of the list in
 * the support report (ANF-WP-211 (4)).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\OtherPlugins\Families;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Finds the plugins behind the callbacks on {@see PluginsCheck::SIGN_IN_HOOKS}, leaving out
 * WordPress, this plugin, the supported systems ({@see KnownPlugins::SUPPORTED_SYSTEM_FOLDERS}), the
 * plugins whose registration is taken over ({@see Families::FOLDERS}), which count as known, and the
 * plugins of the list, which {@see PluginsCheck} names.
 *
 * The values hold per plugin its name and the hooks it uses
 * ({@see \TuurioId\WordPress\HostDiagnosisTexts::LISTS}); the details its folder and its hooks.
 */
final class UnknownPluginsCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-211-UNKNOWN';
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the plugins on the sign-in hooks.
     */
    public function __construct(private readonly \TuurioId\WordPress\Checks\CallbackOwners $owners)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return self::ID;
    }
    /**
     * {@inheritDoc}
     */
    public function source(): string
    {
        return 'callbacks on the sign-in hooks of WordPress';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $known = KnownPlugins::active();
        $values = array();
        $plugins = array();
        $hooks = array();
        foreach ($this->owners->on(\TuurioId\WordPress\Checks\PluginsCheck::SIGN_IN_HOOKS) as $folder => $hooked) {
            if (in_array($folder, KnownPlugins::SUPPORTED_SYSTEM_FOLDERS, \true) || Families::taken_over($folder)) {
                continue;
            }
            $slug = KnownPlugins::slug_of_folder($folder);
            if (null !== $slug && isset($known[$slug])) {
                continue;
            }
            array_push($values, $this->owners->name($folder), implode(', ', $hooked));
            $plugins[] = $folder;
            $hooks[] = $folder . ': ' . implode(',', $hooked);
        }
        if (array() === $plugins) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'plugins_hooked_none');
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'plugin_hooked_unknown', $values, array('plugins' => $plugins, 'hooks' => $hooks));
    }
}

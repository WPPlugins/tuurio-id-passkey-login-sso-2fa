<?php

/**
 * The check of known active plugins that can influence the sign-in through Tuurio.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-211: the list of known active plugins, each with what it
 * influences, whether the combination is tested and the next step; the list is also in the support
 * report (ANF-WP-211 (4), ANF-KERN-624).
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
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
/**
 * Names every active plugin of {@see KnownPlugins::PLUGINS}.
 *
 * The values hold the number of plugins and per plugin its slug and its name; the page shows one line
 * per plugin ({@see \TuurioId\WordPress\HostDiagnosisTexts::LISTS}). The details hold the slugs, the
 * category of each and the slugs whose combination is not tested, so that the support report lists
 * them without a person's data. Plugins outside the list are the check {@see UnknownPluginsCheck};
 * properties that need their own hint are the checks {@see PluginPropertyCheck}; the cache that
 * ignores `Cache-Control` is {@see \TuurioId\WordPress\OtherPlugins\CacheCheck}.
 */
final class PluginsCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-211';
    /**
     * Hooks of the sign-in of WordPress; a plugin on one of them that is not on the list gets the
     * general hint (ANF-WP-211).
     */
    public const SIGN_IN_HOOKS = array('authenticate', 'wp_login', 'login_init', 'login_url', 'determine_current_user');
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the names of the plugins.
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
        return 'list of active plugins';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $values = array();
        $slugs = array();
        $categories = array();
        $not_tested = array();
        foreach (KnownPlugins::active() as $slug => $found) {
            $plugin = KnownPlugins::PLUGINS[$slug];
            array_push($values, $slug, $this->owners->name_of_file($found, $plugin['name']));
            $slugs[] = $slug;
            $categories[] = $slug . ': ' . $plugin['category'];
            if (!KnownPlugins::is_tested($slug)) {
                $not_tested[] = $slug;
            }
        }
        if (array() === $slugs) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'plugins_none', array(), array('count' => 0));
        }
        return new HostCheckOutcome(DiagnosisStatus::Hint, 'plugins_found', array_merge(array((string) count($slugs)), $values), array('count' => count($slugs), 'plugins' => $slugs, 'categories' => $categories, 'not_tested' => $not_tested));
    }
}

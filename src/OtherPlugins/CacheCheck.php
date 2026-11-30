<?php

/**
 * The check for a cache that ignores `Cache-Control`.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-202 (last sentence): a cache recognised to pass over
 * `Cache-Control` (for example Cloudflare APO) is reported with the step it needs, because the
 * sign-in pages rely on `Cache-Control: no-store`.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\OtherPlugins;

defined('ABSPATH') || exit;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
/**
 * Recognises Automatic Platform Optimization of Cloudflare by the setting of the Cloudflare plugin
 * ({@see KnownPlugins::flags()}).
 *
 * The header `cf-edge-cache: cache,platform=wordpress` is no sign of it: the Cloudflare plugin sends
 * it on every page for visitors who are not signed in, whether the setting is on or off (version
 * 4.14.5: cloudflare.loader.php:55, src/WordPress/Hooks.php:447-461), so it only says that the plugin
 * is active, which the list of active plugins already says. That no cache was recognised does not
 * prove there is none, and the sentence of that state says so.
 */
final class CacheCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-202';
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
        return 'settings of the active cache plugins';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $by_setting = isset(\TuurioId\WordPress\OtherPlugins\KnownPlugins::active()['cloudflare']) && in_array(\TuurioId\WordPress\OtherPlugins\KnownPlugins::IGNORES_CACHE_CONTROL, \TuurioId\WordPress\OtherPlugins\KnownPlugins::flags('cloudflare'), \true);
        if (!$by_setting) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'cache_none_recognised');
        }
        return new HostCheckOutcome(DiagnosisStatus::Error, 'cache_ignores_cache_control', array('Cloudflare APO'), array('cache' => 'cloudflare-apo', 'by_setting' => 1));
    }
}

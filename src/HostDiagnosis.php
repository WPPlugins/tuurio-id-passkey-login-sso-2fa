<?php

/**
 * The checks of WordPress itself, registered with the core's diagnosis.
 *
 * Use case UC-03, steps 2 to 4. Requirements:
 *
 * - ANF-WP-211, ANF-WP-207, ANF-WP-204, ANF-WP-210 (3), ANF-WP-202, ANF-WP-213, ANF-WP-301, ANF-WP-304, ANF-WP-401,
 *   ANF-WP-402 (2), ANF-WP-403, ANF-WP-405, ANF-WP-415 and ANF-WP-501 (their diagnosis parts)
 * - ANF-KERN-314 (a host without cURL, on which no call to Tuurio is sent, is reported)
 * - ANF-KERN-621 (per check a state and one sentence)
 * - ANF-KERN-624 and ANF-KERN-625 (the results go into the support report and the audit report)
 * - ANF-KERN-703 (the sentences about WordPress are the binding's)
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\CurlTransportCheck;
use TuurioId\WordPress\Checks\HstsCheck;
use TuurioId\WordPress\Checks\HttpsCheck;
use TuurioId\WordPress\Checks\LoopbackProbe;
use TuurioId\WordPress\Checks\PageTemplateCheck;
use TuurioId\WordPress\Checks\PasswordLockCheck;
use TuurioId\WordPress\Checks\PasswordLockOverriddenCheck;
use TuurioId\WordPress\Checks\PeriodicChecksCheck;
use TuurioId\WordPress\Checks\PluginPropertyCheck;
use TuurioId\WordPress\Checks\PluginsCheck;
use TuurioId\WordPress\Checks\ProxyCheck;
use TuurioId\WordPress\Checks\RegistrationMarksCheck;
use TuurioId\WordPress\Checks\RegistrationsCheck;
use TuurioId\WordPress\Checks\NetworksCheck;
use TuurioId\WordPress\Checks\SessionStoreCheck;
use TuurioId\WordPress\Checks\SessionsPastCheck;
use TuurioId\WordPress\Checks\TlsVerificationCheck;
use TuurioId\WordPress\Checks\UnknownPluginsCheck;
use TuurioId\WordPress\Checks\VersionsCheck;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\OtherPlugins\ShopRegistrationCheck;
/**
 * Builds the WordPress checks, each a class of its own in `Checks\`, for the core's `Diagnosis`.
 *
 * The composition root ({@see CoreServices}) gives them to the diagnosis as its last argument, as the
 * core's README describes ("Checks of the system"). The core runs them after its own checks, counts
 * them for the overall state, shows a check that throws or whose result looks like it holds an
 * address or a token as "not checked", and puts every result into the support report and the audit
 * report; the diagnosis page translates their keys through {@see HostDiagnosisTexts}. The checks read
 * only; the one request they may send goes to the website itself and only where the operator allows
 * it ({@see LoopbackProbe}). The checks are built without running anything, so building the core's
 * services stays cheap.
 *
 * Example: `new Diagnosis( $checks, $sessions, $accounts, $clock, $log, HostDiagnosis::checks() )`.
 */
final class HostDiagnosis
{
    /**
     * Prevents instances; the class offers the list of checks only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the WordPress checks in the order they are shown.
     *
     * @param CallbackOwners|null $owners   Finds the plugins behind callbacks; by default in the
     *                                      plugin folders of the website.
     * @param SettingsSource|null $settings The plugin's settings; by default those of WordPress.
     *
     * @return list<HostDiagnosisCheck> The checks, each with its own fixed identifier.
     */
    public static function checks(?CallbackOwners $owners = null, ?SettingsSource $settings = null): array
    {
        $owners ??= new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        return array(new PasswordLockCheck(), new PasswordLockOverriddenCheck(), new SessionsPastCheck($owners), new SessionStoreCheck($owners), new NetworksCheck(), new HttpsCheck(), new HstsCheck(new LoopbackProbe()), new ProxyCheck($settings ?? new \TuurioId\WordPress\Settings()), new TlsVerificationCheck($owners), new CurlTransportCheck(), new \TuurioId\WordPress\OtherPlugins\CacheCheck(), new PeriodicChecksCheck(), new PageTemplateCheck(), new VersionsCheck(VersionsCheck::WORDPRESS), ...\TuurioId\WordPress\OtherPlugins\Additions::checks_after_versions(), new PluginsCheck($owners), new UnknownPluginsCheck($owners), new RegistrationsCheck($owners), new RegistrationMarksCheck(), new ShopRegistrationCheck(), new PluginPropertyCheck(KnownPlugins::SIGN_IN_WAY_PAST, $owners), new PluginPropertyCheck(KnownPlugins::OWN_LOGIN_FORM, $owners), new PluginPropertyCheck(KnownPlugins::FOREIGN_SIGN_IN_CONFLICT, $owners), new PluginPropertyCheck(KnownPlugins::SECOND_STEP, $owners), new PluginPropertyCheck(KnownPlugins::SECOND_STEP_NOT_ASKED, $owners), new PluginPropertyCheck(KnownPlugins::OVERWRITES_HEADERS, $owners));
    }
}

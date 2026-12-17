<?php

/**
 * The check for plugins that can change the certificate check of outgoing calls.
 *
 * Use case UC-03, step 2. Requirement ANF-WP-401 (diagnosis part): the diagnosis names the plugin
 * that turns the certificate check off; the calls to Tuurio set it again right before sending.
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
/**
 * Names every plugin with a callback on the filters that decide the certificate check and the
 * arguments of a call, and says whether the filters, run as WordPress runs them, turn the check off.
 *
 * Running the filters is what WordPress does before every call; the check sends nothing. The values
 * hold per plugin its name and the hooks it uses ({@see \TuurioId\WordPress\HostDiagnosisTexts::LISTS}).
 */
final class TlsVerificationCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-401';
    /**
     * Filters through which a plugin can change the certificate check or the redirects of a call.
     */
    public const HOOKS = array('https_ssl_verify', 'https_local_ssl_verify', 'http_request_args');
    /**
     * Address the filters see in the probe; a host that resolves nowhere.
     */
    public const PROBE_URL = 'https://tuurio-id-probe.invalid/';
    /**
     * Creates the check.
     *
     * @param CallbackOwners $owners Finds the plugins on the filters.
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
        return 'callbacks on the filters of outgoing calls';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $owners = $this->owners->on(self::HOOKS);
        if (array() === $owners) {
            return new HostCheckOutcome(DiagnosisStatus::Ok, 'certificate_check_untouched');
        }
        $turns_off = self::turned_off();
        $values = array();
        $plugins = array();
        $hooks = array();
        foreach ($owners as $folder => $hooked) {
            array_push($values, $this->owners->name($folder), implode(', ', $hooked));
            $plugins[] = $folder;
            $hooks[] = $folder . ': ' . implode(',', $hooked);
        }
        return new HostCheckOutcome(
            DiagnosisStatus::Hint,
            $turns_off ? 'certificate_check_turned_off' : 'certificate_check_hooked',
            $values,
            array('plugins' => $plugins, 'hooks' => $hooks, 'turns_off' => (int) $turns_off),
            // Urgent only while the check is turned off: a protection of the sign-in no longer holds
            // (ANF-KERN-638 (a)). A plugin that could change it, with the check still on, can wait.
            $turns_off
        );
    }
    /**
     * Tells whether the filters turn the certificate check off or allow redirects for a call.
     *
     * @return bool True if a filter turns the check off or allows a redirect.
     */
    private static function turned_off(): bool
    {
        $defaults = array('method' => 'GET', 'timeout' => 5, 'redirection' => 0, 'sslverify' => \true);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Runs the filter of WordPress as WordPress runs it before every call.
        $arguments = apply_filters('http_request_args', $defaults, self::PROBE_URL);
        if (is_array($arguments) && (\false === ($arguments['sslverify'] ?? \true) || 0 !== ($arguments['redirection'] ?? 0))) {
            return \true;
        }
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Runs the filter of WordPress as WordPress runs it before every call.
        return \false === apply_filters('https_ssl_verify', \true, self::PROBE_URL);
    }
}

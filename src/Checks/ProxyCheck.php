<?php

/**
 * The check for requests through an upstream server that is not entered in the settings.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-403 (the diagnosis reports whether requests come
 * through an upstream server that is not entered) and ANF-KERN-430 (headers of an upstream server
 * count only when it is entered).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\SettingsSource;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\HostCheckOutcome;
use TuurioId\Core\Diagnostics\Api\HostDiagnosisCheck;
use TuurioId\Core\Settings\Api\CoreSettings;
/**
 * Looks at the current request: forwarding headers while the sender is not an entered upstream
 * server give a hint, which is an urgent point of the start page.
 *
 * The result names only which headers came, never an IP address: the address of the sender may be
 * that of the person in front of the browser.
 */
final class ProxyCheck implements HostDiagnosisCheck
{
    /**
     * The check's identifier in the diagnosis.
     */
    public const ID = 'WP-403-PROXY';
    /**
     * Forwarding headers by their key in `$_SERVER`.
     */
    public const HEADERS = array('HTTP_X_FORWARDED_FOR' => 'X-Forwarded-For', 'HTTP_FORWARDED' => 'Forwarded', 'HTTP_X_REAL_IP' => 'X-Real-IP');
    /**
     * Creates the check.
     *
     * @param SettingsSource $settings The plugin's settings.
     */
    public function __construct(private readonly SettingsSource $settings)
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
        return 'headers of the current request';
    }
    /**
     * {@inheritDoc}
     */
    public function run(): HostCheckOutcome
    {
        $sent = array();
        foreach (self::HEADERS as $key => $name) {
            // Only whether the header was sent counts; its value is cleaned before it is looked at.
            if (isset($_SERVER[$key]) && is_string($_SERVER[$key]) && '' !== sanitize_text_field(wp_unslash($_SERVER[$key]))) {
                $sent[] = $name;
            }
        }
        $trusted = CoreSettings::valueIn($this->settings->read(), CoreSettings::TRUSTED_PROXIES);
        $trusted = is_array($trusted) ? array_values(array_filter($trusted, static fn(mixed $entry): bool => is_string($entry) && \false !== filter_var($entry, \FILTER_VALIDATE_IP))) : array();
        $sender = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $details = array('forwarding_headers' => implode(',', $sent), 'proxies_entered' => count($trusted));
        if (array() !== $sent && !in_array($sender, $trusted, \true)) {
            // A hint that can wait: the sign-in runs, and the plugin ignores the forwarding details and
            // counts by the address of the connection (ANF-KERN-638 (a)).
            return new HostCheckOutcome(DiagnosisStatus::Hint, 'proxy_not_entered', array(implode(', ', $sent)), $details);
        }
        return new HostCheckOutcome(DiagnosisStatus::Ok, 'proxy_ok', array(), $details);
    }
}

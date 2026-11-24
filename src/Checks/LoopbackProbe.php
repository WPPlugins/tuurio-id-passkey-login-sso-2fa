<?php

/**
 * One request of the website to its own start page, for the headers it sends.
 *
 * Use case UC-03, step 2. Requirements ANF-WP-403 (whether the website sends HSTS) and ANF-WP-202 (a
 * cache that ignores `Cache-Control`, recognised by the header it adds).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Checks;

defined('ABSPATH') || exit;
/**
 * Sends a `HEAD` request to `home_url( '/' )` once, and only where the operator allows it.
 *
 * The request goes to the website itself, never to Tuurio or a third party, without following
 * redirects and with the certificate check on. It runs only if the constant
 * `TUURIO_ID_DIAGNOSIS_LOOPBACK` is true or the filter `tuurio_id_diagnosis_loopback` returns true,
 * because some hosts block or bill requests of a website to itself; otherwise the checks that need it
 * report "not checked".
 */
final class LoopbackProbe
{
    /**
     * Constant that allows the request.
     */
    public const CONSTANT = 'TUURIO_ID_DIAGNOSIS_LOOPBACK';
    /**
     * Filter that allows the request; it receives the value of the constant.
     */
    public const FILTER = 'tuurio_id_diagnosis_loopback';
    /**
     * The headers of the answer, in lower case, once the request ran; false if it failed.
     *
     * @var array<string, string>|false|null
     */
    private array|false|null $headers = null;
    /**
     * Tells whether the request is allowed.
     *
     * @return bool True if the constant or the filter allows it.
     */
    public function allowed(): bool
    {
        $allowed = defined(self::CONSTANT) && \true === constant(self::CONSTANT);
        return \true === apply_filters('tuurio_id_diagnosis_loopback', $allowed);
    }
    /**
     * Returns the headers of the website's answer.
     *
     * @return array<string, string>|null The headers by lower-case name, or null if the request is
     *                                    not allowed or failed.
     */
    public function headers(): ?array
    {
        if (!$this->allowed()) {
            return null;
        }
        if (null === $this->headers) {
            $this->headers = \false;
            $response = wp_remote_head(home_url('/'), array('timeout' => 5, 'redirection' => 0, 'sslverify' => \true));
            if (!is_wp_error($response)) {
                $headers = array();
                foreach (wp_remote_retrieve_headers($response) as $name => $value) {
                    $headers[strtolower((string) $name)] = is_array($value) ? implode(', ', array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $value)) : (string) $value;
                }
                $this->headers = $headers;
            }
        }
        return \false === $this->headers ? null : $this->headers;
    }
}

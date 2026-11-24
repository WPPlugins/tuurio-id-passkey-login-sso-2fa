<?php

/**
 * Inspection of the certificate Tuurio's host presents, for the diagnosis.
 *
 * Use cases UC-03 (D3) and UC-30 (errors F1, F2). Requirements ANF-KERN-621 D3, ANF-KERN-507 (tell an
 * invalid certificate of Tuurio from an outdated list of trusted authorities on the server) and
 * ANF-KERN-314 (TLS 1.2 or later).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\CertificateReport;
use TuurioId\Core\Binding\Api\CertificateStatus;
use TuurioId\Core\Binding\Api\TlsCertificates;
/**
 * Connects to port 443 with the TLS of PHP and lets OpenSSL verify the certificate and its name.
 *
 * The first check uses the list of trusted authorities the calls to Tuurio use: the HTTP interface of
 * WordPress verifies with the list WordPress ships (`wp-includes/certificates/ca-bundle.crt`) unless a
 * plugin names another one through `http_request_args` (`sslcertificates`), so the list is read the
 * same way: the filters are asked about a call to the inspected host itself, with the arguments such
 * a call has, because a filter may name a list by address ({@see self::server_list()}). If the check
 * fails, a connection without verification tells whether a TLS connection comes
 * about at all; if not, nothing was checked. Otherwise a second check uses the list WordPress ships: if
 * the certificate verifies only then, the server's list is outdated; if not, Tuurio's certificate is
 * invalid. When both lists are the same file the second check cannot tell more, so the certificate is
 * invalid. The inspection never changes how {@see HttpClient} verifies.
 *
 * No connection is made to a host of a name reserved for tests or documentation (RFC 2606, RFC 6761, RFC 6762),
 * nor to a host the setting `WP_HTTP_BLOCK_EXTERNAL` of WordPress blocks; those are not checked.
 */
final class Certificates implements TlsCertificates
{
    /**
     * Seconds a connection may take ("Fristen Block 5").
     */
    public const TIMEOUT = 10;
    /**
     * The headers of the call that fetches a tenant's discovery document, as the core sends it: it asks
     * for JSON and sends nothing else (OpenID Connect Discovery section 4).
     */
    private const DISCOVERY_HEADERS = array('Accept' => 'application/json');
    /**
     * Endings of host names that never lead to a host on the internet (RFC 2606, RFC 6761, RFC 6762).
     */
    private const RESERVED_ENDINGS = array('.invalid', '.test', '.example', '.localhost', '.local');
    /**
     * {@inheritDoc}
     *
     * @param string $host The host name of the tenant domain, without scheme and port.
     */
    public function inspect(string $host): CertificateReport
    {
        $host = strtolower($host);
        if (!self::may_connect($host)) {
            return new CertificateReport(CertificateStatus::NotChecked);
        }
        $server_list = self::server_list($host);
        $expires = self::verified_expiry($host, $server_list);
        if (null !== $expires) {
            return new CertificateReport(CertificateStatus::Valid, $expires);
        }
        if (!self::connects($host, null)) {
            return new CertificateReport(CertificateStatus::NotChecked);
        }
        $shipped = self::shipped_list();
        if (realpath($shipped) !== realpath($server_list) && null !== self::verified_expiry($host, $shipped)) {
            return new CertificateReport(CertificateStatus::ServerTrustOutdated);
        }
        return new CertificateReport(CertificateStatus::TuurioInvalid);
    }
    /**
     * Returns the list of trusted authorities WordPress ships.
     *
     * @return string The path of `wp-includes/certificates/ca-bundle.crt`.
     */
    public static function shipped_list(): string
    {
        return ABSPATH . 'wp-includes/certificates/ca-bundle.crt';
    }
    /**
     * Returns the list of trusted authorities the calls to a tenant domain use (ANF-KERN-507,
     * ANF-KERN-621 D3).
     *
     * A check reads the values the real path uses: the filters
     * `http_request_args` are asked about the address of the host's discovery document, the first call
     * of every connection to Tuurio (OpenID Connect Discovery section 4), and get the arguments
     * {@see HttpClient} hands to WordPress for that call ({@see HttpClient::arguments()}): its method,
     * its one header ({@see self::DISCOVERY_HEADERS}) and WordPress's default list. A filter that names
     * a list only for some addresses, only for calls that ask for JSON, or only for calls that check the
     * certificate, therefore answers here as it answers for the call itself.
     *
     * @param string $host The host name of the tenant domain, without scheme and port.
     *
     * @return string The path WordPress and the filters `http_request_args` name as `sslcertificates`
     *                for a call to that host; the shipped list if they name no readable file.
     */
    public static function server_list(string $host): string
    {
        $call = \TuurioId\WordPress\HttpClient::arguments('GET', self::DISCOVERY_HEADERS, \TuurioId\WordPress\HttpClient::TIMEOUT) + array('sslcertificates' => self::shipped_list());
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The filter of WordPress through which plugins name the list for every call.
        $arguments = apply_filters('http_request_args', $call, 'https://' . $host . '/.well-known/openid-configuration');
        $authorities = is_array($arguments) ? $arguments['sslcertificates'] ?? null : null;
        return is_string($authorities) && '' !== $authorities && is_readable($authorities) ? $authorities : self::shipped_list();
    }
    /**
     * Tells whether a connection to a host may be made at all.
     *
     * @param string $host The host name in lower case.
     *
     * @return bool False for a value that is no host name, a reserved name or a host WordPress blocks.
     */
    private static function may_connect(string $host): bool
    {
        if (1 !== preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/D', $host)) {
            return \false;
        }
        foreach (self::RESERVED_ENDINGS as $ending) {
            if (str_ends_with($host, $ending)) {
                return \false;
            }
        }
        return !(new \WP_Http())->block_request('https://' . $host . '/');
    }
    /**
     * Connects with verification against a list and returns when the certificate expires.
     *
     * @param string $host The host name.
     * @param string $authorities Path of the list of trusted authorities.
     *
     * @return int|null The certificate's `notAfter` as Unix time; null if no verified connection came
     *                  about or the certificate names no time.
     */
    private static function verified_expiry(string $host, string $authorities): ?int
    {
        $stream = self::connect($host, $authorities);
        if (null === $stream) {
            return null;
        }
        $parameters = stream_context_get_params($stream);
        // Releasing the only reference closes the connection at once with the close handler fclose() runs
        // (TLS shutdown, then the socket). WordPress's Filesystem API, which its coding standard asks for
        // instead of fclose(), is made for files and has no call for a network connection.
        unset($stream);
        $ssl = $parameters['options']['ssl'] ?? null;
        $certificate = is_array($ssl) ? $ssl['peer_certificate'] ?? null : null;
        $parsed = $certificate instanceof \OpenSSLCertificate ? openssl_x509_parse($certificate) : \false;
        $expires = is_array($parsed) ? $parsed['validTo_time_t'] ?? null : null;
        return is_int($expires) ? $expires : null;
    }
    /**
     * Tells whether a TLS connection to a host comes about, with or without verification.
     *
     * @param string      $host The host name.
     * @param string|null $authorities Path of the list of trusted authorities; null for no verification.
     *
     * @return bool True if the TLS handshake succeeded.
     */
    private static function connects(string $host, ?string $authorities): bool
    {
        $stream = self::connect($host, $authorities);
        if (null === $stream) {
            return \false;
        }
        // Closes the connection at once; see verified_expiry().
        unset($stream);
        return \true;
    }
    /**
     * Opens a TLS connection of version 1.2 or later to port 443.
     *
     * @param string      $host The host name.
     * @param string|null $authorities Path of the list of trusted authorities; null for no verification.
     *
     * @return resource|null The connection; null if none came about.
     */
    private static function connect(string $host, ?string $authorities)
    {
        $verify = null !== $authorities;
        $options = array('ssl' => array('peer_name' => $host, 'verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'capture_peer_cert' => \true, 'SNI_enabled' => \true, 'disable_compression' => \true, 'crypto_method' => \STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | \STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT, 'security_level' => 2));
        if ($verify) {
            $options['ssl']['cafile'] = $authorities;
        }
        // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed connection is an answer here, not a warning.
        $stream = @stream_socket_client('tls://' . $host . ':443', $code, $message, self::TIMEOUT, \STREAM_CLIENT_CONNECT, stream_context_create($options));
        unset($code, $message);
        return is_resource($stream) ? $stream : null;
    }
}

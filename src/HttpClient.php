<?php

/**
 * Calls to Tuurio through the HTTP interface of WordPress, as a PSR-18 client.
 *
 * Use cases UC-01, UC-12 and UC-14. Requirements ANF-WP-401 (certificate check on and redirects off
 * for every call, set again immediately before sending; a call for which that fails is an error;
 * the time limit, method, headers and body of the call set again in the same step),
 * ANF-WP-414 (the binding provides PSR-18), ANF-KERN-706, ANF-KERN-314 (TLS 1.2 or later, the
 * certificate check cannot be switched off; a call is sent only through PHP's cURL, the one
 * transport of WordPress on which the minimum TLS version can be set) and ANF-KERN-503 (a time limit
 * per call).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Client\ClientInterface;
use TuurioIdVendor\Psr\Http\Message\RequestInterface;
use TuurioIdVendor\Psr\Http\Message\ResponseFactoryInterface;
use TuurioIdVendor\Psr\Http\Message\ResponseInterface;
use TuurioIdVendor\Psr\Http\Message\StreamFactoryInterface;
use WpOrg\Requests\Capability;
use WpOrg\Requests\Transport\Curl;
use WpOrg\Requests\Utility\CaseInsensitiveDictionary;
/**
 * Sends a PSR-7 request with `wp_remote_request()` and returns the answer as a PSR-7 response. The
 * `Host` header is left to the transport, which takes it from the address.
 *
 * Other plugins can change the arguments of every call through filters. While a call of the plugin
 * runs, its own filters with the last priority, which recognise the call by its address, set the
 * certificate check, the ban on redirects, the client's time limit ({@see self::TIMEOUT}, or
 * {@see self::PROVISIONING_TIMEOUT} for the guided setup) and the method,
 * headers and body of the request again, and on cURL the minimum TLS version and the time limit;
 * so a filter of another plugin that raises the time limit cannot let a sign-in or a periodic check
 * wait longer (ANF-KERN-503), and none can change what is sent to Tuurio. After the
 * call the client checks that its filters took effect; if they did not, for example because another
 * plugin removed them, the call counts as failed. An answer that another plugin gives through
 * `pre_http_request` sends nothing over the network, so there is no connection whose certificate
 * could be checked.
 *
 * The minimum TLS version can be set only on a cURL handle; the other transport of WordPress, PHP's
 * streams, has no such setting. So a call is sent only where WordPress can use cURL with TLS
 * ({@see self::curl_usable()}); without it the call fails before anything is sent. And an answer
 * counts only if the call went through the cURL handle on which the client set the minimum
 * ({@see self::force_curl()}): an answer that came another way, for example because another plugin
 * chose another transport for the call, counts as failed (ANF-KERN-314).
 */
final class HttpClient implements ClientInterface
{
    /**
     * Seconds after which a call gives up ("Fristen Block 5").
     */
    public const TIMEOUT = 10;
    /**
     * Seconds after which a call of the guided setup gives up: Tuurio creates the website's client in
     * one of them ("Fristen Block 5", ANF-KERN-503).
     */
    public const PROVISIONING_TIMEOUT = 15;
    /**
     * Functions of PHP's cURL extension without which no call is sent: those WordPress needs to test
     * and to use its cURL transport, and the one with which the client sets the minimum TLS version.
     */
    public const CURL_FUNCTIONS = array('curl_init', 'curl_exec', 'curl_version', 'curl_setopt');
    /**
     * State of the call in progress, or null between calls.
     *
     * @var array{url: string, sent: array<string, mixed>, arguments: bool, answered: bool, verified: bool, curl: bool, certificates: string|bool}|null
     */
    private ?array $call = null;
    /**
     * Creates the client.
     *
     * @param ResponseFactoryInterface $responses PSR-17 factory for the responses.
     * @param StreamFactoryInterface   $streams   PSR-17 factory for their bodies.
     * @param int                      $timeout   Seconds after which a call gives up:
     *                                            {@see self::TIMEOUT}, or
     *                                            {@see self::PROVISIONING_TIMEOUT} for the guided setup.
     * @param bool                     $curl      False lets the client behave as on a host without
     *                                            cURL, for tests. The argument can only refuse calls:
     *                                            true does not make cURL usable where it is not, and
     *                                            the plugin alone builds its client, so no other
     *                                            plugin can use it to switch the rule off.
     */
    public function __construct(private readonly ResponseFactoryInterface $responses, private readonly StreamFactoryInterface $streams, private readonly int $timeout = self::TIMEOUT, private readonly bool $curl = \true)
    {
    }
    /**
     * Tells whether WordPress can send a call to Tuurio through PHP's cURL with TLS (ANF-KERN-314,
     * ANF-WP-401).
     *
     * One definition for the call itself and for the diagnosis, which reports a host without cURL
     * ({@see Checks\CurlTransportCheck}). It is the test WordPress itself runs to
     * choose the transport of an HTTPS call: the functions `curl_init()` and `curl_exec()` exist and
     * the cURL library was built with TLS. Before it the functions that test and the client itself
     * need are asked for ({@see self::CURL_FUNCTIONS}), because a host can switch single functions
     * off (`disable_functions`); a test that cannot be made counts as "not usable", so the call is
     * refused and the diagnosis reports the error instead of failing itself.
     *
     * @return bool True if cURL with TLS is available.
     */
    public static function curl_usable(): bool
    {
        foreach (self::CURL_FUNCTIONS as $name) {
            if (!function_exists($name)) {
                return \false;
            }
        }
        try {
            return Curl::test(array(Capability::SSL => \true));
        } catch (\Throwable) {
            return \false;
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param RequestInterface $request The request.
     *
     * @throws HttpFailure If the call fails, if cURL with TLS is missing (nothing is sent then), if
     *                     its certificate check and the ban on redirects could not be enforced, or if
     *                     its answer did not come through the cURL handle with the minimum TLS
     *                     version.
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        if (!$this->curl || !self::curl_usable()) {
            $failure = new \TuurioId\WordPress\HttpFailure($request, 'The call was not sent, because the cURL extension of PHP with TLS support is missing');
            throw $failure;
        }
        $url = (string) $request->getUri();
        $headers = array();
        foreach ($request->getHeaders() as $name => $values) {
            if ('host' !== strtolower((string) $name)) {
                $headers[(string) $name] = implode(', ', $values);
            }
        }
        $body = (string) $request->getBody();
        $arguments = self::arguments($request->getMethod(), $headers, $this->timeout);
        if ('' !== $body) {
            $arguments['body'] = $body;
        }
        $this->call = array('url' => $url, 'sent' => $arguments, 'arguments' => \false, 'answered' => \false, 'verified' => \false, 'curl' => \false, 'certificates' => \true);
        add_filter('http_request_args', array($this, 'force_arguments'), \PHP_INT_MAX, 2);
        add_filter('pre_http_request', array($this, 'note_answer'), \PHP_INT_MAX, 3);
        add_filter('https_ssl_verify', array($this, 'force_verification'), \PHP_INT_MAX, 2);
        add_action('http_api_curl', array($this, 'force_curl'), \PHP_INT_MAX, 3);
        try {
            $response = wp_remote_request($url, $arguments);
        } finally {
            remove_filter('http_request_args', array($this, 'force_arguments'), \PHP_INT_MAX);
            remove_filter('pre_http_request', array($this, 'note_answer'), \PHP_INT_MAX);
            remove_filter('https_ssl_verify', array($this, 'force_verification'), \PHP_INT_MAX);
            remove_action('http_api_curl', array($this, 'force_curl'), \PHP_INT_MAX);
            $call = $this->finish_call();
        }
        if (null === $call || !$call['arguments'] || !$call['answered'] && !$call['verified']) {
            $failure = new \TuurioId\WordPress\HttpFailure($request, 'The certificate check of the call could not be enforced');
            throw $failure;
        }
        if (is_wp_error($response)) {
            $failure = new \TuurioId\WordPress\HttpFailure($request, 'The call failed');
            throw $failure;
        }
        // An answer from the network counts only from the cURL handle that got the minimum TLS version.
        if (!$call['answered'] && !$call['curl']) {
            $failure = new \TuurioId\WordPress\HttpFailure($request, 'The minimum TLS version of the call could not be enforced');
            throw $failure;
        }
        return $this->response($response);
    }
    /**
     * Returns the arguments every call to Tuurio hands to WordPress, apart from its body (ANF-WP-401,
     * ANF-KERN-503).
     *
     * One definition for the call itself and for whoever needs to know how a call to Tuurio looks to
     * the filters of other plugins, such as the inspection of the certificate, which asks them for the
     * certificate list of such a call ({@see Certificates::server_list()}).
     *
     * @param string                $method  The method.
     * @param array<string, string> $headers The headers by name.
     * @param int                   $timeout Seconds after which the call gives up.
     *
     * @return array{method: string, headers: array<string, string>, timeout: int, redirection: int, sslverify: bool, blocking: bool, stream: bool}
     *         The arguments: certificate check on, no redirects, the time limit, a blocking call whose
     *         answer is not written to a file.
     */
    public static function arguments(string $method, array $headers, int $timeout): array
    {
        return array('method' => $method, 'headers' => $headers, 'timeout' => $timeout, 'redirection' => 0, 'sslverify' => \true, 'blocking' => \true, 'stream' => \false);
    }
    /**
     * Sets the certificate check, the ban on redirects, the time limit and what is sent for the call
     * of the plugin; hooked into `http_request_args` with the last priority (ANF-WP-401,
     * ANF-KERN-503).
     *
     * Every argument the plugin chose is set again as it chose it, so an earlier filter of another
     * plugin that changed one of them, for example raised the time limit, has no effect; a body that
     * an earlier filter added to a call without one is removed again (WordPress's default `null`).
     *
     * @param mixed  $arguments The arguments of the call.
     * @param string $url       The address.
     *
     * @return mixed The arguments, for the call of the plugin with the certificate check on, no
     *               redirects, the client's time limit and its own method, headers
     *               and body.
     */
    public function force_arguments(mixed $arguments, string $url): mixed
    {
        if (null === $this->call || !is_array($arguments) || $url !== $this->call['url']) {
            return $arguments;
        }
        // Without a body of its own, WordPress's default: none, whatever an earlier filter added.
        $arguments = array_replace($arguments, array('body' => null), $this->call['sent']);
        $this->call['arguments'] = \true;
        $this->call['certificates'] = is_string($arguments['sslcertificates'] ?? null) && '' !== $arguments['sslcertificates'] ? $arguments['sslcertificates'] : \true;
        return $arguments;
    }
    /**
     * Notes whether another plugin answered the call instead of sending it; hooked into
     * `pre_http_request` with the last priority.
     *
     * @param mixed  $answer    An answer of an earlier filter, or false.
     * @param mixed  $arguments The arguments of the call.
     * @param string $url       The address.
     *
     * @return mixed The answer as it came in.
     */
    public function note_answer(mixed $answer, mixed $arguments, string $url): mixed
    {
        if (null !== $this->call && $url === $this->call['url'] && \false !== $answer) {
            $this->call['answered'] = \true;
        }
        return $answer;
    }
    /**
     * Sets the certificate check for the call of the plugin; hooked into `https_ssl_verify` with the
     * last priority, the last moment WordPress lets plugins change it.
     *
     * @param mixed  $verify The check as WordPress and other plugins left it.
     * @param string $url    The address.
     *
     * @return mixed The certificate list of the call, or true, for the call of the plugin.
     */
    public function force_verification(mixed $verify, string $url): mixed
    {
        if (null === $this->call || $url !== $this->call['url']) {
            return $verify;
        }
        $this->call['verified'] = \true;
        return $this->call['certificates'];
    }
    /**
     * Sets certificate check, host name check, minimum TLS version, no redirects and the time limit
     * on the cURL handle of the call, and notes that the call goes through that handle with the
     * minimum set; hooked into `http_api_curl` with the last priority (ANF-KERN-314).
     *
     * WordPress runs the hook only for its cURL transport, right before sending. A call for which it
     * never ran, or for which the minimum could not be set, was not protected by it; its answer does
     * not count ({@see self::sendRequest()}).
     *
     * @param mixed  $handle    The cURL handle.
     * @param mixed  $arguments The arguments of the call.
     * @param string $url       The address.
     */
    public function force_curl(mixed $handle, mixed $arguments, string $url): void
    {
        if (null === $this->call || $url !== $this->call['url'] || !$handle instanceof \CurlHandle) {
            return;
        }
        // phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_setopt -- WordPress hands over only the cURL handle; there is no other way to set these options (ANF-KERN-314).
        curl_setopt($handle, \CURLOPT_SSL_VERIFYPEER, \true);
        curl_setopt($handle, \CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($handle, \CURLOPT_FOLLOWLOCATION, \false);
        $minimum = curl_setopt($handle, \CURLOPT_SSLVERSION, \CURL_SSLVERSION_TLSv1_2);
        curl_setopt($handle, \CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($handle, \CURLOPT_CONNECTTIMEOUT, $this->timeout);
        // phpcs:enable WordPress.WP.AlternativeFunctions.curl_curl_setopt
        $this->call['curl'] = $minimum;
    }
    /**
     * Ends the call in progress and returns what the filters noted during it.
     *
     * @return array{url: string, sent: array<string, mixed>, arguments: bool, answered: bool, verified: bool, curl: bool, certificates: string|bool}|null
     *         The state of the call, changed by the filters while it ran.
     *
     * @phpstan-impure
     */
    private function finish_call(): ?array
    {
        $call = $this->call;
        $this->call = null;
        return $call;
    }
    /**
     * Turns the answer of WordPress into a PSR-7 response.
     *
     * @param array<array-key, mixed> $response The answer of `wp_remote_request()`.
     *
     * @return ResponseInterface The response with status, headers and body.
     */
    private function response(array $response): ResponseInterface
    {
        $status = wp_remote_retrieve_response_code($response);
        $result = $this->responses->createResponse(is_int($status) && $status >= 100 ? $status : 500);
        $fields = wp_remote_retrieve_headers($response);
        $fields = $fields instanceof CaseInsensitiveDictionary ? $fields->getAll() : $fields;
        foreach ($fields as $name => $value) {
            $values = array_values(array_filter(is_array($value) ? $value : array($value), 'is_string'));
            if (is_string($name) && array() !== $values) {
                $result = $result->withHeader($name, $values);
            }
        }
        return $result->withBody($this->streams->createStream(wp_remote_retrieve_body($response)));
    }
}

<?php

/**
 * The calls of the guided setup to Tuurio's provisioning interface.
 *
 * Use case UC-01, step 3. Requirements ANF-KERN-602 (1), (a) (the contract version), (c) (the
 * provisioning session only in the header of these calls), (d) (a fixed key against double execution),
 * (i) (the confirmation way and its proof), (j) (the website's name), ANF-KERN-314 (HTTPS with the
 * binding's checked client), ANF-KERN-501 and ANF-KERN-706 (HTTP only through PSR-18 and PSR-17).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioIdVendor\Psr\Http\Client\ClientExceptionInterface;
use TuurioIdVendor\Psr\Http\Message\RequestInterface;
use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Sends one request per call and returns the `data` member of Tuurio's answer.
 *
 * Every answer has Tuurio's form `{"data": …, "meta": …}`; anything else — another status, another
 * content type, a body that is no such object, more than {@see self::MAX_BODY_BYTES} bytes — is a
 * {@see ProvisioningFailure} with only status, content type and length (ANF-KERN-501). Redirects are
 * not followed: the client the binding hands over must not follow them, and an answer 3xx is a
 * failure. Tuurio is addressed only at its fixed base address on the main domain
 * ({@see self::BASE}); nothing of the address comes from an answer.
 */
final class ProvisioningApi
{
    /**
     * Base address of Tuurio's provisioning interface (`PublicProvisioningApiController.kt`).
     */
    public const BASE = 'https://id.tuurio.com/cli/v1/provisioning';
    /**
     * The confirmation way for single writes that the guided setup asks for (ANF-KERN-602 (i)).
     */
    public const CLIENT_WRITE = 'client-write-v1';
    /**
     * The header that carries the proof of a confirmed write.
     */
    public const APPROVAL_HEADER = 'X-Tuurio-Client-Write-Approval';
    /**
     * Largest answer read, in bytes (the creation's answer with its files is far smaller).
     */
    public const MAX_BODY_BYTES = 262144;
    /**
     * Pause before the one repeat of a call Tuurio carries out at most once, in microseconds.
     */
    public const RETRY_PAUSE_MICROSECONDS = 300000;
    /**
     * Creates the calls.
     *
     * @param HttpServices $http The binding's HTTP client and factories.
     */
    public function __construct(private readonly HttpServices $http)
    {
    }
    /**
     * Reads the contract version and the names of the interface, without sign-in.
     *
     * @return array<array-key, mixed> The data.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    public function capabilities(): array
    {
        return $this->object($this->send('GET', '/capabilities'));
    }
    /**
     * Starts a run.
     *
     * @param array<string, mixed> $body The start: kind, addresses, confirmation way, reuse refused.
     *
     * @return array<array-key, mixed> The data: run, device code, address for the browser, deadlines.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    public function start(array $body): array
    {
        return $this->object($this->send('POST', '/handoff/start', $body));
    }
    /**
     * Asks for the state of a run.
     *
     * @param string $handoffId  The run.
     * @param string $deviceCode The run's device code.
     *
     * @return array<array-key, mixed> The data: `PENDING`, or `APPROVED` with the provisioning session.
     *
     * @throws ProvisioningFailure If there is no usable answer; 410 for a run that is gone, 401 for a
     *                             wrong device code.
     */
    public function poll(
        string $handoffId,
        #[\SensitiveParameter]
        string $deviceCode
    ): array
    {
        return $this->object($this->send('POST', '/handoff/poll', ['handoffId' => $handoffId, 'deviceCode' => $deviceCode]));
    }
    /**
     * Asks Tuurio to create the website's client.
     *
     * @param string               $session  The provisioning session.
     * @param string               $key      The fixed key of this attempt against double execution.
     * @param array<string, mixed> $body     The creation, the same at every repeat.
     * @param string|null          $approval The proof of the confirmed write, for the repeat.
     *
     * @return array<array-key, mixed> The data: "confirmation required" or the result.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    public function scaffold(
        #[\SensitiveParameter]
        string $session,
        string $key,
        array $body,
        #[\SensitiveParameter]
        ?string $approval
    ): array
    {
        $headers = ['Authorization' => 'Bearer ' . $session, 'Idempotency-Key' => $key];
        if ($approval !== null) {
            $headers[self::APPROVAL_HEADER] = $approval;
        }
        return $this->object($this->send('POST', '/scaffold', $body, $headers, \true));
    }
    /**
     * Asks whether a write was confirmed.
     *
     * @param string $session   The provisioning session.
     * @param string $commandId The write command.
     *
     * @return array<array-key, mixed>|null The proof, or null while there is none.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    public function approval(
        #[\SensitiveParameter]
        string $session,
        string $commandId
    ): ?array
    {
        $data = $this->send('GET', '/write-commands/' . rawurlencode($commandId) . '/approval', null, ['Authorization' => 'Bearer ' . $session], \true);
        if ($data === null) {
            return null;
        }
        return $this->object($data);
    }
    /**
     * Ends a provisioning session at Tuurio (ANF-KERN-602 (f)).
     *
     * @param string $session The provisioning session.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    public function logout(
        #[\SensitiveParameter]
        string $session
    ): void
    {
        $this->send('POST', '/session/logout', [], ['Authorization' => 'Bearer ' . $session], \true);
    }
    /**
     * Sends a request and returns the `data` member of the answer.
     *
     * @param string                    $method  The method.
     * @param string                    $path    The path below {@see self::BASE}.
     * @param array<string, mixed>|null $body    The JSON body, if any.
     * @param array<string, string>     $headers Further headers.
     * @param bool                      $repeat  True for a call Tuurio carries out at most once: the
     *                                           creation with its fixed key, the proof of a
     *                                           confirmation and the end of the session. Such a call
     *                                           is repeated once, after a short pause, when there
     *                                           is no answer or Tuurio's server fails (5xx); the start
     *                                           and the poll are never repeated (ANF-KERN-503).
     *
     * @return mixed The `data` member.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    private function send(
        string $method,
        string $path,
        ?array $body = null,
        #[\SensitiveParameter]
        array $headers = [],
        bool $repeat = \false
    ): mixed
    {
        try {
            return $this->sendOnce($method, $path, $body, $headers);
        } catch (\TuurioId\Core\Settings\Internal\ProvisioningFailure $failure) {
            if (!$repeat || $failure->status !== \TuurioId\Core\Settings\Internal\ProvisioningFailure::UNREACHABLE && $failure->status < 500) {
                throw $failure;
            }
        }
        usleep(self::RETRY_PAUSE_MICROSECONDS);
        return $this->sendOnce($method, $path, $body, $headers);
    }
    /**
     * Sends a request once and returns the `data` member of the answer.
     *
     * @param string                    $method  The method.
     * @param string                    $path    The path below {@see self::BASE}.
     * @param array<string, mixed>|null $body    The JSON body, if any.
     * @param array<string, string>     $headers Further headers.
     *
     * @return mixed The `data` member.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    private function sendOnce(
        string $method,
        string $path,
        ?array $body,
        #[\SensitiveParameter]
        array $headers
    ): mixed
    {
        $request = $this->http->requests->createRequest($method, self::BASE . $path)->withHeader('Accept', 'application/json');
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($body !== null) {
            $request = $request->withHeader('Content-Type', 'application/json')->withBody($this->http->streams->createStream(self::json($body)));
        }
        return $this->data($request);
    }
    /**
     * Sends a request and reads Tuurio's answer.
     *
     * Request and answer may carry the provisioning session or a new client secret; both are sensitive
     * parameters, so that no trace of an exception holds them (ANF-KERN-431, ANF-KERN-501).
     *
     * @param RequestInterface $request The request.
     *
     * @return mixed The `data` member.
     *
     * @throws ProvisioningFailure If there is no usable answer.
     */
    private function data(
        #[\SensitiveParameter]
        RequestInterface $request
    ): mixed
    {
        try {
            $response = ($this->http->provisioning ?? $this->http->client)->sendRequest($request);
        } catch (ClientExceptionInterface) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(\TuurioId\Core\Settings\Internal\ProvisioningFailure::UNREACHABLE);
        }
        $type = substr($response->getHeaderLine('Content-Type'), 0, 100);
        $text = $response->getBody()->read(self::MAX_BODY_BYTES + 1);
        $failure = new \TuurioId\Core\Settings\Internal\ProvisioningFailure($response->getStatusCode(), $type, strlen($text));
        if ($response->getStatusCode() !== 200 || strlen($text) > self::MAX_BODY_BYTES || !str_starts_with(strtolower($type), 'application/json')) {
            throw $failure;
        }
        try {
            $document = StrictJson::decodeObject($text);
        } catch (InvalidInput) {
            throw $failure;
        }
        if (!array_key_exists('data', $document)) {
            throw $failure;
        }
        return $document['data'];
    }
    /**
     * Requires the data to be an object.
     *
     * @param mixed $data The `data` member.
     *
     * @return array<array-key, mixed> The object's members.
     *
     * @throws ProvisioningFailure If it is no object.
     */
    private function object(
        #[\SensitiveParameter]
        mixed $data
    ): array
    {
        if (!is_array($data) || $data !== [] && array_is_list($data)) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        return $data;
    }
    /**
     * Encodes a body.
     *
     * @param array<string, mixed> $body The body.
     *
     * @return string The JSON text; an empty body is `{}`.
     */
    private static function json(array $body): string
    {
        return $body === [] ? '{}' : (string) json_encode($body, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }
}

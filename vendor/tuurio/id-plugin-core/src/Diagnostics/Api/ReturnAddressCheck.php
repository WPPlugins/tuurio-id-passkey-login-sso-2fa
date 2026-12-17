<?php

/**
 * Check D14 of the diagnosis: the website reaches its own return address from inside.
 *
 * Use case UC-03 (D14). Requirement ANF-KERN-621 D14 and (5): an answer of a blocking rule in front of
 * the return address (firewall, security plugin, host) is an error with this cause; a call that fails
 * without such an answer gives only a hint that the check from inside was not possible, with the test
 * sign-in (D10) as the next step; in no case does a sign-in flow arise (DR-007).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Shared\Api\AddressQuery;
use TuurioId\Core\Shared\Api\Base64Url;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Calls the return address with a fresh random value through the binding's PSR-18 client, which
 * follows no redirects, and looks for {@see ReturnProbe}'s answer.
 *
 * Only the core's own answer repeats the value; any other answer, also a redirect or an empty page,
 * comes from something in front of it. A call that ends without any answer (refused connection, name
 * not found, time limit) proves nothing about a block: many hosts do not let a website call itself
 * (a failed call from inside is no proof of a block).
 */
final class ReturnAddressCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'D14';
    /**
     * Creates the check.
     *
     * @param HttpServices $http   The binding's HTTP client and factories.
     * @param SiteContext  $site   The website's return address.
     * @param RandomSource $random Source of the value of the call.
     * @param Clock        $clock  The current time.
     */
    public function __construct(private readonly HttpServices $http, private readonly SiteContext $site, private readonly RandomSource $random, private readonly Clock $clock)
    {
    }
    /**
     * {@inheritDoc}
     */
    public function identifiers(): array
    {
        return [self::CHECK];
    }
    /**
     * {@inheritDoc}
     */
    public function results(): array
    {
        $value = Base64Url::encode($this->random->bytes(32));
        $address = $this->site->currentSite()->callbackUrl;
        $source = 'call of ' . $address . ' from the website';
        try {
            $response = $this->http->client->sendRequest($this->http->requests->createRequest('GET', AddressQuery::append($address, [\TuurioId\Core\Diagnostics\Api\ReturnProbe::PARAMETER => $value]))->withHeader('Accept', '*/*'));
        } catch (\Throwable $failure) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Hint, UserMessage::DiagnosisReturnNotTestable, ['failure' => $failure::class], $this->clock->now(), $source)];
        }
        $details = ['status' => $response->getStatusCode()];
        if ($response->getStatusCode() === 204 && hash_equals($value, $response->getHeaderLine(\TuurioId\Core\Diagnostics\Api\ReturnProbe::HEADER))) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisReturnReachable, $details, $this->clock->now(), $source)];
        }
        $server = $response->getHeaderLine('Server');
        if ($server !== '' && preg_match('/^[\x20-\x7E]{1,64}$/D', $server) === 1) {
            $details['server'] = $server;
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisReturnBlocked, $details, $this->clock->now(), $source)];
    }
}

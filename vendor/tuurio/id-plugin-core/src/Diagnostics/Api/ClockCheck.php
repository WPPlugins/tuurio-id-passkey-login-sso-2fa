<?php

/**
 * Compares the server's clock with the `Date` header of an answer from Tuurio.
 *
 * Use cases UC-03 and UC-30 (error F3). Requirements ANF-KERN-508 (a deviation beyond the tolerance of
 * "Fristen Block 3" shows in the diagnosis and is reported after ANF-KERN-505) and ANF-KERN-621 (the
 * diagnosis names the deviation of the server's clock).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Binding\Api\HttpServices;
use TuurioId\Core\Oidc\Api\TokenRules;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Asks the tenant's discovery address, reads only the header `Date` of the answer and nothing of its
 * body, and compares it with the clock.
 *
 * `Date` says when the answer was made (RFC 9110 section 6.6.1) and has whole seconds, so the
 * comparison allows the same tolerance as the check of tokens ({@see TokenRules::CLOCK_SKEW_SECONDS}).
 */
final class ClockCheck implements \TuurioId\Core\Diagnostics\Api\DiagnosisCheck
{
    /**
     * Identifier of the check.
     */
    public const CHECK = 'clock';
    /**
     * Creates the check.
     *
     * @param CoreSettings $settings The configured tenant domain.
     * @param HttpServices $http     The binding's HTTP client and factories.
     * @param Clock        $clock    The server's clock.
     */
    public function __construct(private readonly CoreSettings $settings, private readonly HttpServices $http, private readonly Clock $clock)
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
        $now = $this->clock->now();
        $connection = $this->settings->connection();
        if ($connection === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisNotConnected, [], $now, 'settings of the website')];
        }
        $address = $connection->issuer->value . '/.well-known/openid-configuration';
        try {
            $date = $this->http->client->sendRequest($this->http->requests->createRequest('GET', $address)->withHeader('Accept', 'application/json'))->getHeaderLine('Date');
        } catch (\Throwable) {
            $date = '';
        }
        $tuurioTime = self::parse($date);
        if ($tuurioTime === null) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::NotChecked, UserMessage::DiagnosisClockNotChecked, [], $now, 'header Date of ' . $address)];
        }
        $deviation = $now - $tuurioTime;
        $details = ['deviation_seconds' => $deviation, 'tolerance_seconds' => TokenRules::CLOCK_SKEW_SECONDS];
        if (abs($deviation) > TokenRules::CLOCK_SKEW_SECONDS) {
            return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Error, UserMessage::DiagnosisClockSkew, $details, $now, 'header Date of ' . $address, [(string) $deviation])];
        }
        return [new \TuurioId\Core\Diagnostics\Api\DiagnosisResult(self::CHECK, \TuurioId\Core\Diagnostics\Api\DiagnosisStatus::Ok, UserMessage::DiagnosisClockOk, $details, $now, 'header Date of ' . $address)];
    }
    /**
     * Reads an HTTP date in the preferred form `Sun, 06 Nov 1994 08:49:37 GMT`.
     *
     * @param string $date The header's value.
     *
     * @return int|null The Unix time, or null if the value has another form.
     */
    public static function parse(string $date): ?int
    {
        if (preg_match('/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun), \d{2} (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) \d{4} \d{2}:\d{2}:\d{2} GMT$/D', $date) !== 1) {
            return null;
        }
        $parsed = \DateTimeImmutable::createFromFormat('!D, d M Y H:i:s \G\M\T', $date, new \DateTimeZone('UTC'));
        return $parsed === \false ? null : $parsed->getTimestamp();
    }
}

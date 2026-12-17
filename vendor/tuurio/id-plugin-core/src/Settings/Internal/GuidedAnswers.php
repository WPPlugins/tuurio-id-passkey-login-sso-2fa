<?php

/**
 * Reading Tuurio's answers of the guided setup.
 *
 * Use case UC-01, step 3, errors F2 and F9. Requirements ANF-KERN-602 (1) with (a), (e), (7), (7b) and
 * (j): contract version checked before the start, only Tuurio's answer taken over as the proof of the
 * registration and the address of the tenant's administration, the confirmation way `client-write-v1`
 * and its proof, the website's name with the date of the creation; ANF-KERN-138 (1), ANF-KERN-501 and
 * ANF-KERN-747 (1).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\SiteAreas;
use TuurioId\Core\Binding\Api\SiteContext;
use TuurioId\Core\Binding\Api\SystemInfo;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Settings\Api\Setup;
use TuurioId\Core\Shared\Api\Clock;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\RandomSource;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Checks every member of Tuurio's answers against its form and builds the run and the created client
 * from them; an answer that does not fit ends the step with a {@see ProvisioningFailure}.
 *
 * Only reads and builds values; it neither stores nor sends anything.
 *
 * Example:
 *
 * ```php
 * $run = $answers->newRun($started, $plan);
 * ```
 */
final class GuidedAnswers
{
    /**
     * Form of a UUID as Tuurio writes it.
     */
    public const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';
    /**
     * Form of a token or code from Tuurio.
     */
    private const TOKEN_PATTERN = '/^[\x21-\x7E]{16,512}$/D';
    /**
     * Form of the identifier of a run from Tuurio: the characters of URL-safe Base64, at most as many
     * as Tuurio's poll takes (`PublicProvisioningApiController.kt`).
     *
     * Tuurio names a run `tph_` and 32 characters of URL-safe Base64, which hold `-` and `_`
     * (`ProvisioningCliHandoffService.kt`). The core takes every identifier of
     * that alphabet and length, so that another prefix or a longer random part at Tuurio does not end
     * the guided way; the identifier only goes back to Tuurio in the body of the poll.
     */
    private const HANDOFF_PATTERN = '/^[A-Za-z0-9_-]{1,80}$/D';
    /**
     * The address of Tuurio's own pages for the confirmation in the browser.
     */
    private const BROWSER_BASE = 'https://id.tuurio.com/';
    /**
     * Creates the reader.
     *
     * @param SiteAreas    $areas     The areas, for the plan of the addresses.
     * @param SystemInfo   $system    Name and time zone of the website.
     * @param SiteContext  $site      The website, for its host if it has no name.
     * @param Clock        $clock     The clock.
     * @param RandomSource $random    Source of the fixed key of a run.
     * @param string       $framework The kind of website the binding names to Tuurio.
     */
    public function __construct(private readonly SiteAreas $areas, private readonly SystemInfo $system, private readonly SiteContext $site, private readonly Clock $clock, private readonly RandomSource $random, private readonly string $framework)
    {
    }
    /**
     * Reads the run Tuurio started.
     *
     * @param array<array-key, mixed> $started The data of the start.
     * @param GuidedPlan              $plan    The approved addresses.
     *
     * @return GuidedRun The run.
     *
     * @throws ProvisioningFailure If a member is missing or of the wrong form.
     */
    public function newRun(array $started, \TuurioId\Core\Settings\Internal\GuidedPlan $plan): \TuurioId\Core\Settings\Internal\GuidedRun
    {
        $handoffId = $started['handoffId'] ?? null;
        $deviceCode = $started['deviceCode'] ?? null;
        $browserUrl = $started['verificationUriComplete'] ?? null;
        $interval = $started['pollIntervalSeconds'] ?? null;
        if (!is_string($handoffId) || preg_match(self::HANDOFF_PATTERN, $handoffId) !== 1 || !is_string($deviceCode) || preg_match(self::TOKEN_PATTERN, $deviceCode) !== 1 || !is_string($browserUrl) || !str_starts_with($browserUrl, self::BROWSER_BASE) || preg_match(CoreSettings::URL_PATTERN, $browserUrl) !== 1 || !is_int($interval) || $interval < 1 || $interval > 60) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        return (new \TuurioId\Core\Settings\Internal\GuidedRun($handoffId, $deviceCode, $browserUrl, $interval, $plan->fingerprint(), bin2hex($this->random->bytes(16)), $this->projectName()))->until($this->validUntil($started['expiresAt'] ?? null));
    }
    /**
     * Returns until when the current step of a run holds: Tuurio's deadline for it, but never later
     * than the end of the run in the store, which every stored step renews (UC-01 step 3).
     *
     * @param mixed $deadline Tuurio's deadline as an instant of ISO 8601, or anything else for none.
     *
     * @return int The Unix time.
     */
    public function validUntil(mixed $deadline): int
    {
        $end = $this->clock->now() + \TuurioId\Core\Settings\Internal\GuidedRun::SECONDS;
        if (!is_string($deadline) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,9})?(?:Z|[+-]\d{2}:\d{2})$/D', $deadline) !== 1) {
            return $end;
        }
        try {
            $at = (new \DateTimeImmutable($deadline))->getTimestamp();
        } catch (\Exception) {
            return $end;
        }
        return max($this->clock->now(), min($at, $end));
    }
    /**
     * Reads the provisioning session of an approved run.
     *
     * @param array<array-key, mixed> $polled The data of the poll.
     * @param GuidedRun               $run    The run.
     *
     * @return GuidedRun The run with the session.
     *
     * @throws ProvisioningFailure If the run is not approved, the session is not usable, the tenant
     *                             domain is the main domain or Tuurio did not grant the confirmation way.
     */
    public function approved(array $polled, \TuurioId\Core\Settings\Internal\GuidedRun $run): \TuurioId\Core\Settings\Internal\GuidedRun
    {
        $session = $polled['session'] ?? null;
        if (($polled['status'] ?? null) !== 'APPROVED' || !is_array($session)) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        $token = $session['sessionToken'] ?? null;
        $issuerValue = $session['issuer'] ?? null;
        if (!is_string($token) || preg_match(self::TOKEN_PATTERN, $token) !== 1 || !is_string($issuerValue) || ($session['clientWriteProtocol'] ?? null) !== \TuurioId\Core\Settings\Internal\ProvisioningApi::CLIENT_WRITE) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        try {
            $issuer = Issuer::fromString($issuerValue);
        } catch (InvalidInput) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        $adminUrl = $session['tenantAdminClientsUrl'] ?? null;
        $plan = $session['paymentTier'] ?? null;
        $tenantId = $session['tenantId'] ?? null;
        return $run->withSession($token, $issuer->value, is_string($adminUrl) && \TuurioId\Core\Settings\Internal\GuidedProof::onTenant($adminUrl, $issuer) ? $adminUrl : null, is_string($plan) && preg_match('/^[A-Za-z0-9 ._-]{1,60}$/D', $plan) === 1 ? $plan : null, is_string($tenantId) && preg_match(CoreSettings::TENANT_ID_PATTERN, $tenantId) === 1 ? $tenantId : null)->until($this->validUntil(null));
    }
    /**
     * Reads Tuurio's answer that the write needs a confirmation.
     *
     * @param array<array-key, mixed> $result The data of the creation.
     * @param GuidedRun               $run    The run.
     *
     * @return GuidedRun The run waiting for the confirmation.
     *
     * @throws ProvisioningFailure If the run already holds a proof, the command or its address are not
     *                             of their form, the address is not the confirmation on the tenant, or
     *                             the answer carries access data.
     */
    public function awaitingConfirmation(
        #[\SensitiveParameter]
        array $result,
        \TuurioId\Core\Settings\Internal\GuidedRun $run
    ): \TuurioId\Core\Settings\Internal\GuidedRun
    {
        $commandId = $result['clientWriteCommandId'] ?? null;
        $url = $result['clientWriteConfirmationUrl'] ?? null;
        if ($run->approval !== null || !is_string($commandId) || preg_match(self::UUID_PATTERN, $commandId) !== 1 || !is_string($url) || !empty($result['files']) || !empty($result['registeredClients'])) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        $expected = $run->issuer . '/admin/provisioning/write-commands/' . $commandId;
        if ($url !== $expected && preg_match('#^' . preg_quote($expected, '#') . '\?ui_locales=[A-Za-z]{2,8}(-[A-Za-z0-9]{1,8})*$#D', $url) !== 1) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        return $run->awaitingConfirmation($commandId, $url)->until($this->validUntil($result['clientWriteCommandExpiresAt'] ?? null));
    }
    /**
     * Reads the created client from Tuurio's answer.
     *
     * Use case UC-01, step 3 (ANF-KERN-602 (e), (7), (7b)): client ID and client secret only from the
     * file `apps/<slug>/.env` of the answer ({@see GuidedProof::envFile()}), the tenant domain there the one of
     * the provisioning session, the client ID the one of the proof, and the proof must name the approved
     * return addresses of every target of the plan, not only of the main one, and its logout
     * notification address (ANF-KERN-138 (1)).
     * Further return addresses in the proof are kept: they are registered at Tuurio, and D11 judges
     * the record.
     *
     * @param array<array-key, mixed> $result The data of the creation.
     * @param GuidedRun               $run    The run.
     *
     * @return array{clientId: string, secret: string, registration: array<string, mixed>} The client.
     *
     * @throws ProvisioningFailure If the answer is not a complete creation of this run's client.
     */
    public function created(
        #[\SensitiveParameter]
        array $result,
        \TuurioId\Core\Settings\Internal\GuidedRun $run
    ): array
    {
        $clients = $result['registeredClients'] ?? null;
        $client = is_array($clients) && array_is_list($clients) && count($clients) === 1 && is_array($clients[0]) ? $clients[0] : null;
        $env = \TuurioId\Core\Settings\Internal\GuidedProof::envFile($result['files'] ?? null, $this->framework);
        $plan = $this->plan();
        $clientId = $client['clientId'] ?? null;
        $secret = $env['TUURIO_CLIENT_SECRET'] ?? '';
        $redirects = \TuurioId\Core\Settings\Internal\GuidedProof::urls($client['redirectUris'] ?? null);
        $postLogout = \TuurioId\Core\Settings\Internal\GuidedProof::urls($client['postLogoutRedirectUris'] ?? null);
        $backChannel = $client['backChannelLogoutUri'] ?? null;
        if ($client === null || !$plan instanceof \TuurioId\Core\Settings\Internal\GuidedPlan || $plan->fingerprint() !== $run->fingerprint || !is_string($clientId) || preg_match(CoreSettings::CLIENT_ID_PATTERN, $clientId) !== 1 || ($env['TUURIO_CLIENT_ID'] ?? null) !== $clientId || ($env['TUURIO_ISSUER'] ?? null) !== $run->issuer || $secret === '' || strlen($secret) > Setup::MAX_SECRET_BYTES || preg_match('/[\x00-\x1F\x7F]/', $secret) === 1 || $redirects === null || $postLogout === null || !\TuurioId\Core\Settings\Internal\GuidedProof::namesEveryTarget($plan, $redirects, $postLogout) || $backChannel !== $plan->backChannelLogoutUrl()) {
            throw new \TuurioId\Core\Settings\Internal\ProvisioningFailure(200, 'application/json');
        }
        return ['clientId' => $clientId, 'secret' => $secret, 'registration' => [CoreSettings::REGISTERED_CLIENT_ID => $clientId, CoreSettings::REGISTERED_REDIRECT_URIS => $redirects, CoreSettings::REGISTERED_POST_LOGOUT_URIS => $postLogout, CoreSettings::REGISTERED_BACK_CHANNEL_URI => $backChannel, CoreSettings::TENANT_ADMIN_URL => $run->adminUrl, CoreSettings::TENANT_PLAN => $run->plan]];
    }
    /**
     * Tells whether Tuurio offers the guided way to this website.
     *
     * @param array<array-key, mixed> $capabilities The data of the capabilities.
     *
     * @return bool True for a supported contract version, the confirmation way with its header, the
     *              logout notification field and this kind of website.
     */
    public function supported(array $capabilities): bool
    {
        $frameworks = $capabilities['supportedFrameworks'] ?? null;
        return in_array($capabilities['contractVersion'] ?? null, GuidedSetup::SUPPORTED_CONTRACTS, \true) && ($capabilities['clientWriteConsentProtocol'] ?? null) === \TuurioId\Core\Settings\Internal\ProvisioningApi::CLIENT_WRITE && ($capabilities['clientWriteApprovalHeader'] ?? null) === \TuurioId\Core\Settings\Internal\ProvisioningApi::APPROVAL_HEADER && ($capabilities['backChannelLogoutUriField'] ?? null) === 'backChannelLogoutUri' && is_array($frameworks) && in_array($this->framework, $frameworks, \true);
    }
    /**
     * Builds the plan of the addresses of this installation.
     *
     * @return GuidedPlan|UserMessage The plan, or why the guided way cannot register them (E-A3;
     *                                {@see GuidedPlan::of()}).
     *
     * @throws \RuntimeException If the binding cannot list the areas.
     */
    public function plan(): \TuurioId\Core\Settings\Internal\GuidedPlan|UserMessage
    {
        return \TuurioId\Core\Settings\Internal\GuidedPlan::of($this->areas->areas());
    }
    /**
     * Returns the website's name for Tuurio, with the date of the creation.
     *
     * Use case UC-01, step 3 (ANF-KERN-602 (j)): the name carries the day of the creation, for
     * example "Example Shop (03.11.2026)", in the website's time zone, so that a client created by the
     * guided way can be told apart in the tenant's administration like one created by hand. Only the
     * name is cut, as Tuurio counts it, so that the name with its date stays within
     * {@see GuidedSetup::MAX_NAME} UTF-16 code units and a name with emoji near the limit does not make Tuurio
     * refuse the creation and end the run. Characters are kept as they are; the cut never splits one.
     *
     * @return string The name the binding names, without spaces at the edges, or the host of the
     *                website if it is empty, followed by the date in brackets.
     */
    private function projectName(): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $this->system->websiteName()));
        if ($name === '' || preg_match('//u', $name) !== 1) {
            $name = (string) parse_url($this->site->currentSite()->baseUrl, \PHP_URL_HOST);
        }
        try {
            $zone = new \DateTimeZone($this->system->timeZone());
        } catch (\Exception) {
            $zone = new \DateTimeZone('UTC');
        }
        $date = ' (' . (new \DateTimeImmutable('@' . $this->clock->now()))->setTimezone($zone)->format('d.m.Y') . ')';
        $cut = '';
        $units = strlen($date);
        foreach (preg_split('//u', $name, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $character) {
            // Four bytes in UTF-8 are a character outside the Basic Multilingual Plane: two units in UTF-16.
            $units += strlen($character) === 4 ? 2 : 1;
            if ($units > GuidedSetup::MAX_NAME) {
                break;
            }
            $cut .= $character;
        }
        return trim($cut) . $date;
    }
    /**
     * Names the fixed message for a refusal of Tuurio that ends the guided way.
     *
     * Only the status tells the cases apart: Tuurio's error code follows from the status, and its
     * text is never read (ANF-KERN-501). Each of the two statuses stands for two reasons at Tuurio,
     * so each message names both and what to do.
     *
     * @param ProvisioningFailure $failure The failure.
     *
     * @return UserMessage Contract or plan limit for 402 (UC-01 F2), right or plan for 403 (UC-01 F9),
     *                     the general message otherwise.
     */
    public static function refusal(\TuurioId\Core\Settings\Internal\ProvisioningFailure $failure): UserMessage
    {
        return match ($failure->status) {
            402 => UserMessage::GuidedNoContract,
            403 => UserMessage::GuidedNoPermission,
            default => UserMessage::GuidedFailed,
        };
    }
    /**
     * Tells whether a failure may pass, so that the run stays and "continue" asks again.
     *
     * @param ProvisioningFailure $failure The failure.
     *
     * @return bool True for no answer, a limit of Tuurio (429) or a fault of its server (5xx).
     */
    public static function passing(\TuurioId\Core\Settings\Internal\ProvisioningFailure $failure): bool
    {
        return $failure->status === \TuurioId\Core\Settings\Internal\ProvisioningFailure::UNREACHABLE || $failure->status === 429 || $failure->status >= 500;
    }
}

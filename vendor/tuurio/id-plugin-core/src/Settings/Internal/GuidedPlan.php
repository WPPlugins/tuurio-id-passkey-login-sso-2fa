<?php

/**
 * The addresses the guided setup registers at Tuurio, built from the website's areas.
 *
 * Use case UC-01, step 3, and UC-33. Requirements ANF-KERN-602 (b) (the administrator approves the
 * addresses, and they are not changed afterwards), E-A3 (more addresses with their own domain than the
 * guided way takes: only the way by hand), ANF-KERN-604 (the addresses come from the website's
 * address; the logout notification address only with HTTPS), ANF-KERN-138 (areas) and ANF-WP-112 (one
 * website at Tuurio with the addresses of every site).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Binding\Api\SiteArea;
use TuurioId\Core\Diagnostics\Api\RegisteredAddresses;
use TuurioId\Core\Shared\Api\SiteAddress;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * One main target — the main address of the installation ({@see RegisteredAddresses::mainAddress()}) —
 * and at most {@see self::MAX_ADDITIONAL_TARGETS} further targets, one per further origin.
 *
 * Tuurio's guided way takes one main target and at most four further ones, each with its own origin
 * and one return address after the sign-in and one after the sign-out
 * (`ProvisioningApplicationIntentPolicy.kt`, "Each application target must use a distinct exact
 * origin"): two addresses of one origin with different return addresses, such as areas in subfolders
 * of one host, cannot both be registered. Such an installation, or one that needs more targets, gets
 * no plan but the reason, and the setup offers only the way by hand. The logout notification address
 * is the one of the main target, the only one Tuurio keeps for a website. The fingerprint names exactly
 * these addresses;
 * the page shows them with it, and the start of the guided way goes on only with the same fingerprint,
 * so an address that changed after it was shown needs a new approval.
 */
final class GuidedPlan
{
    /**
     * Further targets Tuurio's guided way takes at most.
     */
    public const MAX_ADDITIONAL_TARGETS = 4;
    /**
     * Creates the plan.
     *
     * @param SiteAddress       $main       The main target.
     * @param list<SiteAddress> $additional The further targets, one per further origin.
     */
    private function __construct(public readonly SiteAddress $main, public readonly array $additional)
    {
    }
    /**
     * Builds the plan of an installation.
     *
     * @param list<SiteArea> $areas Every area with all its addresses, the main area first.
     *
     * @return self|UserMessage The plan, or why the guided way cannot register these addresses:
     *                          {@see UserMessage::GuidedSharedHost} for two addresses of one origin with
     *                          different return addresses, {@see UserMessage::GuidedTooManyAddresses}
     *                          for more origins than Tuurio takes.
     *
     * @throws \InvalidArgumentException If no area is given.
     */
    public static function of(array $areas): self|UserMessage
    {
        $main = RegisteredAddresses::mainAddress($areas);
        $byOrigin = [self::origin($main) => $main];
        foreach ($areas as $area) {
            foreach ($area->addresses as $address) {
                $origin = self::origin($address);
                $known = $byOrigin[$origin] ?? null;
                if ($known === null) {
                    $byOrigin[$origin] = $address;
                } elseif ($known->callbackUrl !== $address->callbackUrl || $known->postLogoutUrl !== $address->postLogoutUrl) {
                    return UserMessage::GuidedSharedHost;
                }
            }
        }
        $additional = array_values(array_slice($byOrigin, 1));
        if (count($additional) > self::MAX_ADDITIONAL_TARGETS) {
            return UserMessage::GuidedTooManyAddresses;
        }
        return new self($main, $additional);
    }
    /**
     * Returns every target of the plan.
     *
     * @return list<SiteAddress> The main target first, then the further ones.
     */
    public function targets(): array
    {
        return [$this->main, ...$this->additional];
    }
    /**
     * Returns the logout notification address of the main target, if Tuurio takes it.
     *
     * @return string|null The address with HTTPS, or null (ANF-KERN-604: only HTTPS).
     */
    public function backChannelLogoutUrl(): ?string
    {
        return str_starts_with($this->main->backChannelLogoutUrl, 'https://') ? $this->main->backChannelLogoutUrl : null;
    }
    /**
     * Returns the addresses for the start of the run.
     *
     * @return array<string, mixed> The members `deploymentBaseUrl`, `redirectUri`,
     *                              `postLogoutRedirectUri`, `backChannelLogoutUri` if any, and
     *                              `additionalTargets`.
     */
    public function startFields(): array
    {
        $fields = ['deploymentBaseUrl' => $this->main->baseUrl, 'redirectUri' => $this->main->callbackUrl, 'postLogoutRedirectUri' => $this->main->postLogoutUrl];
        $backChannel = $this->backChannelLogoutUrl();
        if ($backChannel !== null) {
            $fields['backChannelLogoutUri'] = $backChannel;
        }
        $fields['additionalTargets'] = array_map(static fn(SiteAddress $target): array => ['deploymentBaseUrl' => $target->baseUrl, 'redirectUri' => $target->callbackUrl, 'postLogoutRedirectUri' => $target->postLogoutUrl], $this->additional);
        return $fields;
    }
    /**
     * Returns the fingerprint of the addresses.
     *
     * @return string 64 hexadecimal digits: SHA-256 of the start fields.
     */
    public function fingerprint(): string
    {
        return hash('sha256', (string) json_encode($this->startFields(), \JSON_UNESCAPED_SLASHES));
    }
    /**
     * Returns the origin of an address.
     *
     * @param SiteAddress $address The address.
     *
     * @return string Scheme, host and port, for example `https://shop.example:443`.
     */
    private static function origin(SiteAddress $address): string
    {
        $parts = parse_url($address->baseUrl);
        $scheme = is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = is_array($parts) ? strtolower($parts['host'] ?? '') : '';
        $port = is_array($parts) ? $parts['port'] ?? ($scheme === 'https' ? 443 : 80) : 0;
        return $scheme . '://' . $host . ':' . $port;
    }
}

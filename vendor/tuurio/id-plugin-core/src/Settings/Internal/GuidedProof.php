<?php

/**
 * Reading the proof of the client Tuurio created in the guided setup.
 *
 * Use case UC-01, step 3. Requirements ANF-KERN-602 (e), (7), (7b) (client ID and client secret only
 * from the file of the answer; the proof names the approved return addresses of every target and its
 * logout notification address) and ANF-KERN-138 (1).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Internal;

use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\GuidedSetup;
use TuurioId\Core\Shared\Api\Issuer;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Checks the members of Tuurio's proof against their forms; a member that does not fit reads as none.
 *
 * Example:
 *
 * ```php
 * $env = GuidedProof::envFile($result['files'] ?? null, 'PHP_WEB');
 * ```
 */
final class GuidedProof
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether Tuurio's proof names the two return addresses of every target of the plan.
     *
     * @param GuidedPlan   $plan       The approved addresses.
     * @param list<string> $redirects  The return addresses after the sign-in of the proof.
     * @param list<string> $postLogout The return addresses after the sign-out of the proof.
     *
     * @return bool True if every target's addresses are among them.
     */
    public static function namesEveryTarget(\TuurioId\Core\Settings\Internal\GuidedPlan $plan, array $redirects, array $postLogout): bool
    {
        foreach ($plan->targets() as $target) {
            if (!in_array($target->callbackUrl, $redirects, \true) || !in_array($target->postLogoutUrl, $postLogout, \true)) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Tells whether an address from Tuurio lies on the tenant.
     *
     * @param string $url    The address.
     * @param Issuer $issuer The tenant domain.
     *
     * @return bool True for an `https://` address on the host of the tenant domain.
     */
    public static function onTenant(string $url, Issuer $issuer): bool
    {
        return preg_match(CoreSettings::URL_PATTERN, $url) === 1 && str_starts_with($url, rtrim($issuer->value, '/') . '/');
    }
    /**
     * Reads a list of addresses of Tuurio's proof.
     *
     * @param mixed $value The member.
     *
     * @return list<string>|null The addresses, or null unless it is a list of 1 to 10 of them, each of
     *                           the form {@see SiteAddress::isReturnAddress()} accepts.
     */
    public static function urls(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value) || $value === [] || count($value) > 10) {
            return null;
        }
        $urls = [];
        foreach ($value as $url) {
            if (!is_string($url) || !SiteAddress::isReturnAddress($url)) {
                return null;
            }
            $urls[] = $url;
        }
        return $urls;
    }
    /**
     * Reads the file with the created client's credentials from the creation's answer:
     * `apps/<slug>/.env` of the framework the binding named to Tuurio (UC-01, guided way;
     * ANF-KERN-602).
     *
     * Tuurio writes the credentials of a client it creates into one file per framework under
     * `apps/<slug>/.env` (`ProvisioningCliScaffoldService.kt`, `provision()` and
     * `buildScaffoldFiles()`), where the slug is the framework's name in lower case with hyphens for
     * underscores, for example `PHP_WEB` → `php-web` and `NODE_JS` → `node-js`, as for every
     * framework Tuurio lists (`ProvisioningCliModels.kt`, `ProvisioningFramework`). The `.env` at the
     * top is not the file: Tuurio writes it only into the templates for an existing client, which
     * the guided way never asks for; the top of a creation holds `.env.example` without credentials.
     * Only this one path counts, so no other file of the answer is ever read as credentials.
     *
     * @param mixed  $files     The member `files`.
     * @param string $framework The framework the binding named to Tuurio, of the form
     *                          {@see GuidedSetup::FRAMEWORK_PATTERN}.
     *
     * @return array<string, string> Its entries by name; empty if there is none.
     */
    public static function envFile(mixed $files, string $framework): array
    {
        if (!is_array($files)) {
            return [];
        }
        $path = 'apps/' . strtolower(str_replace('_', '-', $framework)) . '/.env';
        foreach ($files as $file) {
            if (is_array($file) && ($file['path'] ?? null) === $path && is_string($file['content'] ?? null)) {
                $entries = [];
                foreach (preg_split('/\r?\n/', $file['content']) ?: [] as $line) {
                    if (preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/D', $line, $match) === 1) {
                        $entries[$match[1]] = $match[2];
                    }
                }
                return $entries;
            }
        }
        return [];
    }
}

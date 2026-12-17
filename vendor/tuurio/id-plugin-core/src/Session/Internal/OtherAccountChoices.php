<?php

/**
 * Keeping and reading the choice a browser keeps after a sign-in with another account.
 *
 * Use case UC-01. Requirements ANF-KERN-315 (the Tuurio account is not the one of the address
 * entered; the sign-in page offers two ways) and ANF-KERN-144 (the entry point goes on with the new
 * flow).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Internal;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Binding\Api\EntryPointInfo;
use TuurioId\Core\Binding\Api\ShortLivedStore;
use TuurioId\Core\Oidc\Api\VerifiedSignIn;
use TuurioId\Core\Protection\Api\BrowserBinding;
use TuurioId\Core\Session\Api\SignIn;
use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\StrictJson;
/**
 * Keeps and reads the choice by the fingerprint of the browser's binding.
 *
 * An entry that cannot be read counts as no entry.
 *
 * Example:
 *
 * ```php
 * OtherAccountChoices::keep($store, $binding, $verified, $entered);
 * $choice = OtherAccountChoices::read($store, $request);
 * ```
 */
final class OtherAccountChoices
{
    /**
     * Prevents instances; the class offers its functions only.
     */
    private function __construct()
    {
    }
    /**
     * Keeps the choice of this browser for {@see SignIn::CHOICE_SECONDS}.
     *
     * @param ShortLivedStore $choices  The store that holds the choices.
     * @param string          $binding  The value of the browser's binding.
     * @param VerifiedSignIn  $verified The completed flow with the other account.
     * @param string          $entered  The address entered, normalised.
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function keep(ShortLivedStore $choices, string $binding, VerifiedSignIn $verified, string $entered): void
    {
        $choice = ['entered' => $entered, 'tuurio' => \TuurioId\Core\Session\Internal\SignInStart::normalised($verified->identity->email ?? ''), 'target' => $verified->context->target, 'landing' => ($verified->context->values[SignIn::LANDING] ?? null) === '1'];
        $entry = $verified->context->values[EntryPointInfo::FLOW_VALUE] ?? null;
        if (is_string($entry)) {
            $choice['entry'] = $entry;
        }
        $choices->put(SignIn::CHOICE_PREFIX . BrowserBinding::fingerprint($binding), StrictJson::encode($choice), SignIn::CHOICE_SECONDS);
    }
    /**
     * Reads the choice of this browser.
     *
     * @param ShortLivedStore        $choices The store that holds the choices.
     * @param ServerRequestInterface $request The request.
     *
     * @return array{entered: string, tuurio: string, target: string, landing: bool, entry: string|null}|null The
     *         entry, or null; the entry point the first flow began at goes on with the new one
     *         (ANF-KERN-144).
     *
     * @throws \RuntimeException If the store fails.
     */
    public static function read(ShortLivedStore $choices, ServerRequestInterface $request): ?array
    {
        $binding = BrowserBinding::fromRequest($request);
        $stored = $binding === null ? null : $choices->get(SignIn::CHOICE_PREFIX . BrowserBinding::fingerprint($binding));
        if ($stored === null) {
            return null;
        }
        try {
            $entry = StrictJson::decodeObject($stored);
            $entered = StrictJson::requiredString($entry, 'entered');
            $tuurio = StrictJson::requiredString($entry, 'tuurio');
            $target = StrictJson::requiredString($entry, 'target');
            $landing = StrictJson::optionalBool($entry, 'landing') ?? \false;
            $point = StrictJson::optionalString($entry, 'entry');
        } catch (InvalidInput) {
            return null;
        }
        return ['entered' => $entered, 'tuurio' => $tuurio, 'target' => $target, 'landing' => $landing, 'entry' => $point];
    }
}

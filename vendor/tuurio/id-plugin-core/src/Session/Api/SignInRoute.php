<?php

/**
 * Where the two-step sign-in page continues after the e-mail address.
 *
 * Use case UC-12, step 0. Requirements ANF-KERN-401 and ANF-KERN-403.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names the next step: the website's password field, the Tuurio sign-in, or a pause.
 */
final class SignInRoute
{
    /**
     * Show the website's password field.
     */
    public const PASSWORD = 'password';
    /**
     * Continue with the Tuurio sign-in.
     */
    public const TUURIO = 'tuurio';
    /**
     * Too many queries; show {@see UserMessage::SignInPaused}.
     */
    public const PAUSED = 'paused';
    /**
     * Creates the route.
     *
     * @param string      $step      One of the constants.
     * @param string|null $loginHint For {@see self::TUURIO}: the address to pass as `login_hint`.
     */
    private function __construct(public readonly string $step, public readonly ?string $loginHint)
    {
    }
    /**
     * The website's password field.
     *
     * @return self The route.
     */
    public static function password(): self
    {
        return new self(self::PASSWORD, null);
    }
    /**
     * The Tuurio sign-in.
     *
     * @param string|null $loginHint The address to pass on, or null.
     *
     * @return self The route.
     */
    public static function tuurio(?string $loginHint): self
    {
        return new self(self::TUURIO, $loginHint);
    }
    /**
     * A pause because of too many queries.
     *
     * @return self The route.
     */
    public static function paused(): self
    {
        return new self(self::PAUSED, null);
    }
    /**
     * Returns the message to show, if any.
     *
     * @return UserMessage|null {@see UserMessage::SignInPaused} for a pause, otherwise null.
     */
    public function message(): ?UserMessage
    {
        return $this->step === self::PAUSED ? UserMessage::SignInPaused : null;
    }
}

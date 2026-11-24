<?php

/**
 * What the plugin tells an operator whose website logout notifications from Tuurio do not reach.
 *
 * Use cases UC-33 (steps 1 to 4, error F2) and UC-01 (error F4). Requirement ANF-KERN-632 (Tuurio's
 * sender address for a firewall, with the date of the statement and the advice to check it after a
 * move of Tuurio; the consequence; shorter sessions as the remedy, while the check during the
 * session keeps working).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Diagnostics\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The one place of Tuurio's sender address, used by check D4 and by the binding's settings page,
 * where an operator who knows of the problem finds the same text.
 */
final class LogoutDelivery
{
    /**
     * The address Tuurio sends logout notifications from (TUU-077).
     */
    public const SENDER_ADDRESS = '188.34.101.185/32';
    /**
     * The date of Tuurio's statement about the sender address (TUU-077).
     */
    public const STATED_ON = '2026-10-13';
    /**
     * Prevents instances; the class offers its text only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the text for a website that logout notifications do not reach.
     *
     * @return array{UserMessage, list<string>} The text and the values of its placeholders after the
     *                                          provider's name: the sender address and the date of
     *                                          the statement.
     */
    public static function hint(): array
    {
        return [UserMessage::DiagnosisLogoutUnreachable, self::values()];
    }
    /**
     * Returns the values the texts about the sender address name.
     *
     * @return list<string> The sender address and the date of the statement.
     */
    public static function values(): array
    {
        return [self::SENDER_ADDRESS, self::STATED_ON];
    }
}

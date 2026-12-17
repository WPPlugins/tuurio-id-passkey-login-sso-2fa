<?php

/**
 * The core's texts with their placeholders filled.
 *
 * Use case UC-01 (way by hand). Requirements ANF-KERN-610 (the names in every text), ANF-KERN-613
 * (numbered placeholders, filled in the order of their numbers) and ANF-WP-416.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Fills the fixed names of the core by themselves and the other placeholders with the given values.
 *
 * The names of the product and of the provider come from the core
 * ({@see MessagePlaceholder::fixedValue()}), so no page of the plugin spells them itself.
 */
final class Wording
{
    /**
     * Prevents instances; the class offers static lookups only.
     */
    private function __construct()
    {
    }
    /**
     * Returns a text of the core, translated, with its placeholders filled.
     *
     * @param UserMessage $message The text.
     * @param string      ...$values The values of the placeholders without a fixed value, in the order
     *                               of their numbers.
     *
     * @return string The text.
     *
     * @throws \InvalidArgumentException If the number of values does not match the placeholders.
     */
    public static function text(UserMessage $message, string ...$values): string
    {
        $filled = array();
        foreach ($message->placeholders() as $placeholder) {
            $fixed = $placeholder->fixedValue();
            if (null === $fixed) {
                if (array() === $values) {
                    throw new \InvalidArgumentException('A value for a placeholder is missing');
                }
                $fixed = array_shift($values);
            }
            $filled[] = $fixed;
        }
        if (array() !== $values) {
            throw new \InvalidArgumentException('More values than placeholders');
        }
        return array() === $filled ? \TuurioId\WordPress\Texts::text($message) : \TuurioId\WordPress\Texts::format($message, $filled);
    }
    /**
     * Quotes the visitor's service name when available (UC-24, UC-26).
     *
     * @param string|null $name The display name, if available.
     *
     * @return string|null The quoted name before escaping, or null for neutral wording.
     */
    public static function quoted_service(?string $name): ?string
    {
        if (null === $name || '' === trim($name)) {
            return null;
        }
        try {
            /* translators: %s: The login service name in quotation marks. */
            $quoted = sprintf(__('“%s”', 'tuurio-id-passkey-login-sso-2fa'), $name);
            return str_contains($quoted, $name) ? $quoted : null;
        } catch (\Throwable $failure) {
            unset($failure);
            return null;
        }
    }
    /**
     * Returns the name of the product.
     *
     * @return string `Tuurio ID`.
     */
    public static function product(): string
    {
        return (string) MessagePlaceholder::ProductName->fixedValue();
    }
    /**
     * Returns the name of the provider.
     *
     * @return string `Tuurio`.
     */
    public static function provider(): string
    {
        return (string) MessagePlaceholder::ProviderName->fixedValue();
    }
}

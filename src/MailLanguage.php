<?php

/**
 * The WordPress language before switching to a site or a recipient.
 *
 * Use cases UC-11 and UC-30. Requirements ANF-KERN-737, ANF-WP-105 and ANF-WP-416.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress;

defined('ABSPATH') || exit;
/**
 * Keeps an interrupted switch from changing the next recipient's language or the calling page.
 *
 * WordPress pushes the language before calling its hooks. A switch that never returned can
 * therefore need undoing as well. A recipient's language can be above the site's language.
 */
final class MailLanguage
{
    /**
     * Takes a snapshot before a switch, including the user of a personal language.
     *
     * @param \WP_Locale_Switcher $switcher The language switcher of the current request.
     * @param string|false        $locale   Previous language, false for the original language.
     * @param int|false           $user     Previous user, false for a switch without a user.
     */
    private function __construct(private readonly \WP_Locale_Switcher $switcher, private readonly string|false $locale, private readonly int|false $user)
    {
    }
    /**
     * Records the caller's language before invoking any switch hooks.
     *
     * @return self The state to restore in a finally block.
     * @throws \RuntimeException If WordPress has no language switcher.
     */
    public static function current(): self
    {
        global $wp_locale_switcher;
        if (!$wp_locale_switcher instanceof \WP_Locale_Switcher) {
            throw new \RuntimeException('No language switcher');
        }
        return new self($wp_locale_switcher, $wp_locale_switcher->get_switched_locale(), $wp_locale_switcher->get_switched_user_id());
    }
    /**
     * Returns to the caller's language and user, even if a hook puts the same language back once.
     *
     * Allow for the site's language, the recipient's language and one switch from a return hook.
     * Bound the work even when a hook keeps pushing new languages on each return.
     *
     * @throws \Throwable If a hook interrupted the return or the caller's language could not be restored.
     */
    public function restore(): void
    {
        $failure = null;
        for ($attempt = 0; $attempt < 3; ++$attempt) {
            if ($this->restored()) {
                break;
            }
            try {
                if (\false === restore_previous_locale()) {
                    break;
                }
            } catch (\Throwable $problem) {
                $failure = $problem;
            }
        }
        if (null !== $failure) {
            throw $failure;
        }
        $this->ensure_restored();
    }
    /**
     * Checks the final state even when WordPress reported no error.
     *
     * @throws \RuntimeException If the caller's language or user could not be restored.
     */
    private function ensure_restored(): void
    {
        if (!$this->restored()) {
            throw new \RuntimeException('The calling language could not be restored');
        }
    }
    /**
     * Tells whether the switcher is back at the recorded language and user.
     *
     * @return bool True when both parts of the caller's selection match.
     */
    private function restored(): bool
    {
        return $this->switcher->get_switched_locale() === $this->locale && $this->switcher->get_switched_user_id() === $this->user;
    }
}

<?php

/**
 * The effects after linking the own administrator account.
 *
 * Use case UC-08 step 5 and UC-01 step 8. Requirements ANF-KERN-111 (exactly one notification),
 * ANF-KERN-607 (1) (on a new website without further accounts the own password sign-in for unlinked
 * accounts is off once the first administrator is linked) and ANF-KERN-608 (the log names the value
 * before and after a change of the settings).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\AccountLink\Internal;

use TuurioIdVendor\Psr\Log\LoggerInterface;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingsWriter;
/**
 * Applies what follows a stored and checked link; a failure of either is logged and the link stays.
 *
 * Example:
 *
 * ```php
 * $effects->applyPasswordPreset($logContext);
 * $effects->notify($notice, $logContext);
 * ```
 */
final class OwnAdminLinkEffects
{
    /**
     * Creates the effects.
     *
     * @param SettingsWriter|null $writer The one write path of the settings, for the preset of the own
     *                                    password sign-in (ANF-KERN-607 (1)); null leaves the preset to
     *                                    a later link that has it.
     * @param LinkMail            $mail   The notification to the stored address.
     * @param LoggerInterface     $logger The log, already guarded so that a failing log changes nothing.
     */
    public function __construct(private readonly ?SettingsWriter $writer, public readonly \TuurioId\Core\AccountLink\Internal\LinkMail $mail, private readonly LoggerInterface $logger)
    {
    }
    /**
     * Switches the own password sign-in off once, if the setup marked a new website without further
     * accounts (ANF-KERN-607 (1)).
     *
     * The mark is removed in the same write, so the preset takes effect exactly once and a later change
     * on the settings page stays. It is read fresh in the write path, so a mark removed meanwhile changes
     * nothing. A failing write is logged; the link stays and the mark waits for the next link.
     *
     * @param array<string, mixed> $logContext Account, pool and Tuurio account for the log.
     */
    public function applyPasswordPreset(array $logContext): void
    {
        if ($this->writer === null) {
            return;
        }
        $previous = null;
        try {
            $this->writer->change(static function (array $stored) use (&$previous): array {
                if (!CoreSettings::passwordLoginPresetOffIn($stored)) {
                    return [];
                }
                $previous = CoreSettings::passwordLoginForUnlinkedIn($stored);
                return [CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => \false, CoreSettings::PASSWORD_LOGIN_PRESET_OFF => null];
            });
        } catch (\Throwable $failure) {
            $this->logger->warning('tuurio-id.own-admin-link.preset-failed', ['error' => $failure::class] + $logContext);
            return;
        }
        if ($previous !== null) {
            // The log names the value before and after the change (ANF-KERN-608).
            $this->logger->info('tuurio-id.settings.changed', ['setting' => CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, 'previous' => $previous, 'value' => \false, 'reason' => 'preset of a new website'] + $logContext);
        }
    }
    /**
     * Sends the notification after the link; a failure is logged, the link stays.
     *
     * @param \Closure(): bool     $notice     The notification prepared before writing.
     * @param array<string, mixed> $logContext Account, pool and Tuurio account for the log.
     */
    public function notify(\Closure $notice, array $logContext): void
    {
        try {
            $sent = $notice();
        } catch (\Throwable) {
            $sent = \false;
        }
        if (!$sent) {
            $this->logger->warning('tuurio-id.own-admin-link.notice-failed', $logContext);
        }
    }
}

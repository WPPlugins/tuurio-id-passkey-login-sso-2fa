<?php

/**
 * The arrangement of the settings page: the order of the settings and the sentence on each one's effect.
 *
 * Use case UC-02. Requirements ANF-KERN-607 (each setting with a sentence on its effect), ANF-KERN-746
 * (what the page says about each setting) and ANF-KERN-703 (the administration arranges the page, the
 * module Settings keeps what may be stored and how).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingDefinition;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Orders the settings of a form and names the sentence on each one's effect.
 *
 * Which settings a form holds is decided by the module Settings, which also decides what saving the
 * form changes (ANF-KERN-615 (2)); this class never adds or leaves out a setting, it only puts the
 * given ones in the order of the page. A setting it does not know keeps its place after the known ones.
 *
 * Example:
 *
 * ```php
 * $ordered = SettingsLayout::arranged($form->settings);
 * $effect = SettingsLayout::effect(CoreSettings::FOUR_EYES); // UserMessage::SettingFourEyesEffect
 * ```
 */
final class SettingsLayout
{
    /**
     * The settings in the order of the page; the settings of the installation and those of an area
     * stand on forms of their own, each in this order.
     */
    public const ORDER = [CoreSettings::AUTO_LINK, CoreSettings::AUTO_CREATE, CoreSettings::DEFAULT_ROLE, CoreSettings::ENTRY_AUTO_CREATE, CoreSettings::ENTRY_DEFAULT_ROLE, CoreSettings::FOUR_EYES, CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, CoreSettings::MAX_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITH_BACKEND, CoreSettings::TRUSTED_PROXIES, CoreSettings::WAITING_ROOM_LIMIT, CoreSettings::CONTACT, CoreSettings::MAIL_SITE_NAME, CoreSettings::MAIL_LOGO, CoreSettings::MAIL_COLOR, CoreSettings::MAIL_FOOTER, CoreSettings::MAIL_IMPRINT, CoreSettings::MAIL_SENDER_NONE];
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the sentence on a setting's effect, shown below its field (ANF-KERN-607).
     *
     * @param string $name The setting's name.
     *
     * @return UserMessage|null The sentence, or null for a setting the page does not know.
     */
    public static function effect(string $name): ?UserMessage
    {
        return match ($name) {
            CoreSettings::AUTO_LINK => UserMessage::SettingAutoLinkEffect,
            CoreSettings::AUTO_CREATE => UserMessage::SettingAutoCreateEffect,
            CoreSettings::DEFAULT_ROLE => UserMessage::SettingDefaultRoleEffect,
            CoreSettings::ENTRY_AUTO_CREATE => UserMessage::SettingEntryAutoCreateEffect,
            CoreSettings::ENTRY_DEFAULT_ROLE => UserMessage::SettingEntryRoleEffect,
            CoreSettings::FOUR_EYES => UserMessage::SettingFourEyesEffect,
            CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => UserMessage::SettingPasswordLoginEffect,
            CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, CoreSettings::MAX_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITH_BACKEND => UserMessage::SettingSessionEffect,
            CoreSettings::TRUSTED_PROXIES => UserMessage::SettingTrustedProxiesEffect,
            CoreSettings::WAITING_ROOM_LIMIT => UserMessage::SettingWaitingRoomLimitEffect,
            CoreSettings::CONTACT => UserMessage::SettingContactEffect,
            CoreSettings::MAIL_SITE_NAME => UserMessage::SettingMailSiteNameEffect,
            CoreSettings::MAIL_LOGO => UserMessage::SettingMailLogoEffect,
            CoreSettings::MAIL_COLOR => UserMessage::SettingMailColorEffect,
            CoreSettings::MAIL_FOOTER => UserMessage::SettingMailFooterEffect,
            CoreSettings::MAIL_IMPRINT => UserMessage::SettingMailImprintEffect,
            CoreSettings::MAIL_SENDER_NONE => UserMessage::SettingMailSenderNoneEffect,
            default => null,
        };
    }
    /**
     * Puts the settings of a form in the order of the page.
     *
     * The result holds exactly the given settings, each once as often as given: the known ones in
     * {@see self::ORDER}, then the unknown ones in their given order.
     *
     * @param list<SettingDefinition> $settings The settings of a form, as the module Settings gives them.
     *
     * @return list<SettingDefinition> The same settings in the order of the page.
     */
    public static function arranged(array $settings): array
    {
        $rank = array_flip(self::ORDER);
        $unknown = count(self::ORDER);
        $keyed = [];
        foreach ($settings as $index => $setting) {
            $keyed[] = [$rank[$setting->name] ?? $unknown, $index, $setting];
        }
        usort($keyed, static fn(array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return array_map(static fn(array $entry): SettingDefinition => $entry[2], $keyed);
    }
}

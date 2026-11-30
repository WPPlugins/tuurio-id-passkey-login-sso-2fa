<?php

/**
 * The points of the plugin's settings, each defined once.
 *
 * Use cases UC-01 step 8, UC-02 and UC-17. Requirements ANF-KERN-607 (exactly these points with their
 * safe defaults: connect accounts without a link automatically (on); create new accounts automatically
 * (on); default role of new accounts (only roles without backend access); four-eyes approval (off); own
 * password sign-in for accounts without a link; session limits (ANF-KERN-206); upstream server
 * (ANF-KERN-430); limit of new waiting-room entries per hour (50, ANF-KERN-115); contact for users who
 * get stuck; installation and area apart), ANF-KERN-138 and ANF-KERN-609 (the settings a file carries).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\MessagePlaceholder;
use TuurioId\Core\Shared\Api\MessageValues;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The one list of settings that the settings page offers and that a settings file carries.
 *
 * Access data, the consent, the state of the setup and the checklist to secure the access are no
 * settings of the operator and are never part of it. A setting of the area holds the values of the
 * areas; a setting of the installation has one value, so an area can never override it (ANF-KERN-607
 * (3)). Other modules read every value through {@see CoreSettings::valueIn()} and
 * {@see CoreSettings::defaultRoleIn()}, which apply the default defined here.
 */
final class SettingsCatalog
{
    /**
     * Form of an area's identifier: the one definition the settings and the critical operations use.
     *
     * Without control characters, without `|`, which separates area and pool in the stored default
     * role, and without `*`, which stands for "every other area" where the protection compares
     * settings ({@see \TuurioId\Core\Protection\Api\SettingsChangeRules::OTHER_AREAS}); an area so
     * named would be taken for that placeholder.
     */
    public const AREA_PATTERN = '/^[^\x00-\x1F\x7F|*]{1,255}$/Du';
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Returns every setting, in the order of the page.
     *
     * @return list<SettingDefinition> The settings.
     */
    public static function all(): array
    {
        return [new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::AUTO_LINK, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingAutoLink, UserMessage::SettingAutoLinkEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::AUTO_CREATE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingAutoCreate, UserMessage::SettingAutoCreateEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_ROLE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::ROLE, null, UserMessage::SettingDefaultRole, UserMessage::SettingDefaultRoleEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_AUTO_CREATE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, null, UserMessage::SettingEntryAutoCreate, UserMessage::SettingEntryAutoCreateEffect, \true), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::ENTRY_DEFAULT_ROLE, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::ROLE, null, UserMessage::SettingEntryRole, UserMessage::SettingEntryRoleEffect, \true), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::FOUR_EYES, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \false, UserMessage::SettingFourEyes, UserMessage::SettingFourEyesEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \true, UserMessage::SettingPasswordLogin, UserMessage::SettingPasswordLoginEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_MAX_WITHOUT_BACKEND, UserMessage::SettingMaxWithoutBackend, UserMessage::SettingSessionEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, null, UserMessage::SettingIdleWithoutBackend, UserMessage::SettingSessionEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAX_SECONDS_WITH_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_MAX_WITH_BACKEND, UserMessage::SettingMaxWithBackend, UserMessage::SettingSessionEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::IDLE_SECONDS_WITH_BACKEND, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\CoreSettings::DEFAULT_IDLE_WITH_BACKEND, UserMessage::SettingIdleWithBackend, UserMessage::SettingSessionEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::TRUSTED_PROXIES, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::IP_LIST, [], UserMessage::SettingTrustedProxies, UserMessage::SettingTrustedProxiesEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::WAITING_ROOM_LIMIT, \TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT, 50, UserMessage::SettingWaitingRoomLimit, UserMessage::SettingWaitingRoomLimitEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::CONTACT, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::TEXT, null, UserMessage::SettingContact, UserMessage::SettingContactEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_SITE_NAME, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::TEXT, null, UserMessage::SettingMailSiteName, UserMessage::SettingMailSiteNameEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_LOGO, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::IMAGE, null, UserMessage::SettingMailLogo, UserMessage::SettingMailLogoEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_COLOR, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::COLOR, null, UserMessage::SettingMailColor, UserMessage::SettingMailColorEffect), new \TuurioId\Core\Settings\Api\SettingDefinition(\TuurioId\Core\Settings\Api\CoreSettings::MAIL_FOOTER, \TuurioId\Core\Settings\Api\SettingDefinition::AREA, \TuurioId\Core\Settings\Api\SettingDefinition::NOTE, null, UserMessage::SettingMailFooter, UserMessage::SettingMailFooterEffect)];
    }
    /**
     * Returns the settings of one scope.
     *
     * @param string $scope {@see SettingDefinition::INSTALLATION} or {@see SettingDefinition::AREA}.
     *
     * @return list<SettingDefinition> The settings of that scope, in the order of the page.
     */
    public static function ofScope(string $scope): array
    {
        return array_values(array_filter(self::all(), static fn(\TuurioId\Core\Settings\Api\SettingDefinition $setting): bool => $setting->scope === $scope));
    }
    /**
     * Returns the definition of a setting.
     *
     * @param string $name The setting's name.
     *
     * @return SettingDefinition|null The definition, or null if the catalog has no such setting.
     */
    public static function find(string $name): ?\TuurioId\Core\Settings\Api\SettingDefinition
    {
        foreach (self::all() as $setting) {
            if ($setting->name === $name) {
                return $setting;
            }
        }
        return null;
    }
    /**
     * Describes changed settings for a text: each with its label and its new value.
     *
     * Used where a request or a mail names weakened settings (UC-25 step 4, ANF-KERN-608), so a person
     * reads "Four-eyes approval: off" in the language of the system, not an internal name. A switch is
     * "on" or "off"; a list is written with commas; an area setting whose areas all get the same value
     * shows that value, otherwise each area with its value. Unknown names are left out.
     *
     * @param array<string, mixed> $changes      The changed settings in their stored form.
     * @param HostSettings|null    $hostSettings The settings the binding registered; their changes follow
     *                                           the core's, each with the label of its registration
     *                                           (ANF-KERN-734).
     *
     * @return string The value of a {@see MessagePlaceholder::SettingNames}, as
     *                {@see MessageValues::settings()} writes it.
     */
    public static function describe(array $changes, ?\TuurioId\Core\Settings\Api\HostSettings $hostSettings = null): string
    {
        $list = [];
        foreach ($changes as $name => $value) {
            $setting = self::find((string) $name);
            if ($setting !== null) {
                $list[] = [$setting->label, self::valueText($value ?? $setting->default)];
            }
        }
        return MessageValues::settings([...$list, ...$hostSettings?->describe($changes) ?? []]);
    }
    /**
     * Writes one value of a setting for {@see self::describe()}.
     *
     * @param mixed $value The value in its stored form.
     *
     * @return UserMessage|string|list<array{0: string, 1: UserMessage|string}> The text of a switch, the
     *         value as written, or each area with its value.
     */
    private static function valueText(mixed $value): UserMessage|string|array
    {
        if (is_bool($value)) {
            return $value ? UserMessage::SettingValueOn : UserMessage::SettingValueOff;
        }
        if (!is_array($value)) {
            return is_scalar($value) ? (string) $value : '';
        }
        if (array_is_list($value)) {
            return implode(', ', array_map(static fn(mixed $item): string => is_scalar($item) ? (string) $item : '', $value));
        }
        $first = array_values($value)[0] ?? null;
        if (array_filter($value, static fn(mixed $item): bool => $item !== $first) === []) {
            return self::valueText($first);
        }
        $areas = [];
        foreach ($value as $key => $item) {
            $areas[] = [(string) $key, is_bool($item) ? $item ? UserMessage::SettingValueOn : UserMessage::SettingValueOff : (is_scalar($item) ? (string) $item : '')];
        }
        return $areas;
    }
}

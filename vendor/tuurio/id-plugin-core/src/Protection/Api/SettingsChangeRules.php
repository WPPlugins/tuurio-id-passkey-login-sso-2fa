<?php

/**
 * Which change of a setting weakens the protection.
 *
 * Use case UC-02, step 2 and its column "weakens the security when …". Requirements ANF-KERN-608
 * (weakening: switching on automatic linking or creation of accounts, switching off the four-eyes
 * approval, switching on the own password sign-in, lengthening a session limit, entering or changing a
 * trusted proxy, raising the limit of new waiting-room entries; every other change takes effect at
 * once) and ANF-KERN-607 (the settings and their defaults).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\HostSettings;
use TuurioId\Core\Shared\Api\UserMessage;
/**
 * The one definition of "weaker", read against the effective values: a value that is not stored counts
 * with its default, so that storing the default for the first time is no change.
 *
 * The names of the settings of ANF-KERN-607 that the Settings module does not hold yet are fixed here
 * ({@see self::AUTO_LINK}, {@see self::AUTO_CREATE}, {@see self::WAITING_ROOM_LIMIT} and
 * {@see FourEyesApproval::SETTING}); the settings page writes them under exactly these names.
 */
final class SettingsChangeRules
{
    /**
     * Setting: link existing accounts without backend access automatically (default on).
     */
    public const AUTO_LINK = 'auto_link_unlinked';
    /**
     * Setting: create new accounts automatically (default on).
     */
    public const AUTO_CREATE = 'auto_create_accounts';
    /**
     * Setting: limit of new waiting-room entries per hour (default 50, ANF-KERN-115).
     */
    public const WAITING_ROOM_LIMIT = 'waiting_room_hourly_limit';
    /**
     * Default of {@see self::WAITING_ROOM_LIMIT}.
     */
    public const WAITING_ROOM_DEFAULT = 50;
    /**
     * Setting: standard role of new accounts, per area (ANF-KERN-607).
     */
    public const DEFAULT_ROLE = 'default_role';
    /**
     * Setting: contact for users who do not get further, per area (ANF-KERN-607).
     */
    public const SUPPORT_CONTACT = 'support_contact';
    /**
     * The settings that apply per area; every other setting applies to the whole installation
     * (ANF-KERN-607, ANF-KERN-138).
     */
    public const AREA_SETTINGS = [self::AUTO_LINK, self::AUTO_CREATE, self::DEFAULT_ROLE, CoreSettings::ENTRY_AUTO_CREATE, CoreSettings::ENTRY_DEFAULT_ROLE, self::SUPPORT_CONTACT, CoreSettings::MAIL_SITE_NAME, CoreSettings::MAIL_LOGO, CoreSettings::MAIL_COLOR, CoreSettings::MAIL_FOOTER, CoreSettings::MAIL_IMPRINT, CoreSettings::MAIL_SENDER_NONE];
    /**
     * Prevents instances; the class offers static rules only.
     */
    private function __construct()
    {
    }
    /**
     * Tells whether changing a setting weakens the protection.
     *
     * @param string               $name   The setting.
     * @param array<string, mixed> $stored The settings as stored now.
     * @param mixed                $new    The new value.
     *
     * @return bool True for the weakening changes ANF-KERN-608 lists; false for every change in the safe
     *              direction, every unchanged value and every setting the list does not name, among them
     *              {@see self::DEFAULT_ROLE} and {@see self::SUPPORT_CONTACT}.
     */
    public static function weakens(string $name, array $stored, mixed $new): bool
    {
        $old = $stored[$name] ?? null;
        return match ($name) {
            self::AUTO_LINK, self::AUTO_CREATE => self::weakerAreas($name, $stored, $new) !== [],
            // Admitting new accounts from an entry point at once weakens like the switch of the area
            // (ANF-KERN-144, ANF-KERN-608): one definition for both.
            CoreSettings::ENTRY_AUTO_CREATE => self::weakerAreas($name, $stored, $new) !== [],
            CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => !CoreSettings::passwordLoginForUnlinkedIn($stored) && self::on($new, \true),
            \TuurioId\Core\Protection\Api\FourEyesApproval::SETTING => self::on($old, \false) && !self::on($new, \false),
            CoreSettings::MAX_SECONDS_WITHOUT_BACKEND => self::limit($new, CoreSettings::DEFAULT_MAX_WITHOUT_BACKEND) > self::limit($old, CoreSettings::DEFAULT_MAX_WITHOUT_BACKEND),
            CoreSettings::MAX_SECONDS_WITH_BACKEND => self::limit($new, CoreSettings::DEFAULT_MAX_WITH_BACKEND) > self::limit($old, CoreSettings::DEFAULT_MAX_WITH_BACKEND),
            CoreSettings::IDLE_SECONDS_WITH_BACKEND => self::limit($new, CoreSettings::DEFAULT_IDLE_WITH_BACKEND) > self::limit($old, CoreSettings::DEFAULT_IDLE_WITH_BACKEND),
            CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND => self::limit($new, \PHP_INT_MAX) > self::limit($old, \PHP_INT_MAX),
            CoreSettings::TRUSTED_PROXIES => array_diff(self::addresses($new), self::addresses($old)) !== [],
            self::WAITING_ROOM_LIMIT => self::count($new) > self::count($old),
            // ANF-KERN-608 lists the weakening changes exhaustively; the standard role is not on it,
            // because only roles without backend access can be chosen (ANF-KERN-607 (2)), and the
            // contact protects nothing.
            // The design of the e-mails protects nothing either (ANF-KERN-607: no weakening).
            self::DEFAULT_ROLE, CoreSettings::ENTRY_DEFAULT_ROLE, self::SUPPORT_CONTACT, CoreSettings::MAIL_SITE_NAME, CoreSettings::MAIL_LOGO, CoreSettings::MAIL_COLOR, CoreSettings::MAIL_FOOTER, CoreSettings::MAIL_IMPRINT, CoreSettings::MAIL_SENDER_NONE => \false,
            default => \false,
        };
    }
    /**
     * Tells in a sentence in which direction a change of a setting asks for a renewed sign-in at
     * Tuurio, so that the settings say it at the field (ANF-KERN-608).
     *
     * @param string $name The setting.
     *
     * @return UserMessage|null The sentence, or null for a setting no change of which weakens the
     *                          protection.
     */
    public static function renewalHint(string $name): ?UserMessage
    {
        return match ($name) {
            self::AUTO_LINK, self::AUTO_CREATE, CoreSettings::ENTRY_AUTO_CREATE, CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED => UserMessage::SettingRenewOn,
            \TuurioId\Core\Protection\Api\FourEyesApproval::SETTING => UserMessage::SettingRenewOff,
            CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, CoreSettings::MAX_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND => UserMessage::SettingRenewLonger,
            CoreSettings::TRUSTED_PROXIES => UserMessage::SettingRenewNewAddress,
            self::WAITING_ROOM_LIMIT => UserMessage::SettingRenewHigher,
            default => null,
        };
    }
    /**
     * Lists the areas in which a per-area switch is switched on.
     *
     * A per-area switch is stored either as one value for every area or as a map from the area's
     * identifier to its value; an area missing from the map, and a removed setting (`null`), count with
     * the default, which is "on" (ANF-KERN-607). The key {@see HostSettings::OTHER_AREAS} stands for every area
     * that neither value names, so that a change of the value for all areas is seen as well.
     *
     * @param string               $name   {@see self::AUTO_LINK}, {@see self::AUTO_CREATE} or
     *                                     {@see CoreSettings::ENTRY_AUTO_CREATE}, whose map is keyed by
     *                                     `area|entry` (ANF-KERN-144).
     * @param array<string, mixed> $stored The settings as stored now.
     * @param mixed                $new    The new value.
     *
     * @return list<string> The areas switched on by the change; empty for any other setting and for a
     *                      change that switches nothing on.
     */
    public static function weakerAreas(string $name, array $stored, mixed $new): array
    {
        if ($name === CoreSettings::ENTRY_AUTO_CREATE) {
            // The area of an entry point is the part of its key before the separator (ANF-KERN-144). An
            // entry point without a value follows its preset or its area, either of which may admit at once:
            // so a change to "admit at once" and the removal of "waiting room" both count as weaker,
            // whatever the preset or the area say (ANF-KERN-607, ANF-KERN-608).
            $old = is_array($stored[$name] ?? null) ? $stored[$name] : [];
            $now = is_array($new) ? $new : [];
            $weaker = [];
            foreach (array_unique(array_merge(array_map('strval', array_keys($old)), array_map('strval', array_keys($now)))) as $key) {
                $before = $old[$key] ?? null;
                $after = $now[$key] ?? null;
                if ($after === \true && $before !== \true || $before === \false && $after !== \false) {
                    $weaker[] = explode('|', $key, 2)[0];
                }
            }
            return array_values(array_unique($weaker));
        }
        if ($name !== self::AUTO_LINK && $name !== self::AUTO_CREATE) {
            return [];
        }
        $old = $stored[$name] ?? null;
        $areas = [HostSettings::OTHER_AREAS];
        foreach ([$old, $new] as $value) {
            foreach (is_array($value) ? array_keys($value) : [] as $area) {
                $areas[] = (string) $area;
            }
        }
        $weaker = [];
        foreach (array_values(array_unique($areas)) as $area) {
            if (!self::on(self::inArea($old, $area), \true) && self::on(self::inArea($new, $area), \true)) {
                $weaker[] = $area;
            }
        }
        return $weaker;
    }
    /**
     * Reads the value of a per-area setting for one area.
     *
     * @param mixed  $value The stored or new value: one value for every area, or a map by area.
     * @param string $area  The area's identifier, or {@see HostSettings::OTHER_AREAS}.
     *
     * @return mixed The value for the area, or null for the default.
     */
    private static function inArea(mixed $value, string $area): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        return $area === HostSettings::OTHER_AREAS ? null : $value[$area] ?? null;
    }
    /**
     * Reads a switch.
     *
     * @param mixed $value   The stored or new value.
     * @param bool  $default The value when none is stored.
     *
     * @return bool The effective value.
     */
    private static function on(mixed $value, bool $default): bool
    {
        return is_bool($value) ? $value : $default;
    }
    /**
     * Reads a session limit.
     *
     * @param mixed $value   The stored or new value.
     * @param int   $default The value when none is stored, and the longest that takes effect
     *                       ({@see CoreSettings::sessionLimits()}); `PHP_INT_MAX` for no limit.
     *
     * @return int The effective limit in seconds.
     */
    private static function limit(mixed $value, int $default): int
    {
        return is_int($value) && $value > 0 ? min($value, $default) : $default;
    }
    /**
     * Reads the limit of new waiting-room entries.
     *
     * @param mixed $value The stored or new value.
     *
     * @return int The effective limit per hour.
     */
    private static function count(mixed $value): int
    {
        return is_int($value) && $value > 0 ? $value : self::WAITING_ROOM_DEFAULT;
    }
    /**
     * Reads a list of proxy addresses.
     *
     * @param mixed $value The stored or new value.
     *
     * @return list<string> The addresses in canonical form.
     */
    private static function addresses(mixed $value): array
    {
        $found = [];
        foreach (is_array($value) ? $value : [] as $entry) {
            $packed = is_string($entry) && filter_var($entry, \FILTER_VALIDATE_IP) !== \false ? inet_pton($entry) : \false;
            $canonical = $packed === \false ? \false : inet_ntop($packed);
            if (is_string($canonical)) {
                $found[] = $canonical;
            }
        }
        return $found;
    }
}

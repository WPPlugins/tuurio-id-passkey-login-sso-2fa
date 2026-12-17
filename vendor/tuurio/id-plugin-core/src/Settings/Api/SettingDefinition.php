<?php

/**
 * One point of the plugin's settings: its name, where it applies, its form, its safe default and its
 * label. The sentence on its effect and its place on the page are arranged by the module Admin
 * (`Admin\Api\SettingsLayout`).
 *
 * Use case UC-02. Requirements ANF-KERN-607 (exactly these points, each with a sentence on its effect
 * and a safe default; installation and area kept apart), ANF-KERN-138 and ANF-KERN-609; one definition per setting.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * A value of {@see SettingsCatalog}; immutable.
 *
 * A setting of the installation is stored as one value. A setting of the area is stored either as one
 * value for every area, or as a map from the area's identifier to its value; the default role as a map
 * from `area|pool` or `pool` to the role, where `area|pool` goes first ({@see CoreSettings::defaultRoleIn()}).
 * A key keeps its identity as text: PHP turns a key such as `'1'` into the integer 1, so every array of
 * a setting of the area is a map, even one whose keys look like a list, and every key is read as text.
 * Which changes weaken the protection is decided where every change goes through
 * (`Protection\Api\SettingsChanges`, ANF-KERN-608), not here.
 */
final class SettingDefinition
{
    /**
     * Applies to the whole installation.
     */
    public const INSTALLATION = 'installation';
    /**
     * Applies to one area; every area has its own value (ANF-KERN-138, ANF-KERN-607).
     */
    public const AREA = 'area';
    /**
     * Form: yes or no.
     */
    public const BOOL = 'bool';
    /**
     * Form: seconds, from 60 to one year.
     */
    public const SECONDS = 'seconds';
    /**
     * Form: a whole number from 1 to 10 000.
     */
    public const LIMIT = 'limit';
    /**
     * Form: a short text of at most 255 characters without control characters.
     */
    public const TEXT = 'text';
    /**
     * Form: a role of the website without backend access, per pool.
     */
    public const ROLE = 'role';
    /**
     * Form: a list of at most 20 IP addresses.
     */
    public const IP_LIST = 'ip-list';
    /**
     * Form: a colour as `#rrggbb` (ANF-KERN-616).
     */
    public const COLOR = 'color';
    /**
     * Form: the binding's identifier of an image file of the installation, a whole number from 1
     * (ANF-KERN-616).
     */
    public const IMAGE = 'image';
    /**
     * Form: a plain text of at most 300 characters without control characters (ANF-KERN-616).
     */
    public const NOTE = 'note';
    /**
     * Form: the sender details of the e-mails, plain text of at most 1,000 characters on at most ten
     * lines, without control characters other than the line break (ANF-KERN-616): none of the C0 and C1
     * control characters, and no line or paragraph separator of Unicode, which some programs show as a
     * line break of their own.
     */
    public const SENDER = 'sender';
    /**
     * Form: an `https://` address of at most 2,000 characters without white space (ANF-KERN-616); to
     * which website it must belong, the form of the settings checks (ANF-KERN-742 (e)).
     */
    public const ADDRESS = 'address';
    /**
     * Form of a key of a map of an area's values: an area, or for the default role also `area|pool` or
     * `pool`.
     */
    public const KEY_PATTERN = '/^[^\x00-\x1F\x7F|]{1,255}(\|[^\x00-\x1F\x7F|]{1,255})?$/Du';
    /**
     * Creates the definition.
     *
     * @param string      $name    The setting's name in the settings.
     * @param string      $scope   {@see self::INSTALLATION} or {@see self::AREA}.
     * @param string      $type    One of the form constants.
     * @param mixed       $default The safe default; null for none.
     * @param UserMessage $label   The setting's name on the page and in texts about changed settings.
     * @param bool        $byEntry True for a setting of an entry point (ANF-KERN-144, ANF-KERN-607): it
     *                             applies to the area and is stored only as a map from `area|entry`
     *                             to its value; a missing entry follows the preset of the entry point
     *                             and then the setting of the area.
     */
    public function __construct(public readonly string $name, public readonly string $scope, public readonly string $type, public readonly mixed $default, public readonly UserMessage $label, public readonly bool $byEntry = \false)
    {
    }
    /**
     * Tells whether a single value has the setting's form.
     *
     * @param mixed $value A value for the installation, for one area or for one pool.
     *
     * @return bool True if it has the form; null always has it and stands for the default.
     */
    public function accepts(mixed $value): bool
    {
        return $value === null || match ($this->type) {
            self::BOOL => is_bool($value),
            self::SECONDS => is_int($value) && $value >= 60 && $value <= 31536000,
            self::LIMIT => is_int($value) && $value >= 1 && $value <= 10000,
            self::TEXT, self::ROLE => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::TEXT_PATTERN, $value) === 1,
            self::IP_LIST => is_array($value) && array_is_list($value) && count($value) <= 20 && array_filter($value, static fn(mixed $ip): bool => !is_string($ip) || filter_var($ip, \FILTER_VALIDATE_IP) === \false) === [],
            self::COLOR => is_string($value) && preg_match('/^#[0-9a-f]{6}$/D', $value) === 1,
            self::IMAGE => is_int($value) && $value >= 1,
            self::NOTE => is_string($value) && preg_match('/^[^\x00-\x1F\x7F]{1,300}$/Du', $value) === 1,
            self::SENDER => is_string($value) && preg_match('/^(?:\n|[^\p{Cc}\p{Zl}\p{Zp}]){1,1000}$/Du', $value) === 1 && substr_count($value, "\n") < 10 && trim($value) !== '',
            self::ADDRESS => is_string($value) && preg_match('#^https://[^\x00-\x20\x7F<>"\'\\\\]{1,1992}$#D', $value) === 1,
            default => \false,
        };
    }
    /**
     * Tells whether a stored value has the setting's stored form.
     *
     * The map has no upper bound: a change for one area turns a single value into one entry for every
     * area of the installation, however many there are (ANF-KERN-138).
     *
     * @param mixed $value The value as stored.
     *
     * @return bool True for a single value of the form, or, for a setting of the area, a map from areas
     *              (or pools) to single values; null always.
     */
    public function acceptsStored(mixed $value): bool
    {
        if ($this->byEntry) {
            // A setting of an entry point has no single value for every entry point (ANF-KERN-144).
            if (!is_array($value)) {
                return $value === null;
            }
        } elseif ($this->scope === self::INSTALLATION || !is_array($value)) {
            return $this->accepts($value);
        }
        foreach ($value as $key => $entry) {
            $key = (string) $key;
            $pooled = str_contains($key, '|');
            // A role is stored by `area|pool` or `pool`; a setting of an entry point only by `area|entry`.
            $form = $this->byEntry ? $pooled : !$pooled || $this->type === self::ROLE;
            if (preg_match(self::KEY_PATTERN, $key) !== 1 || !$form || $entry === null || !$this->accepts($entry)) {
                return \false;
            }
        }
        return \true;
    }
}

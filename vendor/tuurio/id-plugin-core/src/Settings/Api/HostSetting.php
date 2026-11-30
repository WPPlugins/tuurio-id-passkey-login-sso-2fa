<?php

/**
 * One setting a system binding adds to the settings of the plugin: name, scope, form and the direction
 * in which a change weakens the protection.
 *
 * Use case UC-02. Requirements ANF-KERN-734 (draft: a binding may register settings of its own, for the
 * installation or per area; they go the same way as the core's), ANF-KERN-433 (every value is checked
 * against a fixed form), ANF-KERN-607 (3) (a setting of the area never overrides one of the
 * installation) and ANF-KERN-608.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * A value of {@see HostSettings}; immutable.
 *
 * The name begins with {@see self::NAME_PREFIX}, so a setting of a binding can never take the name of a
 * setting of the core, of this version or a later one. A setting of the installation is stored as one
 * value; a setting of the area as one value for every area or as a map from the area's identifier to
 * its value, like the core's settings of the area ({@see SettingDefinition}).
 *
 * The setting has no label here: every text reaches people through the binding's translation
 * (ANF-KERN-613). Where a request or a mail names a changed setting of the binding, it carries the
 * name, and the binding translates it when the text is shown
 * ({@see \TuurioId\Core\Shared\Api\MessageValues::fill()}).
 */
final class HostSetting
{
    /**
     * Every name begins with this.
     */
    public const NAME_PREFIX = 'host_';
    /**
     * Pattern of a name.
     */
    public const NAME_PATTERN = '/^host_[a-z][a-z0-9_]{0,57}$/D';
    /**
     * Form: a list of at most 50 short texts, each as {@see SettingDefinition::TEXT}, for example
     * identifiers of groups.
     */
    public const TEXT_LIST = 'text-list';
    /**
     * No change weakens the protection.
     */
    public const WEAKENS_NEVER = 'never';
    /**
     * Switching it on weakens (form {@see SettingDefinition::BOOL}).
     */
    public const WEAKENS_ON = 'on';
    /**
     * Switching it off weakens (form {@see SettingDefinition::BOOL}).
     */
    public const WEAKENS_OFF = 'off';
    /**
     * A higher number weakens (forms {@see SettingDefinition::SECONDS} and {@see SettingDefinition::LIMIT}).
     */
    public const WEAKENS_HIGHER = 'higher';
    /**
     * A lower number weakens (forms {@see SettingDefinition::SECONDS} and {@see SettingDefinition::LIMIT}).
     */
    public const WEAKENS_LOWER = 'lower';
    /**
     * Every change weakens, whatever the form.
     */
    public const WEAKENS_ANY = 'any';
    /**
     * The forms a setting of a binding may have.
     */
    private const TYPES = [\TuurioId\Core\Settings\Api\SettingDefinition::BOOL, \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT, \TuurioId\Core\Settings\Api\SettingDefinition::TEXT, \TuurioId\Core\Settings\Api\SettingDefinition::NOTE, self::TEXT_LIST];
    /**
     * Creates the definition.
     *
     * @param string $name    The name in the settings; matches {@see self::NAME_PATTERN}.
     * @param string $scope   {@see SettingDefinition::INSTALLATION} or {@see SettingDefinition::AREA}.
     * @param string $type    {@see SettingDefinition::BOOL}, {@see SettingDefinition::SECONDS},
     *                        {@see SettingDefinition::LIMIT}, {@see SettingDefinition::TEXT},
     *                        {@see SettingDefinition::NOTE} or {@see self::TEXT_LIST}.
     * @param mixed  $default The safe default in the setting's form; null for none.
     * @param string $weakens One of the `WEAKENS_` constants that fits the form.
     *
     * @throws \InvalidArgumentException If the name, the scope, the form or the direction is none of
     *                                   the allowed ones, the direction does not fit the form, or the
     *                                   default has another form.
     */
    public function __construct(public readonly string $name, public readonly string $scope, public readonly string $type, public readonly mixed $default, public readonly string $weakens = self::WEAKENS_NEVER)
    {
        $fits = match ($weakens) {
            self::WEAKENS_NEVER, self::WEAKENS_ANY => \true,
            self::WEAKENS_ON, self::WEAKENS_OFF => $type === \TuurioId\Core\Settings\Api\SettingDefinition::BOOL,
            self::WEAKENS_HIGHER, self::WEAKENS_LOWER => in_array($type, [\TuurioId\Core\Settings\Api\SettingDefinition::SECONDS, \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT], \true),
            default => \false,
        };
        if (preg_match(self::NAME_PATTERN, $name) !== 1 || !in_array($scope, [\TuurioId\Core\Settings\Api\SettingDefinition::INSTALLATION, \TuurioId\Core\Settings\Api\SettingDefinition::AREA], \true) || !in_array($type, self::TYPES, \true) || !$fits || !$this->accepts($default)) {
            throw new \InvalidArgumentException('A setting of the binding has a name, scope, form, direction or default that is not allowed');
        }
    }
    /**
     * Tells whether a single value has the setting's form.
     *
     * @param mixed $value A value for the installation or for one area.
     *
     * @return bool True if it has the form; null always has it and stands for the default.
     */
    public function accepts(mixed $value): bool
    {
        return $value === null || match ($this->type) {
            \TuurioId\Core\Settings\Api\SettingDefinition::BOOL => is_bool($value),
            \TuurioId\Core\Settings\Api\SettingDefinition::SECONDS => is_int($value) && $value >= 60 && $value <= 31536000,
            \TuurioId\Core\Settings\Api\SettingDefinition::LIMIT => is_int($value) && $value >= 1 && $value <= 10000,
            \TuurioId\Core\Settings\Api\SettingDefinition::TEXT => is_string($value) && preg_match(\TuurioId\Core\Settings\Api\CoreSettings::TEXT_PATTERN, $value) === 1,
            \TuurioId\Core\Settings\Api\SettingDefinition::NOTE => is_string($value) && preg_match('/^[^\x00-\x1F\x7F]{1,300}$/Du', $value) === 1,
            self::TEXT_LIST => is_array($value) && array_is_list($value) && count($value) <= 50 && array_filter($value, static fn(mixed $text): bool => !is_string($text) || preg_match(\TuurioId\Core\Settings\Api\CoreSettings::TEXT_PATTERN, $text) !== 1) === [],
            default => \false,
        };
    }
    /**
     * Tells whether a stored value has the setting's stored form.
     *
     * @param mixed $value The value as stored.
     *
     * @return bool True for a single value of the form, or, for a setting of the area, a map from areas
     *              to single values; null always.
     */
    public function acceptsStored(mixed $value): bool
    {
        if (!$this->isAreaMap($value)) {
            return $this->accepts($value);
        }
        foreach ($value as $area => $entry) {
            if (preg_match(\TuurioId\Core\Settings\Api\SettingsCatalog::AREA_PATTERN, (string) $area) !== 1 || $entry === null || !$this->accepts($entry)) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Returns the value that applies, with the default where none is stored.
     *
     * @param mixed       $stored The value as stored.
     * @param string|null $area   The area, or null for a setting of the installation.
     *
     * @return mixed The single value for the area, or the default.
     */
    public function valueOf(mixed $stored, ?string $area): mixed
    {
        if ($this->isAreaMap($stored)) {
            $stored = $area === null ? null : $stored[$area] ?? null;
        }
        return $stored !== null && $this->accepts($stored) ? $stored : $this->default;
    }
    /**
     * Tells whether a change of one single value weakens the protection.
     *
     * @param mixed $old The value before, or null for the default.
     * @param mixed $new The value after, or null for the default.
     *
     * @return bool True if the change goes in the weakening direction; false for an unchanged value.
     */
    public function weakensSingle(mixed $old, mixed $new): bool
    {
        $old ??= $this->default;
        $new ??= $this->default;
        if ($old === $new) {
            return \false;
        }
        return match ($this->weakens) {
            self::WEAKENS_ANY => \true,
            self::WEAKENS_ON => $new === \true,
            self::WEAKENS_OFF => $new === \false,
            // A number that is not set limits nothing: it counts as the highest.
            self::WEAKENS_HIGHER => (is_int($new) ? $new : \PHP_INT_MAX) > (is_int($old) ? $old : \PHP_INT_MAX),
            self::WEAKENS_LOWER => (is_int($new) ? $new : \PHP_INT_MAX) < (is_int($old) ? $old : \PHP_INT_MAX),
            default => \false,
        };
    }
    /**
     * Tells whether a stored value is a map from areas to values.
     *
     * A list is never a map of areas here: only {@see self::TEXT_LIST} stores lists, and its single
     * value is one.
     *
     * @param mixed $value The value as stored.
     *
     * @return bool True for a map of a setting of the area.
     *
     * @phpstan-assert-if-true array<array-key, mixed> $value
     */
    public function isAreaMap(mixed $value): bool
    {
        return $this->scope === \TuurioId\Core\Settings\Api\SettingDefinition::AREA && is_array($value) && !($this->type === self::TEXT_LIST && array_is_list($value));
    }
}

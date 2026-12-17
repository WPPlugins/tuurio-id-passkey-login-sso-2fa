<?php

/**
 * The part of the settings one form holds.
 *
 * Use case UC-02. Requirement ANF-KERN-615 criterion (2): a form that holds only part of the settings of
 * a scope changes only those, and which fields a form holds is fixed by the form, not by the incoming
 * request.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Names the settings and the entry points whose fields one form holds.
 *
 * The settings page issues the form with its part ({@see SettingsEditor::page()}); the protection value of
 * the form carries the part ({@see self::key()}), so that saving reads exactly these fields and nothing
 * the request adds or leaves out changes another setting. A tick box of the part that is not sent is
 * "off"; a tick box outside the part keeps its stored value. Without a part a form holds every setting
 * of its scope and every entry point, as before.
 *
 * Example: the tab with the e-mails of an area holds the contact and the design of the e-mails, and no
 * entry point:
 *
 * ```php
 * $part = new SettingsPart([CoreSettings::CONTACT, CoreSettings::MAIL_COLOR], []);
 * $form = $editor->page($request, 'main', $part);
 * ```
 */
final class SettingsPart
{
    /**
     * Separates the settings from the entry points in {@see self::key()}.
     */
    private const ENTRIES = '|';
    /**
     * The names of the settings of the part, in the order given, each once.
     *
     * @var list<string>
     */
    public readonly array $settings;
    /**
     * The identifiers of the entry points of the part, each once, or null for every entry point the
     * binding reports.
     *
     * @var list<string>|null
     */
    public readonly ?array $entries;
    /**
     * Creates the part.
     *
     * @param list<string>      $settings The names of the settings whose fields the form holds; a name of
     *                                    a setting of an entry point is ignored, those go by `$entries`.
     * @param list<string>|null $entries  The identifiers of the entry points whose fields the form holds;
     *                                    null for all of them, an empty list for none.
     */
    public function __construct(array $settings, ?array $entries = null)
    {
        $this->settings = array_values(array_unique($settings));
        $this->entries = $entries === null ? null : array_values(array_unique($entries));
    }
    /**
     * Tells whether a setting is part of the form.
     *
     * @param SettingDefinition $setting The setting, not one of an entry point.
     *
     * @return bool True if the form holds its field.
     */
    public function holds(\TuurioId\Core\Settings\Api\SettingDefinition $setting): bool
    {
        return in_array($setting->name, $this->settings, \true);
    }
    /**
     * Tells whether the fields of an entry point are part of the form.
     *
     * @param string $entry The identifier of the entry point.
     *
     * @return bool True if the form holds its fields.
     */
    public function holdsEntry(string $entry): bool
    {
        return $this->entries === null || in_array($entry, $this->entries, \true);
    }
    /**
     * Returns the part as text for the protection value of the form.
     *
     * The text is the same for the same part, whatever the order of its names, so that the form and its
     * submission compare equal.
     *
     * @return string The sorted names of the settings, then the entry points, or `*` for all of them.
     */
    public function key(): string
    {
        $settings = $this->settings;
        sort($settings);
        $entries = $this->entries;
        if ($entries !== null) {
            sort($entries);
        }
        return implode(',', $settings) . self::ENTRIES . ($entries === null ? '*' : implode(',', $entries));
    }
    /**
     * Reads a part back from {@see self::key()}.
     *
     * @param string $key The text.
     *
     * @return self|null The part, or null for a text that is no part.
     */
    public static function fromKey(string $key): ?self
    {
        $parts = explode(self::ENTRIES, $key);
        if (count($parts) !== 2) {
            return null;
        }
        [$settings, $entries] = $parts;
        return new self($settings === '' ? [] : explode(',', $settings), $entries === '*' ? null : ($entries === '' ? [] : explode(',', $entries)));
    }
}

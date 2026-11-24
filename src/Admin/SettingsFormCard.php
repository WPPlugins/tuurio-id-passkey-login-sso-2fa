<?php

/**
 * The form of the settings of one scope: the installation, or one area (a site in a network).
 *
 * Use cases UC-02 and UC-17. Requirements ANF-KERN-607 (every setting with its label and a sentence
 * on its effect; the default role only among roles without backend access), ANF-KERN-608 (a weaker
 * change asks for the renewed sign-in, decided by the core), ANF-KERN-612 (every field labelled,
 * errors at the field and as text), ANF-KERN-615 (only the core writes), ANF-WP-102 (only roles
 * without backend access are offered), ANF-WP-112 (the settings of an area per site) and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioId\Core\Binding\Api\RoleInfo;
use TuurioId\Core\Protection\Api\SettingsChangeRules;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Settings\Api\SettingDefinition;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Shared\Api\MailBranding;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\FieldMarkup;
use TuurioId\WordPress\Mail;
use TuurioId\WordPress\Roles;
use TuurioId\WordPress\Texts;
/**
 * Writes one field per setting of the core's form, in the form table of the administration.
 *
 * The form always carries every setting of its scope, because the core reads a tick box that is not
 * sent as "off"; a form with only some of them would switch the others off. The default role of new
 * accounts is no choice in WordPress: it is the site's own `default_role` (ANF-WP-102, ANF-KERN-607
 * "fixed default role"), so the form names it, says where WordPress sets it and what other plugins do,
 * and warns while it gives backend access.
 *
 * The fields stand in groups under headings, so that an administrator finds a setting by its matter
 * (ANF-KERN-607, ANF-WP-413): in an area the new accounts with the entry points, then help and
 * e-mails; in the installation the sign-in, the length of sessions, the waiting room and the
 * technical setting. The groups only order the page; it stays one form with every setting.
 */
final class SettingsFormCard
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    /**
     * The groups of the settings in the order the page shows them, each with its settings in order.
     */
    private const GROUPS = array('accounts' => array(CoreSettings::AUTO_LINK, CoreSettings::AUTO_CREATE, CoreSettings::DEFAULT_ROLE), 'help' => array(CoreSettings::CONTACT, CoreSettings::MAIL_SITE_NAME, CoreSettings::MAIL_LOGO, CoreSettings::MAIL_COLOR, CoreSettings::MAIL_FOOTER), 'sign_in' => array(CoreSettings::PASSWORD_LOGIN_FOR_UNLINKED, CoreSettings::FOUR_EYES), 'sessions' => array(CoreSettings::MAX_SECONDS_WITHOUT_BACKEND, CoreSettings::IDLE_SECONDS_WITHOUT_BACKEND, CoreSettings::MAX_SECONDS_WITH_BACKEND, CoreSettings::IDLE_SECONDS_WITH_BACKEND), 'waiting' => array(CoreSettings::WAITING_ROOM_LIMIT), 'technical' => array(CoreSettings::TRUSTED_PROXIES));
    /**
     * Prevents instances; the class offers static helpers only.
     */
    private function __construct()
    {
    }
    /**
     * Writes the form.
     *
     * @param SettingsForm          $form    What the core says the form shows.
     * @param string                $service The name of the sign-in service.
     * @param array<string, string> $query   Values of the form's address: the tab and the area the
     *                                       answer leads back to.
     */
    public static function render(SettingsForm $form, string $service, array $query): void
    {
        $token = $form->formToken;
        if (!$form->shown || null === $token) {
            \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
            return;
        }
        \TuurioId\WordPress\Admin\Html::form('settings_save', $token, array(SettingsEditor::AREA_FIELD => (string) $form->area), $query);
        $entries = array() === $form->entries;
        foreach (self::groups($form->settings) as $group => $settings) {
            if ('' !== $group) {
                echo '<h2 class="tuurio-id-settings-group">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::settings_group($group)) . '</h2>';
            }
            echo '<table class="form-table" role="presentation"><tbody>';
            foreach ($settings as $setting) {
                self::field($form, $setting, $service);
            }
            if ('accounts' === $group) {
                // The entry points belong to the new accounts: they say how new people come in.
                self::entries($form, $service);
                $entries = \true;
            }
            echo '</tbody></table>';
        }
        if (!$entries) {
            echo '<table class="form-table" role="presentation"><tbody>';
            self::entries($form, $service);
            echo '</tbody></table>';
        }
        echo '<p class="submit">';
        \TuurioId\WordPress\Admin\Html::submit(\TuurioId\WordPress\Admin\AdminTexts::save_settings(), \true);
        echo '</p></form>';
    }
    /**
     * Sorts the settings of the form into the groups the page shows under their headings.
     *
     * The groups only order the page; the form stays one and carries every setting of its scope, so a
     * setting no group names stands at the end, without a heading, instead of being left out.
     *
     * @param SettingDefinition[] $settings The settings of the form, in the core's order.
     *
     * @return array<string, list<SettingDefinition>> The settings per group, in the order of
     *                                                {@see self::GROUPS}; the key '' holds the rest.
     */
    private static function groups(array $settings): array
    {
        $named = array();
        foreach ($settings as $setting) {
            $named[$setting->name] = $setting;
        }
        $groups = array();
        foreach (self::GROUPS as $group => $names) {
            foreach ($names as $name) {
                if (isset($named[$name])) {
                    $groups[$group][] = $named[$name];
                    unset($named[$name]);
                }
            }
        }
        if (array() !== $named) {
            $groups[''] = array_values($named);
        }
        return $groups;
    }
    /**
     * Writes the row of one setting: its label, its field, its error and the sentence on its effect.
     *
     * @param SettingsForm      $form    What the core says the form shows.
     * @param SettingDefinition $setting The setting.
     * @param string            $service The name of the sign-in service.
     */
    private static function field(SettingsForm $form, SettingDefinition $setting, string $service): void
    {
        if (SettingDefinition::ROLE === $setting->type) {
            self::roles($form, $setting, $service);
            return;
        }
        $name = SettingsEditor::fieldName($setting->name);
        $error = $form->fieldErrors[$setting->name] ?? null;
        $value = $form->values[$setting->name] ?? null;
        echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::say($setting->label, $service)) . '</label></th><td>';
        if (SettingDefinition::BOOL === $setting->type) {
            // An on/off setting is a check box drawn as a switch by the stylesheet alone; it is sent,
            // focused and announced as the check box it is, and takes effect when the form is saved.
            echo '<input type="checkbox" class="tuurio-id-switch" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr(SettingsEditor::ON) . '"' . (\true === $value ? ' checked' : '') . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">';
        } elseif (in_array($setting->type, array(SettingDefinition::SECONDS, SettingDefinition::LIMIT), \true)) {
            // Wide enough for the largest value, 30 days in seconds (seven digits), next to the arrows.
            echo '<input type="number" min="0" step="1" class="tuurio-id-number" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr(is_int($value) ? (string) $value : '') . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">' . (SettingDefinition::SECONDS === $setting->type ? ' ' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::seconds()) : '');
        } elseif (SettingDefinition::IMAGE === $setting->type) {
            self::images($name, $value, $error);
        } elseif (SettingDefinition::NOTE === $setting->type) {
            echo '<textarea class="large-text" rows="3" maxlength="300" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">' . esc_textarea(is_string($value) ? $value : '') . '</textarea>';
        } elseif (SettingDefinition::COLOR === $setting->type) {
            // The colour picker of WordPress where its script runs; without it a field wide enough for
            // the whole value (ANF-KERN-616: accent colour).
            echo '<input type="text" class="tuurio-id-color" data-tuurio-id-color pattern="#[0-9a-fA-F]{6}" maxlength="7" placeholder="' . esc_attr(MailBranding::DEFAULT_COLOR) . '" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr(is_string($value) ? $value : '') . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">';
        } else {
            $text = is_array($value) ? implode(', ', array_filter($value, 'is_string')) : (is_string($value) ? $value : '');
            echo '<input type="text" class="regular-text" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="' . esc_attr($text) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">';
        }
        FieldMarkup::error($name, $error);
        $renewal = SettingsChangeRules::renewalHint($setting->name);
        echo '<p class="description" id="' . esc_attr($name . '-help') . '">' . esc_html(\TuurioId\WordPress\Admin\Html::say($setting->effect, $service) . (null === $renewal ? '' : ' ' . \TuurioId\WordPress\Admin\Html::say($renewal, $service))) . '</p>';
        echo '</td></tr>';
    }
    /**
     * Writes the choice of the logo: the images of the media library that fit (ANF-KERN-616).
     *
     * Where the script of the media library runs, a button opens its dialog to choose an image or to
     * upload one; the image chosen there joins the choice. A hint says where the image comes from, so
     * the choice is clear without the script as well.
     *
     * @param string           $name  The field's name.
     * @param mixed            $value The chosen attachment, if any.
     * @param UserMessage|null $error The field's error, if any.
     */
    private static function images(string $name, mixed $value, ?UserMessage $error): void
    {
        echo '<select id="' . esc_attr($name) . '" name="' . esc_attr($name) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">';
        echo '<option value="">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::no_logo()) . '</option>';
        $images = get_posts(array('post_type' => 'attachment', 'post_mime_type' => 'image/png,image/jpeg', 'numberposts' => 100));
        $ids = array_map(static fn(\WP_Post $post): int => $post->ID, $images);
        // The chosen logo stays in the choice even beyond the newest images, so that saving another
        // setting does not drop it.
        if (is_int($value) && !in_array($value, $ids, \true)) {
            array_unshift($ids, $value);
        }
        foreach ($ids as $image) {
            if (null !== Mail::logo($image)) {
                echo '<option value="' . esc_attr((string) $image) . '"' . selected($value, $image, \false) . '>' . esc_html(get_the_title($image) . ' (' . basename((string) get_attached_file($image)) . ')') . '</option>';
            }
        }
        echo '</select> ';
        echo '<button type="button" class="button" hidden data-tuurio-id-media="' . esc_attr($name) . '" data-tuurio-id-media-title="' . esc_attr(\TuurioId\WordPress\Admin\AdminTexts::logo_dialog_title()) . '" data-tuurio-id-media-choose="' . esc_attr(\TuurioId\WordPress\Admin\AdminTexts::logo_dialog_choose()) . '" data-tuurio-id-media-refused="' . esc_attr(\TuurioId\WordPress\Admin\AdminTexts::logo_refused()) . '" data-tuurio-id-media-max="' . esc_attr((string) MailBranding::MAX_LOGO_BYTES) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::logo_choose_or_upload()) . '</button>';
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::logo_hint()) . '</p>';
        echo '<p class="description" role="status" id="' . esc_attr($name . '-media-status') . '"></p>';
    }
    /**
     * Writes the default role of new accounts, one per pool that can get new accounts (ANF-WP-102).
     *
     * The role is WordPress's `default_role` of the site and is not chosen here. The page names it, with
     * the way to WordPress's setting, and says in short sentences that administrators give more rights
     * under "Users", that plugins with a registration of their own keep giving their roles, and that the
     * plugin never creates an account with backend access. While the role gives backend access, or no
     * site defines it, a warning says that no accounts are created (ANF-KERN-116).
     *
     * The field of the role is sent as before, with the role while it may be used and empty otherwise,
     * so that saving the form does not report a change that did not happen; what it stores has no
     * effect, because the role is read from WordPress.
     *
     * @param SettingsForm      $form    What the core says the form shows.
     * @param SettingDefinition $setting The setting of the default role.
     * @param string            $service The name of the sign-in service.
     */
    private static function roles(SettingsForm $form, SettingDefinition $setting, string $service): void
    {
        $values = $form->values[$setting->name] ?? array();
        foreach ($form->pools as $index => $pool) {
            $name = SettingsEditor::roleField($index);
            $role = is_array($values) && is_string($values[$pool->pool] ?? null) ? $values[$pool->pool] : '';
            $usable = '' !== $role && in_array($role, array_map(static fn(RoleInfo $info): string => $info->role, $form->roles[$pool->pool] ?? array()), \true);
            echo '<tr><th scope="row">' . esc_html(\TuurioId\WordPress\Admin\Html::say($setting->label, $service)) . (count($form->pools) > 1 ? ' · ' . esc_html($pool->name) : '') . '</th><td>';
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($usable ? $role : '') . '" />';
            echo '<p id="' . esc_attr($name) . '"><strong>' . esc_html('' === $role ? '–' : Roles::role_name($role)) . '</strong></p>';
            if (!$usable) {
                echo '<div class="notice notice-warning inline"><p>' . esc_html('' === $role ? \TuurioId\WordPress\Admin\AdminTexts::fixed_role_missing() : \TuurioId\WordPress\Admin\AdminTexts::fixed_role_backend(Roles::role_name($role))) . '</p></div>';
            }
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::fixed_role_where()) . ' <a href="' . esc_url(admin_url('options-general.php')) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::fixed_role_link()) . '</a></p>';
            echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::fixed_role_rules()) . '</p></td></tr>';
        }
    }
    /**
     * Writes the settings per entry point of the area (ANF-KERN-144, ANF-KERN-607).
     *
     * First the sentence that entry points are no protection, then per entry point the choice "like the
     * rest of this website", "admit at once" or "waiting room", the role accounts the plugin creates from
     * there get (ANF-WP-102: fixed, not chosen), or, where another plugin creates them, the sentence that
     * it sets the role itself, and the facts of that plugin, read-only. Every field is always sent, so
     * that saving keeps what is not changed; the field of the role is sent empty, because no role per
     * entry point is read.
     *
     * @param SettingsForm $form    What the core says the form shows.
     * @param string       $service The name of the sign-in service.
     */
    private static function entries(SettingsForm $form, string $service): void
    {
        if (array() === $form->entries) {
            return;
        }
        $admit = $form->values[CoreSettings::ENTRY_AUTO_CREATE] ?? array();
        $areas = $form->values[CoreSettings::DEFAULT_ROLE] ?? array();
        echo '<tr><th scope="row" colspan="2"><h3>' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::SettingsEntriesHeading, $service)) . '</h3><p class="description">' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::SettingEntryNoProtection, $service)) . '</p></th></tr>';
        foreach ($form->entries as $index => $entry) {
            $name = SettingsEditor::entryField(CoreSettings::ENTRY_AUTO_CREATE, $index);
            $error = $form->fieldErrors[CoreSettings::ENTRY_AUTO_CREATE] ?? null;
            $current = is_array($admit) ? $admit[$entry->id] ?? null : null;
            echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($entry->name . ' · ' . \TuurioId\WordPress\Admin\Html::say(UserMessage::SettingEntryAutoCreate, $service)) . '</label></th><td>';
            echo '<select id="' . esc_attr($name) . '" name="' . esc_attr($name) . '"' . (null === $error ? '' : ' aria-invalid="true"') . ' aria-describedby="' . esc_attr(FieldMarkup::described_ids($name, $error, \true)) . '">';
            // Without a value the entry point follows its preset first, then the area (ANF-KERN-144): the
            // empty choice says which.
            $follow = match ($entry->presetAutoCreate) {
                \true => UserMessage::SettingEntryPresetAdmit,
                \false => UserMessage::SettingEntryPresetWait,
                default => UserMessage::SettingEntryFollowArea,
            };
            foreach (array('' => $follow, SettingsEditor::ON => UserMessage::SettingEntryAdmit, SettingsEditor::OFF => UserMessage::SettingEntryWait) as $value => $label) {
                $chosen = '' === $value ? null === $current : (SettingsEditor::ON === $value ? \true === $current : \false === $current);
                echo '<option value="' . esc_attr((string) $value) . '"' . ($chosen ? ' selected' : '') . '>' . esc_html(\TuurioId\WordPress\Admin\Html::say($label, $service)) . '</option>';
            }
            echo '</select>';
            FieldMarkup::error($name, $error);
            $renewal = SettingsChangeRules::renewalHint(CoreSettings::ENTRY_AUTO_CREATE);
            echo '<p class="description" id="' . esc_attr($name . '-help') . '">' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::SettingEntryAutoCreateEffect, $service) . (null === $renewal ? '' : ' ' . \TuurioId\WordPress\Admin\Html::say($renewal, $service))) . '</p>';
            echo '</td></tr>';
            $name = SettingsEditor::entryField(CoreSettings::ENTRY_DEFAULT_ROLE, $index);
            echo '<tr><th scope="row"><label for="' . esc_attr($name) . '">' . esc_html($entry->name . ' · ' . \TuurioId\WordPress\Admin\Html::say(UserMessage::SettingEntryRole, $service)) . '</label></th><td>';
            if ($entry->roleByExtension) {
                echo '<p id="' . esc_attr($name) . '">' . esc_html(\TuurioId\WordPress\Admin\Html::say(UserMessage::SettingEntryRoleByExtension, $service)) . '</p>';
            } else {
                $area = is_array($areas) ? $areas[$entry->pool] ?? null : null;
                $fixed = $entry->presetRole ?? (is_string($area) ? $area : '');
                echo '<input type="hidden" name="' . esc_attr($name) . '" value="" />';
                echo '<p id="' . esc_attr($name) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::fixed_entry_role('' === $fixed ? '–' : Roles::role_name($fixed))) . '</p>';
            }
            foreach ($entry->facts as $fact) {
                echo '<p class="description">' . esc_html($fact) . '</p>';
            }
            echo '</td></tr>';
        }
    }
    // phpcs:enable
}

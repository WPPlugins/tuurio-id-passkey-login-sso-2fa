<?php

/**
 * The page model of a form of the settings page: the form of the module Settings, arranged for the page.
 *
 * Use case UC-02. Requirements ANF-KERN-607 (the settings page), ANF-KERN-615 (2) (a form shows exactly
 * the fields its part saves), ANF-KERN-746 and ANF-KERN-703 (the module Settings decides what a form
 * holds and how it is saved; the administration arranges it).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Settings\Api\SettingsEditor;
use TuurioId\Core\Settings\Api\SettingsForm;
use TuurioId\Core\Settings\Api\SettingsPart;
/**
 * Reads a form of the settings page through {@see SettingsEditor::page()} and puts its settings in the
 * order of the page ({@see SettingsLayout}).
 *
 * The model reads only. Everything else of the form — which settings it holds, their values, the
 * protection value that carries the part, the refused fields — stays as the module Settings gives it,
 * so that saving goes the one write path unchanged (ANF-KERN-615): {@see SettingsEditor::save()}
 * counts only the fields of the part the protection value names, whatever order the page shows.
 *
 * Example, on the binding's settings page:
 *
 * ```php
 * $form = $settingsPageModel->form($request, 'main', new SettingsPart([CoreSettings::CONTACT], []));
 * foreach ($form->settings as $setting) {
 *     echo $setting->name . ': ' . SettingsLayout::effect($setting->name)?->english();
 * }
 * ```
 */
final class SettingsPageModel
{
    /**
     * Creates the model.
     *
     * @param SettingsEditor $editor The editor of the module Settings, which reads the form.
     */
    public function __construct(private readonly SettingsEditor $editor)
    {
    }
    /**
     * Reads a form of the settings page for the person of the request.
     *
     * @param ServerRequestInterface $request The request of the page.
     * @param string|null            $area    The area whose settings to show, or null for those of the
     *                                        installation.
     * @param SettingsPart|null      $part    The part of the settings the form holds, or null for all of
     *                                        the scope.
     *
     * @return SettingsForm The form with its settings in the order of the page; not shown for an
     *                      account that is no administrator of the installation or an unknown area.
     *
     * @throws \RuntimeException If the binding or the store fails.
     */
    public function form(ServerRequestInterface $request, ?string $area = null, ?SettingsPart $part = null): SettingsForm
    {
        $form = $this->editor->page($request, $area, $part);
        if (!$form->shown) {
            return $form;
        }
        return new SettingsForm($form->shown, $form->area, \TuurioId\Core\Admin\Api\SettingsLayout::arranged($form->settings), $form->values, $form->pools, $form->roles, $form->areas, $form->fieldErrors, $form->suggestFourEyes, $form->tenantChange, $form->formToken, $form->importToken, $form->entries, $form->entryRoles);
    }
}

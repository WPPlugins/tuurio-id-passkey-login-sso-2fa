<?php

/**
 * Module description of Admin, the page models of the administration.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Admin: the page models of the administration.
 *
 * Purpose: Arranges what the domain modules find for the pages of the administration, so that a change of a page stays apart from the rules of sign-in, accounts and settings.
 *
 * Requirements: ANF-KERN-637, ANF-KERN-638, ANF-KERN-746, ANF-KERN-703.
 *
 * Interfaces: {@see StartPageModel} (reads the facts of the start page and arranges them) with {@see StartOverview} (the two blocks of the start page, the hints the page shows in another form, and whether nothing is open); {@see SettingsPageModel} (a form of the settings page in the order of the page) with {@see SettingsLayout} (order and the sentence on each setting's effect); {@see SettingsChangeTexts} (the text about changed settings, for the module Protection through its interface `SettingsChangeText`).
 *
 * Dependencies: Shared and the `Api` namespace of the domain modules it reads; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). The module sits on the top floor (README, "Floors"): no domain module uses it. It reads results and calls the declared operations of the domain modules; it uses no store, session or account writer of the binding directly (checked by the architecture rules).
 *
 * Errors: passes on the failures of the domain modules it reads, such as a `\RuntimeException` of a failing store.
 *
 * Side effects: none of its own; reading the start page runs the diagnosis afresh, which fetches from Tuurio as the diagnosis always does; reading a form of the settings page issues its protection values, as the module Settings always does.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Admin\Api\AdminModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class AdminModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of Admin.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Admin', 'Arranges what the domain modules find for the pages of the administration, so that a change of a page stays apart from the rules of sign-in, accounts and settings.', 'ANF-KERN-637, ANF-KERN-638, ANF-KERN-746, ANF-KERN-703');
    }
}

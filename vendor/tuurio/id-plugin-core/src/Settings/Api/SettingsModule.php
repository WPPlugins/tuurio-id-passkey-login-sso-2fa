<?php

/**
 * Module description of Settings, setup and settings.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Settings: setup and settings.
 *
 * Purpose: Connects the website with Tuurio after explicit consent, checks the setup at once and keeps few settings with safe defaults, each change written through one path.
 *
 * Requirements: ANF-KERN-601 to ANF-KERN-615.
 *
 * Interfaces: {@see SetupReview} (the check step of the setup before the consent: the other extensions of the system the binding reports through {@see ExtensionReview} as {@see ReviewedExtension} with their {@see ExtensionState}, and the confirmation of the administrator); {@see CoreSettings} (validated settings with safe defaults: {@see Connection}, {@see SessionLimits}, own password sign-in, trusted proxies, ticked points of the checklist to secure the access, the consent and the access data, and the one definition of how far the setup is, {@see SetupState}), {@see SettingsWriter} (the one write path, ANF-KERN-615), {@see TuurioAddresses} (the three addresses for Tuurio with the hint on a logout notification address that is not public, ANF-KERN-604), {@see Setup} (the setup by hand for an administrator of the installation: the consent, ANF-KERN-601; the access data taken over in one write with the client secret protected by the binding, and the check of the connection, ANF-KERN-602, 603; the page of each step, {@see SetupPage} with {@see SetupStep}).
 *
 * Dependencies: Shared, Binding and the `Api` namespace of other modules; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). Between the modules the floor order of the architecture check applies (README, "Floors"): reading and storing the settings form a low floor that every module above the web parts may use; setup, guided setup, editing, switching off and removal form the top floor, which no other module uses.
 *
 * Errors: reading has none, an invalid stored value counts as not stored, so its safe default applies; the write path refuses a field outside its list or a value of the wrong type (InvalidInput) and passes on a failure of the binding; the setup answers every form with a redirect and a fixed message, never with a failure.
 *
 * Side effects: reads the binding's settings on every call; {@see SettingsWriter} stores the fields of one operation through the binding; {@see Setup} issues protection values, keeps the entries of a refused form for a few minutes in the short-lived store and writes log entries.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Settings\Api\SettingsModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class SettingsModule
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
     * @return ModuleDescriptor Name, purpose and requirements of Settings.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Settings', 'Connects the website with Tuurio after explicit consent, checks the setup at once and keeps few settings with safe defaults, each change written through one path.', 'ANF-KERN-601 to ANF-KERN-615');
    }
}

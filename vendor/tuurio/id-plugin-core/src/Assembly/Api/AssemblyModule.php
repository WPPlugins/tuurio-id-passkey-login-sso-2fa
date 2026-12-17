<?php

/**
 * Module description of Assembly, the one place that builds the services of the core.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Assembly\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Assembly: builds every service of the core from the parts of a system binding.
 *
 * Purpose: Builds every service of the core once, in one order and with the same shared parts for every system, so that a changed dependency of a service changes the core only and no system binding wires the core itself.
 *
 * Requirements: ANF-KERN-703, ANF-KERN-704.
 *
 * Interfaces: {@see HostParts} (what a system binding hands over: its implementations of the interfaces of `Binding\Api` and the optional points of the README section "Connection points every system binding uses"); {@see CoreAssembly} (builds the services from them and offers those a binding calls).
 *
 * Dependencies: the `Api` namespace of every other module; never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). The module sits on the top floor (README, "Floors"): no other class of the core uses it.
 *
 * Errors: passes on the refusals of the services it builds, such as an `\InvalidArgumentException` for a scheduler interval outside its bounds or an `InvalidInput` for two diagnosis checks of the system with the same identifier; a `\LogicException` for a handler of the removal that is none.
 *
 * Side effects: none of its own. Building allocates, checks its arguments and registers the core's handlers of critical operations in the register it builds; it reads no store and sends no request.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Assembly\Api\AssemblyModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class AssemblyModule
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
     * @return ModuleDescriptor Name, purpose and requirements of Assembly.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Assembly', 'Builds every service of the core once, in one order and with the same shared parts for every system, so that a changed dependency of a service changes the core only and no system binding wires the core itself.', 'ANF-KERN-703, ANF-KERN-704');
    }
}

<?php

/**
 * Description of one module of the core.
 *
 * Use case UC-40, step 3 (the expert reads the documentation of the code). Requirements ANF-KERN-703
 * (modules with fixed boundaries) and ANF-KERN-704 (every module has a short description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Names a module, its purpose and the requirements it implements.
 *
 * Every module returns its descriptor from `<Module>\Api\<Module>Module::descriptor()`, so that tests,
 * reports and the generated documentation read the module structure from the code itself.
 */
final class ModuleDescriptor
{
    /**
     * Creates the descriptor.
     *
     * @param string $name         The module's name, equal to its namespace segment, for example `Oidc`.
     * @param string $purpose      One sentence: what the module does.
     * @param string $requirements The core requirements it implements, as a range of identifiers.
     */
    public function __construct(public readonly string $name, public readonly string $purpose, public readonly string $requirements)
    {
    }
}

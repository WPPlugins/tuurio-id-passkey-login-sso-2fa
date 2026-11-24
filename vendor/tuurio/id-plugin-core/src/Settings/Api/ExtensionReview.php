<?php

/**
 * The binding's answer to "which other extensions of this system affect the sign-in now".
 *
 * Use case UC-01 step 1a. Requirement ANF-KERN-636 (which extensions there are and how they are
 * detected, the binding rules; the core knows none by name), with ANF-KERN-703.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Implemented by a system binding whose system has extensions that can take hold of the sign-in.
 *
 * The answer is read anew whenever the check step is shown or decided; the binding contacts nothing
 * outside the website for it. A binding without such extensions returns an empty list, and the
 * check step does not appear.
 *
 * Errors: a `\RuntimeException` of the binding's stores passes through.
 *
 * Example: `foreach ($review->extensions() as $extension) { echo $extension->name; }`
 */
interface ExtensionReview
{
    /**
     * Returns the extensions that affect the sign-in now, each with its state.
     *
     * @return list<ReviewedExtension> The extensions, possibly none.
     *
     * @throws \RuntimeException If the binding's stores fail.
     */
    public function extensions(): array;
}

<?php

/**
 * Another extension of the system as the check step of the setup shows it.
 *
 * Use case UC-01 step 1a. Requirement ANF-KERN-636, with ANF-KERN-703 (the core holds no term of a host
 * system: the name comes from the binding).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Holds what the binding says about one extension: its identifier, its name and its state. What
 * the extension does and what to do the binding says itself, in its own words, where it shows the
 * step: no text for people passes through the core (ANF-KERN-613).
 *
 * Example: `new ReviewedExtension('second-step', 'Second Step', ExtensionState::Prevents)`
 */
final class ReviewedExtension
{
    /**
     * Creates the entry.
     *
     * @param string         $id    The binding's identifier of the extension.
     * @param string         $name  Its name, as the system shows it.
     * @param ExtensionState $state What it means for the setup.
     */
    public function __construct(public readonly string $id, public readonly string $name, public readonly \TuurioId\Core\Settings\Api\ExtensionState $state)
    {
    }
}

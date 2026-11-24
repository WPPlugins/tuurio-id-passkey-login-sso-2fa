<?php

/**
 * What another extension of the system means for the setup.
 *
 * Use case UC-01 step 1a, error F10. Requirement ANF-KERN-636 (the check step shows each extension
 * with its state: compatible, needs a decision, prevents the sign-in through Tuurio).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * The three states the binding gives an extension it reports for the check step.
 *
 * Example: `if ($extension->state === ExtensionState::Prevents) { return false; }`
 */
enum ExtensionState : string
{
    /**
     * The combination is known and tested; nothing to do.
     */
    case Compatible = 'compatible';
    /**
     * The administrator has to confirm the warning before the setup goes on.
     */
    case NeedsDecision = 'needs-decision';
    /**
     * The setup stops until this is resolved.
     */
    case Prevents = 'prevents';
}

<?php

/**
 * A prerequisite for completing the setup.
 *
 * Use case UC-01 step 9. Requirement ANF-KERN-637 (c): four things stay prerequisites for the
 * completion, and the core checks them again at the moment of the completion, at the state of the
 * website and without a request to Tuurio; a missing one is named with its link and the completion
 * fails (criterion (11)).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Names one of the four prerequisites; the binding gives each its sentence and the step that settles
 * it.
 *
 * ```php
 * foreach ($core->setupCompletion->missing() as $prerequisite) {
 *     echo $prerequisite->value; // "review", "connection", "own_account" or "sender"
 * }
 * ```
 */
enum SetupPrerequisite : string
{
    /**
     * The check step of the other extensions is passed and no extension prevents the sign-in
     * (ANF-KERN-636).
     */
    case Review = 'review';
    /**
     * The connection to Tuurio is set up and its check passed (ANF-KERN-603).
     */
    case Connection = 'connection';
    /**
     * The account of the administrator who completes the setup is linked (ANF-KERN-117).
     */
    case OwnAccount = 'own_account';
    /**
     * The step on the sender details was gone through (ANF-KERN-742 (a)).
     */
    case Sender = 'sender';
}

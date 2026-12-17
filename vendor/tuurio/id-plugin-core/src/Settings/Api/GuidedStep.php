<?php

/**
 * The step of the guided setup the page shows.
 *
 * Use case UC-01, step 3, errors F5 and F6. Requirements ANF-KERN-602 (1), (a), (b), (i) and E-A3.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * One value per page of the guided way; the binding shows the way by hand beside every one of them.
 */
enum GuidedStep : string
{
    /**
     * Nothing to show: no administrator of the installation, or no consent yet.
     */
    case None = 'none';
    /**
     * The guided way is not offered; {@see GuidedSetupPage::$reason} says why. Only the way by hand
     * remains (ANF-KERN-602 (a), E-A3).
     */
    case Unavailable = 'unavailable';
    /**
     * The addresses wait for the administrator's approval; the form starts the guided way.
     */
    case Ready = 'ready';
    /**
     * Tuurio waits for the confirmation in the browser; the form asks Tuurio again.
     */
    case Approval = 'approval';
    /**
     * Tuurio waits for the confirmation of the write on the tenant (ANF-KERN-602 (i)); the form asks
     * Tuurio again.
     */
    case Confirmation = 'confirmation';
    /**
     * A change to a new client: the new client is created and held back; the administrator signs in
     * once through it, and the form begins that probe sign-in again (ANF-KERN-749 (d), (e)).
     */
    case Probe = 'probe';
}

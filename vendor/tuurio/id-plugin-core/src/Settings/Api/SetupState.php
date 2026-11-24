<?php

/**
 * How far the setup of the connection to Tuurio is.
 *
 * Use case UC-01, steps 2 and 4 to 7. Requirements ANF-KERN-601 (nothing connects to the outside
 * before the consent) and ANF-KERN-603 (the website counts as connected only after the check of the
 * connection).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * The four states, in the order the setup passes them; {@see CoreSettings::setupStateIn()} is the
 * one definition.
 *
 * The system binding leads the administrator by it: the setup page while the website is not
 * connected, the notice of an unfinished setup in the administration and the step that
 * links the own account (UC-08) only once it is.
 */
enum SetupState : string
{
    /**
     * No administrator has agreed yet; the core connects to nothing outside the website.
     */
    case ConsentMissing = 'consent_missing';
    /**
     * Agreed, but tenant domain, client ID or client secret are not stored.
     */
    case AccessDataMissing = 'access_data_missing';
    /**
     * Access data are stored, but their check of the connection has not passed.
     */
    case CheckOpen = 'check_open';
    /**
     * The check of the stored access data passed; the website is connected.
     */
    case Connected = 'connected';
}

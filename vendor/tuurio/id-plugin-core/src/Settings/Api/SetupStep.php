<?php

/**
 * The steps of the setup that carry a form of the core.
 *
 * Use case UC-01, steps 2, 4 and 5. Requirement ANF-KERN-429 (every action is a form with a
 * protection value).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * The system binding names the step it shows; the setup issues the protection value of that step's
 * form only.
 *
 * Steps without a form of the core, such as the choice of the way, are the binding's. A step the state
 * does not allow yet falls back to the step of the state ({@see self::forState()}).
 */
enum SetupStep : string
{
    /**
     * The consent.
     */
    case Consent = 'consent';
    /**
     * The access data entered by hand.
     */
    case AccessData = 'access_data';
    /**
     * The check of the connection.
     */
    case Check = 'check';
    /**
     * Returns the step a state leads to.
     *
     * @param SetupState $state The state of the setup.
     *
     * @return self The consent before it is given, the access data while they are missing, and the
     *              check once they are stored.
     */
    public static function forState(\TuurioId\Core\Settings\Api\SetupState $state): self
    {
        return match ($state) {
            \TuurioId\Core\Settings\Api\SetupState::ConsentMissing => self::Consent,
            \TuurioId\Core\Settings\Api\SetupState::AccessDataMissing => self::AccessData,
            \TuurioId\Core\Settings\Api\SetupState::CheckOpen, \TuurioId\Core\Settings\Api\SetupState::Connected => self::Check,
        };
    }
}

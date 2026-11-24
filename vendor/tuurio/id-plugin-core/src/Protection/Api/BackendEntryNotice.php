<?php

/**
 * The hint at the entrance to the backend for locked-out administrators.
 *
 * Use case UC-24, step 2, errors F5 and F7; UC-17, step 1. Requirement ANF-KERN-405 (the same hint with
 * a link to the public handbook for every visitor at the entrance to the backend; the ordinary sign-in
 * page shows only the general help; no hint and no answer differs by account); E-11.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

use TuurioId\Core\Shared\Api\UserMessage;
/**
 * Names the hint for the entrance to the backend and the help for the ordinary sign-in page.
 *
 * The methods take no input on purpose: what they return cannot depend on an account, an entry or the
 * request, so a visitor learns nothing about which accounts have backend access (UC-24 F5). The system
 * binding shows {@see self::backendHint()} with a link to the handbook page {@see self::handbookLink()}
 * at the entrance to the backend, where the system has one of its own; it shows
 * {@see self::signInPageHelp()} on the ordinary sign-in page, and only there where the system has no
 * entrance of its own, the general help leads to the handbook too (UC-24, step 2).
 */
final class BackendEntryNotice
{
    /**
     * Prevents instances; the class offers static values only.
     */
    private function __construct()
    {
    }
    /**
     * Returns the hint at the entrance to the backend.
     *
     * @return UserMessage {@see UserMessage::BackendLockedOut}, the same for every visitor.
     */
    public static function backendHint(): UserMessage
    {
        return UserMessage::BackendLockedOut;
    }
    /**
     * Returns the link that goes with the hint.
     *
     * @return HardeningLink {@see HardeningLink::Handbook}: the binding's address of the public
     *                       handbook page on the emergency access.
     */
    public static function handbookLink(): \TuurioId\Core\Protection\Api\HardeningLink
    {
        return \TuurioId\Core\Protection\Api\HardeningLink::Handbook;
    }
    /**
     * Returns the general help of the ordinary sign-in page.
     *
     * @return UserMessage {@see UserMessage::SignInLostAccess}: recovery at the sign-in service or ask
     *                     the operator; `%1$s` is the name of the sign-in service.
     */
    public static function signInPageHelp(): UserMessage
    {
        return UserMessage::SignInLostAccess;
    }
}

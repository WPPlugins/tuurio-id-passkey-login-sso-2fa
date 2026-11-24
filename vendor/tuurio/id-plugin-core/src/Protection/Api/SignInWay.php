<?php

/**
 * The complete list of ways to sign in to the website.
 *
 * Use cases UC-24 and UC-40. Requirements ANF-KERN-409 (the documentation lists every way to sign in
 * and allows no other), ANF-KERN-401 and ANF-KERN-402 (the own password sign-in only for accounts
 * without a link) and ANF-KERN-406 (the emergency access); STD-301 V6.3.4.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Names each way once; the table in the README repeats it, and a test compares both.
 */
enum SignInWay : string
{
    /**
     * Sign-in through Tuurio (UC-12).
     */
    case Tuurio = 'tuurio';
    /**
     * The website's own password sign-in, only for accounts without a link and only while it is
     * switched on ({@see \TuurioId\Core\Session\Api\SignInPaths::mayUsePassword()}).
     */
    case OwnPasswordWithoutLink = 'own_password_without_link';
    /**
     * The emergency access from the server ({@see EmergencyAccess}).
     */
    case EmergencyAccess = 'emergency_access';
}

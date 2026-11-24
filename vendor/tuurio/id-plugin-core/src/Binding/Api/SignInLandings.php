<?php

/**
 * The pages a sign-in without a target of its own leads to, by kind of account.
 *
 * Use case UC-12 (result). Requirement ANF-KERN-312 (without a valid target, accounts with backend
 * access go to the administration, all others to the home page, with a shop to its account page; the
 * system's definition of backend access decides).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

/**
 * Implemented by a system binding; optional.
 *
 * A binding that has it hands it to {@see \TuurioId\Core\Session\Api\SignIn}; without it a sign-in
 * without a target leads every account to the home page. Both addresses are pages of the website on
 * which the sign-in began; the core uses them only for a sign-in whose target was missing or not a
 * page of this website.
 *
 * Example:
 *
 * ```php
 * $target = $status->backendAccess ? $landings->backendLanding() : $landings->accountLanding();
 * ```
 */
interface SignInLandings
{
    /**
     * Returns the page for an account with backend access, for example the dashboard.
     *
     * @return string An absolute address of this website.
     */
    public function backendLanding(): string;
    /**
     * Returns the page for every other account, for example the home page or the shop's account page.
     *
     * @return string An absolute address of this website.
     */
    public function accountLanding(): string;
}

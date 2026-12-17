<?php

/**
 * Module description of Session, website sessions.
 *
 * Use case UC-40. Requirements ANF-KERN-703 (module with fixed boundaries) and ANF-KERN-704 (module
 * description).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Session\Api;

use TuurioId\Core\Shared\Api\ModuleDescriptor;
/**
 * Session: website sessions.
 *
 * Purpose: Leads the sign-in page to the website's password or to Tuurio, creates the website session after a Tuurio sign-in, limits its duration and ends it on sign-out, on a logout from Tuurio and when the account is locked or deleted.
 *
 * Requirements: ANF-KERN-201 to ANF-KERN-212, ANF-KERN-401 to ANF-KERN-404.
 *
 * Interfaces: {@see SignIn} (start of the sign-in and its return, UC-12), {@see WebsiteSessions} (limits and check at Tuurio on every request; result {@see SessionCheck}), {@see SignInPaths} (two-step sign-in page and the website's own password sign-in; result {@see SignInRoute}), {@see BackChannelLogout} (the logout address for logout tokens from Tuurio, UC-14), {@see SignOut} (sign-out with the question about the sign-out at Tuurio, UC-13; results {@see SignOutQuestion} and {@see SignOutAnswer}), {@see LogoutMarks} (whether a logout from Tuurio covers a sign-in, for operations of other modules), {@see TuurioSignInTime} (when the person of a session last signed in at Tuurio, for the protection and the binding).
 *
 * Dependencies: Shared, Binding, Settings, Protection, AccountLink and Oidc (`Api` only); never another module's `Internal` namespace, and no class or function of a host system (checked by the architecture rules). Logging only through PSR-3 (ANF-KERN-706). Between the modules the floor order of the architecture check applies (README, "Floors"): the stored sessions (session record, logout marks, the end of an account's sessions and the time of the Tuurio sign-in) form a floor below the protection; signing in and out sit above the diagnostics, and the sign-in paths are listed on the floor of the account flows.
 *
 * Errors: the return always answers with a redirect; a failure leads to the sign-in page with one of the fixed messages of the Shared module and never signs anyone in (ANF-KERN-502).
 *
 * Side effects: sessions created, renewed and ended through the binding's host sessions, with the core's record; counters, marks of ended sessions and sign-out flows in the short-lived store; log entries.
 *
 * Example:
 *
 * ```php
 * $module = \TuurioId\Core\Session\Api\SessionModule::descriptor();
 * echo $module->name . ': ' . $module->purpose;
 * ```
 */
final class SessionModule
{
    /**
     * Prevents instances; the class offers its descriptor only.
     */
    private function __construct()
    {
    }
    /**
     * Describes the module.
     *
     * @return ModuleDescriptor Name, purpose and requirements of Session.
     */
    public static function descriptor(): ModuleDescriptor
    {
        return new ModuleDescriptor('Session', 'Leads the sign-in page to the website\'s password or to Tuurio, creates the website session after a Tuurio sign-in, limits its duration and ends it on sign-out, on a logout from Tuurio and when the account is locked or deleted.', 'ANF-KERN-201 to ANF-KERN-212, ANF-KERN-401 to ANF-KERN-403');
    }
}
